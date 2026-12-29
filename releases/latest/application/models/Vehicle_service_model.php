<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Vehicle service history — what was done to a customer's vehicle, when,
 * at what mileage, and when it is due back. Reminders (Cron::vehicle_service_reminders)
 * read next_due_date only; next_due_mileage is a counter-side prompt that
 * staff confirm when the vehicle comes in.
 */
class Vehicle_service_model extends CI_Model {

    const TYPES = [
        'tyre_change'        => 'New Tyre Fitting',
        'tyre_rotation'      => 'Tyre Rotation',
        'wheel_alignment'    => 'Wheel Alignment',
        'wheel_balancing'    => 'Wheel Balancing',
        'battery_replacement'=> 'Battery Replacement',
        'oil_change'         => 'Oil & Filter Change',
        'plug_replacement'   => 'Spark Plug Change',
        'inspection'         => 'Inspection',
        'repair'             => 'Repair',
        'general'            => 'General Service',
    ];

    public function ready() {
        return $this->db->table_exists('db_vehicle_service_records');
    }

    /** Service rows for several vehicles, keyed by vehicle_id (newest first). */
    public function for_vehicles($store_id, array $vehicle_ids) {
        $out = [];
        if (empty($vehicle_ids) || !$this->ready()) return $out;
        $rows = $this->db->where('store_id', (int)$store_id)
            ->where_in('vehicle_id', $vehicle_ids)
            ->where('is_deleted', 0)
            ->order_by('service_date', 'desc')
            ->order_by('id', 'desc')
            ->limit(400)
            ->get('db_vehicle_service_records')->result();
        foreach ($rows as $r) {
            $out[(int)$r->vehicle_id][] = $r;
        }
        return $out;
    }

    public function get($store_id, $id) {
        if (!$this->ready()) return null;
        return $this->db->where('id', (int)$id)
            ->where('store_id', (int)$store_id)
            ->where('is_deleted', 0)
            ->get('db_vehicle_service_records')->row();
    }

    public function save($data, $id = null) {
        $data['updated_at'] = date('Y-m-d H:i:s');
        if (!empty($id)) {
            $this->db->where('id', (int)$id);
            unset($data['store_id']);
            return $this->db->update('db_vehicle_service_records', $data);
        }
        $data['created_date'] = date('Y-m-d');
        $data['created_time'] = date('H:i:s');
        return $this->db->insert('db_vehicle_service_records', $data) ? $this->db->insert_id() : false;
    }

