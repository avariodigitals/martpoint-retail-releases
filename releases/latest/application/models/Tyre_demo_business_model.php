<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Gives a Tyre Shop demo three branches and a quarter of believable trading.
 * Everything is fictional and marked created_by = 'demo'. Safe to run again:
 * the trading history is written once.
 */
class Tyre_demo_business_model extends CI_Model {

    const BY = 'demo';
    const DAYS = 90;

    private $store;
    private $cfg;
    private $counters = array();
    private $accounts = array();
    private $modes = array();

    public function seed($store_id) {
        $this->store = (int)$store_id;
        $profile = $this->db->where('store_id', $this->store)->get('db_store_business_profile')->row();
        if ($this->store < 1 || !$profile || $profile->industry_type !== 'tyre_shop') {
            return array('ok' => false, 'error' => 'This store is not on the Tyre Shop business type.');
        }
        if (!$this->db->field_exists('tyre_tier', 'db_items') || !$this->db->field_exists('vehicle_id', 'db_quotation')) {
            return array('ok' => false, 'error' => 'Apply update 4.0.9.395 first.');
        }
        $this->cfg = require APPPATH.'config/tyre_demo_business.php';
        $this->db->trans_begin();
        try {
            $result = $this->_seed();
            if (!$this->db->trans_status()) throw new RuntimeException('The database refused part of the demo data.');
            $this->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            log_message('error', 'Tyre demo business failed for store '.$this->store.': '.$e->getMessage());
            return array('ok' => false, 'error' => $e->getMessage());
        }
    }

    private function _seed() {
        $hq = $this->db->where('store_id', $this->store)->where('status', 1)->order_by('id', 'ASC')->get('db_warehouse')->row();
        if (!$hq) throw new RuntimeException('This store has no active branch.');
        $branches = array((int)$hq->id);
        foreach ($this->cfg['branches'] as $b) {
            $branches[] = $this->_save('db_warehouse', array('warehouse_name' => $b[0]), array('warehouse_type' => 'Custom', 'branch_type' => 'branch', 'is_distribution_center' => 0, 'status' => 1, 'address' => $b[1], 'city' => $b[2], 'state' => 'Lagos', 'country' => 'Nigeria', 'business_hours' => $b[3], 'delivery_fee' => 0, 'pickup_enabled' => 1, 'public_enabled' => 1));
        }
        // Retail and wholesale prices are kept apart, and every demo item carries both.
        // The industry settings row, when present, overrides the business profile.
        foreach (array('db_store_business_profile', 'db_store_industry_settings') as $table) {
            $row = $this->_row($table, array());
            if (!$row) continue;
            $flags = json_decode((string)$row->feature_flags_json, true) ?: array();
            if (!$flags) continue;
            $flags['auto_retail_markup'] = '1';
            $this->_update($table, $row->id, array('feature_flags_json' => json_encode($flags)));
        }
        $services = $this->_services();
        $this->_parts();
        $this->_tyre_line();
        $this->_specs();
        $customers = $this->_customers();
        $vehicles = $this->_vehicles($customers);
        $this->_payment_modes();

        $result = array('ok' => true, 'branches' => count($branches), 'services' => count($services), 'sales' => 0, 'quotations' => 0);
        if ($this->_row('db_sales', array('reference_no' => 'TYRE-DEMO-1'))) { $this->_reminders(); $this->_suite($branches); $result['note'] = 'Trading history already present.'; return $result; }

        mt_srand(4009395); // the same demo every time
        $items = $this->_sellable_items();
        $this->_trade($branches, $items, $services, $customers, $vehicles, $result);
        $this->_stock($branches, $items);
        $this->_quotes($branches, $items, $services, $customers, $vehicles, $result);
        foreach ($this->accounts as $account) update_account_balance($account);
        $this->_reminders(); $this->_suite($branches);
        return $result;
    }

    /* ---------- catalogue ---------- */

    private function _services() {
        $category = $this->_category('Fitting Services'); $ids = array();
        foreach ($this->cfg['services'] as $s) {
            $ids[$s[0]] = array('id' => $this->_item($s[0], array('category_id' => $category, 'sales_price' => $s[1], 'mrp' => $s[1], 'purchase_price' => 0, 'price' => 0, 'service_bit' => 1, 'publish_online' => 0, 'alert_qty' => 0, 'description' => 'Counter fitting service.')), 'price' => $s[1]);
        }
        return $ids;
    }

    private function _parts() {
        $category = $this->_category('Parts & Accessories');
        foreach ($this->cfg['parts'] as $p) {
            $this->_item($p[0], array('category_id' => $category, 'manufacturer_part_no' => $p[1], 'mrp' => $p[2], 'online_price' => $p[2], 'sales_price' => $p[3], 'purchase_price' => $p[4], 'price' => $p[4], 'publish_online' => 1, 'alert_qty' => 4, 'description' => 'Demo part.'));
        }
    }

