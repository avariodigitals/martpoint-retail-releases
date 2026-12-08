<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Snapshots optional Physio bed allocations onto a hosted invoice payment.
 * Provider payout routing stays store-scoped; these IDs are internal ledgers.
 */
class Online_invoice_payment_allocator extends CI_Model {
	public function snapshot(array $paymentRow, $sale){
		if(!$this->isPhysioBill($sale)) return $paymentRow;
		$storeId=(int)$sale->store_id;
		$customerId=(int)$sale->customer_id;
		$this->load->model('Physio_accounts_model','physio_accounts');

		if($this->db->field_exists('physio_account_id','db_salespayments')){
			try { $paymentRow['physio_account_id']=$this->physio_accounts->forCustomer($customerId,$storeId); }
			catch(Throwable $e){
				$paymentRow['physio_account_id']=null;
				log_message('error','Physio online invoice bed-ledger allocation skipped for sale '.(int)$sale->id.': '.$e->getMessage());
			}
		}

		if($this->db->field_exists('account_id','db_salespayments') && $this->physio_accounts->systemEnabled($storeId)){
			$accountId=$this->systemAccountForSale($sale,$storeId,$customerId);
			$paymentRow['account_id']=$accountId ?: null;
			if(!$accountId){
				log_message('error','Physio online invoice '.$sale->sales_code.' has no active internal collection account. Payment remains available; configure or link a bed/outpatient account to post it to Accounts.');
			}
		}
		return $paymentRow;
	}

	/** Post the configured internal account only after a provider confirms funds. */
	public function postConfirmedPayment($payment, $storeId){
		$storeId=(int)$storeId;
		if(!$payment || (int)($payment->store_id ?? 0)!==$storeId || (int)($payment->status ?? 0)!==1
			|| (int)($payment->confirmation_status ?? 0)!==1 || empty($payment->account_id)) return true;
		$accountId=(int)$payment->account_id;
		$account=$this->db->where('id',$accountId)->where('store_id',$storeId)->where('status',1)->where('delete_bit',0)->get('ac_accounts')->row();
		if(!$account){
			log_message('error','Online payment '.$payment->payment_reference.' references an inactive or foreign internal account; invoice confirmation was retained.');
			return true;
		}
		if(!$this->db->table_exists('ac_transactions')) return true;

		$this->db->trans_begin();
		$locked=$this->db->query('SELECT * FROM db_salespayments WHERE id=? AND store_id=? FOR UPDATE',array((int)$payment->id,$storeId))->row();
		if(!$locked || (int)$locked->status!==1 || (int)$locked->confirmation_status!==1){ $this->db->trans_rollback(); return false; }
		$existing=$this->db->where('ref_salespayments_id',(int)$locked->id)->where('store_id',$storeId)
			->where('transaction_type','SALES PAYMENT')->get('ac_transactions')->row();
		if($existing){
			if((int)$existing->credit_account_id!==$accountId){
				$this->db->trans_rollback();
				log_message('error','Online payment GL allocation conflict for payment '.$locked->id.'.');
				return false;
			}
			$this->db->trans_commit();
			return true;
		}
		$row=array(
			'transaction_type'=>'SALES PAYMENT', 'ref_salespayments_id'=>(int)$locked->id,
			'credit_account_id'=>$accountId, 'debit_account_id'=>null,
			'credit_amt'=>(float)$locked->payment, 'debit_amt'=>0,
			'store_id'=>$storeId, 'created_by'=>'Online Payment', 'created_date'=>date('Y-m-d'),
			'transaction_date'=>$locked->payment_date ?: date('Y-m-d'),
			'note'=>$locked->payment_note ?: 'Verified online invoice payment',
			'payment_code'=>$locked->payment_code, 'customer_id'=>(int)$locked->customer_id ?: null,
			'supplier_id'=>null,
		);
		if(!$this->db->insert('ac_transactions',$row) || !$this->db->trans_status()){
			$this->db->trans_rollback();
			return false;
		}
		if(function_exists('update_account_balance') && !update_account_balance($accountId)){
			$this->db->trans_rollback();
			return false;
		}
		$this->db->trans_commit();
		return true;
	}

	private function systemAccountForSale($sale,$storeId,$customerId){
		$context=$this->physio_accounts->systemContext($customerId,$storeId);
		if(!empty($context['bed']) && !empty($context['account']) && !empty($context['account']->id)) return (int)$context['account']->id;

		// For discharged patients, retain the invoice's selected outpatient account,
		// then the most recently charged bed. All are optional fallbacks.
		$candidates=array((int)($sale->physio_system_account_id ?? 0));
		if($this->db->field_exists('physio_account_id','db_salesitems') && $this->db->table_exists('db_physio_payment_accounts')){
			$line=$this->db->select('pa.system_account_id')->from('db_salesitems si')
				->join('db_physio_payment_accounts pa','pa.id=si.physio_account_id AND pa.store_id=si.store_id')
				->where('si.sales_id',(int)$sale->id)->where('si.store_id',$storeId)
				->where('si.physio_account_id IS NOT NULL',null,false)->order_by('si.id','DESC')->limit(1)->get()->row();
			if($line) $candidates[]=(int)$line->system_account_id;
		}
		foreach($candidates as $candidate){
			if(!$candidate) continue;
			$valid=$this->db->where('id',$candidate)->where('store_id',$storeId)->where('status',1)->where('delete_bit',0)->get('ac_accounts')->row();
			if($valid) return (int)$valid->id;
		}

		// Optional clinic-wide online clearing account, if one was configured for
		// the storefront. Never invent or pick an arbitrary account.
		if($this->db->table_exists('db_storefront_settings') && $this->db->field_exists('online_payment_account_id','db_storefront_settings')){
			$settings=$this->db->select('online_payment_account_id')->where('store_id',$storeId)->get('db_storefront_settings')->row();
			$candidate=(int)($settings->online_payment_account_id ?? 0);
			if($candidate){
				$valid=$this->db->where('id',$candidate)->where('store_id',$storeId)->where('status',1)->where('delete_bit',0)->get('ac_accounts')->row();
				if($valid) return (int)$valid->id;
			}
		}
		return 0;
	}

	private function isPhysioBill($sale){
		if(!is_object($sale) || empty($sale->store_id) || empty($sale->customer_id)) return false;
		if(!function_exists('physio_enabled')) $this->load->helper('physio');
		if(!function_exists('physio_enabled') || !physio_enabled((int)$sale->store_id)) return false;
		return !empty($sale->admission_id) || !empty($sale->plan_id) || !empty($sale->encounter_id);
	}
}
