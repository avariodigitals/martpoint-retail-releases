<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Nomba OAuth checkout client compatible with PHP 7.4. */
class Nomba_model extends CI_Model {
	const LIVE_URL = 'https://api.nomba.com';
	const TEST_URL = 'https://sandbox.nomba.com';

	public function get_settings($store_id = null){
		if($this->db->table_exists('db_payment_gateway_accounts')){
			$row = $this->db->where('provider','nomba')->get('db_payment_gateway_accounts')->row();
			if($row) return $row;
		}
		return null;
	}

	public function save_settings(array $data){
		if(!$this->db->table_exists('db_payment_gateway_accounts')) return false;
		$data['provider'] = 'nomba';
		$row = $this->get_settings();
		return $row ? $this->db->where('provider','nomba')->update('db_payment_gateway_accounts',$data)
			: $this->db->insert('db_payment_gateway_accounts',$data);
	}

	public function get_store_account($store_id = null){
		$store_id = (int)($store_id ?: get_current_store_id());
		if(!$this->db->table_exists('db_nomba_store_accounts')) return null;
		return $this->db->where('store_id',$store_id)->get('db_nomba_store_accounts')->row();
	}

	private function base_url($store_id = null){
		$settings = $this->get_settings($store_id);
		return (!$settings || (int)($settings->test_mode ?? 1) === 1) ? self::TEST_URL : self::LIVE_URL;
	}

	public function get_access_token($store_id = null, $force_refresh = false){
		$settings = $this->get_settings($store_id);
		if(!$settings || empty($settings->api_key) || empty($settings->secret_key) || empty($settings->contract_code)) return false;
		if(!$force_refresh && !empty($settings->access_token) && !empty($settings->token_expires_at)
			&& strtotime($settings->token_expires_at) > time() + 60) return (string)$settings->access_token;
		$result = $this->http('POST','/v1/auth/token/issue',array(
			'grant_type'=>'client_credentials','client_id'=>$settings->api_key,'client_secret'=>$settings->secret_key
		),null,$settings);
		if(empty($result['status'])) return false;
		$data = $result['data'];
		$token = (string)($data['access_token'] ?? $data['accessToken'] ?? '');
		if($token === '') return false;
		$expires = max(300,(int)($data['expires_in'] ?? $data['expiresIn'] ?? 1500));
		$update = array('access_token'=>$token,'token_expires_at'=>date('Y-m-d H:i:s',time()+$expires-60));
		if($this->db->field_exists('access_token','db_payment_gateway_accounts')
			&& $this->db->field_exists('token_expires_at','db_payment_gateway_accounts')){
			$this->db->where('provider','nomba')->update('db_payment_gateway_accounts',$update);
		}
		return $token;
	}

