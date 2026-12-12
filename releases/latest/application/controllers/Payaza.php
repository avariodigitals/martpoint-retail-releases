<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payaza extends MY_Controller {
	public function __construct(){
		parent::__construct();
		if(!in_array(strtolower($this->router->fetch_method()),array('webhook','verify_checkout'),true)) $this->load_global();
		$this->load->model('payaza_model','payaza');
	}

	public function settings(){
		$this->permission_check('payaza_settings');$data=$this->data;$data['page_title']='Payaza Settings';
		$data['settings']=$this->payaza->get_settings();$data['store_account']=$this->payaza->get_store_account((int)get_current_store_id());
		$data['is_central']=function_exists('mp_is_central')&&mp_is_central();
		$data['stores']=$data['is_central']?$this->db->select('id,store_name')->order_by('store_name','ASC')->get('db_store')->result():array();
		$data['payaza_store_accounts']=$data['is_central']&&$this->db->table_exists('db_payaza_store_accounts')?$this->db->get('db_payaza_store_accounts')->result():array();
		$this->load->model('payment_provider_model','payment_providers');
		$data['provider_options']=$this->payment_providers->options((int)get_current_store_id());
		$data['preferred_provider']=$this->payment_providers->preferred((int)get_current_store_id());
		$data['enabled_providers']=$this->payment_providers->enabled_providers((int)get_current_store_id());
		$data['fee_payer']=$this->payment_providers->fee_payer((int)get_current_store_id());
		$data['central_managed']=!$data['is_central']&&$this->payaza->get_settings();
		$data['content']=$this->load->view('payaza_settings',$data,true);$this->load->view('mp_layout',$data);
	}

	public function save_settings(){
		$this->permission_check('payaza_settings');if(!(function_exists('mp_is_central')&&mp_is_central())){show_error('Only Central can configure Payaza credentials and fees.',403);return;}
		$apiKey=trim((string)$this->input->post('api_key',true));$secret=trim((string)$this->input->post('secret_key',true));
		$old=$this->payaza->get_settings();
		if($apiKey===''&&$old)$apiKey=(string)$old->api_key;if($secret===''&&$old)$secret=(string)$old->secret_key;
		$enabled=(int)$this->input->post('enabled')===1;
		if($enabled&&($apiKey===''||$secret==='')){$this->output->set_status_header(422)->set_output('Enter the Payaza public API key and secret key before enabling.');return;}
		$data=array('api_key'=>$apiKey,'secret_key'=>$secret,'webhook_secret'=>$secret,
			'enabled'=>$enabled?1:0,'fleet_available'=>(int)$this->input->post('fleet_available')===1?1:0,
			'test_mode'=>(int)$this->input->post('test_mode')===0?0:1,
			'callback_url'=>base_url('storefront/payaza_callback'));
		foreach(array_keys($data) as $field)if(!$this->db->field_exists($field,'db_payment_gateway_accounts'))unset($data[$field]);
		echo $this->payaza->save_settings($data)?'success':'failed';
	}

	/** Only Central can configure beneficiary banking and set the private platform fee. */
	public function save_store_account(){
		$this->permission_check_with_msg('payaza_settings');$isCentral=function_exists('mp_is_central')&&mp_is_central();
		$storeId=$isCentral?(int)$this->input->post('store_id'):(int)get_current_store_id();
		$input=array(
			'bank_code'=>$this->input->post('bank_code',true),'bank_name'=>$this->input->post('bank_name',true),
			'account_number'=>$this->input->post('account_number',true),'account_name'=>$this->input->post('account_name',true),
			'email'=>$this->input->post('email',true));
		if($isCentral){$input['fee_type']=$this->input->post('fee_type',true);$input['fee_value']=$this->input->post('fee_value',true);}
		$result=$this->payaza->save_store_account($storeId,$input);
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	public function banks(){
		$this->permission_check('payaza_settings');$result=$this->payaza->banks();
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	public function verify_account(){
		$this->permission_check('payaza_settings');$result=$this->payaza->verify_account($this->input->post('bank_code',true),$this->input->post('account_number',true));
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	public function verify_checkout(){
		$reference=trim((string)$this->input->get_post('reference',true));
		$this->load->library('storefront_gateway_payment_processor');
		$result=array('status'=>false,'message'=>'Payment reference is required.');
		if($reference!==''){
			$order=$this->db->table_exists('db_online_orders')?$this->db->where('payment_provider','payaza')->where('payment_reference',$reference)->get('db_online_orders')->row():null;
			if($order){$result=$this->storefront_gateway_payment_processor->verifyAndFulfilPayaza($reference);}
			else{$result=$this->_verifySalesPayment($reference);}
		}
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	public function webhook(){
		$raw=file_get_contents('php://input');if(!$this->payaza->verify_webhook_signature($raw,$_SERVER)){show_error('Invalid Payaza webhook signature.',401);return;}
		$event=json_decode($raw,true);$data=is_array($event['data']??null)?$event['data']:$event;
		$reference=(string)($data['merchant_reference']??$data['merchant_transaction_reference']??'');
		if($reference!==''){$this->load->library('storefront_gateway_payment_processor');$order=$this->db->table_exists('db_online_orders')?$this->db->where('payment_provider','payaza')->where('payment_reference',$reference)->get('db_online_orders')->row():null;$result=$order?$this->storefront_gateway_payment_processor->verifyAndFulfilPayaza($reference):$this->_verifySalesPayment($reference);if(empty($result['status']))log_message('error','Payaza webhook payment '.$reference.' remains unfulfilled: '.($result['message']??'unknown'));}
		$this->output->set_status_header(200)->set_output('ok');
	}

	public function generate_link(){
		$this->load->model('payment_provider_model','payment_providers');$storeId=(int)get_current_store_id();
		if(!$this->payment_providers->is_enabled_for_store('payaza',$storeId)){$this->output->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'Payaza is not enabled for this store.')));return;}
		$amount=(float)$this->input->post('amount');$salesId=(int)$this->input->post('sales_id');$customerId=(int)$this->input->post('customer_id');$email=trim((string)$this->input->post('email',true));$phone=trim((string)$this->input->post('phone',true));$name=trim((string)$this->input->post('customer_name',true));
		$sale=$this->db->where('id',$salesId)->where('store_id',$storeId)->where('sales_status','Final')->get('db_sales')->row();
		if(!$sale){$this->output->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'The POS sale could not be found for this store.')));return;}
		$paid=$this->db->query('SELECT COALESCE(SUM(payment),0) AS amount FROM db_salespayments WHERE store_id=? AND sales_id=? AND status=1 AND COALESCE(confirmation_status,1)=1',array($storeId,$salesId))->row();
		$due=max(0,round((float)$sale->grand_total-(float)($paid->amount??0),2));
		if($due<=0||round($amount,2)>$due){$this->output->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'The payment amount exceeds this sale’s outstanding balance.')));return;}
		$customerId=(int)$sale->customer_id;
		$customer=$customerId?$this->db->where('id',$customerId)->get('db_customers')->row():null;if(!filter_var($email,FILTER_VALIDATE_EMAIL))$email=(string)($customer->email??'');if(!$name)$name=(string)($customer->customer_name??'');if(!$phone)$phone=(string)($customer->mobile??'');
		if($amount<=0||!filter_var($email,FILTER_VALIDATE_EMAIL)){$this->output->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'A positive amount and valid customer email are required.')));return;}
		if(!$this->db->table_exists('db_payaza_payments')){$this->output->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'Payaza payment ledger is not installed. Run the latest payment-provider migration first.')));return;}
		$init=$this->payaza->checkout_for_amount($amount,array('name'=>$name,'email'=>$email,'phone'=>$phone),$storeId);
		if(empty($init['status'])){$this->output->set_content_type('application/json')->set_output(json_encode($init));return;}
		$ref=$init['reference'];$row=array('store_id'=>$storeId,'payment_code'=>function_exists('get_init_code')?get_init_code('sales_payment',$storeId):('MP-'.strtoupper(substr($ref,-12))),'count_id'=>function_exists('get_count_id')?get_count_id('db_salespayments',$storeId):0,'sales_id'=>$salesId?:null,'payment_date'=>date('Y-m-d'),'payment_type'=>'Payaza','payment_mode_id'=>null,'payment'=>$amount,'payment_note'=>'Customer payment via Payaza','payment_reference'=>$ref,'confirmation_status'=>0,'created_date'=>date('Y-m-d'),'created_time'=>date('h:i:s a'),'created_by'=>'Payaza','system_ip'=>$this->input->ip_address(),'system_name'=>gethostname()?:'MartPoint','status'=>0,'account_id'=>null,'customer_id'=>$customerId?:null,'advance_adjusted'=>0,'cheque_number'=>null,'cheque_period'=>null,'cheque_status'=>'Pending');
		foreach(array_keys($row) as $column)if(!$this->db->field_exists($column,'db_salespayments'))unset($row[$column]);
		$this->db->trans_begin();
		if(!$this->db->insert('db_salespayments',$row)||!$this->payaza->record_sales_payment($ref,$storeId,$salesId,$customerId,$amount,$init['amount'],array('purpose'=>'pos_payment'))||$this->db->trans_status()===false){$this->db->trans_rollback();$this->output->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'Payaza checkout could not be linked to this sale. Contact support before retrying.')));return;}
		$this->db->trans_commit();
		$init['status']=true;$init['sales_id']=$salesId;$init['customer_name']=$name;
		$this->output->set_content_type('application/json')->set_output(json_encode($init));
	}

	private function _verifySalesPayment($reference){
		$payment=$this->payaza->get_sales_payment($reference);if(!$payment)return array('status'=>false,'message'=>'No Payaza storefront order or sales payment matches this reference.');
		$verify=$this->payaza->verify_transaction($reference);if(empty($verify['status']))return array('status'=>false,'message'=>$verify['message']??'Payaza could not verify this payment.');
		$state=strtolower(trim((string)($verify['payment_status']??'')));
		if(in_array($state,array('failed','transaction failed'),true)){$this->db->where('payment_reference',(string)$reference)->where('store_id',(int)$payment->store_id)->update('db_payaza_payments',array('payment_status'=>'FAILED','updated_at'=>date('Y-m-d H:i:s')));$this->db->where('payment_reference',(string)$reference)->where('store_id',(int)$payment->store_id)->where('status',0)->update('db_salespayments',array('status'=>2,'payment_note'=>'Payaza payment failed'));}
		$success=in_array($state,array('completed','funds received','success','successful','paid'),true);
		if(!$success||(string)($verify['payment_reference']??'')!==(string)$reference||abs((float)($verify['amount']??0)-(float)$payment->checkout_amount)>0.01||strtoupper((string)($verify['currency']??''))!=='NGN')return array('status'=>false,'message'=>'Payaza has not confirmed the expected payment amount yet.');
		if(!$this->payaza->confirm_sales_payment($reference,$verify))return array('status'=>false,'message'=>'Payment verified but its sale could not yet be updated. Contact support before paying again.');
		$meta=json_decode((string)($payment->meta_data??''),true);$result=array('status'=>true,'reference'=>$reference,'sales_id'=>(int)$payment->sales_id,'message'=>'Payaza payment verified and applied to the sale.');
		if(is_array($meta)&&!empty($meta['invoice_payment_token']))$result['invoice_url']=base_url('invoice/pay/'.rawurlencode($meta['invoice_payment_token']));
		return $result;
	}
}