    private function _tyre_line() {
        $line = $this->cfg['line'];
        $brand = $this->_save('db_brands', array('brand_name' => $line['brand']), array('status' => 1));
        $photo = $this->_photo($line['photo']);
        $common = array('category_id' => $this->_category('Passenger Car Tyres'), 'brand_id' => $brand, 'item_image' => $photo, 'tyre_pattern' => $line['pattern'], 'tyre_tier' => $line['tier'], 'publish_online' => 1, 'alert_qty' => 6, 'description' => 'One tyre line. Choose the size printed on the sidewall.');
        $first = $line['sizes'][0];
        $parent = $this->_item($line['name'], $common + array('item_group' => 'Variants', 'mrp' => $first[1], 'online_price' => $first[1], 'sales_price' => $first[2], 'purchase_price' => $first[3], 'price' => $first[3]));
        foreach ($line['sizes'] as $s) {
            $this->_item($line['name'].' '.$s[0], array('parent_id' => $parent, 'child_bit' => 1, 'variant_id' => $this->_size($s[0]), 'mrp' => $s[1], 'online_price' => $s[1], 'sales_price' => $s[2], 'purchase_price' => $s[3], 'price' => $s[3], 'tyre_load_index' => $s[4], 'tyre_speed_rating' => $s[5]) + $common);
        }
    }

    private function _specs() {
        // Counter staff read MRP as the retail price and sales price as trade.
        $rows = $this->db->where('store_id', $this->store)->where('created_by', self::BY)->where('status', 1)
            ->where('COALESCE(service_bit,0) = 0', null, false)->where('(mrp IS NULL OR mrp = 0)', null, false)->get('db_items')->result();
        foreach ($rows as $item) {
            $retail = (float)$item->sales_price;
            $this->_update('db_items', $item->id, array('mrp' => $retail, 'online_price' => $retail, 'sales_price' => max((float)$item->purchase_price, round($retail * $this->cfg['trade_rate'], -2))));
        }
        foreach ($this->cfg['specs'] as $name => $s) {
            $item = $this->_row('db_items', array('item_name' => $name, 'created_by' => self::BY));
            if (!$item) continue;
            $this->_update('db_items', $item->id, array('brand_id' => $this->_save('db_brands', array('brand_name' => $s[0]), array('status' => 1)), 'variant_id' => $this->_size($s[1]), 'tyre_tier' => $s[2], 'tyre_load_index' => $s[3] ?: null, 'tyre_speed_rating' => $s[4] ?: null, 'tyre_ply' => $s[5] ?: null));
            foreach ($s[6] as $fit) {
                $this->_save('db_item_vehicle_compat', array('item_id' => (int)$item->id, 'make' => strtoupper($fit[0]), 'model' => $fit[1]), array('year_from' => $fit[2], 'year_to' => $fit[3], 'note' => 'Size '.$s[1].'; confirm on the sidewall before fitting', 'created_date' => date('Y-m-d'), 'created_time' => date('H:i:s')));
            }
        }
    }

    private function _customers() {
        $group = 0;
        if ($this->db->table_exists('db_customer_pricing_groups')) {
            $group = $this->_save('db_customer_pricing_groups', array('name' => 'Wholesale'), array('direction' => 'Increase', 'percent' => 0, 'active' => 1, 'updated_at' => date('Y-m-d H:i:s')));
        }
        foreach ($this->cfg['customers'] as $i => $c) {
            $data = array('customer_type' => $c[2], 'mobile' => $c[1], 'payment_terms_days' => $c[3], 'credit_limit' => $c[4], 'city' => 'Lagos', 'address' => 'Demo customer address, Lagos', 'status' => 1, 'pricing_group_id' => $c[2] === 'Wholesale' && $group ? $group : null);
            if (!$this->_row('db_customers', array('customer_name' => $c[0], 'created_by' => self::BY))) {
                $count = $this->_next('db_customers');
                $data += array('count_id' => $count, 'customer_code' => 'CUS/'.$this->store.'/'.str_pad($count, 4, '0', STR_PAD_LEFT), 'created_date' => date('Y-m-d', strtotime('-'.self::DAYS.' days')), 'created_time' => '09:00:00 am');
            }
            $this->_save('db_customers', array('customer_name' => $c[0], 'created_by' => self::BY), $data);
        }
        $out = array();
        foreach ($this->db->where('store_id', $this->store)->where('created_by', self::BY)->where('status', 1)->order_by('id', 'ASC')->get('db_customers')->result() as $c) $out[$c->customer_name] = $c;
        return $out;
    }

