<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Central-only control plane for provider costs, MartPoint fees and live approvals. */
class Payment_pricing extends MY_Controller {
	public function __construct(){ parent::__construct(); $this->load_global(); $this->load->model('payment_pricing_model','pricing'); }

	private function central_only(){
		if(!(function_exists('mp_is_central')&&mp_is_central())){show_error('Only Central can manage MartPoint Pay pricing and approvals.',403);return false;}
		$this->update_db();
		if(!$this->permissions('paystack_settings')&&!$this->permissions('monnify_settings')&&!$this->permissions('nomba_settings')&&!$this->permissions('payaza_settings')){show_error('You do not have permission to manage payment pricing.',403);return false;}
		return true;
	}

	public function index(){
		if(!$this->central_only())return;
		$data=$this->data;$data['page_title']='MartPoint Pay Pricing';$data['pricing_rules']=$this->pricing->rules();
		$data['provider_accounts']=$this->db->table_exists('db_payment_gateway_accounts')?$this->db->order_by('provider')->get('db_payment_gateway_accounts')->result():array();
		$data['provider_configs']=array();foreach(array('paystack','nomba','monnify','payaza') as $p)$data['provider_configs'][$p]=$this->pricing->provider_config($p);
		$data['pricing_ledger']=$this->pricing->recent_ledger();
		$data['content']=$this->load->view('payment_pricing',$data,true);$this->load->view('mp_layout',$data);
	}

	public function overview(){
		if(!$this->central_only())return;
		$from=trim((string)$this->input->get('from',true));$to=trim((string)$this->input->get('to',true));
		if(!$from)$from=date('Y-m-d',strtotime('-29 days'));if(!$to)$to=date('Y-m-d');
		if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)||$from>$to){$from=date('Y-m-d',strtotime('-29 days'));$to=date('Y-m-d');}
		$data=$this->data;$data['page_title']='MartPoint Pay Financial Overview';$data['financial']=$this->pricing->financial_overview($from,$to);
		$data['content']=$this->load->view('payment_financial_overview',$data,true);$this->load->view('mp_layout',$data);
	}

	public function save_rule(){
		if(!$this->central_only())return;
		$result=$this->pricing->save_rule($this->input->post(NULL,true),(int)($this->session->userdata('inv_userid')?:0));
		$this->output->set_content_type('application/json')->set_status_header(!empty($result['status'])?200:422)->set_output(json_encode($result));
	}

	public function save_approval(){
		if(!$this->central_only())return;
		$result=$this->pricing->update_provider_approval($this->input->post('provider',true),$this->input->post('commercial_terms_approved',true),$this->input->post('settlement_model_approved',true),$this->input->post('approval_note',true));
		$this->output->set_content_type('application/json')->set_status_header(!empty($result['status'])?200:422)->set_output(json_encode($result));
	}

	public function save_provider_config(){
		if(!$this->central_only())return;
		$result=$this->pricing->save_provider_config($this->input->post('provider',true),$this->input->post('pricing_model',true),$this->input->post('gateway_fee_handling',true),$this->input->post('native_passthrough_disabled',true));
		$this->output->set_content_type('application/json')->set_status_header(!empty($result['status'])?200:422)->set_output(json_encode($result));
	}

	public function reconcile(){
		if(!$this->central_only())return;
		$actualCost=$this->input->post('actual_provider_cost',true);$actualSettlement=$this->input->post('actual_merchant_settlement',true);$actualAmount=$this->input->post('actual_checkout_amount',true);
		foreach(array($actualCost,$actualSettlement,$actualAmount) as $value)if(!is_numeric($value)||(float)$value<0){$this->output->set_status_header(422)->set_content_type('application/json')->set_output(json_encode(array('status'=>false,'message'=>'Enter non-negative actual amounts from the provider settlement statement.')));return;}
		$ok=$this->pricing->reconcile($this->input->post('provider',true),$this->input->post('provider_reference',true),(float)$actualAmount,(float)$actualCost,(float)$actualSettlement);
		$result=array('status'=>(bool)$ok,'message'=>$ok?'Settlement reconciliation saved.':'Pricing ledger transaction was not found.');
		$this->output->set_content_type('application/json')->set_status_header($ok?200:404)->set_output(json_encode($result));
	}
}
