<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Payaza hosted checkout and split settlement client (PHP 7.4 / CI3). */
class Payaza_model extends CI_Model {
	const API_BASE = 'https://api.payaza.africa';

	public function get_settings(){
		if(!$this->db->table_exists('db_payment_gateway_accounts')) return null;
		return $this->db->where('provider','payaza')->get('db_payment_gateway_accounts')->row();
	}

	public function save_settings(array $data){
		if(!$this->db->table_exists('db_payment_gateway_accounts')) return false;
		$data['provider']='payaza';
		$row=$this->get_settings();
		return $row?$this->db->where('provider','payaza')->update('db_payment_gateway_accounts',$data):$this->db->insert('db_payment_gateway_accounts',$data);
	}

	public function get_store_account($store_id){
		if(!$this->db->table_exists('db_payaza_store_accounts')) return null;
		return $this->db->where('store_id',(int)$store_id)->get('db_payaza_store_accounts')->row();
	}

	private function tenant($settings=null){ return $settings && (int)($settings->test_mode??1)===0?'live':'test'; }

	private function active_split_account($account,$settings){
		$mode=$this->tenant($settings);$specific=$account->{$mode.'_split_account_code'}??'';
		return (string)($specific?:((string)($account->split_account_mode??'')===$mode?($account->split_account_code??''):''));
	}

