<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * The fitting bay: every car from arrival to handover. Cars arrive on the
 * board from the till (sync_sale) or are added by hand before anyone has paid.
 */
class Fitting_bay_model extends CI_Model {

    const OPEN = array('waiting', 'in_progress', 'ready');
    const NEXT = array('waiting' => 'in_progress', 'in_progress' => 'ready', 'ready' => 'done');
    const BACK = array('in_progress' => 'waiting', 'ready' => 'in_progress');

    public function ready() {
        return $this->db->table_exists('db_fitting_jobs');
    }

    /** Open cars grouped by stage, longest wait first. $branches null = all. */
    public function board($store_id, $branches = null) {
        $out = array_fill_keys(self::OPEN, array());
        if (!$this->ready() || $branches === array()) return $out;
        $store = get_store_name($store_id);
        $this->db->select("j.*, s.sales_code, (COALESCE(s.grand_total,0) - COALESCE(s.paid_amount,0)) AS owing, COALESCE(NULLIF(c.customer_name,''), j.customer_name) AS who,
                COALESCE(NULLIF(c.mobile,''), j.phone) AS tel, v.make, v.model, v.year, COALESCE(NULLIF(v.license_plate,''), j.plate) AS reg, v.mileage AS last_mileage, w.warehouse_name", false)
            ->from('db_fitting_jobs j')
            ->join('db_sales s', 's.id = j.sales_id AND s.store_id = j.store_id', 'left')
            ->join('db_customers c', 'c.id = j.customer_id AND c.store_id = j.store_id', 'left')
            ->join('db_vehicles v', 'v.id = j.vehicle_id AND v.store_id = j.store_id', 'left')
            ->join('db_warehouse w', 'w.id = j.warehouse_id AND w.store_id = j.store_id', 'left')
            ->where('j.store_id', (int)$store_id)->where_in('j.status', self::OPEN);
        if ($branches !== null) $this->db->where_in('j.warehouse_id', $branches);
        foreach ($this->db->order_by('j.created_at', 'ASC')->order_by('j.id', 'ASC')->get()->result() as $job) {
            $since = $job->status === 'ready' ? $job->ready_at : ($job->status === 'in_progress' ? $job->started_at : $job->created_at);
            $job->minutes = max(0, (int)floor((time() - strtotime((string)$since)) / 60));
            $job->car = trim($job->make.' '.$job->model.((int)$job->year ? ' '.$job->year : ''));
            $job->link = $job->status === 'ready' ? $this->_ready_link($job, $store) : '';
            $out[$job->status][] = $job;
        }
        return $out;
    }

    private function _ready_link($job, $store) {
        $phone = mp_format_whatsapp_phone(trim((string)$job->tel));
        if ($phone === '') return '';
        $first = explode(' ', trim((string)$job->who))[0] ?: 'there';
        $car = trim(($job->car ?: 'car').($job->reg ? ' ('.$job->reg.')' : ''));
        return 'https://wa.me/'.$phone.'?text='.rawurlencode('Hi '.$first.', your '.$car.' is ready for collection at '.$store.'.');
    }

    public function get($store_id, $id, $branches = null) {
        $job = $this->db->where('store_id', (int)$store_id)->where('id', (int)$id)->get('db_fitting_jobs')->row();
        return $job && ($branches === null || in_array((int)$job->warehouse_id, $branches, true)) ? $job : null;
    }

    /** A car that arrived before anything was sold. */
    public function add($store_id, $branch_id, array $in) {
        $plate = $this->_clean($in['plate'] ?? '', 50); $name = $this->_clean($in['customer_name'] ?? '', 150);
        $work = array_filter(array_map(function ($w) { return $this->_clean($w, 120); }, (array)($in['work'] ?? array())));
        if ($plate === '' && $name === '') throw new InvalidArgumentException('Enter the plate number or the customer name.');
        if (!$work) throw new InvalidArgumentException('Say what the car is here for.');
        $vehicle = $plate === '' ? null : $this->_vehicle_by_plate($store_id, $plate);
        if ($vehicle && $this->db->where('store_id', (int)$store_id)->where('vehicle_id', (int)$vehicle->id)->where_in('status', self::OPEN)->count_all_results('db_fitting_jobs')) {
            throw new InvalidArgumentException($vehicle->license_plate.' is already on the board.');
        }
        $this->db->insert('db_fitting_jobs', array(
            'store_id' => (int)$store_id, 'warehouse_id' => (int)$branch_id, 'plate' => $plate ?: null, 'customer_name' => $name ?: null,
            'phone' => $this->_clean($in['phone'] ?? '', 30) ?: null, 'vehicle_id' => $vehicle ? (int)$vehicle->id : null,
            'customer_id' => $vehicle && (int)$vehicle->customer_id ? (int)$vehicle->customer_id : null,
            'work' => mb_substr(implode(', ', $work), 0, 500), 'status' => 'waiting', 'source' => 'manual',
            'created_by' => (int)get_current_user_id() ?: null, 'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int)$this->db->insert_id();
    }

    private function _vehicle_by_plate($store_id, $plate) {
        $key = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plate));
        if ($key === '') return null;
        return $this->db->query("SELECT id, customer_id, license_plate FROM db_vehicles WHERE store_id = ? AND is_deleted = 0 AND UPPER(REPLACE(REPLACE(COALESCE(license_plate,''),'-',''),' ','')) = ? ORDER BY id DESC LIMIT 1", array((int)$store_id, $key))->row();
    }

    /**
     * Move a car on, back or off the board. The current stage is part of the
     * update, so two people pressing the same button move the car once.
     */
    public function move($job, $action) {
        $now = date('Y-m-d H:i:s');
        if ($action === 'next') $to = self::NEXT[$job->status] ?? null;
        elseif ($action === 'back') $to = self::BACK[$job->status] ?? null;
        else $to = $action === 'remove' && in_array($job->status, self::OPEN, true) ? 'removed' : null;
        if (!$to) throw new InvalidArgumentException('That car has already moved. The board is up to date now.');
        $set = array('status' => $to, 'updated_at' => $now);
        if ($to === 'waiting') $set['started_at'] = null;
        if ($to === 'in_progress') { $set['ready_at'] = null; if (!$job->started_at) $set['started_at'] = $now; }
        if ($to === 'ready') $set['ready_at'] = $now;
        if ($to === 'done' || $to === 'removed') $set['closed_at'] = $now;
        $this->db->where('id', (int)$job->id)->where('store_id', (int)$job->store_id)->where('status', $job->status)->update('db_fitting_jobs', $set);
        if ($this->db->affected_rows() < 1) throw new InvalidArgumentException('Someone else moved that car first.');
        if ($to === 'ready') $this->_file_visit($job);
        return $to;
    }

    public function details($job, array $in) {
        if (!in_array($job->status, self::OPEN, true)) throw new InvalidArgumentException('That car has left the board.');
        $technician = (int)($in['technician_id'] ?? 0); $names = $this->technicians((int)$job->store_id);
        $mileage = preg_replace('/\D/', '', (string)($in['mileage'] ?? ''));
        $set = array(
            'technician_id' => isset($names[$technician]) ? $technician : null, 'technician_name' => $names[$technician] ?? null,
            'bay' => $this->_clean($in['bay'] ?? '', 20) ?: null, 'note' => $this->_clean($in['note'] ?? '', 500) ?: null,
            'mileage' => $mileage !== '' ? min(9999999, (int)$mileage) : null, 'updated_at' => date('Y-m-d H:i:s'),
        );
        $this->db->where('id', (int)$job->id)->where('store_id', (int)$job->store_id)->update('db_fitting_jobs', $set);
        if ($job->status === 'ready') $this->_file_visit($this->get($job->store_id, $job->id));
    }

    /** The customer paid for a car already on the board: keep one card, not two. */
    public function merge($paid, $other) {
        if (!(int)$paid->sales_id || (int)$other->sales_id || (int)$paid->id === (int)$other->id || !in_array($paid->status, self::OPEN, true) || !in_array($other->status, self::OPEN, true) || (int)$paid->store_id !== (int)$other->store_id) {
            throw new InvalidArgumentException('Those two cards cannot be joined.');
        }
        $this->db->trans_start();
        $this->db->where('id', (int)$paid->id)->delete('db_fitting_jobs');
        $this->db->where('id', (int)$other->id)->update('db_fitting_jobs', array('sales_id' => (int)$paid->sales_id, 'work' => $paid->work, 'customer_id' => $paid->customer_id ?: $other->customer_id, 'vehicle_id' => $other->vehicle_id ?: $paid->vehicle_id, 'updated_at' => date('Y-m-d H:i:s')));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) throw new RuntimeException('The cards could not be joined.');
    }

