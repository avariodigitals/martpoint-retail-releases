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
		$this->load->model('payment_pricing_model', 'pricing');
		$out = array();
		foreach($this->providers as $key => $label){
			$ready = false;
			$centralSettings = null;
			if($key === 'paystack'){
				$settings = $this->provider_paystack->get_settings($store_id);
				$centralSettings = $settings;
				$account = $this->provider_paystack->get_payout_account($store_id);
				$ready = $settings && (int)($settings->enabled ?? 0) === 1
					&& (!isset($settings->configured) ? !empty($settings->secret_key) : !empty($settings->configured))
					&& $account && !empty($account->provider_subaccount_code) && (int)$account->enabled === 1
					&& !empty($account->provider_verified);
			} elseif($key === 'monnify'){
				$settings = $this->provider_monnify->get_settings($store_id);
				$centralSettings = $settings;
				$account = $this->provider_monnify->get_payout_account($store_id);
				$ready = $settings && (int)($settings->enabled ?? 0) === 1
					&& !empty($settings->api_key) && !empty($settings->secret_key) && !empty($settings->contract_code)
					&& $account && !empty($account->provider_subaccount_code) && (int)$account->enabled === 1
					&& !empty($account->provider_verified);
			} elseif($key === 'nomba'){
				$settings = $this->provider_nomba->get_settings($store_id);
				$centralSettings = $settings;
				$account = $this->provider_nomba->get_store_account($store_id);
				$ready = $settings && (int)($settings->enabled ?? 0) === 1
					&& !empty($settings->api_key) && !empty($settings->secret_key) && !empty($settings->contract_code)
					&& $account && !empty($account->account_id) && (int)$account->enabled === 1
					&& (int)$account->provider_verified === 1;
			} elseif($key === 'payaza'){
				$centralSettings = $this->provider_payaza->get_settings();
				$ready = $this->provider_payaza->is_ready($store_id);
			}
			if($centralSettings && isset($centralSettings->fleet_available) && (int)$centralSettings->fleet_available !== 1) $ready = false;
			if($centralSettings && isset($centralSettings->test_mode) && (int)$centralSettings->test_mode === 0
				&& empty($centralSettings->legacy_live_allowed) && !$this->pricing->provider_approved($key)) $ready = false;
			// Existing Separate Fees flows stay live; Inclusive Fees require Central approvals plus an active quote rule.
			if($this->pricing->provider_config($key)['pricing_model']==='inclusive' && !$this->pricing->inclusive_ready($key)) $ready = false;
			if($ready) $out[$key] = $label;
		}
		return $out;
	}

	/** Providers enabled by this store, limited to the providers Central currently allows. */
	public function enabled_providers($store_id = null){
		$store_id = (int)($store_id ?: get_current_store_id());
		$options = $this->options($store_id);
		if(!$this->db->table_exists('db_store_payment_preferences')) return array();
		$row = $this->db->where('store_id', $store_id)->get('db_store_payment_preferences')->row();
		if(!$row) return array();
		$stored = array();
		if(isset($row->enabled_providers) && trim((string)$row->enabled_providers) !== ''){
			$decoded = json_decode((string)$row->enabled_providers, true);
			if(is_array($decoded)) $stored = $decoded;
		}
		// Upgrade existing single-provider choices without changing the merchant's selection.
		if(!$stored && !empty($row->preferred_provider)) $stored[] = (string)$row->preferred_provider;
		return array_values(array_intersect(array_keys($options), array_unique(array_map('strtolower', $stored))));
	}

	public function is_enabled_for_store($provider, $store_id = null){
		$provider = strtolower(trim((string)$provider));
		return in_array($provider, $this->enabled_providers($store_id), true);
	}

	public function preferred($store_id = null, $require_ready = true){
		$store_id = (int)($store_id ?: get_current_store_id());
		if(!$this->db->table_exists('db_store_payment_preferences')) return 'paystack';
		$row = $this->db->where('store_id', $store_id)->get('db_store_payment_preferences')->row();
		$preferred = $row ? strtolower((string)$row->preferred_provider) : 'paystack';
		if(!$require_ready) return isset($this->providers[$preferred]) ? $preferred : 'paystack';
		$options = $this->options($store_id);
		$enabled = $this->enabled_providers($store_id);
		if(isset($options[$preferred]) && in_array($preferred, $enabled, true)) return $preferred;
		return count($enabled) ? (string)$enabled[0] : '';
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
		$enabled = $this->enabled_providers($store_id);
		if(!in_array($provider, $enabled, true)) $enabled[] = $provider;
		$row = array('store_id'=>$store_id, 'preferred_provider'=>$provider,
			'updated_by'=>(int)$updated_by ?: null, 'updated_at'=>date('Y-m-d H:i:s'));
		if($this->db->field_exists('enabled_providers', 'db_store_payment_preferences')) $row['enabled_providers'] = json_encode($enabled);
		$existing = $this->db->where('store_id', $store_id)->get('db_store_payment_preferences')->row();
		$ok = $existing
			? $this->db->where('store_id', $store_id)->update('db_store_payment_preferences', $row)
			: $this->db->insert('db_store_payment_preferences', $row);
		return $ok
			? array('status'=>true, 'provider'=>$provider, 'label'=>$this->providers[$provider])
			: array('status'=>false, 'message'=>'Could not save the payment provider choice.');
	}

	public function save_enabled_providers($store_id, $providers, $updated_by = 0){
		$store_id = (int)$store_id;
		if($store_id <= 0 || !is_array($providers)) return array('status'=>false, 'message'=>'Choose one or more available payment providers.');
		$options = $this->options($store_id);
		$selected = array_values(array_unique(array_filter(array_map(function($provider){ return strtolower(trim((string)$provider)); }, $providers))));
		foreach($selected as $provider){
			if(!isset($options[$provider])) return array('status'=>false, 'message'=>'A selected provider is no longer available. Refresh the page and try again.');
		}
		if(!$selected) return array('status'=>false, 'message'=>'Enable at least one ready payment provider.');
		if(!$this->db->field_exists('enabled_providers', 'db_store_payment_preferences')) return array('status'=>false, 'message'=>'Run the latest database update before saving payment options.');
		$existing = $this->db->where('store_id', $store_id)->get('db_store_payment_preferences')->row();
		$preferred = $existing && in_array((string)$existing->preferred_provider, $selected, true)
			? (string)$existing->preferred_provider : (string)$selected[0];
		$row = array('store_id'=>$store_id, 'preferred_provider'=>$preferred,
			'enabled_providers'=>json_encode($selected), 'updated_by'=>(int)$updated_by ?: null,
			'updated_at'=>date('Y-m-d H:i:s'));
		$ok = $existing
			? $this->db->where('store_id', $store_id)->update('db_store_payment_preferences', $row)
			: $this->db->insert('db_store_payment_preferences', $row);
		return $ok
			? array('status'=>true, 'providers'=>$selected, 'labels'=>array_intersect_key($options, array_flip($selected)), 'message'=>'Store payment options saved.')
			: array('status'=>false, 'message'=>'Could not save the payment options.');
	}

	public function fee_payer($store_id=null){
		$store_id=(int)($store_id?:get_current_store_id());
		if(!$this->db->table_exists('db_store_payment_preferences') || !$this->db->field_exists('fee_payer','db_store_payment_preferences')) return 'customer';
		$row=$this->db->where('store_id',$store_id)->get('db_store_payment_preferences')->row();
		return $row && $row->fee_payer==='merchant'?'merchant':'customer';
	}

	public function save_fee_payer($store_id,$payer,$updated_by=0){
		$store_id=(int)$store_id;$payer=$payer==='merchant'?'merchant':'customer';
		if($store_id<=0 || !$this->db->field_exists('fee_payer','db_store_payment_preferences')) return array('status'=>false,'message'=>'Run the latest database update before changing fee allocation.');
		$existing=$this->db->where('store_id',$store_id)->get('db_store_payment_preferences')->row();
		$row=array('fee_payer'=>$payer,'updated_by'=>(int)$updated_by?:null,'updated_at'=>date('Y-m-d H:i:s'));
		$ok=$existing?$this->db->where('store_id',$store_id)->update('db_store_payment_preferences',$row):$this->db->insert('db_store_payment_preferences',array_merge($row,array('store_id'=>$store_id,'preferred_provider'=>'paystack')));
		return array('status'=>(bool)$ok,'message'=>$ok?'Fee payer preference saved.':'Could not save fee payer preference.');
	}
}