	private function api($method,$path,$payload=null){
		$settings=$this->get_settings();
		if(!$settings||empty($settings->api_key)) return array('status'=>false,'message'=>'Payaza public API key is not configured in Central.');
		$headers=array('Accept: application/json','Content-Type: application/json',
			'Authorization: Payaza '.base64_encode(trim((string)$settings->api_key)),
			'X-TenantID: '.$this->tenant($settings));
		$url=self::API_BASE.'/'.$this->tenant($settings).'/'.ltrim($path,'/');
		if(strpos($path,'?')!==false) $url=self::API_BASE.'/'.$this->tenant($settings).'/'.ltrim($path,'/');
		$ch=curl_init($url);curl_setopt($ch,CURLOPT_CUSTOMREQUEST,strtoupper($method));
		if($payload!==null) curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload));
		curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);curl_setopt($ch,CURLOPT_HTTPHEADER,$headers);
		curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,true);curl_setopt($ch,CURLOPT_TIMEOUT,30);
		$body=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
		if($error) return array('status'=>false,'message'=>'Payaza request failed: '.$error,'http'=>0);
		$json=json_decode((string)$body,true);
		if(!is_array($json)) return array('status'=>false,'message'=>'Payaza returned an invalid response (HTTP '.$http.').','http'=>$http);
		$ok=$http>=200&&$http<300&&(!isset($json['success'])||$json['success']===true)&&(!isset($json['status'])||$json['status']===true)
			&&(!isset($json['code'])||in_array((string)$json['code'],array('00','200','201'),true))&&((int)($json['response_code']??200)<400);
		if(!$ok) return array('status'=>false,'message'=>(string)($json['error']??$json['message']??$json['response_message']??'Payaza request failed.'),'http'=>$http,'raw'=>$json);
		return array('status'=>true,'data'=>(array)($json['data']??array()),'raw'=>$json,'http'=>$http);
	}

	public function is_ready($store_id){
		$s=$this->get_settings();$a=$this->get_store_account($store_id);
		return $s&&(int)($s->enabled??0)===1&&!empty($s->api_key)&&!empty($s->secret_key)
			&&$a&&!empty($this->active_split_account($a,$s))&&(int)$a->enabled===1&&(int)$a->provider_verified===1;
	}

	public function banks(){
		$result=$this->api('GET','payaza-account/api/v1/mainaccounts/merchant/banks/NGN');
		if(empty($result['status']))return $result;
		return array('status'=>true,'banks'=>array_values(array_filter((array)$result['data'],function($bank){return is_array($bank)&&!empty($bank['active'])&&!empty($bank['code']);})));
	}

	public function verify_account($bank_code,$account_number){
		$bank_code=trim((string)$bank_code);$account_number=preg_replace('/\D+/','',(string)$account_number);
		if($bank_code===''||strlen($account_number)!==10)return array('status'=>false,'message'=>'Choose a bank and enter the 10-digit account number.');
		$result=$this->api('POST','payaza-account/api/v1/mainaccounts/merchant/provider/enquiry',array('service_payload'=>array('currency'=>'NGN','bank_code'=>$bank_code,'account_number'=>$account_number)));
		if(empty($result['status']))return $result;
		$body=(array)($result['raw']['response_content']??$result['data']);$name=trim((string)($body['account_name']??''));
		if($name===''||strtoupper((string)($body['account_status']??'ACTIVE'))!=='ACTIVE')return array('status'=>false,'message'=>'Payaza could not verify an active bank account with those details.');
		return array('status'=>true,'account_name'=>$name,'account_number'=>$account_number,'bank_code'=>$bank_code);
	}

	/** Central creates or updates a reusable Payaza split account for the store. */
	public function save_store_account($store_id,array $input){
		$store_id=(int)$store_id;$settings=$this->get_settings();
		if(!$settings||(int)($settings->enabled??0)!==1) return array('status'=>false,'message'=>'Enable Payaza in Central before assigning store settlements.');
		$existing=$this->get_store_account($store_id);
		$bankCode=trim((string)($input['bank_code']??''));$bankName=trim((string)($input['bank_name']??''));
		$accountNo=preg_replace('/\D+/','',(string)($input['account_number']??''));$accountName=trim((string)($input['account_name']??''));
		$email=trim((string)($input['email']??''));$feeType=strtoupper(trim((string)($input['fee_type']??($existing->platform_fee_type??'PERCENTAGE'))));
		$feeValue=(float)($input['fee_value']??($existing->platform_fee_value??0));
		if($store_id<=0||$bankCode===''||strlen($accountNo)!==10||!filter_var($email,FILTER_VALIDATE_EMAIL)) return array('status'=>false,'message'=>'Enter the store, bank code, 10-digit account number and valid email.');
		if(!in_array($feeType,array('PERCENTAGE','FLAT'),true)||$feeValue<0||($feeType==='PERCENTAGE'&&$feeValue>100)) return array('status'=>false,'message'=>'Platform fee must be a percentage from 0 to 100 or a flat NGN amount.');
		$verifiedAccount=$this->verify_account($bankCode,$accountNo);if(empty($verifiedAccount['status']))return $verifiedAccount;$accountName=(string)$verifiedAccount['account_name'];
		$store=$this->db->where('id',$store_id)->get('db_store')->row();
		if(!$store) return array('status'=>false,'message'=>'That store does not exist.');
		$apiSplitValue=$feeType==='PERCENTAGE'&&$feeValue>0?round(($feeValue/(100+$feeValue))*100,8):$feeValue;
		$body=array('account_no'=>$accountNo,'account_name'=>$accountName,'bank_code'=>$bankCode,
			'name'=>trim((string)($store->store_name??('MartPoint store '.$store_id))).' settlement',
			'email'=>$email,'currency'=>'NGN','country'=>'NGA','split_type'=>$feeType,'split_value'=>$apiSplitValue);
		$mode=$this->tenant($settings);$modeId=$existing?(int)($existing->{$mode.'_split_account_id'}??0):0;
		if($existing&&!$modeId&&(string)($existing->split_account_mode??'')===$mode)$modeId=(int)$existing->split_account_id;
		if($existing&&$modeId>0){
			$body['active']=true;
			$result=$this->api('PUT','settlement/merchant/split-account/'.$modeId,$body);
		}else{
			$result=$this->api('POST','settlement/settlement/merchant/split-account',$body);
		}
		if(empty($result['status'])) return $result;
		$d=$result['data'];$code=(string)($d['code']??($existing->{$mode.'_split_account_code'}??($mode===(string)($existing->split_account_mode??'')?($existing->split_account_code??''):'')));$id=(int)($d['id']??$modeId);
		if($code===''||$id<=0) return array('status'=>false,'message'=>'Payaza accepted the split account request but did not return its account code and ID. Check Central Payaza split accounts before retrying.');
		$row=array('store_id'=>$store_id,'split_account_id'=>$id,'split_account_code'=>$code,'bank_code'=>$bankCode,'bank_name'=>$bankName,
			'account_number'=>$accountNo,'account_name'=>$accountName,'contact_email'=>$email,'platform_fee_type'=>strtolower($feeType),
			'platform_fee_value'=>$feeValue,'split_account_mode'=>$mode,$mode.'_split_account_id'=>$id,$mode.'_split_account_code'=>$code,
			'status'=>'ACTIVE','provider_verified'=>1,'enabled'=>1,'last_error'=>null,
			'provider_payload'=>json_encode($d),'updated_at'=>date('Y-m-d H:i:s'));
		$ok=$existing?$this->db->where('store_id',$store_id)->update('db_payaza_store_accounts',$row):$this->db->insert('db_payaza_store_accounts',$row);
		return $ok?array('status'=>true,'message'=>'Payaza settlement account and Central platform fee saved.','account'=>$this->get_store_account($store_id)):
			array('status'=>false,'message'=>'Payaza split account was saved by Payaza but MartPoint could not save its mapping. Contact support before retrying.');
	}

	public function checkout_config($order,$reference=null,$pricing_quote=null){
		$storeId=(int)$order->store_id;$account=$this->get_store_account($storeId);$settings=$this->get_settings();
		if(!$this->is_ready($storeId)) return array('status'=>false,'message'=>'Payaza is not ready for this store. Central must configure and activate its bank settlement account.');
		if(strtoupper((string)($order->transaction_currency??'NGN'))!=='NGN') return array('status'=>false,'message'=>'Payaza checkout currently supports NGN orders only.');
		$reference=$reference?:('MPP-'.$storeId.'-'.bin2hex(random_bytes(12)));
		$name=trim((string)($order->customer_name??''));$parts=preg_split('/\s+/', $name, 2);
		$first=trim((string)($order->customer_first_name??($parts[0]??'')));$last=trim((string)($order->customer_last_name??($parts[1]??'')));
		$baseAmount=round((float)($order->transaction_grand_total??$order->grand_total),2);
		$feeType=strtolower((string)$account->platform_fee_type);$feeValue=(float)$account->platform_fee_value;
		$fee=$feeType==='flat'?$feeValue:round($baseAmount*$feeValue/100,2);
		$checkoutAmount=round($baseAmount+$fee,2);
		if(is_array($pricing_quote)&&!empty($pricing_quote['status'])){
			$fee=(float)$pricing_quote['total_fee'];$baseAmount=(float)$pricing_quote['base_amount'];$checkoutAmount=(float)$pricing_quote['checkout_amount'];
			if(abs($fee-(float)($account->platform_fee_type==='flat'?$account->platform_fee_value:round($baseAmount*(float)$account->platform_fee_value/100,2)))>0.01)
				return array('status'=>false,'message'=>'Payaza’s saved split does not match this Inclusive Fees quote. Align and verify the Payaza split before enabling this transaction.');
		}
		if($baseAmount<=0||$checkoutAmount<=0||$fee>=$checkoutAmount)return array('status'=>false,'message'=>'The Payaza platform fee leaves no amount for the merchant.');
		return array('status'=>true,'reference'=>$reference,'merchant_key'=>(string)$settings->api_key,
			'connection_mode'=>$this->tenant($settings)==='live'?'Live':'Test','amount'=>$checkoutAmount,'base_amount'=>$baseAmount,'platform_fee'=>$fee,
			'currency'=>'NGN','split_account_code'=>$this->active_split_account($account,$settings),
			'first_name'=>$first?:'Customer','last_name'=>$last?:' ',
			'email'=>filter_var((string)($order->customer_email??''),FILTER_VALIDATE_EMAIL)?(string)$order->customer_email:'',
			'phone'=>(string)($order->customer_phone??''),'store_id'=>$storeId,'fee_type'=>$feeType,'fee_value'=>$feeValue);
	}

	public function checkout_for_amount($amount,array $customer,$store_id,$reference=null){
		$order=(object)array('store_id'=>(int)$store_id,'transaction_currency'=>'NGN','transaction_grand_total'=>(float)$amount,
			'grand_total'=>(float)$amount,'customer_name'=>(string)($customer['name']??''),'customer_email'=>(string)($customer['email']??''),
			'customer_phone'=>(string)($customer['phone']??''));
		return $this->checkout_config($order,$reference);
	}

	public function record_sales_payment($reference,$store_id,$sales_id,$customer_id,$amount,$checkout_amount,array $metadata=array()){
		$row=array('store_id'=>(int)$store_id,'sales_id'=>(int)$sales_id?:null,'customer_id'=>(int)$customer_id?:null,
			'payment_reference'=>(string)$reference,'amount'=>(float)$amount,'checkout_amount'=>(float)$checkout_amount,'currency'=>'NGN',
			'payment_status'=>'PENDING','meta_data'=>json_encode($metadata),'updated_at'=>date('Y-m-d H:i:s'));
		$existing=$this->get_sales_payment($reference);
		return $existing?$this->db->where('payment_reference',(string)$reference)->update('db_payaza_payments',$row):$this->db->insert('db_payaza_payments',$row);
	}

	public function get_sales_payment($reference){return $this->db->where('payment_reference',(string)$reference)->get('db_payaza_payments')->row();}

	public function confirm_sales_payment($reference,array $verify){
		$payment=$this->get_sales_payment($reference);if(!$payment)return false;
		$this->db->trans_begin();
		$this->db->where('payment_reference',(string)$reference)->where('store_id',(int)$payment->store_id)->where('status',0)
			->update('db_salespayments',array('status'=>1,'confirmation_status'=>1,'confirmed_by'=>'Payaza','confirmed_date'=>date('Y-m-d H:i:s')));
		$matched=$this->db->where('payment_reference',(string)$reference)->where('store_id',(int)$payment->store_id)
			->where('sales_id',(int)$payment->sales_id)->where('status',1)->get('db_salespayments')->row();
		if(!$matched){$this->db->trans_rollback();return false;}
		$this->load->model('Online_invoice_payment_allocator','online_invoice_allocator');
		if(!$this->online_invoice_allocator->postConfirmedPayment($matched,(int)$payment->store_id)){$this->db->trans_rollback();return false;}
		$this->db->where('payment_reference',(string)$reference)->update('db_payaza_payments',array('payment_status'=>'SUCCESS',
			'transaction_reference'=>(string)($verify['transaction_reference']??''),'updated_at'=>date('Y-m-d H:i:s')));
		if(!empty($payment->sales_id)){$this->load->model('sales_model');$sale=$this->db->where('id',(int)$payment->sales_id)->get('db_sales')->row();if($sale)$this->sales_model->update_sales_payment_status((int)$payment->sales_id,$sale->customer_id);}
		if($this->db->trans_status()===false){$this->db->trans_rollback();return false;}$this->db->trans_commit();return true;
	}

	/** Merchant reference status query; amount_received minus Payaza fee is the order charge. */
	public function verify_transaction($reference){
		$result=$this->api('GET','merchant-collection/transfer_notification_controller/merchant/transaction-query?merchant_reference='.rawurlencode((string)$reference));
		if(empty($result['status'])) return $result;
		$d=$result['data'];$fee=(float)($d['transaction_fee']??0);
		$amount=array_key_exists('request_amount',$d)?(float)$d['request_amount']:max(0,(float)($d['amount_received']??0)-$fee);
		return array('status'=>true,'payment_reference'=>(string)($d['merchant_transaction_reference']??$d['merchant_reference']??''),
			'payment_status'=>(string)($d['transaction_status']??$d['status']??''),'amount'=>round(max(0,$amount),2),
			'transaction_fee'=>round(max(0,$fee),2),'currency'=>(string)($d['currency_code']??$d['currency']??''),
			'payment_method'=>(string)($d['payment_method']??$d['channel']??''),
			'transaction_reference'=>(string)($d['transaction_reference']??$d['session_id']??''),'raw'=>$d);
	}

	public function verify_webhook_signature($raw,$headers=null){
		$s=$this->get_settings();if(!$s||empty($s->secret_key))return false;$headers=$headers?:$_SERVER;$signature='';
		foreach($headers as $key=>$value){$name=strtolower(str_replace('_','-',(string)$key));if($name==='x-payaza-signature'||$name==='http-x-payaza-signature'){$signature=trim((string)$value);break;}}
		if($signature==='')return false;
		return hash_equals(base64_encode(hash_hmac('sha512',(string)$raw,(string)$s->secret_key,true)),$signature);
	}
}