    public function soft_delete($store_id, $id) {
        $this->db->where('id', (int)$id)->where('store_id', (int)$store_id);
        return $this->db->update('db_vehicle_service_records', ['is_deleted' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Records whose next_due_date has arrived or is inside the reminder
     * window, and whose due slot has not been messaged yet. Past-due records
     * stay eligible so a vehicle nobody reminded in time is still caught up
     * while the store keeps reminders on. $store_ids limits the sweep to
     * auto-family stores; null = every store with due records.
     */
    public function due_for_reminder($window_days = 7, array $store_ids = null, $limit = 200) {
        if (!$this->ready()) return [];
        $today = date('Y-m-d');
        $horizon = date('Y-m-d', strtotime('+' . max(0, (int)$window_days) . ' days'));
        $this->db->select('r.*, v.make, v.model, v.year, v.license_plate, c.customer_name, c.email, c.mobile')
            ->from('db_vehicle_service_records r')
            ->join('db_vehicles v', 'v.id = r.vehicle_id AND v.store_id = r.store_id AND v.is_deleted = 0', 'inner')
            ->join('db_customers c', 'c.id = r.customer_id AND c.store_id = r.store_id', 'left')
            ->where('r.is_deleted', 0)
            ->where('r.next_due_date IS NOT NULL', null, false)
            ->where('r.next_due_date <=', $horizon)
            ->where('(r.last_reminder_slot IS NULL OR r.last_reminder_slot <> DATE_FORMAT(r.next_due_date, \'%Y-%m-%d\'))', null, false)
            // Newer tyres on the same vehicle settle whatever the old set was due.
            ->where("(r.service_type <> 'tyre_change' OR NOT EXISTS (SELECT 1 FROM db_vehicle_service_records n WHERE n.vehicle_id = r.vehicle_id AND n.store_id = r.store_id AND n.is_deleted = 0 AND n.service_type = 'tyre_change' AND (n.service_date > r.service_date OR (n.service_date = r.service_date AND n.id > r.id))))", null, false)
            ->order_by('r.next_due_date', 'asc')
            ->limit((int)$limit);
        if ($store_ids !== null) {
            if (empty($store_ids)) return [];
            $this->db->where_in('r.store_id', $store_ids);
        }
        return $this->db->get()->result();
    }

    public function mark_reminder_queued($id, $slot) {
        $data = ['last_reminder_slot' => $slot, 'updated_at' => date('Y-m-d H:i:s')];
        $row = $this->db->where('id', (int)$id)->get('db_vehicle_service_records')->row();
        if ($row && !empty($row->followup_due_date)) {
            // The check has been messaged; the same tyres are next due for replacement.
            $data += ['next_due_date' => $row->followup_due_date, 'due_reason' => 'replace', 'followup_due_date' => null];
        }
        return $this->db->where('id', (int)$id)->update('db_vehicle_service_records', $data);
    }

    /** Everything a committed sale, return, cancellation or deletion changes for the vehicle. */
    public function sync_sale($sale_id) {
        $this->sync_tyre_sale($sale_id);
        $this->load->model('Fitting_bay_model', 'fitting_bay_sync');
        $this->fitting_bay_sync->sync_sale($sale_id);
    }

    /**
     * File, refresh or withdraw the reminder a tyre sale earns. Call after the
     * sale, return, cancellation or deletion has been committed: a problem here
     * is logged and never reaches the counter.
     */
    public function sync_tyre_sale($sale_id) {
        try {
            $sale_id = (int)$sale_id;
            if ($sale_id < 1 || !$this->ready() || !$this->db->field_exists('due_reason', 'db_vehicle_service_records') || !$this->db->field_exists('vehicle_id', 'db_sales')) return;
            $known = $this->db->where('sales_id', $sale_id)->where('service_type', 'tyre_change')->get('db_vehicle_service_records')->row();
            $sale = $this->db->select('id, store_id, sales_code, sales_date, sales_status, customer_id, vehicle_id')->where('id', $sale_id)->get('db_sales')->row();
            $lines = $sale && $sale->sales_status === 'Final' && (int)$sale->vehicle_id > 0 ? $this->_tyres_kept($sale) : [];
            if (!$lines) {
                if ($known) $this->db->where('id', (int)$known->id)->delete('db_vehicle_service_records');
                return;
            }
            // A record staff removed stays removed.
            if ($known && (int)$known->is_deleted === 1) return;
            $notes = implode(', ', $lines).' ('.$sale->sales_code.')';
            if ($known && (int)$known->vehicle_id === (int)$sale->vehicle_id && $known->service_date === $sale->sales_date) {
                $this->save(['notes' => $notes, 'customer_id' => (int)$sale->customer_id], (int)$known->id);
                return;
            }
            if (!mp_vehicle_register_mode(mp_get_store_profile((int)$sale->store_id)['industry_type'] ?? '')) return;
            $cfg = $this->reminder_config((int)$sale->store_id);
            $check = (int)($cfg->tyre_check_months ?? 6); $replace = (int)($cfg->tyre_replace_months ?? 36);
            $due = function ($months) use ($sale) { return $months > 0 ? date('Y-m-d', strtotime($sale->sales_date.' +'.$months.' months')) : null; };
            $this->save([
                'store_id' => (int)$sale->store_id, 'vehicle_id' => (int)$sale->vehicle_id, 'customer_id' => (int)$sale->customer_id,
                'sales_id' => $sale_id, 'service_type' => 'tyre_change', 'service_date' => $sale->sales_date, 'notes' => $notes,
                'next_due_date' => $due($check) ?: $due($replace),
                'due_reason' => $check > 0 ? 'check' : ($replace > 0 ? 'replace' : null),
                'followup_due_date' => $check > 0 ? $due($replace) : null,
                'last_reminder_slot' => null,
            ], $known ? (int)$known->id : null);
        } catch (Throwable $e) {
            log_message('error', 'Tyre reminder for sale '.$sale_id.' was not filed: '.$e->getMessage());
        }
    }

    /** Tyres on the sale the customer still has, as "4 x Name". */
    private function _tyres_kept($sale) {
        $rows = $this->db->select('si.item_id, i.item_name, SUM(COALESCE(NULLIF(si.base_unit_qty,0), si.sales_qty)) AS qty, MAX(c.category_name) AS category_name', false)
            ->from('db_salesitems si')->join('db_items i', 'i.id = si.item_id', 'inner')->join('db_category c', 'c.id = i.category_id', 'left')
            ->where('si.sales_id', (int)$sale->id)->where('COALESCE(i.service_bit,0) = 0', null, false)
            ->group_by('si.item_id, i.item_name')->get()->result();
        $returned = [];
        foreach ($this->db->select('item_id, SUM(COALESCE(NULLIF(base_unit_qty,0), return_qty)) AS qty', false)->where('sales_id', (int)$sale->id)->group_by('item_id')->get('db_salesitemsreturn')->result() as $r) $returned[(int)$r->item_id] = (float)$r->qty;
        $out = [];
        foreach ($rows as $row) {
            $left = (float)$row->qty - ($returned[(int)$row->item_id] ?? 0);
            if ($left > 0.0001 && mp_is_tyre($row->item_name, $row->category_name)) $out[] = (float)round($left, 2).' x '.$row->item_name;
        }
        return $out;
    }

    /** One entry per vehicle due back, soonest first, with the message ready to send. */
    public function due_list($store_id, $window_days = 30) {
        $out = []; $blocked = $this->suppressions($store_id); $store = get_store_name($store_id);
        foreach ($this->due_for_reminder($window_days, [(int)$store_id], 300) as $r) {
            $vehicle_id = (int)$r->vehicle_id;
            if (isset($out[$vehicle_id])) { $out[$vehicle_id]['record_ids'][] = (int)$r->id; continue; }
            $phone = trim((string)$r->mobile); $digits = preg_replace('/\D+/', '', $phone);
            $stop = isset($blocked['sms'][$digits]) || isset($blocked['all'][$digits]);
            $whatsapp = mp_format_whatsapp_phone($phone);
            $out[$vehicle_id] = [
                'record_ids' => [(int)$r->id], 'customer' => (string)$r->customer_name, 'phone' => $phone,
                'vehicle' => $this->vehicle_label($r), 'why' => $this->due_label($r), 'last' => (string)$r->notes,
                'due' => $r->next_due_date, 'late' => $r->next_due_date < date('Y-m-d'), 'stop' => $stop,
                'link' => !$stop && $whatsapp !== '' ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($this->reminder_text($r, $store)) : '',
            ];
        }
        return array_values($out);
    }

    public function due_label($r) {
        if ($r->service_type !== 'tyre_change') return self::TYPES[$r->service_type] ?? self::TYPES['general'];
        return ($r->due_reason ?? '') === 'replace' ? 'New tyres' : 'Tyre check and rotation';
    }

    /** The same words go out by SMS, by WhatsApp and from the one-tap button. */
    public function reminder_text($r, $store_name) {
        $first = explode(' ', trim((string)$r->customer_name))[0] ?: 'there';
        $vehicle = $this->vehicle_label($r);
        $due = date('d M Y', strtotime((string)$r->next_due_date));
        if ($r->service_type !== 'tyre_change') {
            return 'Hi '.$first.', your '.$vehicle.' is due for service on '.$due.' at '.$store_name.'. Reply here or call to book a slot.';
        }
        $fitted = date('d M Y', strtotime((string)$r->service_date));
        if (($r->due_reason ?? '') === 'replace') {
            return 'Hi '.$first.', the tyres we sold you for your '.$vehicle.' on '.$fitted.' may be due for replacement. Come in for a tread check, or reply here for prices. '.$store_name;
        }
        return 'Hi '.$first.', the tyres we sold you for your '.$vehicle.' on '.$fitted.' are due for a pressure check and rotation around '.$due.'. It helps them last longer. Reply here to book. '.$store_name;
    }

    /** How a reminder names the vehicle to its owner. */
    public function vehicle_label($r) {
        $label = trim($r->make.' '.$r->model) ?: 'vehicle';
        if (!empty($r->year)) $label .= ' '.substr((string)$r->year, -4);
        if (!empty($r->license_plate)) $label .= ' ('.$r->license_plate.')';
        return $label;
    }

    /** Recipients this store must never message, per channel. */
    public function suppressions($store_id) {
        $out = ['email' => [], 'sms' => [], 'all' => []];
        if (!$this->db->table_exists('db_marketing_suppressions')) return $out;
        foreach ($this->db->select('channel, recipient')->where('store_id', (int)$store_id)->where_in('channel', ['email', 'sms', 'all'])->get('db_marketing_suppressions')->result() as $b) {
            $recipient = trim((string)$b->recipient);
            if ($recipient === '') continue;
            $out[$b->channel][$recipient] = true;
            if ($b->channel !== 'email') $out[$b->channel][preg_replace('/\D+/', '', $recipient)] = true;
        }
        return $out;
    }

    /** Can this store send WhatsApp by itself? The one-tap button never needs this. */
    public function whatsapp_connected($store_id) {
        $this->load->library('messaging_client');
        if (!mp_is_central() && $this->messaging_client->managed()) return false;
        return (int)mp_get_store_notification_setting((int)$store_id, 'sms_status', 0) === 3;
    }

    /**
     * Reminder sweep config — one row per store, OFF unless the store chose
     * otherwise (db_vehicle_reminder_config.enabled defaults to 0).
     */
    public function reminder_config($store_id) {
        if (!$this->db->table_exists('db_vehicle_reminder_config')) return null;
        $row = $this->db->where('store_id', (int)$store_id)->get('db_vehicle_reminder_config')->row();
        if ($row) return $row;
        $this->db->insert('db_vehicle_reminder_config', [
            'store_id'   => (int)$store_id,
            'enabled'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->where('store_id', (int)$store_id)->get('db_vehicle_reminder_config')->row();
    }

    public function save_reminder_config($store_id, array $data) {
        $cfg = $this->reminder_config($store_id);
        if (!$cfg) return false;
        unset($data['store_id'], $data['id'], $data['last_sweep_slot']);
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('store_id', (int)$store_id);
        return $this->db->update('db_vehicle_reminder_config', $data);
    }

    public function mark_sweep($store_id, $slot) {
        if (!$this->db->table_exists('db_vehicle_reminder_config')) return false;
        $this->db->where('store_id', (int)$store_id);
        return $this->db->update('db_vehicle_reminder_config', ['last_sweep_slot' => $slot, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}
