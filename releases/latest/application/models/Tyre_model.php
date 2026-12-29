<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Counter lookups for tyre dealers: by size, by vehicle, by age. */
class Tyre_model extends CI_Model {

    /** Tyres past this age are shown as aged stock. */
    const AGED_MONTHS = 36;

    /**
     * Find tyres from what a customer says: a size, a vehicle ("corolla 2018"),
     * a plate number, or a brand/product name.
     */
    public function find($store_id, $term, $warehouse_ids = null) {
        $term = trim((string)$term);
        $out = array('mode' => 'name', 'heading' => $term, 'vehicle_id' => 0, 'items' => array());
        if ($term === '') return $out;
        $size = 'COALESCE(v.variant_name, v.attribute_value)';

        $digits = mp_tyre_size_digits($term);
        if ($digits !== '') {
            $like = $digits.'%';
            $rows = $this->_items($store_id, '('.mp_tyre_size_sql($size).' LIKE ? OR (a.variant_id IS NULL OR a.variant_id = 0) AND '.mp_tyre_size_sql('a.item_name').' LIKE ?)', array($like, '%'.$digits.'%'));
            if ($rows) { $out['mode'] = 'size'; $out['items'] = $this->_decorate($store_id, $rows, $warehouse_ids); return $out; }
        }

        $vehicle = $this->_vehicle_context($store_id, $term);
        if ($vehicle) {
            list($label, $vehicle_id, $item_ids) = $vehicle;
            if ($item_ids) {
                // Any brand in a recorded size fits, not only the tyre that was tagged.
                $marks = implode(',', array_fill(0, count($item_ids), '?'));
                $params = array_merge($item_ids, array($store_id), $item_ids);
                $rows = $this->_items($store_id, "(a.id IN ($marks) OR (a.variant_id > 0 AND a.variant_id IN (SELECT x.variant_id FROM db_items x WHERE x.store_id = ? AND x.variant_id > 0 AND x.id IN ($marks))))", $params);
                $out['items'] = $this->_decorate($store_id, $rows, $warehouse_ids);
            }
            $out['mode'] = 'vehicle'; $out['heading'] = $label; $out['vehicle_id'] = $vehicle_id;
            return $out;
        }

        $like = '%'.$term.'%';
        $rows = $this->_items($store_id, "(a.item_name LIKE ? OR br.brand_name LIKE ? OR $size LIKE ? OR a.sku LIKE ? OR a.manufacturer_part_no LIKE ? OR a.oem_reference LIKE ?)", array($like, $like, $like, $like, $like, $like));
        $out['items'] = $this->_decorate($store_id, $rows, $warehouse_ids);
        return $out;
    }

    /** The till reads MRP as retail only when the store keeps separate retail and wholesale prices. */
    private function _price_sql($prefix) {
        return mp_feature_enabled('auto_retail_markup') ? "COALESCE(NULLIF({$prefix}mrp,0), {$prefix}sales_price)" : $prefix.'sales_price';
    }

    /** Fitting work sold at the counter, to price the whole job. */
    public function job_services($store_id) {
        return $this->db->select('id, item_name AS name, '.$this->_price_sql('').' AS price', FALSE)->where('store_id', (int)$store_id)
            ->where('status', 1)->where('service_bit', 1)->order_by('item_name', 'ASC')->limit(12)->get('db_items')->result_array();
    }

    /** Stock still on the rack by build date, oldest first. */
    public function aged_stock($store_id, $min_months = self::AGED_MONTHS, $limit = 6) {
        $list = array(); $quantity = 0; $dated = 0;
        foreach ($this->_dated_batches($store_id) as $batch) {
            $dated += $batch['qty'];
            if ($batch['months'] < $min_months) continue;
            $quantity += $batch['qty']; $list[] = $batch;
        }
        usort($list, function ($a, $b) { return $b['months'] <=> $a['months']; });
        return array('quantity' => $quantity, 'dated' => $dated, 'rows' => array_slice($list, 0, (int)$limit));
    }