	private function http($method,$path,$payload=null,$token=null,$settings=null){
		$settings = $settings ?: $this->get_settings();
		if(!$settings) return array('status'=>false,'message'=>'Nomba is not configured on Central.');
		$headers = array('Content-Type: application/json','Accept: application/json',
			'accountId: '.trim((string)$settings->contract_code));
		if($token) $headers[] = 'Authorization: Bearer '.$token;
		$ch = curl_init($this->base_url().$path);
		curl_setopt($ch,CURLOPT_CUSTOMREQUEST,strtoupper($method));
		if($payload !== null) curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload));
		curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
		curl_setopt($ch,CURLOPT_HTTPHEADER,$headers);
		curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,true);
		curl_setopt($ch,CURLOPT_TIMEOUT,30);
		$response = curl_exec($ch);
		$http = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
		$error = curl_error($ch);
		curl_close($ch);
		if($error) return array('status'=>false,'message'=>'Nomba request failed: '.$error,'http'=>0);
		$json = json_decode((string)$response,true);
		if(!is_array($json)) return array('status'=>false,'message'=>'Nomba returned an invalid response (HTTP '.$http.').','http'=>$http);
		$code = (string)($json['code'] ?? '');
		if($http < 200 || $http >= 300 || !in_array($code,array('00','200','201',''),true)){
			return array('status'=>false,'message'=>trim((string)($json['description'] ?? $json['message'] ?? 'Nomba request failed.')),'http'=>$http,'raw'=>$json);
		}
		return array('status'=>true,'data'=>(array)($json['data'] ?? array()),'raw'=>$json,'http'=>$http);
	}

	private function api($method,$path,$payload=null,$store_id=null){
		$settings = $this->get_settings($store_id);
		$token = $this->get_access_token($store_id);
		if(!$token) return array('status'=>false,'message'=>'Nomba authentication failed. Check client ID, private key, account ID and mode.');
		$result = $this->http($method,$path,$payload,$token,$settings);
		if(empty($result['status']) && (int)($result['http'] ?? 0) === 401){
			$token = $this->get_access_token($store_id,true);
			if($token) $result = $this->http($method,$path,$payload,$token,$settings);
		}
		return $result;
	}

	public function verify_store_account($account_id,$store_id=null){
		$account_id = trim((string)$account_id);
		if($account_id === '') return array('status'=>false,'message'=>'Nomba sub-account ID is required.');
		$result = $this->api('GET','/v1/accounts/'.rawurlencode($account_id),null,$store_id);
		if(empty($result['status'])) return array('status'=>false,'message'=>$result['message'] ?? 'Could not verify this Nomba sub-account.');
		$data = $result['data'];
		$status = strtoupper((string)($data['status'] ?? $data['accountStatus'] ?? 'ACTIVE'));
		if(in_array($status,array('SUSPENDED','CLOSED','INACTIVE','DISABLED'),true)){
			return array('status'=>false,'message'=>'This Nomba sub-account is not active.');
		}
		return array('status'=>true,'account'=>$data);
	}

	public function save_store_account($store_id,$account_id,$enabled=true){
		$store_id = (int)$store_id;
		$verified = $this->verify_store_account($account_id,$store_id);
		if(empty($verified['status'])) return $verified;
		$body = $verified['account'];
		$data = array('store_id'=>$store_id,'account_id'=>trim((string)$account_id),
			'business_name'=>trim((string)($body['name'] ?? $body['businessName'] ?? '')),
			'contact_email'=>trim((string)($body['email'] ?? '')),'status'=>'ACTIVE',
			'provider_verified'=>1,'enabled'=>$enabled?1:0,'last_error'=>null,
			'provider_payload'=>json_encode($body),'updated_at'=>date('Y-m-d H:i:s'));
		$existing = $this->get_store_account($store_id);
		$ok = $existing
			? $this->db->where('store_id',$store_id)->update('db_nomba_store_accounts',$data)
			: $this->db->insert('db_nomba_store_accounts',$data);
		return $ok ? array('status'=>true,'message'=>'Nomba sub-account verified and saved.','account'=>$this->get_store_account($store_id))
			: array('status'=>false,'message'=>'Nomba sub-account was verified but could not be saved.');
	}

	public function fee_config($amount,$store_id=null,$fee_policy=null){
		$settings = $this->get_settings($store_id);
		$account = $this->get_store_account($store_id);
		if(!$settings || (int)($settings->enabled ?? 0)!==1) return array('status'=>false,'message'=>'Nomba is not enabled by Central.');
		if(!$account || empty($account->account_id) || (int)$account->enabled!==1 || (int)$account->provider_verified!==1){
			return array('status'=>false,'message'=>'This store has no verified active Nomba sub-account.');
		}
		$amount = max(0,(float)$amount);
		$feeType = strtolower((string)($settings->platform_fee_type ?? 'none'));
		$percent = max(0,min(100,(float)($settings->platform_fee_percent ?? 0)));
		if($percent<=0 && $feeType==='percentage') $percent=max(0,min(100,(float)($settings->platform_fee_value ?? 0)));
		$fixed = max(0,(float)($settings->platform_fee_fixed ?? 0));
		if($fixed<=0 && $feeType==='flat') $fixed=max(0,(float)($settings->platform_fee_value ?? 0));
		$cap = max(0,(float)($settings->platform_fee_cap ?? 3000));
		$platformFee = min($cap,round($amount*$percent/100+$fixed,2));
		$feePolicy = in_array($fee_policy,array('buyer_pays_all','shared','store_pays'),true) ? $fee_policy : 'buyer_pays_all';
		$checkoutAmount = round($amount+($feePolicy==='buyer_pays_all'?$platformFee:0),2);
		$merchantAmount = round($amount+($feePolicy==='buyer_pays_all'?0:-$platformFee),2);
		if($merchantAmount<=0 || $checkoutAmount<=0) return array('status'=>false,'message'=>'The configured platform fee exceeds the amount due.');
		$share = min(100,round($merchantAmount/$checkoutAmount*100,6));
		return array('status'=>true,'payout_account'=>$account,'platform_fee'=>$platformFee,'fee_policy'=>$feePolicy,
			'base_amount'=>$amount,'checkout_amount'=>$checkoutAmount,'merchant_share_percent'=>$share);
	}

	public function init_transaction($amount,array $customer,array $metadata=array(),$store_id=null){
		$store_id = (int)($store_id ?: get_current_store_id());
		$split = $this->fee_config($amount,$store_id,$metadata['checkout_fee_policy'] ?? null);
		if(empty($split['status'])) return $split;
		if(isset($metadata['martpoint_pricing_quote'])&&is_array($metadata['martpoint_pricing_quote'])){
			$q=$metadata['martpoint_pricing_quote'];$split['platform_fee']=(float)$q['total_fee'];$split['fee_policy']=$q['fee_payer']==='merchant'?'store_pays':'buyer_pays_all';
			$split['checkout_amount']=(float)$q['checkout_amount'];$split['base_amount']=(float)$q['base_amount'];$split['merchant_share_percent']=$split['checkout_amount']>0?min(100,round((float)$q['expected_merchant_settlement']/$split['checkout_amount']*100,6)):0;
		}
		$settings = $this->get_settings($store_id);
		$reference = 'MPN-'.$store_id.'-'.bin2hex(random_bytes(12));
		$body = array('order'=>array(
			'orderReference'=>$reference,'callbackUrl'=>(string)($metadata['callback_url'] ?? base_url('storefront/nomba_callback')),
			'customerEmail'=>(string)($customer['email'] ?? 'customer@example.com'),
			'customerName'=>(string)($customer['name'] ?? 'MartPoint Customer'),
			'customerId'=>(string)($settings->api_key ?? ''),
			'amount'=>number_format($split['checkout_amount'],2,'.',''),'currency'=>'NGN',
			'accountId'=>(string)$settings->contract_code,
			'splitRequest'=>array('splitType'=>'PERCENTAGE','splitList'=>array(array(
				'accountId'=>(string)$split['payout_account']->account_id,
				'value'=>(string)$split['merchant_share_percent']
			))),
			'orderMetaData'=>array('store_id'=>(string)$store_id,'reference'=>$reference,
				'purpose'=>(string)($metadata['purpose'] ?? 'storefront_order'))
		),'tokenizeCard'=>false);
		$result = $this->api('POST','/v1/checkout/order',$body,$store_id);
		if(empty($result['status'])) return $result;
		$data = $result['data'];
		$url = trim((string)($data['checkoutLink'] ?? $data['checkoutUrl'] ?? ''));
		if($url==='' || !preg_match('~^https://~i',$url)) return array('status'=>false,'message'=>'Nomba did not return a secure checkout link.');
		return array('status'=>true,'payment_reference'=>$reference,'checkout_url'=>$url,
			'checkout_amount'=>$split['checkout_amount'],'platform_fee'=>$split['platform_fee'],
			'fee_policy'=>$split['fee_policy'],'merchant_share_percent'=>$split['merchant_share_percent']);
	}

	public function verify_transaction($reference,$store_id=null){
		$result = $this->api('GET','/v1/checkout/order/'.rawurlencode((string)$reference),null,$store_id);
		if(empty($result['status'])) return $result;
		$data = $result['data'];
		$order = is_array($data['order'] ?? null) ? $data['order'] : $data;
		$tx = is_array($data['transaction'] ?? null) ? $data['transaction'] : array();
		if(!$tx || (!isset($tx['status'])&&!isset($tx['paymentStatus']))){
			$transactionResult=$this->api('GET','/v1/checkout/transaction?idType=ORDER_REFERENCE&id='.rawurlencode((string)$reference),null,$store_id);
			if(!empty($transactionResult['status'])){
				$transactionData=$transactionResult['data'];
				$tx=is_array($transactionData['transaction']??null)?$transactionData['transaction']:$transactionData;
				$data['transaction_lookup']=$transactionData;
			}
		}
		if(!$tx) $tx=$order;
		return array('status'=>true,'payment_reference'=>(string)($order['orderReference'] ?? $tx['orderReference'] ?? $reference),
			'payment_status'=>(string)($tx['status'] ?? $tx['paymentStatus'] ?? $order['status'] ?? ''),
			'amount'=>(float)($tx['amount'] ?? $tx['amountPaid'] ?? $order['amount'] ?? 0),
			'currency'=>(string)($tx['currency'] ?? $order['currency'] ?? 'NGN'),
			'transaction_reference'=>(string)($tx['transactionId'] ?? $tx['id'] ?? ''),'raw'=>$data);
	}

	public function record_sales_payment($reference,$store_id,$sales_id,$customer_id,$amount,$checkout_amount,array $metadata=array()){
		$row=array('store_id'=>(int)$store_id,'sales_id'=>(int)$sales_id?:null,'customer_id'=>(int)$customer_id?:null,
			'payment_reference'=>(string)$reference,'amount'=>(float)$amount,'checkout_amount'=>(float)$checkout_amount,
			'currency'=>'NGN','payment_status'=>'PENDING','checkout_url'=>(string)($metadata['checkout_url']??''),'meta_data'=>json_encode($metadata),'updated_at'=>date('Y-m-d H:i:s'));
		$existing=$this->db->where('payment_reference',(string)$reference)->get('db_nomba_payments')->row();
		return $existing?$this->db->where('payment_reference',(string)$reference)->update('db_nomba_payments',$row):$this->db->insert('db_nomba_payments',$row);
	}

	public function get_sales_payment($reference){return $this->db->where('payment_reference',(string)$reference)->get('db_nomba_payments')->row();}

	public function confirm_sales_payment($reference,$verify){
		$payment=$this->get_sales_payment($reference);if(!$payment)return false;
		$this->db->trans_begin();
		$this->db->where('payment_reference',(string)$reference)->where('store_id',(int)$payment->store_id)
			->where('status',0)->update('db_salespayments',array('status'=>1,'confirmation_status'=>1,
			'confirmed_by'=>'Nomba','confirmed_date'=>date('Y-m-d H:i:s')));
		$matched=$this->db->where('payment_reference',(string)$reference)->where('store_id',(int)$payment->store_id)
			->where('sales_id',(int)$payment->sales_id)->where('status',1)->get('db_salespayments')->row();
		if(!$matched){$this->db->trans_rollback();return false;}
		$this->load->model('Online_invoice_payment_allocator','online_invoice_allocator');
		if(!$this->online_invoice_allocator->postConfirmedPayment($matched,(int)$payment->store_id)){$this->db->trans_rollback();return false;}
		$this->db->where('payment_reference',(string)$reference)->update('db_nomba_payments',array('payment_status'=>'SUCCESS',
			'transaction_reference'=>(string)($verify['transaction_reference']??''),'updated_at'=>date('Y-m-d H:i:s')));
		if(!empty($payment->sales_id)){$this->load->model('sales_model');$sale=$this->db->where('id',(int)$payment->sales_id)->get('db_sales')->row();if($sale)$this->sales_model->update_sales_payment_status((int)$payment->sales_id,$sale->customer_id);}
		if($this->db->trans_status()===false){$this->db->trans_rollback();return false;}$this->db->trans_commit();return true;
	}

	public function update_sales_payment_status($reference,$status,$transaction_reference=''){
		return $this->db->where('payment_reference',(string)$reference)->update('db_nomba_payments',array('payment_status'=>strtoupper((string)$status),'transaction_reference'=>(string)$transaction_reference,'updated_at'=>date('Y-m-d H:i:s')));
	}

	public function verify_webhook_signature($raw,$headers=null){
		$settings = $this->get_settings();
		if(!$settings || empty($settings->webhook_secret)) return false;
		$headers = $headers ?: $_SERVER;
		$get = function($wanted) use ($headers){
			foreach($headers as $key=>$value){
				$name = strtolower(str_replace('_','-',(string)$key));
				if($name===$wanted) return is_array($value)?(string)reset($value):(string)$value;
				if(strtolower(str_replace('HTTP_','',(string)$key))===strtoupper(str_replace('-','_',$wanted))) return (string)$value;
			}
			return '';
		};
		$sig = trim($get('nomba-signature') ?: $get('nomba-sig-value'));
		$timestamp = trim($get('nomba-timestamp'));
		$algorithm = $get('nomba-signature-algorithm');
		$event = json_decode((string)$raw,true);
		if($sig==='' || $timestamp==='' || ($algorithm!=='' && $algorithm!=='HmacSHA256') || !is_array($event)) return false;
		if(!preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D',$timestamp)) return false;
		$tx = $event['data']['transaction'] ?? array();
		$fields = array($event['event_type'] ?? '',$event['requestId'] ?? '',$event['userId'] ?? '',
			$event['walletId'] ?? '',$tx['transactionId'] ?? '',$tx['type'] ?? '',$tx['time'] ?? '',
			$tx['responseCode'] ?? '',$timestamp);
		foreach($fields as $field){ if(is_array($field) || is_object($field)) return false; }
		if(strpos((string)($tx['responseCode'] ?? ''),':')!==false) return false;
		$expected = base64_encode(hash_hmac('sha256',implode(':',array_map('strval',$fields)),
			(string)$settings->webhook_secret,true));
		return hash_equals($expected,$sig);
	}
}
