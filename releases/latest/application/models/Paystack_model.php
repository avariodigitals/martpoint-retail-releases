<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Paystack_model extends CI_Model {

	var $table = 'db_paystack_settings';
	const DEFAULT_PLATFORM_FEE_PERCENT = 2.0;
	const PLATFORM_FEE_FIXED = 0.0;
	const DEFAULT_PLATFORM_FEE_CAP = 3000.0;
	protected $fleet_credentials_cleared = false;
	protected $fleet_settings_loaded = false;
	protected $fleet_settings_cache = null;

	// Gateway base URL — overridable for sandbox/mocked testing via
	// MP_PAYSTACK_API env var. Production traffic always uses the default.
	private function api_base()
	{
		$base = getenv('MP_PAYSTACK_API');
		return $base ? rtrim($base, '/') : 'https://api.paystack.co';
	}

	/** Read Central's configurable MartPoint percentage, with legacy compatibility. */
	private function configured_platform_fee_percent($settings)
	{
		if(isset($settings->platform_fee_percent)){
			return min(100, max(0, (float)$settings->platform_fee_percent));
		}
		if(isset($settings->platform_fee_type) && strtolower((string)$settings->platform_fee_type) === 'percentage'){
			return min(100, max(0, (float)($settings->platform_fee_value ?? 0)));
		}
		return self::DEFAULT_PLATFORM_FEE_PERCENT;
	}

	/** Read Central's configurable maximum MartPoint charge. */
	private function configured_platform_fee_cap($settings)
	{
		if(isset($settings->platform_fee_cap) && is_numeric($settings->platform_fee_cap)){
			return max(0, (float)$settings->platform_fee_cap);
		}
		return self::DEFAULT_PLATFORM_FEE_CAP;
	}

	/** Use the customer's real email when present, otherwise a private stable Paystack alias. */
	public function checkout_email($email, $store_id, $customer_phone = '', $customer_id = 0, $order_id = 0)
	{
		$email = trim((string)$email);
		if(filter_var($email, FILTER_VALIDATE_EMAIL)) return $email;
		$phone = preg_replace('/\D+/', '', (string)$customer_phone);
		$identity = $phone !== '' ? 'phone:'.$phone : ((int)$customer_id > 0
			? 'customer:'.(int)$customer_id : 'order:'.(int)$order_id);
		$key = (string)$this->config->item('encryption_key');
		if($key === ''){
			try { $token = substr(bin2hex(random_bytes(16)), 0, 28); }
			catch(Throwable $e) { $token = substr(hash('sha256', uniqid((string)$store_id, true)), 0, 28); }
		} else {
			$token = substr(hash_hmac('sha256', (int)$store_id.'|'.$identity, $key), 0, 28);
		}
		return 'checkout-'.$token.'@martpoint.com.ng';
	}

	public function get_settings($store_id = null)
	{
		// Fleets read safe settings from Central and proxy provider API calls
		// through it. Provider secrets remain on Central instead of being copied
		// into each fleet database.
		if(function_exists('mp_is_central') && !mp_is_central()){
			if($this->fleet_settings_loaded) return $this->fleet_settings_cache;
			$this->fleet_settings_loaded = true;
			if(empty($store_id)) { $store_id = get_current_store_id(); }
			$this->load->library('messaging_client');
			$result = $this->messaging_client->paystackSettings((int)$store_id);
			if(empty($result['success']) || !is_array($result['settings'] ?? null)) return null;
			if(!empty($result['settings']['configured'])) $this->clearFleetProviderCredentials();
			$this->fleet_settings_cache = (object)$result['settings'];
			return $this->fleet_settings_cache;
		}
		if($this->db->table_exists('db_payment_gateway_accounts')){
			$central = $this->db->where('provider', 'paystack')->get('db_payment_gateway_accounts')->row();
			if($central){ return $central; }
		}
		if(!function_exists('mp_is_central') || !mp_is_central()) return null;
		if(empty($store_id)) { $store_id = get_current_store_id(); }
		if(!$this->db->table_exists($this->table)) { return null; }
		return $this->db->where('store_id', $store_id)->get($this->table)->row();
	}

	/** Remove keys left behind by older Fleet Manager credential pushes. */
	private function clearFleetProviderCredentials()
	{
		if($this->fleet_credentials_cleared) return;
		$this->fleet_credentials_cleared = true;
		foreach(array('db_payment_gateway_accounts','db_paystack_settings') as $table){
			if(!$this->db->table_exists($table)) continue;
			$clear=array();
			foreach(array('secret_key','public_key','webhook_secret') as $column){
				if($this->db->field_exists($column,$table)) $clear[$column]='';
			}
			if($this->db->field_exists('enabled',$table)) $clear['enabled']=0;
			if(!$clear) continue;
			if($table==='db_payment_gateway_accounts') $this->db->where('provider','paystack')->update($table,$clear);
			else $this->db->update($table,$clear);
		}
	}

	/**
	 * Resolve the store a signed webhook belongs to when the reference has
	 * no local order or payment link. Webhooks carry no session so
	 * get_current_store_id() is empty here — test each enabled account's
	 * webhook secret against the signature; the matching store owns the
	 * event. With no signature match (or no secrets configured) fall back
	 * to the first enabled account, preserving single-store behaviour.
	 */
	public function resolve_webhook_settings($input)
	{
		$sig = isset($_SERVER['HTTP_X_PAYSTACK_SIGNATURE']) ? $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] : '';
		if($this->db->table_exists('db_payment_gateway_accounts')){
			$central = $this->db->where('provider', 'paystack')->where('enabled', 1)->get('db_payment_gateway_accounts')->row();
			if($central){ return $central; }
		}
		$rows = $this->db->where('enabled', 1)->get($this->table)->result();
		foreach($rows as $row){
			if($sig !== '' && $this->webhook_signature_valid($input, $row)){
				return $row;
			}
		}
		return !empty($rows) ? $rows[0] : null;
	}

	public function save_settings($data)
	{
		if(!function_exists('mp_is_central') || !mp_is_central()) return false;
		if($this->db->table_exists('db_payment_gateway_accounts')){
			$table = 'db_payment_gateway_accounts';
			$data['provider'] = 'paystack';
			$existing = $this->db->where('provider', 'paystack')->get('db_payment_gateway_accounts')->row();
		} else {
			$table = $this->table;
			$store_id = get_current_store_id();
			$existing = $this->db->where('store_id', $store_id)->get($table)->row();
			if(!$existing) $data['store_id'] = $store_id;
		}
		// Older Central databases may have the gateway table from migration
		// 4.0.9.264 but not the additive fee columns from 4.0.9.265 yet. Save
		// credentials and mode using the columns that actually exist so bank
		// lookup can be tested without a fee-schema mismatch blocking the save.
		foreach(array_keys($data) as $column){
			if(!$this->db->field_exists($column, $table)) unset($data[$column]);
		}
		if($existing){
			$key = $table === 'db_payment_gateway_accounts' ? 'provider' : 'store_id';
			$value = $table === 'db_payment_gateway_accounts' ? 'paystack' : get_current_store_id();
			return $this->db->where($key, $value)->update($table, $data);
		}
		return $this->db->insert($table, $data);
	}

	public function is_enabled($store_id = null)
	{
		$settings = $this->get_settings($store_id);
		return ($settings && $settings->enabled == 1);
	}

	public function get_secret_key($store_id = null)
	{
		$settings = $this->get_settings($store_id);
		return $settings ? $settings->secret_key : null;
	}

	public function get_public_key($store_id = null)
	{
		$settings = $this->get_settings($store_id);
		return $settings ? $settings->public_key : null;
	}

	public function is_test_mode($store_id = null)
	{
		$settings = $this->get_settings($store_id);
		return ($settings && $settings->test_mode == 1);
	}

	private function api_request($method, $endpoint, $data = null, $store_id = null)
	{
		if(function_exists('mp_is_central') && !mp_is_central()){
			if(empty($store_id)) { $store_id = get_current_store_id(); }
			$this->load->library('messaging_client');
			$result = $this->messaging_client->paystackRequest((int)$store_id, $method, $endpoint, $data);
			if(empty($result['success'])) return array('status'=>false, 'message'=>$result['message'] ?? 'Central could not process the MartPoint Pay request.');
			return array('status'=>!empty($result['status']), 'data'=>$result['data'] ?? array(),
				'raw'=>$result['raw'] ?? array(), 'message'=>$result['message'] ?? null);
		}
		$secret_key = $this->get_secret_key($store_id);
		if(empty($secret_key)){
			return array('status' => false, 'message' => 'MartPoint Pay is not configured');
		}
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $this->api_base() . $endpoint);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
		if($data !== null){ curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data)); }
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			'Authorization: Bearer ' . $secret_key,
			'Content-Type: application/json'
		));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);
		$response = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);
		if($curl_error){ return array('status'=>false, 'message'=>'CURL Error: '.$curl_error); }
		$result = json_decode($response, true);
		if(!is_array($result)){
			return array('status'=>false, 'message'=>'The payment provider returned an invalid response (HTTP '.$http_code.')');
		}
		if($http_code < 200 || $http_code >= 300 || empty($result['status'])){
			return array('status'=>false, 'message'=>$result['message'] ?? 'The payment provider request failed', 'raw'=>$result);
		}
		return array('status'=>true, 'data'=>$result['data'] ?? array(), 'raw'=>$result);
	}

	/** Central-only provider request entry point used by the signed fleet relay. */
	public function central_api_request($method, $endpoint, $data = null, $store_id = null)
	{
		if(!function_exists('mp_is_central') || !mp_is_central()){
			return array('status'=>false, 'message'=>'Paystack provider requests must be handled by Central.');
		}
		return $this->api_request($method, $endpoint, $data, $store_id);
	}

	/** Central messaging purchases settle to MartPoint, without merchant payout splits. */
	public function initialize_messaging_payment($reference, $amount, $email, $callback, $store_id)
	{
		return $this->api_request('POST', '/transaction/initialize', array(
			'reference'=>$reference, 'amount'=>(int)round($amount*100), 'currency'=>'NGN',
			'email'=>$email, 'callback_url'=>$callback, 'metadata'=>array('purpose'=>'martpoint_messaging')
		), $store_id);
	}

	public function generate_payment_link($amount, $email, $metadata = array(), $store_id = null)
	{
		if(empty($store_id)) { $store_id = get_current_store_id(); }
		$email = $this->checkout_email($email, (int)$store_id, $metadata['phone'] ?? '', $metadata['customer_id'] ?? 0, $metadata['sales_id'] ?? ($metadata['order_id'] ?? 0));
		$reference = 'MP_' . uniqid() . '_' . time();
		$split = $this->get_split_config($amount, $store_id);
		if(!$split['status']){ return $split; }
		$providerMetadata = array_merge((array)$metadata, array(
			'martpoint_base_amount' => round((float)$amount, 2),
			'martpoint_platform_fee' => round((float)$split['platform_fee'], 2),
			'martpoint_checkout_amount' => round((float)$split['checkout_amount'], 2),
			'martpoint_fee_policy' => $split['fee_policy'],
		));
		$post_data = array(
			'email' => $email,
			'amount' => (int)round($split['checkout_amount'] * 100), // Includes the Central MartPoint charge.
			'reference' => $reference,
			'callback_url' => base_url('paystack/callback'),
			'metadata' => $providerMetadata
		);
		foreach(array('subaccount','transaction_charge','bearer') as $key){
			if(array_key_exists($key, $split['config'])){ $post_data[$key] = $split['config'][$key]; }
		}
		if(!$this->db->field_exists('checkout_amount', 'db_paystack_payments')
			|| !$this->db->field_exists('checkout_fee_policy', 'db_paystack_payments')){
			return array('status'=>false, 'message'=>'Payment records need a database update before checkout can start.');
		}
		$link_data = array(
			'store_id' => $store_id,
			'customer_email' => $email,
			'amount' => round((float)$amount, 2),
			'checkout_amount' => round((float)$split['checkout_amount'], 2),
			'checkout_fee_policy' => $split['fee_policy'],
			'platform_fee' => round((float)$split['platform_fee'], 2),
			'paystack_reference' => $reference,
			'payment_status' => 'pending',
			'meta_data' => json_encode($providerMetadata),
		);
		if(!$this->db->insert('db_paystack_payments', $link_data)){
			return array('status'=>false, 'message'=>'The payment record could not be saved. Please retry checkout.');
		}

		$result = $this->api_request('POST', '/transaction/initialize', $post_data, $store_id);
		if($result['status']) {
			$data = $result['data'];
			$updated = $this->db->where('paystack_reference', $reference)->where('store_id', (int)$store_id)->update('db_paystack_payments', array(
				'paystack_access_code' => $data['access_code'] ?? null,
				'paystack_authorization_url' => $data['authorization_url'] ?? null,
			));
			if(!$updated){
				return array('status'=>false, 'message'=>'Paystack opened checkout, but MartPoint could not save the secure payment link. Contact the store before retrying.');
			}

			return array(
				'status' => true,
				'reference' => $reference,
				'authorization_url' => $data['authorization_url'] ?? '',
				'access_code' => $data['access_code'] ?? '',
				'platform_fee' => $split['platform_fee'],
				'checkout_amount' => $split['checkout_amount']
			);
		} else {
			$this->db->where('paystack_reference', $reference)->where('store_id', (int)$store_id)
				->update('db_paystack_payments', array('payment_status'=>'failed'));
			$message = isset($result['message']) ? $result['message'] : 'The payment provider returned an unknown error';
			return array('status' => false, 'message' => $message);
		}
	}

	/**
	 * Hosted checkout for an online order that is being paid later, from a link
	 * in an SMS or email. Unlike generate_payment_link (which invents its own
	 * reference and settles through db_paystack_payments for the counter), this
	 * creates a unique reference for this attempt and stores its link to the order
	 * so the callback, webhook and amount checks can reconcile retries safely.
	 */
	public function initialize_online_order_checkout($order, $callback_url)
	{
		$store_id = (int)$order->store_id;
		$settings = $this->get_settings($store_id);
		if(!$settings || empty($settings->public_key)){
			return array('status'=>false, 'message'=>'This store has no card payment set up yet.');
		}
		$amount = (float)$order->grand_total;
		if($amount <= 0){
			return array('status'=>false, 'message'=>'There is nothing left to pay on this order.');
		}
		$email = $this->checkout_email((string)($order->customer_email ?? ''), $store_id,
			(string)($order->customer_phone ?? ''), (int)($order->customer_id ?? 0), (int)$order->id);
		$split = $this->get_split_config($amount, $store_id);
		if(!$split['status']){ return $split; }
		$attempt = $this->create_online_order_payment_attempt($order, $split);
		if(empty($attempt['status'])) return $attempt;
		$post_data = array(
			'email' => $email,
			'amount' => (int)round($split['checkout_amount'] * 100),
			'reference' => $attempt['reference'],
			'callback_url' => $callback_url,
			'metadata' => array(
				'order_id' => (int)$order->id, 'store_id' => $store_id, 'source' => 'rx_invoice_link',
				'martpoint_base_amount' => round($amount, 2),
				'martpoint_platform_fee' => round((float)$split['platform_fee'], 2),
				'martpoint_checkout_amount' => round((float)$split['checkout_amount'], 2),
				'martpoint_fee_policy' => $split['fee_policy'],
			),
		);
		foreach(array('subaccount','transaction_charge','bearer') as $key){
			if(array_key_exists($key, $split['config'])){ $post_data[$key] = $split['config'][$key]; }
		}
		$result = $this->api_request('POST', '/transaction/initialize', $post_data, $store_id);
		if(!$result['status']){
			$this->update_online_order_payment_attempt($attempt['reference'], 'failed', $store_id);
			return array('status'=>false, 'message'=>$result['message'] ?? 'The card payment page could not be opened.');
		}
		$this->update_online_order_payment_attempt($attempt['reference'], 'initialized', $store_id);
		return array('status'=>true,
			'authorization_url' => (string)($result['data']['authorization_url'] ?? ''),
			'reference' => $attempt['reference'],
			'platform_fee' => $split['platform_fee'],
			'checkout_amount' => $split['checkout_amount']);
	}

	/** Return the safe split fields for server- or InlineJS-initialized checkout. */
	public function get_split_config($amount, $store_id = null, $pricing_quote = null)
	{
		$account = $this->get_payout_account($store_id);
		$settings = $this->get_settings($store_id);
		// Central sets the platform fee; each fleet selects whether it is added to
		// checkout or deducted from its payout. Paystack processing-fee pass-through
		// remains the account-level Dashboard setting.
		$amount = max(0, (float)$amount);
		$fee_percent = $this->configured_platform_fee_percent($settings);
		$fee_cap = $this->configured_platform_fee_cap($settings);
		$platform_fee = min($fee_cap, round($amount * $fee_percent / 100, 2));
		$fee_policy = in_array(($account->checkout_fee_policy ?? 'buyer_pays_all'), array('buyer_pays_all','shared'), true)
			? ($account->checkout_fee_policy ?? 'buyer_pays_all') : 'buyer_pays_all';
		$checkout_amount = round($amount + ($fee_policy === 'buyer_pays_all' ? $platform_fee : 0), 2);
		if(is_array($pricing_quote) && !empty($pricing_quote['status'])){
			$platform_fee=(float)$pricing_quote['total_fee'];$fee_policy=$pricing_quote['fee_payer']==='merchant'?'shared':'buyer_pays_all';
			$amount=(float)$pricing_quote['base_amount'];$checkout_amount=(float)$pricing_quote['checkout_amount'];
		}
		if(!$account || empty($account->provider_subaccount_code) || (int)$account->enabled !== 1){
			return array('status'=>false, 'message'=>'This store has no active payout account for online payments.');
		}
		if($platform_fee > $amount){
			return array('status'=>false, 'message'=>'The configured platform fee cannot exceed the payment amount');
		}
		$config = array();
		$config['subaccount'] = $account->provider_subaccount_code;
		// Always send the transaction-level amount, including zero, so a stale
		// percentage_charge saved on an older subaccount cannot override Central.
		$config['transaction_charge'] = (int)round($platform_fee * 100);
		$config['bearer'] = (is_array($pricing_quote) && !empty($pricing_quote['status'])) ? 'account'
			: ((($settings->fee_bearer ?? 'platform') === 'merchant') ? 'subaccount' : 'account');
		return array('status'=>true, 'config'=>$config, 'platform_fee'=>$platform_fee,
			'fee_policy'=>$fee_policy, 'fee_percent'=>$fee_percent, 'fee_cap'=>$fee_cap,
			'base_amount'=>round($amount, 2), 'checkout_amount'=>$checkout_amount, 'payout_account'=>$account);
	}

	/** Create a unique Paystack reference and persist its order/fee snapshot. */
	public function create_online_order_payment_attempt($order, array $split)
	{
		if(!$this->db->table_exists('db_online_order_paystack_attempts')){
			return array('status'=>false, 'message'=>'Online payments need a database update before checkout can start.');
		}
		try {
			$nonce = strtoupper(bin2hex(random_bytes(8)));
		} catch(Throwable $e) {
			$nonce = strtoupper(str_replace('.', '', uniqid('', true)));
		}
		$store_id = (int)$order->store_id;
		$order_id = (int)$order->id;
		$reference = 'MPOS-'.$store_id.'-'.$order_id.'-'.$nonce;
		$now = date('Y-m-d H:i:s');
		$inserted = $this->db->insert('db_online_order_paystack_attempts', array(
			'store_id'=>$store_id,
			'online_order_id'=>$order_id,
			'reference'=>$reference,
			'checkout_amount'=>round((float)$split['checkout_amount'], 2),
			'platform_fee'=>round((float)$split['platform_fee'], 2),
			'fee_policy'=>$split['fee_policy'],
			'status'=>'initializing',
			'created_at'=>$now,
			'updated_at'=>$now,
		));
		if(!$inserted){ return array('status'=>false, 'message'=>'Could not prepare a new payment attempt. Please retry.'); }
		$orderSnapshot = array(
			'paystack_reference'=>$reference,
			'paystack_checkout_amount'=>round((float)$split['checkout_amount'], 2),
			'paystack_platform_fee'=>round((float)$split['platform_fee'], 2),
			'paystack_fee_policy'=>$split['fee_policy'],
		);
		foreach(array_keys($orderSnapshot) as $column){
			if(!$this->db->field_exists($column, 'db_online_orders')){
				$this->db->where('reference', $reference)->update('db_online_order_paystack_attempts', array('status'=>'failed','updated_at'=>$now));
				return array('status'=>false, 'message'=>'Online orders need a database update before checkout can start.');
			}
		}
		if(!$this->db->where('id', $order_id)->where('store_id', $store_id)->update('db_online_orders', $orderSnapshot)){
			$this->db->where('reference', $reference)->update('db_online_order_paystack_attempts', array('status'=>'failed','updated_at'=>$now));
			return array('status'=>false, 'message'=>'Could not save this payment attempt against the order. Please retry.');
		}
		return array('status'=>true, 'reference'=>$reference);
	}

	public function update_online_order_payment_attempt($reference, $status, $store_id)
	{
		if(!$this->db->table_exists('db_online_order_paystack_attempts')) return false;
		return $this->db->where('reference', (string)$reference)->where('store_id', (int)$store_id)
			->update('db_online_order_paystack_attempts', array('status'=>substr((string)$status, 0, 20), 'updated_at'=>date('Y-m-d H:i:s')));
	}

	/** Claim a confirmed failed attempt once so callback retries do not resend owner email. */
	public function claim_online_order_payment_failure($reference, $store_id)
	{
		if(!$this->db->table_exists('db_online_order_paystack_attempts')) return false;
		$this->db->where('reference', (string)$reference)->where('store_id', (int)$store_id)
			->where_not_in('status', array('failed', 'success'))
			->update('db_online_order_paystack_attempts', array('status'=>'failed', 'updated_at'=>date('Y-m-d H:i:s')));
		return $this->db->affected_rows() === 1;
	}

	public function get_payout_account($store_id = null)
	{
		if(empty($store_id)) { $store_id = get_current_store_id(); }
		if(!$this->db->table_exists('db_payment_subaccounts')){ return null; }
		return $this->db->where('provider', 'paystack')->where('store_id', (int)$store_id)
			->get('db_payment_subaccounts')->row();
	}

	/** Return one store's Paystack transactions as a minimal MartPoint Pay statement. */
	public function martpoint_pay_statement($store_id, $page = 1, array $filters = array())
	{
		$store_id = (int)$store_id;
		$page = max(1, (int)$page);
		$queryFilters = array();
		foreach(array('from'=>'from', 'to'=>'to') as $inputKey=>$queryKey){
			$value = trim((string)($filters[$inputKey] ?? ''));
			if($value === '') continue;
			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Africa/Lagos'));
			$errors = DateTimeImmutable::getLastErrors();
			if(!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d') !== $value){
				return array('status'=>false, 'message'=>'Enter valid statement dates.');
			}
			if($queryKey === 'to') $date = $date->setTime(23, 59, 59);
			$queryFilters[$queryKey] = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s\\Z');
		}
		if(isset($queryFilters['from'], $queryFilters['to']) && $queryFilters['from'] > $queryFilters['to']){
			return array('status'=>false, 'message'=>'The start date must be on or before the end date.');
		}
		$status = strtolower(trim((string)($filters['status'] ?? 'success')));
		if(!in_array($status, array('success','failed','abandoned'), true)) $status = 'success';
		$queryFilters['status'] = $status;
		$account = $this->get_payout_account($store_id);
		if(!$account || empty($account->provider_subaccount_code) || (int)$account->enabled !== 1){
			return array('status'=>false, 'message'=>'MartPoint Pay is not active for this store.');
		}
		$query = array_merge(array('subaccount_code'=>(string)$account->provider_subaccount_code, 'perPage'=>50, 'page'=>$page), $queryFilters);
		$endpoint = '/transaction?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
		if(function_exists('mp_is_central') && !mp_is_central()){
			$this->load->library('messaging_client');
			// This also refreshes the Central's store-to-subaccount ownership map
			// for accounts created before the statement endpoint was introduced.
			$route = $this->messaging_client->registerPaystackPayoutRoute(
				$store_id, (string)$account->provider_subaccount_code, true);
			if(empty($route['success'])) return array('status'=>false, 'message'=>$route['message'] ?? 'MartPoint Pay is unavailable.');
			$result = $this->messaging_client->paystackStatement($store_id, $page, $queryFilters);
			if(empty($result['success'])) return array('status'=>false, 'message'=>$result['message'] ?? 'MartPoint Pay statement is unavailable.');
			$transactions = (array)($result['data'] ?? array());
			$meta = (array)($result['meta'] ?? array());
			$summary = (array)($result['summary'] ?? array());
		} else {
			$result = $this->api_request('GET', $endpoint, null, $store_id);
			if(empty($result['status'])) return array('status'=>false, 'message'=>$result['message'] ?? 'MartPoint Pay statement is unavailable.');
			$transactions = (array)($result['data'] ?? array());
			$meta = (array)($result['raw']['meta'] ?? array());
			$summary = array('count'=>0, 'amount'=>0.0, 'currency'=>'NGN');
			$pageCount = max(1, (int)($meta['pageCount'] ?? 1));
			for($summaryPage=1; $summaryPage<=$pageCount; $summaryPage++){
				$summaryItems = $summaryPage === $page ? $transactions : null;
				if($summaryItems === null){
					$summaryQuery = array_merge(array('subaccount_code'=>(string)$account->provider_subaccount_code, 'perPage'=>50, 'page'=>$summaryPage), $queryFilters);
					$summaryResult = $this->api_request('GET', '/transaction?'.http_build_query($summaryQuery, '', '&', PHP_QUERY_RFC3986), null, $store_id);
					if(empty($summaryResult['status'])) return array('status'=>false, 'message'=>'Filtered statement totals could not be confirmed.');
					$summaryItems = (array)($summaryResult['data'] ?? array());
				}
				foreach($summaryItems as $item){
					if(!is_array($item)) continue;
					$summary['count']++;
					$summary['amount'] += ((float)($item['amount'] ?? 0)) / 100;
					if(!empty($item['currency'])) $summary['currency'] = strtoupper((string)$item['currency']);
				}
			}
		}

		$references = array();
		foreach($transactions as $transaction){
			$reference = trim((string)($transaction['reference'] ?? ''));
			if($reference !== '') $references[$reference] = true;
		}
		$orderByReference = array();
		if($references && $this->db->table_exists('db_online_order_paystack_attempts')
			&& $this->db->table_exists('db_online_orders')){
			$attempts = $this->db->select('a.reference,o.id AS order_id,o.order_code')
				->from('db_online_order_paystack_attempts a')
				->join('db_online_orders o', 'o.id=a.online_order_id AND o.store_id=a.store_id', 'left')
				->where('a.store_id', $store_id)->where_in('a.reference', array_keys($references))
				->get()->result();
			foreach($attempts as $attempt) $orderByReference[(string)$attempt->reference] = $attempt;
		}
		if($references && $this->db->table_exists('db_online_orders')
			&& $this->db->field_exists('paystack_reference', 'db_online_orders')){
			$orders = $this->db->select('id AS order_id,order_code,paystack_reference AS reference')
				->where('store_id', $store_id)->where_in('paystack_reference', array_keys($references))
				->get('db_online_orders')->result();
			foreach($orders as $order) if(!isset($orderByReference[(string)$order->reference])) $orderByReference[(string)$order->reference] = $order;
		}

		$rows = array();
		foreach($transactions as $transaction){
			$reference = (string)($transaction['reference'] ?? '');
			$order = $orderByReference[$reference] ?? null;
			$rows[] = array(
				'reference'=>$reference,
				'order_id'=>$order ? (int)$order->order_id : null,
				'order_code'=>$order ? (string)$order->order_code : '',
				'amount'=>((float)($transaction['amount'] ?? 0)) / 100,
				'currency'=>strtoupper((string)($transaction['currency'] ?? '')),
				'status'=>strtolower((string)($transaction['status'] ?? 'unknown')),
				'date'=>(string)(($transaction['paid_at'] ?? '') ?: ($transaction['created_at'] ?? '')),
			);
		}
		return array('status'=>true, 'rows'=>$rows, 'page'=>$page, 'summary'=>$summary,
			'page_count'=>max(1, (int)($meta['pageCount'] ?? $meta['page_count'] ?? 1)),
			'total'=>(int)($meta['total'] ?? count($rows)));
	}

	/** Provider-backed successful payments with only the fleet subaccount's actual net share. */
	public function martpoint_pay_settlements($store_id, $page = 1, array $filters = array())
	{
		$store_id = (int)$store_id;
		$page = max(1, (int)$page);
		$dateFilters = array();
		foreach(array('from'=>'from', 'to'=>'to') as $inputKey=>$queryKey){
			$value = trim((string)($filters[$inputKey] ?? ''));
			if($value === '') continue;
			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Africa/Lagos'));
			$errors = DateTimeImmutable::getLastErrors();
			if(!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d') !== $value)
				return array('status'=>false, 'message'=>'Enter valid settlement dates.');
			if($queryKey === 'to') $date = $date->setTime(23, 59, 59);
			$dateFilters[$queryKey] = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s\\Z');
		}
		if(isset($dateFilters['from'], $dateFilters['to']) && $dateFilters['from'] > $dateFilters['to'])
			return array('status'=>false, 'message'=>'The start date must be on or before the end date.');
		$account = $this->get_payout_account($store_id);
		if(!$account || empty($account->provider_subaccount_code) || (int)$account->enabled !== 1)
			return array('status'=>false, 'message'=>'MartPoint Pay is not active for this store.');

		if(function_exists('mp_is_central') && !mp_is_central()){
			$this->load->library('messaging_client');
			$route = $this->messaging_client->registerPaystackPayoutRoute($store_id, (string)$account->provider_subaccount_code, true);
			if(empty($route['success'])) return array('status'=>false, 'message'=>$route['message'] ?? 'MartPoint Pay is unavailable.');
			$result = $this->messaging_client->paystackSettlements($store_id, $page, array_merge($filters, $dateFilters));
			if(empty($result['success'])) return array('status'=>false, 'message'=>$result['message'] ?? 'Settlement information is unavailable.');
			return array('status'=>true, 'rows'=>(array)($result['rows'] ?? array()), 'page'=>$page,
				'summary'=>(array)($result['summary'] ?? array()),
				'page_count'=>max(1, (int)($result['meta']['pageCount'] ?? 1)), 'total'=>(int)($result['meta']['total'] ?? 0));
		}

		$transactionQuery = array_merge(array('subaccount_code'=>(string)$account->provider_subaccount_code,
			'status'=>'success', 'perPage'=>50, 'page'=>$page), $dateFilters);
		$txResult = $this->api_request('GET', '/transaction?'.http_build_query($transactionQuery, '', '&', PHP_QUERY_RFC3986), null, $store_id);
		if(empty($txResult['status'])) return array('status'=>false, 'message'=>$txResult['message'] ?? 'Paystack transactions could not be loaded.');
		$transactions = (array)($txResult['data'] ?? array());

		// Paystack's settlement transaction list is the source of truth for
		// whether a split payment has actually been paid to this subaccount.
		$meta = (array)($txResult['raw']['meta'] ?? array());
		$summary = $this->paystack_settlement_summary($store_id, (string)$account->provider_subaccount_code,
			max(1, (int)($meta['pageCount'] ?? 1)), $page, $transactions, $dateFilters);
		if(empty($summary['status'])) return array('status'=>false, 'message'=>$summary['message'] ?? 'Filtered settlement totals could not be confirmed.');
		$payoutMap = (array)($summary['_payout_map'] ?? array());
		$rows = array();
		foreach($transactions as $transaction){
			if(!is_array($transaction) || strtolower((string)($transaction['status'] ?? '')) !== 'success') continue;
			$reference = trim((string)($transaction['reference'] ?? ''));
			if($reference === '') continue;
			$share = $transaction['fees_split']['subaccount'] ?? null;
			if(!is_numeric($share)){
				$verified = $this->api_request('GET', '/transaction/verify/'.rawurlencode($reference), null, $store_id);
				$share = $verified['data']['fees_split']['subaccount'] ?? null;
				if(empty($verified['status']) || strtolower((string)($verified['data']['status'] ?? '')) !== 'success') $share = null;
			}
			$settlement = $payoutMap[$reference] ?? null;
			$rows[] = array('reference'=>$reference,
				'amount'=>is_numeric($share) ? ((float)$share / 100) : null,
				'currency'=>strtoupper((string)($transaction['currency'] ?? '')),
				'date'=>(string)(($transaction['paid_at'] ?? '') ?: ($transaction['created_at'] ?? '')),
				'payout_date'=>(string)($settlement['settlement_date'] ?? ''),
				'payout_status'=>$settlement ? strtolower((string)($settlement['status'] ?? 'pending')) : 'pending');
		}
		unset($summary['_payout_map']);
		return array('status'=>true, 'rows'=>$rows, 'page'=>$page,
			'summary'=>$summary,
			'page_count'=>max(1, (int)($meta['pageCount'] ?? 1)), 'total'=>(int)($meta['total'] ?? count($rows)));
	}

	/** Complete filtered settlement totals across all provider pages, without exposing fee data. */
	public function paystack_settlement_summary($store_id, $subaccountCode, $pageCount, $currentPage, array $currentTransactions, array $dateFilters = array()){
		$transactions = array();
		for($page=1; $page<=$pageCount; $page++){
			$items = $page === $currentPage ? $currentTransactions : null;
			if($items === null){
				$query = array('subaccount_code'=>$subaccountCode, 'status'=>'success', 'perPage'=>50, 'page'=>$page);
				$query = array_merge($query, $dateFilters);
				$result = $this->api_request('GET', '/transaction?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986), null, $store_id);
				if(empty($result['status'])) return array('status'=>false, 'message'=>'Filtered settlement totals could not be confirmed.');
				$items = (array)($result['data'] ?? array());
			}
			foreach($items as $item) if(is_array($item) && strtolower((string)($item['status'] ?? '')) === 'success') $transactions[] = $item;
		}
		$subaccount = $this->api_request('GET', '/subaccount/'.rawurlencode($subaccountCode), null, $store_id);
		$subaccountId = (int)($subaccount['data']['id'] ?? 0);
		if(empty($subaccount['status']) || $subaccountId < 1) return array('status'=>false, 'message'=>'Payout totals could not be confirmed by Paystack.');
		$payoutMap = $this->paystack_settlement_status_map($store_id, $subaccountId, $transactions);
		if(empty($payoutMap['status'])) return array('status'=>false, 'message'=>'Payout status totals could not be confirmed.');
		$summary = array('count'=>count($transactions), 'net_share'=>0.0, 'paid_out'=>0.0, 'awaiting_payout'=>0.0,
			'payout_failed'=>0.0, 'amount_unconfirmed'=>0, 'currency'=>'NGN');
		foreach($transactions as $item){
			$share=$item['fees_split']['subaccount'] ?? null;
			if(!is_numeric($share)){
				$reference=trim((string)($item['reference'] ?? ''));
				if($reference !== ''){
					$verified=$this->api_request('GET','/transaction/verify/'.rawurlencode($reference),null,$store_id);
					$share=$verified['data']['fees_split']['subaccount'] ?? null;
					if(empty($verified['status']) || strtolower((string)($verified['data']['status'] ?? '')) !== 'success') $share=null;
				}
			}
			if(!is_numeric($share)){ $summary['amount_unconfirmed']++; continue; }
			$amount=(float)$share/100; $summary['net_share'] += $amount;
			if(!empty($item['currency'])) $summary['currency']=strtoupper((string)$item['currency']);
			$reference=trim((string)($item['reference'] ?? ''));
			$settlement=$payoutMap[$reference] ?? null;
			$status=$settlement ? strtolower((string)($settlement['status'] ?? 'pending')) : 'pending';
			if(in_array($status,array('success','paid','settled'),true)) $summary['paid_out'] += $amount;
			elseif(in_array($status,array('failed','reversed'),true)) $summary['payout_failed'] += $amount;
			else $summary['awaiting_payout'] += $amount;
		}
		$summary['_payout_map']=$payoutMap['by_reference'];
		$summary['status']=true;
		return $summary;
	}

	/**
	 * Match successful subaccount payments to the settlement batch that actually
	 * included them. Transaction list responses do not consistently include a
	 * settlement ID, so use Paystack's documented transaction?settlement=<id>
	 * endpoint and match by transaction reference instead.
	 */
	public function paystack_settlement_status_map($store_id, $subaccountId, array $transactions)
	{
		$references = array();
		$identityToReferences = array();
		$firstDate = null;
		foreach($transactions as $transaction){
			if(!is_array($transaction)) continue;
			$reference = trim((string)($transaction['reference'] ?? ''));
			$transactionId = trim((string)($transaction['id'] ?? ''));
			if($reference !== ''){
				$references[$reference] = true;
				$identityToReferences['reference:'.$reference] = $reference;
			}
			if($transactionId !== '' && $reference !== '') $identityToReferences['id:'.$transactionId] = $reference;
			$rawDate = (string)(($transaction['paid_at'] ?? '') ?: ($transaction['created_at'] ?? ''));
			if($rawDate === '') continue;
			try { $date = new DateTimeImmutable($rawDate, new DateTimeZone('UTC')); }
			catch(Throwable $e) { continue; }
			$timestamp = $date->getTimestamp();
			$firstDate = $firstDate === null ? $timestamp : min($firstDate, $timestamp);
		}
		if(!$references) return array('status'=>true, 'by_reference'=>array());
		if((int)$subaccountId < 1 || $firstDate === null)
			return array('status'=>false, 'message'=>'Paystack payout dates could not be confirmed.');

		// Search through today. A fixed 45-day look-ahead drops legitimate payouts
		// that were delayed by verification, holidays, or provider review; it also
		// misses a payout completed after that window when an older transaction is
		// still in the statement filter.
		$from = gmdate('Y-m-d\\TH:i:s.000\\Z', $firstDate - 86400);
		$to = gmdate('Y-m-d\\TH:i:s.000\\Z');
		$settlementPage = 1;
		$settlementPageCount = 1;
		$settlementRecords = array();
		do {
			$query = array('subaccount'=>(int)$subaccountId, 'from'=>$from, 'to'=>$to, 'perPage'=>100, 'page'=>$settlementPage);
			$result = $this->api_request('GET', '/settlement?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986), null, $store_id);
			if(empty($result['status'])) return array('status'=>false, 'message'=>'Paystack settlement records could not be loaded.');
			foreach((array)($result['data'] ?? array()) as $settlement){
				if(isset($settlement['id'])) $settlementRecords[(int)$settlement['id']] = $settlement;
			}
			$meta = (array)($result['raw']['meta'] ?? array());
			$settlementPageCount = max(1, (int)($meta['pageCount'] ?? 1));
			$settlementPage++;
			if($settlementPage > 1000) return array('status'=>false, 'message'=>'Paystack returned too many settlement pages to reconcile safely.');
		} while($settlementPage <= $settlementPageCount);

		$byReference = array();
		$remaining = $references;
		foreach($settlementRecords as $settlementId=>$settlement){
			// Use Paystack's dedicated settlement transaction endpoint. It is the
			// documented source of which transactions were included in a payout.
			$query = array('perPage'=>100, 'page'=>1);
			$path = '/settlement/'.rawurlencode((string)$settlementId).'/transactions?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
			$result = $this->api_request('GET', $path, null, $store_id);
			if(empty($result['status'])) return array('status'=>false, 'message'=>'Transactions in Paystack settlement could not be loaded.');
			$pageCount = max(1, (int)(((array)($result['raw']['meta'] ?? array()))['pageCount'] ?? 1));
			for($transactionPage=1; $transactionPage<=$pageCount; $transactionPage++){
				$pageResult = $transactionPage === 1 ? $result : $this->api_request('GET', '/settlement/'.rawurlencode((string)$settlementId).'/transactions?'.http_build_query(array('perPage'=>100, 'page'=>$transactionPage), '', '&', PHP_QUERY_RFC3986), null, $store_id);
				if(empty($pageResult['status'])) return array('status'=>false, 'message'=>'Transactions in Paystack settlement could not be loaded.');
				foreach((array)($pageResult['data'] ?? array()) as $paidTransaction){
					$reference = trim((string)($paidTransaction['reference'] ?? ''));
					$paidId = trim((string)($paidTransaction['id'] ?? ''));
					$matchedReference = $reference !== '' ? ($identityToReferences['reference:'.$reference] ?? null) : null;
					if(!$matchedReference && $paidId !== '') $matchedReference = $identityToReferences['id:'.$paidId] ?? null;
					if(!$matchedReference || !isset($remaining[$matchedReference])) continue;
					$byReference[$matchedReference] = array(
						'id'=>(int)$settlementId,
						'status'=>strtolower((string)($settlement['status'] ?? 'pending')),
						'settlement_date'=>(string)($settlement['settlement_date'] ?? ($settlement['settled_at'] ?? '')),
					);
					unset($remaining[$matchedReference]);
				}
				if(!$remaining) break;
			}
			if(!$remaining) break;
		}
		return array('status'=>true, 'by_reference'=>$byReference);
	}


	/** Refresh the locally displayed verification state from Paystack's current record. */
	public function refresh_payout_account_status($store_id = null)
	{
		$account = $this->get_payout_account($store_id);
		if(!$account || empty($account->provider_subaccount_code)
			|| !$this->db->table_exists('db_payment_subaccounts')){ return $account; }

		$result = $this->api_request('GET', '/subaccount/'.rawurlencode($account->provider_subaccount_code), null, $store_id);
		if(empty($result['status']) || !is_array($result['data'] ?? null)
			|| !array_key_exists('is_verified', $result['data'])){ return $account; }

		$provider = $result['data'];
		$verified = filter_var($provider['is_verified'], FILTER_VALIDATE_BOOLEAN);
		$this->db->where('id', (int)$account->id)->where('provider', 'paystack')
			->where('store_id', (int)($store_id ?: get_current_store_id()))
			->update('db_payment_subaccounts', array(
				'status' => $verified ? 'ACTIVE' : 'PENDING_VERIFICATION',
				'provider_verified' => $verified ? 1 : 0,
				'provider_payload' => json_encode($provider),
			));
		return $this->get_payout_account($store_id);
	}

	/** True when this fleet accepted the currently configured MartPoint Pay fees. */
	public function has_current_paystack_terms_acceptance($store_id, $fee_policy = null)
	{
		if(!$this->db->table_exists('db_payment_subaccount_acceptances')){ return false; }
		$acceptance = $this->db->where('provider', 'paystack')->where('store_id', (int)$store_id)
			->order_by('id', 'DESC')->limit(1)->get('db_payment_subaccount_acceptances')->row();
		$settings = $this->get_settings($store_id);
		if(!$acceptance || !$settings || empty($settings->public_key)){ return false; }
		if($fee_policy === null){
			$account = $this->get_payout_account($store_id);
			$fee_policy = $account->checkout_fee_policy ?? 'buyer_pays_all';
		}
		$percent = $this->configured_platform_fee_percent($settings);
		$fee_cap = $this->configured_platform_fee_cap($settings);
		$fixed = self::PLATFORM_FEE_FIXED;
		return $acceptance->terms_version === 'martpoint-pay-fees-2026-12-v6'
			&& abs((float)$acceptance->platform_fee_percent - $percent) < 0.00005
			&& abs((float)($acceptance->platform_fee_cap ?? self::DEFAULT_PLATFORM_FEE_CAP) - $fee_cap) < 0.005
			&& abs((float)$acceptance->platform_fee_fixed - $fixed) < 0.005
			&& ($acceptance->checkout_fee_policy ?? 'buyer_pays_all') === $fee_policy;
	}

	/** Update only a fleet's checkout charge choice, independent of bank details. */
	public function update_checkout_fee_policy($store_id, $fee_policy, $accepted_by = '', $accepted_by_user_id = 0, $terms_accepted = false)
	{
		$store_id = (int)$store_id;
		if(!in_array($fee_policy, array('buyer_pays_all','shared'), true)){
			return array('status'=>false, 'message'=>'Choose one of the available checkout charge options.');
		}
		if(!$this->db->field_exists('checkout_fee_policy', 'db_payment_subaccounts')){
			return array('status'=>false, 'message'=>'Update this fleet before changing checkout charge options.');
		}
		$account = $this->get_payout_account($store_id);
		if(!$account){ return array('status'=>false, 'message'=>'Save a payout account before choosing a checkout charge option.'); }
		if(!$this->has_current_paystack_terms_acceptance($store_id, $fee_policy)){
			if(!$terms_accepted || !$this->record_paystack_terms_acceptance($store_id, $accepted_by, (int)$accepted_by_user_id, $fee_policy)){
				return array('status'=>false, 'requires_terms'=>true, 'message'=>'Review and accept this checkout charge option before saving it.');
			}
		}
		$saved = $this->db->where('id', (int)$account->id)->where('store_id', $store_id)
			->update('db_payment_subaccounts', array('checkout_fee_policy'=>$fee_policy));
		return $saved
			? array('status'=>true, 'message'=>'Checkout charge option saved.')
			: array('status'=>false, 'message'=>'Could not save the checkout charge option. Please retry.');
	}

	public function get_banks($store_id = null)
	{
		$result = $this->api_request('GET', '/bank?country=nigeria&perPage=100', null, $store_id);
		return $result['status'] ? array('status'=>true, 'banks'=>$result['data']) : $result;
	}

	public function resolve_payout_account($account_number, $bank_code, $store_id = null)
	{
		return $this->api_request('GET', '/bank/resolve?account_number='.rawurlencode($account_number).'&bank_code='.rawurlencode($bank_code), null, $store_id);
	}

	/** Validate and register one merchant bank account as the central subaccount. */
	public function save_payout_account($store_id, $data)
	{
		$store_id = (int)$store_id;
		if(!$this->db->field_exists('checkout_fee_policy', 'db_payment_subaccounts')){
			return array('status'=>false, 'message'=>'Update this fleet before saving its payout account and checkout option.');
		}
		$account_number = preg_replace('/\D+/', '', (string)($data['account_number'] ?? ''));
		$bank_code = trim((string)($data['bank_code'] ?? ''));
		$email = trim((string)($data['email'] ?? ''));
		if(strlen($account_number) !== 10 || $bank_code === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)){
			return array('status'=>false, 'message'=>'A valid bank, 10-digit account number and payout email are required');
		}
		$enabled = !empty($data['enabled']);
		$existing = $this->get_payout_account($store_id);
		$postedFeePolicy = $data['checkout_fee_policy'] ?? ($existing->checkout_fee_policy ?? 'buyer_pays_all');
		$fee_policy = in_array($postedFeePolicy, array('buyer_pays_all','shared'), true) ? $postedFeePolicy : 'buyer_pays_all';
		$current_terms_accepted = $this->has_current_paystack_terms_acceptance($store_id, $fee_policy);
		if($enabled && !$current_terms_accepted && empty($data['terms_accepted'])){
			return array('status'=>false, 'message'=>'Review and accept the MartPoint Pay fees before activating payments');
		}
		if($enabled && !$current_terms_accepted && !empty($data['terms_accepted'])
			&& !$this->record_paystack_terms_acceptance($store_id, $data['accepted_by'] ?? '', (int)($data['accepted_by_user_id'] ?? 0), $fee_policy)){
			return array('status'=>false, 'message'=>'Your acceptance could not be saved, so MartPoint Pay was not activated. Please retry.');
		}
		$resolved = $this->resolve_payout_account($account_number, $bank_code, $store_id);
		if(!$resolved['status']){ return array('status'=>false, 'message'=>$resolved['message'] ?? 'Could not verify bank account'); }
		$resolved_name = trim((string)($resolved['data']['account_name'] ?? ''));
		$store = $this->db->select('store_name')->where('id', $store_id)->get('db_store')->row();
		$business_name = trim((string)($data['business_name'] ?? ($store->store_name ?? 'MartPoint Merchant')));
		$gateway_settings = $this->get_settings($store_id);
		$percentage_charge = $this->configured_platform_fee_percent($gateway_settings);
		$payload = array(
			'business_name' => $business_name,
			'description' => 'MartPoint merchant payout account',
			'primary_contact_email' => $email,
			'primary_contact_name' => $resolved_name,
			'primary_contact_phone' => trim((string)($data['phone'] ?? '')),
			'percentage_charge' => $percentage_charge,
			'metadata' => json_encode(array('martpoint_store_id'=>$store_id))
		);
		if($existing && !empty($existing->provider_subaccount_code)){
			$payload['bank_code'] = $bank_code;
			$payload['account_number'] = $account_number;
			$payload['active'] = !empty($data['enabled']);
			$api = $this->api_request('PUT', '/subaccount/'.rawurlencode($existing->provider_subaccount_code), $payload, $store_id);
		} else {
			$payload['settlement_bank'] = $bank_code;
			$payload['account_number'] = $account_number;
			$api = $this->api_request('POST', '/subaccount', $payload, $store_id);
		}
		if(!$api['status']){ return array('status'=>false, 'message'=>$api['message'] ?? 'Could not register payout account'); }
		$provider = $api['data'];
		$sub_code = $provider['subaccount_code'] ?? ($existing->provider_subaccount_code ?? null);
		$verified = !empty($provider['is_verified']);
		$row = array(
			'provider' => 'paystack', 'store_id' => $store_id, 'business_name' => $business_name,
			'contact_email' => $email, 'contact_phone' => trim((string)($data['phone'] ?? '')),
			'bank_code' => $bank_code, 'bank_name' => trim((string)($data['bank_name'] ?? '')),
			'account_number' => $account_number, 'account_name' => $provider['account_name'] ?? $resolved_name,
			'provider_subaccount_code' => $sub_code, 'provider_account_id' => isset($provider['id']) ? (string)$provider['id'] : null,
			'status' => $verified ? 'ACTIVE' : 'PENDING_VERIFICATION', 'provider_verified' => $verified ? 1 : 0,
			'enabled' => !empty($data['enabled']) ? 1 : 0, 'last_error' => null,
			'checkout_fee_policy' => $fee_policy,
			'provider_payload' => json_encode($provider)
		);
		if($existing){ $ok = $this->db->where('id', $existing->id)->update('db_payment_subaccounts', $row); }
		else { $ok = $this->db->insert('db_payment_subaccounts', $row); }
		if(!$ok){ return array('status'=>false, 'message'=>'Payout account was verified but could not be saved locally'); }
		$account = $this->get_payout_account($store_id);
		// A shared Paystack integration has one webhook URL. Register each enabled
		// merchant subaccount with Next Admin so its webhook can be routed back to
		// the fleet that owns this store.
		if($this->db->table_exists('db_payment_gateway_accounts') && $account && !empty($account->provider_subaccount_code)){
			try {
				$this->load->library('messaging_client');
				$route = $this->messaging_client->registerPaystackPayoutRoute(
					$store_id,
					$account->provider_subaccount_code,
					(int)$account->enabled === 1
				);
				if(empty($route['success'])) throw new RuntimeException($route['message'] ?? 'Central could not confirm the payout route.');
			} catch(Throwable $e) {
				log_message('error', 'Paystack Central payout route registration failed: '.mb_substr(strip_tags($e->getMessage()), 0, 300));
				if((int)$account->enabled === 1){
					$this->db->where('id', $account->id)->update('db_payment_subaccounts', array('enabled'=>0, 'last_error'=>'Central webhook route registration is pending.'));
					return array('status'=>false, 'message'=>'Account details were saved, but Central webhook routing is not ready. The payout account remains disabled until Central confirms the route.');
				}
				return array('status'=>false, 'message'=>'Could not clear the previous Central webhook route. Retry this save.');
			}
		}
		return array('status'=>true, 'message'=>'Payout account saved', 'account'=>$this->get_payout_account($store_id));
	}

	/** Save an immutable snapshot of the fee terms accepted at activation. */
	private function record_paystack_terms_acceptance($store_id, $accepted_by, $accepted_by_user_id, $fee_policy = 'buyer_pays_all')
	{
		if(!$this->db->table_exists('db_payment_subaccount_acceptances')
			|| !$this->db->field_exists('checkout_fee_policy', 'db_payment_subaccount_acceptances')){ return false; }
		$settings = $this->get_settings($store_id);
		if(!$settings){ return false; }
		$percent = $this->configured_platform_fee_percent($settings);
		$fee_cap = $this->configured_platform_fee_cap($settings);
		$fixed = self::PLATFORM_FEE_FIXED;
		$example_amount = 10000.00;
		$example_platform_fee = min($fee_cap, round($example_amount * $percent / 100, 2));
		$terms = 'Central sets the platform charge at '.number_format($percent, 2, '.', '').'% of the order, capped at NGN '.number_format($fee_cap, 2, '.', '').', with no fixed fee. The selected checkout policy is '.($fee_policy === 'shared' ? 'the store pays the platform charge from its payout while the buyer pays the payment processing charge' : 'the buyer pays all checkout charges, including the platform charge').'. On NGN 10,000, the platform charge is NGN '.number_format($example_platform_fee, 2, '.', '').'.';
		return $this->db->insert('db_payment_subaccount_acceptances', array(
			'provider'=>'paystack', 'store_id'=>(int)$store_id,
			'terms_version'=>'martpoint-pay-fees-2026-12-v6',
			'platform_fee_percent'=>$percent, 'platform_fee_fixed'=>$fixed,
			'platform_fee_cap'=>$fee_cap,
			'fee_bearer'=>'platform', 'checkout_fee_policy'=>$fee_policy, 'example_amount'=>$example_amount,
			'example_platform_fee'=>$example_platform_fee,
			'terms_snapshot'=>$terms, 'accepted_by'=>substr((string)$accepted_by, 0, 64),
			'accepted_by_user_id'=>$accepted_by_user_id > 0 ? $accepted_by_user_id : null,
			'accepted_at'=>date('Y-m-d H:i:s'),
		));
	}

	public function verify_transaction($reference, $store_id = null)
	{
		$result = $this->api_request('GET', '/transaction/verify/' . rawurlencode($reference), null, $store_id);
		if($result['status'] && !empty($result['data'])) {
			$data = $result['data'];
			$amount = ((float)($data['amount'] ?? 0)) / 100;
			$requestedAmount = isset($data['requested_amount']) && is_numeric($data['requested_amount'])
				? ((float)$data['requested_amount']) / 100
				: $amount;
			return array(
				'status' => true,
				'reference' => $data['reference'] ?? $reference,
				'amount' => $amount,
				// The amount requested from MartPoint may differ from the total
				// customer debit when Paystack adds its dashboard fee.
				'requested_amount' => $requestedAmount,
				'fees' => ((float)($data['fees'] ?? 0)) / 100,
				'currency' => $data['currency'] ?? 'NGN',
				'channel' => $data['channel'] ?? '',
				'paid_at' => $data['paid_at'] ?? null,
				'customer_email' => $data['customer']['email'] ?? '',
				'gateway_response' => $data['gateway_response'] ?? '',
				'payment_status' => $data['status'] ?? 'pending'
			);
		}
		return array('status' => false, 'message' => $result['message'] ?? 'Transaction verification failed');
	}

	/** Initiate a full or partial refund using a stable, caller-owned reference. */
	public function refund_transaction($transactionReference,$amountMinor,$refundReference,$store_id=null,$merchantNote=''){
		$payload=['transaction'=>(string)$transactionReference,'reference'=>(string)$refundReference,'merchant_note'=>mb_substr((string)$merchantNote,0,255)];
		if((int)$amountMinor>0)$payload['amount']=(int)$amountMinor;
		return $this->api_request('POST','/refund',$payload,$store_id);
	}
	public function get_refund_by_reference($refundReference,$store_id=null){
		$result=$this->api_request('GET','/refund?reference='.rawurlencode((string)$refundReference),null,$store_id);
		if(!$result['status'])return $result;
		$data=$result['data']??[];
		if(isset($data[0]))$data=$data[0];
		return ['status'=>true,'data'=>$data];
	}

	public function update_payment_status($reference, $status, $data = array())
	{
		$update = array(
			'payment_status' => $status,
			'updated_date' => date('Y-m-d H:i:s')
		);
		if(isset($data['channel'])) { $update['payment_channel'] = $data['channel']; }
		if(isset($data['paid_at'])) { $update['paid_at'] = $data['paid_at']; }
		if(isset($data['amount'])) { $update['amount_paid'] = $data['amount']; }

		$this->db->where('paystack_reference', $reference);
		return $this->db->update('db_paystack_payments', $update);
	}

	public function payment_matches($reference, $amount, $currency = 'NGN', $actualAmount = null)
	{
		$payment = $this->get_payment_by_reference($reference);
		$expectedAmount = $payment ? (float)($payment->checkout_amount ?? $payment->amount) : 0;
		if(!$payment || abs($expectedAmount - (float)$amount) > 0.01){ return false; }
		// requested_amount can be greater than amount for partial debits. Never
		// confirm a local payment unless the provider actually charged at least
		// the amount this payment link represents.
		if($actualAmount !== null && (float)$actualAmount + 0.01 < $expectedAmount){ return false; }
		return empty($currency) || empty($payment->currency) || strtoupper($payment->currency) === strtoupper($currency);
	}

	public function confirm_sales_payment($reference)
	{
		$paystack_payment = $this->db->where('paystack_reference', $reference)->get('db_paystack_payments')->row();
		if(!$paystack_payment) { return false; }

		$sales_id = (int)$paystack_payment->sales_id;
		$store_id = (int)$paystack_payment->store_id;
		if($sales_id <= 0 || $store_id <= 0 || (string)$paystack_payment->payment_status !== 'success') { return false; }

		$this->db->trans_begin();
		try {
			$meta = json_decode((string)($paystack_payment->meta_data ?? ''), true);
			$sale = $this->db->query('SELECT id,store_id,customer_id,grand_total FROM db_sales WHERE id=? AND store_id=? FOR UPDATE', array($sales_id,$store_id))->row();
			if(!$sale){ $this->db->trans_rollback(); return false; }
			$alreadyConfirmed = $this->db->where('store_id',$store_id)->where('sales_id',$sales_id)
				->where('payment_type','Paystack')->where('payment_reference',$reference)
				->where('confirmation_status',1)->where('status',1)->count_all_results('db_salespayments') > 0;
			if(!$alreadyConfirmed){
				$paid = $this->db->query('SELECT COALESCE(SUM(payment),0) AS amount FROM db_salespayments WHERE sales_id=? AND status=1 AND COALESCE(confirmation_status,1)=1', array($sales_id))->row();
				if(round((float)$paid->amount + (float)$paystack_payment->amount,2) > round((float)$sale->grand_total,2)){
					$this->db->trans_rollback();
					log_message('error','Verified Paystack payment was not applied because it exceeds the remaining sale balance. Reference: '.$reference);
					return false;
				}

				$ledger = $this->db->where('store_id',$store_id)->where('sales_id',$sales_id)
					->where('payment_type','Paystack')->where('payment_reference',$reference)
					->where('confirmation_status',0)->get('db_salespayments')->row();
				if(!$ledger){
					// Attach a legacy unreferenced POS reservation only when its amount
					// matches this exact verified transaction.
					$ledger = $this->db->where('store_id',$store_id)->where('sales_id',$sales_id)
						->where('payment_type','Paystack')->where('payment_reference','')
						->where('confirmation_status',0)->where('status',0)
						->where('payment',round((float)$paystack_payment->amount,2))
						->order_by('id','ASC')->get('db_salespayments')->row();
					if($ledger){
						$this->db->where('id',(int)$ledger->id)->update('db_salespayments',array('payment_reference'=>$reference));
					} else {
						$entry = array(
							'store_id'=>$store_id, 'sales_id'=>$sales_id, 'customer_id'=>(int)$sale->customer_id,
							'payment_code'=>function_exists('get_init_code') ? get_init_code('sales_payment',$store_id) : ('MP-'.$reference),
							'count_id'=>function_exists('get_count_id') ? get_count_id('db_salespayments',$store_id) : 0,
							'payment_date'=>date('Y-m-d'),
							'payment_type'=>'Paystack', 'payment_mode_id'=>null, 'payment'=>(float)$paystack_payment->amount,
							'payment_note'=>'Customer payment via MartPoint Pay', 'payment_reference'=>$reference,
							'confirmation_status'=>0, 'created_date'=>date('Y-m-d'), 'created_time'=>date('h:i:s a'),
							'created_by'=>'MartPoint Pay', 'system_ip'=>'', 'system_name'=>'MartPoint',
							'status'=>0, 'account_id'=>null, 'advance_adjusted'=>0
						);
						foreach(array_keys($entry) as $column){ if(!$this->db->field_exists($column,'db_salespayments')) unset($entry[$column]); }
						if(!$this->db->insert('db_salespayments',$entry)){
							$this->db->trans_rollback(); return false;
						}
					}
			}
			}
			$ledgerExact = $this->db->where('store_id',$store_id)->where('sales_id',$sales_id)
				->where('payment_type','Paystack')->where('payment_reference',$reference)->get('db_salespayments')->row();
			if(!$ledgerExact || abs((float)$ledgerExact->payment - (float)$paystack_payment->amount) > 0.01){
				$this->db->trans_rollback();
				log_message('error','Paystack ledger amount does not match the verified transaction. Reference: '.$reference);
				return false;
			}
			if(!$alreadyConfirmed){
				$confirm = array('confirmation_status'=>1, 'payment_reference'=>$reference, 'status'=>1);
				if($this->db->field_exists('confirmed_by','db_salespayments')) $confirm['confirmed_by']='Paystack';
				if($this->db->field_exists('confirmed_date','db_salespayments')) $confirm['confirmed_date']=date('Y-m-d H:i:s');
				$this->db->where('store_id',$store_id)->where('sales_id',$sales_id)->where('payment_type','Paystack')
					->where('payment_reference',$reference)->where('confirmation_status',0)->update('db_salespayments',$confirm);
				if($this->db->affected_rows() < 1){ $this->db->trans_rollback(); return false; }
			}
			$confirmedRow = $this->db->where('store_id',$store_id)->where('sales_id',$sales_id)
				->where('payment_type','Paystack')->where('payment_reference',$reference)->get('db_salespayments')->row();
			if($confirmedRow){
				$this->load->model('Online_invoice_payment_allocator','online_invoice_allocator');
				if(!$this->online_invoice_allocator->postConfirmedPayment($confirmedRow,$store_id)){
					$this->db->trans_rollback(); return false;
				}
			}

			// Update sales payment status
			$this->load->model('sales_model');
			if(!$this->sales_model->update_sales_payment_status($sales_id, $sale->customer_id)){
				$this->db->trans_rollback();
				return false;
			}
			if($this->db->trans_status() === false){
				$this->db->trans_rollback();
				return false;
			}
			$this->db->trans_commit();
			return true;
		} catch(Throwable $e) {
			$this->db->trans_rollback();
			log_message('error', 'Paystack confirmation failed for ' . $reference . ': ' . $e->getMessage());
			return false;
		}
	}

	public function get_payment_by_reference($reference)
	{
		return $this->db->where('paystack_reference', $reference)->get('db_paystack_payments')->row();
	}

	/** Remove only an unconfirmed invoice ledger reservation after a failed charge. */
	public function release_failed_invoice_payment($reference)
	{
		$payment = $this->get_payment_by_reference($reference);
		$meta = $payment ? json_decode((string)($payment->meta_data ?? ''), true) : null;
		if(!$payment || !is_array($meta) || ($meta['purpose'] ?? '') !== 'fleet_invoice_payment') return false;
		return $this->db->where('sales_id',(int)$payment->sales_id)->where('payment_type','Paystack')
			->where('payment_reference',(string)$reference)->where('confirmation_status',0)
			->where('status',0)->delete('db_salespayments');
	}

	public function get_pending_payments($store_id = null)
	{
		if(empty($store_id)) { $store_id = get_current_store_id(); }
		return $this->db->where('store_id', $store_id)
						->where('payment_status', 'pending')
						->get('db_paystack_payments')
						->result();
	}

	public function verify_webhook_signature($input, $secret_key)
	{
		$signature = isset($_SERVER['HTTP_X_PAYSTACK_SIGNATURE']) ? $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] : '';
		if(empty($signature) || !is_string($secret_key) || $secret_key === '') { return false; }
		$computed = hash_hmac('sha512', $input, $secret_key);
		return hash_equals($computed, $signature);
	}

	/**
	 * Paystack signs every webhook (x-paystack-signature) with HMAC-SHA512 of
	 * the raw body using the account's SECRET KEY — there is no separate
	 * webhook secret. Older settings asked for an optional "Webhook Secret";
	 * when it was empty or held anything else, every live webhook was refused.
	 * The secret key is now the check; a saved webhook secret is still
	 * accepted so existing setups keep working.
	 */
	public function webhook_signature_valid($input, $settings)
	{
		if(!$settings) { return false; }
		foreach(array('secret_key', 'webhook_secret') as $field){
			$key = isset($settings->{$field}) ? trim((string)$settings->{$field}) : '';
			if($key !== '' && $this->verify_webhook_signature($input, $key)) { return true; }
		}
		return false;
	}
}