    private function _dated_batches($store_id, $item_ids = null, $warehouse_ids = null) {
        if (!$this->db->table_exists('db_item_barcodes')) return array();
        if ($item_ids !== null && !$item_ids) return array();
        $this->db->select('b.item_id, b.batch_lot, b.mfg_date, b.qty, b.warehouse_id, a.item_name')
            ->from('db_item_barcodes b')->join('db_items a', 'a.id = b.item_id', 'inner')
            ->where('a.store_id', (int)$store_id)->where('a.status', 1)->where('b.status', 1)->where('b.qty >', 0);
        if ($item_ids !== null) $this->db->where_in('b.item_id', $item_ids);
        if ($warehouse_ids !== null) $this->db->where_in('b.warehouse_id', $warehouse_ids ?: array(0));
        $out = array();
        foreach ($this->db->get()->result() as $row) {
            $dot = mp_tyre_dot($row->batch_lot);
            if (!$dot && !empty($row->mfg_date) && ($built = strtotime($row->mfg_date)) && $built <= time()) {
                $dot = array('week' => (int)date('W', $built), 'year' => (int)date('o', $built), 'months' => (int)floor((time() - $built) / 2629800));
            }
            if (!$dot) continue;
            $out[] = array('item_id' => (int)$row->item_id, 'name' => $row->item_name, 'qty' => (float)$row->qty, 'week' => $dot['week'], 'year' => $dot['year'], 'months' => $dot['months'], 'age' => mp_tyre_age_label($dot['months']));
        }
        return $out;
    }

    /** @return array|null label, customer vehicle id, ids of items recorded as fitting */
    private function _vehicle_context($store_id, $term) {
        if (!$this->db->table_exists('db_item_vehicle_compat')) return null;
        $label = $term; $vehicle_id = 0; $year = 0; $words = array();
        $plate = preg_replace('/[^A-Z0-9]/', '', strtoupper($term));
        if (strlen($plate) >= 5 && $this->db->table_exists('db_vehicles')) {
            $vehicle = $this->db->query("SELECT id, make, model, year, license_plate FROM db_vehicles WHERE store_id = ? AND is_deleted = 0 AND REPLACE(REPLACE(UPPER(license_plate),'-',''),' ','') = ? LIMIT 1", array((int)$store_id, $plate))->row();
            if ($vehicle) {
                $vehicle_id = (int)$vehicle->id; $year = (int)$vehicle->year;
                $label = trim($vehicle->make.' '.$vehicle->model.($year ? ' '.$year : '')).' · '.$vehicle->license_plate;
                $words = preg_split('/\s+/', trim($vehicle->make.' '.$vehicle->model));
            }
        }
        if (!$vehicle_id) {
            foreach (preg_split('/\s+/', $term) as $word) {
                if (!$year && preg_match('/^(19[6-9]\d|20[0-4]\d)$/', $word)) $year = (int)$word; else $words[] = $word;
            }
        }
        if (!$words) return null;
        $sql = 'SELECT DISTINCT item_id FROM db_item_vehicle_compat WHERE store_id = ?'; $params = array((int)$store_id);
        foreach ($words as $word) { $sql .= " AND CONCAT(make,' ',COALESCE(model,'')) LIKE ?"; $params[] = '%'.$word.'%'; }
        if ($year) { $sql .= ' AND (year_from IS NULL OR year_from <= ?) AND (year_to IS NULL OR year_to >= ?)'; $params[] = $year; $params[] = $year; }
        $ids = array_map('intval', array_column($this->db->query($sql.' LIMIT 200', $params)->result_array(), 'item_id'));
        return ($ids || $vehicle_id) ? array($label, $vehicle_id, $ids) : null;
    }

