<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** One account per company, broken down by the vehicles it runs. */
class Fleet_account_model extends CI_Model {

    /** Customers with two or more vehicles on file, or whoever was searched for. */
    public function companies($store_id, $month, $search = '') {
        $store_id = (int)$store_id;
        $bind = array($store_id, $store_id, $month.'-01', date('Y-m-t', strtotime($month.'-01')), $store_id);
        $where = 'v.vehicles >= 2';
        if ($search !== '') {
            $where = '(c.customer_name LIKE ? OR c.mobile LIKE ?)';
            $like = '%'.$search.'%'; $bind[] = $like; $bind[] = $like;
        }
        return $this->db->query("SELECT c.id, c.customer_name, c.mobile, COALESCE(v.vehicles,0) AS vehicles, COALESCE(m.billed,0) AS billed, COALESCE(m.invoices,0) AS invoices,
                COALESCE(c.opening_balance,0) + COALESCE(c.sales_due,0) - COALESCE(c.sales_return_due,0)
                - (SELECT COALESCE(SUM(p.payment),0) FROM db_salespayments p WHERE p.customer_id = c.id AND p.store_id = c.store_id AND p.short_code = 'OPENING BALANCE PAID') AS balance
            FROM db_customers c
            LEFT JOIN (SELECT customer_id, COUNT(*) AS vehicles FROM db_vehicles WHERE store_id = ? AND is_deleted = 0 GROUP BY customer_id) v ON v.customer_id = c.id
            LEFT JOIN (SELECT customer_id, SUM(grand_total) AS billed, COUNT(*) AS invoices FROM db_sales
                       WHERE store_id = ? AND sales_status = 'Final' AND sales_date BETWEEN ? AND ? GROUP BY customer_id) m ON m.customer_id = c.id
            WHERE c.store_id = ? AND c.status = 1 AND $where
            ORDER BY billed DESC, c.customer_name ASC LIMIT 100", $bind)->result();
    }

    /**
     * A month of one company's account. Balances come from the ordinary
     * customer statement, so the two can never disagree.
     */
    public function statement($store_id, $customer_id, $month) {
        $from = $month.'-01'; $to = date('Y-m-t', strtotime($from));
        $this->load->model('Customers_model', 'fleet_customers');
        $account = $this->fleet_customers->get_statement((int)$customer_id, (int)$store_id, $from, $to);
        $sale_ids = array(); $credits = array(); $billed = 0; $credited = 0;
        foreach ($account['rows'] as $row) {
            if ($row['type'] === 'sale') { $sale_ids[] = $row['sales_id']; $billed += $row['debit']; }
            elseif (in_array($row['type'], array('payment', 'return', 'refund'), true)) { $credits[] = $row; $credited += $row['credit'] - $row['debit']; }
        }
        $groups = array();
        foreach ($this->_vehicles($store_id, $customer_id) as $v) $groups[(int)$v->id] = array('label' => $this->_label($v), 'invoices' => array(), 'total' => 0, 'year' => 0);
        $groups[0] = array('label' => 'Not billed to a vehicle', 'invoices' => array(), 'total' => 0, 'year' => 0);
        foreach ($this->_invoices($store_id, $sale_ids) as $invoice) {
            $key = $this->_group($groups, $store_id, (int)$invoice->vehicle_id);
            $groups[$key]['invoices'][] = $invoice; $groups[$key]['total'] += (float)$invoice->grand_total;
        }
        foreach ($this->db->select('COALESCE(vehicle_id,0) AS vehicle_id, SUM(grand_total) AS spent', false)->where('store_id', (int)$store_id)->where('customer_id', (int)$customer_id)->where('sales_status', 'Final')->where('sales_date >=', substr($month, 0, 4).'-01-01')->where('sales_date <=', $to)->group_by('COALESCE(vehicle_id,0)', false)->get('db_sales')->result() as $y) {
            $groups[$this->_group($groups, $store_id, (int)$y->vehicle_id)]['year'] += (float)$y->spent;
        }
        $other = $groups[0]; unset($groups[0]);
        if ($other['invoices'] || $other['year'] > 0) $groups[0] = $other;
        return array('from' => $from, 'to' => $to, 'groups' => array_values($groups), 'credits' => $credits, 'opening' => (float)$account['opening'], 'billed' => $billed, 'credited' => $credited, 'closing' => (float)($account['summary']['closing_balance'] ?? 0));
    }

    /** Invoices keep their vehicle even if it was since removed or sold on. */
    private function _group(array &$groups, $store_id, $vehicle_id) {
        if (isset($groups[$vehicle_id])) return $vehicle_id;
        $v = $this->db->where('id', $vehicle_id)->where('store_id', (int)$store_id)->get('db_vehicles')->row();
        $groups[$vehicle_id] = array('label' => $v ? $this->_label($v) : 'Vehicle no longer on file', 'invoices' => array(), 'total' => 0, 'year' => 0);
        return $vehicle_id;
    }

    private function _vehicles($store_id, $customer_id) {
        return $this->db->where('store_id', (int)$store_id)->where('customer_id', (int)$customer_id)->where('is_deleted', 0)->order_by('license_plate', 'ASC')->get('db_vehicles')->result();
    }

    private function _label($v) {
        return implode(' · ', array_filter(array(trim((string)$v->license_plate), trim($v->make.' '.$v->model)))) ?: 'Vehicle';
    }

    private function _invoices($store_id, array $sale_ids) {
        if (!$sale_ids) return array();
        $lines = array(); $dots = array();
        foreach ($this->db->select('sales_id, salesitems_id, batch_lot')->where_in('sales_id', $sale_ids)->where('qty_allocated > COALESCE(qty_returned,0)', null, false)->get('db_salesitem_batch_allocations')->result() as $a) {
            if (mp_tyre_dot($a->batch_lot)) $dots[(int)$a->salesitems_id][] = trim(str_ireplace('DOT', '', $a->batch_lot));
        }
        foreach ($this->db->select('si.id, si.sales_id, si.sales_qty, i.item_name')->from('db_salesitems si')->join('db_items i', 'i.id = si.item_id', 'left')->where_in('si.sales_id', $sale_ids)->order_by('si.id', 'ASC')->get()->result() as $l) {
            $lines[(int)$l->sales_id][] = (float)$l->sales_qty.' x '.$l->item_name.(isset($dots[(int)$l->id]) ? ' (DOT '.implode(', ', array_unique($dots[(int)$l->id])).')' : '');
        }
        $rows = $this->db->select('s.id, s.sales_code, s.sales_date, s.reference_no, s.grand_total, s.paid_amount, s.vehicle_id, w.warehouse_name')->from('db_sales s')->join('db_warehouse w', 'w.id = s.warehouse_id', 'left')->where('s.store_id', (int)$store_id)->where_in('s.id', $sale_ids)->order_by('s.sales_date', 'ASC')->order_by('s.id', 'ASC')->get()->result();
        foreach ($rows as $row) $row->lines = $lines[(int)$row->id] ?? array();
        return $rows;
    }

    /** The covering message for the statement, in plain text. */
    public function message($customer, $statement, $store_name) {
        $money = function ($n) { return html_entity_decode(strip_tags(mp_format_money($n)), ENT_QUOTES, 'UTF-8'); };
        $text = $customer->customer_name.', your '.date('F Y', strtotime($statement['from'])).' statement from '.$store_name.":\n";
        foreach ($statement['groups'] as $g) if ($g['total'] > 0) $text .= $g['label'].': '.$money($g['total'])."\n";
        return $text.'Brought forward: '.$money($statement['opening'])."\nThis month: ".$money($statement['billed'])."\nPaid and credited: ".$money($statement['credited'])."\nBalance due: ".$money($statement['closing']);
    }
}