    public function technicians($store_id) {
        $out = array();
        foreach ($this->db->select('id, first_name, last_name, username')->where('store_id', (int)$store_id)->where('status', 1)->order_by('first_name', 'ASC')->limit(40)->get('db_users')->result() as $u) {
            $out[(int)$u->id] = trim($u->first_name.' '.$u->last_name) ?: $u->username;
        }
        return $out;
    }

    /** Who did the work and the mileage belong in the vehicle's history too. */
    private function _file_visit($job) {
        if ((int)$job->vehicle_id && (int)$job->mileage) {
            $this->db->query('UPDATE db_vehicles SET mileage = ? WHERE id = ? AND store_id = ? AND COALESCE(mileage,0) < ?', array((int)$job->mileage, (int)$job->vehicle_id, (int)$job->store_id, (int)$job->mileage));
        }
        $set = array_filter(array('technician_id' => $job->technician_id, 'technician_name' => $job->technician_name, 'mileage_at_service' => $job->mileage));
        if ($set && (int)$job->sales_id && $this->db->table_exists('db_vehicle_service_records')) {
            $this->db->where('store_id', (int)$job->store_id)->where('sales_id', (int)$job->sales_id)->where('is_deleted', 0)->update('db_vehicle_service_records', $set);
        }
    }