    private function _items($store_id, $condition, $params) {
        $spec = '';
        foreach (array('tyre_pattern', 'tyre_load_index', 'tyre_speed_rating', 'tyre_ply', 'tyre_tier') as $column) {
            // A size option inherits what was recorded once on its tyre line.
            $spec .= $this->db->field_exists($column, 'db_items') ? ", COALESCE(NULLIF(a.$column,''), p.$column) AS $column" : ", NULL AS $column";
        }
        return $this->db->query("SELECT a.id, a.item_name AS name, ".$this->_price_sql('a.')." AS price, a.sales_price AS trade_price, COALESCE(NULLIF(a.item_image,''), p.item_image) AS image,
                br.brand_name AS brand, COALESCE(v.variant_name, v.attribute_value) AS size $spec
            FROM db_items a
            LEFT JOIN db_items p ON p.id = a.parent_id AND p.store_id = a.store_id
            LEFT JOIN db_brands br ON br.id = COALESCE(NULLIF(a.brand_id,0), p.brand_id) AND br.store_id = a.store_id
            LEFT JOIN db_variants v ON v.id = a.variant_id AND v.store_id = a.store_id
            WHERE a.store_id = ? AND a.status = 1 AND COALESCE(a.service_bit,0) = 0 AND COALESCE(a.not_for_sale,0) = 0
              AND NOT EXISTS (SELECT 1 FROM db_items c WHERE c.parent_id = a.id)
              AND $condition
            ORDER BY price ASC, a.item_name ASC LIMIT 60", array_merge(array((int)$store_id), $params))->result_array();
    }

    private function _decorate($store_id, $rows, $warehouse_ids) {
        if (!$rows) return array();
        $ids = array_map('intval', array_column($rows, 'id'));
        $this->db->select('wi.item_id, w.warehouse_name, SUM(wi.available_qty) AS qty')->from('db_warehouseitems wi')
            ->join('db_warehouse w', 'w.id = wi.warehouse_id AND w.status = 1', 'inner')
            ->where('wi.store_id', (int)$store_id)->where_in('wi.item_id', $ids);
        if ($warehouse_ids !== null) $this->db->where_in('wi.warehouse_id', $warehouse_ids ?: array(0));
        $branches = array();
        foreach ($this->db->group_by('wi.item_id, w.id, w.warehouse_name')->order_by('w.id', 'ASC')->get()->result() as $row) {
            $branches[(int)$row->item_id][] = array('name' => $row->warehouse_name, 'qty' => (float)$row->qty);
        }
        $oldest = array();
        foreach ($this->_dated_batches($store_id, $ids, $warehouse_ids) as $batch) {
            $id = $batch['item_id'];
            if (!isset($oldest[$id]) || $batch['months'] > $oldest[$id]['months']) $oldest[$id] = $batch;
        }
        $tiers = mp_tyre_tiers(); $out = array();
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $rating = trim((string)$row['tyre_load_index'].(string)$row['tyre_speed_rating']);
            $ply = trim((string)$row['tyre_ply']);
            $out[] = array(
                'id' => $id, 'name' => $row['name'], 'brand' => (string)$row['brand'], 'size' => (string)$row['size'],
                'price' => (float)$row['price'], 'trade' => (float)$row['trade_price'] < (float)$row['price'] ? (float)$row['trade_price'] : 0, 'tier' => $tiers[$row['tyre_tier']] ?? '',
                'spec' => implode(' · ', array_filter(array($row['tyre_pattern'], $rating, $ply === '' ? '' : (ctype_digit($ply) ? $ply.' ply' : $ply)))),
                'image' => mp_storefront_image_url($row['image']),
                'stock' => array_sum(array_column($branches[$id] ?? array(), 'qty')), 'branches' => $branches[$id] ?? array(),
                'dot' => isset($oldest[$id]) ? 'Week '.$oldest[$id]['week'].', '.$oldest[$id]['year'].' ('.$oldest[$id]['age'].')' : '',
                'aged' => isset($oldest[$id]) && $oldest[$id]['months'] >= self::AGED_MONTHS,
            );
        }
        return $out;
    }
}