    private function _vehicles($customers) {
        foreach ($this->cfg['vehicles'] as $i => $v) {
            if (empty($customers[$v[0]])) continue;
            $this->_save('db_vehicles', array('license_plate' => $v[5]), array('vehicle_code' => 'VH-DEMO-'.($i + 1), 'make' => $v[1], 'model' => $v[2], 'year' => $v[3], 'mileage' => $v[4], 'vehicle_condition' => 'used', 'status' => 'available', 'customer_id' => (int)$customers[$v[0]]->id, 'customer_name' => $v[0], 'price' => 0, 'cost' => 0, 'amount_paid' => 0, 'is_deleted' => 0, 'created_date' => date('Y-m-d')));
        }
        return $this->db->where('store_id', $this->store)->where('is_deleted', 0)->where('customer_id >', 0)->like('license_plate', 'DEMO-', 'after')->order_by('id', 'ASC')->get('db_vehicles')->result();
    }

    /** StaggerPay is recorded as a way to pay; no connection to the provider exists. */
    private function _payment_modes() {
        if (!$this->_row('db_payment_modes', array('code' => 'staggerpay'))) {
            $this->_save('db_payment_modes', array('code' => 'staggerpay'), array('name' => 'StaggerPay', 'description' => 'Customer buys on credit from StaggerPay. Enter the approval reference.', 'enabled' => 1, 'status' => 1, 'sort_order' => 5, 'requires_reference' => 1, 'icon_class' => 'fa fa-calendar-check-o', 'created_date' => date('Y-m-d'), 'created_by' => self::BY));
        }
        foreach ($this->db->where('store_id', $this->store)->where('status', 1)->where('enabled', 1)->order_by('id', 'ASC')->get('db_payment_modes')->result() as $m) {
            $key = stripos($m->name, 'transfer') !== false ? 'transfer' : strtolower($m->code);
            if (!isset($this->modes[$key])) $this->modes[$key] = $m;
        }
        foreach (array('cash' => 'Till', 'bank' => 'Bank') as $key => $word) {
            $account = $this->db->where('store_id', $this->store)->where('status', 1)->like('account_name', $word)->order_by('id', 'ASC')->get('ac_accounts')->row();
            if ($account) $this->accounts[$key] = (int)$account->id;
        }
    }

    /* ---------- trading history ---------- */

