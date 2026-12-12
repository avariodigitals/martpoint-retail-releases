<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Monnify extends MY_Controller {
	public function __construct(){
		parent::__construct();
		// The webhook endpoint receives signed POSTs from Monnify — there is
		// no merchant session, so it must skip the dashboard auth gate.
		// Authenticity is enforced by verify_webhook_signature() inside.
		if(!in_array(strtolower($this->router->fetch_method()), array('webhook','callback'), true)){
			$this->load_global();
		}
		$this->load->model('monnify_model','monnify');
	}

	// Settings page
	public function settings(){
		$this->permission_check('monnify_settings');
		$data=$this->data;
		$data['page_title']='Monnify Settings';
		$data['settings']=$this->monnify->get_settings();
		$data['is_central'] = function_exists('mp_is_central') && mp_is_central();
		$data['payout_account']=$this->monnify->get_payout_account();
		$this->load->model('payment_provider_model', 'payment_providers');
		$data['provider_options'] = $this->payment_providers->options((int)get_current_store_id());
		$data['preferred_provider'] = $this->payment_providers->preferred((int)get_current_store_id());
		$data['enabled_providers'] = $this->payment_providers->enabled_providers((int)get_current_store_id());
		$data['fee_payer'] = $this->payment_providers->fee_payer((int)get_current_store_id());
		$data['central_managed'] = function_exists('mp_is_central') && !mp_is_central()
			&& $this->db->table_exists('db_payment_gateway_accounts')
			&& $this->db->where('provider', 'monnify')->count_all_results('db_payment_gateway_accounts') > 0;
		$data['content'] = $this->load->view('monnify_settings', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	// Save settings
	public function save_settings(){
		$this->permission_check('monnify_settings');
		if(function_exists('mp_is_central') && !mp_is_central()
			&& $this->db->table_exists('db_payment_gateway_accounts')
			&& $this->db->where('provider', 'monnify')->count_all_results('db_payment_gateway_accounts') > 0){
			echo 'central_managed';
			return;
		}
		$CUR_DATE = $this->data['CUR_DATE'];
		$CUR_TIME = $this->data['CUR_TIME'];
		$CUR_USERNAME = $this->data['CUR_USERNAME'];
		$currentSettings = $this->monnify->get_settings(get_current_store_id());
		$fleetAvailablePost = $this->input->post('fleet_available', TRUE);
		$feeType = $this->input->post('platform_fee_type', TRUE);
		if(!in_array($feeType, array('none','percentage','flat'), true)) $feeType = 'none';
		$feeValue = max(0, (float)$this->input->post('platform_fee_value'));

		$data = array(
			'api_key' => $this->input->post('api_key', TRUE),
			'secret_key' => $this->input->post('secret_key', TRUE),
			'contract_code' => $this->input->post('contract_code', TRUE),
			'wallet_account_number' => $this->input->post('wallet_account_number', TRUE),
			'enabled' => $this->input->post('enabled', TRUE) ?? 0,
			'fleet_available' => $fleetAvailablePost === NULL ? (int)($currentSettings->fleet_available ?? 1) : ((string)$fleetAvailablePost === '1' ? 1 : 0),
			'disbursements_enabled' => $this->input->post('disbursements_enabled', TRUE) ?? 0,
			'test_mode' => $this->input->post('test_mode', TRUE) ?? 1,
			'platform_fee_type' => $feeType,
			'platform_fee_value' => $feeValue,
			'platform_fee_percent' => $feeType === 'percentage' ? min(100, $feeValue) : 0,
			'platform_fee_fixed' => $feeType === 'flat' ? $feeValue : 0,
			'platform_fee_cap' => max(0, (float)($currentSettings->platform_fee_cap ?? 3000)),
			'fee_bearer' => $this->input->post('fee_bearer', TRUE) === 'merchant' ? 'merchant' : 'platform',
			'callback_url' => base_url('monnify/callback'),
			// Invalidate any cached token — keys may have changed
			'access_token' => null,
			'token_expires_at' => null,
			'created_date' => $CUR_DATE,
			'created_time' => $CUR_TIME,
			'created_by' => $CUR_USERNAME
		);
		$settingsTable = $this->db->table_exists('db_payment_gateway_accounts')
			&& $this->db->where('provider','monnify')->count_all_results('db_payment_gateway_accounts') > 0
			? 'db_payment_gateway_accounts' : 'db_monnify_settings';
		foreach(array_keys($data) as $column){
			if(!$this->db->field_exists($column, $settingsTable)) unset($data[$column]);
		}

		if($this->monnify->save_settings($data)){
			echo "success";
		} else {
			echo "failed";
		}
	}

	// Generate checkout link (AJAX) — hosted page, card/transfer/USSD
	public function generate_link(){
		if(!$this->provider_selected_for_store('monnify')){
			echo json_encode(array('status'=>false, 'message'=>'Monnify is not enabled for this store, or its payout account is not ready.'));
			return;
		}

		$amount = floatval($this->input->post('amount'));
		$customer = array(
			'name' => $this->input->post('customer_name'),
			'email' => $this->input->post('email'),
			'phone' => $this->input->post('phone')
		);
		$sales_id = intval($this->input->post('sales_id'));
		$customer_id = intval($this->input->post('customer_id'));
		$store_id = (int)get_current_store_id();
		$store_id = (int)get_current_store_id();

		if($amount <= 0){
			echo json_encode(array('status'=>false, 'message'=>'Invalid amount'));
			return;
		}
		$sale = null;
		if($sales_id > 0){
			$sale = $this->db->where('id',$sales_id)->where('store_id',$store_id)->where('sales_status','Final')->get('db_sales')->row();
			if(!$sale){ echo json_encode(array('status'=>false,'message'=>'The POS sale could not be found for this store.')); return; }
			$paid = $this->db->query('SELECT COALESCE(SUM(payment),0) AS amount FROM db_salespayments WHERE store_id=? AND sales_id=? AND status=1 AND COALESCE(confirmation_status,1)=1', array($store_id,$sales_id))->row();
			$due = max(0,round((float)$sale->grand_total-(float)($paid->amount ?? 0),2));
			if($due<=0 || round($amount,2)>$due){ echo json_encode(array('status'=>false,'message'=>'The transfer amount exceeds this sale’s outstanding balance.')); return; }
		}

		$metadata = array(
			'sales_id' => $sales_id,
			'customer_id' => $customer_id,
			'store_id' => get_current_store_id(),
			'phone' => $customer['phone']
		);

		$result = $this->monnify->init_transaction($amount, $customer, $metadata);
		if($result['status']){
			$this->db->where('payment_reference', $result['payment_reference'])->update('db_monnify_payments', array(
				'sales_id' => $sales_id,
				'customer_id' => $customer_id
			));
		}
		echo json_encode($result);
	}

	// Pay-with-transfer (AJAX) — dynamic account number for the POS screen
	public function generate_transfer_account(){
		if(!$this->provider_selected_for_store('monnify')){
			echo json_encode(array('status'=>false, 'message'=>'Monnify is not enabled for this store, or its payout account is not ready.'));
			return;
		}

		$amount = floatval($this->input->post('amount'));
		$customer = array(
			'name' => $this->input->post('customer_name'),
			'email' => $this->input->post('email'),
			'phone' => $this->input->post('phone')
		);
		$sales_id = intval($this->input->post('sales_id'));
		$customer_id = intval($this->input->post('customer_id'));

		if($amount <= 0){
			echo json_encode(array('status'=>false, 'message'=>'Invalid amount'));
			return;
		}

		$metadata = array(
			'sales_id' => $sales_id,
			'customer_id' => $customer_id,
			'store_id' => $store_id
		);

		$init = $this->monnify->init_transaction($amount, $customer, $metadata);
		if(!$init['status']){
			echo json_encode($init);
			return;
		}

		$this->db->where('payment_reference', $init['payment_reference'])->update('db_monnify_payments', array(
			'sales_id' => $sales_id,
			'customer_id' => $customer_id
		));

		$result = $this->monnify->init_bank_transfer($init['payment_reference']);
		if($result['status']){
			if($sales_id > 0){
				$reference = (string)$init['payment_reference'];
				$entry = array(
					'store_id'=>$store_id, 'sales_id'=>$sales_id, 'customer_id'=>$customer_id ?: (int)$sale->customer_id,
					'payment_code'=>function_exists('get_init_code') ? get_init_code('sales_payment',$store_id) : ('MP-'.strtoupper(substr($reference,-12))),
					'count_id'=>function_exists('get_count_id') ? get_count_id('db_salespayments',$store_id) : 0,
					'payment_date'=>date('Y-m-d'), 'payment_type'=>'Moniepoint', 'payment_mode_id'=>null,
					'payment'=>round($amount,2), 'payment_note'=>'Customer transfer via MartPoint Pay',
					'payment_reference'=>$reference, 'confirmation_status'=>0, 'created_date'=>date('Y-m-d'),
					'created_time'=>date('h:i:s a'), 'created_by'=>'MartPoint Pay', 'system_ip'=>$this->input->ip_address(),
					'system_name'=>gethostname() ?: 'MartPoint', 'status'=>0, 'account_id'=>null,
					'advance_adjusted'=>0, 'cheque_number'=>null, 'cheque_period'=>null, 'cheque_status'=>'Pending'
				);
				foreach(array_keys($entry) as $column){ if(!$this->db->field_exists($column,'db_salespayments')) unset($entry[$column]); }
				if(!$this->db->insert('db_salespayments',$entry)){
					log_message('error','Monnify POS transfer '.$reference.' was created but could not be linked to sale '.$sales_id.'.');
					echo json_encode(array('status'=>false,'message'=>'The transfer account was created but could not be attached to the sale. Contact support before accepting payment.'));
					return;
				}
			}
			$result['amount'] = $amount;
		}
		echo json_encode($result);
	}

	// Poll transaction status (AJAX) — used by the POS "Check Payment" button
	public function verify(){
		$payment_reference = $this->input->post('payment_reference') ?: $this->input->get('payment_reference');
		if(empty($payment_reference)){
			echo json_encode(array('status'=>false, 'message'=>'No payment reference'));
			return;
		}

		$payment = $this->monnify->get_payment_by_reference($payment_reference);
		if(!$payment){
			echo json_encode(array('status'=>false, 'message'=>'Payment not found'));
			return;
		}

		$verify = $this->monnify->verify_transaction($payment_reference, $payment->store_id);
		if($verify['status']){
			$this->monnify->update_payment_status($payment_reference, $verify['payment_status'], $verify);
			if($verify['payment_status'] === 'PAID'
				&& $this->monnify->payment_matches($payment_reference, $verify['amount'], $verify['currency'])){
				$this->monnify->confirm_sales_payment($payment_reference);
			}
		}
		echo json_encode($verify);
	}

	// Customer-facing callback (browser redirect after checkout)
	public function callback(){
		$ref = $this->input->get('paymentReference') ?: $this->input->get('transactionReference');
		if(empty($ref)){
			show_error('No transaction reference found');
			return;
		}

		$payment = $this->monnify->get_payment_by_reference($ref);
		if(!$payment){
			$payment = $this->db->where('transaction_reference', $ref)->get('db_monnify_payments')->row();
		}
		if($payment) {
			$ref = $payment->payment_reference;
		}

		$store_id = $payment ? $payment->store_id : null;
		$verify = $this->monnify->verify_transaction($ref, $store_id);
		if($verify['status'] && $verify['payment_status'] === 'PAID'
			&& $this->monnify->payment_matches($ref, $verify['amount'], $verify['currency'])){
			$this->monnify->update_payment_status($ref, $verify['payment_status'], $verify);
			$this->monnify->confirm_sales_payment($ref);

			$data['message'] = 'Payment successful!';
			$data['reference'] = $ref;
			$this->load->view('monnify_callback', $data);
		} else {
			$data['message'] = 'Payment was not successful. Please try again or contact support.';
			$data['reference'] = $ref;
			$this->load->view('monnify_callback', $data);
		}
	}

	// Webhook endpoint — collections, disbursements, refunds, settlements
	public function webhook(){
		$input = @file_get_contents('php://input');
		if(empty($input)){
			http_response_code(400);
			echo 'No data received';
			return;
		}

		$event = json_decode($input, true);
        if(mp_is_central() && $this->db->table_exists('db_messaging_purchases') && is_array($event)){
            $this->load->library('messaging_payments');
            $handled=$this->messaging_payments->webhook('monnify',$input,$event);
            if($handled!==null){
                $this->output->set_status_header($handled['http']??200)->set_content_type('application/json')->set_output(json_encode($handled));
                return;
            }
        }

		if(!$event || !isset($event['eventType'])){
			http_response_code(400);
			echo 'Invalid payload';
			return;
		}

		$event_data = $event['eventData'] ?? array();

		// Resolve which store this notification belongs to — webhooks are
		// unauthenticated so there is no session context. Prefer the local
		// payment/transfer record, then metaData, then the default store.
		$store_id = get_current_store_id();
		if(isset($event_data['metaData']['store_id'])){
			$store_id = intval($event_data['metaData']['store_id']);
		}
		if(!empty($event_data['paymentReference'])){
			$local = $this->monnify->get_payment_by_reference($event_data['paymentReference']);
			if($local) { $store_id = $local->store_id; }
			if($this->db->table_exists('db_online_order_payment_attempts')){
				$online = $this->db->where('provider','monnify')->where('provider_order_id',(string)$event_data['paymentReference'])
					->get('db_online_order_payment_attempts')->row();
				if($online) $store_id = (int)$online->store_id;
			}
		} elseif(!empty($event_data['reference'])){
			$local = $this->monnify->get_transfer_by_reference($event_data['reference']);
			if($local) { $store_id = $local->store_id; }
		}
		if(empty($store_id)) { $store_id = 1; }
		$settings = $this->monnify->get_settings($store_id);
		if(!$settings || empty($settings->secret_key)){
			http_response_code(500);
			echo 'Monnify not configured';
			return;
		}

		// Signature header is only sent on live notifications — enforce it there
		if($settings->test_mode == 0){
			if(!$this->monnify->verify_webhook_signature($input, $settings->secret_key)){
				http_response_code(401);
				echo 'Invalid signature';
				return;
			}
		}

		switch($event['eventType']){
			case 'SUCCESSFUL_TRANSACTION':
				$ref = $event_data['paymentReference'] ?? '';
				if(!empty($ref)){
					$known = $this->monnify->get_payment_by_reference($ref);
					$onlineAttempt = null;
					if($this->db->table_exists('db_online_order_payment_attempts')){
						$onlineAttempt = $this->db->where('provider','monnify')->where('provider_order_id',(string)$ref)
							->where('store_id',(int)$store_id)->get('db_online_order_payment_attempts')->row();
					}
					$this->monnify->update_payment_status($ref, $event_data['paymentStatus'] ?? 'PAID', array(
						'payment_method' => $event_data['paymentMethod'] ?? null,
						'paid_on' => isset($event_data['paidOn']) ? date('Y-m-d H:i:s', strtotime($event_data['paidOn'])) : null,
						'amount' => $event_data['amountPaid'] ?? null,
						'transaction_reference' => $event_data['transactionReference'] ?? null
					));
					$paid_amt = isset($event_data['amountPaid']) ? (float)$event_data['amountPaid'] : null;
					$ev_currency = $event_data['currencyCode'] ?? ($event_data['currency'] ?? 'NGN');
					if($known && !$onlineAttempt && $paid_amt !== null && $this->monnify->payment_matches($ref, $paid_amt, $ev_currency)){
						$this->monnify->confirm_sales_payment($ref);
					}
					if($onlineAttempt){
						$this->load->library('storefront_gateway_payment_processor');
						$fulfilled = $this->storefront_gateway_payment_processor->verifyAndFulfilMonnify($ref, (int)$onlineAttempt->store_id);
						if(empty($fulfilled['status'])) log_message('error','Monnify storefront payment '.$ref.' verified by webhook but fulfilment is pending: '.($fulfilled['message'] ?? 'unknown error'));
					}

					// Reconciliation: no local payment link → unmatched;
					// settled amount disagrees with initiated amount → discrepancy.
					$this->load->model('payment_reconcile_model','recon');
					$paid_amt = isset($event_data['amountPaid']) ? (float)$event_data['amountPaid'] : null;
					if(!$known && !$onlineAttempt){
						$this->recon->queue((int)$store_id, array(
							'exception_type' => 'unmatched',
							'provider'       => 'monnify',
							'reference'      => $ref,
							'amount'         => $paid_amt,
							'detail'         => 'Provider reported a successful transaction with no matching local payment',
							'detected_by'    => 'webhook',
							'payload'        => $event_data,
						));
					} elseif($known && !$onlineAttempt) {
						$ev_currency = $event_data['currencyCode'] ?? ($event_data['currency'] ?? null);
						$currency_mismatch = !empty($ev_currency) && !empty($known->currency)
							&& strtoupper($ev_currency) !== strtoupper($known->currency);
						if(($paid_amt !== null && abs($paid_amt - (float)$known->amount) > 0.01) || $currency_mismatch){
							$this->recon->queue((int)$known->store_id, array(
								'exception_type'  => 'discrepancy',
								'provider'        => 'monnify',
								'reference'       => $ref,
								'sales_id'        => $known->sales_id,
								'amount'          => $paid_amt,
								'expected_amount' => $known->amount,
								'currency'        => $ev_currency ?? $known->currency,
								'detail'          => $currency_mismatch
									? 'Settled currency differs from initiated currency'
									: 'Settled amount differs from initiated amount',
								'detected_by'     => 'webhook',
							));
						}
					}
				}
				break;

			case 'SUCCESSFUL_DISBURSEMENT':
			case 'FAILED_DISBURSEMENT':
			case 'REVERSED_DISBURSEMENT':
				$ref = $event_data['reference'] ?? '';
				if(!empty($ref)){
					$this->monnify->update_transfer_status($ref, $event_data['status'] ?? str_replace('_DISBURSEMENT','',$event['eventType']), array(
						'session_id' => $event_data['sessionId'] ?? null,
						'response_message' => $event_data['responseMessage'] ?? ($event_data['responseDescription'] ?? null)
					));
				}
				break;
		}

		http_response_code(200);
		echo 'OK';
	}

	// ============================================================
	// DISBURSEMENTS
	// ============================================================

	// List NIP banks (AJAX)
	public function banks(){
		// Merchant payout setup uses this read-only bank list; it must not
		// require permission to initiate arbitrary transfers.
		$this->permission_check_with_msg('monnify_settings');
		echo json_encode($this->monnify->get_banks());
	}

	// Name enquiry (AJAX) — required before initiating a transfer
	public function name_enquiry(){
		$this->permission_check_with_msg('monnify_transfers');
		$account_number = $this->input->post('account_number', TRUE);
		$bank_code = $this->input->post('bank_code', TRUE);
		if(empty($account_number) || empty($bank_code)){
			echo json_encode(array('status'=>false, 'message'=>'Account number and bank code are required'));
			return;
		}
		echo json_encode($this->monnify->validate_account($account_number, $bank_code));
	}

	// Initiate a single transfer (AJAX)
	public function send_transfer(){
		$this->permission_check_with_msg('monnify_transfers');
		if(!$this->monnify->disbursements_enabled()){
			echo json_encode(array('status'=>false, 'message'=>'Disbursements not enabled — enable in Monnify Settings after Monnify approves your account'));
			return;
		}

		$amount = floatval($this->input->post('amount'));
		$data = array(
			'amount' => $amount,
			'narration' => $this->input->post('narration', TRUE),
			'destination_bank_code' => $this->input->post('bank_code', TRUE),
			'destination_bank_name' => $this->input->post('bank_name', TRUE),
			'destination_account_number' => $this->input->post('account_number', TRUE),
			'destination_account_name' => $this->input->post('account_name', TRUE),
			'meta' => array('initiated_by' => $this->data['CUR_USERNAME'] ?? 'system')
		);

		if($amount <= 0 || empty($data['destination_bank_code']) || empty($data['destination_account_number']) || empty($data['destination_account_name'])){
			echo json_encode(array('status'=>false, 'message'=>'Amount, bank, account number and verified account name are required'));
			return;
		}

		echo json_encode($this->monnify->initiate_transfer($data));
	}

	// Submit OTP for a PENDING_AUTHORIZATION transfer (AJAX)
	public function authorize_otp(){
		$this->permission_check_with_msg('monnify_transfers');
		$reference = $this->input->post('reference', TRUE);
		$otp = $this->input->post('otp', TRUE);
		if(empty($reference) || empty($otp)){
			echo json_encode(array('status'=>false, 'message'=>'Reference and OTP are required'));
			return;
		}
		echo json_encode($this->monnify->authorize_transfer_otp($reference, $otp));
	}

	// Resend OTP (AJAX)
	public function resend_otp(){
		$this->permission_check_with_msg('monnify_transfers');
		$reference = $this->input->post('reference', TRUE);
		if(empty($reference)){
			echo json_encode(array('status'=>false, 'message'=>'Reference is required'));
			return;
		}
		echo json_encode($this->monnify->resend_transfer_otp($reference));
	}

	// Transfer status (AJAX)
	public function transfer_status(){
		$this->permission_check_with_msg('monnify_transfers');
		$reference = $this->input->post('reference', TRUE) ?: $this->input->get('reference');
		if(empty($reference)){
			echo json_encode(array('status'=>false, 'message'=>'Reference is required'));
			return;
		}
		echo json_encode($this->monnify->get_transfer_status($reference));
	}

	// Check if Monnify is enabled for this store (API)
	public function is_enabled(){
		echo json_encode(array('enabled' => $this->provider_selected_for_store('monnify')));
	}

	private function provider_selected_for_store($provider){
		$this->load->model('payment_provider_model', 'payment_providers');
		return $this->payment_providers->is_enabled_for_store((string)$provider, (int)get_current_store_id());
	}

	// Public config for the frontend checkout SDK
	public function get_checkout_config(){
		$settings = $this->monnify->get_settings();
		echo json_encode(array(
			'api_key' => $settings ? $settings->api_key : '',
			'contract_code' => $settings ? $settings->contract_code : '',
			'test_mode' => $settings ? $settings->test_mode : 1
		));
	}

	public function save_payout_account(){
		$this->permission_check_with_msg('monnify_settings');
		$store_id = (int)get_current_store_id();
		$result = $this->monnify->save_payout_account($store_id, array(
			'account_number' => $this->input->post('payout_account_number', TRUE),
			'bank_code' => $this->input->post('payout_bank_code', TRUE),
			'bank_name' => $this->input->post('payout_bank_name', TRUE),
			'email' => $this->input->post('payout_email', TRUE),
			'phone' => $this->input->post('payout_phone', TRUE),
			'enabled' => (int)$this->input->post('payout_enabled', TRUE),
		));
		echo json_encode($result);
	}
}
