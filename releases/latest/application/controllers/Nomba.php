<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Nomba extends MY_Controller {
	public function __construct(){
		parent::__construct();
		if(!in_array(strtolower($this->router->fetch_method()), array('callback','webhook'), true)) $this->load_global();
		$this->load->model('nomba_model','nomba');
	}

	public function settings(){
		$this->permission_check('nomba_settings');
		$data=$this->data;
		$data['page_title']='Nomba Settings';
		$data['settings']=$this->nomba->get_settings();
		$data['store_account']=$this->nomba->get_store_account();
		$this->load->model('payment_provider_model','payment_providers');
		$data['provider_options']=$this->payment_providers->options((int)get_current_store_id());
		$data['preferred_provider']=$this->payment_providers->preferred((int)get_current_store_id());
		$data['enabled_providers']=$this->payment_providers->enabled_providers((int)get_current_store_id());
		$data['fee_payer']=$this->payment_providers->fee_payer((int)get_current_store_id());
		$data['central_managed']=function_exists('mp_is_central')&&!mp_is_central()&&$data['settings'];
		$data['is_central']=function_exists('mp_is_central')?mp_is_central():false;
		$data['content']=$this->load->view('nomba_settings',$data,true);
		$this->load->view('mp_layout',$data);
	}

	public function save_settings(){
		$this->permission_check('nomba_settings');
		if(function_exists('mp_is_central')&&!mp_is_central()){show_error('Only Central can configure Nomba credentials.',403);return;}
		$data=array('api_key'=>trim((string)$this->input->post('api_key',true)),
			'secret_key'=>trim((string)$this->input->post('secret_key',true)),
			'contract_code'=>trim((string)$this->input->post('contract_code',true)),
			'webhook_secret'=>trim((string)$this->input->post('webhook_secret',true)),
			'enabled'=>(int)$this->input->post('enabled'),'test_mode'=>(int)$this->input->post('test_mode'),
			'fleet_available'=>(int)$this->input->post('fleet_available')===1?1:0,
			'platform_fee_type'=>$this->input->post('platform_fee_type',true),
			'platform_fee_value'=>max(0,(float)$this->input->post('platform_fee_value')),
			'platform_fee_percent'=>0,'platform_fee_fixed'=>0,'platform_fee_cap'=>max(0,(float)$this->input->post('platform_fee_cap')),
			'access_token'=>null,'token_expires_at'=>null,'callback_url'=>base_url('storefront/nomba_callback'));
		if(!in_array($data['platform_fee_type'],array('none','percentage','flat'),true)) $data['platform_fee_type']='none';
		if($data['platform_fee_type']==='percentage') $data['platform_fee_percent']=min(100,$data['platform_fee_value']);
		if($data['platform_fee_type']==='flat') $data['platform_fee_fixed']=$data['platform_fee_value'];
		if($data['enabled'] && (!$data['api_key']||!$data['secret_key']||!$data['contract_code']||!$data['webhook_secret'])){
			$this->output->set_status_header(422)->set_output('Complete the Nomba client ID, client secret, account ID and webhook secret before enabling.');return;
		}
		$table='db_payment_gateway_accounts';
		foreach(array_keys($data) as $key) if(!$this->db->field_exists($key,$table)) unset($data[$key]);
		echo $this->nomba->save_settings($data)?'success':'failed';
	}

	public function save_store_account(){
		$this->permission_check_with_msg('nomba_settings');
		$storeId=(int)get_current_store_id();
		if(function_exists('mp_is_central')&&mp_is_central()) $storeId=(int)$this->input->post('store_id');
		if($storeId<=0){echo json_encode(array('status'=>false,'message'=>'Select a store first.'));return;}
		$result=$this->nomba->save_store_account($storeId,$this->input->post('account_id',true),(int)$this->input->post('enabled')===1);
		echo json_encode($result);
	}

	public function callback(){
		$reference=trim((string)($this->input->get('orderReference')?:$this->input->get('order_reference')?:$this->input->get('reference')?:$this->input->post('orderReference')));
		$payment=$reference!==''?$this->nomba->get_sales_payment($reference):null;
		if(!$payment){show_error('No Nomba sales payment matches this reference.',404);return;}
		$verify=$this->nomba->verify_transaction($reference,(int)$payment->store_id);
		$status=strtoupper((string)($verify['payment_status']??''));
		$paid=in_array($status,array('SUCCESS','PAID','COMPLETED','SUCCESSFUL'),true);
		$valid=!empty($verify['status'])&&$paid&&abs((float)($verify['amount']??0)-(float)$payment->checkout_amount)<=0.01
			&&strtoupper((string)($verify['currency']??''))==='NGN'&&(string)($verify['payment_reference']??'')===$reference;
		if($valid){$confirmed=$this->nomba->confirm_sales_payment($reference,$verify);$message=$confirmed?'Payment successful and applied to the sale automatically.':'Payment verified, but could not be matched to the sale. Contact support and do not pay again.';}
		else{$this->nomba->update_sales_payment_status($reference,$status?:'PENDING',(string)($verify['transaction_reference']??''));$confirmed=false;$message='Payment is not confirmed for the expected amount yet. If your bank shows a debit, do not pay again; contact the store.';}
		$meta=json_decode((string)($payment->meta_data??''),true);
		if(is_array($meta)&&!empty($meta['invoice_payment_token'])){redirect('invoice/pay/'.rawurlencode($meta['invoice_payment_token']).'?payment='.($confirmed?'success':'review'));return;}
		$this->load->view('paystack_callback',array('message'=>$message,'reference'=>$reference));
	}
	public function webhook(){
		$raw=file_get_contents('php://input');
		if(!$this->nomba->verify_webhook_signature($raw,$_SERVER)){show_error('Invalid Nomba webhook signature.',401);return;}
		$event=json_decode($raw,true);$data=$event['data']??array();$order=$data['order']??array();
		$reference=(string)($order['orderReference']??$data['transaction']['orderReference']??'');
		if($reference!==''){
			$salesPayment=$this->nomba->get_sales_payment($reference);
			if($salesPayment){
				$verify=$this->nomba->verify_transaction($reference,(int)$salesPayment->store_id);
				$status=strtoupper((string)($verify['payment_status']??''));
				if(!empty($verify['status'])&&in_array($status,array('SUCCESS','PAID','COMPLETED','SUCCESSFUL'),true)
					&&abs((float)($verify['amount']??0)-(float)$salesPayment->checkout_amount)<=0.01
					&&strtoupper((string)($verify['currency']??''))==='NGN'&&(string)($verify['payment_reference']??'')===$reference){
					$this->nomba->confirm_sales_payment($reference,$verify);
				}
				$this->output->set_status_header(200)->set_output('ok');return;
			}
			$this->load->library('storefront_gateway_payment_processor');
			$this->storefront_gateway_payment_processor->verifyAndFulfilNomba($reference);
		}
		$this->output->set_status_header(200)->set_output('ok');
	}

	public function generate_link(){
		if(!$this->provider_selected_for_store('nomba')){echo json_encode(array('status'=>false,'message'=>'Nomba is not enabled for this store.'));return;}
		$storeId=(int)get_current_store_id();$amount=(float)$this->input->post('amount');$salesId=(int)$this->input->post('sales_id');$customerId=(int)$this->input->post('customer_id');
		if($amount<=0){echo json_encode(array('status'=>false,'message'=>'Invalid payment amount.'));return;}
		$sale=$this->db->where('id',$salesId)->where('store_id',$storeId)->where('sales_status','Final')->get('db_sales')->row();
		if(!$sale){echo json_encode(array('status'=>false,'message'=>'The POS sale could not be found for this store.'));return;}
		$paid=$this->db->query('SELECT COALESCE(SUM(payment),0) AS amount FROM db_salespayments WHERE store_id=? AND sales_id=? AND status=1 AND COALESCE(confirmation_status,1)=1',array($storeId,$salesId))->row();
		$due=max(0,round((float)$sale->grand_total-(float)($paid->amount??0),2));
		if($due<=0||round($amount,2)>$due){echo json_encode(array('status'=>false,'message'=>'The payment amount exceeds this sale’s outstanding balance.'));return;}
		$customerId=(int)$sale->customer_id;
		$customer=$this->db->where('id',$customerId)->get('db_customers')->row();
		$customerEmail=trim((string)$this->input->post('email',true));if(!filter_var($customerEmail,FILTER_VALIDATE_EMAIL))$customerEmail=(string)($customer->email??'');
		if(!filter_var($customerEmail,FILTER_VALIDATE_EMAIL)){echo json_encode(array('status'=>false,'message'=>'A valid customer email is required.'));return;}
		$init=$this->nomba->init_transaction($amount,array('name'=>(string)($customer->customer_name??$this->input->post('customer_name',true)),'email'=>$customerEmail,'phone'=>(string)($customer->mobile??$this->input->post('phone',true))),array('purpose'=>'pos_payment','callback_url'=>base_url('nomba/callback')),$storeId);
		if(empty($init['status'])){echo json_encode($init);return;}
		$ref=(string)$init['payment_reference'];$this->load->helper('date');
		$row=array('store_id'=>$storeId,'payment_code'=>function_exists('get_init_code')?get_init_code('sales_payment',$storeId):('MP-'.strtoupper(substr($ref,-12))),'count_id'=>function_exists('get_count_id')?get_count_id('db_salespayments',$storeId):0,'sales_id'=>$salesId?:null,'payment_date'=>date('Y-m-d'),'payment_type'=>'Nomba','payment_mode_id'=>null,'payment'=>$amount,'payment_note'=>'Customer payment via Nomba','payment_reference'=>$ref,'confirmation_status'=>0,'created_date'=>date('Y-m-d'),'created_time'=>date('h:i:s a'),'created_by'=>'Nomba','system_ip'=>$this->input->ip_address(),'system_name'=>gethostname()?:'MartPoint','status'=>0,'account_id'=>null,'customer_id'=>$customerId?:null,'advance_adjusted'=>0,'cheque_number'=>null,'cheque_period'=>null,'cheque_status'=>'Pending');
		foreach(array_keys($row) as $column)if(!$this->db->field_exists($column,'db_salespayments'))unset($row[$column]);
		if(!$this->db->insert('db_salespayments',$row)||!$this->nomba->record_sales_payment($ref,$storeId,$salesId,$customerId,$amount,(float)$init['checkout_amount'],array('purpose'=>'pos_payment','checkout_url'=>$init['checkout_url']))){echo json_encode(array('status'=>false,'message'=>'Nomba checkout was created but MartPoint could not link the payment. Contact support before paying.'));return;}
		echo json_encode(array('status'=>true,'payment_reference'=>$ref,'checkout_url'=>$init['checkout_url'],'amount'=>$amount,'checkout_amount'=>$init['checkout_amount']));
	}

	private function provider_selected_for_store($provider){$this->load->model('payment_provider_model','payment_providers');return $this->payment_providers->is_enabled_for_store((string)$provider,(int)get_current_store_id());}
}