    /**
     * Put a sale's car on the board, refresh it, or take it off. Call after the
     * sale has been committed: a problem here is logged, never shown at the till.
     */
    public function sync_sale($sale_id) {
        try {
            $sale_id = (int)$sale_id;
            if ($sale_id < 1 || !$this->ready()) return;
            $job = $this->db->where('sales_id', $sale_id)->get('db_fitting_jobs')->row();
            $sale = $this->db->select('id, store_id, warehouse_id, sales_date, sales_status, source_channel, customer_id, vehicle_id')->where('id', $sale_id)->get('db_sales')->row();
            $work = $sale && $sale->sales_status === 'Final' ? $this->_work($sale) : '';
            $now = date('Y-m-d H:i:s');
            if ($work === '') {
                if (!$job || !in_array($job->status, self::OPEN, true)) return;
                // A car added by hand is still in the yard when its invoice is cancelled.
                $this->db->where('id', (int)$job->id)->update('db_fitting_jobs', $job->source === 'manual' ? array('sales_id' => null, 'updated_at' => $now) : array('status' => 'removed', 'closed_at' => $now, 'updated_at' => $now));
                return;
            }
            $set = array('work' => $work, 'customer_id' => (int)$sale->customer_id ?: null, 'updated_at' => $now);
            if ((int)$sale->vehicle_id) $set['vehicle_id'] = (int)$sale->vehicle_id;
            if ($job) {
                if (in_array($job->status, self::OPEN, true)) $this->db->where('id', (int)$job->id)->update('db_fitting_jobs', $set);
                return;
            }
            // Yesterday's invoice typed in today, and web orders, have no car in the yard.
            if ($sale->sales_date !== date('Y-m-d') || $sale->source_channel === 'web') return;
            if (!mp_vehicle_register_mode(mp_get_store_profile((int)$sale->store_id)['industry_type'] ?? '')) return;
            if ((int)$sale->vehicle_id) {
                $waiting = $this->db->where('store_id', (int)$sale->store_id)->where('vehicle_id', (int)$sale->vehicle_id)->where('sales_id IS NULL', null, false)->where_in('status', self::OPEN)->order_by('id', 'ASC')->get('db_fitting_jobs')->row();
                if ($waiting) {
                    $this->db->where('id', (int)$waiting->id)->update('db_fitting_jobs', $set + array('sales_id' => $sale_id));
                    return;
                }
            }
            $this->db->insert('db_fitting_jobs', $set + array('store_id' => (int)$sale->store_id, 'warehouse_id' => (int)$sale->warehouse_id, 'sales_id' => $sale_id, 'status' => 'waiting', 'source' => 'sale', 'created_by' => (int)get_current_user_id() ?: null, 'created_at' => $now));
        } catch (Throwable $e) {
            log_message('error', 'Fitting bay card for sale '.$sale_id.' was not updated: '.$e->getMessage());
        }
    }

    /**
     * What the bay has to do, or '' when the goods just leave the shop. A
     * fitting service means work; so do tyres sold for a named vehicle.
     */
    private function _work($sale) {
        $rows = $this->db->select('si.item_id, i.item_name, COALESCE(i.service_bit,0) AS service_bit, SUM(COALESCE(NULLIF(si.base_unit_qty,0), si.sales_qty)) AS qty, MAX(c.category_name) AS category_name', false)
            ->from('db_salesitems si')->join('db_items i', 'i.id = si.item_id', 'inner')->join('db_category c', 'c.id = i.category_id', 'left')
            ->where('si.sales_id', (int)$sale->id)->group_by('si.item_id, i.item_name, i.service_bit')->order_by('MIN(si.id)', 'ASC', false)->get()->result();
        $returned = array();
        foreach ($this->db->select('item_id, SUM(COALESCE(NULLIF(base_unit_qty,0), return_qty)) AS qty', false)->where('sales_id', (int)$sale->id)->group_by('item_id')->get('db_salesitemsreturn')->result() as $r) $returned[(int)$r->item_id] = (float)$r->qty;
        $lines = array(); $service = false; $tyre = false;
        foreach ($rows as $row) {
            $left = round((float)$row->qty - ($returned[(int)$row->item_id] ?? 0), 2);
            if ($left <= 0) continue;
            $name = trim(preg_replace('/\s*\(per [a-z]+\)/i', '', $row->item_name));
            if ((int)$row->service_bit === 1) {
                if (preg_match('/deliver|transport|haulage|shipping|waybill/i', $name)) continue;
                $service = true;
            } elseif (mp_is_tyre($row->item_name, $row->category_name)) $tyre = true;
            $lines[] = $left.' x '.$name;
        }
        return $service || ($tyre && (int)$sale->vehicle_id) ? mb_substr(implode(', ', $lines), 0, 500) : '';
    }

    private function _clean($value, $length) {
        return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$value))), 0, $length);
    }
}
