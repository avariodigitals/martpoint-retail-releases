<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Explicit operator repair for the mobile invoice-discount reset defect. */
class Invoice_discount_repair {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?: get_instance()->db;
    }

    /** Use saved document amounts only. Current catalogue prices/dates are irrelevant. */
    public static function plan(array $sale, array $lines, array $payments, $decimals = 2) {
        $factor = pow(10, max(0, min(4, (int)$decimals)));
        $units = function($amount) use ($factor) { return (int)round((float)$amount * $factor); };
        $result = ['eligible'=>false, 'sales_id'=>(int)$sale['id'], 'store_id'=>(int)$sale['store_id'],
            'sales_code'=>$sale['sales_code'], 'old_total'=>(float)$sale['grand_total'],
            'recorded_discount'=>(float)($sale['tot_discount_to_all_amt'] ?? 0)];
        $discount = $units($sale['tot_discount_to_all_amt'] ?? 0);
        if (($sale['sales_status'] ?? '') !== 'Final' || !empty($sale['return_bit']) || !$lines
            || $discount <= 0 || !in_array(strtolower((string)($sale['discount_to_all_type'] ?? '')), ['fixed','in_fixed'], true)
            || $discount !== $units($sale['discount_to_all_input'] ?? 0)) {
            return $result + ['reason'=>'Not an issued fixed-discount invoice with a matching saved discount.'];
        }
        $grossLines = 0;
        foreach ($lines as $line) {
            if ((int)$line['store_id'] !== (int)$sale['store_id'] || (int)$line['sales_id'] !== (int)$sale['id']
                || ($line['sales_status'] ?? '') !== 'Final') {
                return $result + ['reason'=>'Line ownership or status needs review.'];
            }
            $grossLines += (float)$line['total_cost'];
        }
        $gross = $units($grossLines + (float)($sale['other_charges_amt'] ?? 0)
            + (float)($sale['shipping_fee'] ?? 0) - (float)($sale['coupon_amt'] ?? 0)
            + (float)($sale['round_off'] ?? 0));
        $correct = $gross - $discount;
        if ($correct < 0 || $units($sale['grand_total']) !== $gross) {
            return $result + ['reason'=>'Saved total already includes the discount, or document totals need review.'];
        }
        $paid = 0;
        foreach ($payments as $payment) {
            if ((int)$payment['store_id'] !== (int)$sale['store_id'] || (int)$payment['sales_id'] !== (int)$sale['id']) {
                return $result + ['reason'=>'Payment ownership needs review.'];
            }
            if ((int)$payment['status'] === 1 && (int)($payment['confirmation_status'] ?? 1) === 1) {
                $paid += (float)$payment['payment'];
            }
        }
        $paid = $units($paid);
        if ($paid !== $units($sale['paid_amount']) || $paid > $correct) {
            return $result + ['reason'=>'Payments need review; this repair never changes or invents payments.'];
        }
        $result['eligible'] = true;
        return $result + ['reason'=>'Saved total omitted its recorded invoice discount.',
            'new_total'=>$correct / $factor, 'paid_amount'=>$paid / $factor,
            'old_due'=>($gross - $paid) / $factor, 'new_due'=>($correct - $paid) / $factor,
            'new_status'=>$paid === $correct ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid')];
    }

    public function preview($store, $salesId, $decimals = 2) {
        $sale = $this->db->where('id', (int)$salesId)->where('store_id', (int)$store)->get('db_sales')->row_array();
        if (!$sale) throw new RuntimeException('Invoice not found in the specified store.');
        return self::plan($sale,
            $this->db->where('sales_id', (int)$salesId)->get('db_salesitems')->result_array(),
            $this->db->where('sales_id', (int)$salesId)->get('db_salespayments')->result_array(), $decimals);
    }

    /** Expected total must come from the operator-reviewed preview. */
    public function apply($store, $salesId, $expectedTotal, $decimals = 2) {
        if (!$this->db->query('CREATE TABLE IF NOT EXISTS db_invoice_discount_repairs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            store_id INT NOT NULL, sales_id INT NOT NULL,
            before_json LONGTEXT NOT NULL, after_json LONGTEXT NOT NULL,
            repaired_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY invoice_discount_repair (store_id, sales_id)
        ) ENGINE=InnoDB')) throw new RuntimeException('Could not prepare the repair audit table.');
        $this->db->trans_begin();
        try {
            $sale = $this->db->query('SELECT * FROM db_sales WHERE id=? AND store_id=? FOR UPDATE',
                [(int)$salesId, (int)$store])->row_array();
            if (!$sale) throw new RuntimeException('Invoice not found in the specified store.');
            $lines = $this->db->query('SELECT * FROM db_salesitems WHERE sales_id=? FOR UPDATE', [(int)$salesId])->result_array();
            $payments = $this->db->query('SELECT * FROM db_salespayments WHERE sales_id=? FOR UPDATE', [(int)$salesId])->result_array();
            $plan = self::plan($sale, $lines, $payments, $decimals);
            if (!$plan['eligible']) throw new RuntimeException($plan['reason']);
            if (round((float)$expectedTotal, $decimals) !== round((float)$plan['new_total'], $decimals)) {
                throw new RuntimeException('The expected total does not match the locked invoice. Preview it again.');
            }
            $customer = $this->db->query('SELECT * FROM db_customers WHERE id=? AND store_id=? FOR UPDATE',
                [(int)$sale['customer_id'], (int)$store])->row_array();
            if (!$customer) throw new RuntimeException('Invoice customer not found in this store.');
            $changes = ['grand_total'=>$plan['new_total'], 'payment_status'=>$plan['new_status']];
            if (!$this->db->where('id', (int)$salesId)->where('store_id', (int)$store)->update('db_sales', $changes)) {
                throw new RuntimeException('Could not correct the invoice total.');
            }
            $due = $this->db->query("SELECT COALESCE(SUM(grand_total),0)-COALESCE(SUM(paid_amount),0) AS due
                FROM db_sales WHERE customer_id=? AND store_id=? AND sales_status IN ('Final','Opening')",
                [(int)$sale['customer_id'], (int)$store])->row()->due;
            if (!$this->db->where('id', (int)$sale['customer_id'])->where('store_id', (int)$store)
                ->update('db_customers', ['sales_due'=>$due])) throw new RuntimeException('Could not refresh the customer balance.');
            if (!$this->db->insert('db_invoice_discount_repairs', [
                'store_id'=>(int)$store, 'sales_id'=>(int)$salesId,
                'before_json'=>json_encode(['invoice'=>$sale, 'customer_sales_due'=>$customer['sales_due']]),
                'after_json'=>json_encode(['invoice'=>array_replace($sale, $changes), 'customer_sales_due'=>$due]),
            ]) || !$this->db->trans_status()) throw new RuntimeException('Could not retain the repair audit record.');
            if (!$this->db->trans_commit()) throw new RuntimeException('Could not commit the repair.');
            return $plan;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
    }
}