    private function _sellable_items() {
        return $this->db->query("SELECT a.id, a.item_name, a.mrp, a.sales_price, a.purchase_price, a.unit_id, a.variant_id, a.manufacturer_part_no, c.category_name FROM db_items a
            LEFT JOIN db_category c ON c.id = a.category_id
            WHERE a.store_id = ? AND a.created_by = ? AND a.status = 1 AND COALESCE(a.service_bit,0) = 0
              AND NOT EXISTS (SELECT 1 FROM db_items x WHERE x.parent_id = a.id) ORDER BY a.id", array($this->store, self::BY))->result();
    }

    private function _trade($branches, $items, $services, $customers, $vehicles, &$result) {
        $retail = array(); $trade = array(); $tyres = array(); $by_name = array();
        foreach ($customers as $name => $c) { if ($c->customer_type === 'Wholesale') $trade[] = $c; else $retail[] = $c; }
        foreach ($items as $i) { $by_name[$i->item_name] = $i; if ($this->_is_tyre($i)) $tyres[] = $i; }
        $fits = $this->_fits($vehicles, $tyres);
        $fitting = $services['Tyre Fitting (per tyre)']; $balance = $services['Wheel Balancing (per wheel)'];
        $n = 0;
        for ($day = self::DAYS; $day >= 0; $day--) {
            $date = date('Y-m-d', strtotime("-$day days"));
            if (date('w', strtotime($date)) === '0') continue;
            // Trade builds towards the end of the period.
            $count = 1 + mt_rand(0, 1) + (mt_rand(0, self::DAYS) > $day ? 1 : 0);
            for ($k = 0; $k < $count; $k++) {
                $n++; $lines = array(); $vehicle = null;
                if ($trade && $n % 6 === 0) {
                    $customer = $trade[intdiv($n, 6) % count($trade)]; $branch = $branches[2]; $type = 'wholesale';
                    $pool = $customer->customer_name === 'Ogba Keke Riders Union' ? array_values(array_filter($tyres, function ($t) { return strpos($t->item_name, 'Keke') !== false || strpos($t->item_name, 'Maxima') !== false; })) : $tyres;
                    foreach ((array)array_rand($pool, min(2, count($pool))) as $key) $lines[] = array($pool[$key], mt_rand(2, 5) * 2, (float)$pool[$key]->sales_price);
                } else {
                    $type = 'retail'; $branch = $branches[mt_rand(0, 9) < 6 ? 1 : 0];
                    if ($fits && $n % 3 === 0) {
                        $fit = $fits[mt_rand(0, count($fits) - 1)]; $vehicle = $fit[0]; $tyre = $fit[1]; $customer = null;
                        foreach ($customers as $c) if ((int)$c->id === (int)$vehicle->customer_id) $customer = $c;
                    } else {
                        $customer = $retail[mt_rand(0, count($retail) - 1)]; $tyre = $tyres[mt_rand(0, count($tyres) - 1)];
                    }
                    $small = preg_match('/Boxer|Pulsar|Keke|Maxima/', $tyre->item_name);
                    $qty = $small ? mt_rand(1, 2) : (mt_rand(0, 2) ? 2 : 4);
                    $lines[] = array($tyre, $qty, (float)$tyre->mrp);
                    if (mt_rand(0, 3)) $lines[] = array($this->_service($fitting, 'Tyre Fitting (per tyre)'), $qty, (float)$fitting['price']);
                    if (!$small && mt_rand(0, 1)) $lines[] = array($this->_service($balance, 'Wheel Balancing (per wheel)'), $qty, (float)$balance['price']);
                    if ($n % 5 === 0) {
                        $extra = array_values(array_filter($items, function ($i) { return !empty($i->manufacturer_part_no); }));
                        if ($extra) { $part = $extra[mt_rand(0, count($extra) - 1)]; $lines[] = array($part, 1, (float)$part->mrp); }
                    }
                }
                $this->_sale($n, $date, $branch, $customer, $vehicle, $type, $lines, $day);
                $result['sales']++;
            }
        }
    }

    private function _sale($n, $date, $branch, $customer, $vehicle, $type, $lines, $age) {
        $total = 0; foreach ($lines as $l) $total += $l[1] * $l[2];
        $credit = $type === 'wholesale' || $n % 17 === 0;
        $days = max(14, (int)$customer->payment_terms_days);
        $paid = $total;
        if ($credit) {
            // Older credit is mostly settled; recent bills are open or part-paid.
            if ($age <= $days) $paid = mt_rand(0, 1) ? 0 : round($total * 0.4, -3);
            elseif (mt_rand(0, 3) === 0) $paid = round($total * 0.6, -3);
        }
        $count = $this->_count('db_sales'); $time = sprintf('%02d:%02d:00', mt_rand(9, 17), mt_rand(0, 59));
        $stamp = array('created_date' => $date, 'created_time' => date('h:i:s a', strtotime($time)), 'created_by' => self::BY, 'status' => 1);
        $sale = $this->_insert('db_sales', $stamp + array('warehouse_id' => $branch, 'count_id' => $count, 'init_code' => 'INV', 'sales_code' => 'INV'.$count, 'reference_no' => 'TYRE-DEMO-'.$n, 'source_channel' => 'walk_in', 'sales_date' => $date, 'due_date' => $credit ? date('Y-m-d', strtotime($date.' +'.$days.' days')) : null, 'sales_status' => 'Final', 'customer_id' => (int)$customer->id, 'vehicle_id' => $vehicle ? (int)$vehicle->id : null, 'discount_to_all_type' => 'in_fixed', 'subtotal' => $total, 'grand_total' => $total, 'sales_note' => '', 'payment_status' => $paid >= $total ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid'), 'paid_amount' => $paid));
        foreach ($lines as $l) {
            $this->_insert('db_salesitems', array('sales_id' => $sale, 'sales_status' => 'Final', 'item_id' => (int)$l[0]->id, 'unit_id' => (int)$l[0]->unit_id, 'unit_name' => 'Piece', 'conversion_factor' => 1, 'price_type' => $type, 'sales_qty' => $l[1], 'base_unit_qty' => $l[1], 'price_per_unit' => $l[2], 'tax_type' => 'Exclusive', 'discount_type' => 'Percentage', 'discount_amt' => 0, 'unit_total_cost' => $l[2], 'total_cost' => $l[1] * $l[2], 'purchase_price' => (float)$l[0]->purchase_price, 'status' => 1));
        }
        if ($paid > 0) {
            $choices = $type === 'wholesale' ? array('transfer') : array('cash', 'transfer', 'pos', 'cash', 'pos', 'staggerpay');
            $choices = array_values(array_filter($choices, function ($c) { return isset($this->modes[$c]); }));
            if (!$choices) return;
            $key = $total < 60000 && isset($this->modes['cash']) && $type !== 'wholesale' ? 'cash' : $choices[$n % count($choices)];
            $mode = $this->modes[$key]; $account = $this->accounts[$key === 'cash' ? 'cash' : 'bank'] ?? null;
            $pay = $this->_count('db_salespayments'); $code = 'SP'.str_pad($pay, 4, '0', STR_PAD_LEFT);
            $payment = $this->_insert('db_salespayments', $stamp + array('count_id' => $pay, 'payment_code' => $code, 'sales_id' => $sale, 'payment_date' => $date, 'payment_type' => $mode->code, 'payment_mode_id' => (int)$mode->id, 'payment' => $paid, 'payment_note' => '', 'payment_reference' => $key === 'staggerpay' ? 'DEMO-SP-'.$n : '', 'confirmation_status' => 1, 'account_id' => $account, 'customer_id' => (int)$customer->id));
            if ($account) $this->_insert('ac_transactions', array('payment_code' => $code, 'transaction_date' => $date, 'transaction_type' => 'SALES PAYMENT', 'credit_account_id' => $account, 'credit_amt' => $paid, 'note' => '', 'created_by' => self::BY, 'created_date' => $date, 'ref_salespayments_id' => $payment, 'customer_id' => (int)$customer->id));
        }
        $this->db->query("UPDATE db_customers SET sales_due = (SELECT COALESCE(SUM(grand_total),0) - COALESCE(SUM(paid_amount),0) FROM db_sales WHERE customer_id = ? AND sales_status = 'Final' AND status = 1), last_purchase_date = ? WHERE id = ?", array((int)$customer->id, $date, (int)$customer->id));
        return $sale;
    }

    /** Opening quantities cover what was sold and leave a realistic shelf. */
    private function _stock($branches, $items) {
        $opened = date('Y-m-d', strtotime('-'.(self::DAYS + 5).' days'));
        $this->db->where('store_id', $this->store)->where('created_by', self::BY)->where('reference_no', 'SA-'.$this->store.'-BAJAJ')->update('db_stockadjustment', array('adjustment_date' => $opened));
        $this->db->where('store_id', $this->store)->where('created_by', self::BY)->where('reference_no', 'ZONAT-DEMO-'.$this->store.'-tyre_shop')->update('db_purchase', array('purchase_date' => $opened, 'warehouse_id' => $branches[0]));
        $opening = array();
        foreach ($branches as $i => $branch) {
            $opening[$branch] = $this->_insert('db_stockadjustment', array('warehouse_id' => $branch, 'reference_no' => 'SA-'.$this->store.'-OPEN-'.($i + 1), 'adjustment_date' => $opened, 'adjustment_note' => 'Demo opening stock', 'created_date' => $opened, 'created_time' => '08:00:00 am', 'created_by' => self::BY, 'status' => 1));
        }
        $this->load->model('pos_model');
        foreach ($items as $index => $item) {
            $low = $index % 7 === 3; // a few lines ready to reorder
            $total = 0;
            foreach ($branches as $i => $branch) {
                $have = (float)get_total_qty_of_warehouse_item($item->id, $branch, $this->store);
                $want = $low ? array(1, 2, 0)[$i] : array(8, 10, 24)[$i] + $index % 5;
                $add = max(0, $want - $have);
                if ($add > 0) $this->_insert('db_stockadjustmentitems', array('warehouse_id' => $branch, 'adjustment_id' => $opening[$branch], 'item_id' => (int)$item->id, 'adjustment_qty' => $add, 'description' => 'Opening stock', 'status' => 1));
                update_warehousewise_items_qty($item->id, $branch, $this->store);
                $left = $have + $add; $total += $left;
                if ($this->_is_tyre($item)) $this->_batches($item, $branch, $left, $index, $i);
            }
            $this->pos_model->update_items_quantity($item->id);
            if ($low) $this->_update('db_items', $item->id, array('alert_qty' => (int)ceil($total) + 4));
        }
    }

    /** Two build dates per shelf, always adding up to the stock figure. */
    private function _batches($item, $branch, $qty, $index, $position) {
        if ($qty <= 0) return;
        $old = $qty >= 4 ? (int)floor($qty / 4) : 0;
        $old_age = $index % 4 === 1 && $position !== 1 ? 40 + $index % 9 : 16 + $index % 8; // months
        foreach (array(array($qty - $old, 4 + $index % 5), array($old, $old_age)) as $lot) {
            if ($lot[0] <= 0) continue;
            $built = strtotime('-'.$lot[1].' months');
            $this->db->insert('db_item_barcodes', array('item_id' => (int)$item->id, 'batch_lot' => 'DOT '.date('W', $built).substr(date('o', $built), 2), 'mfg_date' => date('Y-m-d', $built), 'qty' => $lot[0], 'purchase_price' => $item->purchase_price, 'sales_price' => $item->sales_price, 'mrp' => $item->mrp, 'warehouse_id' => $branch, 'status' => 1, 'created_date' => date('Y-m-d'), 'created_time' => date('H:i:s')));
        }
    }

    private function _quotes($branches, $items, $services, $customers, $vehicles, &$result) {
        $tyres = array_values(array_filter($items, array($this, '_is_tyre'))); $fits = $this->_fits($vehicles, $tyres);
        $fitting = $services['Tyre Fitting (per tyre)'];
        $states = array('issued', 'issued', 'accepted', 'issued', 'declined', 'issued', 'expired', 'accepted');
        foreach (array_slice($fits, 0, count($states)) as $i => $fit) {
            $age = $states[$i] === 'expired' ? 25 : 2 + $i; $date = date('Y-m-d', strtotime("-$age days"));
            $customer = null; foreach ($customers as $c) if ((int)$c->id === (int)$fit[0]->customer_id) $customer = $c;
            $trade = $customer->customer_type === 'Wholesale';
            $qty = preg_match('/Boxer|Pulsar/', $fit[0]->model) ? 2 : (preg_match('/^RE$|Maxima/', $fit[0]->model) ? 3 : 4);
            $lines = array(array($fit[1], $qty, (float)($trade ? $fit[1]->sales_price : $fit[1]->mrp)), array($this->_service($fitting, ''), $qty, (float)$fitting['price']));
            $total = 0; foreach ($lines as $l) $total += $l[1] * $l[2];
            $count = $this->_count('db_quotation');
            $quote = $this->_insert('db_quotation', array('warehouse_id' => $branches[$trade ? 2 : 1], 'count_id' => $count, 'quotation_code' => 'QT'.str_pad($count, 4, '0', STR_PAD_LEFT), 'reference_no' => '', 'quotation_date' => $date, 'expire_date' => date('Y-m-d', strtotime($date.' +14 days')), 'quotation_status' => 'Quotation', 'lifecycle_status' => $states[$i], 'customer_id' => (int)$customer->id, 'vehicle_id' => (int)$fit[0]->id, 'discount_to_all_type' => 'in_fixed', 'subtotal' => $total, 'grand_total' => $total, 'quotation_note' => 'Full set, fitted.', 'created_date' => $date, 'created_time' => '10:00:00 am', 'created_by' => self::BY, 'status' => 1));
            foreach ($lines as $l) $this->_insert('db_quotationitems', array('quotation_id' => $quote, 'quotation_status' => 'Quotation', 'item_id' => (int)$l[0]->id, 'quotation_qty' => $l[1], 'price_per_unit' => $l[2], 'tax_type' => 'Exclusive', 'discount_type' => 'Percentage', 'discount_amt' => 0, 'unit_total_cost' => $l[2], 'total_cost' => $l[1] * $l[2], 'status' => 1));
            $result['quotations']++;
        }
    }

    /** Sell the oldest tyre first, and file the reminders the demo's tyre sales would have earned. */
    private function _reminders() {
        $this->load->model('Inventory_rotation_model', 'demo_rotation');
        $this->demo_rotation->save_method($this->store, Inventory_rotation_model::DOT);
        if (!$this->db->field_exists('tyre_check_months', 'db_vehicle_reminder_config')) return;
        $this->load->model('Vehicle_service_model', 'demo_service');
        // Three months, so a quarter of trading already has customers due back.
        $this->demo_service->save_reminder_config($this->store, array('tyre_check_months' => 3));
        $sales = $this->db->select('id')->where('store_id', $this->store)->where('created_by', self::BY)->where('vehicle_id >', 0)->like('reference_no', 'TYRE-DEMO-', 'after')->get('db_sales')->result();
        foreach ($sales as $sale) $this->demo_service->sync_tyre_sale($sale->id);
        foreach ($this->cfg['due_back'] as $i => $d) {
            $customer = $this->_row('db_customers', array('customer_name' => $d[0], 'created_by' => self::BY, 'status' => 1));
            if (!$customer) continue;
            $vehicle = $this->_save('db_vehicles', array('license_plate' => $d[4]), array('vehicle_code' => 'VH-DUE-'.($i + 1), 'make' => $d[1], 'model' => $d[2], 'year' => $d[3], 'vehicle_condition' => 'used', 'status' => 'available', 'customer_id' => (int)$customer->id, 'customer_name' => $d[0], 'price' => 0, 'cost' => 0, 'amount_paid' => 0, 'is_deleted' => 0, 'created_date' => date('Y-m-d')));
            if ($this->_row('db_vehicle_service_records', array('vehicle_id' => $vehicle))) continue;
            $fitted = date('Y-m-d', strtotime('-'.$d[5].' months +'.($i * 4).' days'));
            $months = $d[7] === 'check' ? 3 : 36;
            $this->_insert('db_vehicle_service_records', array('vehicle_id' => $vehicle, 'customer_id' => (int)$customer->id, 'service_type' => 'tyre_change', 'service_date' => $fitted, 'notes' => $d[6], 'next_due_date' => date('Y-m-d', strtotime($fitted.' +'.$months.' months')), 'due_reason' => $d[7], 'followup_due_date' => $d[7] === 'check' ? date('Y-m-d', strtotime($fitted.' +36 months')) : null, 'created_date' => date('Y-m-d'), 'created_time' => date('H:i:s')));
        }
    }

    /** A working day in the bay, a tyre claim or two, and money StaggerPay still owes. Written once. */
    private function _suite($branches) {
        if (!$this->db->table_exists('db_fitting_jobs') || !$this->db->field_exists('settled_later', 'db_payment_modes')) return;
        // The command line does not know the store's clock; waiting times need it.
        $zone = $this->db->select('timezone')->where('id', $this->store)->get('db_store')->row()->timezone ?? '';
        $zone = trim($zone);
        if (in_array($zone, timezone_identifiers_list(), true)) date_default_timezone_set($zone);
        $mode = $this->_row('db_payment_modes', array('code' => 'staggerpay', 'created_by' => self::BY));
        if ($mode) {
            $this->_update('db_payment_modes', $mode->id, array('settled_later' => 1));
            // StaggerPay settled the older demo sales a week later, less a made-up 3% charge.
            foreach ($this->db->where('store_id', $this->store)->where('payment_mode_id', (int)$mode->id)->where('created_by', self::BY)->where('payment_date <', date('Y-m-d', strtotime('-14 days')))->get('db_salespayments')->result() as $p) {
                if ($this->_row('db_provider_settlements', array('salespayment_id' => (int)$p->id))) continue;
                $this->_insert('db_provider_settlements', array('salespayment_id' => (int)$p->id, 'received_amount' => round($p->payment * 0.97, 2), 'received_date' => date('Y-m-d', strtotime($p->payment_date.' +7 days')), 'created_at' => date('Y-m-d H:i:s')));
            }
        }
        if (!$this->_row('db_fitting_jobs', array())) {
            foreach ($this->cfg['bay'] as $i => $b) {
                $vehicle = $this->_row('db_vehicles', array('license_plate' => $b[0], 'is_deleted' => 0)); $came = time() - $b[3] * 60;
                $this->_insert('db_fitting_jobs', array('warehouse_id' => $branches[1], 'vehicle_id' => $vehicle ? (int)$vehicle->id : null, 'customer_id' => $vehicle ? (int)$vehicle->customer_id : null, 'plate' => $b[0], 'customer_name' => $b[1], 'work' => $b[2], 'status' => $b[4], 'bay' => $b[5] ?: null, 'source' => 'manual', 'created_at' => date('Y-m-d H:i:s', $came), 'started_at' => $b[4] === 'waiting' ? null : date('Y-m-d H:i:s', $came + 600), 'ready_at' => $b[4] === 'ready' ? date('Y-m-d H:i:s', $came + 2400) : null));
            }
        }
        if (!$this->_row('db_warranty_claims', array('claim_kind' => 'tyre'))) {
            $sold = $this->db->select('si.id, si.sales_id, si.item_id, si.price_per_unit, s.customer_id, s.sales_date, i.item_name, c.category_name')->from('db_salesitems si')->join('db_sales s', 's.id = si.sales_id')->join('db_items i', 'i.id = si.item_id')->join('db_category c', 'c.id = i.category_id', 'left')
                ->where('s.store_id', $this->store)->where('s.created_by', self::BY)->where('s.sales_status', 'Final')->where('s.vehicle_id >', 0)->where('COALESCE(i.service_bit,0) = 0', null, false)->order_by('s.id', 'ASC')->get()->result();
            $sold = array_values(array_filter($sold, function ($l) { return mp_is_tyre($l->item_name, $l->category_name); }));
            $n = (int)$this->db->where('store_id', $this->store)->count_all_results('db_warranty_claims');
            foreach ($this->cfg['claims'] as $i => $c) {
                $line = $sold[$i * 3] ?? null; if (!$line) break;
                $when = date('Y-m-d H:i:s', strtotime('-'.$c[5].' days')); $built = strtotime($line->sales_date.' -5 months');
                $claim = $this->_insert('db_warranty_claims', array('claim_code' => 'WC-'.date('ym').'-'.str_pad((string)(++$n), 6, '0', STR_PAD_LEFT), 'claim_kind' => 'tyre', 'sales_id' => (int)$line->sales_id, 'salesitems_id' => (int)$line->id, 'customer_id' => (int)$line->customer_id, 'item_id' => (int)$line->item_id, 'batch_lot' => 'DOT '.date('W', $built).substr(date('o', $built), 2), 'claim_qty' => 1, 'fault_code' => $c[0], 'tread_mm' => $c[1], 'tread_new_mm' => $c[2], 'status' => $c[4], 'issue' => $c[3], 'decision_note' => $c[6], 'received_at' => $when, 'created_at' => $when, 'updated_at' => $when));
                $this->_insert('db_warranty_claim_events', array('claim_id' => $claim, 'to_status' => 'reported', 'note' => $c[3], 'created_at' => $when));
                if ($c[4] !== 'reported') $this->_insert('db_warranty_claim_events', array('claim_id' => $claim, 'from_status' => 'reported', 'to_status' => $c[4], 'note' => $c[6], 'created_at' => date('Y-m-d H:i:s', strtotime($when.' +1 day'))));
            }
        }
    }

    /* ---------- helpers ---------- */

    private function _is_tyre($item) {
        return (int)$item->variant_id > 0 && !preg_match('/\btube\b/i', $item->item_name);
    }

    /** Pair each demo vehicle with a tyre recorded as fitting it. */
    private function _fits($vehicles, $tyres) {
        $ids = array(); foreach ($tyres as $t) $ids[(int)$t->id] = $t;
        $out = array();
        foreach ($vehicles as $v) {
            $rows = $this->db->where('store_id', $this->store)->where('UPPER(make)', strtoupper($v->make))->where('model', $v->model)->order_by('id', 'ASC')->get('db_item_vehicle_compat')->result();
            foreach ($rows as $r) {
                if (!isset($ids[(int)$r->item_id]) || ($r->year_from && $r->year_from > $v->year) || ($r->year_to && $r->year_to < $v->year)) continue;
                $out[] = array($v, $ids[(int)$r->item_id]); break;
            }
        }
        return $out;
    }

    private function _service($service, $name) {
        return (object)array('id' => $service['id'], 'item_name' => $name, 'unit_id' => 0, 'purchase_price' => 0);
    }

    private function _item($name, $data) {
        $where = array('item_name' => $name, 'created_by' => self::BY);
        $data += array('status' => 1);
        if (!$this->_row('db_items', $where)) {
            $count = $this->_next('db_items'); $unit = $this->_row('db_units', array('unit_name' => 'Piece'));
            $data += array('count_id' => $count, 'item_code' => 'IT/'.$this->store.'/'.str_pad($count, 4, '0', STR_PAD_LEFT), 'sku' => 'TYRE-'.$this->store.'-'.$count, 'unit_id' => $unit ? (int)$unit->id : 0, 'stock' => 0, 'item_group' => 'Single', 'service_bit' => 0, 'product_type' => 'physical', 'discount_type' => 'Percentage', 'discount' => 0, 'created_date' => date('Y-m-d'), 'created_time' => date('h:i:s a'));
        }
        $id = $this->_save('db_items', $where, $data);
        if (!$id) throw new RuntimeException('Could not save demo item: '.$name);
        return $id;
    }

    private function _category($name) {
        $data = array('status' => 1);
        if (!$this->_row('db_category', array('category_name' => $name))) {
            $count = $this->_next('db_category');
            $data += array('count_id' => $count, 'category_code' => 'CT/'.$this->store.'/'.str_pad($count, 4, '0', STR_PAD_LEFT), 'description' => $name);
        }
        return $this->_save('db_category', array('category_name' => $name), $data);
    }

    private function _size($size) {
        $id = $this->_save('db_variants', array('variant_name' => $size), array('attribute_type' => 'size', 'attribute_value' => $size, 'status' => 1));
        $this->_save('db_variant_attributes', array('variant_id' => $id), array('attribute_type' => 'size', 'attribute_value' => $size, 'sort_order' => 1));
        return $id;
    }

    private function _photo($photo) {
        $dir = 'uploads/storefront/'.$this->store.'/tyre-demo/';
        if (!is_dir(FCPATH.$dir) && !@mkdir(FCPATH.$dir, 0755, true)) return null;
        foreach (array($photo.'.jpg', $photo.'_thumb.jpg') as $file) {
            if (!is_file(FCPATH.$dir.$file) && !@copy(FCPATH.'theme/images/demo/tyres/'.$file, FCPATH.$dir.$file)) return null;
        }
        return $dir.$photo.'.jpg';
    }

    private function _filter($table, $data) {
        return array_intersect_key($data, array_flip($this->db->list_fields($table)));
    }

    private function _row($table, $where) {
        if (!$this->db->table_exists($table)) return null;
        return $this->db->where('store_id', $this->store)->where($where)->order_by('id', 'ASC')->limit(1)->get($table)->row();
    }

    private function _update($table, $id, $data) {
        $this->db->where('id', (int)$id)->where('store_id', $this->store)->update($table, $this->_filter($table, $data));
    }

    private function _insert($table, $data) {
        $this->db->insert($table, $this->_filter($table, array('store_id' => $this->store) + $data));
        $id = (int)$this->db->insert_id();
        if (!$id) throw new RuntimeException('Could not write to '.$table);
        return $id;
    }

    private function _save($table, $where, $data) {
        if (!$this->db->table_exists($table)) return 0;
        $row = $this->_row($table, $where);
        if ($row) { if ($data) $this->_update($table, $row->id, $data); return (int)$row->id; }
        return $this->_insert($table, $where + $data);
    }

    private function _next($table) {
        return (int)$this->db->query("SELECT COALESCE(MAX(count_id),0)+1 AS n FROM $table WHERE store_id = ?", array($this->store))->row()->n;
    }

    private function _count($table) {
        if (!isset($this->counters[$table])) $this->counters[$table] = $this->_next($table) - 1;
        return ++$this->counters[$table];
    }
}
