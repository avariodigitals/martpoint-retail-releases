<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sales a credit company pays for later (StaggerPay and the like): what it
 * still owes the shop and what has arrived. Nothing here talks to a provider
 * or posts to the accounts; staff tick off money they have seen.
 */
class Provider_payment_model extends CI_Model {

    public function ready() {
        return $this->db->table_exists('db_provider_settlements') && $this->db->field_exists('settled_later', 'db_payment_modes');
    }

    public function providers($store_id) {
        if (!$this->ready()) return array();
        return $this->db->select('id, name, requires_reference')->where('store_id', (int)$store_id)->where('settled_later', 1)->where('status', 1)->order_by('name', 'ASC')->get('db_payment_modes')->result();
    }

    private function _from($store_id, $branches) {
        $this->db->from('db_salespayments p')
            ->join('db_payment_modes m', 'm.id = p.payment_mode_id AND m.store_id = p.store_id AND m.settled_later = 1', 'inner')
            ->join('db_sales s', "s.id = p.sales_id AND s.sales_status = 'Final'", 'inner')
            ->join('db_customers c', 'c.id = s.customer_id', 'left')
            ->join('db_provider_settlements t', 't.salespayment_id = p.id', 'left')
            ->where('p.store_id', (int)$store_id)->where('p.status', 1)->where('p.payment >', 0);
        if ($branches !== null) $this->db->where_in('s.warehouse_id', $branches ?: array(0));
    }

    public function totals($store_id, $branches = null) {
        $this->db->select("SUM(IF(t.id IS NULL, p.payment, 0)) AS owed, SUM(t.id IS NULL) AS waiting, SUM(IF(t.id IS NULL AND COALESCE(TRIM(p.payment_reference),'') = '', 1, 0)) AS unreferenced,
            SUM(IF(t.id IS NULL, 0, p.payment)) AS settled, SUM(COALESCE(t.received_amount,0)) AS received, SUM(t.id IS NOT NULL) AS done", false);
        $this->_from($store_id, $branches);
        return $this->db->get()->row();
    }

    public function rows($store_id, $received = false, $branches = null) {
        $this->db->select('p.id, p.payment, p.payment_date, p.payment_reference, m.name AS provider, s.id AS sales_id, s.sales_code, c.customer_name, t.received_amount, t.received_date', false);
        $this->_from($store_id, $branches);
        $this->db->where($received ? 't.id IS NOT NULL' : 't.id IS NULL', null, false);
        return $this->db->order_by($received ? 't.received_date' : 'p.payment_date', $received ? 'DESC' : 'ASC')->order_by('p.id', 'ASC')->limit(200)->get()->result();
    }

    private function _payment($store_id, $id, $branches) {
        $this->db->select('p.id, p.payment, p.payment_date, t.id AS settlement_id', false);
        $this->_from($store_id, $branches);
        return $this->db->where('p.id', (int)$id)->get()->row();
    }

    public function receive($store_id, $payment_id, $amount, $date, $branches = null) {
        $payment = $this->_payment($store_id, $payment_id, $branches);
        if (!$payment) throw new InvalidArgumentException('That payment could not be found.');
        if ($payment->settlement_id) throw new InvalidArgumentException('That payment is already marked as received.');
        $amount = round((float)str_replace(',', '', (string)$amount), 2);
        if ($amount <= 0) throw new InvalidArgumentException('Enter the amount that reached your bank.');
        if ($amount > (float)$payment->payment + 0.01) throw new InvalidArgumentException('That is more than the customer\'s purchase of '.store_number_format($payment->payment).'.');
        $day = DateTime::createFromFormat('!Y-m-d', (string)$date);
        if (!$day || $day->format('Y-m-d') !== $date || $date > date('Y-m-d')) throw new InvalidArgumentException('Choose the day the money arrived.');
        if ($date < $payment->payment_date) throw new InvalidArgumentException('The money cannot have arrived before the sale.');
        $this->db->query('INSERT IGNORE INTO db_provider_settlements (store_id, salespayment_id, received_amount, received_date, created_by, created_at) VALUES (?,?,?,?,?,?)', array((int)$store_id, (int)$payment->id, $amount, $date, (int)get_current_user_id() ?: null, date('Y-m-d H:i:s')));
        if ($this->db->affected_rows() < 1) throw new InvalidArgumentException('That payment is already marked as received.');
    }

    public function undo($store_id, $payment_id, $branches = null) {
        $payment = $this->_payment($store_id, $payment_id, $branches);
        if (!$payment || !$payment->settlement_id) throw new InvalidArgumentException('That payment is not marked as received.');
        $this->db->where('id', (int)$payment->settlement_id)->where('store_id', (int)$store_id)->delete('db_provider_settlements');
    }
}
