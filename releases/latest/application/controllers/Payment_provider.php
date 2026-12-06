<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payment_provider extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
		$this->load->model('payment_provider_model', 'providers');
	}

	public function save_preference(){
		if(!$this->permissions('paystack_settings') && !$this->permissions('monnify_settings') && !$this->permissions('nomba_settings') && !$this->permissions('payaza_settings')){
			$this->output->set_status_header(403)->set_content_type('application/json')
				->set_output(json_encode(array('status'=>false, 'message'=>'You do not have permission to change the payment provider.')));
			return;
		}
		$store_id = (int)get_current_store_id();
		$user_id = (int)($this->session->userdata('inv_userid') ?: 0);
		$result = $this->providers->save_preferred($store_id,
			$this->input->post('provider', TRUE), $user_id);
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}
}
