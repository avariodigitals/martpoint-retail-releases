<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Store-scoped selection of centrally approved online payment providers. */
class Payment_provider_model extends CI_Model {
	private $providers = array('paystack' => 'Paystack', 'monnify' => 'Monnify', 'nomba' => 'Nomba', 'payaza' => 'Payaza');

	public function options($store_id = null){
		$store_id = (int)($store_id ?: get_current_store_id());
		$this->load->model('paystack_model', 'provider_paystack');
		$this->load->model('monnify_model', 'provider_monnify');
		$this->load->model('nomba_model', 'provider_nomba');
		$this->load->model('payaza_model', 'provider_payaza');
		$out = array();
		foreach($this->providers as $key => $label){
			$ready = false;
			if($key === 'paystack'){
				$settings = $this->provider_paystack->get_settings($store_id);
				$account = $this->provider_paystack->get_payout_account($store_id);
				$ready = $settings && (int)($settings->enabled ?? 0) === 1
					&& (!isset($settings->configured) ? !empty($settings->secret_key) : !empty($settings->configured))
					&& $account && !empty($account->provider_subaccount_code) && (int)$account->enabled === 1
					&& !empty($account->provider_verified);
			} elseif($key === 'monnify'){
				$settings = $this->provider_monnify->get_settings($store_id);
				$account = $this->provider_monnify->get_payout_account($store_id);
				$ready = $settings && (int)($settings->enabled ?? 0) === 1
					&& !empty($settings->api_key) && !empty($settings->secret_key) && !empty($settings->contract_code)
					&& $account && !empty($account->provider_subaccount_code) && (int)$account->enabled === 1
					&& !empty($account->provider_verified);
			} elseif($key === 'nomba'){
				$settings = $this->provider_nomba->get_settings($store_id);
				$account = $this->provider_nomba->get_store_account($store_id);
				$ready = $settings && (int)($settings->enabled ?? 0) === 1
					&& !empty($settings->api_key) && !empty($settings->secret_key) && !empty($settings->contract_code)
					&& $account && !empty($account->account_id) && (int)$account->enabled === 1
					&& (int)$account->provider_verified === 1;
			} elseif($key === 'payaza'){
				$ready = $this->provider_payaza->is_ready($store_id);
			}
			if($ready) $out[$key] = $label;
		}
		return $out;
	}

	public function preferred($store_id = null, $require_ready = true){
		$store_id = (int)($store_id ?: get_current_store_id());
		if(!$this->db->table_exists('db_store_payment_preferences')) return 'paystack';
		$row = $this->db->where('store_id', $store_id)->get('db_store_payment_preferences')->row();
		$preferred = $row ? strtolower((string)$row->preferred_provider) : 'paystack';
		if(!$require_ready) return isset($this->providers[$preferred]) ? $preferred : 'paystack';
		$options = $this->options($store_id);
		if(isset($options[$preferred])) return $preferred;
		return count($options) ? (string)key($options) : '';
	}

	public function save_preferred($store_id, $provider, $updated_by = 0){
		$store_id = (int)$store_id;
		$provider = strtolower(trim((string)$provider));
		if($store_id <= 0 || !isset($this->providers[$provider])){
			return array('status'=>false, 'message'=>'Choose a supported payment provider.');
		}
		$options = $this->options($store_id);
		if(!isset($options[$provider])){
			return array('status'=>false, 'message'=>$this->providers[$provider].' is not ready for this store. Enable it centrally and verify the store payout account first.');
		}
		$row = array('store_id'=>$store_id, 'preferred_provider'=>$provider,
			'updated_by'=>(int)$updated_by ?: null, 'updated_at'=>date('Y-m-d H:i:s'));
		$existing = $this->db->where('store_id', $store_id)->get('db_store_payment_preferences')->row();
		$ok = $existing
			? $this->db->where('store_id', $store_id)->update('db_store_payment_preferences', $row)
			: $this->db->insert('db_store_payment_preferences', $row);
		return $ok
			? array('status'=>true, 'provider'=>$provider, 'label'=>$this->providers[$provider])
			: array('status'=>false, 'message'=>'Could not save the payment provider choice.');
	}
}
