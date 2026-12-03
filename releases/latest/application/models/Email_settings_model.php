<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Email Settings Model
 * Manages email provider configuration per store.
 * Settings are stored in db_store columns for backward compatibility.
 */
class Email_settings_model extends CI_Model {

	public function __construct(){
		parent::__construct();
		$this->ensureTable();
	}

	/**
	 * db_store has hit MySQL's InnoDB row-size ceiling (too many VARCHAR
	 * columns accumulated over years of feature additions), so email
	 * provider settings live in their own dedicated table instead of
	 * being bolted onto db_store.
	 */
	private function ensureTable(){
		if(!$this->db->table_exists('db_email_settings')){
			log_message('error', 'Missing required table: db_email_settings. Run the 4.0.2 migration via login.');
		}
	}

	/**
	 * Get email settings for a store
	 * @param int $storeId
	 * @return array
	 */
	public function getSettings($storeId = NULL){
		if(empty($storeId)){
			$storeId = get_current_store_id();
		}

		$row = $this->db->where('id', $storeId)->get('db_store')->row();
		if(!$row){
			return $this->defaultSettings();
		}

		$cfg = $this->db->where('store_id', $storeId)->get('db_email_settings')->row();
		// saveSettings writes SMTP credentials to the modular table. Read the
		// same source so Central does not keep using stale db_store credentials.
		if($this->db->table_exists('db_store_notification_settings')){
			$notification=$this->db->where('store_id',$storeId)->get('db_store_notification_settings')->row();
			if($notification) foreach(array('smtp_status','smtp_host','smtp_port','smtp_user','smtp_pass') as $field){
				if(isset($notification->$field)) $row->$field=$notification->$field;
			}
		}

		$fromEmail = !empty($cfg->email_from_email) ? trim((string)$cfg->email_from_email) : trim((string)($row->smtp_user ?? ''));
		// Store mail replies must reach the fleet's registered business email.
		$replyTo = trim((string)($row->email ?? ''));
		if(!filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $replyTo = '';

		return [
			'provider'        => !empty($cfg->email_provider) ? $cfg->email_provider : 'smtp',
			'from_name'       => !empty($cfg->email_from_name) ? $cfg->email_from_name : ($row->store_name ?? 'MartPoint Retail'),
			'from_email'      => $fromEmail,
			'reply_to'        => $replyTo,
			'smtp_status'     => (int)($row->smtp_status ?? 0),
			'smtp_host'       => $row->smtp_host ?? '',
			'smtp_port'       => $row->smtp_port ?? '',
			'smtp_user'       => $row->smtp_user ?? '',
			'smtp_pass'       => $row->smtp_pass ?? '',
			'smtp_crypto'     => !empty($cfg->smtp_crypto) ? $cfg->smtp_crypto : '',
			'resend_api_key'  => $cfg->resend_api_key ?? '',
			'resend_from_email'=> $cfg->resend_from_email ?? '',
			'resend_from_name'=> $cfg->resend_from_name ?? '',
		];
	}

	public function defaultSettings(){
		return [
			'provider'         => 'smtp',
			'from_name'        => 'MartPoint Retail',
			'from_email'       => '',
			'reply_to'         => '',
			'smtp_status'      => 0,
			'smtp_host'        => '',
			'smtp_port'        => '',
			'smtp_user'        => '',
			'smtp_pass'        => '',
			'smtp_crypto'      => '',
			'resend_api_key'   => '',
			'resend_from_email'=> '',
			'resend_from_name' => '',
		];
	}

	/**
	 * Get provider-specific config array for the adapter
	 */
	public function getProviderConfig($provider, $storeId = NULL){
		if(empty($storeId)){
			$storeId = get_current_store_id();
		}
		$settings = $this->getSettings($storeId);

		if($provider === 'smtp'){
			return [
				'smtp_host'   => $settings['smtp_host'],
				'smtp_port'   => $settings['smtp_port'],
				'smtp_user'   => $settings['smtp_user'],
				'smtp_pass'   => $settings['smtp_pass'],
				'smtp_crypto' => $settings['smtp_crypto'],
				'from_name'   => $settings['from_name'],
				'from_email'  => $settings['from_email'],
			];
		}

		if($provider === 'resend'){
			return [
				'resend_api_key'    => $settings['resend_api_key'],
				'resend_from_email' => $settings['resend_from_email'] ?: $settings['from_email'],
				'resend_from_name'  => $settings['resend_from_name'] ?: $settings['from_name'],
			];
		}

		return [];
	}

	/**
	 * Save email settings
	 * @param int $storeId
	 * @param array $data
	 * @return bool
	 */
	public function saveSettings($storeId, array $data){
		$storeFields = ['smtp_status','smtp_host','smtp_port','smtp_user','smtp_pass'];
		$emailFields = [
			'email_provider','email_from_name','email_from_email',
			'smtp_crypto','resend_api_key','resend_from_email','resend_from_name'
		];

		$storeUpdate = [];
		foreach($storeFields as $key){
			if(array_key_exists($key, $data)){
				$storeUpdate[$key] = $data[$key];
			}
		}

		$emailUpdate = [];
		foreach($emailFields as $key){
			if(array_key_exists($key, $data)){
				$emailUpdate[$key] = $data[$key];
			}
		}

		$ok = TRUE;

		// Write SMTP settings to the modular notification table instead of db_store
		if(!empty($storeUpdate)){
			if($this->db->table_exists('db_store_notification_settings')){
				$exists = $this->db->where('store_id', $storeId)->get('db_store_notification_settings')->row();
				if($exists){
					$ok = $this->db->where('store_id', $storeId)->update('db_store_notification_settings', $storeUpdate) && $ok;
				} else {
					$storeUpdate['store_id'] = $storeId;
					$ok = $this->db->insert('db_store_notification_settings', $storeUpdate) && $ok;
				}
			} else {
				// Fallback for legacy installations without the modular table
				$ok = $this->db->where('id', $storeId)->update('db_store', $storeUpdate) && $ok;
			}
		}

		if(!empty($emailUpdate)){
			$exists = $this->db->where('store_id', $storeId)->get('db_email_settings')->row();
			if($exists){
				$ok = $this->db->where('store_id', $storeId)->update('db_email_settings', $emailUpdate) && $ok;
			} else {
				$emailUpdate['store_id'] = $storeId;
				$ok = $this->db->insert('db_email_settings', $emailUpdate) && $ok;
			}
		}

		return $ok;
	}

	/**
	 * Check if email provider is configured and ready
	 */
	public function isReady($storeId = NULL){
		$this->load->library('messaging_client');
		// Registered fleets dispatch through Central. Missing merchant SMTP
		// credentials must not suppress their receipts before dispatch is tried.
		if(!mp_is_central() && $this->messaging_client->managed()) return TRUE;
		$settings = $this->getSettings($storeId);
		if($settings['provider'] === 'smtp'){
			return !empty($settings['smtp_host']) && !empty($settings['smtp_user']) && !empty($settings['smtp_pass']);
		}
		if($settings['provider'] === 'resend'){
			return !empty($settings['resend_api_key']) && !empty($settings['resend_from_email']);
		}
		return FALSE;
	}
}
