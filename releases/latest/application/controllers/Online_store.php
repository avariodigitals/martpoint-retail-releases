<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Online Store Admin Controller
 * Manage storefront settings, online orders, services, and QR codes.
 */
class Online_store extends MY_Controller {

	/** Shown wherever money is recorded on an order while no receiving account is set. */
	const RECEIVING_ACCOUNT_MESSAGE = 'Choose the account that receives online order payments first: Online Store → Settings → Checkout & payments. Until then, money recorded on an order cannot reach Sales or the Account Book.';

	private function _can_edit(){
		return $this->permissions('online_store_edit') || is_admin() || is_store_admin() || $this->session->userdata('role_id') == 1;
	}

	/**
	 * Can view online store (dashboard, products, services, settings page).
	 * Requires online_store_view permission or admin/store_admin.
	 */
	private function _can_view(){
		return $this->permissions('online_store_view') || is_admin() || is_store_admin() || $this->session->userdata('role_id') == 1;
	}

	/**
	 * Can view/manage online orders.
	 * Requires online_store_orders OR online_store_view OR online_store_edit OR admin/store_admin.
	 * This lets Managers see orders without giving them full store editing.
	 */
	private function _can_view_orders(){
		return $this->permissions('online_store_orders') || $this->permissions('online_store_view') || $this->permissions('online_store_edit') || is_admin() || is_store_admin() || $this->session->userdata('role_id') == 1;
	}

	/**
	 * Can update order status / payment status.
	 * Requires online_store_orders OR online_store_edit OR admin/store_admin.
	 */
	private function _can_edit_orders(){
		return $this->permissions('online_store_orders') || $this->permissions('online_store_edit') || is_admin() || is_store_admin() || $this->session->userdata('role_id') == 1;
	}

	public function seed_permissions(){
		if(!is_admin() && !is_store_admin() && $this->session->userdata('role_id') != 1){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$roleId = store_admin_id();
		$perms = ['online_store_view', 'online_store_edit', 'attendance_view', 'attendance_edit'];
		foreach($perms as $p){
			$exists = $this->db->where('role_id', $roleId)->where('store_id', $storeId)->where('permissions', $p)->get('db_permissions')->num_rows();
			if(!$exists){
				$this->db->insert('db_permissions', ['role_id' => $roleId, 'store_id' => $storeId, 'permissions' => $p]);
			}
		}
		echo json_encode(['status' => 'success', 'message' => 'Permissions seeded for Store Admin']);
	}

	public function __construct(){
		parent::__construct();
		$this->load_global();
		if(!mp_feature_enabled('online_store')){
			$this->show_feature_not_activated('online_store');
			return;
		}
		if(!$this->permissions('online_store_view') && !$this->permissions('online_store_orders') && !$this->permissions('online_store_edit') && !is_admin() && !is_store_admin() && $this->session->userdata('role_id') != 1){
			$this->show_access_denied_page();
			return;
		}
		$this->load->model('storefront_model');
		$this->load->model('paystack_model','paystack');
	}

	// ============== DASHBOARD ==============

	public function index(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		if($this->_building_website()){
			$canRead=$this->permissions('leads_view') && mp_feature_enabled('leads');
			$this->_website_render('B2B website','website',array_merge($this->building_website_model->inbox((array)$this->input->get(),$canRead),['can_edit_website'=>$this->_can_edit(),'can_view_leads'=>$canRead]));
			return;
		}
		$data = array_merge($this->data, [
			'page_title' => 'Online Store Dashboard',
			'stats' => $this->storefront_model->getTodaysOrderStats(),
			'recent_orders' => $this->storefront_model->getOrders(null, null, 10, 0),
			'top_products' => $this->storefront_model->getTopOnlineProducts(null, 5)
		]);
		$data['content'] = $this->load->view('online_store/dashboard', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	// ============== SETTINGS ==============

	/** Search the shared Nigeria location catalogue for shipping-zone pickers. */
	public function location_states(){
		if(!$this->_can_edit()){ $this->output->set_status_header(403)->set_output('Access denied'); return; }
		$rows=[];
		if($this->db->table_exists('ng_states')) $rows=$this->db->select('id,name,capital,type')->from('ng_states')->order_by('name','ASC')->get()->result_array();
		// Older installs may not have run the full location import yet. Keep the
		// zone editor usable from the app's existing Nigeria state records meanwhile.
		if(!$rows && $this->db->table_exists('db_states')){
			$storeId=(int)get_current_store_id();
			$rows=$this->db->select('id,state AS name')->from('db_states')->where('status',1)->where('country','Nigeria')->where('store_id',NULL)->order_by('state','ASC')->get()->result_array();
			if(!$rows) $rows=$this->db->select('id,state AS name')->from('db_states')->where('status',1)->where('country','Nigeria')->where('store_id',$storeId)->order_by('state','ASC')->get()->result_array();
			if(!$rows) $rows=$this->db->select('id,state AS name')->from('db_states')->where('status',1)->where('country','Nigeria')->order_by('state','ASC')->get()->result_array();
			$seen=[];$normalized=[];
			foreach($rows as $row){$key=strtolower(trim((string)$row['name']));if($key===''||isset($seen[$key]))continue;$seen[$key]=true;$normalized[]=['id'=>'ng-legacy-'.(int)$row['id'],'name'=>(string)$row['name'],'capital'=>'','type'=>'state'];}
			$rows=$normalized;
		}
		if(!$rows){$this->output->set_status_header(503)->set_content_type('application/json')->set_output(json_encode(['status'=>false,'message'=>'Nigeria location data is not available yet. Run the location-data migration or add Nigeria states first.']));return;}
		$this->output->set_content_type('application/json')->set_output(json_encode(['status'=>true,'states'=>$rows]));
	}

	/** Search cities by selected state IDs; bounded results keep large states fast. */
	public function location_cities(){
		if(!$this->_can_edit()){ $this->output->set_status_header(403)->set_output('Access denied'); return; }
		$raw=(string)$this->input->get('states',TRUE);$q=trim((string)$this->input->get('q',TRUE));
		$states=array_values(array_unique(array_filter(array_map('trim',explode(',',$raw)),function($id){return (bool)preg_match('/^ng-[a-z0-9-]{2,70}$/',$id);})));
		if(!$states||strlen($q)<2){$this->output->set_content_type('application/json')->set_output(json_encode(['status'=>true,'cities'=>[]]));return;}
		$rows=[];$stateNames=[];
		if($this->db->table_exists('ng_states')){
			$valid=$this->db->select('id,name')->from('ng_states')->where_in('id',$states)->get()->result_array();
			foreach($valid as $state)$stateNames[$state['id']]=$state['name'];
			if($stateNames && $this->db->table_exists('ng_places')){
				$this->db->select('state_id,name,MIN(id) AS id,MAX(is_shortlisted) AS is_shortlisted,MAX(is_state_capital) AS is_state_capital',FALSE)
					->from('ng_places')->where_in('state_id',array_keys($stateNames))
					->group_start()->like('name',$q)->or_like('ascii_name',$q)->group_end()
					->group_by(['state_id','name'])->order_by('is_state_capital','DESC')->order_by('is_shortlisted','DESC')->order_by('name','ASC')->limit(60);
				$rows=$this->db->get()->result_array();
				foreach($rows as &$row)$row['state_name']=$stateNames[$row['state_id']]??'';unset($row);
			}
		}
		// Fall back to the legacy application city table if the full import is
		// pending, or if this database still has only its older state/city records.
		if(!$rows && $this->db->table_exists('db_states') && $this->db->table_exists('db_cities')){
			$legacyIds=[];
			foreach($states as $id) if(preg_match('/^ng-legacy-([0-9]+)$/',$id,$match)) $legacyIds[]=(int)$match[1];
			$legacyStates=[];
			if($legacyIds){$legacyStates=$this->db->select('id,state AS name')->from('db_states')->where('status',1)->where('country','Nigeria')->where_in('id',$legacyIds)->get()->result_array();}
			elseif($stateNames){$names=array_values($stateNames);if(in_array('Federal Capital Territory',$names,true))$names[]='FCT';$legacyStates=$this->db->select('id,state AS name')->from('db_states')->where('status',1)->where('country','Nigeria')->where_in('state',$names)->get()->result_array();}
			$legacyNames=[];foreach($legacyStates as $state)$legacyNames[(int)$state['id']]=$state['name'];
			if($legacyNames){
				$pickerStateIds=[];
				foreach($states as $requestedId){
					if(preg_match('/^ng-legacy-([0-9]+)$/',$requestedId,$match)) $pickerStateIds[(int)$match[1]]=$requestedId;
					elseif(isset($stateNames[$requestedId])) foreach($legacyNames as $legacyId=>$legacyName) if(strcasecmp(trim((string)$legacyName),trim((string)$stateNames[$requestedId]))===0) $pickerStateIds[(int)$legacyId]=$requestedId;
				}
				$legacyRows=$this->db->select('id,state_id,city')->from('db_cities')->where('status',1)->where_in('state_id',array_keys($legacyNames))->like('city',$q)->order_by('city','ASC')->limit(60)->get()->result_array();
				foreach($legacyRows as $city){$legacyId=(int)$city['state_id'];$rows[]=['id'=>'lc-'.(int)$city['id'],'state_id'=>$pickerStateIds[$legacyId]??('ng-legacy-'.$legacyId),'name'=>(string)$city['city'],'state_name'=>(string)($legacyNames[$legacyId]??'')];}
			}
		}
		$this->output->set_content_type('application/json')->set_output(json_encode(['status'=>true,'cities'=>$rows]));
	}

	public function settings(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		if($this->_building_website()){
			$this->_website_render('Website settings','website_settings');return;
		}
		$storeId = get_current_store_id();
		$this->load->library('storefront_paypal');
		$data = array_merge($this->data, [
			'page_title' => 'Online Store Settings',
			'settings' => $this->storefront_model->getSettings($storeId),
			'store' => get_store_details($storeId),
			'is_saved' => $this->db->where('store_id', $storeId)->get('db_storefront_settings')->num_rows() > 0,
			'categories' => $this->db->where('store_id', $storeId)->where('status', 1)->get('db_category')->result(),
			'warehouses' => $this->db->where('store_id', $storeId)->where('status', 1)->get('db_warehouse')->result(),
			'paystack_enabled' => $this->paystack->is_enabled(),
			'online_payment_accounts' => $this->_onlinePaymentAccounts($storeId),
			'paypal_account' => $this->storefront_paypal->accountSummary($storeId)
		]);
		$data['shipping_countries']=$this->db->select('country')->from('db_country')->where('status',1)->order_by('country','ASC')->get()->result_array();
		$this->load->helper('inventory');
		$data['shipping_states']=mp_shipping_zone_states($storeId);
		$data['shipping_zone_rows']=mp_shipping_zone_editor_rows($data['settings']->city_shipping_json ?? '');
		$data['content'] = $this->load->view('online_store/settings', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	private function _onlinePaymentAccounts($storeId){
		if(!$this->db->table_exists('ac_accounts')) return [];
		$this->db->select('id,account_name')->from('ac_accounts')->where('store_id',(int)$storeId)->where('status',1);
		if($this->db->field_exists('delete_bit','ac_accounts')) $this->db->where('delete_bit',0);
		return $this->db->order_by('account_name','ASC')->get()->result();
	}

	/** Save store-scoped PayPal REST credentials. The secret is never returned to the browser. */
	public function save_paypal_settings(){
		if(!$this->_can_edit()){$this->output->set_status_header(403)->set_output(json_encode(['status'=>'error','message'=>'Access denied']));return;}
		$storeId=(int)get_current_store_id();$this->load->library('storefront_paypal');
		try{
			if(!$this->db->table_exists('db_storefront_paypal_accounts')) throw new RuntimeException('Run the MartPoint database migrations before configuring storefront PayPal.');
			$this->storefront_paypal->saveAccount($storeId,[
				'client_id'=>$this->input->post('paypal_client_id',TRUE),
				'client_secret'=>$this->input->post('paypal_client_secret'),
				'webhook_id'=>$this->input->post('paypal_webhook_id',TRUE),
				'environment'=>$this->input->post('paypal_environment',TRUE),
				'enabled'=>$this->input->post('paypal_checkout_enabled'),
				'updated_by'=>(int)$this->session->userdata('user_id'),
			]);
			$out=['status'=>'success','message'=>'PayPal storefront settings saved.'];
		}catch(Throwable $e){$out=['status'=>'error','message'=>$e->getMessage()];}
		$this->output->set_content_type('application/json')->set_output(json_encode($out));
	}

	/** Building Materials is a website/intake channel, not an order desk. */
	private function _building_website(){
		if((mp_get_store_profile()['industry_type'] ?? '')!=='building_materials')return false;
		$this->load->helper('building_workspace');
		$this->load->model('building_website_model');
		return true;
	}
	private function _website_render($title,$view,array $extra=[]){
		$settings=$this->storefront_model->getSettings(get_current_store_id());
		bm_workspace_render(array_merge($this->data,['page_title'=>$title,'website_settings'=>$settings],$extra),'building_materials/'.$view);
	}
	/** Resolve from the signed-in store, never a copied preview slug or query ID. */
	public function view_website(){
		if(!mp_feature_enabled('online_store')){show_error('Online Store is not enabled for this business.',403);return;}
		if(!$this->_can_view()){show_error('Access denied',403);return;}
		$store=(int)get_current_store_id();
		$settings=$this->db->where('store_id',$store)->get('db_storefront_settings')->row();
		if(!$settings || trim((string)$settings->store_slug)===''){
			show_error('This business has not configured its website address. Open Online Store settings first.',409);return;
		}
		$resolved=$this->storefront_model->getStoreBySlug($settings->store_slug);
		if(!$resolved || (int)$resolved->store_id!==$store){
			show_error('The website address could not be matched to this business. Please review Online Store settings.',409);return;
		}
		$page=$this->input->get('page');
		$profile = function_exists('mp_get_store_profile') ? mp_get_store_profile($store) : [];
		$isPharmacy = in_array(strtolower((string)($profile['industry_type'] ?? '')), ['pharmacy', 'medical_store', 'healthcare'], true);
		$basePath = $isPharmacy && !empty($settings->partner_marketplace_enabled)
			? '/store/'.rawurlencode($settings->store_slug).'/pharmacy'
			: '/store/'.rawurlencode($settings->store_slug);
		// Keep legacy content pages on the standard storefront until they are
		// mapped into the pharmacy journey as well.
		if($page === 'contact'){
			redirect(base_url('/store/'.rawurlencode($settings->store_slug).'/contact'));
			return;
		}
		redirect(base_url($basePath));
	}
	public function enquiry($id=0){
		if(!$this->_building_website() || !$this->_can_view()){show_error('Access denied',403);return;}
		$this->permission_check('leads_view');
		if(!mp_feature_enabled('leads')){show_error('CRM intake is not enabled',403);return;}
		$lead=$this->building_website_model->enquiry((int)$id);
		if(!$lead){show_404();return;}
		$this->load->model(['building_workspace_model','leads_model']);
		$handoff=$this->permissions('leads_edit') && $this->permissions('service_jobs_add') && $this->permissions('service_jobs_view') && $this->permissions('customers_view') && mp_feature_enabled('service_jobs');
		$choices=$handoff?$this->building_workspace_model->choices():['customers'=>[],'sites'=>[],'staff'=>[]];
		if(!$handoff && $this->permissions('leads_edit'))$choices['staff']=$this->db->select('id,username')->where('store_id',get_current_store_id())->where('status',1)->where_not_in('role_id',get_excluded_staff_roles(get_current_store_id()))->where_not_in('id',get_excluded_user_ids(get_current_store_id()))->get('db_users')->result();
		$this->_website_render('Website enquiry #'.(int)$id,'website_enquiry',array_merge($choices,[
			'lead'=>$lead,'activities'=>$this->leads_model->getActivities((int)$id),
			'linked_records'=>$this->permissions('service_jobs_view')?$this->building_website_model->links($lead):[],
			'can_triage'=>$this->permissions('leads_edit'),
			'can_handoff'=>$handoff,
			'can_create_customer'=>$this->permissions('customers_add'),
		]));
	}
	public function route_enquiry($id=0){
		if(!$this->_building_website() || !$this->_can_view()){show_error('Access denied',403);return;}
		$this->permission_check('leads_view');$this->permission_check('leads_edit');
		if($this->input->method()!=='post'){show_404();return;}
		$input=(array)$this->input->post(null,true);
		try{
			if(($input['action'] ?? '')==='handoff'){
				$this->permission_check('service_jobs_add');$this->permission_check('service_jobs_view');$this->permission_check('customers_view');
				if(!mp_feature_enabled('service_jobs') || !mp_feature_enabled('leads'))throw new InvalidArgumentException('Enable CRM and field operations before routing requests.');
				if(empty($input['customer_id']))$this->permission_check('customers_add');
				$this->building_website_model->handoff((int)$id,$input);
				$this->session->set_flashdata('success','Request linked to operations. Open the linked record below.');
			}else{
				$this->building_website_model->triage((int)$id,$input);
				$this->session->set_flashdata('success','CRM owner, status and follow-up updated.');
			}
		}catch(InvalidArgumentException $e){$this->session->set_flashdata('website_error',$e->getMessage());}
		catch(Throwable $e){log_message('error','Website intake: '.$e->getMessage());$this->session->set_flashdata('website_error','Could not save. No partial handoff was retained.');}
		redirect('online_store/enquiry/'.(int)$id.($this->input->get('screen')==='mobile'?'?screen=mobile':''));
	}
	public function save_website_settings(){
		if(!$this->_building_website() || !$this->_can_edit()){show_error('Access denied',403);return;}
		if($this->input->method()!=='post'){show_404();return;}
		try{
			$this->building_website_model->save_website_settings((array)$this->input->post(null,true));
			$this->session->set_flashdata('success','Website contact details and publishing updated.');
		}catch(InvalidArgumentException $e){$this->session->set_flashdata('website_error',$e->getMessage());}
		catch(Throwable $e){log_message('error','B2B website settings: '.$e->getMessage());$this->session->set_flashdata('website_error','Could not save website settings.');}
		redirect('online_store/settings'.($this->input->get('screen')==='mobile'?'?screen=mobile':''));
	}

	public function save_settings(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		if(!$storeId){
			echo json_encode(['status' => 'error', 'message' => 'Store ID not found in session']);
			return;
		}

		// Check storefront limit if creating new
		$existing = $this->storefront_model->getSettings($storeId);
		if(!$existing || empty($existing->store_slug)){
			$storefront_used = get_storefront_usage();
			$storefront_limit = get_subscription_limit('storefront_limit');
			if($storefront_limit > 0 && $storefront_used >= $storefront_limit){
				echo json_encode(['status' => 'error', 'message' => 'Storefront limit reached ('.$storefront_used.'/'.$storefront_limit.'). Contact admin to upgrade subscription.']);
				return;
			}
		}

		try {
			$slug = trim($this->input->post('store_slug'));
			$slug = strtolower(preg_replace('/[^a-z0-9-]/', '-', $slug));
			$slug = trim($slug, '-');
			if(!$slug){
				$store = get_store_details($storeId);
				$slug = strtolower(preg_replace('/[^a-z0-9-]/', '-', $store ? $store->store_name : 'store'));
				$slug = trim($slug, '-');
			}

			$data = [
				'store_slug' => $slug,
				'store_description' => $this->input->post('store_description'),
				'whatsapp_number' => $this->input->post('whatsapp_number'),
				'store_email' => $this->input->post('store_email'),
				'store_phone' => $this->input->post('store_phone'),
				'store_address' => $this->input->post('store_address'),
				'default_branch_id' => (int)$this->input->post('default_branch_id'),
				'store_status' => $this->input->post('store_status'),
				'allow_paystack' => $this->input->post('allow_paystack') ? 1 : 0,
				'allow_whatsapp' => $this->input->post('allow_whatsapp') ? 1 : 0,
				'allow_pay_on_delivery' => $this->input->post('allow_pay_on_delivery') ? 1 : 0,
				'customer_verification_mode' => in_array($this->input->post('customer_verification_mode', TRUE), ['sms','email','off'], true) ? $this->input->post('customer_verification_mode', TRUE) : 'sms',
				'shipping_notice' => trim($this->input->post('shipping_notice')),
				'shipping_methods_json' => $this->_build_shipping_methods_json(),
				'city_shipping_enabled' => $this->input->post('city_shipping_enabled') ? 1 : 0,
				'city_shipping_json' => $this->_build_city_shipping_json(),
				'allow_services' => $this->input->post('allow_services') ? 1 : 0,
				'allow_backorder' => $this->input->post('allow_backorder') ? 1 : 0,
				'show_search' => $this->input->post('show_search') ? 1 : 0,
				'show_categories' => $this->input->post('show_categories') ? 1 : 0,
				'show_whatsapp_cta' => $this->input->post('show_whatsapp_cta') ? 1 : 0,
				'cart_recovery_enabled' => $this->input->post('cart_recovery_enabled') ? 1 : 0,
				'abandoned_after_hours' => max(1, min(720, (int)$this->input->post('abandoned_after_hours'))),
				'featured_products_limit' => (int)($this->input->post('featured_products_limit') ?: 8),
				'instagram_access_token' => trim($this->input->post('instagram_access_token')),
				'instagram_username' => trim($this->input->post('instagram_username')),
				'instagram_business_account_id' => trim($this->input->post('instagram_business_account_id')),
				'whatsapp_api_token' => trim($this->input->post('whatsapp_api_token')),
				'whatsapp_phone_number_id' => trim($this->input->post('whatsapp_phone_number_id')),
				'whatsapp_webhook_verify_token' => trim($this->input->post('whatsapp_webhook_verify_token')),
				'whatsapp_api_enabled' => $this->input->post('whatsapp_api_enabled') ? 1 : 0,
				'facebook_page_access_token' => trim($this->input->post('facebook_page_access_token')),
				'facebook_page_id' => trim($this->input->post('facebook_page_id')),
				'google_places_api_key' => trim($this->input->post('google_places_api_key')),
				'gmb_place_id' => trim($this->input->post('gmb_place_id')),
				'trust_badges_json' => json_encode([
					['title' => trim($this->input->post('tb_1_title')), 'desc' => trim($this->input->post('tb_1_desc'))],
					['title' => trim($this->input->post('tb_2_title')), 'desc' => trim($this->input->post('tb_2_desc'))],
					['title' => trim($this->input->post('tb_3_title')), 'desc' => trim($this->input->post('tb_3_desc'))],
					['title' => trim($this->input->post('tb_4_title')), 'desc' => trim($this->input->post('tb_4_desc'))]
				]),
				'newsletter_title' => trim($this->input->post('newsletter_title')),
				'newsletter_subtitle' => trim($this->input->post('newsletter_subtitle'))
			];
			if($this->db->field_exists('online_payment_account_id','db_storefront_settings')){
				$accountId = (int)$this->input->post('online_payment_account_id');
				if($accountId > 0){
					if(!$this->db->table_exists('ac_accounts')) throw new InvalidArgumentException('The account list is unavailable.');
					$accountQuery = $this->db->where('id',$accountId)->where('store_id',(int)$storeId)->where('status',1);
					if($this->db->field_exists('delete_bit','ac_accounts')) $accountQuery->where('delete_bit',0);
					if(!$accountQuery->count_all_results('ac_accounts')) throw new InvalidArgumentException('Choose an active account belonging to this store.');
				}
				$data['online_payment_account_id'] = $accountId > 0 ? $accountId : null;
			}
			// The guest customer-pricing prompt is store-controlled, while prices
			// remain resolved and validated by the server-side customer policy.
			if($this->db->field_exists('customer_pricing_notice_enabled', 'db_storefront_settings')){
				$data['customer_pricing_notice_enabled'] = $this->input->post('customer_pricing_notice_enabled') ? 1 : 0;
				$data['customer_pricing_notice_title'] = mb_substr(trim((string)$this->input->post('customer_pricing_notice_title', TRUE)) ?: 'Customer pricing', 0, 120);
				$data['customer_pricing_notice_text'] = mb_substr(trim((string)$this->input->post('customer_pricing_notice_text', TRUE)) ?: 'Sign in to My Account to check whether the store has assigned your account to a customer pricing group.', 0, 500);
				$data['customer_pricing_notice_link_text'] = mb_substr(trim((string)$this->input->post('customer_pricing_notice_link_text', TRUE)) ?: 'Sign in to My Account', 0, 80);
			}
			if(!$this->db->field_exists('customer_verification_mode', 'db_storefront_settings')) unset($data['customer_verification_mode']);
			// Multi-currency checkout is an independent, explicit store opt-in.
			// Rates use the single convention: 1 foreign unit = X base units.
			if($this->db->field_exists('storefront_tax_enabled','db_storefront_settings')){
				$taxRate=$this->input->post('storefront_tax_rate');
				if($taxRate!==null&&$taxRate!==''&&(!is_numeric($taxRate)||!is_finite((float)$taxRate)||(float)$taxRate<0||(float)$taxRate>100))throw new InvalidArgumentException('Storefront tax rate must be between 0 and 100 percent.');
				$data['storefront_tax_enabled']=$this->input->post('storefront_tax_enabled')?1:0;
				$data['storefront_tax_rate']=max(0,(float)$taxRate);
				$data['storefront_tax_mode']=$this->input->post('storefront_tax_mode')==='inclusive'?'inclusive':'exclusive';
			}
			if($this->db->field_exists('multicurrency_enabled','db_storefront_settings')){
				$this->load->library('storefront_currency');
				$enabled=[]; foreach((array)$this->input->post('checkout_currency') as $code){$code=strtoupper(trim((string)$code));if(in_array($code,['NGN','CAD','USD','EUR','GBP'],true)&&!in_array($code,$enabled,true))$enabled[]=$code;}
				$rates=[]; foreach(['CAD','USD','EUR','GBP'] as $code){$raw=$this->input->post('rate_'.$code);if($raw!==null&&$raw!==''){if(!is_numeric($raw)||!is_finite((float)$raw)||(float)$raw<=0)throw new InvalidArgumentException('Exchange rates must be finite values greater than zero.');$rates[$code]=(float)$raw;}}
				$defaults=['NG'=>'NGN','CA'=>'CAD','GB'=>'GBP','US'=>'USD'];
				foreach((array)$this->input->post('country_code') as $i=>$country){$country=strtoupper(trim((string)$country));$currency=strtoupper(trim((string)($this->input->post('country_currency')[$i] ?? '')));if(preg_match('/^[A-Z]{2}$/',$country)&&in_array($currency,['NGN','CAD','USD','EUR','GBP'],true))$defaults[$country]=$currency;}
				$baseCurrency=$this->storefront_currency->baseCode($storeId);
				$gatewayMap=[]; foreach(['NGN'=>'paystack','CAD'=>'paypal','USD'=>'paypal','EUR'=>'paypal','GBP'=>'paypal'] as $c=>$g){$gatewayMap[$c]=$g;}
				if($baseCurrency!=='NGN')$gatewayMap[$baseCurrency]='paypal';
				$data['multicurrency_enabled']=$this->input->post('multicurrency_enabled')?1:0;
				$data['checkout_currencies_json']=json_encode(array_values(array_unique(array_merge(['NGN'],$enabled))));
				$data['currency_rates_json']=json_encode($rates);
				$data['currency_country_defaults_json']=json_encode($defaults);
				$data['currency_gateway_map_json']=json_encode($gatewayMap);
				$data['currency_default_code']=in_array(strtoupper((string)$this->input->post('currency_default_code')),array_merge(['NGN'],$enabled),true)?strtoupper((string)$this->input->post('currency_default_code')):'NGN';
				$data['currency_rates_updated_at']=date('Y-m-d H:i:s');
				$data['currency_rates_updated_by']=(int)$this->session->userdata('user_id');
			}
			// .73 adds automated-recovery columns — skip on unmigrated installs.
			// Automatic cart reminders are managed by Communications workflows. Preserve legacy settings for history.

			// Deliberate store-level opt-in. Keep legacy/unmigrated installs safe.
			if(!mp_pharmacy_industry(mp_get_store_profile($storeId)['industry_type'] ?? '') && $this->db->field_exists('partner_marketplace_enabled', 'db_storefront_settings')){
				$data['partner_marketplace_enabled'] = $this->input->post('partner_marketplace_enabled') ? 1 : 0;
			}

			$result = $this->storefront_model->saveSettings($storeId, $data);
			if($result){
				echo json_encode(['status' => 'success', 'message' => 'Settings saved successfully', 'store_url' => base_url('store/' . $slug)]);
			} else {
				$err = $this->db->error();
				echo json_encode(['status' => 'error', 'message' => 'Failed to save settings. DB error: ' . ($err['message'] ?? 'Unknown')]);
			}
		} catch (Exception $e) {
			echo json_encode(['status' => 'error', 'message' => 'Exception: ' . $e->getMessage()]);
		}
	}


	private function _build_shipping_methods_json(){
		$names = $this->input->post('sm_name');
		$fees = $this->input->post('sm_fee');
		$descs = $this->input->post('sm_desc');
		$enabled = $this->input->post('sm_enabled');
		$quote = $this->input->post('sm_quote');
		$free = $this->input->post('sm_free');
		$rowids = $this->input->post('sm_rowid');
		if(!is_array($names)) return json_encode([]);
		$methods = [];
		foreach($names as $i => $name){
			$name = trim($name);
			if($name === '') continue;
			$rowKey = (is_array($rowids) && isset($rowids[$i])) ? $rowids[$i] : $i;
			$isQuote = is_array($quote) && isset($quote[$rowKey]);
			$isFree = !$isQuote && is_array($free) && isset($free[$rowKey]);
			$methods[] = [
				'name' => $name,
				'fee' => ($isQuote || $isFree) ? 0 : (float)($fees[$i] ?? 0),
				'description' => trim($descs[$i] ?? ''),
				'enabled' => (is_array($enabled) && isset($enabled[$rowKey])) ? 1 : 0,
				'quote' => $isQuote ? 1 : 0,
				'free' => $isFree ? 1 : 0
			];
		}
		return json_encode($methods);
	}

	/**
	 * Build editable country/region/city delivery-fee rows for the online storefront.
	 * City, region, or country may be used as the destination level.
	 */
	private function _build_city_shipping_json(){
		$names = $this->input->post('cz_name');
		$countries = $this->input->post('cz_country');
		$states = $this->input->post('cz_state');
		$cities = $this->input->post('cz_city');
		$statesJson = $this->input->post('cz_states_json');
		$citiesJson = $this->input->post('cz_cities_json');
		$wildcards = $this->input->post('cz_wildcard');
		$fees   = $this->input->post('cz_fee');
		$mins   = $this->input->post('cz_min_order');
		$frees  = $this->input->post('cz_free_over');
		if(!is_array($cities)) return json_encode([]);
		$zones = [];
		foreach($cities as $i => $city){
			$city = trim($city);
			$country = trim(is_array($countries) ? ($countries[$i] ?? '') : '');
			$state = trim(is_array($states) ? ($states[$i] ?? '') : '');
			$baseZone = [
				'name' => trim(is_array($names) ? ($names[$i] ?? '') : ''),
				'country' => $country,
				'fee'   => (float)(is_array($fees) ? ($fees[$i] ?? 0) : 0),
			];
			$min = (float)(is_array($mins) ? ($mins[$i] ?? 0) : 0);
			$free = (float)(is_array($frees) ? ($frees[$i] ?? 0) : 0);
			if($min > 0) $baseZone['min_order'] = $min;
			if($free > 0) $baseZone['free_over'] = $free;
			$selectedStates=json_decode(is_array($statesJson)?(string)($statesJson[$i]??''):'',true);
			$selectedCities=json_decode(is_array($citiesJson)?(string)($citiesJson[$i]??''):'',true);
			$includeWildcard=is_array($wildcards)&&isset($wildcards[$i]);
			if(strcasecmp($country,'Nigeria')===0 && $this->db->table_exists('ng_states') && $this->db->table_exists('ng_places') && is_array($selectedStates)){
				$ids=array_values(array_unique(array_filter(array_map(function($row){return is_array($row)?(string)($row['id']??''):'';},$selectedStates),function($id){return (bool)preg_match('/^ng-[a-z0-9-]{2,70}$/',$id);})));
				$validStates=$ids?$this->db->select('id,name')->where_in('id',$ids)->get('ng_states')->result_array():[];
				$stateNames=[];foreach($validStates as $row)$stateNames[$row['id']]=$row['name'];
				if($selectedCities && is_array($selectedCities) && $stateNames){
					$placeIds=array_values(array_unique(array_filter(array_map(function($row){return is_array($row)?(string)($row['id']??''):'';},$selectedCities),function($id){return (bool)preg_match('/^gn-[0-9]+$/',$id);})));
					$places=$placeIds?$this->db->select('id,state_id,name')->where_in('id',$placeIds)->where_in('state_id',array_keys($stateNames))->get('ng_places')->result_array():[];
					if($places){
						foreach($places as $place){
							$zone=$baseZone;$zone['state']=$stateNames[$place['state_id']];$zone['city']=$place['name'];$zones[]=$zone;
						}
						if($includeWildcard)foreach($stateNames as $stateName){$zone=$baseZone;$zone['state']=$stateName;$zone['city']='*';$zones[]=$zone;}
						continue;
					}
				}
				if($stateNames && !$selectedCities){foreach($stateNames as $stateName){$zone=$baseZone;$zone['state']=$stateName;$zone['city']=$includeWildcard?'*':'';$zones[]=$zone;}continue;}
			}
			// Support the editor against legacy application state/city rows when
			// the full GeoNames migration has not reached this database yet.
			if(strcasecmp($country,'Nigeria')===0 && is_array($selectedStates) && $this->db->table_exists('db_states') && $this->db->table_exists('db_cities')){
				$legacyStateIds=[];$selectedStateNames=[];
				foreach($selectedStates as $selectedState){$id=is_array($selectedState)?(string)($selectedState['id']??''):'';$name=is_array($selectedState)?trim((string)($selectedState['name']??'')):'';if(preg_match('/^ng-legacy-([0-9]+)$/',$id,$match))$legacyStateIds[]=(int)$match[1];if($name!=='')$selectedStateNames[]=$name;}
				$legacyStates=$legacyStateIds?$this->db->select('id,state')->from('db_states')->where('status',1)->where('country','Nigeria')->where_in('id',$legacyStateIds)->get()->result_array():[];
				if(!$legacyStates && $selectedStateNames){if(in_array('Federal Capital Territory',$selectedStateNames,true))$selectedStateNames[]='FCT';$legacyStates=$this->db->select('id,state')->from('db_states')->where('status',1)->where('country','Nigeria')->where_in('state',$selectedStateNames)->get()->result_array();}
				$legacyStateNames=[];foreach($legacyStates as $legacyState)$legacyStateNames[(int)$legacyState['id']]=$legacyState['state'];
				if($legacyStateNames){
					$cityIds=[];if(is_array($selectedCities))foreach($selectedCities as $selectedCity){$id=is_array($selectedCity)?(string)($selectedCity['id']??''):'';if(preg_match('/^lc-([0-9]+)$/',$id,$match))$cityIds[]=(int)$match[1];}
					if($cityIds){
						$legacyCities=$this->db->select('id,state_id,city')->from('db_cities')->where('status',1)->where_in('id',$cityIds)->where_in('state_id',array_keys($legacyStateNames))->get()->result_array();
						foreach($legacyCities as $legacyCity){$zone=$baseZone;$zone['state']=$legacyStateNames[(int)$legacyCity['state_id']];$zone['city']=$legacyCity['city'];$zones[]=$zone;}
						if($includeWildcard)foreach($legacyStateNames as $stateName){$zone=$baseZone;$zone['state']=$stateName;$zone['city']='*';$zones[]=$zone;}
						continue;
					}
					if($selectedCities) continue;
					foreach($legacyStateNames as $stateName){$zone=$baseZone;$zone['state']=$stateName;$zone['city']=$includeWildcard?'*':'';$zones[]=$zone;}
					continue;
				}
			}
			if($city === '' && $state === '' && $country === '') continue;
			$baseZone['state']=$state;$baseZone['city']=$includeWildcard?'*':$city;$zones[]=$baseZone;
		}
		return json_encode($zones);
	}

	public function debug_storefront(){
		if(!$this->_can_edit()){ echo json_encode(['status' => 'error', 'message' => 'Access denied']); return; }
		$storeId = get_current_store_id();
		$settings = $this->storefront_model->getSettings($storeId);
		$bySlug = $this->storefront_model->getStoreBySlug($settings->store_slug ?? '');
		$tables = [];
		foreach(['db_storefront_settings','db_online_orders','db_online_order_items','db_services','db_qr_codes'] as $t){
			$tables[$t] = $this->db->query("SHOW TABLES LIKE '$t'")->num_rows() > 0;
		}
		echo json_encode([
			'store_id' => $storeId,
			'settings' => $settings,
			'slug_lookup' => $bySlug ? 'found' : 'not found',
			'tables' => $tables
		]);
	}

	// ============== ONLINE ORDERS ==============

	public function orders(){
		if(!$this->_can_view_orders()){ $this->show_access_denied_page(); return; }
		$storeId = (int)get_current_store_id();
		$this->load->model('online_payments_model', 'onlinepay');
		$this->onlinepay->reconcileStoreOrders($storeId, 50, (int)$this->session->userdata('inv_userid'));
		$status = $this->input->get('status', TRUE);
		if(!in_array($status, ['pending','paid','processing','ready','completed','cancelled'], true)) $status = null;
		$paymentStatus = $this->input->get('payment_status', TRUE);
		$allowedPaymentStatuses = ['paid','unpaid','partially_paid','failed','refunded'];
		if(!in_array($paymentStatus, $allowedPaymentStatuses, true)) $paymentStatus = null;
		$filters = $this->_online_order_date_filters();
		$data = array_merge($this->data, [
			'page_title' => 'Online Orders',
			'orders' => $this->storefront_model->getOrders(null, $status ?: null, 500, 0, $paymentStatus, $filters),
			'total' => $this->storefront_model->countOrders(null, $status ?: null, $paymentStatus, $filters),
			'order_summary' => $this->storefront_model->getOrderSummary(null, $status ?: null, $paymentStatus, $filters),
			'order_filters' => $filters,
			'current_status' => $status ?: 'all',
			'current_payment_status' => $paymentStatus ?: 'all',
		]);
		$data['content'] = $this->load->view('online_store/orders', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	private function _online_order_date_filters(){
		$filters = array('from'=>trim((string)$this->input->get('from', TRUE)), 'to'=>trim((string)$this->input->get('to', TRUE)));
		foreach($filters as $key=>$value){
			if($value === '') continue;
			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Africa/Lagos'));
			$errors = DateTimeImmutable::getLastErrors();
			if(!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d') !== $value) $filters[$key] = '';
		}
		if($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) $filters = array('from'=>'','to'=>'');
		return $filters;
	}

	/** Store-scoped Paystack activity for straightforward payment reconciliation. */
	public function payment_statement(){
		if(!$this->_can_view_orders()){ $this->show_access_denied_page(); return; }
		$storeId = (int)get_current_store_id();
		$page = max(1, (int)$this->input->get('page'));
		$filters = array(
			'from'=>trim((string)$this->input->get('from', TRUE)),
			'to'=>trim((string)$this->input->get('to', TRUE)),
			'status'=>strtolower(trim((string)$this->input->get('status', TRUE))),
		);
		if(!in_array($filters['status'], array('success','failed','abandoned'), true)) $filters['status'] = 'success';
		$statement = $this->paystack->martpoint_pay_statement($storeId, $page, $filters);
		$data = array_merge($this->data, [
			'page_title' => 'MartPoint Pay Statement',
			'statement_rows' => $statement['rows'] ?? [],
			'statement_total' => (int)($statement['total'] ?? 0),
			'statement_summary' => (array)($statement['summary'] ?? []),
			'statement_page' => (int)($statement['page'] ?? $page),
			'statement_page_count' => (int)($statement['page_count'] ?? 1),
			'statement_filters' => $filters,
			'statement_error' => empty($statement['status']) ? ($statement['message'] ?? 'MartPoint Pay statement is unavailable.') : '',
		]);
		$data['content'] = $this->load->view('online_store/payment_statement', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	/**
	 * Abandoned carts — persisted storefront carts that went stale with
	 * customer contact details attached. Recovery is a manual WhatsApp
	 * nudge carrying a per-cart restore link; nothing is sent automatically.
	 */
	public function abandoned_carts(){
		if(!$this->_can_view_orders()){ $this->show_access_denied_page(); return; }
		$storeId = get_current_store_id();
		$settings = $this->storefront_model->getSettings($storeId);
		$hours = max(1, (int)($settings->abandoned_after_hours ?? 24));
		$data = array_merge($this->data, [
			'page_title' => 'Abandoned Carts',
			'carts' => $this->storefront_model->getAbandonedCarts($storeId, $hours, 100),
			'enabled' => !empty($settings->cart_recovery_enabled),
			'hours' => $hours,
			'store_slug' => $settings->store_slug ?? ''
		]);
        $data['SITE_TITLE']=get_store_name();$data['can_remind']=$this->_can_edit_orders();
        if($this->input->get('screen')==='mobile' || ($this->input->get('screen')!=='desktop' && is_mobile())){$this->load->view('mobile/abandoned_carts',$data);return;}
		$data['content'] = $this->load->view('online_store/abandoned_carts', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	/** Record a manual recovery nudge so carts don't get spammed. */
	public function mark_cart_reminded(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$cartId = (int)$this->input->post('cart_id');
		$storeId = get_current_store_id();
		if(!$cartId){ echo json_encode(['status' => 'error', 'message' => 'Cart not found']); return; }
		$cart = $this->storefront_model->getCartById($cartId, $storeId);
		$settings = $this->storefront_model->getSettings($storeId);
		// Recheck eligibility at nudge time — a cart that just converted,
		// opted out, or was nudged <24h ago is refused here, not only in
		// the list query.
		$hours = (int)($settings->abandoned_after_hours ?? 24);
		if(!$this->storefront_model->cartReminderEligible($cart, $hours)){
			echo json_encode(['status' => 'error', 'message' => 'Cart is no longer eligible for a reminder (converted, opted out, or nudged recently)']);
			return;
		}
		$channel = $this->input->post('channel') === 'email' ? 'email' : 'whatsapp';
		$recipient = $channel === 'email' ? $cart->customer_email : $cart->customer_phone;
		$ok = $this->storefront_model->claimCartReminder(
			$cartId, $storeId, $channel, 'manual', $recipient,
			'Merchant-initiated recovery nudge', $this->session->userdata('inv_username')
		);
		echo json_encode(['status' => $ok ? 'success' : 'error', 'message' => $ok ? 'Reminder recorded' : 'Reminder already sent or cart ineligible']);
	}

	public function order_detail($orderId = 0){
		if(!$this->_can_view_orders()){ $this->show_access_denied_page(); return; }
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== (int)get_current_store_id()){
			show_404();
			return;
		}
		// The payment provider may have succeeded while both the customer return
		// and the webhook were missed. Reverify this order's saved Paystack
		// reference when a merchant opens it; the same path is also run by cron.
		if(in_array((string)($order->payment_status??''),array('unpaid','partially_paid'),true)
			&& !empty($order->paystack_reference)){
			$this->load->library('storefront_gateway_payment_processor');
			$this->storefront_gateway_payment_processor->verifyAndFulfilPaystack((string)$order->paystack_reference,(int)$order->store_id);
			$order=$this->storefront_model->getOrder($orderId)?:$order;
		}
		$this->load->model('online_payments_model', 'onlinepay');
		$existingPaymentLines = $this->onlinepay->paymentsFor((int)$order->store_id,(int)$order->id);
		$hasVerifiedPaymentLine = false;
		$hasVerifiedWhatsappTender = false;
		foreach($existingPaymentLines as $existingPaymentLine){
			if((string)($existingPaymentLine->status ?? '') === 'verified'){
				$hasVerifiedPaymentLine = true;
				if((string)($existingPaymentLine->provider ?? '') === 'whatsapp') $hasVerifiedWhatsappTender = true;
			}
		}
		$legacyPaidNeedsTender = in_array((string)($order->source_channel ?? ''), ['web','whatsapp'], true)
			&& (string)($order->payment_status ?? '') === 'paid'
			&& (string)($order->payment_method ?? '') === 'whatsapp'
			&& !$hasVerifiedPaymentLine;
		$needsLegacyTenderReview = $legacyPaidNeedsTender || $hasVerifiedWhatsappTender;
		// Repair legacy online orders that never reached Sales. The ledger method
		// links an existing invoice when present, so opening an order is idempotent.
		$ledgerReconciliationError = '';
		if(in_array((string)($order->source_channel ?? ''), ['web','whatsapp'], true)
			&& (int)($order->sales_id ?? 0) <= 0
			&& !$needsLegacyTenderReview
			&& (string)$order->order_status !== 'cancelled'){
			if($this->storefront_model->ensureSalesLedger((int)$order->id)){
				$order = $this->storefront_model->getOrder($orderId) ?: $order;
			} else {
				$ledgerReconciliationError = trim((string)$this->storefront_model->last_ledger_error);
				log_message('error', 'Online order '.$orderId.' could not be reconciled to the sales ledger when opened.'
					.($ledgerReconciliationError!==''?(' Reason: '.$ledgerReconciliationError):''));
			}
		}
		$moneyBox = $this->onlinepay->summaryFor($order);
		if((string)$order->order_status !== 'cancelled'
			&& (float)($moneyBox['verified'] ?? 0) > 0
			&& (!in_array((string)$order->payment_status, ['paid', 'partially_paid'], true)
				|| $this->onlinepay->hasUnpostedVerifiedLines((int)$order->store_id, (int)$order->id))){
			// Repair an older payment entry whose ledger row was saved but whose
			// order status did not settle. Reconciliation is idempotent.
			$this->onlinepay->settleOrder((int)$order->store_id, (int)$order->id,
				(int)$this->session->userdata('inv_userid'));
			$order = $this->storefront_model->getOrder($orderId) ?: $order;
		}
		if(!empty($order->warehouse_id) && $this->db->table_exists('db_warehouse')){
			$branch = $this->db->select('warehouse_name')->where('id', (int)$order->warehouse_id)->where('store_id', (int)$order->store_id)->get('db_warehouse')->row();
			$order->fulfilment_branch = $branch ? $branch->warehouse_name : '';
		}
		$orderItems = $this->storefront_model->getOrderItems($orderId);
		$this->load->model('Inventory_rotation_model', 'online_order_rotation');
		$orderBatchRows = $this->online_order_rotation->holds_for_order((int)$orderId);
		if (!$orderBatchRows && (int)($order->sales_id ?? 0) > 0 && $this->db->table_exists('db_salesitem_batch_allocations')) {
			$orderBatchRows = $this->db->where('sales_id', (int)$order->sales_id)->get('db_salesitem_batch_allocations')->result();
		}
		$batchesByItem = [];
		foreach ($orderBatchRows as $batchRow) {
			$itemId = (int)$batchRow->item_id;
			if (!isset($batchesByItem[$itemId])) $batchesByItem[$itemId] = [];
			$batchesByItem[$itemId][] = $batchRow;
		}
		foreach ($orderItems as $orderItem) {
			$orderItem->batch_picks = $batchesByItem[(int)$orderItem->item_id] ?? [];
		}
		$batchTrackingEnabled = function_exists('mp_feature_enabled') && mp_feature_enabled('batch_tracking');
		$hasOrderBatchPicks = !empty($orderBatchRows);
		$data = array_merge($this->data, [
			'page_title' => 'Order #' . $order->order_code,
			'order' => $order,
			'items' => $orderItems,
			'batch_tracking_enabled' => $batchTrackingEnabled,
			'has_order_batch_picks' => $hasOrderBatchPicks,
		]);
		$rx = $this->storefront_model->rxItemNames($orderId, (int)$order->store_id);
		$data['money_box'] = $this->onlinepay->summaryFor($order);
		$data['payment_lines'] = $this->onlinepay->paymentsFor((int)$order->store_id,(int)$order->id);
		$data['sales_ledger_error'] = $ledgerReconciliationError;
		$repairWarehouseId = (int)($order->warehouse_id ?? 0);
		if($repairWarehouseId <= 0) $repairWarehouseId = (int)($order->source_warehouse_id ?? 0);
		$repairWarehouse = $repairWarehouseId > 0 && $this->db->table_exists('db_warehouse')
			? $this->db->select('id')->where('id',$repairWarehouseId)->where('store_id',(int)$order->store_id)->where('status',1)->get('db_warehouse')->row()
			: null;
		$data['repair_requires_location'] = in_array((string)($order->source_channel ?? ''), ['web','whatsapp'], true)
			&& (int)($order->sales_id ?? 0) <= 0 && !$repairWarehouse;
		$data['ledger_repair_locations'] = !empty($data['repair_requires_location'])
			? $this->_quickWaWarehouseOptions((int)$order->store_id) : [];
		$data['legacy_paid_needs_tender'] = $legacyPaidNeedsTender;
		$data['needs_payment_method_correction'] = $needsLegacyTenderReview;
		foreach($data['payment_lines'] as $paymentLine){
			if((string)($paymentLine->provider ?? '') === 'whatsapp' && (string)($paymentLine->status ?? '') === 'verified'){
				$data['needs_payment_method_correction'] = true;
				break;
			}
		}
		$data['show_online_reconciliation'] = !empty($data['repair_requires_location'])
			|| !empty($data['needs_payment_method_correction']);
		$data['online_payment_posting_pending'] = $this->onlinepay->hasUnpostedVerifiedLines((int)$order->store_id,(int)$order->id);
		$data['online_payment_account_ready'] = $this->onlinepay->onlinePaymentAccountReady((int)$order->store_id);
		$data['refund_lines'] = $this->db->table_exists('db_online_order_refunds')
			?$this->db->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)->order_by('id','DESC')->get('db_online_order_refunds')->result():[];
		$data['can_record_money'] = $this->_can_edit_orders();
		$data['trail'] = $this->storefront_model->orderTrail((int)$order->store_id, (int)$orderId, 8);
		$data['delivery_box'] = [
			'collection' => $this->storefront_model->orderIsCollection($order),
			'status' => (string)($order->delivery_status ?? ''),
			'word' => $this->storefront_model->deliveryWord($order->delivery_status ?: 'pending'),
		];
		$data['can_move_delivery'] = $this->_can_edit_orders();
		if(!empty($rx['ids'])){
			$data['rx_review_box'] = [
				'names' => $rx['names'],
				'note' => $this->storefront_model->findRxNote($orderId, (int)$order->store_id),
				'approved' => $this->storefront_model->rxApprovedForOrder($orderId, (int)$order->store_id),
				'invoice' => [
					'sent_at' => (string)($order->pay_link_sent_at ?? ''),
					'expires_at' => (string)($order->pay_link_expires_at ?? ''),
				],
			];
		}
		$data['content'] = $this->load->view('online_store/order_detail', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	/** Backward-compatible route for the earlier WhatsApp-only repair action. */
	public function reconcile_whatsapp_order($orderId = 0){
		return $this->reconcile_online_order($orderId);
	}

	/** Assign the actual fulfiller to a legacy online order and retry Sales/Finance posting. */
	public function reconcile_online_order($orderId = 0){
		if(!$this->_can_edit_orders()){
			$this->session->set_flashdata('error','Access denied');
			redirect('online_store/orders');
			return;
		}
		$orderId=(int)$orderId;
		$storeId=(int)get_current_store_id();
		$order=$this->db->where('id',$orderId)->where('store_id',$storeId)->get('db_online_orders')->row();
		if(!$order || !in_array((string)($order->source_channel ?? ''),['web','whatsapp'],true)
			|| (string)($order->order_status ?? '')==='cancelled'){
			$this->session->set_flashdata('error','This online order is missing, cancelled, or cannot be reconciled here.');
			redirect('online_store/order/'.$orderId);
			return;
		}
		$this->load->model('online_payments_model','onlinepay');
		$locations=$this->_quickWaWarehouseOptions($storeId);
		$warehouseId=(int)$this->input->post('warehouse_id');
		$currentWarehouseId=(int)($order->warehouse_id ?? 0);
		if($currentWarehouseId<=0) $currentWarehouseId=(int)($order->source_warehouse_id ?? 0);
		$currentWarehouse=$currentWarehouseId>0 && $this->db->table_exists('db_warehouse')
			? $this->db->select('id')->where('id',$currentWarehouseId)->where('store_id',$storeId)->where('status',1)->get('db_warehouse')->row()
			: null;
		$needsLocation=(int)($order->sales_id ?? 0)<=0 && !$currentWarehouse;
		$sourceWarehouseId=0;
		if($needsLocation){
			if(!$this->_quickWaWarehouseById($locations,$warehouseId)){
				$this->session->set_flashdata('error','Choose the actual location that fulfilled this order.');
				redirect('online_store/order/'.$orderId);
				return;
			}
			try {
				$sourceWarehouseId=(int)$this->storefront_model->orderStockSource($storeId,$warehouseId);
			}catch(RuntimeException $e){
				$this->session->set_flashdata('error',$e->getMessage());
				redirect('online_store/order/'.$orderId);
				return;
			}
		}
		$whatsappPayments=$this->db->table_exists('db_online_order_payments')
			? $this->db->where('store_id',$storeId)->where('online_order_id',$orderId)
				->where('provider','whatsapp')->where('status','verified')->get('db_online_order_payments')->result()
			: [];
		$hasWhatsappPayment=!empty($whatsappPayments);
		$legacyPaidNeedsTender=in_array((string)($order->source_channel ?? ''),['web','whatsapp'],true)
			&& (string)($order->payment_status ?? '')==='paid'
			&& (string)($order->payment_method ?? '')==='whatsapp'
			&& !$this->onlinepay->hasVerifiedLines($storeId,$orderId);
		$paymentChannel=strtolower(trim((string)$this->input->post('payment_channel',TRUE)));
		if(($hasWhatsappPayment || $legacyPaidNeedsTender) && !in_array($paymentChannel,['cash','transfer','card'],true)){
			$this->session->set_flashdata('error','Choose the actual payment method for the confirmed money. WhatsApp is the order channel, not the payment method.');
			redirect('online_store/order/'.$orderId);
			return;
		}
		$update=[];
		if($needsLocation){
			$update['warehouse_id']=$warehouseId;
			if($this->db->field_exists('source_warehouse_id','db_online_orders')) $update['source_warehouse_id']=$sourceWarehouseId;
		}
		// payment_method is a legacy checkout-method enum (it may only allow
		// values such as paystack/whatsapp/pay_on_delivery). The actual tender is
		// stored on each verified payment line, so do not write cash/transfer/card
		// into that field.
		$this->db->trans_begin();
		if($update){
			$this->db->where('id',$orderId)->where('store_id',$storeId)->group_start()
				->where('sales_id',0)->or_where('sales_id IS NULL',null,false)->group_end()->update('db_online_orders',$update);
		}
		if($hasWhatsappPayment){
			$this->db->where('store_id',$storeId)->where('online_order_id',$orderId)->where('provider','whatsapp')->where('status','verified')
				->update('db_online_order_payments',['provider'=>$paymentChannel,'updated_at'=>date('Y-m-d H:i:s')]);
			if((int)($order->sales_id ?? 0)>0 && $this->db->field_exists('payment_type','db_salespayments')){
				foreach($whatsappPayments as $paymentLine){
					if((int)($paymentLine->salespayment_id ?? 0)>0){
						$this->db->where('id',(int)$paymentLine->salespayment_id)->where('store_id',$storeId)
							->where('sales_id',(int)$order->sales_id)->update('db_salespayments',['payment_type'=>$this->onlinepay->channelLabel($paymentChannel)]);
					}
				}
			}
		}
		if($legacyPaidNeedsTender){
			$this->db->query('SELECT id FROM db_online_orders WHERE id=? AND store_id=? FOR UPDATE',[$orderId,$storeId])->row();
			if(!$this->onlinepay->hasVerifiedLines($storeId,$orderId)){
				$recorded=$this->onlinepay->recordPayment($storeId,$orderId,[
					'provider'=>$paymentChannel,
					'amount'=>(float)$order->grand_total,
					'note'=>'Legacy paid online order reconciled; no external payment reference was supplied.',
					'status'=>Online_payments_model::VERIFIED,
					'recorded_by'=>(int)$this->session->userdata('inv_userid'),
					'verified_by'=>(int)$this->session->userdata('inv_userid'),
					'settle'=>false,
				]);
				if(empty($recorded['ok'])){
					$this->db->trans_rollback();
					$this->session->set_flashdata('error','The legacy payment method could not be recorded: '.($recorded['message'] ?? 'Please retry.'));
					redirect('online_store/order/'.$orderId);
					return;
				}
			}
		}
		if($this->db->trans_status()===false){
			$this->db->trans_rollback();
			$this->session->set_flashdata('error','The fulfilment location and payment method were not saved. Please retry.');
			redirect('online_store/order/'.$orderId);
			return;
		}
		$this->db->trans_commit();
		$salesId=(int)($order->sales_id ?? 0);
		if($salesId<=0) $salesId=(int)$this->storefront_model->ensureSalesLedger($orderId);
		if(!$salesId){
			$reason=trim((string)$this->storefront_model->last_ledger_error);
			$this->session->set_flashdata('error','The details were saved, but Sales posting is still blocked.'
				.($reason!==''?' '.$reason:' Check the online payment receiving account and server log, then reopen this order to retry.'));
			redirect('online_store/order/'.$orderId);
			return;
		}
		$this->load->model('online_payments_model','onlinepay');
		$settled=$this->onlinepay->settleOrder($storeId,$orderId,(int)$this->session->userdata('inv_userid'),'online order repair');
		if(empty($settled['ok'])){
			$this->session->set_flashdata('error','The Sales invoice was created, but payment posting is still pending. Check the Online Store receiving account setting, then reopen the order to retry.');
		}else{
			$this->session->set_flashdata('success','The online order and its confirmed payment have been reconciled to Sales and Finance.');
		}
		redirect('online_store/order/'.$orderId);
	}

	public function update_order_status(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$orderId = (int)$this->input->post('order_id');
		$status = $this->input->post('status');
		$validStatuses = ['pending','paid','processing','ready','completed','cancelled'];
		if(!in_array($status, $validStatuses)){
			echo json_encode(['status' => 'error', 'message' => 'Invalid status']);
			return;
		}
		// Get current order to check previous status
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== (int)get_current_store_id()){
			echo json_encode(['status' => 'error', 'message' => 'Order not found']);
			return;
		}
		$previousStatus = $order ? $order->order_status : '';
		if($status === 'cancelled' && $order->payment_status === 'paid'){
			echo json_encode(['status' => 'error', 'message' => 'Paid orders require a full refund through Payment Status before cancellation.']);
			return;
		}
		$linkedSale = null;
		if($status==='cancelled'){
			$saleId = (int)($order->sales_id ?? 0);
			if($saleId>0){
				$linkedSale = $this->db->select('id,sales_status')->where('id',$saleId)
					->where('store_id',(int)$order->store_id)->get('db_sales')->row();
			}
			if(!$linkedSale && $this->db->field_exists('online_order_id','db_sales')){
				$linkedSale = $this->db->select('id,sales_status')->where('store_id',(int)$order->store_id)
					->where('online_order_id',$orderId)->order_by('id','DESC')->limit(1)->get('db_sales')->row();
			}
			if(!$linkedSale){
				$salesCode = substr(trim((string)($order->order_code ?? '')),0,50);
				if($salesCode !== ''){
					$linkedSale = $this->db->select('id,sales_status')->where('store_id',(int)$order->store_id)
						->where('sales_code',$salesCode)->order_by('id','DESC')->limit(1)->get('db_sales')->row();
				}
			}
			if($linkedSale && (string)$linkedSale->sales_status==='Final'
				&& (is_cashier() || !$this->permissions('sales_delete'))){
				echo json_encode(['status'=>'error','message'=>'You do not have permission to cancel this order’s sales invoice. Ask an authorised manager.']);
				return;
			}
		}
		if($previousStatus === $status){ echo json_encode(['status' => 'success', 'message' => 'Order status unchanged']); return; }
		// Rx-only medicine cannot move toward fulfilment until a pharmacist has
		// approved the prescription — cancelling stays allowed.
		if($status !== 'cancelled' && !$this->storefront_model->rxApprovedForOrder($orderId, (int)$order->store_id)){
			echo json_encode(['status' => 'error', 'prescription_review_required' => true,
				'message' => 'This order contains prescription-only medicine that has not been approved by a pharmacist yet. Open the order and review the prescription first.']);
			return;
		}
		$this->db->trans_begin();
		$prepared = $status === 'cancelled' && in_array($previousStatus, ['processing','ready'], true);
		if($prepared){
			$stockOk = $this->storefront_model->disposeStock($orderId, 'Cancellation after kitchen preparation');
		} else {
			$stockOk = $status !== 'cancelled' || $this->storefront_model->restoreStock($orderId);
		}
		if(!$stockOk){
			$this->db->trans_rollback();
			echo json_encode(['status' => 'error', 'message' => $prepared ? 'Prepared food was not disposed; order was not cancelled.' : 'Stock could not be released; order was not cancelled.']);
			return;
		}
		if(!$this->storefront_model->updateOrderStatus($orderId, $status)){
			$this->db->trans_rollback();
			$reason = trim((string) $this->storefront_model->last_status_error);
			echo json_encode(['status' => 'error', 'message' => $reason !== ''
				? $reason
				: 'Order status could not be updated.']);
			return;
		}
		if($status === 'paid' && $previousStatus !== 'paid'
			// A board tick after the money column already committed the stock (or
			// the other way round) is a second statement about the same money, not
			// a second stock move — so only an order whose stock has not been
			// committed yet has to pass the commit.
			&& (string)($order->stock_state ?? '') !== 'committed'
			&& !$this->storefront_model->adjustStock($orderId)){
			$this->db->trans_rollback();
			echo json_encode(['status' => 'error', 'message' => 'Stock could not be committed; order status was not updated.']);
			return;
		}
		if($status === 'cancelled' && $previousStatus !== 'cancelled'){
			// Dead order — return its coupon redemption so limits recover.
			$this->load->model('Promotions_model','promotions_m');
			$this->promotions_m->release_order_usage($orderId);
			// An order already reconciled into Sales must have its unpaid invoice
			// cancelled in the same transaction, otherwise it continues to count as
			// customer debt after the storefront order is cancelled.
			$this->load->model('sales_model','sales_m');
			if($linkedSale && (string)$linkedSale->sales_status==='Final'){
				$cancelledSale = $this->sales_m->cancel_invoice((int)$linkedSale->id,'Online Store order cancelled',false);
				if(empty($cancelledSale['ok'])){
					$this->db->trans_rollback();
					echo json_encode(['status'=>'error','message'=>'The order could not be cancelled because its unpaid sales invoice could not be closed: '.($cancelledSale['message'] ?? 'Please retry or contact an administrator.')]);
					return;
				}
			}
		}
		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			echo json_encode(['status' => 'error', 'message' => 'Order update failed; no changes were saved.']);
			return;
		}
		$this->db->trans_commit();
		$notified = $this->notifyOrderProgress($order, ucfirst(str_replace('_', ' ', $status)), $status);
		echo json_encode(['status' => 'success', 'message' => 'Order status updated', 'notified' => $notified]);
	}

	/**
	 * Regular form-post fallback for the mobile order status controls. These
	 * controls must still work when a mobile browser blocks or fails the page's
	 * JavaScript/XHR path. The existing JSON actions remain the single source of
	 * truth for authorization, validation, stock, payment and notifications.
	 */
	public function mobile_order_action(){
		$orderId = (int)$this->input->post('order_id');
		$action = (string)$this->input->post('mobile_action', TRUE);
		if(!$orderId || !in_array($action, ['order_status', 'payment_status', 'record_payment'], TRUE)){
			$this->session->set_flashdata('mobile_order_action_notice', [
				'success' => FALSE,
				'message' => 'That order action could not be processed. Reload the order and try again.',
			]);
			redirect('mobile/online_store/orders');
			return;
		}

		ob_start();
		if($action === 'order_status'){
			$this->update_order_status();
		} elseif($action === 'payment_status') {
			$this->update_payment_status();
		} else {
			$this->record_order_payment();
		}
		$response = ob_get_clean();
		$result = json_decode((string)$response, TRUE);
		$success = is_array($result) && isset($result['status']) && $result['status'] === 'success';
		$message = is_array($result) && !empty($result['message'])
			? (string)$result['message']
			: 'The order could not be updated. Please try again.';

		$this->session->set_flashdata('mobile_order_action_notice', [
			'success' => $success,
			'message' => $message,
		]);
		redirect('mobile/online_store/order/' . $orderId);
	}

	/**
	 * The delivery leg of an order: on its way, arrived, or it did not arrive.
	 * Separate from the stage control above because packing and sending out are
	 * different facts, and an order the customer is collecting has no delivery
	 * to move at all.
	 */
	public function update_delivery_status(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$orderId = (int)$this->input->post('order_id');
		$status = (string)$this->input->post('status');
		$storeId = (int)get_current_store_id();
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== $storeId){
			echo json_encode(['status' => 'error', 'message' => 'That order is not one of yours.']);
			return;
		}
		// Nothing prescription-only leaves this shop before a pharmacist has
		// approved it, whoever is holding the bag.
		if(in_array($status, ['out_for_delivery', 'delivered'], true)
			&& !$this->storefront_model->rxApprovedForOrder($orderId, $storeId)){
			echo json_encode(['status' => 'error', 'prescription_review_required' => true,
				'message' => 'This order contains prescription-only medicine that has not been approved by a pharmacist yet. Review the prescription first.']);
			return;
		}
		$res = $this->storefront_model->setOrderDelivery($storeId, $orderId, $status, [
			'rider' => (string)$this->input->post('rider'),
			'note' => (string)$this->input->post('note'),
			'channel' => !empty($order->table_number) ? 'qr' : 'online',
		]);
		if(!$res['ok']){
			echo json_encode(['status' => 'error', 'message' => $res['error']]);
			return;
		}
		// Only a step that actually happened is announced, so a second click on
		// the same button cannot send the customer the same news twice.
		$sent = $res['changed']
			? $this->notifyOrderProgress($order, $res['word'], $status, (string)$this->input->post('rider'))
			: '';
		echo json_encode([
			'status' => 'success',
			'message' => $res['changed'] ? $res['word'] . '.' : 'It already says ' . strtolower($res['word']) . '.',
			'delivery_status' => $status,
			'notified' => $sent,
		]);
	}

	/**
	 * Where the customer is told what just happened. Only a move that actually
	 * changed something is announced, so a second click on the same step does
	 * not send the same message twice.
	 *
	 * @return string what went out, in words the reply can show
	 */
	private function notifyOrderProgress($order, $word, $state, $rider = ''){
		$text = $this->progressSentence($order, $word, $state, $rider);
		if($text === '') return '';
		$out = [];
		$phone = preg_replace('/[^0-9]/', '', (string)($order->customer_phone ?? ''));
		if($phone !== ''){
			try {
				$this->load->library('transactional_sms');
				$sent = $this->transactional_sms->send((int)$order->store_id, $phone, $text, 'online_order_status',
					'online-order-status:' . (int)$order->store_id . ':' . (int)$order->id . ':' . $state . ':' . gmdate('YmdHi'));
				$out[] = $sent ? 'texted' : 'the text did not go out';
			} catch (Throwable $e) {
				$out[] = 'the text could not be sent';
			}
		} else {
			$out[] = 'no phone number on the order';
		}
		$email = trim((string)($order->customer_email ?? ''));
		if(filter_var($email, FILTER_VALIDATE_EMAIL)){
			$this->load->model('email_template_model');
			if($this->email_template_model->getByKey('order_progress', (int)$order->store_id)){
				try {
					$this->load->model('email_service');
					$res = $this->email_service->sendTemplate('order_progress', $email, [
						'customer_name' => (string)($order->customer_name ?? ''),
						'invoice_number' => (string)($order->order_code ?? ''),
						'status' => $word,
						'note' => $text,
					], ['related_module' => 'storefront', 'related_record_id' => (int)$order->id]);
					$out[] = !empty($res['success']) ? 'emailed' : 'the email did not go out';
				} catch (Throwable $e) {
					$out[] = 'the email could not be sent';
				}
			} else {
				$out[] = 'no progress email template for this store';
			}
		}
		return implode(', ', $out);
	}

	/**
	 * The sentence itself. Each step says what happens next in words a customer
	 * would use, and never a status code from the database.
	 */
	private function progressSentence($order, $word, $state, $rider = ''){
		if((string)$state === 'pending') return '';
		$store = get_store_details((int)$order->store_id);
		$name = trim((string)($store->store_name ?? 'MartPoint'));
		if($name === '') $name = 'MartPoint';
		$code = (string)($order->order_code ?? '');
		$collect = $this->storefront_model->orderIsCollection($order);
		$rider = trim((string)$rider);
		switch ((string)$state) {
			case 'ready':
				$what = $collect ? 'is ready for collection' : 'is packed and ready to go out';
				break;
			case 'out_for_delivery':
				$what = 'is on its way to you' . ($rider !== '' ? ' with ' . $rider : '');
				break;
			case 'delivered':
				$what = 'has been delivered';
				break;
			case 'failed':
				$what = 'could not be delivered — please contact the shop to fix another time';
				break;
			case 'cancelled':
				$what = 'has been cancelled. If you have already paid, the shop will refund you';
				break;
			case 'completed':
				$what = $collect ? 'was collected — thank you' : 'is complete — thank you';
				break;
			case 'processing':
				$what = 'is being prepared';
				break;
			case 'paid':
				$what = 'is paid for and is being prepared';
				break;
			default:
				$what = 'is now ' . strtolower((string)$word);
		}
		return $name . ': your order ' . $code . ' ' . $what . '.';
	}

	/**
	 * Pharmacist decision on an online prescription request. Nothing may be
	 * dispensed for the order until it is approved.
	 */
	public function review_prescription(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$orderId = (int)$this->input->post('order_id');
		$decision = (string)$this->input->post('decision');
		if(!in_array($decision, ['approved', 'rejected'], true)){
			echo json_encode(['status' => 'error', 'message' => 'Choose approve or reject.']);
			return;
		}
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== (int)get_current_store_id()){
			echo json_encode(['status' => 'error', 'message' => 'Order not found']);
			return;
		}
		$rx = $this->storefront_model->rxItemNames($orderId, (int)$order->store_id);
		if(empty($rx['ids'])){
			echo json_encode(['status' => 'error', 'message' => 'This order has no prescription-only medicine to review.']);
			return;
		}
		$note = $this->storefront_model->findRxNote($orderId, (int)$order->store_id);
		$hasFiles = $this->db->field_exists('prescription_file', 'db_medical_notes');
		if(!$note){
			if(!$hasFiles || trim((string)($order->prescription_file ?? '')) === ''){
				echo json_encode(['status' => 'error', 'message' => 'The customer has not attached a prescription to this order yet, so there is nothing to review. Ask them to resend the order with the prescription attached.']);
				return;
			}
			$noteRow = [
				'store_id' => (int)$order->store_id,
				'customer_id' => (int)($order->customer_id ?? 0),
				'note_date' => date('Y-m-d'),
				'diagnosis' => 'Online prescription request — order ' . $order->order_code . ': ' . implode(', ', $rx['names']),
				'prescription_ref' => 'ONLINE-' . $orderId,
				'prescription_file' => $order->prescription_file,
				'status' => 'active',
				'created_by' => (string)($this->session->userdata('username') ?: 'online-store'),
				'created_date' => date('Y-m-d'),
				'created_time' => date('H:i:s'),
			];
			if($this->db->field_exists('online_order_id', 'db_medical_notes')) $noteRow['online_order_id'] = $orderId;
			if($this->db->field_exists('review_status', 'db_medical_notes')) $noteRow['review_status'] = 'pending';
			$this->db->insert('db_medical_notes', $noteRow);
			$note = $this->storefront_model->findRxNote($orderId, (int)$order->store_id);
			if(!$note){
				echo json_encode(['status' => 'error', 'message' => 'The prescription record could not be created. Please try again.']);
				return;
			}
		}
		$update = [];
		$reviewBefore = (string)($note->review_status ?? '');
		if($this->db->field_exists('review_status', 'db_medical_notes')) $update['review_status'] = $decision;
		if($this->db->field_exists('reviewed_at', 'db_medical_notes')) $update['reviewed_at'] = date('Y-m-d H:i:s');
		if($this->db->field_exists('reviewed_by', 'db_medical_notes')) $update['reviewed_by'] = ((int) get_current_user_id()) ?: null;
		$this->db->where('id', (int)$note->id)->where('store_id', (int)$order->store_id)->update('db_medical_notes', $update);
		if($decision === 'rejected' && (string)$order->order_status !== 'cancelled'){
			$this->storefront_model->updateOrderStatus($orderId, 'cancelled');
		}
		// A pharmacist's judgement is a record, not a chat message: the decision,
		// who made it and which medicines it covers go in the trail.
		$rxNames = array_slice($rx['names'], 0, 3);
		if(count($rx['names']) > 3) $rxNames[] = (count($rx['names']) - 3) . ' others';
		$capture = mp_audit_capture();
		if($capture) $capture->event((int)$order->store_id, 'dispensing', $decision === 'approved' ? 'rx_approved' : 'rx_rejected',
			$orderId, 'Order ' . $order->order_code,
			array(mp_audit_change('Prescription review',
				$reviewBefore === '' ? 'Not reviewed' : mp_audit_format_value($reviewBefore, 'word'),
				mp_audit_format_value($decision, 'word'))),
			($decision === 'approved' ? 'Cleared for dispensing — ' : 'Refused — the order was cancelled. Medicines: ')
				. implode(', ', $rxNames));
		$invoice = null;
		if($decision === 'approved' && (string)$order->payment_status !== 'paid'){
			// The customer was quoted a delivery charge at checkout, so the
			// invoice they are sent has to carry it. Best-effort: a store without
			// an SMS or email provider still gets an approved order and a link it
			// can send itself.
			$invoice = $this->storefront_model->sendOrderInvoiceLink($orderId, (int)$order->store_id);
		}
		$message = $decision === 'approved'
			? 'Prescription approved. The pharmacy may now dispense order ' . $order->order_code . '.'
			: 'Prescription rejected. Order ' . $order->order_code . ' was cancelled because the medicine cannot be dispensed.';
		if($invoice && $invoice['message'] !== ''){
			$message .= ' ' . $invoice['message'];
		} elseif($decision === 'approved' && (string)$order->payment_status === 'paid'){
			$message .= ' Payment was already received for this order, so no invoice was sent.';
		}
		echo json_encode(['status' => 'success', 'decision' => $decision, 'message' => $message,
			'invoice' => $invoice]);
	}

	/**
	 * Re-send the invoice link for an approved order. Re-issuing replaces the
	 * previous secret, so a customer never holds two live amounts for one order.
	 */
	public function send_payment_link($orderId = 0){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$orderId = (int)($orderId ?: $this->input->post('order_id'));
		$storeId = (int)get_current_store_id();
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== $storeId){
			echo json_encode(['status' => 'error', 'message' => 'Order not found']);
			return;
		}
		if((string)$order->payment_status === 'paid'){
			echo json_encode(['status' => 'error', 'message' => 'This order is already paid — nothing to send.']);
			return;
		}
		if(!$this->storefront_model->rxApprovedForOrder($orderId, $storeId)){
			echo json_encode(['status' => 'error', 'message' => 'A pharmacist must approve the prescription before the customer is invoiced.']);
			return;
		}
		$invoice = $this->storefront_model->sendOrderInvoiceLink($orderId, $storeId);
		echo json_encode(['status' => $invoice['ok'] ? 'success' : 'error', 'message' => $invoice['message'],
			'invoice' => $invoice]);
	}

	/** Initiate a currency-safe full or partial gateway refund for one captured payment. */
	public function refund_order(){
		if(!$this->_can_edit_orders()){$this->output->set_status_header(403)->set_output(json_encode(['status'=>'error','message'=>'Access denied']));return;}
		$storeId=(int)get_current_store_id();$orderId=(int)$this->input->post('order_id');$paymentId=(int)$this->input->post('payment_id');
		$order=$this->storefront_model->getOrder($orderId);
		if(!$order||(int)$order->store_id!==$storeId||!in_array((string)$order->payment_status,['paid','partially_paid'],true)){$this->_refundJson(false,'Only a paid order in this store can be refunded.');return;}
		if(!$this->db->table_exists('db_online_order_refunds')||!$this->db->field_exists('transaction_amount','db_online_order_payments')){$this->_refundJson(false,'Apply migration 4.0.9.261 before using currency-safe refunds.');return;}
		$payment=$this->db->where('id',$paymentId)->where('store_id',$storeId)->where('online_order_id',$orderId)->where('status','verified')->get('db_online_order_payments')->row();
		if(!$payment){$this->_refundJson(false,'Choose a verified captured payment for this order.');return;}
		$provider=strtolower((string)$payment->provider);$transactionCurrency=strtoupper((string)($payment->transaction_currency??$order->transaction_currency??$order->base_currency??'NGN'));
		$transactionCaptured=(float)($payment->transaction_amount??$payment->amount);$rate=(float)($order->exchange_rate??1);if($rate<=0)$rate=1;
		$amount=round((float)$this->input->post('amount'),2,PHP_ROUND_HALF_UP);
		$disposition=(string)$this->input->post('disposition',TRUE);$allowed=['returned','not_shipped','kept'];
		if(!is_finite($amount)||$amount<=0||$amount>$transactionCaptured){$this->_refundJson(false,'Refund amount must be greater than zero and no more than this captured payment.');return;}
		if(!in_array($disposition,$allowed,true)){$this->_refundJson(false,'Choose what happened to the goods.');return;}
		// Serialize refunds for this capture so two simultaneous requests cannot
		// both observe and spend the same remaining captured balance.
		$this->db->trans_begin();
		$this->db->query('SELECT id FROM db_online_orders WHERE id = ? AND store_id = ? FOR UPDATE',[$orderId,$storeId]);
		$this->db->query('SELECT id FROM db_online_order_payments WHERE id = ? AND store_id = ? FOR UPDATE',[$paymentId,$storeId]);
		$already=$this->db->select('COALESCE(SUM(transaction_amount),0) AS amount',false)->where('store_id',$storeId)->where('online_order_id',$orderId)->where('payment_id',$paymentId)
			->where_not_in('provider_status',['failed','cancelled','reversed'])->get('db_online_order_refunds')->row();
		if($amount>(float)($transactionCaptured-($already->amount??0))+0.005){$this->db->trans_rollback();$this->_refundJson(false,'This refund would exceed the uncancelled captured balance.');return;}
		$baseCurrency=strtoupper((string)($order->base_currency??$transactionCurrency));
		$baseAmount=round($amount*$rate,4,PHP_ROUND_HALF_UP);
		$refundRef='MPOR-'.(int)$orderId.'-'.bin2hex(random_bytes(8));$now=date('Y-m-d H:i:s');
		$refundIdempotency=substr($refundRef,0,64);
		$manual=!in_array($provider,['paypal','paystack'],true);
		if($manual&&trim((string)$this->input->post('external_reference',TRUE))===''){$this->db->trans_rollback();$this->_refundJson(false,'For this payment method, enter the provider reference after you refund it outside MartPoint.');return;}
		$this->db->insert('db_online_order_refunds',[
			'store_id'=>$storeId,'online_order_id'=>$orderId,'payment_id'=>$paymentId,'provider'=>$provider,
			'provider_payment_reference'=>(string)($payment->provider_reference??$payment->reference??''),
			'provider_refund_reference'=>$manual?trim((string)$this->input->post('external_reference',TRUE)):null,
			'idempotency_reference'=>$refundIdempotency,'transaction_currency'=>$transactionCurrency,'transaction_amount'=>$amount,
			'base_currency'=>$baseCurrency,'base_amount'=>$baseAmount,'exchange_rate'=>$rate,
			'provider_status'=>$manual?'recorded_unverified':'requested','disposition'=>$disposition,
			'requested_by'=>(int)$this->session->userdata('user_id'),'requested_at'=>$now,'updated_at'=>$now,
		]);
		$refundId=(int)$this->db->insert_id();
		if(!$refundId||$this->db->trans_status()===FALSE){$this->db->trans_rollback();$this->_refundJson(false,'Could not save the refund request. No provider request was sent.');return;}
		$this->db->trans_commit();
		if($manual){$this->_refundJson(true,'Refund recorded as unverified. MartPoint did not send money to the provider.', ['refund_id'=>$refundId]);return;}
		try{
			$providerReference=(string)($payment->provider_reference??$payment->reference??'');if($providerReference==='')throw new RuntimeException('The captured payment has no provider reference, so a safe refund cannot be started.');
			if($provider==='paypal'){
				$this->load->library('storefront_paypal');
				$result=$this->storefront_paypal->refundCapture($storeId,$providerReference,$transactionCurrency,$amount,$refundIdempotency);
				$providerRefundReference=(string)($result['id']??'');$providerState=strtolower((string)($result['status']??'pending'));
			}elseif($provider==='paystack'){
				$this->load->model('paystack_model','paystack');
				$result=$this->paystack->refund_transaction($providerReference,(int)round($amount*100),$refundIdempotency,$storeId,'Online order '.$order->order_code.' refund');
				if(empty($result['status']))throw new RuntimeException((string)($result['message']??'Paystack did not accept the refund request.'));
				$data=$result['data']??[];$providerRefundReference=(string)($data['id']??$data['reference']??$refundIdempotency);$providerState=strtolower((string)($data['status']??'pending'));$result=$data;
			}else throw new RuntimeException('This payment provider does not support automatic refunds.');
			$this->db->where('id',$refundId)->where('store_id',$storeId)->update('db_online_order_refunds',[
				'provider_refund_reference'=>$providerRefundReference,'provider_status'=>$providerState,
				'provider_response_json'=>json_encode($result),'updated_at'=>date('Y-m-d H:i:s')]);
			if($this->_refundIsComplete($provider,$providerState)){$this->_recordPricingRefund($refundId,$storeId);$this->_finalizeCompletedRefund($refundId,$storeId);}
			$this->_refundJson(true,'Refund submitted to '.$provider.'. Provider status: '.$providerState.'.',['refund_id'=>$refundId,'provider_status'=>$providerState]);
		}catch(Throwable $e){
			// Transport failures can happen after a provider accepted the request.
			// Keep an unknown request reserved against over-refunding; retries use the
			// same provider idempotency reference via the refresh action.
			$this->db->where('id',$refundId)->where('store_id',$storeId)->update('db_online_order_refunds',[
				'provider_status'=>'unknown','provider_response_json'=>json_encode(['message'=>$e->getMessage()]),'updated_at'=>date('Y-m-d H:i:s')]);
			log_message('error','Storefront refund request '.$refundId.' needs provider reconciliation: '.$e->getMessage());
			$this->_refundJson(false,'Refund status is not yet known. Do not submit another refund; refresh this request to reconcile it.',['refund_id'=>$refundId,'provider_status'=>'unknown']);
		}
	}

	public function refresh_order_refund($refundId=0){
		if(!$this->_can_edit_orders()){$this->output->set_status_header(403)->set_output(json_encode(['status'=>'error','message'=>'Access denied']));return;}
		$storeId=(int)get_current_store_id();$refund=$this->db->where('id',(int)$refundId)->where('store_id',$storeId)->get('db_online_order_refunds')->row();
		if(!$refund){$this->_refundJson(false,'Refund record not found.');return;}
		try{
			if($refund->provider==='paypal'){
				$this->load->library('storefront_paypal');
				if(empty($refund->provider_refund_reference)){
					// Retry with the original idempotency key after a timeout so PayPal
					// returns the same refund instead of creating a second one.
					$data=$this->storefront_paypal->refundCapture($storeId,(string)$refund->provider_payment_reference,(string)$refund->transaction_currency,(float)$refund->transaction_amount,(string)$refund->idempotency_reference);
					$providerRefundReference=(string)($data['id']??'');
					if($providerRefundReference!=='')$this->db->where('id',(int)$refund->id)->where('store_id',$storeId)->update('db_online_order_refunds',['provider_refund_reference'=>$providerRefundReference]);
				}else $data=$this->storefront_paypal->getRefund($storeId,$refund->provider_refund_reference);
				$status=strtolower((string)($data['status']??''));
			}elseif($refund->provider==='paystack'){
				$this->load->model('paystack_model','paystack');$found=$this->paystack->get_refund_by_reference($refund->idempotency_reference,$storeId);if(empty($found['status']))throw new RuntimeException((string)($found['message']??'Paystack refund status could not be fetched.'));
				$data=$found['data']??[];$status=strtolower((string)($data['status']??''));
			}else{$this->_refundJson(false,'Manual refunds cannot be provider-verified by MartPoint.');return;}
			$this->db->where('id',(int)$refund->id)->where('store_id',$storeId)->update('db_online_order_refunds',[
				'provider_status'=>$status?:'unknown','provider_response_json'=>json_encode($data),'updated_at'=>date('Y-m-d H:i:s')]);
			if($this->_refundIsComplete($refund->provider,$status)){$this->_recordPricingRefund((int)$refund->id,$storeId);$this->_finalizeCompletedRefund((int)$refund->id,$storeId);}
			$this->_refundJson(true,'Provider refund status: '.($status?:'unknown').'.',['refund_id'=>(int)$refund->id,'provider_status'=>$status]);
		}catch(Throwable $e){log_message('error','Refund status refresh '.$refundId.': '.$e->getMessage());$this->_refundJson(false,'Provider status could not be refreshed: '.$e->getMessage());}
	}

	private function _refundJson($ok,$message,array $extra=[]){$this->output->set_content_type('application/json')->set_output(json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$message],$extra)));}
	private function _recordPricingRefund($refundId,$storeId){
		$refund=$this->db->where('id',(int)$refundId)->where('store_id',(int)$storeId)->get('db_online_order_refunds')->row();
		if(!$refund||empty($refund->payment_id)||empty($refund->provider_payment_reference))return false;
		$total=$this->db->select('COALESCE(SUM(transaction_amount),0) AS amount',false)->where('store_id',(int)$storeId)->where('payment_id',(int)$refund->payment_id)
			->where_in('provider_status',['completed','processed','success'])->get('db_online_order_refunds')->row();
		$this->load->model('payment_pricing_model','payment_pricing');
		return $this->payment_pricing->record_refund($refund->provider,$refund->provider_payment_reference,(float)($total->amount??0));
	}
	private function _refundIsComplete($provider,$status){$status=strtolower((string)$status);return $provider==='paypal'?$status==='completed':($provider==='paystack'?in_array($status,['processed','completed','success'],true):false);}
	private function _finalizeCompletedRefund($refundId,$storeId){
		$refund=$this->db->where('id',(int)$refundId)->where('store_id',(int)$storeId)->get('db_online_order_refunds')->row();if(!$refund)return false;
		$order=$this->storefront_model->getOrder((int)$refund->online_order_id);if(!$order||(int)$order->store_id!==(int)$storeId)return false;
		if((string)$order->payment_status==='refunded')return true;
		$sum=$this->db->select('COALESCE(SUM(base_amount),0) AS amount',false)->where('store_id',(int)$storeId)->where('online_order_id',(int)$order->id)->where_in('provider_status',['completed','processed','success'])->get('db_online_order_refunds')->row();
		$due=(float)($order->base_grand_total??$order->grand_total);
		if((float)($sum->amount??0)+0.005<$due)return true;
		$prepared=in_array((string)$order->order_status,['processing','ready'],true);
		$completed=$this->db->where('store_id',(int)$storeId)->where('online_order_id',(int)$order->id)->where_in('provider_status',['completed','processed','success'])->get('db_online_order_refunds')->result();
		$allGoodsReturned=!empty($completed);
		foreach($completed as $completedRefund){if(!in_array((string)$completedRefund->disposition,['returned','not_shipped'],true)){$allGoodsReturned=false;break;}}
		$shouldRestock=!$prepared&&$allGoodsReturned;
		if($prepared&&$allGoodsReturned)$this->storefront_model->disposeStock((int)$order->id,'Refund after preparation');
		elseif($shouldRestock&&(string)($order->stock_state??'')==='committed'){
			if(!$this->storefront_model->restoreStock((int)$order->id)){$shouldRestock=false;log_message('error','Refund '.$refundId.' completed, but stock restoration needs reconciliation for order '.$order->id);}
		}
		if($shouldRestock)$this->db->where('store_id',(int)$storeId)->where('online_order_id',(int)$order->id)->where_in('provider_status',['completed','processed','success'])->update('db_online_order_refunds',['restocked'=>1]);
		$data=['refund_reference'=>(string)$refund->provider_refund_reference,'refund_amount'=>(float)$refund->transaction_amount,
			'refund_currency'=>(string)$refund->transaction_currency,'refund_base_amount'=>(float)$refund->base_amount,'refund_provider_status'=>(string)$refund->provider_status,
			'refund_disposition'=>(string)$refund->disposition,'refund_restocked'=>$shouldRestock?1:0,
			'refund_confirmed_by'=>(string)($this->session->userdata('inv_username')??'system'),'refund_confirmed_at'=>date('Y-m-d H:i:s')];
		$updated=$this->storefront_model->updatePaymentStatus((int)$order->id,'refunded',$data);
		if($updated){
			$this->load->model('Promotions_model','promotions_m');$this->promotions_m->release_order_usage((int)$order->id);
			if(!empty($refund->provider_payment_reference)){
				$refundTotal=$this->db->select('COALESCE(SUM(transaction_amount),0) AS amount',false)->where('store_id',(int)$storeId)
					->where('payment_id',(int)$refund->payment_id)->where_in('provider_status',['completed','processed','success'])->get('db_online_order_refunds')->row();
				$this->load->model('payment_pricing_model','payment_pricing');
				$this->payment_pricing->record_refund($refund->provider,$refund->provider_payment_reference,(float)($refundTotal->amount??0));
			}
		}
		return $updated;
	}

	public function update_payment_status(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$orderId = (int)$this->input->post('order_id');
		$status = $this->input->post('status');
		if($status === 'refunded'){
			echo json_encode(['status' => 'error', 'message' => 'Use the refund panel to issue and reconcile a provider refund.']);
			return;
		}
		$validStatuses = ['unpaid','paid','partially_paid','failed','refunded'];
		if(!in_array($status, $validStatuses)){
			echo json_encode(['status' => 'error', 'message' => 'Invalid status']);
			return;
		}
		// Get current order to check previous payment status
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== (int)get_current_store_id()){
			echo json_encode(['status' => 'error', 'message' => 'Order not found']);
			return;
		}
		$previousStatus = $order ? $order->payment_status : '';
		$paymentChannel = strtolower(trim((string)$this->input->post('payment_channel', TRUE)));
		if($status === 'paid' && $previousStatus !== 'paid'
			&& !in_array($paymentChannel, ['cash','transfer','card'], true)){
			echo json_encode(['status' => 'error', 'message' => 'Choose the actual payment method (Cash, Bank transfer, or Card). WhatsApp is the order channel, not the payment method.']);
			return;
		}
		if($previousStatus === 'refunded'){
			echo json_encode($status === 'refunded'
				? ['status' => 'success', 'message' => 'Full refund is already recorded.']
				: ['status' => 'error', 'message' => 'A refunded order cannot return to a payable status.']);
			return;
		}
		if($status === 'refunded' && $previousStatus !== 'paid'){
			echo json_encode(['status' => 'error', 'message' => 'Only paid orders can be fully refunded.']);
			return;
		}
		if($status==='refunded' && $this->db->table_exists('db_online_order_payments')){
			$recorded=$this->db->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)->count_all_results('db_online_order_payments');
			if($recorded){
				$paid=$this->db->select('COALESCE(SUM(amount),0) AS total',false)->where('store_id',(int)$order->store_id)
					->where('online_order_id',(int)$order->id)->where('status','verified')->get('db_online_order_payments')->row();
				$baseDue=(float)($order->base_grand_total??$order->grand_total);
				if((float)($paid->total??0)+0.005<$baseDue){echo json_encode(['status'=>'error','message'=>'The verified captured amount is below the full-order refund amount. Reconcile the payments before recording a full refund.']);return;}
			}
		}
		if($previousStatus === 'paid' && in_array($status, ['failed','unpaid'], true)){
			echo json_encode(['status' => 'error', 'message' => 'Paid orders must use the full-refund action.']);
			return;
		}
		if($status === 'paid' && $order->order_status === 'cancelled'){
			echo json_encode(['status' => 'error', 'message' => 'Cancelled orders cannot be marked paid.']);
			return;
		}
		// Refunds are full-order only. "Marked refunded in MartPoint" is a
		// BOOKKEEPING state — it does not move money. The merchant must confirm
		// the external provider refund (reference required), and must state what
		// happened to the goods so stock is only restocked when it physically
		// came back or fulfilment was cancelled before dispatch.
		$refundReference = trim((string)$this->input->post('refund_reference', TRUE));
		$refundDisposition = (string)$this->input->post('refund_disposition', TRUE);
		$allowedDispositions = ['returned', 'not_shipped', 'kept'];
		if($status === 'refunded'){
			if($refundReference === ''){
				echo json_encode(['status' => 'error', 'message' => 'Enter the external refund reference from your payment provider. Marking an order refunded records bookkeeping only — it does not return the money.']);
				return;
			}
			if(!in_array($refundDisposition, $allowedDispositions, true)){
				echo json_encode(['status' => 'error', 'message' => 'State what happened to the goods before refunding: returned, not shipped, or kept.']);
				return;
			}
		}
		$prepared = $status === 'refunded' && in_array($order->order_status, ['processing','ready'], true);
		$shouldRestock = ($status === 'refunded' && !$prepared && in_array($refundDisposition, ['returned', 'not_shipped'], true));
		$this->db->trans_begin();
		$stockOk = true;
		if($prepared && $status === 'refunded'){
			$stockOk = $this->storefront_model->disposeStock($orderId, 'Refund after kitchen preparation');
		} elseif($shouldRestock){
			$stockOk = $this->storefront_model->restoreStock($orderId);
		}
		if(!$stockOk){
			$this->db->trans_rollback();
			echo json_encode(['status' => 'error', 'message' => 'Stock release failed; the refund status was not recorded.']);
			return;
		}
		$refundData = [];
		if($status === 'refunded'){
			$refundData = [
				'refund_reference'    => $refundReference,
				'refund_amount'       => $order->transaction_grand_total ?? $order->grand_total,
				'refund_disposition'  => $refundDisposition,
				'refund_restocked'    => $shouldRestock ? 1 : 0,
				'refund_confirmed_by' => (string)($this->session->userdata('inv_username') ?? 'system'),
				'refund_confirmed_at' => date('Y-m-d H:i:s'),
			];
			if($this->db->field_exists('refund_currency','db_online_orders')){
				$refundData['refund_currency']=(string)($order->transaction_currency??$order->base_currency??'');
				$refundData['refund_base_amount']=(float)($order->base_grand_total??$order->grand_total);
				$refundData['refund_provider_status']='recorded_unverified';
			}
		}
		if(!$this->storefront_model->updatePaymentStatus($orderId, $status, $refundData)){
			$this->db->trans_rollback();
			echo json_encode(['status' => 'error', 'message' => 'Payment status could not be updated.']);
			return;
		}
		if($status === 'paid' && $previousStatus !== 'paid'){
			// Same rule as the status board: when the stock is already committed,
			// the money still has to be recordable, and calling for a second
			// commit would only undo the payment behind it.
			if((string)($order->stock_state ?? '') !== 'committed' && !$this->storefront_model->adjustStock($orderId)){
				$this->db->trans_rollback();
				echo json_encode(['status' => 'error', 'message' => 'Stock could not be committed; payment status was not updated.']);
				return;
			}
			$this->storefront_model->recordPurchaseEvent($orderId, 'manual_confirm');
		}
		if($status === 'paid') $this->storefront_model->fulfilPaidOrder($orderId);
		if($status === 'refunded'){
			$this->load->model('Promotions_model','promotions_m');
			$this->promotions_m->release_order_usage($orderId);
		}
		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			echo json_encode(['status' => 'error', 'message' => 'Payment update failed; no changes were saved.']);
			return;
		}
		$this->db->trans_commit();
		// "Paid" has to mean money, so the amount and reference are recorded as a
		// payment on the order instead of leaving only a status word behind. This
		// runs outside the status transaction above: a ledger failure must not be
		// able to leave half-written sales rows committed behind it.
		$moneyNote = $this->_recordStatedMoney($order, $status);
		if ($status === 'paid' && $previousStatus !== 'paid' && !empty($order->customer_phone)) {
			$store = get_store_details((int)$order->store_id);
			$currency = $this->db->select('c.currency')->from('db_store s')->join('db_currency c', 'c.id=s.currency_id', 'left')->where('s.id', (int)$order->store_id)->get()->row();
			$currencyCode = trim((string)($currency->currency ?? 'NGN')) ?: 'NGN';
			$message = trim((string)($store->store_name ?? 'MartPoint')) . ': payment received for order ' . $order->order_code
				. '. Amount ' . $currencyCode . ' ' . number_format((float)$order->grand_total, 2) . '.';
			$this->load->library('transactional_sms');
			$this->transactional_sms->send((int)$order->store_id, $order->customer_phone, $message, 'online_order_payment_received', 'online-order:' . (int)$order->store_id . ':' . (int)$order->id . ':payment-paid');
		}
		if($status === 'refunded'){
			$message = 'Refund recorded against provider reference ' . $refundReference
				. ' for ' . (string)($order->transaction_currency??$order->base_currency??'') . ' ' . store_number_format($order->transaction_grand_total??$order->grand_total) . '. '
				. ($shouldRestock
					? 'Stock returned to inventory.'
					: 'Goods kept by the customer — stock was NOT restocked.');
		} else {
			$message = 'Payment status updated' . $moneyNote;
		}
		echo json_encode(['status' => 'success', 'message' => $message]);
	}

	/**
	 * The order screen's payment dropdown is a statement about money, so it now
	 * leaves a money record behind: the amount that was typed, or the balance the
	 * order still owed when nobody typed one. Returns the plain-English tail for
	 * the reply, and nothing on an install that has no money ledger yet.
	 */
	private function _recordStatedMoney($order, $status){
		if(!in_array($status, ['paid', 'partially_paid'], true)) return '';
		$this->load->model('online_payments_model', 'onlinepay');
		if(!$this->onlinepay->available()) return '';
		if(!$this->onlinepay->onlinePaymentAccountReady((int)$order->store_id)) return ' — but the money itself was not recorded. '.self::RECEIVING_ACCOUNT_MESSAGE;
		$box = $this->onlinepay->summaryFor($order);
		$amount = parse_amount($this->input->post('paid_amount', TRUE));
		if($amount <= 0 && $status === 'paid'){
			// Nobody typed an amount, so what they are claiming is "the rest of it".
			$amount = round((float)$order->grand_total - (float)$box['verified'], 2);
		}
		if($amount <= 0) return '';
		$reference = trim((string)$this->input->post('payment_reference', TRUE));
		$note = 'Stated on the payment status screen';
		if($reference === '') $note .= ' — no bank or gateway reference given';
		$res = $this->onlinepay->recordPayment((int)$order->store_id, (int)$order->id, [
			'provider'    => trim((string)$this->input->post('payment_channel', TRUE)),
			'amount'      => $amount,
			'reference'   => $reference,
			'note'        => $note,
			'status'      => Online_payments_model::VERIFIED,
			'recorded_by' => (int)$this->session->userdata('inv_userid'),
			'verified_by' => (int)$this->session->userdata('inv_userid'),
		]);
		return empty($res['ok'])
			? ' — but the money itself could not be recorded: ' . $res['message']
			: '. ' . $res['message'];
	}

	/**
	 * "Money in" on the order screen: how much came in, through what, and its
	 * reference. A bank transfer is somebody's claim until a person who can see
	 * the account says so, so it waits for confirmation unless the recorder
	 * states they have seen the money — or the money is physically in their hand.
	 */
	public function record_order_payment(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$orderId = (int)$this->input->post('order_id');
		$order = $this->storefront_model->getOrder($orderId);
		if(!$order || (int)$order->store_id !== (int)get_current_store_id()){
			echo json_encode(['status' => 'error', 'message' => 'Order not found']);
			return;
		}
		$this->load->model('online_payments_model', 'onlinepay');
		if(!$this->onlinepay->available()){
			echo json_encode(['status' => 'error', 'message' => 'Money tracking is not set up on this server yet. Ask your administrator to run the current update.']);
			return;
		}
		// Money recorded without a receiving account never reaches the sale or
		// the Account Book: the order looks paid while Sales says Unpaid. Ask for
		// the account first, exactly as online checkout already does.
		if(!$this->onlinepay->onlinePaymentAccountReady((int)$order->store_id)){
			echo json_encode(['status' => 'error', 'account_required' => true, 'message' => self::RECEIVING_ACCOUNT_MESSAGE]);
			return;
		}
		// The UI hides the form once verified payments cover the invoice. Keep
		// the same guard here so a stale page or direct POST cannot record the
		// same online payment a second time.
		$money = $this->onlinepay->summaryFor($order);
		if(!empty($money['covered'])){
			echo json_encode(['status' => 'error', 'message' => 'This order is already paid in full. No further payment needs to be recorded.']);
			return;
		}
		$channel = trim((string)$this->input->post('channel', TRUE));
		$allowedChannels = ['transfer', 'cash', 'card'];
		if(!in_array($channel, $allowedChannels, true)){
			echo json_encode(['status' => 'error', 'message' => 'Choose how the money came in.']);
			return;
		}
		$amount = parse_amount($this->input->post('amount', TRUE));
		if($amount <= 0){
			echo json_encode(['status' => 'error', 'message' => 'Enter the amount that came in, in numbers.']);
			return;
		}
		// Cash handed over the counter needs no second look; a transfer does unless
		// the person recording it states they have seen it in the account.
		$inHand = $channel === 'cash';
		$seen = $this->input->post('seen') ? true : false;
		$res = $this->onlinepay->recordPayment((int)$order->store_id, (int)$orderId, [
			'provider'    => $channel,
			'amount'      => $amount,
			'reference'   => (string)$this->input->post('reference', TRUE),
			'note'        => (string)$this->input->post('note', TRUE),
			'status'      => ($inHand || $seen) ? Online_payments_model::VERIFIED : Online_payments_model::PENDING,
			'recorded_by' => (int)$this->session->userdata('inv_userid'),
			'verified_by' => (int)$this->session->userdata('inv_userid'),
		]);
		$box = $this->onlinepay->summaryFor($this->storefront_model->getOrder($orderId));
		echo json_encode([
			'status' => $res['ok'] ? 'success' : 'error',
			'message' => $res['message'],
			'outstanding' => (float)($box['outstanding'] ?? 0),
			'covered' => !empty($box['covered']),
		]);
	}

	/**
	 * Confirm or dismiss a money claim. Only a pending line can move, so a second
	 * click on the same transfer says so instead of posting the money twice.
	 */
	public function decide_order_payment(){
		if(!$this->_can_edit_orders()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$this->load->model('online_payments_model', 'onlinepay');
		$res = $this->onlinepay->decidePayment(
			(int)get_current_store_id(),
			(int)$this->input->post('payment_id'),
			(string)$this->input->post('decision', TRUE),
			(int)$this->session->userdata('inv_userid')
		);
		echo json_encode(['status' => $res['ok'] ? 'success' : 'error', 'message' => $res['message']]);
	}

	// ============== QUICK WHATSAPP ORDER ==============

	public function quick_wa(){
		if(!$this->_can_edit_orders()){ $this->show_access_denied_page(); return; }
		$storeId = get_current_store_id();
		$mobile = $this->input->get('screen') === 'mobile' || is_mobile();
		// This is a staff entry form for an existing chat, so it does not depend
		// on the storefront's public WhatsApp checkout settings.
		$products = $this->storefront_model->getOnlineProducts($storeId, null, '', 500, 0);
		foreach($products as $product){ $product->quick_order_price = $this->storefront_model->getProductEffectivePrice($product); }
		$warehouseOptions = $this->_quickWaWarehouseOptions((int)$storeId);
		$selectedWarehouse = (int)$this->session->userdata('default_warehouse_id');
		if(!$this->_quickWaWarehouseById($warehouseOptions, $selectedWarehouse)){
			$selectedWarehouse = count($warehouseOptions) === 1 ? (int)$warehouseOptions[0]->id : 0;
		}
		$data = array_merge($this->data, [
			'page_title' => 'Quick WhatsApp Order',
			'products' => $products,
			'store_name' => get_store_name(),
			'warehouse_options' => $warehouseOptions,
			'selected_warehouse_id' => $selectedWarehouse,
		]);
		if($mobile){
			$data['SITE_TITLE'] = $data['store_name'] ?: 'MartPoint';
			$this->load->view('mobile/quick_whatsapp_order', $data);
			return;
		}
		$data['content'] = $this->load->view('online_store/quick_wa', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	/** Fulfilment locations this staff member can actually select for a manual order. */
	private function _quickWaWarehouseOptions($storeId){
		if(!$this->db->table_exists('db_warehouse')) return [];
		$fields = ['id','warehouse_name'];
		if($this->db->field_exists('branch_type','db_warehouse')) $fields[] = 'branch_type';
		if($this->db->field_exists('stock_source_id','db_warehouse')) $fields[] = 'stock_source_id';
		$hasBranchType = $this->db->field_exists('branch_type','db_warehouse');
		// Resolve the staff scope first: it runs its own queries, which would otherwise
		// merge into this half-built one ("Column 'id' in field list is ambiguous").
		$allowed = function_exists('mp_allowed_warehouse_ids') ? mp_allowed_warehouse_ids((int)$storeId) : null;
		if(is_array($allowed) && !$allowed) return [];
		$this->db->select(implode(',', $fields))->from('db_warehouse')->where('store_id',(int)$storeId)->where('status',1);
		if(is_array($allowed)) $this->db->where_in('id',$allowed);
		if($hasBranchType){
			$this->db->group_start()->where('branch_type IS NULL',null,false)->or_where('branch_type !=','pickup_hub')->group_end();
		}
		return $this->db->order_by('warehouse_name','ASC')->get()->result();
	}

	private function _quickWaWarehouseById(array $locations, $warehouseId){
		$warehouseId = (int)$warehouseId;
		if($warehouseId <= 0) return null;
		foreach($locations as $location) if((int)$location->id === $warehouseId) return $location;
		return null;
	}

	private function _quickWaCustomerFields(){
		$fields = ['id', 'store_id', 'customer_name', 'customer_code'];
		foreach(['mobile', 'phone', 'address', 'ship_address', 'city', 'state', 'postcode', 'ship_city', 'ship_state', 'ship_postcode', 'shippingaddress_id'] as $field){
			if($this->db->field_exists($field, 'db_customers')) $fields[] = $field;
		}
		return array_values(array_unique(array_filter($fields, function($field){
			return $this->db->field_exists($field, 'db_customers');
		})));
	}

	private function _quickWaCustomerAddress($customer){
		$shipping = null;
		$shippingId = (int)($customer->shippingaddress_id ?? 0);
		if($shippingId > 0 && $this->db->table_exists('db_shippingaddress')){
			$shippingFields = array_values(array_filter(['address', 'city', 'postcode'], function($field){
				return $this->db->field_exists($field, 'db_shippingaddress');
			}));
			if($shippingFields){
				$this->db->select(implode(',', $shippingFields))->from('db_shippingaddress')->where('id', $shippingId);
				if($this->db->field_exists('customer_id', 'db_shippingaddress')) $this->db->where('customer_id', (int)($customer->id ?? 0));
				if($this->db->field_exists('store_id', 'db_shippingaddress')) $this->db->where('store_id', (int)($customer->store_id ?? get_current_store_id()));
				if($this->db->field_exists('status', 'db_shippingaddress')) $this->db->where('status', 1);
				$shipping = $this->db->get()->row();
			}
		}
		$address = trim((string)($shipping->address ?? ''));
		if($address === '') $address = trim((string)($customer->ship_address ?? ''));
		if($address === '') $address = trim((string)($customer->address ?? ''));
		$city = trim((string)($shipping->city ?? $customer->ship_city ?? $customer->city ?? ''));
		$state = trim((string)($customer->ship_state ?? $customer->state ?? ''));
		$postcode = trim((string)($shipping->postcode ?? $customer->ship_postcode ?? $customer->postcode ?? ''));
		$locality = implode(', ', array_filter([$city, $state, $postcode]));
		if($locality !== '' && stripos($address, $locality) === false) $address = trim($address . ($address !== '' ? ', ' : '') . $locality);
		return $address;
	}

	private function _quickWaPhoneKey($phone){
		$digits = preg_replace('/[^0-9]/', '', (string)$phone);
		return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
	}

	private function _quickWaCustomerById($storeId, $customerId){
		if((int)$customerId <= 0 || !$this->db->table_exists('db_customers')) return null;
		$fields = $this->_quickWaCustomerFields();
		$this->db->select(implode(',', $fields))->from('db_customers')->where('store_id', (int)$storeId)->where('id', (int)$customerId);
		if($this->db->field_exists('status', 'db_customers')) $this->db->where('status', 1);
		if($this->db->field_exists('delete_bit', 'db_customers')) $this->db->where('delete_bit', 0);
		return $this->db->get()->row();
	}

	private function _quickWaCustomerByPhone($storeId, $phone){
		$key = $this->_quickWaPhoneKey($phone);
		if(strlen($key) < 7 || !$this->db->table_exists('db_customers')) return null;
		$fields = $this->_quickWaCustomerFields();
		$phoneFields = array_values(array_filter(['mobile', 'phone'], function($field){
			return $this->db->field_exists($field, 'db_customers');
		}));
		if(!$phoneFields) return null;
		$this->db->select(implode(',', $fields))->from('db_customers')->where('store_id', (int)$storeId);
		if($this->db->field_exists('status', 'db_customers')) $this->db->where('status', 1);
		if($this->db->field_exists('delete_bit', 'db_customers')) $this->db->where('delete_bit', 0);
		$this->db->group_start();
		foreach($phoneFields as $index => $field){
			if($index === 0) $this->db->like($field, substr($key, -7), 'both');
			else $this->db->or_like($field, substr($key, -7), 'both');
		}
		$this->db->group_end()->order_by('id', 'DESC')->limit(40);
		foreach($this->db->get()->result() as $customer){
			foreach($phoneFields as $field){
				if($this->_quickWaPhoneKey($customer->$field ?? '') === $key) return $customer;
			}
		}
		return null;
	}

	/** Search this store's saved customers for the WhatsApp order form. */
	public function quick_wa_customer_search(){
		if(!$this->_can_edit_orders()){
			$this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status'=>'error','message'=>'Access denied']));
			return;
		}
		$term = trim((string)$this->input->get('q', TRUE));
		if(strlen($term) < 2 || !$this->db->table_exists('db_customers')){
			$this->output->set_content_type('application/json')->set_output(json_encode(['status'=>'success','customers'=>[]]));
			return;
		}
		$fields = $this->_quickWaCustomerFields();
		$nameFields = array_values(array_filter(['customer_name', 'customer_code'], function($field){
			return $this->db->field_exists($field, 'db_customers');
		}));
		$phoneFields = array_values(array_filter(['mobile', 'phone'], function($field){
			return $this->db->field_exists($field, 'db_customers');
		}));
		$searchFields = array_merge($nameFields, $phoneFields);
		if(!$fields || !$searchFields){
			$this->output->set_content_type('application/json')->set_output(json_encode(['status'=>'success','customers'=>[]]));
			return;
		}
		$this->db->select(implode(',', $fields))->from('db_customers')->where('store_id', (int)get_current_store_id());
		if($this->db->field_exists('status', 'db_customers')) $this->db->where('status', 1);
		if($this->db->field_exists('delete_bit', 'db_customers')) $this->db->where('delete_bit', 0);
		$digits = preg_replace('/[^0-9]/', '', $term);
		$phoneNeedle = strlen($digits) >= 7 ? substr($digits, -7) : $term;
		$this->db->group_start();
		$first = true;
		foreach($nameFields as $field){
			if($first){ $this->db->like($field, $term); $first = false; }
			else $this->db->or_like($field, $term);
		}
		foreach($phoneFields as $field){
			if($first){ $this->db->like($field, $phoneNeedle); $first = false; }
			else $this->db->or_like($field, $phoneNeedle);
		}
		$this->db->group_end()->order_by('customer_name', 'ASC')->limit(15);
		$customers = [];
		foreach($this->db->get()->result() as $customer){
			$phone = trim((string)($customer->mobile ?? '')) ?: trim((string)($customer->phone ?? ''));
			$customers[] = [
				'id' => (int)$customer->id,
				'name' => (string)($customer->customer_name ?? ''),
				'code' => (string)($customer->customer_code ?? ''),
				'phone' => $phone,
				'address' => $this->_quickWaCustomerAddress($customer),
			];
		}
		$this->output->set_content_type('application/json')->set_output(json_encode(['status'=>'success','customers'=>$customers]));
	}

	public function quick_wa_save(){
		if(!$this->_can_edit_orders()){
			$this->session->set_flashdata('error', 'Access denied');
			redirect('online_store/quick_wa');
			return;
		}

		$storeId = get_current_store_id();
		$mobile = $this->input->post('screen') === 'mobile';
		$formUrl = $mobile ? 'online_store/quick_wa?screen=mobile' : 'online_store/quick_wa';
		$warehouseOptions = $this->_quickWaWarehouseOptions((int)$storeId);
		$warehouseId = (int)$this->input->post('warehouse_id');
		if($warehouseId <= 0 && count($warehouseOptions) === 1) $warehouseId = (int)$warehouseOptions[0]->id;
		if(!$this->_quickWaWarehouseById($warehouseOptions, $warehouseId)){
			$this->session->set_flashdata('error', !$warehouseOptions
				? 'No eligible fulfilment location is assigned to your account. Assign a location before creating this order.'
				: 'Choose the location that will fulfil this WhatsApp order.');
			redirect($formUrl);
			return;
		}
		try {
			$sourceWarehouseId = (int)$this->storefront_model->orderStockSource((int)$storeId, $warehouseId);
		} catch(RuntimeException $e){
			$this->session->set_flashdata('error', $e->getMessage());
			redirect($formUrl);
			return;
		}

		$postedProductIds = $this->input->post('product_id');
		$postedQuantities = $this->input->post('qty');
		$productIds = is_array($postedProductIds) ? $postedProductIds : [$postedProductIds];
		$quantities = is_array($postedQuantities) ? $postedQuantities : [$postedQuantities];
		$customerName = trim($this->input->post('customer_name', TRUE));
		$customerPhone = trim($this->input->post('customer_phone', TRUE));
		$customerAddress = trim($this->input->post('customer_address', TRUE));
		$customerId = (int)$this->input->post('customer_id');
		$savedCustomer = $customerId > 0 ? $this->_quickWaCustomerById($storeId, $customerId) : null;
		if($savedCustomer){
			$savedPhone = trim((string)($savedCustomer->mobile ?? '')) ?: trim((string)($savedCustomer->phone ?? ''));
			if($customerPhone !== '' && $this->_quickWaPhoneKey($customerPhone) !== $this->_quickWaPhoneKey($savedPhone)) $savedCustomer = null;
		}
		if(!$savedCustomer && $customerPhone !== '') $savedCustomer = $this->_quickWaCustomerByPhone($storeId, $customerPhone);
		if($savedCustomer){
			if($customerName === '') $customerName = trim((string)($savedCustomer->customer_name ?? ''));
			if($customerPhone === '') $customerPhone = trim((string)($savedCustomer->mobile ?? '')) ?: trim((string)($savedCustomer->phone ?? ''));
			if($customerAddress === '') $customerAddress = $this->_quickWaCustomerAddress($savedCustomer);
		}

		$requestedItems = [];
		foreach($productIds as $index => $rawProductId){
			$productId = (int)$rawProductId;
			if(!$productId) continue;
			$qty = (int)($quantities[$index] ?? 0);
			if($qty < 1){
				$this->session->set_flashdata('error', 'Enter a quantity of at least 1 for every selected product.');
				redirect($formUrl);
				return;
			}
			$requestedItems[$productId] = ($requestedItems[$productId] ?? 0) + $qty;
		}
		if(!$requestedItems){
			$this->session->set_flashdata('error', 'Please select a product.');
			redirect($formUrl);
			return;
		}

		$settings = $this->storefront_model->getSettings($storeId);
		$orderItems = [];
		$subtotal = 0.0;
		foreach($requestedItems as $productId => $qty){
			$product = $this->storefront_model->getOnlineProduct((int)$productId, $storeId, $sourceWarehouseId);
			if(!$product){
				$this->session->set_flashdata('error', 'One of the selected products is no longer available.');
				redirect($formUrl);
				return;
			}
			$left = (float)($product->sellable_qty ?? $product->stock);
			if($left < $qty && empty($settings->allow_backorder)){
				$this->session->set_flashdata('error', $left <= 0
					? ($product->item_name . ' is out of stock')
					: ($product->item_name . ' has only ' . format_qty($left) . ' on the shelf — reduce the quantity or restock it first'));
				redirect($formUrl);
				return;
			}
			$price = (float)$this->storefront_model->getProductEffectivePrice($product);
			$lineTotal = round($price * $qty, 2);
			$subtotal += $lineTotal;
			$orderItems[] = ['product' => $product, 'qty' => $qty, 'price' => $price, 'total' => $lineTotal];
		}
		$subtotal = round($subtotal, 2);

		// Manual WhatsApp orders can carry a fixed discount agreed in the chat.
		// The customer then owes subtotal minus discount: payments, the sales
		// ledger and the invoice all work from that grand total.
		$discount = round(max(0, (float)parse_amount((string)$this->input->post('discount', TRUE))), 2);
		if($discount > 0){
			if($discount >= $subtotal){
				$this->session->set_flashdata('error', 'The discount must be less than the order subtotal of '.store_number_format($subtotal).'.');
				redirect($formUrl);
				return;
			}
			// The same limit and manager approval as a till discount, enforced
			// here rather than in the browser. An approval is used only once.
			$this->load->helper('approval');
			$gate = mp_discount_approval_gate($discount, $subtotal);
			if($gate['required']){
				$approvalLog = (int)$this->input->post('discount_approval_log');
				if(!$approvalLog || !mp_redeem_discount_approval($approvalLog, $discount, (int)$storeId)){
					$this->session->set_flashdata('error', 'This discount is over the '.rtrim(rtrim(number_format((float)$gate['threshold'], 2, '.', ''), '0'), '.').'% limit and needs a manager\'s approval. Enter the discount again and have a manager approve it.');
					redirect($formUrl);
					return;
				}
			}
		}
		$grandTotal = round($subtotal - $discount, 2);
		$token = bin2hex(random_bytes(16));

		$orderData = [
			'store_id'           => $storeId,
			'warehouse_id'       => $warehouseId,
			'source_warehouse_id'=> $sourceWarehouseId,
			'customer_id'        => $savedCustomer ? (int)$savedCustomer->id : null,
			'customer_name'      => $customerName ?: 'WhatsApp Customer',
			'customer_email'     => '',
			'customer_phone'     => $customerPhone,
			'customer_address'   => $customerAddress,
			'order_type'         => 'product',
			'payment_method'     => 'whatsapp',
			'shipping_method'    => null,
			'delivery_fee'       => 0,
			'subtotal'           => $subtotal,
			'coupon_discount'    => $discount,
			'grand_total'        => $grandTotal,
			'order_status'       => 'pending',
			'payment_status'     => 'unpaid',
			'source_channel'     => 'whatsapp',
			'status'             => 1,
			'channel_user_id'    => $customerPhone,
			'confirmation_token' => $token,
			'token_expires_at'   => date('Y-m-d H:i:s', strtotime('+15 minutes')),
			'stock_adjusted'     => 0,
		];

		$this->db->trans_begin();
		$orderId = $this->storefront_model->createOrder($orderData);
		if(!$orderId){
			$this->db->trans_rollback();
			$this->session->set_flashdata('error', 'Could not create order.');
			redirect($formUrl);
			return;
		}

		foreach($orderItems as $line){
			$product = $line['product'];
			$inserted = $this->storefront_model->addOrderItem([
				'order_id'     => $orderId,
				'item_type'    => 'product',
				'item_id'      => (int)$product->id,
				'item_name'    => $product->item_name,
				'item_image'   => $product->item_image,
				'qty'          => $line['qty'],
				'unit_price'   => $line['price'],
				'total_price'  => $line['total'],
				'service_note' => ''
			]);
			if(!$inserted){
				$this->db->trans_rollback();
				$this->session->set_flashdata('error', 'Could not add every product to the order. Please try again.');
				redirect($formUrl);
				return;
			}
		}
		if($this->db->trans_status() === false){
			$this->db->trans_rollback();
			$this->session->set_flashdata('error', 'Could not save the complete order. Please try again.');
			redirect($formUrl);
			return;
		}
		$this->db->trans_commit();

		// Hold stock while the order waits for a real-world payment. Recording
		// money later commits this reservation through the regular paid flow.
		$reservationItems = [];
		foreach($orderItems as $line){
			$reservationItems[] = ['item_type' => 'product', 'item_id' => (int)$line['product']->id, 'qty' => (int)$line['qty']];
		}
		if(!$this->storefront_model->reserveOrderItems($orderId, $reservationItems, !empty($settings->allow_backorder))){
			$this->storefront_model->claimFailedOrder($orderId);
			$this->session->set_flashdata('error', $this->storefront_model->last_reservation_error
				?: 'Not enough stock on the shelf for one or more products. The order was not placed.');
			redirect($formUrl);
			return;
		}

		// Website orders that use a non-gateway payment method are added to the
		// sales ledger as soon as they are placed. Keep manually captured WhatsApp
		// orders on the same path so they appear in Sales records as well.
		if(!$this->storefront_model->ensureSalesLedger($orderId)){
			log_message('error', 'WhatsApp order '.$orderId.' was created but could not be posted to the sales ledger.');
		}

		$this->session->set_flashdata('success', 'WhatsApp order created. Stock is reserved until you cancel or complete it.');
		redirect($mobile ? 'mobile/online_store/orders' : 'online_store/order/' . $orderId);
	}

	// ============== SERVICES ==============

	public function services(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		$data = array_merge($this->data, [
			'page_title' => 'Services',
			'services' => $this->storefront_model->getServicesForAdmin(get_current_store_id()),
			'categories' => $this->db->where('store_id', get_current_store_id())->where('status', 1)->get('db_category')->result()
		]);
		$data['pos_services'] = $this->db->select('id,item_name')->where('store_id',get_current_store_id())->where('service_bit',1)->where('status',1)->order_by('item_name')->get('db_items')->result();
		$data['content'] = $this->load->view('online_store/services', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_service(){
		$this->output->set_content_type('application/json');
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$serviceId = (int)$this->input->post('service_id');
		$storeId = get_current_store_id();
		$this->load->helper('offering_policy');
		if($serviceId && !$this->db->where('id', $serviceId)->where('store_id', $storeId)->get('db_services')->row()){
			echo json_encode(['status' => 'error', 'message' => 'Service not found for this store']);
			return;
		}
		$data = [
			'service_name' => trim($this->input->post('service_name')),
			'category_id' => (int)$this->input->post('category_id'),
			'price' => (float)$this->input->post('price'),
			'discount_price' => (float)$this->input->post('discount_price'),
			'service_duration' => trim($this->input->post('service_duration')),
			'description' => trim($this->input->post('description')),
			'available_online' => $this->input->post('available_online') ? 1 : 0,
			'requires_appointment' => $this->input->post('requires_appointment') ? 1 : 0,
			'requires_note' => $this->input->post('requires_note') ? 1 : 0,
			'location_type' => $this->input->post('location_type') ?: 'in-store',
			'sort_order' => (int)$this->input->post('sort_order'),
			'deposit_required' => $this->input->post('deposit_required') ? 1 : 0,
			'deposit_percent' => (float)$this->input->post('deposit_percent'),
			'status' => $this->input->post('status') ? 1 : 0
		];
		if ($this->input->post('price_model') !== null) {
			$priceModel = $this->input->post('price_model',true);
			if (!in_array($priceModel,['fixed','starting','quote'],true)) {
				echo json_encode(['status'=>'error','message'=>'Choose a valid price model.']); return;
			}
			$oldService = $serviceId ? $this->db->where('id',$serviceId)->where('store_id',$storeId)->get('db_services')->row() : null;
			$fields = json_decode($oldService->industry_fields_json ?? '',true) ?: [];
			$fields['price_model'] = $priceModel;
			if ($this->input->post('pos_item_id') !== null) {
				$posItemId = (int)$this->input->post('pos_item_id');
				if ($posItemId && !$this->db->where('id',$posItemId)->where('store_id',$storeId)->where('service_bit',1)->where('status',1)->get('db_items')->row()) {
					echo json_encode(['status'=>'error','message'=>'Choose an active POS service from this store.']); return;
				}
				$fields['pos_item_id'] = $posItemId ?: null;
			}
			$data['industry_fields_json'] = json_encode($fields);
		}
		$uploadedPath = null;
		$reusedImage = str_replace('\\', '/', trim((string)$this->input->post('service_image_reuse')));
		if($reusedImage !== '' && empty($_FILES['service_image']['name'])){
			$storeRoot = realpath(FCPATH.'uploads/storefront/'.$storeId);
			$realImage = strpos($reusedImage, 'uploads/storefront/'.$storeId.'/') === 0 ? realpath(FCPATH.$reusedImage) : false;
			$storeOwned = $storeRoot && $realImage && strpos($realImage, $storeRoot.DIRECTORY_SEPARATOR) === 0 && is_file($realImage);
			if(!$storeOwned && strpos($reusedImage,'uploads/items/')===0){
				$storeOwned = $this->db->where('store_id',$storeId)->where('item_image',$reusedImage)->count_all_results('db_items') > 0;
				if(!$storeOwned && $this->db->table_exists('db_item_images')) $storeOwned = $this->db->where('store_id',$storeId)->where('image_path',$reusedImage)->count_all_results('db_item_images') > 0;
			}
			if(!$storeOwned){echo json_encode(['status'=>'error','message'=>'Choose an image already owned by this store.']);return;}
			$data['service_image'] = $reusedImage;
		}
		if(!empty($_FILES['service_image']['name'])){
			$mediaCheck = check_media_storage_limit();
			if($mediaCheck !== true){
				echo json_encode(['status' => 'error', 'message' => $mediaCheck]);
				return;
			}
			$uploadDir = './uploads/storefront/' . $storeId . '/services/';
			if(!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true)){
				echo json_encode(['status' => 'error', 'message' => 'Could not prepare the service photo folder']);
				return;
			}
			$this->load->library('upload');
			$this->upload->initialize([
				'upload_path' => $uploadDir,
				'allowed_types' => 'jpg|jpeg|png|webp|avif',
				'max_size' => 5120,
				'file_name' => 'service_' . ($serviceId ?: 'new') . '_' . time()
			]);
			if(!$this->upload->do_upload('service_image')){
				echo json_encode(['status' => 'error', 'message' => trim(strip_tags($this->upload->display_errors('', ''))) ?: 'Service photo upload failed']);
				return;
			}
			$upload = $this->upload->data();
			$uploadedPath = $upload['full_path'];
			$data['service_image'] = 'uploads/storefront/' . $storeId . '/services/' . $upload['file_name'];
		}
		if($serviceId){
			$saved = $this->db->where('id', $serviceId)->where('store_id', $storeId)->update('db_services', $data);
		} else {
			$data['store_id'] = $storeId;
			$saved = $this->db->insert('db_services', $data);
		}
		if(!$saved){
			if($uploadedPath) @unlink($uploadedPath);
			echo json_encode(['status' => 'error', 'message' => 'Could not save service']);
			return;
		}
		echo json_encode(['status' => 'success', 'message' => 'Service saved successfully']);
	}

	public function delete_service($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$this->db->where('id', $id)->where('store_id', $storeId)->update('db_services', ['status' => 0]);
		echo json_encode(['status' => 'success', 'message' => 'Service deleted']);
	}

	// ============== QR CODES ==============

	public function qr_codes(){
		if(!mp_feature_enabled('qr_ordering')){
			$this->show_access_denied_page();
			return;
		}
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		$data = array_merge($this->data, [
			'page_title' => 'QR Codes',
			'qr_codes' => $this->storefront_model->getQrCodes(),
			'products' => $this->storefront_model->getOnlineProducts(null, null, '', 100),
			'services' => $this->storefront_model->getOnlineServices(null, null, '', 100),
			'categories' => $this->storefront_model->getCategoriesWithItems()
		]);
		$data['content'] = $this->load->view('online_store/qr_codes', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function generate_qr(){
		if(!mp_feature_enabled('qr_ordering')){
			echo json_encode(['status' => 'error', 'message' => 'Feature disabled']);
			return;
		}
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$settings = $this->storefront_model->getSettings($storeId);
		$type = $this->input->post('qr_type');
		$relatedId = (int)$this->input->post('related_id');
		$tableNumber = trim($this->input->post('table_number'));
		$name = trim($this->input->post('qr_name'));

		$url = base_url('store/' . ($settings->store_slug ?: 'store'));
		switch($type){
			case 'product':
				$url .= '/product/' . $relatedId;
				break;
			case 'service':
				$url .= '/service/' . $relatedId;
				break;
			case 'category':
				$url .= '/products?category=' . $relatedId;
				break;
			case 'table':
				$url .= '?table=' . urlencode($tableNumber);
				break;
			case 'attendance':
				$url = base_url('attendance/clockin');
				break;
		}

		if(!is_dir('./uploads/qr/')){
			mkdir('./uploads/qr/', 0777, true);
		}
		$filename = 'qr-' . $type . '-' . time() . '.png';
		$filepath = './uploads/qr/' . $filename;

		// Use chillerlan/php-qrcode via Composer (v5 API)
		$options = new \chillerlan\QRCode\QROptions([
			'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
			'eccLevel'   => \chillerlan\QRCode\QRCode::ECC_H,
			'scale'      => 10,
			'imageBase64'=> false,
		]);
		$qrcode = new \chillerlan\QRCode\QRCode($options);
		$imageData = $qrcode->render($url);
		file_put_contents($filepath, $imageData);

		$qrData = [
			'store_id' => $storeId,
			'qr_name' => $name ?: ucfirst($type) . ' QR',
			'qr_type' => $type,
			'related_id' => $relatedId,
			'table_number' => $tableNumber,
			'qr_image' => 'uploads/qr/' . $filename,
			'qr_data' => $url
		];
		$qrId = $this->storefront_model->createQrCode($qrData);

		echo json_encode(['status' => 'success', 'message' => 'QR Code generated', 'qr_id' => $qrId]);
	}

	public function delete_qr($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$qr = $this->storefront_model->getQrCode($id);
		if($qr && file_exists($qr->qr_image)){
			unlink($qr->qr_image);
		}
		$this->storefront_model->deleteQrCode($id);
		echo json_encode(['status' => 'success', 'message' => 'QR Code deleted']);
	}

	// ============== PRODUCTS ONLINE STATUS ==============

	public function products_online(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		$search = trim($this->input->get('search'));
		$category_id = (int)$this->input->get('category');

		// Build query with optional category + search filters
		$this->db->select('a.id, a.item_name, a.item_image, a.stock, a.sales_price, a.online_price, a.publish_online, a.is_featured, a.is_new_arrival, a.status, b.category_name');
		$this->db->from('db_items a');
		$this->db->join('db_category b', 'b.id=a.category_id', 'left');
		$this->db->where('a.store_id', get_current_store_id());
		$this->db->where('a.service_bit', 0);
		$this->db->where("(a.not_for_sale IS NULL OR a.not_for_sale = 0)", null, false);
		$this->db->where("(a.item_group IS NULL OR a.item_group='Single')");
		if($category_id){
			$this->db->where('a.category_id', $category_id);
		}
		if($search){
			$this->db->group_start();
			$this->db->like('a.item_name', $search);
			$this->db->or_like('a.item_code', $search);
			$this->db->group_end();
		}
		$this->db->order_by('a.id', 'desc');
		$products = $this->db->get()->result();

		// Categories for the filter dropdown (only categories that have products)
		$categories = $this->db->select('id, category_name')
		                        ->where('store_id', get_current_store_id())
		                        ->where('status', 1)
		                        ->order_by('category_name', 'asc')
		                        ->get('db_category')->result();

		$data = array_merge($this->data, [
			'page_title' => 'Online Products',
			'products' => $products,
			'search' => $search,
			'category_id' => $category_id,
			'categories' => $categories,
		]);
		$data['content'] = $this->load->view('online_store/products_online', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function commerce_rules(){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); return; }
		$storeId = (int)get_current_store_id();
		$this->load->model('Extras_model', 'extras_model');
		$products = $this->db->where('store_id', $storeId)->where('status', 1)->where('service_bit', 0)->order_by('item_name', 'asc')->get('db_items')->result();
		$bundles = array_values(array_filter($products, function($item){ return !empty($item->is_bundle); }));
		$services = $this->storefront_model->getOnlineServices($storeId, null, '', 500);
		$bundleComponents = $this->db->select('c.*, b.item_name AS bundle_name, i.item_name AS component_name')
			->from('db_bundle_components c')
			->join('db_items b', 'b.id = c.bundle_item_id AND b.store_id = c.store_id', 'inner')
			->join('db_items i', 'i.id = c.component_item_id AND i.store_id = c.store_id', 'inner')
			->where('c.store_id', $storeId)->order_by('b.item_name', 'asc')->order_by('i.item_name', 'asc')->get()->result();
		$addons = $this->db->select('a.*, i.item_name AS product_name, s.service_name')
			->from('db_item_addons a')
			->join('db_items i', 'i.id = a.item_id AND i.store_id = a.store_id', 'left')
			->join('db_services s', 's.id = a.service_id AND s.store_id = a.store_id', 'left')
			->where('a.store_id', $storeId)->order_by('a.name', 'asc')->get()->result();
		$data = array_merge($this->data, [
			'page_title' => 'Commerce Rules',
			'products' => $products,
			'bundles' => $bundles,
			'services' => $services,
			'bundle_components' => $bundleComponents,
			'addons' => $addons,
			'upsells' => $this->extras_model->getUpsellLinks($storeId),
		]);
		$data['content'] = $this->load->view('online_store/commerce_rules', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_commerce_rule(){
		if(!$this->_can_edit()){ $this->session->set_flashdata('error', 'You do not have permission to edit commerce rules.'); redirect('online_store/commerce_rules'); return; }
		$storeId = (int)get_current_store_id();
		$this->load->model('Extras_model', 'extras_model');
		$type = (string)$this->input->post('rule_type', TRUE);
		$ok = false;
		if($type === 'bundle'){
			$bundleId = (int)$this->input->post('bundle_item_id');
			$componentId = (int)$this->input->post('component_item_id');
			$qty = (float)$this->input->post('component_qty');
			$rows = [];
			foreach($this->extras_model->getBundleComponents($bundleId, $storeId) as $component){
				$rows[] = ['component_item_id' => (int)$component->component_item_id, 'qty' => (float)$component->qty];
			}
			$rows[] = ['component_item_id' => $componentId, 'qty' => $qty];
			$ok = $this->extras_model->saveBundleComponents($bundleId, $rows, $storeId);
		} elseif($type === 'addon'){
			$parentType = $this->input->post('parent_type', TRUE) === 'service' ? 'service' : 'product';
			$parentId = (int)$this->input->post($parentType === 'service' ? 'service_id' : 'product_id');
			$ok = $this->extras_model->saveAddon([
				'parent_type' => $parentType,
				'parent_id' => $parentId,
				'linked_item_id' => (int)$this->input->post('linked_item_id'),
				'name' => trim((string)$this->input->post('addon_name', TRUE)),
				'price' => (float)$this->input->post('addon_price'),
				'max_qty' => (int)$this->input->post('addon_max_qty'),
				'is_active' => $this->input->post('addon_active') ? 1 : 0,
			], $storeId);
		} elseif($type === 'upsell'){
			$ok = $this->extras_model->saveUpsell([
				'trigger_item_id' => (int)$this->input->post('trigger_item_id'),
				'upsell_item_id' => (int)$this->input->post('upsell_item_id'),
				'sort_order' => (int)$this->input->post('sort_order'),
				'is_active' => $this->input->post('upsell_active') ? 1 : 0,
			], $storeId);
		} elseif($type === 'quantity'){
			$ok = $this->extras_model->saveQuantityRules(
				(int)$this->input->post('item_id'), $storeId,
				$this->input->post('min_order_qty'), $this->input->post('max_order_qty'), $this->input->post('qty_step')
			);
		}
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Commerce rule saved.' : 'The rule could not be saved. Check the selected records and values.');
		redirect('online_store/commerce_rules');
	}

	public function delete_commerce_rule($type = '', $id = 0){
		if(!$this->_can_edit()){ $this->session->set_flashdata('error', 'You do not have permission to edit commerce rules.'); redirect('online_store/commerce_rules'); return; }
		$this->load->model('Extras_model', 'extras_model');
		$storeId = (int)get_current_store_id();
		$ok = false;
		if($type === 'addon') $ok = $this->extras_model->deleteAddon($id, $storeId);
		if($type === 'upsell') $ok = $this->extras_model->deleteUpsell($id, $storeId);
		if($type === 'component') $ok = $this->extras_model->deleteBundleComponent($id, $storeId);
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Commerce rule removed.' : 'The rule could not be removed.');
		redirect('online_store/commerce_rules');
	}

	public function toggle_product_online(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$productId = (int)$this->input->post('product_id');
		$storeId = get_current_store_id();
		$product = $this->db->where('id', $productId)->where('store_id', $storeId)->get('db_items')->row();
		if(!$product){
			echo json_encode(['status' => 'error', 'message' => 'Product not found']);
			return;
		}
		$newVal = $product->publish_online ? 0 : 1;
		// Items flagged "not for sale" (raw materials/consumables) can never go online
		if($newVal == 1 && !empty($product->not_for_sale)){
			echo json_encode(['status' => 'error', 'message' => 'This item is flagged Not for Sale and cannot be published online']);
			return;
		}
		// Only enforce the online product limit when turning ON (publishing)
		if($newVal == 1){
			$online_check = check_online_product_limit(1);
			if($online_check !== true){
				echo json_encode(['status' => 'error', 'message' => $online_check]);
				return;
			}
		}
		// When turning OFF manually, mark online_excluded=1 so "Sync All" won't re-publish it.
		// When turning ON manually, clear the exclusion flag.
		$updateData = ['publish_online' => $newVal];
		if($newVal == 0){
			$updateData['online_excluded'] = 1;
		} else {
			$updateData['online_excluded'] = 0;
		}
		$this->db->where('id', $productId)->update('db_items', $updateData);
		echo json_encode(['status' => 'success', 'publish_online' => $newVal]);
	}

	public function save_featured(){
		if(!$this->_can_edit()){
			$this->session->set_flashdata('error', 'Access denied');
			redirect('online_store/products_online');
			return;
		}
		$storeId = get_current_store_id();
		// Save featured flags
		$featured = $this->input->post('featured') ?: [];
		foreach($featured as $productId => $value){
			$productId = (int)$productId;
			$value = (int)$value;
			$this->db->where('id', $productId)->where('store_id', $storeId)->update('db_items', ['is_featured' => $value]);
		}
		// Save new arrival flags
		$newArrivals = $this->input->post('new_arrival') ?: [];
		foreach($newArrivals as $productId => $value){
			$productId = (int)$productId;
			$value = (int)$value;
			$this->db->where('id', $productId)->where('store_id', $storeId)->update('db_items', ['is_new_arrival' => $value]);
		}
		$this->session->set_flashdata('success', 'Featured & New Arrival flags saved');
		redirect('online_store/products_online');
	}

	public function save_new_arrivals(){
		if(!$this->_can_edit()){
			$this->session->set_flashdata('error', 'Access denied');
			redirect('online_store/products_online');
			return;
		}
		$storeId = get_current_store_id();
		$newArrivals = $this->input->post('new_arrival') ?: [];
		foreach($newArrivals as $productId => $value){
			$productId = (int)$productId;
			$value = (int)$value;
			$this->db->where('id', $productId)->where('store_id', $storeId)->update('db_items', ['is_new_arrival' => $value]);
		}
		$this->session->set_flashdata('success', 'New Arrival flags saved');
		redirect('online_store/products_online');
	}

	public function toggle_new_arrival(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$productId = (int)$this->input->post('product_id');
		$storeId = get_current_store_id();
		$product = $this->db->select('is_new_arrival')->where('id', $productId)->where('store_id', $storeId)->get('db_items')->row();
		if(!$product){
			echo json_encode(['status' => 'error', 'message' => 'Product not found']);
			return;
		}
		$newVal = $product->is_new_arrival ? 0 : 1;
		$this->db->where('id', $productId)->where('store_id', $storeId)->update('db_items', ['is_new_arrival' => $newVal]);
		echo json_encode(['status' => 'success', 'is_new_arrival' => (int)$newVal]);
	}

	public function toggle_featured(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$productId = (int)$this->input->post('product_id');
		$storeId = get_current_store_id();
		$product = $this->db->select('is_featured')->where('id', $productId)->where('store_id', $storeId)->get('db_items')->row();
		if(!$product){
			echo json_encode(['status' => 'error', 'message' => 'Product not found']);
			return;
		}
		$newVal = $product->is_featured ? 0 : 1;
		$this->db->where('id', $productId)->where('store_id', $storeId)->update('db_items', ['is_featured' => $newVal]);
		echo json_encode(['status' => 'success', 'is_featured' => (int)$newVal]);
	}

	/**
	 * Sync (batch publish) all eligible products to the online store.
	 * Only publishes Single items that are currently offline (publish_online=0).
	 * Respects the online_product_limit quota — stops before exceeding it.
	 */
	public function sync_all_online(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$categoryId = (int)$this->input->post('category_id');

		// Count currently online products
		$currentlyOnline = get_online_product_usage($storeId);
		// Get the plan limit
		$limit = get_subscription_limit('online_product_limit', $storeId);

		// Find eligible offline products (Single, non-service, active).
		// IMPORTANT: Skip products with online_excluded=1 — those were deliberately
		// turned off by the user and sync must respect that decision.
		$this->db->where('store_id', $storeId);
		$this->db->where('service_bit', 0);
		$this->db->where('status', 1);
		$this->db->where('publish_online', 0);
		$this->db->where('online_excluded', 0);
		$this->db->where('(not_for_sale IS NULL OR not_for_sale = 0)', null, false);
		$this->db->where("(item_group IS NULL OR item_group='Single')", null, false);
		if($categoryId){
			$this->db->where('category_id', $categoryId);
		}
		$this->db->order_by('id', 'asc');
		$offline = $this->db->get('db_items')->result();

		// Also count how many were excluded (for user feedback)
		$this->db->where('store_id', $storeId);
		$this->db->where('service_bit', 0);
		$this->db->where('status', 1);
		$this->db->where('publish_online', 0);
		$this->db->where('online_excluded', 1);
		$this->db->where("(item_group IS NULL OR item_group='Single')", null, false);
		if($categoryId){
			$this->db->where('category_id', $categoryId);
		}
		$excludedCount = $this->db->count_all_results('db_items');

		$published = 0;
		$skipped = 0;
		$ids = [];
		foreach($offline as $item){
			// Enforce quota: stop if publishing this item would exceed the limit
			if($limit > 0 && ($currentlyOnline + $published) >= $limit){
				$skipped = count($offline) - $published;
				break;
			}
			$ids[] = (int)$item->id;
			$published++;
		}

		if(!empty($ids)){
			$this->db->where('store_id', $storeId)->where_in('id', $ids)->update('db_items', ['publish_online' => 1]);
		}

		$msg = $published . ' product' . ($published != 1 ? 's' : '') . ' published to online store';
		if($skipped > 0){
			$msg .= ', ' . $skipped . ' skipped (quota limit: ' . $limit . ')';
		}
		if($excludedCount > 0){
			$msg .= ', ' . $excludedCount . ' excluded (manually turned off)';
		}
		echo json_encode([
			'status' => 'success',
			'message' => $msg,
			'published' => $published,
			'skipped' => $skipped,
			'excluded' => $excludedCount,
			'limit' => $limit,
		]);
	}

	public function update_online_price(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$productId = (int)$this->input->post('product_id');
		$price = (float)$this->input->post('online_price');
		$storeId = get_current_store_id();
		$this->db->where('id', $productId)->where('store_id', $storeId)->update('db_items', ['online_price' => $price]);
		echo json_encode(['status' => 'success', 'message' => 'Price updated']);
	}

	/**
	 * Batch update multiple products at once.
	 * Accepts: product_ids[] (array of IDs) + action (string)
	 * Actions: publish, unpublish, mark_new, unmark_new, mark_featured, unmark_featured
	 */
	public function batch_update(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$productIds = $this->input->post('product_ids') ?: [];
		$action = trim($this->input->post('action', TRUE) ?: '');

		if(empty($productIds) || empty($action)){
			echo json_encode(['status' => 'error', 'message' => 'No products or action selected']);
			return;
		}

		// Sanitize IDs
		$ids = [];
		foreach($productIds as $pid){
			$pid = (int)$pid;
			if($pid > 0){ $ids[] = $pid; }
		}
		if(empty($ids)){
			echo json_encode(['status' => 'error', 'message' => 'No valid product IDs']);
			return;
		}

		// For publish: enforce quota — count how many are currently offline in the selection
		if($action === 'publish'){
			$currentlyOnline = get_online_product_usage($storeId);
			$limit = get_subscription_limit('online_product_limit', $storeId);
			if($limit > 0){
				// Count how many of the selected IDs are currently offline
				$offlineInSelection = $this->db->where('store_id', $storeId)
				                               ->where_in('id', $ids)
				                               ->where('publish_online', 0)
				                               ->count_all_results('db_items');
				$slotsNeeded = $offlineInSelection;
				if($currentlyOnline + $slotsNeeded > $limit){
					$available = max(0, $limit - $currentlyOnline);
					echo json_encode([
						'status' => 'error',
						'message' => "Cannot publish all — your plan allows {$limit} online products, you have {$currentlyOnline} online, and {$slotsNeeded} selected are offline. Only {$available} slots available."
					]);
					return;
				}
			}
		}

		// Build update based on action
		$updateData = [];
		$label = '';
		switch($action){
			case 'publish':
				$updateData = ['publish_online' => 1, 'online_excluded' => 0];
				$label = 'published online';
				break;
			case 'unpublish':
				$updateData = ['publish_online' => 0, 'online_excluded' => 1];
				$label = 'unpublished (excluded from sync)';
				break;
			case 'mark_new':
				$updateData = ['is_new_arrival' => 1];
				$label = 'marked as New Arrival';
				break;
			case 'unmark_new':
				$updateData = ['is_new_arrival' => 0];
				$label = 'removed from New Arrivals';
				break;
			case 'mark_featured':
				$updateData = ['is_featured' => 1];
				$label = 'marked as Featured';
				break;
			case 'unmark_featured':
				$updateData = ['is_featured' => 0];
				$label = 'removed from Featured';
				break;
			default:
				echo json_encode(['status' => 'error', 'message' => 'Unknown action: ' . $action]);
				return;
		}

		$this->db->where('store_id', $storeId)->where_in('id', $ids);
		if($action === 'publish'){
			$this->db->where('(not_for_sale IS NULL OR not_for_sale = 0)', null, false);
		}
		$this->db->update('db_items', $updateData);
		$count = $this->db->affected_rows();
		echo json_encode([
			'status' => 'success',
			'message' => $count . ' product' . ($count != 1 ? 's' : '') . ' ' . $label,
			'affected' => $count,
		]);
	}

	// ============== BULK FIELD EDIT (price / category / stock threshold / stock) ==============

	private function _batch_edit_json($arr){
		$arr['csrf_hash'] = $this->security->get_csrf_hash();
		header('Content-Type: application/json');
		echo json_encode($arr);
		exit;
	}

	// Concurrency fingerprint: any change to these fields after preview
	// invalidates the hash and the item is skipped as a conflict.
	private function _batch_edit_hash($item){
		return md5(implode('|', array(
			(int)$item->id, (string)$item->sales_price, (string)$item->price,
			(string)$item->online_price, (string)$item->category_id,
			(string)$item->alert_qty, (string)$item->stock,
		)));
	}

	private function _batch_edit_spec(){
		$price_field = $this->input->post('price_field', TRUE);
		if(!in_array($price_field, array('sales_price','price','online_price'),true)){ $price_field = null; }
		$price_mode = $this->input->post('price_mode', TRUE);
		if(!in_array($price_mode, array('set','increase_pct','decrease_pct','increase_amt','decrease_amt'),true)){ $price_mode = 'set'; }
		$stock_mode = $this->input->post('stock_mode', TRUE);
		if(!in_array($stock_mode, array('set','increase_amt','decrease_amt'),true)){ $stock_mode = null; }
		$aq = $this->input->post('alert_qty');
		$cat = $this->input->post('category_id', TRUE);

		return array(
			'price_field' => $price_field,
			'price_mode'  => $price_mode,
			'price_value' => $this->input->post('price_value'),
			'category_id' => trim((string)$cat),
			'alert_qty'   => ($aq===null || $aq==='') ? '' : $aq,
			'stock_mode'  => $stock_mode,
			'stock_value' => $this->input->post('stock_value'),
		);
	}

	private function _batch_edit_validate($spec, $storeId){
		if(!$spec['price_field'] && $spec['category_id']==='' && $spec['alert_qty']==='' && !$spec['stock_mode']){
			return 'Nothing to change — pick a field to update.';
		}
		if($spec['price_field']){
			if($spec['price_value']===null || $spec['price_value']==='' || !is_numeric($spec['price_value']) || (float)$spec['price_value'] < 0){
				return 'Price value must be a non-negative number.';
			}
			if(in_array($spec['price_mode'],array('increase_pct','decrease_pct'),true) && (float)$spec['price_value'] > 1000){
				return 'Percentage change is capped at 1000%.';
			}
		}
		if($spec['alert_qty']!=='' && $spec['alert_qty']!==null){
			if(!is_numeric($spec['alert_qty']) || (float)$spec['alert_qty'] < 0){
				return 'Stock threshold (alert quantity) must be a non-negative number.';
			}
		}
		if($spec['category_id']!==''){
			$cid=(int)$spec['category_id'];
			if($cid<=0){ return 'Choose a valid category.'; }
			$exists=$this->db->where('id',$cid)->where('store_id',$storeId)->where('status',1)->get('db_category')->num_rows();
			if(!$exists){ return 'The chosen category does not exist in this store.'; }
		}
		if($spec['stock_mode']){
			if($spec['stock_value']===null || $spec['stock_value']==='' || !is_numeric($spec['stock_value']) || (float)$spec['stock_value'] < 0){
				return 'Stock quantity must be a non-negative number.';
			}
		}
		return null;
	}

	// Proposed change set for one item: array(field => array('from'=>, 'to'=>))
	private function _batch_edit_plan($item, $spec){
		$changes = array();
		if($spec['price_field']){
			$cur = (float)$item->{$spec['price_field']};
			$v = (float)$spec['price_value'];
			switch($spec['price_mode']){
				case 'increase_pct': $new = $cur + ($cur * $v / 100); break;
				case 'decrease_pct': $new = $cur - ($cur * $v / 100); break;
				case 'increase_amt': $new = $cur + $v; break;
				case 'decrease_amt': $new = $cur - $v; break;
				default: $new = $v;
			}
			$new = max(0, round($new, 4));
			if(abs($new - $cur) > 0.0001){ $changes[$spec['price_field']] = array('from'=>$cur,'to'=>$new); }
		}
		if($spec['category_id']!==''){
			$cid=(int)$spec['category_id'];
			if((int)$item->category_id !== $cid){ $changes['category_id']=array('from'=>(int)$item->category_id,'to'=>$cid); }
		}
		if($spec['alert_qty']!=='' && $spec['alert_qty']!==null){
			$aq=(float)$spec['alert_qty'];
			if((float)$item->alert_qty !== $aq){ $changes['alert_qty']=array('from'=>(float)$item->alert_qty,'to'=>$aq); }
		}
		if($spec['stock_mode']){
			if(!empty($item->service_bit)){
				$changes['_stock_error'] = 'services do not carry stock';
			} else {
				$cur=(float)$item->stock; $v=(float)$spec['stock_value'];
				$target = $spec['stock_mode']==='set' ? $v : ($spec['stock_mode']==='increase_amt' ? $cur+$v : $cur-$v);
				if(abs($target-$cur) > 0.0001){ $changes['_stock_delta'] = array('from'=>$cur,'to'=>$target,'delta'=>$target-$cur); }
			}
		}
		return $changes;
	}

	public function batch_edit_preview(){
		if(!$this->_can_edit()){ $this->_batch_edit_json(array('status'=>'error','message'=>'Access denied')); }
		$storeId = get_current_store_id();
		$ids = array_filter(array_map('intval', (array)$this->input->post('product_ids')));
		if(empty($ids)){ $this->_batch_edit_json(array('status'=>'error','message'=>'No products selected')); }
		$spec = $this->_batch_edit_spec();
		$err = $this->_batch_edit_validate($spec,$storeId);
		if($err){ $this->_batch_edit_json(array('status'=>'error','message'=>$err)); }

		$items = $this->db->where('store_id',$storeId)->where_in('id',$ids)->where('status',1)->get('db_items')->result();
		$out = array();
		foreach($items as $item){
			$out[] = array(
				'id'=>(int)$item->id,'name'=>$item->item_name,
				'changes'=>$this->_batch_edit_plan($item,$spec),
				'hash'=>$this->_batch_edit_hash($item),
			);
		}
		$this->_batch_edit_json(array('status'=>'success','items'=>$out,'missing'=>array_diff($ids,array_column($out,'id'))));
	}

	public function batch_edit_apply(){
		if(!$this->_can_edit()){ $this->_batch_edit_json(array('status'=>'error','message'=>'Access denied')); }
		$storeId = get_current_store_id();
		$ids = array_filter(array_map('intval', (array)$this->input->post('product_ids')));
		$expect = (array)$this->input->post('expect');
		if(empty($ids)){ $this->_batch_edit_json(array('status'=>'error','message'=>'No products selected')); }
		$spec = $this->_batch_edit_spec();
		$err = $this->_batch_edit_validate($spec,$storeId);
		if($err){ $this->_batch_edit_json(array('status'=>'error','message'=>$err)); }

		$items = $this->db->where('store_id',$storeId)->where_in('id',$ids)->where('status',1)->get('db_items')->result();
		$results = array();
		$stock_lines = array();
		foreach($items as $item){
			$id = (int)$item->id;
			// Optimistic concurrency: skip items changed since preview
			if(!empty($expect[$id]) && $expect[$id] !== $this->_batch_edit_hash($item)){
				$results[] = array('id'=>$id,'name'=>$item->item_name,'status'=>'conflict','detail'=>'changed since preview — skipped');
				continue;
			}
			$plan = $this->_batch_edit_plan($item,$spec);
			if(isset($plan['_stock_error'])){
				$results[] = array('id'=>$id,'name'=>$item->item_name,'status'=>'error','detail'=>$plan['_stock_error']);
				unset($plan['_stock_error']);
				if(empty($plan)) continue;
			}
			if(empty($plan)){
				$results[] = array('id'=>$id,'name'=>$item->item_name,'status'=>'skipped','detail'=>'no change needed');
				continue;
			}
			$fields = array();
			$stock_queued = false;
			foreach($plan as $f=>$chg){
				if($f === '_stock_delta'){ $stock_lines[] = array('item'=>$item,'delta'=>$chg['delta'],'to'=>$chg['to']); $stock_queued = true; continue; }
				$fields[$f] = $chg['to'];
			}
			if(!empty($fields)){
				$ok = $this->db->where('id',$id)->where('store_id',$storeId)->update('db_items',$fields);
				if(!$ok){
					$results[] = array('id'=>$id,'name'=>$item->item_name,'status'=>'error','detail'=>'database update failed');
					continue;
				}
			}
			$results[] = array('id'=>$id,'name'=>$item->item_name,'status'=>'ok',
				'detail'=>($fields?'fields updated':'').($stock_queued ? ($fields ? '; stock queued':'stock change queued') : ''));
		}
		foreach(array_diff($ids, array_map(function($i){return (int)$i->id;},$items)) as $mid){
			$results[] = array('id'=>$mid,'name'=>'# '.$mid,'status'=>'error','detail'=>'item not found in this store');
		}

		// Stock changes go through the stock-adjustment ledger — one
		// adjustment document per run, one line per item, then recalc.
		$stock_applied = array();
		if(!empty($stock_lines)){
			$this->load->model('pos_model');
			$warehouse_id = function_exists('get_store_warehouse_id') ? get_store_warehouse_id() : null;
			$this->db->trans_begin();
			$hdr = array(
				'store_id'=>$storeId,'warehouse_id'=>$warehouse_id,
				'reference_no'=>null,'adjustment_date'=>date('Y-m-d'),
				'adjustment_note'=>'Bulk catalogue edit (batch apply)',
				'created_date'=>date('Y-m-d'),'created_time'=>date('H:i:s'),
				'created_by'=>isset($this->data['CUR_USERNAME'])?$this->data['CUR_USERNAME']:'',
				'system_ip'=>isset($this->data['SYSTEM_IP'])?$this->data['SYSTEM_IP']:'',
				'system_name'=>isset($this->data['SYSTEM_NAME'])?$this->data['SYSTEM_NAME']:'',
				'status'=>1,
			);
			$stock_ok = $this->db->insert('db_stockadjustment',$hdr);
			$adjustment_id = $this->db->insert_id();
			if(!$stock_ok || !$adjustment_id){
				$this->db->trans_rollback();
				foreach($stock_lines as $sl){ $stock_applied[$sl['item']->id] = 'error'; }
			} else {
				foreach($stock_lines as $sl){
					$line_ok = $this->db->insert('db_stockadjustmentitems',array(
						'store_id'=>$storeId,'warehouse_id'=>$warehouse_id,
						'adjustment_id'=>$adjustment_id,'item_id'=>$sl['item']->id,
						'adjustment_qty'=>$sl['delta'],
						'description'=>'Bulk edit to '.round($sl['to'],4),'status'=>1,
					));
					if(!$line_ok || !$this->pos_model->update_items_quantity($sl['item']->id)){
						$stock_ok = false;
						break;
					}
					$stock_applied[$sl['item']->id] = 'ok';
				}
				if(!$stock_ok || $this->db->trans_status() === FALSE){
					$this->db->trans_rollback();
					foreach($stock_lines as $sl){ $stock_applied[$sl['item']->id] = 'error'; }
				} else {
					$this->db->trans_commit();
				}
			}
			foreach($results as &$r){
				foreach($stock_lines as $sl){
					if((int)$sl['item']->id === (int)$r['id']){
						$r['detail'] .= '; stock '.($stock_applied[$r['id']]==='ok' ? 'adjusted to '.round($sl['to'],4).' via adjustment #'.$adjustment_id : 'adjustment FAILED — rolled back');
						if($stock_applied[$r['id']]!=='ok'){ $r['status']='error'; }
					}
				}
			}
			unset($r);
		}

		$ok_n=0;$conflict_n=0;$err_n=0;$skip_n=0;
		foreach($results as $r){
			if($r['status']==='ok')$ok_n++; elseif($r['status']==='conflict')$conflict_n++;
			elseif($r['status']==='skipped')$skip_n++; else $err_n++;
		}
		$this->_batch_edit_json(array(
			'status'=>'success','results'=>$results,
			'ok'=>$ok_n,'conflicts'=>$conflict_n,'skipped'=>$skip_n,'errors'=>$err_n,
		));
	}

	// ============== APPEARANCE ==============

    private function _editor_render($title,$view,$extra=[]){
        $d=array_merge($this->data,['page_title'=>$title],$extra);$d['content']=$this->load->view($view,$d,true);
        if($this->input->get('screen')==='mobile')$this->load->view('mobile/storefront_editor',$d);else{$d['content'].=$this->load->view('online_store/editor_screen',['editor_mobile'=>false],true);$this->load->view('mp_layout',$d);}
    }
    public function content_settings(){
        if(!$this->_can_edit()){show_error('Access denied',403);return;}$this->load->model('storefront_content_model');$sid=get_current_store_id();
        if($this->_building_website()){$this->_website_render('Enquiry form & policies','website_pages',['page_config'=>$this->storefront_content_model->settings($sid)]);return;}
        $this->_editor_render('Store pages & product features','online_store/content_settings',['page_config'=>$this->storefront_content_model->settings($sid),'settings'=>$this->storefront_model->getSettings($sid)]);
    }
    public function save_content_settings(){
        if(!$this->_can_edit()){show_error('Access denied',403);return;}if($this->input->method()!=='post'){show_404();return;}$this->load->model('storefront_content_model');$sid=get_current_store_id();
        try{
            $contact=[];foreach(['store_address','store_phone','store_email','business_hours'] as $key){$value=$this->input->post($key);if(!is_string($value)||mb_strlen($value)>(['store_phone'=>30,'store_email'=>255][$key]??3000))throw new InvalidArgumentException('Please check '.str_replace('_',' ',$key));$contact[$key]=trim($value);}
            if($contact['store_email']&&!filter_var($contact['store_email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Enter a valid store email.');
            $this->db->trans_begin();$ok=$this->storefront_content_model->save_settings($sid,(array)$this->input->post())&&$this->storefront_model->saveSettings($sid,$contact);if(!$ok||!$this->db->trans_status())throw new RuntimeException('Could not save these settings.');$this->db->trans_commit();$this->session->set_flashdata('content_success','Store pages and product features saved.');
        }catch(Throwable $e){$this->db->trans_rollback();$this->session->set_flashdata('content_error',$e instanceof InvalidArgumentException?$e->getMessage():'Could not save. Please try again.');}
        redirect('online_store/content_settings'.($this->input->post('editor_mobile')?'?screen=mobile':''));
    }

	/** Store-scoped customer ordering guide for the public storefront. */
	public function how_to_order(){
		if(!$this->_can_edit()){show_error('Access denied',403);return;}
		$storeId=(int)get_current_store_id();
		$settings=$this->storefront_model->getSettings($storeId);
		$all=json_decode((string)($settings->theme_content_json??''),true);
		$guide=is_array($all)&&is_array($all['how_to_order']??null)?$all['how_to_order']:[];
		$this->_editor_render('How to order','online_store/how_to_order',['settings'=>$settings,'how_to_order'=>$guide]);
	}

	public function save_how_to_order(){
		if(!$this->_can_edit()){show_error('Access denied',403);return;}
		if($this->input->method()!=='post'){show_404();return;}
		$storeId=(int)get_current_store_id();$settings=$this->storefront_model->getSettings($storeId);
		$all=json_decode((string)($settings->theme_content_json??''),true);if(!is_array($all))$all=[];
		$guide=is_array($all['how_to_order']??null)?$all['how_to_order']:[];$uploaded=null;
		try{
			$title=trim((string)$this->input->post('title'));
			$steps=trim((string)$this->input->post('steps'));
			$video=trim((string)$this->input->post('video_url'));
			if($title===''||mb_strlen($title)>120)throw new InvalidArgumentException('Enter a page title of up to 120 characters.');
			if(mb_strlen($steps)>12000)throw new InvalidArgumentException('Ordering instructions must be 12,000 characters or fewer.');
			if(mb_strlen($video)>1500||($video!==''&&(!filter_var($video,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($video,PHP_URL_SCHEME)),['https','http'],true))))throw new InvalidArgumentException('Enter a valid http or https video link.');
			$guide['enabled']=$this->input->post('enabled')==='1'?1:0;
			$guide['title']=$title;$guide['steps']=$steps;$guide['video_url']=$video;
			if($this->input->post('remove_image')==='1')$guide['image_url']='';
			if(!empty($_FILES['guide_image']['name'])){
				$quota=check_media_storage_limit();if($quota!==true)throw new InvalidArgumentException($quota);
				$dir='uploads/storefront/'.(int)$storeId.'/how-to-order/';if(!is_dir(FCPATH.$dir)&&!mkdir(FCPATH.$dir,0755,true)&&!is_dir(FCPATH.$dir))throw new RuntimeException('Could not create the image folder.');
				$this->load->library('upload');$this->upload->initialize(['upload_path'=>FCPATH.$dir,'allowed_types'=>'jpg|jpeg|png|webp|avif','max_size'=>3072,'file_name'=>'guide_'.bin2hex(random_bytes(8))]);
				if(!$this->upload->do_upload('guide_image'))throw new InvalidArgumentException(strip_tags($this->upload->display_errors('','')));
				$file=$this->upload->data();$uploaded=$dir.$file['file_name'];$guide['image_url']=base_url($uploaded);
			}
			$all['how_to_order']=$guide;$encoded=json_encode($all,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
			if($encoded===false||!$this->storefront_model->saveSettings($storeId,['theme_content_json'=>$encoded]))throw new RuntimeException('Could not save the ordering guide.');
			$this->session->set_flashdata('content_success','How to order page saved.');
		}catch(Throwable $e){if($uploaded)@unlink(FCPATH.$uploaded);$this->session->set_flashdata('content_error',$e instanceof InvalidArgumentException?$e->getMessage():'Could not save. Please try again.');}
		redirect('online_store/how_to_order'.($this->input->post('editor_mobile')?'?screen=mobile':''));
	}

    public function journal($id=0){
        if(!$this->_can_edit()){show_error('Access denied',403);return;}$this->load->model('storefront_content_model');$sid=get_current_store_id();$post=$id?$this->storefront_content_model->post($sid,(int)$id):null;if($id&&!$post){show_404();return;}
        $this->load->library('theme_engine');$this->theme_engine->init($sid);
        $this->_editor_render('Storefront stories','online_store/journal',['journal_posts'=>$this->storefront_content_model->posts($sid),'edit_post'=>$post,'settings'=>$this->storefront_model->getSettings($sid),'journal_building'=>$this->theme_engine->isBuildingMaterialsTheme()]);
    }
    public function save_journal(){
        if(!$this->_can_edit()){show_error('Access denied',403);return;}if($this->input->method()!=='post'){show_404();return;}$this->load->model('storefront_content_model');$sid=get_current_store_id();$uploaded=null;$id=(int)$this->input->post('id');
        try{
            if($id&&!$this->storefront_content_model->post($sid,$id))throw new InvalidArgumentException('Article not found.');
            if(!empty($_FILES['article_image']['name'])){
                $quota=check_media_storage_limit();if($quota!==true)throw new InvalidArgumentException($quota);$dir='uploads/storefront/'.(int)$sid.'/journal/';if(!is_dir(FCPATH.$dir))mkdir(FCPATH.$dir,0755,true);
                $this->load->library('upload');$this->upload->initialize(['upload_path'=>FCPATH.$dir,'allowed_types'=>'jpg|jpeg|png|webp|avif','max_size'=>3072,'file_name'=>'article_'.bin2hex(random_bytes(8))]);
                if(!$this->upload->do_upload('article_image'))throw new InvalidArgumentException(strip_tags($this->upload->display_errors('','')));$file=$this->upload->data();$uploaded=$dir.$file['file_name'];
            }
            $id=$this->storefront_content_model->save_post($sid,(array)$this->input->post(),$uploaded?base_url($uploaded):null);$this->session->set_flashdata('content_success','Article saved.');
        }catch(Throwable $e){if($uploaded)@unlink(FCPATH.$uploaded);$this->session->set_flashdata('content_error',$e instanceof InvalidArgumentException?$e->getMessage():'Could not save. Please try again.');}
        redirect('online_store/journal'.($id?'/'.$id:'').($this->input->post('editor_mobile')?'?screen=mobile':''));
    }

	/**
	 * Resolve which content catalog the active storefront theme edits.
	 *
	 * Building themes keep a block per theme key so switching between
	 * Framework Atelier and Vector Systems never carries one theme's copy into
	 * the other. Botanical keeps its historical single block. Any other theme
	 * opens the Botanical editor, exactly as it did before.
	 */
	private function _theme_content_catalog($storeId){
		$this->load->library('theme_engine');
		$this->theme_engine->init($storeId);
		$theme=$this->theme_engine->currentTheme();
		$key=(string)($theme->theme_key ?? '');
		if(in_array($key,['lumiere','skinora'],true)){
			$this->load->helper('lumiere_content');
			return ['key'=>'lumiere','building'=>false,'name'=>(string)($theme->theme_name ?? 'Lumière'),'fields'=>mp_lumiere_fields()];
		}
		$building=in_array($key,['framework_atelier','vector_systems'],true);
		if($building){
			$this->load->helper('building_content');
			return ['key'=>$key,'building'=>true,'name'=>(string)($theme->theme_name ?? 'Building materials'),'fields'=>mp_building_fields($key)];
		}
		if($key === 'food_express'){
			$this->load->helper('food_content');
			return ['key'=>'food_express','building'=>false,'name'=>(string)($theme->theme_name ?? 'Food Express'),'fields'=>mp_food_fields()];
		}
		if($key === 'maison_forme'){
			$this->load->helper('maison_forme_content');
			return ['key'=>'maison_forme','building'=>false,'name'=>(string)($theme->theme_name ?? 'Maison Forme'),'fields'=>mp_maison_forme_fields()];
		}
		$this->load->helper('botanical_content');
		return ['key'=>'botanical_elegance','building'=>false,'name'=>(string)($theme->theme_name ?? 'Botanical Elegance'),'fields'=>mp_botanical_fields()];
	}

	/** Merchant-editable theme copy; the catalogue and homepage editors own their content. */
	public function theme_content(){
		if(!$this->_can_edit()){ show_error('Access denied',403); return; }
		$storeId=get_current_store_id();
		$catalog=$this->_theme_content_catalog($storeId);
		$settings=$this->storefront_model->getSettings($storeId);
		$json=$settings->theme_content_json ?? '';
		$isFood = $catalog['key'] === 'food_express';
		$isMaisonForme = $catalog['key'] === 'maison_forme';
		$isLumiere = $catalog['key'] === 'lumiere';
		$values = $catalog['building']
			? mp_building_values($json, $catalog['key'])
			: ($isFood ? mp_food_values($json) : ($isMaisonForme ? mp_maison_forme_values($json) : ($isLumiere ? mp_lumiere_values($json) : mp_botanical_values($json))));
		$data=array_merge($this->data,[
			'page_title'=>'Storefront Content',
			'settings'=>$settings,
			'content_fields'=>$catalog['fields'],
			'content_values'=>$values,
			'content_theme_key'=>$catalog['key'],
			'content_theme_name'=>$catalog['name'],
			'content_is_building'=>$catalog['building'],
		]);
		$data['content']=$this->load->view('online_store/theme_content',$data,true);$this->load->view('mp_layout',$data);
	}

	/** Store-scoped image choices for theme content image fields. */
	public function theme_media_library(){
		if(!$this->_can_edit()){$this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['success'=>false,'images'=>[]]));return;}
		$storeId=(int)get_current_store_id();$images=[];$add=function($path,$label='')use(&$images){
			$path=str_replace('\\','/',trim((string)$path));
			if($path===''||strpos($path,'uploads/')!==0||strpos($path,'..')!==false)return;
			$ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));if(!in_array($ext,['jpg','jpeg','png','gif','webp','avif'],true))return;
			$root=realpath(FCPATH.'uploads');$file=realpath(FCPATH.$path);if(!$root||!$file||strpos($file,$root.DIRECTORY_SEPARATOR)!==0||!is_file($file))return;
			$images[$path]=['path'=>$path,'url'=>base_url($path),'label'=>trim((string)$label)?:basename($path)];
		};
		if($this->db->table_exists('db_items')){
			foreach($this->db->select('item_name,item_image')->where('store_id',$storeId)->where('item_image !=','')->get('db_items')->result() as $row)$add($row->item_image,$row->item_name);
		}
		if($this->db->table_exists('db_item_images')){
			foreach($this->db->select('g.image_path,i.item_name')->from('db_item_images g')->join('db_items i','i.id=g.item_id AND i.store_id=g.store_id','left')->where('g.store_id',$storeId)->order_by('g.id','DESC')->get()->result() as $row)$add($row->image_path,$row->item_name ?? 'Product gallery');
		}
		$settings=$this->storefront_model->getSettings($storeId);$content=json_decode((string)($settings->theme_content_json??''),true);
		$walk=function($value,$label='')use(&$walk,$add){if(is_array($value)){foreach($value as $k=>$v)$walk($v,(string)$k);}elseif(is_string($value))$add($value,$label);};
		if(is_array($content))$walk($content);
		$base=FCPATH.'uploads/storefront/'.$storeId;
		if(is_dir($base)){$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS));foreach($it as $file){if(!$file->isFile())continue;$path=str_replace('\\','/',substr($file->getPathname(),strlen(FCPATH)));$add($path,$file->getFilename());}}
		usort($images,function($a,$b){return strcasecmp($a['label'],$b['label']);});
		$this->output->set_content_type('application/json')->set_output(json_encode(['success'=>true,'images'=>array_values($images),'csrf_hash'=>$this->security->get_csrf_hash()]));
	}

	public function save_theme_content(){
		$reply=function($status,$message){echo json_encode(['status'=>$status,'message'=>$message,'csrf_hash'=>$this->security->get_csrf_hash()]);};
		if(!$this->_can_edit()){ $reply('error','Access denied');return; }
		if($this->input->method()!=='post'){show_404();return;}
		$storeId=get_current_store_id();$catalog=$this->_theme_content_catalog($storeId);$fields=$catalog['fields'];$storageKey=$catalog['key'];$posted=$this->input->post('content');
		if(!is_array($posted)){ $reply('error','No content supplied');return; }
		$settings=$this->storefront_model->getSettings($storeId);$all=json_decode($settings->theme_content_json ?? '',true);if(!is_array($all))$all=[];
		$values=is_array($all[$storageKey] ?? null)?$all[$storageKey]:[];
		foreach($fields as $key=>$field){
			if(!array_key_exists($key,$posted))continue;
			if(!is_string($posted[$key])){ $reply('error','Enter text for '.$field['label']);return; }
			$value=trim($posted[$key]);$max=$field['type']==='image'?1500:($field['type']==='textarea'?3000:500);
			if(mb_strlen($value)>$max){$reply('error',$field['label'].' is too long');return;}
			if(isset($field['options']) && $value!=='' && !array_key_exists($value,$field['options'])){$reply('error','Choose a valid option for '.$field['label']);return;}
			if($field['type']==='image'&&$value!==''&&(!filter_var($value,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($value,PHP_URL_SCHEME)),['https','http'],true))){$reply('error','Enter an http or https image URL, or upload a photo');return;}
			if($value===''||$value===$field['default'])unset($values[$key]);else $values[$key]=$value;
		}
		$uploads=[];
		foreach($fields as $key=>$field){
			$fileKey='theme_image_'.$key;if($field['type']!=='image'||empty($_FILES[$fileKey]['name']))continue;
			$media=check_media_storage_limit();if($media!==true){foreach($uploads as $path)@unlink(FCPATH.$path);$reply('error',$media);return;}
			$dir='uploads/storefront/'.(int)$storeId.'/content/';if(!is_dir(FCPATH.$dir))mkdir(FCPATH.$dir,0755,true);
			$this->load->library('upload');$this->upload->initialize(['upload_path'=>FCPATH.$dir,'allowed_types'=>'jpg|jpeg|png|webp|avif','max_size'=>3072,'file_name'=>$key.'_'.bin2hex(random_bytes(8))]);
			if(!$this->upload->do_upload($fileKey)){foreach($uploads as $path)@unlink(FCPATH.$path);$reply('error',strip_tags($this->upload->display_errors('','')));return;}
			$up=$this->upload->data();$path=$dir.$up['file_name'];$uploads[]=$path;$values[$key]=base_url($path);
		}
		$all[$storageKey]=$values;$encoded=json_encode($all,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
		if($encoded===false||!$this->storefront_model->saveSettings($storeId,['theme_content_json'=>$encoded])){foreach($uploads as $path)@unlink(FCPATH.$path);$reply('error','Could not save storefront content. Please try again.');return;}
		$reply('success',$catalog['name'].' content saved');
	}

	/**
	 * Technical specifications and datasheets for the building catalogue.
	 *
	 * Specs travel on the existing db_items row, and documents on
	 * db_storefront_documents, so the product page and any future quotation
	 * read from one source. Nothing here creates an order or touches stock.
	 */
	public function product_b2b($itemId=0){
		if(!$this->_can_edit()){ show_error('Access denied',403); return; }
		$this->load->model('storefront_content_model');
		$sid=get_current_store_id();
		$search=trim((string)$this->input->get('q'));
		$page=max(1,(int)$this->input->get('page'));
		$limit=30;
		$products=$this->storefront_model->getOnlineProducts($sid,null,$search,$limit+1,($page-1)*$limit);
		$hasMore=count($products)>$limit;
		if($hasMore)$products=array_slice($products,0,$limit);
		$item=$itemId?$this->storefront_model->getOnlineProduct((int)$itemId,$sid):null;
		if($itemId&&!$item){show_404();return;}
		$this->_editor_render('Specifications & documents','online_store/product_b2b',[
			'settings'=>$this->storefront_model->getSettings($sid),
			'product_list'=>$products,
			'product_search'=>$search,
			'product_page'=>$page,
			'product_has_more'=>$hasMore,
			'edit_product'=>$item,
			'product_specs'=>$item?$this->storefront_content_model->productSpecs((int)$item->id):[],
			'product_documents'=>$item?$this->storefront_content_model->documents($sid,(int)$item->id,false):[],
		]);
	}

	public function save_product_specs(){
		if(!$this->_can_edit()){show_error('Access denied',403);return;}
		if($this->input->method()!=='post'){show_404();return;}
		if(!$this->db->field_exists('specs_json','db_items')){
			$this->session->set_flashdata('content_error','Run the storefront update before editing technical specifications.');
			redirect('online_store/product_b2b');return;
		}
		$this->load->model('storefront_content_model');
		$sid=get_current_store_id();$itemId=(int)$this->input->post('item_id');
		$rows=[];
		foreach((array)$this->input->post('specs') as $row){
			if(!is_array($row))continue;
			$rows[]=['label'=>(string)($row['label']??''),'value'=>(string)($row['value']??'')];
		}
		try{
			$this->storefront_content_model->saveProductSpecs($sid,$itemId,$rows);
			$this->session->set_flashdata('content_success','Specifications saved.');
		}catch(Throwable $e){
			$this->session->set_flashdata('content_error',$e instanceof InvalidArgumentException?$e->getMessage():'Could not save the specifications. Please try again.');
		}
		redirect('online_store/product_b2b/'.$itemId.($this->input->post('editor_mobile')?'?screen=mobile':''));
	}

	public function save_product_document(){
		if(!$this->_can_edit()){show_error('Access denied',403);return;}
		if($this->input->method()!=='post'){show_404();return;}
		$this->load->model('storefront_content_model');
		$sid=get_current_store_id();$itemId=(int)$this->input->post('item_id');$id=(int)$this->input->post('id');
		$uploaded=null;
		try{
			if(!$this->storefront_model->getOnlineProduct($itemId,$sid))throw new InvalidArgumentException('Product not found.');
			if(!empty($_FILES['document_file']['name'])){
				$quota=check_media_storage_limit();
				if($quota!==true)throw new InvalidArgumentException($quota);
				$uploaded=$this->storefront_content_model->storeDocumentFile($sid,$itemId,$_FILES['document_file']);
			}
			if(!$id&&!$uploaded)throw new InvalidArgumentException('Choose a file to upload.');
			$ok=$this->storefront_content_model->saveDocument($sid,$itemId,[
				'id'=>$id,
				'title'=>(string)$this->input->post('title'),
				'doc_type'=>(string)$this->input->post('doc_type'),
				'visibility'=>(string)$this->input->post('visibility'),
				'sort_order'=>(string)$this->input->post('sort_order'),
			],$uploaded);
			if(!$ok)throw new RuntimeException('Could not save the document.');
			$this->session->set_flashdata('content_success',$id?'Document updated.':'Document uploaded.');
		}catch(Throwable $e){
			if($uploaded&&is_file(FCPATH.$uploaded['path']))@unlink(FCPATH.$uploaded['path']);
			$this->session->set_flashdata('content_error',$e instanceof InvalidArgumentException?$e->getMessage():'Could not save the document. Please try again.');
		}
		redirect('online_store/product_b2b/'.$itemId.($this->input->post('editor_mobile')?'?screen=mobile':''));
	}

	public function delete_product_document(){
		if(!$this->_can_edit()){show_error('Access denied',403);return;}
		if($this->input->method()!=='post'){show_404();return;}
		$this->load->model('storefront_content_model');
		$sid=get_current_store_id();$itemId=(int)$this->input->post('item_id');$id=(int)$this->input->post('id');
		$ok=$this->storefront_content_model->deleteDocument($sid,$itemId,$id);
		$this->session->set_flashdata($ok?'content_success':'content_error',$ok?'Document removed.':'That document could not be found.');
		redirect('online_store/product_b2b/'.$itemId.($this->input->post('editor_mobile')?'?screen=mobile':''));
	}

	/** Signed-in download for private datasheets. Public files use the storefront route. */
	public function document_download($id=0){
		if(!$this->_can_edit()){show_error('Access denied',403);return;}
		$sid=get_current_store_id();
		$doc=$this->db->where('id',(int)$id)->where('store_id',(int)$sid)->get('db_storefront_documents')->row();
		if(!$doc){show_404();return;}
		$root=realpath(mp_private_storage_root(false));
		$path=realpath(mp_private_storage_path((string)$doc->file_path,true));
		if($root===false||$path===false||strpos($path,$root.DIRECTORY_SEPARATOR)!==0||!is_file($path)){show_404();return;}
		$this->load->helper('download');
		force_download($doc->file_name?:basename($path),file_get_contents($path));
	}

	public function appearance(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		// The appearance view resolves colours through the storefront engine.
		$this->load->library('theme_engine');
		$this->theme_engine->init($storeId);
		$settings = $this->theme_engine->settings();
		$profile = mp_get_store_profile($storeId);
		$industryType = $profile['industry_type'] ?? 'general_retail';

		$data = array_merge($this->data, [
			'page_title' => 'Appearance',
			'settings' => $settings,
			'analytics_store_url' => $this->_storefront_public_url($storeId, $settings),
			'themes' => $this->storefront_model->getThemesByIndustryForStore($industryType, true),
			'current_theme' => $this->theme_engine->currentTheme(),
			'store' => get_store_details($storeId),
			'industry_type' => $industryType
		]);
		$data['content'] = $this->load->view('online_store/appearance', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	/** Tenant-scoped manager for non-PHP HTML theme packages. */
	public function html_theme_content($themeId = 0){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); return; }
		$this->load->library(['html_theme_manager','html_theme_content']);
		$storeId = (int)get_current_store_id();
		$theme = $this->html_theme_manager->getTheme((int)$themeId, $storeId);
		if(!$theme){ show_404(); return; }
		$manifest = json_decode((string)$theme->manifest_json, true);
		if(!is_array($manifest)){ show_error('Invalid theme manifest.', 422); return; }
		$this->_editor_render('Website content', 'online_store/html_theme_content', [
			'html_theme'=>$theme, 'content_fields'=>$this->html_theme_content->fields($manifest),
			'content_values'=>$this->html_theme_content->values($theme, $manifest),
			'settings'=>$this->storefront_model->getSettings($storeId),
		]);
	}

	public function save_html_theme_content($themeId = 0){
		if(!$this->_can_edit()){ $this->themeJson(['status'=>'error','message'=>'Access denied'],403); return; }
		if($this->input->method() !== 'post'){ $this->themeJson(['status'=>'error','message'=>'Submit content as POST.'],405); return; }
		$this->load->library(['html_theme_manager','html_theme_content']);
		$storeId=(int)get_current_store_id();$uploads=[];$saved=false;
		try {
			$input = $this->input->post('content');
			if(!is_array($input)) throw new InvalidArgumentException('Enter website content.');
			$theme=$this->html_theme_manager->getTheme((int)$themeId,$storeId);
			if(!$theme) throw new InvalidArgumentException('Theme not found for this store.');
			$manifest=json_decode((string)$theme->manifest_json,true);
			if(!is_array($manifest)) throw new InvalidArgumentException('Invalid theme manifest.');
			$fields=$this->html_theme_content->fields($manifest);
			foreach($fields as $key=>$field){
				$fileKey='theme_image_'.$key;
				if($field['type']!=='image'||empty($_FILES[$fileKey]['name'])) continue;
				$media=check_media_storage_limit($storeId);
				if($media!==true) throw new RuntimeException($media);
				$dir='uploads/storefront/'.$storeId.'/content/html_theme_'.(int)$themeId.'/';
				if(!is_dir(FCPATH.$dir)&&!mkdir(FCPATH.$dir,0755,true)&&!is_dir(FCPATH.$dir)) throw new RuntimeException('Could not prepare image storage.');
				$this->load->library('upload');
				$this->upload->initialize(['upload_path'=>FCPATH.$dir,'allowed_types'=>'jpg|jpeg|png|webp|avif','max_size'=>3072,'file_name'=>$key.'_'.bin2hex(random_bytes(8)),'detect_mime'=>true,'file_ext_tolower'=>true]);
				if(!$this->upload->do_upload($fileKey)) throw new RuntimeException(strip_tags($this->upload->display_errors('','')));
				$uploaded=$this->upload->data();$path=$dir.$uploaded['file_name'];$uploads[]=$path;$input[$key]=base_url($path);
			}
			$this->html_theme_content->save($storeId, (int)$themeId, $input);$saved=true;
			$this->themeJson(['status'=>'success','message'=>'Website content saved.','csrf_hash'=>$this->security->get_csrf_hash()]);
		} catch(InvalidArgumentException $e){
			foreach($uploads as $path) @unlink(FCPATH.$path);
			$this->themeJson(['status'=>'error','message'=>$e->getMessage(),'csrf_hash'=>$this->security->get_csrf_hash()],422);
		} catch(Throwable $e){
			if(!$saved) foreach($uploads as $path) @unlink(FCPATH.$path);
			log_message('error','HTML theme content: '.$e->getMessage());
			$this->themeJson(['status'=>'error','message'=>'Could not save website content. Please try again.','csrf_hash'=>$this->security->get_csrf_hash()],500);
		}
	}

	public function html_themes(){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); return; }
		$this->load->library('html_theme_manager');
		$storeId = get_current_store_id();
		$this->load->library('theme_engine');
		$this->theme_engine->init($storeId);
		$settings = $this->storefront_model->getSettings($storeId);
		$data = array_merge($this->data, [
			'page_title' => 'HTML Themes', 'settings' => $settings, 'store' => get_store_details($storeId),
			'current_theme' => $this->theme_engine->currentTheme(), 'uploaded_themes' => $this->html_theme_manager->listForStore($storeId),
		]);
		$this->_editor_render('HTML Themes', 'online_store/html_themes', $data);
	}

	public function upload_theme(){
		if(!$this->_can_edit()){ $this->themeJson(['status'=>'error','message'=>'Access denied'], 403); return; }
		if($this->input->method() !== 'post' || empty($_FILES['theme_zip']['name'])){ $this->themeJson(['status'=>'error','message'=>'Choose a .zip theme package.'], 422); return; }
		$this->load->library('html_theme_manager');
		$storeId = (int)get_current_store_id();
		try{
			$installed = $this->html_theme_manager->install($_FILES['theme_zip']['tmp_name'], $storeId, get_current_user_id());
			$message = !empty($installed['is_update'])
				? 'Update staged. Your saved content was carried forward and the previous version is retained. Preview the update before activating it.'
				: 'Theme validated and uploaded. Review it in Preview before activation.';
			$this->themeJson(['status'=>'success','message'=>$message, 'theme_id'=>(int)$installed['theme_id'], 'is_update'=>!empty($installed['is_update']), 'warnings'=>$installed['warnings']]);
		}catch(Throwable $e){
			log_message('error', 'HTML theme upload: ' . $e->getMessage());
			$this->themeJson(['status'=>'error','message'=>$e->getMessage()], 422);
		}
	}

	public function preview_html_theme($themeId = 0){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); return; }
		$this->load->library('html_theme_manager');
		$storeId = (int)get_current_store_id();
		$theme = $this->html_theme_manager->getTheme((int)$themeId, $storeId);
		$settings = $this->storefront_model->getSettings($storeId);
		if(!$theme || !$settings){ show_404(); return; }
		$token = hash_hmac('sha256', $storeId . '|' . (int)$themeId . '|' . date('Y-m-d'), (string)$this->config->item('encryption_key'));
		$this->session->set_userdata(['html_theme_preview_theme_id'=>(int)$themeId, 'html_theme_preview_token'=>$token]);
		redirect(base_url('store/' . rawurlencode($settings->store_slug) . '?mp_theme_preview=' . (int)$themeId . '&mp_theme_token=' . rawurlencode($token)));
	}

	public function activate_html_theme($themeId = 0){
		if(!$this->_can_edit()){ $this->themeJson(['status'=>'error','message'=>'Access denied'], 403); return; }
		if($this->input->method() !== 'post'){ $this->themeJson(['status'=>'error','message'=>'Activation must be submitted as POST.'], 405); return; }
		$this->load->library('html_theme_manager');
		$storeId = (int)get_current_store_id();
		$theme = $this->html_theme_manager->getTheme((int)$themeId, $storeId);
		if(!$theme){ $this->themeJson(['status'=>'error','message'=>'Theme not found for this store.'], 404); return; }
		$settings = $this->storefront_model->getSettings($storeId);
		$data = ['theme_id'=>(int)$themeId, 'preview_mode'=>0, 'preview_theme_id'=>null];
		if($this->db->field_exists('previous_theme_id','db_storefront_settings')) $data['previous_theme_id'] = !empty($settings->theme_id) ? (int)$settings->theme_id : null;
		if(!$this->storefront_model->saveSettings($storeId, $data)){ $this->themeJson(['status'=>'error','message'=>'Could not activate the theme.'], 500); return; }
		$this->session->unset_userdata(['html_theme_preview_theme_id','html_theme_preview_token']);
		if($this->db->field_exists('storefront_theme_key','db_store')) $this->db->where('id',$storeId)->update('db_store',['storefront_theme_key'=>$theme->theme_key]);
		if($this->db->table_exists('db_store_industry_settings') && $this->db->field_exists('storefront_theme_key','db_store_industry_settings')) $this->db->where('store_id',$storeId)->update('db_store_industry_settings',['storefront_theme_key'=>$theme->theme_key]);
		$this->themeJson(['status'=>'success','message'=>'Theme activated.','redirect'=>base_url('online_store/html_themes')]);
	}

	public function restore_previous_theme(){
		if(!$this->_can_edit()){ $this->themeJson(['status'=>'error','message'=>'Access denied'], 403); return; }
		if($this->input->method() !== 'post'){ $this->themeJson(['status'=>'error','message'=>'Restore must be submitted as POST.'], 405); return; }
		$storeId = (int)get_current_store_id();
		$settings = $this->storefront_model->getSettings($storeId);
		$previous = (int)($settings->previous_theme_id ?? 0);
		$previousTheme = $previous ? $this->storefront_model->getTheme($previous) : null;
		if($previousTheme && ($previousTheme->theme_source ?? '') === 'html_zip' && (int)($previousTheme->owner_store_id ?? 0) !== $storeId) $previousTheme = null;
		if(!$previous || !$previousTheme){ $this->themeJson(['status'=>'error','message'=>'No previous theme is available for this store.'], 422); return; }
		$current = (int)($settings->theme_id ?? 0);
		$data = ['theme_id'=>$previous, 'preview_mode'=>0, 'preview_theme_id'=>null];
		if($this->db->field_exists('previous_theme_id','db_storefront_settings')) $data['previous_theme_id'] = $current ?: null;
		$this->storefront_model->saveSettings($storeId, $data);
		$this->session->unset_userdata(['html_theme_preview_theme_id','html_theme_preview_token']);
		$theme = $previousTheme;
		if($theme && $this->db->field_exists('storefront_theme_key','db_store')) $this->db->where('id',$storeId)->update('db_store',['storefront_theme_key'=>$theme->theme_key]);
		if($theme && $this->db->table_exists('db_store_industry_settings') && $this->db->field_exists('storefront_theme_key','db_store_industry_settings')) $this->db->where('store_id',$storeId)->update('db_store_industry_settings',['storefront_theme_key'=>$theme->theme_key]);
		$this->themeJson(['status'=>'success','message'=>'Previous theme restored.','redirect'=>base_url('online_store/html_themes')]);
	}

	private function themeJson(array $payload, $status = 200){
		$this->output->set_status_header((int)$status)->set_content_type('application/json')->set_output(json_encode($payload));
	}

	public function save_appearance(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$existingAppearanceSettings = $this->storefront_model->getSettings($storeId);
		$googleAnalyticsId = strtoupper(trim((string)$this->input->post('google_analytics_id')));
		if($googleAnalyticsId !== '' && !preg_match('/^(G-[A-Z0-9]{6,20}|UA-[A-Z0-9-]{6,30})$/', $googleAnalyticsId)){
			echo json_encode(['status' => 'error', 'message' => 'Enter a Google Analytics ID in the format G-XXXXXXXXXX.']);
			return;
		}

		// Validate theme_id belongs to the store's industry
		$themeId = (int)$this->input->post('theme_id') ?: null;
		if($themeId){
			$profile = mp_get_store_profile($storeId);
			$allowed = $this->storefront_model->getThemesByIndustryForStore($profile['industry_type'] ?? null, true);
			$allowedIds = array_column($allowed, 'id');
			if(!in_array($themeId, $allowedIds)){
				$themeId = $allowedIds[0] ?? null;
			}
		}

		// Colour handling: store what the merchant actually chose, and store
		// NULL when they expressed no opinion.
		//
		// These used to default to the stock palette ('#3B82F6' / '#10B981'),
		// and the Appearance form pre-filled them with whatever the previous
		// theme had painted. Together that produced the reported bug: switching
		// theme and saving re-persisted the OLD theme's colour as the store
		// brand colour, which then outranked the new theme's design — so the
		// primary colour appeared frozen across every switch.
		//
		// NULL means "no opinion", and resolveBrandColor() then defers to the
		// active theme's designed palette. A colour the merchant deliberately
		// picks still wins, which is the requirement: the theme overrides by
		// default, and an explicit choice overrides the theme.
		//
		// The form posts `<field>_reverted=1` from the reset button; those
		// fields are forced to NULL regardless of what the colour input holds.
		$reverted = function ($field) {
			return $this->input->post($field . '_reverted') === '1';
		};
		$colorOrNull = function ($field) use ($reverted) {
			if ($reverted($field)) {
				return null;
			}
			$val = trim((string) $this->input->post($field));
			return ($val === '' || $val === '#000000' && $field === 'header_text_color') ? null : $val;
		};

		$data = [
			'theme_id' => $themeId,
			'primary_color' => $colorOrNull('primary_color'),
			'secondary_color' => $colorOrNull('secondary_color'),
			'background_color' => trim($this->input->post('background_color')),
			'footer_bg_color' => $this->input->post('footer_bg_color') ?: '#0F172A',
			'footer_text_color' => $this->input->post('footer_text_color') ?: '#94A3B8',
			'header_text_color' => trim($this->input->post('header_text_color')),
			'button_color' => $this->input->post('button_color') ?: '#3B82F6',
			'font_family' => $this->input->post('font_family') ?: 'Inter',
			'button_style' => $this->input->post('button_style') ?: 'rounded',
			'store_headline' => trim($this->input->post('store_headline')),
			'store_subheadline' => trim($this->input->post('store_subheadline')),
			'footer_style' => $this->input->post('footer_style') ?: 'standard',
			'footer_about_us' => trim($this->input->post('footer_about_us')),
			'footer_address_url' => trim($this->input->post('footer_address_url')),
			'instagram_url' => trim($this->input->post('instagram_url')),
			'facebook_url' => trim($this->input->post('facebook_url')),
			'tiktok_url' => trim($this->input->post('tiktok_url')),
			'x_url' => trim($this->input->post('x_url')),
			'youtube_url' => trim($this->input->post('youtube_url')),
			'business_hours' => trim($this->input->post('business_hours')),
			'announcement_bar' => trim($this->input->post('announcement_bar')),
			'announcement_bar_color' => $this->input->post('announcement_bar_color') ?: '#0F172A',
			'marquee_items' => trim($this->input->post('marquee_items') ?: ''),
			'meta_title' => trim($this->input->post('meta_title')),
			'meta_description' => trim($this->input->post('meta_description')),
			'meta_keywords' => trim($this->input->post('meta_keywords')),
			'google_analytics_id' => $googleAnalyticsId,
			'facebook_pixel_id' => trim($this->input->post('facebook_pixel_id')),
			'tiktok_pixel_id' => trim($this->input->post('tiktok_pixel_id')),
			'require_tracking_consent' => (int)$this->input->post('require_tracking_consent') ? 1 : 0,
			'robots_index' => (int)$this->input->post('robots_index'),
			'custom_head_scripts' => trim($this->input->post('custom_head_scripts'))
		];
		// Keep one reversible restore point when a merchant switches themes from
		// the legacy Appearance screen as well as from HTML Themes.
		if($this->db->field_exists('previous_theme_id','db_storefront_settings') && $themeId && (int)($existingAppearanceSettings->theme_id ?? 0) !== (int)$themeId){
			$data['previous_theme_id'] = !empty($existingAppearanceSettings->theme_id) ? (int)$existingAppearanceSettings->theme_id : null;
		}
		// .73 adds tiktok_pixel_id — drop it on installs not yet migrated.
		if(!$this->db->field_exists('tiktok_pixel_id', 'db_storefront_settings')){
			unset($data['tiktok_pixel_id']);
		}
		// .189 adds the display preference for sale and availability labels.
		// Keep this guarded so an older fleet can still save Appearance before
		// its migrations have been run.
		if($this->db->field_exists('show_sale_stock_labels', 'db_storefront_settings')){
			$data['show_sale_stock_labels'] = $this->input->post('show_sale_stock_labels') === '1' ? 1 : 0;
		}

		// What the storefront sells. Added by migration .96, so guard it the same
		// way — an install that has not run .96 must not fail to save appearance.
		//
		// Whitelisted rather than trusted: an unrecognised value would leave the
		// theme engine unable to resolve a mode, and every catalogue decision
		// (nav, cart, which catalogue to show) reads from this column.
		if($this->db->field_exists('catalogue_mode', 'db_storefront_settings')){
			$mode = (string) $this->input->post('catalogue_mode');
			if(in_array($mode, ['services', 'products', 'both'], true)){
				$data['catalogue_mode'] = $mode;
			}
		}

		// How the store sells. Retail Appearance exposes this choice directly;
		// B2B building-materials themes continue to force catalogue mode below.
		// Guard by column existence and ignore saves that omit the field.
		if($this->db->field_exists('selling_mode', 'db_storefront_settings')
			&& $this->input->post('selling_mode') !== null){
			$sellingMode = (string) $this->input->post('selling_mode');
			if(in_array($sellingMode, ['catalogue', 'ecommerce', 'hybrid'], true)){
				$data['selling_mode'] = $sellingMode;
			}
			if($this->db->field_exists('show_prices', 'db_storefront_settings')
				&& $this->input->post('show_prices') !== null){
				$data['show_prices'] = $this->input->post('show_prices') === '1' ? 1 : 0;
			}
		}

		// Store logo upload → db_storefront_settings.store_logo
		if((mp_get_store_profile()['industry_type'] ?? '')==='building_materials'){
			if($this->db->field_exists('selling_mode','db_storefront_settings'))$data['selling_mode']='catalogue';
			if($this->db->field_exists('show_prices','db_storefront_settings'))$data['show_prices']=0;
		}
		foreach(['store_logo','footer_logo'] as $logoField){
			$reusePath=str_replace('\\','/',trim((string)$this->input->post($logoField.'_reuse')));
			if($reusePath===''||!empty($_FILES[$logoField]['name'])||($logoField==='footer_logo'&&!$this->db->field_exists('footer_logo','db_storefront_settings')))continue;
			$storeRoot=realpath(FCPATH.'uploads/storefront/'.$storeId);
			$realImage=strpos($reusePath,'uploads/storefront/'.$storeId.'/')===0?realpath(FCPATH.$reusePath):false;
			$storeOwned=$storeRoot&&$realImage&&strpos($realImage,$storeRoot.DIRECTORY_SEPARATOR)===0&&is_file($realImage);
			if(!$storeOwned&&strpos($reusePath,'uploads/items/')===0){$storeOwned=$this->db->where('store_id',$storeId)->where('item_image',$reusePath)->count_all_results('db_items')>0;if(!$storeOwned&&$this->db->table_exists('db_item_images'))$storeOwned=$this->db->where('store_id',$storeId)->where('image_path',$reusePath)->count_all_results('db_item_images')>0;}
			if(!$storeOwned){echo json_encode(['status'=>'error','message'=>'Choose an image already owned by this store.']);return;}
			$data[$logoField]=$reusePath;
		}
		if(!empty($_FILES['store_logo']['name'])){
			$media_check = check_media_storage_limit();
			if($media_check !== true){
				echo json_encode(['status' => 'error', 'message' => $media_check]);
				return;
			}
			$uploadDir = './uploads/storefront/' . $storeId . '/';
			if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
			$config = ['upload_path' => $uploadDir, 'allowed_types' => 'jpg|jpeg|png|gif|webp|avif', 'max_size' => 1024, 'file_name' => 'logo_' . time()];
			$this->load->library('upload');
			$this->upload->initialize($config);
			if($this->upload->do_upload('store_logo')){
				$up = $this->upload->data();
				$data['store_logo'] = 'uploads/storefront/' . $storeId . '/' . $up['file_name'];
			}
		}
		// Optional footer-only logo. The header logo remains unchanged when this
		// is uploaded; the shared storefront footer falls back to store_logo.
		if($this->db->field_exists('footer_logo', 'db_storefront_settings') && !empty($_FILES['footer_logo']['name'])){
			$media_check = check_media_storage_limit();
			if($media_check !== true){
				echo json_encode(['status' => 'error', 'message' => $media_check]);
				return;
			}
			$uploadDir = './uploads/storefront/' . $storeId . '/';
			if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
			$config = ['upload_path' => $uploadDir, 'allowed_types' => 'jpg|jpeg|png|gif|webp|avif', 'max_size' => 1024, 'file_name' => 'footer_logo_' . time()];
			$this->load->library('upload');
			$this->upload->initialize($config);
			if($this->upload->do_upload('footer_logo')){
				$up = $this->upload->data();
				$data['footer_logo'] = 'uploads/storefront/' . $storeId . '/' . $up['file_name'];
			}
		}

		// Saving appearance is the explicit "publish" action: clear preview
		// state so the picked theme becomes the live storefront theme.
		$data['preview_mode'] = 0;
		$data['preview_theme_id'] = null;

		$ok = $this->storefront_model->saveSettings($storeId, $data);
		if($ok){
			// Keep the canonical theme sources in sync so the merchant's
			// Appearance choice wins over an older business-profile value
			// and persists across later profile edits.
			if($themeId){
				$theme = $this->storefront_model->getTheme($themeId);
				if($theme && !empty($theme->theme_key)){
					$this->db->where('store_id', $storeId)
						->update('db_store_industry_settings', ['storefront_theme_key' => $theme->theme_key]);
					$this->db->where('id', $storeId)
						->update('db_store', ['storefront_theme_key' => $theme->theme_key]);
				}
			}
			echo json_encode(['status' => 'success', 'message' => 'Appearance saved']);
		} else {
			$dbError = $this->db->error();
			echo json_encode(['status' => 'error', 'message' => 'Save failed: ' . ($dbError['message'] ?? 'Database error')]);
		}
	}

	/** Return the public storefront URL for Google Analytics web-stream setup. */
	private function _storefront_public_url($storeId, $settings){
		$domains = $this->db->table_exists('db_storefront_domains')
			? $this->storefront_model->getDomains((int)$storeId) : [];
		foreach((array)$domains as $domain){
			if(($domain->domain_type ?? '') === 'custom'
				&& ($domain->connection_status ?? '') === 'connected'
				&& ($domain->ssl_status ?? '') === 'active'){
				return 'https://' . trim((string)$domain->domain_value, '/') . '/';
			}
		}
		$this->load->helper('storefront_url');
		if(function_exists('mp_storefront_url')) return mp_storefront_url($settings->store_slug ?? '');
		return base_url('store/' . rawurlencode((string)($settings->store_slug ?? '')));
	}

	// ============== NAVIGATION ==============

	/**
	 * The merchant's own storefront menu (Online Store → Navigation).
	 *
	 * Until this screen existed the menu rail was assembled in code — "All
	 * Products", the first six categories alphabetically, "Services" — so the
	 * merchant could not decide what appeared or in what order. A saved menu
	 * (db_storefront_settings.nav_json) replaces the automatic rail on every
	 * theme; no saved menu keeps it exactly as it was.
	 */
	public function navigation(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		$this->load->library('theme_engine');
		$this->theme_engine->init($storeId);
		$settings = $this->theme_engine->settings();
		$flags = $this->theme_engine->catalogueFlags();

		// The palette offers the same categories the automatic menu shows:
		// product categories for a product catalogue, service categories for a
		// service one — never a mix.
		$categories = $flags['sells_products']
			? $this->storefront_model->getCategoriesWithItems($storeId)
			: ($flags['sells_services'] ? $this->storefront_model->getServiceCategories($storeId) : []);

		$configured = [];
		if(!empty($settings->nav_json)){
			$decoded = json_decode($settings->nav_json, true);
			if(is_array($decoded)) $configured = $decoded;
		}

		$data = array_merge($this->data, [
			'page_title' => 'Navigation',
			'settings' => $settings,
			'store' => get_store_details($storeId),
			'catalogue_flags' => $flags,
			'nav_categories' => $categories,
			'nav_configured' => $configured,
			'nav_building' => $this->theme_engine->isBuildingMaterialsTheme()
		]);
		$data['content'] = $this->load->view('online_store/navigation', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_navigation(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		if(!$this->db->field_exists('nav_json', 'db_storefront_settings')){
			echo json_encode(['status' => 'error', 'message' => 'This store has not been updated to the latest version yet — the menu cannot be saved.']);
			return;
		}

		// Reset: clear the configured menu and hand the storefront back to the
		// automatic rail.
		if($this->input->post('reset') === '1'){
			$this->storefront_model->saveSettings($storeId, ['nav_json' => null]);
			echo json_encode(['status' => 'success', 'message' => 'Menu cleared — your store is back to the automatic menu.']);
			return;
		}

		$items = json_decode((string)$this->input->post('nav_json'), true);
		if(!is_array($items)){
			echo json_encode(['status' => 'error', 'message' => 'That menu could not be read. Refresh the page and try again.']);
			return;
		}

		// Only this store's own categories can be linked from its menu.
		$allowedCats = [];
		foreach($this->db->where('store_id', $storeId)->get('db_category')->result() as $c){
			$allowedCats[(int)$c->id] = true;
		}
		if(($items['version'] ?? 0)===2){
            $config=['version'=>2];$enabled=0;
            foreach(['primary','secondary'] as $key){
                $row=$items[$key] ?? [];if(!is_array($row))$row=[];
                $source=$row['source'] ?? 'custom';if(!in_array($source,['pages','categories','custom'],true))$source='custom';
                $list=is_array($row['items'] ?? null)?$row['items']:[];
                $config[$key]=['enabled'=>!empty($row['enabled']),'source'=>$source,'items'=>$this->_cleanNavItems($list,0,$allowedCats)];
                if($config[$key]['enabled']){ $enabled++;
                    if($source==='custom'&&!$config[$key]['items']){echo json_encode(['status'=>'error','message'=>'Add items to each enabled custom menu, or choose Pages or Categories.']);return;}
                }
            }
            if(!$enabled){echo json_encode(['status'=>'error','message'=>'Keep at least one menu enabled.']);return;}
            $this->storefront_model->saveSettings($storeId,['nav_json'=>json_encode($config)]);
            echo json_encode(['status'=>'success','message'=>'Both menu settings saved.']);return;
        }
        $clean = $this->_cleanNavItems($items, 0, $allowedCats);
		if(empty($clean)){
			echo json_encode(['status' => 'error', 'message' => 'The menu is empty. Add at least one item, or use Reset to Automatic.']);
			return;
		}

		$this->storefront_model->saveSettings($storeId, ['nav_json' => json_encode($clean)]);
		echo json_encode(['status' => 'success', 'message' => 'Menu saved. It appears on your storefront straight away.']);
	}

	/**
	 * The menu arrives as posted JSON — merchant input that will be rendered to
	 * the public. Rebuild it field by field: known types only, labels capped,
	 * one level of submenus, links that cannot carry script.
	 */
	private function _cleanNavItems($items, $depth, $allowedCats){
		$clean = [];
		foreach($items as $item){
			if(!is_array($item) || count($clean) >= 30) continue;
			$type = (string)($item['t'] ?? '');
			$label = mb_substr(trim((string)($item['l'] ?? '')), 0, 60);
			if($label === '') continue;
			if($type === 'page'){
				$key = (string)($item['k'] ?? '');
				if(!in_array($key, ['home', 'products', 'services', 'about', 'contact', 'journal', 'privacy'], true)) continue;
				$row = ['t' => 'page', 'k' => $key, 'l' => $label];
			} elseif($type === 'cat'){
				$id = (int)($item['i'] ?? 0);
				if(!$id || !isset($allowedCats[$id])) continue;
				$row = ['t' => 'cat', 'i' => $id, 'l' => $label];
			} elseif($type === 'link'){
				$url = trim((string)($item['u'] ?? ''));
				if($url === '' || preg_match('#^\s*(javascript|data|vbscript):#i', $url)) continue;
				$row = ['t' => 'link', 'l' => $label, 'u' => mb_substr($url, 0, 500)];
			} else {
				continue;
			}
			if($depth < 1 && !empty($item['c']) && is_array($item['c'])){
				$kids = $this->_cleanNavItems($item['c'], $depth + 1, $allowedCats);
				if($kids) $row['c'] = $kids;
			}
			$clean[] = $row;
		}
		return $clean;
	}

	// ============== BANNERS ==============

	public function banners(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		$data = array_merge($this->data, [
			'page_title' => 'Banners',
			'banners' => $this->storefront_model->getBanners($storeId)
		]);
		$data['content'] = $this->load->view('online_store/banners', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function banner_form($id = 0){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		$banner = $id ? $this->storefront_model->getBanner($id, $storeId) : null;
		$data = array_merge($this->data, [
			'page_title' => $banner ? 'Edit Banner' : 'Add Banner',
			'banner' => $banner
		]);
		$data['content'] = $this->load->view('online_store/banner_form', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_banner(){
		$this->output->set_content_type('application/json');
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$bannerId = (int)$this->input->post('banner_id');
		if($bannerId && !$this->storefront_model->getBanner($bannerId, $storeId)){
			echo json_encode(['status' => 'error', 'message' => 'Banner not found for this store']);
			return;
		}
		$bannerType = (string)$this->input->post('banner_type');
		if(!in_array($bannerType, ['hero', 'promo'], true)){
			echo json_encode(['status' => 'error', 'message' => 'Choose a valid banner type']);
			return;
		}
		$data = [
			'banner_type' => $bannerType,
			'banner_title' => trim($this->input->post('banner_title')),
			'banner_subtitle' => trim($this->input->post('banner_subtitle')),
			'button_text' => trim($this->input->post('button_text')),
			'button_url' => trim($this->input->post('button_url')),
			'display_order' => (int)$this->input->post('display_order'),
			'status' => $this->input->post('status') ? 1 : 0,
			'start_date' => $this->input->post('start_date') ?: null,
			'end_date' => $this->input->post('end_date') ?: null
		];

		$uploadDir = './uploads/storefront/' . $storeId . '/';
		if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

		$hasDesktopImage = !empty($_FILES['desktop_image']['name']);
		$hasMobileImage = !empty($_FILES['mobile_image']['name']);
		if($hasDesktopImage || $hasMobileImage){
			$media_check = check_media_storage_limit();
			if($media_check !== true){
				echo json_encode(['status' => 'error', 'message' => $media_check]);
				return;
			}
			// Either field can be uploaded by itself. Loading inside the desktop
			// branch left mobile-only saves calling initialize() on null.
			$this->load->library('upload');
		}

		$uploadedPaths = [];
		foreach(['desktop_image' => $hasDesktopImage, 'mobile_image' => $hasMobileImage] as $field => $hasImage){
			$reuseField = $field . '_reuse';
			$reusePath = str_replace('\\', '/', trim((string)$this->input->post($reuseField)));
			if(!$hasImage && $reusePath !== ''){
				$storeRoot = realpath(FCPATH.'uploads/storefront/'.$storeId);
				$realImage = strpos($reusePath, 'uploads/storefront/'.$storeId.'/') === 0 ? realpath(FCPATH.$reusePath) : false;
				$storeOwned = $storeRoot && $realImage && strpos($realImage, $storeRoot.DIRECTORY_SEPARATOR) === 0 && is_file($realImage);
				if(!$storeOwned && strpos($reusePath,'uploads/items/')===0){
					$storeOwned = $this->db->where('store_id',$storeId)->where('item_image',$reusePath)->count_all_results('db_items') > 0;
					if(!$storeOwned && $this->db->table_exists('db_item_images')) $storeOwned = $this->db->where('store_id',$storeId)->where('image_path',$reusePath)->count_all_results('db_item_images') > 0;
				}
				if(!$storeOwned){foreach($uploadedPaths as $uploadedPath) @unlink($uploadedPath);echo json_encode(['status'=>'error','message'=>'Choose an image already owned by this store.']);return;}
				$data[$field] = $reusePath;
			}
			if(!$hasImage) continue;
			$config = ['upload_path' => $uploadDir, 'allowed_types' => 'jpg|jpeg|png|gif|webp|avif', 'max_size' => 5120, 'file_name' => ($field === 'desktop_image' ? 'desktop_' : 'mobile_') . time()];
			$this->upload->initialize($config);
			if(!$this->upload->do_upload($field)){
				foreach($uploadedPaths as $uploadedPath) @unlink($uploadedPath);
				echo json_encode(['status' => 'error', 'message' => trim(strip_tags($this->upload->display_errors('', ''))) ?: 'Image upload failed']);
				return;
			}
			$up = $this->upload->data();
			$uploadedPaths[] = $up['full_path'];
			$data[$field] = 'uploads/storefront/' . $storeId . '/' . $up['file_name'];
		}

		if(!$bannerId){
			$data['store_id'] = $storeId;
		}
		if(!$this->storefront_model->saveBanner($data, $bannerId ?: null)){
			foreach($uploadedPaths as $uploadedPath) @unlink($uploadedPath);
			echo json_encode(['status' => 'error', 'message' => 'Could not save banner. Please try again.']);
			return;
		}
		echo json_encode(['status' => 'success', 'message' => 'Banner saved']);
	}

	public function delete_banner($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$this->storefront_model->deleteBanner($id);
		echo json_encode(['status' => 'success', 'message' => 'Banner deleted']);
	}

	// ============== HOMEPAGE BUILDER ==============

	public function homepage_builder(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		$sections = $this->storefront_model->getHomepageSections($storeId);
		if(empty($sections)){
			$this->storefront_model->resetHomepageSections($storeId);
			$sections = $this->storefront_model->getHomepageSections($storeId);
		}
		$data = array_merge($this->data, [
			'page_title' => 'Homepage Builder',
			'homepage_sections' => $sections,
			'settings' => $this->storefront_model->getSettings($storeId),
			'store' => get_store_details($storeId)
		]);
		$builderTheme = !empty($data['settings']->theme_id) ? $this->storefront_model->getTheme($data['settings']->theme_id) : null;
		if(in_array($builderTheme->theme_key ?? '', ['framework_atelier','vector_systems'], true)){
			$data['homepage_content_counts'] = [
				'faqs'=>count($this->storefront_model->getStorefrontFaqs($storeId)),
				'brands'=>count($this->storefront_model->getStorefrontBrands($storeId)),
				'testimonials'=>count($this->storefront_model->getStorefrontTestimonials($storeId)),
				'instagram_gallery'=>count($this->storefront_model->getStorefrontInstagram($storeId))
			];
		}
		$data['content'] = $this->load->view('online_store/homepage_builder', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_homepage_sections(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$layoutSettings = $this->storefront_model->getSettings($storeId);
		$layoutTheme = !empty($layoutSettings->theme_id) ? $this->storefront_model->getTheme($layoutSettings->theme_id) : null;
		$isBuildingLayout = in_array($layoutTheme->theme_key ?? '', ['framework_atelier','vector_systems'], true);
		$sections = $this->input->post('sections');
		if(is_array($sections)){
			foreach($sections as $key => $val){
				if($isBuildingLayout) $this->storefront_model->saveBuildingHomepageLayout($storeId, $key, $val['enabled'] ?? 0, $val['order'] ?? 0);
				else $this->storefront_model->saveHomepageSection($storeId, $key, $val['enabled'] ?? 0, $val['order'] ?? 0);
			}
		}
		echo json_encode(['status' => 'success', 'message' => 'Homepage layout saved']);
	}

	public function save_homepage_section_meta(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$sectionKey = preg_replace('/[^a-z0-9_]/i', '', (string)$this->input->post('section_key'));
		$metaSettings = $this->storefront_model->getSettings($storeId);
		$metaTheme = !empty($metaSettings->theme_id) ? $this->storefront_model->getTheme($metaSettings->theme_id) : null;
		$contentScope = in_array($metaTheme->theme_key ?? '', ['framework_atelier','vector_systems'], true) ? 'building_materials' : null;
		if($contentScope && in_array(preg_replace('/_\d+$/','',$sectionKey), ['hero_banner','featured_products','store_info','contact_section'], true)){
			echo json_encode(['status'=>'error','message'=>'This part of your website is managed in Theme Content, not Homepage Builder.']);
			return;
		}
		$title    = trim((string)$this->input->post('title'));
		$subtitle = trim((string)$this->input->post('subtitle'));
		$imageUrl = $this->input->post('image_url');
		$eyebrow = $this->input->post('eyebrow');
		if($eyebrow !== null) $eyebrow = trim((string)$eyebrow);
		if($imageUrl !== null){
			$imageUrl = trim((string)$imageUrl);
			if($imageUrl !== '' && (!filter_var($imageUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME)), ['https','http'], true))){
				echo json_encode(['status' => 'error', 'message' => 'Enter a valid http or https image URL']);
				return;
			}
		}
		if(!$sectionKey){
			echo json_encode(['status' => 'error', 'message' => 'No section key provided']);
			return;
		}
		$uploadedPath=null;
		if(!empty($_FILES['section_image']['name'])){
			$baseKey=preg_replace('/_\d+$/','',$sectionKey);
			if(!in_array($baseKey,['hero_banner','promo_banner','store_info','contact_section'],true)||!$this->db->where('store_id',$storeId)->where('section_key',$sectionKey)->count_all_results('db_storefront_homepage_sections')){echo json_encode(['status'=>'error','message'=>'Section not found']);return;}
			$media=check_media_storage_limit();if($media!==true){echo json_encode(['status'=>'error','message'=>$media]);return;}
			$dir='uploads/storefront/'.(int)$storeId.'/content/';if(!is_dir(FCPATH.$dir))mkdir(FCPATH.$dir,0755,true);
			$this->load->library('upload');$this->upload->initialize(['upload_path'=>FCPATH.$dir,'allowed_types'=>'jpg|jpeg|png|webp|avif','max_size'=>3072,'file_name'=>$baseKey.'_'.bin2hex(random_bytes(8))]);
			if(!$this->upload->do_upload('section_image')){echo json_encode(['status'=>'error','message'=>strip_tags($this->upload->display_errors('',''))]);return;}
			$up=$this->upload->data();$uploadedPath=$dir.$up['file_name'];$imageUrl=base_url($uploadedPath);
		}
		if($this->storefront_model->saveHomepageSectionMeta($storeId, $sectionKey, $title, $subtitle, $imageUrl, $eyebrow, $contentScope)){
			echo json_encode(['status' => 'success', 'message' => 'Section updated', 'title' => $title, 'image_url'=>$imageUrl, 'csrf_hash'=>$this->security->get_csrf_hash()]);
		} else {
			if($uploadedPath)@unlink(FCPATH.$uploadedPath);
			echo json_encode(['status' => 'error', 'message' => 'Section not found']);
		}
	}

	public function duplicate_homepage_section(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$sectionKey = $this->input->post('section_key');
		if(!$sectionKey){
			echo json_encode(['status' => 'error', 'message' => 'No section key provided']);
			return;
		}
		$duplicable = ['hero_banner','promo_banner','featured_products','featured_services','featured_categories','testimonials','brands','instagram_gallery'];
		$baseKey = preg_replace('/_\d+$/', '', $sectionKey);
		if(!in_array($baseKey, $duplicable)){
			echo json_encode(['status' => 'error', 'message' => 'This section cannot be duplicated']);
			return;
		}
		$result = $this->storefront_model->duplicateHomepageSection($storeId, $sectionKey);
		if($result){
			echo json_encode(['status' => 'success', 'message' => 'Section duplicated']);
		} else {
			echo json_encode(['status' => 'error', 'message' => 'Failed to duplicate section']);
		}
	}

	public function delete_homepage_section(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$sectionKey = preg_replace('/[^a-z0-9_]/i', '', (string)$this->input->post('section_key'));
		if(!$sectionKey){
			echo json_encode(['status' => 'error', 'message' => 'No section key provided']);
			return;
		}
		if($this->storefront_model->deleteHomepageSection($storeId, $sectionKey)){
			echo json_encode(['status' => 'success', 'message' => 'Section removed']);
		} else {
			echo json_encode(['status' => 'error', 'message' => 'Only duplicated sections can be removed']);
		}
	}

	// ============== ANALYTICS ==============

	public function analytics(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		$storeId = get_current_store_id();
		$filter = $this->input->get('filter') ?: 'month';
		$customStart = $this->input->get('start');
		$customEnd = $this->input->get('end');

		$startDate = null; $endDate = null;
		$rangeLabel = '';
		switch($filter){
			case 'today':
				$startDate = date('Y-m-d 00:00:00');
				$endDate = date('Y-m-d 23:59:59');
				$rangeLabel = 'Today';
				break;
			case 'week':
				$startDate = date('Y-m-d 00:00:00', strtotime('monday this week'));
				$endDate = date('Y-m-d 23:59:59', strtotime('sunday this week'));
				$rangeLabel = 'This Week';
				break;
			case 'month':
				$startDate = date('Y-m-01 00:00:00');
				$endDate = date('Y-m-t 23:59:59');
				$rangeLabel = date('F Y');
				break;
			case 'year':
				$startDate = date('Y-01-01 00:00:00');
				$endDate = date('Y-12-31 23:59:59');
				$rangeLabel = date('Y');
				break;
			case 'custom':
				$startDate = $customStart ? date('Y-m-d 00:00:00', strtotime($customStart)) : date('Y-m-d 00:00:00', strtotime('-30 days'));
				$endDate = $customEnd ? date('Y-m-d 23:59:59', strtotime($customEnd)) : date('Y-m-d 23:59:59');
				$rangeLabel = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
				break;
			default:
				$startDate = date('Y-m-01 00:00:00');
				$endDate = date('Y-m-t 23:59:59');
				$rangeLabel = date('F Y');
				$filter = 'month';
		}

		$chartData = [];
		$chartLabels = [];
		$chartType = 'day';
		if($filter == 'today'){
			$chartType = 'hour';
			$hourly = $this->storefront_model->getVisitsByHour($storeId, date('Y-m-d'));
			for($h=0; $h<24; $h++){
				$found = null;
				foreach($hourly as $row){ if((int)$row->hour === $h){ $found = $row; break; } }
				$chartLabels[] = sprintf('%02d:00', $h);
				$chartData[] = (int)($found->visits ?? 0);
			}
		}elseif($filter == 'year'){
			$chartType = 'month';
			$monthly = $this->storefront_model->getVisitsByMonth($storeId, $startDate, $endDate);
			for($m=1; $m<=12; $m++){
				$monthKey = date('Y') . '-' . sprintf('%02d', $m);
				$found = null;
				foreach($monthly as $row){ if($row->month == $monthKey){ $found = $row; break; } }
				$chartLabels[] = date('M', mktime(0,0,0,$m,1));
				$chartData[] = (int)($found->visits ?? 0);
			}
		}else{
			// week, month, custom => show daily bars
			$chartType = 'day';
			$daily = $this->storefront_model->getDailyVisits($storeId, $startDate, $endDate);
			$periodStart = new DateTime($startDate);
			$periodEnd = new DateTime($endDate);
			$interval = new DateInterval('P1D');
			$period = new DatePeriod($periodStart, $interval, $periodEnd->modify('+1 day'));
			foreach($period as $dt){
				$d = $dt->format('Y-m-d');
				$found = null;
				foreach($daily as $row){ if($row->date == $d){ $found = $row; break; } }
				$chartLabels[] = $dt->format('j');
				$chartData[] = (int)($found->visits ?? 0);
			}
		}

		$data = array_merge($this->data, [
			'page_title' => 'Store Analytics',
			'summary' => $this->storefront_model->getAnalyticsSummary($storeId, $startDate, $endDate),
			'top_sources' => $this->storefront_model->getTopSources($storeId, $startDate, $endDate),
			'top_pages' => $this->storefront_model->getTopPages($storeId, $startDate, $endDate),
			'daily_visits' => $this->storefront_model->getDailyVisits($storeId, $startDate, $endDate),
			'chart_labels' => $chartLabels,
			'chart_data' => $chartData,
			'chart_type' => $chartType,
			'heatmap' => $this->storefront_model->getHeatmapData($storeId, $startDate, $endDate),
			'devices' => $this->storefront_model->getDeviceBreakdown($storeId, $startDate, $endDate),
			'search_terms' => $this->storefront_model->getSearchTerms($storeId, $startDate, $endDate),
			'customers' => $this->storefront_model->getCustomerVisits($storeId, $startDate, $endDate),
			'recent_visits' => $this->storefront_model->getRecentVisits($storeId, 50, $startDate, $endDate),
			'event_funnel' => $this->storefront_model->getEventFunnel($storeId, $startDate, $endDate),
			'recent_events' => $this->storefront_model->getRecentEvents($storeId, 25, $startDate, $endDate),
			'filter' => $filter,
			'range_label' => $rangeLabel,
			'start_date' => date('Y-m-d', strtotime($startDate)),
			'end_date' => date('Y-m-d', strtotime($endDate))
		]);
		$data['content'] = $this->load->view('online_store/analytics', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function export_analytics(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		$storeId = get_current_store_id();
		$filter = $this->input->get('filter') ?: 'month';
		$customStart = $this->input->get('start');
		$customEnd = $this->input->get('end');
		$startDate = null; $endDate = null;
		switch($filter){
			case 'today':
				$startDate = date('Y-m-d 00:00:00'); $endDate = date('Y-m-d 23:59:59'); break;
			case 'week':
				$startDate = date('Y-m-d 00:00:00', strtotime('monday this week'));
				$endDate = date('Y-m-d 23:59:59', strtotime('sunday this week'));
				break;
			case 'month':
				$startDate = date('Y-m-01 00:00:00'); $endDate = date('Y-m-t 23:59:59'); break;
			case 'year':
				$startDate = date('Y-01-01 00:00:00'); $endDate = date('Y-12-31 23:59:59'); break;
			case 'custom':
				$startDate = $customStart ? date('Y-m-d 00:00:00', strtotime($customStart)) : date('Y-m-d 00:00:00', strtotime('-30 days'));
				$endDate = $customEnd ? date('Y-m-d 23:59:59', strtotime($customEnd)) : date('Y-m-d 23:59:59');
				break;
			default:
				$startDate = date('Y-m-01 00:00:00'); $endDate = date('Y-m-t 23:59:59');
		}
		$data = [
			'page_title' => 'Store Analytics Report',
			'summary' => $this->storefront_model->getAnalyticsSummary($storeId, $startDate, $endDate),
			'top_sources' => $this->storefront_model->getTopSources($storeId, $startDate, $endDate),
			'top_pages' => $this->storefront_model->getTopPages($storeId, $startDate, $endDate),
			'devices' => $this->storefront_model->getDeviceBreakdown($storeId, $startDate, $endDate),
			'search_terms' => $this->storefront_model->getSearchTerms($storeId, $startDate, $endDate),
			'customers' => $this->storefront_model->getCustomerVisits($storeId, $startDate, $endDate),
			'filter' => $filter,
			'range_label' => date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate)),
			'generated_at' => date('Y-m-d H:i:s')
		];
		$html = $this->load->view('online_store/analytics_pdf', $data, true);
		require_once FCPATH . 'vendor/autoload.php';
		$dompdf = new \Dompdf\Dompdf();
		$dompdf->loadHtml($html);
		$dompdf->setPaper('A4', 'landscape');
		$dompdf->render();
		$dompdf->stream('analytics-' . date('Ymd') . '.pdf', ['Attachment' => true]);
	}

	public function track_visit(){
		$storeId = (int)$this->input->post('store_id');
		if(!$storeId){
			echo json_encode(['status' => 'error']);
			return;
		}
		$settings = $this->storefront_model->getSettings($storeId);
		if(!$settings || $settings->store_status !== 'active'){
			echo json_encode(['status' => 'ignored']);
			return;
		}
		$needConsent = (int)($settings->require_tracking_consent ?? 1) === 1;
		$consented = !$needConsent || $this->input->post('consent') === '1';
		$pageUrlRaw = trim((string)$this->input->post('page_url'));
		$referrerRaw = trim((string)$this->input->post('referrer'));
		$pageParts = parse_url($pageUrlRaw) ?: [];
		$pageUrl = (string)($pageParts['path'] ?? '/');
		$referrerParts = $referrerRaw !== '' ? parse_url($referrerRaw) : false;
		$referrerHost = is_array($referrerParts) ? strtolower((string)($referrerParts['host'] ?? '')) : '';
		// Keep the referral source useful without retaining full URLs or query strings.
		$referrer = $referrerHost;
		$source = '';
		$pageHost = strtolower((string)($pageParts['host'] ?? ''));
		$queryParts = [];
		if(!empty($pageParts['query'])) parse_str($pageParts['query'], $queryParts);
		$campaignSource = trim((string)($queryParts['utm_source'] ?? ''));
		if($campaignSource !== ''){
			$campaignSource = preg_replace('/[^a-zA-Z0-9 _.-]/', '', $campaignSource);
			$source = substr($campaignSource, 0, 100);
		}
		elseif(!empty($queryParts['gclid']) || !empty($queryParts['gbraid']) || !empty($queryParts['wbraid'])) $source = 'Google Ads';
		elseif(!empty($queryParts['fbclid'])) $source = 'Meta Ads';
		elseif(!empty($queryParts['ttclid'])) $source = 'TikTok Ads';
		elseif($referrerHost !== '' && $referrerHost === $pageHost) $source = 'Internal';
		elseif(stripos($referrerHost, 'facebook.com') !== false || stripos($referrerHost, 'fb.com') !== false) $source = 'Facebook';
		elseif(stripos($referrerHost, 'instagram.com') !== false) $source = 'Instagram';
		elseif(stripos($referrerHost, 'twitter.com') !== false || stripos($referrerHost, 'x.com') !== false) $source = 'X/Twitter';
		elseif(stripos($referrerHost, 'google.') !== false) $source = 'Google';
		elseif(stripos($referrerHost, 'tiktok.com') !== false) $source = 'TikTok';
		elseif(stripos($referrerHost, 'youtube.com') !== false) $source = 'YouTube';
		elseif(stripos($referrerHost, 'whatsapp.com') !== false || stripos($referrerHost, 'wa.me') !== false) $source = 'WhatsApp';
		elseif(!empty($referrerHost)) $source = 'Other';
		else $source = 'Direct';

		// Extract search term from page URL or direct POST
		$searchTerm = trim($this->input->post('search_term'));
		if(empty($searchTerm) && !empty($pageParts['query'])){
			$searchTerm = trim((string)($queryParts['search'] ?? ''));
		}
		$userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
		if(preg_match('/bot|crawler|spider|facebookexternalhit|facebot|meta-external/i', $userAgent)){
			echo json_encode(['status' => 'ignored']);
			return;
		}
		$deviceType = strtolower(trim((string)$this->input->post('device_type', TRUE)));
		if(!in_array($deviceType, ['mobile', 'tablet', 'desktop'], true)){
			$clientHint = trim((string)($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? ''));
			if(stripos($userAgent, 'ipad') !== false || stripos($userAgent, 'tablet') !== false || (stripos($userAgent, 'android') !== false && stripos($userAgent, 'mobile') === false)) $deviceType = 'tablet';
			elseif($clientHint === '?1' || preg_match('/mobile|iphone|ipod|android/i', $userAgent)) $deviceType = 'mobile';
			else $deviceType = 'desktop';
		}
		// Non-consented first-party measurement is deliberately aggregate-only:
		// no session identifier, referrer, campaign tag, search term or full UA.
		if(!$consented){
			$source = 'Direct';
			$referrer = '';
			$searchTerm = '';
		}

		$this->storefront_model->trackVisit($storeId, [
			'page_url' => substr($pageUrl, 0, 500),
			'referrer' => substr($referrer, 0, 500),
			'user_agent' => 'device:' . ucfirst($deviceType),
			'ip_address' => null,
			'session_id' => $consented ? (session_id() ?: uniqid('sess_', true)) : null,
			'source' => $source,
			'source_is_campaign' => $consented && ($campaignSource !== '' || !empty($queryParts['gclid']) || !empty($queryParts['gbraid']) || !empty($queryParts['wbraid']) || !empty($queryParts['fbclid']) || !empty($queryParts['ttclid'])) ? 1 : 0,
			'search_term' => substr($searchTerm, 0, 255)
		]);
		echo json_encode(['status' => 'success']);
	}

	public function preview_store(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		$themeId = (int)$this->input->get('theme_id');
		$settings = $this->storefront_model->getSettings($storeId);
		if($themeId){
			$this->storefront_model->saveSettings($storeId, ['preview_mode' => 1, 'preview_theme_id' => $themeId]);
		} else {
			$this->storefront_model->saveSettings($storeId, ['preview_mode' => 0, 'preview_theme_id' => null]);
		}
		redirect(base_url('store/' . ($settings->store_slug ?? '')));
	}

	// ============== DOMAINS ==============

	public function domains(){
		if(!$this->_can_edit()){ echo "You Don't Have Enough Permission for this Operation!"; exit; }
		$storeId = get_current_store_id();
		$data = array_merge($this->data, [
			'page_title' => 'Domain Settings',
			'domains' => $this->storefront_model->getDomains($storeId),
			'settings' => $this->storefront_model->getSettings($storeId)
		]);
		$data['content'] = $this->load->view('online_store/domains', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_domain(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$domainId = (int)$this->input->post('domain_id');
		// Check custom domain limit on new domain
		if(!$domainId){
			$domain_used = get_custom_domain_usage();
			$domain_limit = get_subscription_limit('custom_domain_limit');
			if($domain_limit > 0 && $domain_used >= $domain_limit){
				echo json_encode(['status' => 'error', 'message' => 'Custom domain limit reached ('.$domain_used.'/'.$domain_limit.'). Contact admin to upgrade subscription.']);
				return;
			}
		}
		$type = $this->input->post('domain_type');
		if(!in_array($type, ['subdomain', 'custom'])) $type = 'custom';
		$value = $this->_normalize_domain($this->input->post('domain_value'));
		if(!$value){
			echo json_encode(['status' => 'error', 'message' => 'Enter a valid domain (e.g. shop.yourstore.com)']);
			return;
		}
		$platformHost = $this->_normalize_domain($this->input->server('HTTP_HOST'));
		if($value === $platformHost){
			echo json_encode(['status' => 'error', 'message' => 'You cannot use the platform\'s own domain.']);
			return;
		}
		// Prevent another store from claiming a domain that is already registered
		$existing = $this->db->where('domain_value', $value)->get('db_storefront_domains')->row();
		if($existing && (int)$existing->id !== $domainId){
			echo json_encode(['status' => 'error', 'message' => 'This domain is already registered to another store.']);
			return;
		}
		$instructions = trim((string)$this->input->post('dns_instructions'));
		if($instructions === ''){
			$instructions = $this->_domain_dns_instructions($value);
		}
		$data = [
			'domain_type' => $type,
			'domain_value' => $value,
			'dns_instructions' => $instructions
		];
		if($domainId){
			$this->storefront_model->saveDomain($data, $domainId);
		} else {
			$data['store_id'] = $storeId;
			$data['verification_status'] = 'pending';
			$data['connection_status'] = 'pending';
			$this->storefront_model->saveDomain($data);
		}
		echo json_encode(['status' => 'success', 'message' => 'Domain saved. Follow the DNS instructions, then click "Verify & Connect".']);
	}

	/**
	 * Normalize a domain value: lowercase, no scheme, path, port or trailing dot.
	 */
	private function _normalize_domain($value){
		$value = strtolower(trim((string)$value));
		$value = preg_replace('#^https?://#', '', $value);
		$value = preg_replace('#/.*$#', '', $value);
		$value = rtrim(preg_replace('/:\d+$/', '', $value), '.');
		if($value === '' || strpos($value, '.') === false) return '';
		if(!preg_match('/^[a-z0-9]([a-z0-9\-\.]*[a-z0-9])?$/', $value)) return '';
		return $value;
	}

	/**
	 * Auto-generated DNS instructions for a domain.
	 */
	private function _domain_dns_instructions($domain){
		$platformHost = $this->_normalize_domain($this->input->server('HTTP_HOST'));
		$serverIp = @gethostbyname($platformHost);
		$lines = [
			"Option A (recommended): create a CNAME record for {$domain} pointing to {$platformHost}.",
		];
		if($serverIp && $serverIp !== $platformHost){
			$lines[] = "Option B: create an A record for {$domain} pointing to {$serverIp}.";
		}
		$lines[] = "Then return to Online Store > Domains and click \"Verify & Connect\". DNS changes can take up to 24-48 hours (usually a few minutes).";
		return implode("\n", $lines);
	}

	/**
	 * Verify that a domain's DNS actually points to this server, then connect it.
	 */
	public function verify_domain(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$domainId = (int)$this->input->post('domain_id');
		$domain = $this->storefront_model->getDomain($domainId, $storeId);
		if(!$domain){
			echo json_encode(['status' => 'error', 'message' => 'Domain not found']);
			return;
		}
		$target = $domain->domain_value;
		$platformHost = $this->_normalize_domain($this->input->server('HTTP_HOST'));
		$serverIps = array_unique(array_filter([
			@gethostbyname($platformHost),
			isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : ''
		]));

		$ok = false;
		$found = [];

		$cnames = @dns_get_record($target, DNS_CNAME);
		if(is_array($cnames)) foreach($cnames as $r){
			if(empty($r['target'])) continue;
			$t = rtrim(strtolower($r['target']), '.');
			$found[] = 'CNAME → ' . $t;
			if($t === $platformHost || substr($t, -strlen('.'.$platformHost)) === '.'.$platformHost) $ok = true;
		}

		$ares = @dns_get_record($target, DNS_A);
		if(is_array($ares)) foreach($ares as $r){
			if(empty($r['ip'])) continue;
			$found[] = 'A → ' . $r['ip'];
			if(in_array($r['ip'], $serverIps)) $ok = true;
		}
		if(empty($found)){
			$ip = @gethostbyname($target);
			if($ip && $ip !== $target){
				$found[] = 'A → ' . $ip;
				if(in_array($ip, $serverIps)) $ok = true;
			}
		}

		// Proxy/CDN fallback (e.g. Cloudflare): DNS points at the proxy, not us.
		// If the domain already serves this app's robots.txt, it is routed here.
		if(!$ok && !empty($found)){
			$ctx = stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true, 'follow_location' => 0]]);
			$body = @file_get_contents('http://' . $target . '/robots.txt', false, $ctx);
			if(is_string($body) && strpos($body, 'Disallow: /online_store/') !== false){
				$ok = true;
				$found[] = 'routed via proxy';
			}
		}

		// Probe HTTPS (port 443) — SSL becomes usable once the host issues a cert
		$ssl = 'pending';
		$fp = @fsockopen('ssl://' . $target, 443, $errno, $errstr, 5);
		if($fp){ $ssl = 'active'; fclose($fp); }

		$update = ['ssl_status' => $ssl];
		if($ok){
			$update['verification_status'] = 'verified';
			$update['connection_status'] = 'connected';
			$update['verified_at'] = date('Y-m-d H:i:s');
			$this->db->where('id', $domainId)->update('db_storefront_domains', $update);
			$msg = 'Domain verified and connected — https://' . $target . ' now serves your store.';
			if($ssl !== 'active'){
				$msg .= ' Note: HTTPS is not active yet — ask your hosting provider to add this domain (parked/alias) and issue an SSL certificate (e.g. cPanel AutoSSL).';
			}
			echo json_encode(['status' => 'success', 'message' => $msg]);
		} else {
			$update['verification_status'] = 'failed';
			$this->db->where('id', $domainId)->update('db_storefront_domains', $update);
			$msg = 'DNS is not pointing to this server yet.';
			$msg .= $found ? ' Found: ' . implode(', ', $found) . '.' : ' No DNS records found for ' . $target . '.';
			$msg .= ' Expected: CNAME → ' . $platformHost . ($serverIps ? ' or A → ' . implode(' / ', $serverIps) : '') . '.';
			echo json_encode(['status' => 'error', 'message' => $msg]);
		}
	}

	/**
	 * Email the DNS setup instructions for a domain to a team member.
	 */
	public function send_domain_instructions(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$storeId = get_current_store_id();
		$domainId = (int)$this->input->post('domain_id');
		$domain = $this->storefront_model->getDomain($domainId, $storeId);
		if(!$domain){
			echo json_encode(['status' => 'error', 'message' => 'Domain not found']);
			return;
		}
		$email = trim((string)$this->input->post('email'));
		if(!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)){
			echo json_encode(['status' => 'error', 'message' => 'Enter a valid recipient email']);
			return;
		}
		$name = trim((string)$this->input->post('name'));

		$store = get_store_details($storeId);
		$settings = $this->storefront_model->getSettings($storeId);
		$storeName = $store->store_name ?? 'your store';
		$platformHost = $this->_normalize_domain($this->input->server('HTTP_HOST'));
		$serverIp = @gethostbyname($platformHost);
		$freeUrl = base_url('store/' . ($settings->store_slug ?? ''));

		$steps = [
			"Log in to the DNS / domain management panel for <strong>" . htmlspecialchars($domain->domain_value) . "</strong> (e.g. Cloudflare, GoDaddy, Namecheap, cPanel DNS Zone Editor).",
			"Create a <strong>CNAME</strong> record: <code>" . htmlspecialchars($domain->domain_value) . " → " . htmlspecialchars($platformHost) . "</code>"
				. ($serverIp && $serverIp !== $platformHost ? " &nbsp;<em>(or an <strong>A</strong> record pointing to " . htmlspecialchars($serverIp) . ")</em>" : ""),
			"If you also want <code>www." . htmlspecialchars($domain->domain_value) . "</code> to work, add the same record for the <code>www</code> host.",
			"Wait for DNS propagation — usually a few minutes, up to 24-48 hours.",
			"Tell the store admin to open <strong>Online Store → Domains</strong> in MartPoint and click <strong>Verify &amp; Connect</strong>.",
			"For HTTPS: the domain must also be added on the hosting account that runs MartPoint (e.g. cPanel → Parked/Alias domain) so an SSL certificate can be issued (AutoSSL). Until then the store may load on http:// only."
		];
		$stepsText = [
			"1. Log in to the DNS / domain management panel for {$domain->domain_value} (e.g. Cloudflare, GoDaddy, Namecheap, cPanel DNS Zone Editor).",
			"2. Create a CNAME record: {$domain->domain_value} -> {$platformHost}" . ($serverIp && $serverIp !== $platformHost ? " (or an A record pointing to {$serverIp})" : ""),
			"3. If you also want www.{$domain->domain_value} to work, add the same record for the www host.",
			"4. Wait for DNS propagation — usually a few minutes, up to 24-48 hours.",
			"5. Tell the store admin to open Online Store > Domains in MartPoint and click \"Verify & Connect\".",
			"6. For HTTPS: the domain must also be added on the hosting account that runs MartPoint (e.g. cPanel > Parked/Alias domain) so an SSL certificate can be issued (AutoSSL). Until then the store may load on http:// only."
		];

		$subject = 'DNS setup instructions for ' . $domain->domain_value . ' — ' . $storeName;
		$html = '<div style="font-family:Inter,system-ui,sans-serif;max-width:640px;margin:0 auto;padding:32px;color:#0F172A;">';
		$html .= '<h2 style="margin-top:0;">Connect ' . htmlspecialchars($domain->domain_value) . ' to ' . htmlspecialchars($storeName) . '</h2>';
		if($name) $html .= '<p>Hi ' . htmlspecialchars($name) . ',</p>';
		$html .= '<p>Please point the domain below to our online store. Here are the steps:</p>';
		$html .= '<ol style="line-height:1.9;padding-left:20px;">';
		foreach($steps as $s){ $html .= '<li>' . $s . '</li>'; }
		$html .= '</ol>';
		$html .= '<div style="background:#F1F5F9;border:1px solid #E2E8F0;border-radius:10px;padding:14px 18px;font-size:14px;">';
		$html .= '<strong>Platform host:</strong> ' . htmlspecialchars($platformHost) . '<br>';
		if($serverIp && $serverIp !== $platformHost) $html .= '<strong>Server IP:</strong> ' . htmlspecialchars($serverIp) . '<br>';
		$html .= '<strong>Current store URL:</strong> <a href="' . $freeUrl . '">' . $freeUrl . '</a>';
		$html .= '</div>';
		$html .= '<p style="margin-top:24px;font-size:13px;color:#64748B;">Sent from ' . htmlspecialchars($storeName) . ' via MartPoint.</p>';
		$html .= '</div>';
		$text = "Connect {$domain->domain_value} to {$storeName}\n\n" . implode("\n", $stepsText)
			. "\n\nPlatform host: {$platformHost}"
			. ($serverIp && $serverIp !== $platformHost ? "\nServer IP: {$serverIp}" : '')
			. "\nCurrent store URL: {$freeUrl}\n";

		try {
			$this->load->model('email_service');
			$this->email_service->setStoreId($storeId);
			$res = $this->email_service->sendRaw($email, $subject, $html, $text, [
				'template_key' => 'domain_instructions',
				'related_module' => 'storefront',
				'related_record_id' => $domainId
			]);
			if($res['success']){
				echo json_encode(['status' => 'success', 'message' => 'Instructions sent to ' . $email]);
			} else {
				echo json_encode(['status' => 'error', 'message' => 'Could not send email: ' . $res['message'] . ' Configure one under Email Settings.']);
			}
		} catch (Throwable $e) {
			echo json_encode(['status' => 'error', 'message' => 'Email failed: ' . $e->getMessage()]);
		}
	}

	public function update_domain_status(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$domainId = (int)$this->input->post('domain_id');
		$status = $this->input->post('connection_status');
		$this->db->where('id', $domainId)->update('db_storefront_domains', [
			'connection_status' => $status,
			'verification_status' => $status === 'connected' ? 'verified' : 'pending',
			'verified_at' => $status === 'connected' ? date('Y-m-d H:i:s') : null
		]);
		echo json_encode(['status' => 'success', 'message' => 'Status updated']);
	}

	public function delete_domain($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']);
			return;
		}
		$this->storefront_model->deleteDomain($id);
		echo json_encode(['status' => 'success', 'message' => 'Domain deleted']);
	}

	// ============== STOREFRONT BRANDS ==============

	public function brands(){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); exit; }
		$storeId = get_current_store_id();
		$data = array_merge($this->data, [
			'page_title' => 'Storefront Brands',
			'brands' => $this->storefront_model->getStorefrontBrands($storeId, false)
		]);
		$data['content'] = $this->load->view('online_store/brands', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_brand(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$storeId = get_current_store_id();
			$id = (int)$this->input->post('brand_id');
			$brandData = [
				'store_id' => $storeId,
				'brand_name' => trim($this->input->post('brand_name')),
				'brand_url' => trim($this->input->post('brand_url')),
				'is_enabled' => $this->input->post('is_enabled') ? 1 : 0,
				'sort_order' => (int)$this->input->post('sort_order')
			];
			if(!empty($_FILES['brand_logo']['name'])){
				$media_check = check_media_storage_limit();
				if($media_check !== true){
					echo json_encode(['status' => 'error', 'message' => $media_check]);
					return;
				}
				$config['upload_path'] = './uploads/storefront/';
				$config['allowed_types'] = 'jpg|jpeg|png|webp|avif|svg';
				$config['max_size'] = 2048;
				if(!is_dir($config['upload_path'])) mkdir($config['upload_path'], 0777, true);
				$this->load->library('upload', $config);
				if($this->upload->do_upload('brand_logo')){
					$uploadData = $this->upload->data();
					$brandData['brand_logo'] = 'uploads/storefront/' . $uploadData['file_name'];
				}
			}
			$result = $this->storefront_model->saveStorefrontBrand($brandData, $id ?: null);
			if($result === false){
				$err = $this->db->error();
				echo json_encode(['status' => 'error', 'message' => 'Failed to save brand. ' . ($err['message'] ?? '')]);
			} else {
				echo json_encode(['status' => 'success', 'message' => 'Brand saved']);
			}
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	public function delete_brand($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$this->storefront_model->deleteStorefrontBrand($id);
			echo json_encode(['status' => 'success', 'message' => 'Brand deleted']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	// ============== STOREFRONT TESTIMONIALS ==============

	public function testimonials(){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); exit; }
		$storeId = get_current_store_id();
		$this->load->model('Reviews_model', 'product_reviews_model');
		$data = array_merge($this->data, [
			'page_title' => 'Storefront Testimonials',
			'testimonials' => $this->storefront_model->getStorefrontTestimonials($storeId, false),
			'product_reviews' => $this->db->table_exists('db_product_reviews')
				? $this->product_reviews_model->listForModeration($storeId, null, 500, 0) : []
		]);
		$data['content'] = $this->load->view('online_store/testimonials', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function moderate_product_review($id = 0){
		$this->output->set_content_type('application/json');
		if(!$this->_can_edit()){
			$this->output->set_status_header(403)->set_output(json_encode(['status'=>'error','message'=>'Access denied']));
			return;
		}
		$decision = trim((string)$this->input->post('decision', TRUE));
		if(!in_array($decision, ['approve','reject'], true)){
			$this->output->set_output(json_encode(['status'=>'error','message'=>'Choose approve or reject.']));
			return;
		}
		$this->load->model('Reviews_model', 'product_reviews_model');
		$saved = $this->product_reviews_model->moderate((int)$id, (int)get_current_store_id(), $decision,
			(int)get_current_user_id());
		$this->output->set_output(json_encode($saved
			? ['status'=>'success','message'=>$decision === 'approve' ? 'Review approved and now visible on its product page.' : 'Review rejected and hidden from the storefront.']
			: ['status'=>'error','message'=>'Review could not be updated. Refresh and try again.']));
	}

	public function save_testimonial(){
		header('Content-Type: application/json');
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$storeId = get_current_store_id();
			$id = (int)$this->input->post('testimonial_id');
			$tData = [
				'store_id' => $storeId,
				'customer_name' => trim($this->input->post('customer_name')),
				'testimonial_text' => trim($this->input->post('testimonial_text')),
				'rating' => min(5, max(1, (int)$this->input->post('rating'))),
				'is_enabled' => $this->input->post('is_enabled') ? 1 : 0,
				'sort_order' => (int)$this->input->post('sort_order')
			];
			if(!empty($_FILES['customer_photo']['name'])){
				$media_check = check_media_storage_limit();
				if($media_check !== true){
					echo json_encode(['status' => 'error', 'message' => $media_check]);
					return;
				}
				$config['upload_path'] = './uploads/storefront/';
				$config['allowed_types'] = 'jpg|jpeg|png|webp|avif';
				$config['max_size'] = 2048;
				if(!is_dir($config['upload_path'])) mkdir($config['upload_path'], 0777, true);
				$this->load->library('upload', $config);
				if($this->upload->do_upload('customer_photo')){
					$uploadData = $this->upload->data();
					$tData['customer_photo'] = 'uploads/storefront/' . $uploadData['file_name'];
				}
			}
			$result = $this->storefront_model->saveStorefrontTestimonial($tData, $id ?: null);
			if($result === false){
				$err = $this->db->error();
				echo json_encode(['status' => 'error', 'message' => 'Failed to save testimonial. ' . ($err['message'] ?? '')]);
			} else {
				echo json_encode(['status' => 'success', 'message' => 'Testimonial saved']);
			}
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	public function delete_testimonial($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$this->storefront_model->deleteStorefrontTestimonial($id);
			echo json_encode(['status' => 'success', 'message' => 'Testimonial deleted']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	// ============== STOREFRONT INSTAGRAM ==============

	public function instagram(){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); exit; }
		$storeId = get_current_store_id();
		$data = array_merge($this->data, [
			'page_title' => 'Instagram Gallery',
			'posts' => $this->storefront_model->getStorefrontInstagram($storeId, false)
		]);
		$data['content'] = $this->load->view('online_store/instagram', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_instagram(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$storeId = get_current_store_id();
			$id = (int)$this->input->post('post_id');
			$igData = [
				'store_id' => $storeId,
				'caption' => trim($this->input->post('caption')),
				'link_url' => trim($this->input->post('link_url')),
				'is_enabled' => $this->input->post('is_enabled') ? 1 : 0,
				'sort_order' => (int)$this->input->post('sort_order')
			];
			if(!empty($_FILES['post_image']['name'])){
				$media_check = check_media_storage_limit();
				if($media_check !== true){
					echo json_encode(['status' => 'error', 'message' => $media_check]);
					return;
				}
				$config['upload_path'] = './uploads/storefront/';
				$config['allowed_types'] = 'jpg|jpeg|png|webp|avif';
				$config['max_size'] = 2048;
				if(!is_dir($config['upload_path'])) mkdir($config['upload_path'], 0777, true);
				$this->load->library('upload', $config);
				if($this->upload->do_upload('post_image')){
					$uploadData = $this->upload->data();
					$igData['image_url'] = 'uploads/storefront/' . $uploadData['file_name'];
				}
			} else if(!$id){
				echo json_encode(['status' => 'error', 'message' => 'Image is required']); return;
			}
			$result = $this->storefront_model->saveStorefrontInstagram($igData, $id ?: null);
			if($result === false){
				$err = $this->db->error();
				echo json_encode(['status' => 'error', 'message' => 'Failed to save post. ' . ($err['message'] ?? '')]);
			} else {
				echo json_encode(['status' => 'success', 'message' => 'Post saved']);
			}
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	public function delete_instagram($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$this->storefront_model->deleteStorefrontInstagram($id);
			echo json_encode(['status' => 'success', 'message' => 'Post deleted']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	// ============== STOREFRONT FAQS ==============

	public function faqs(){
		if(!$this->_can_edit()){ $this->show_access_denied_page(); exit; }
		$storeId = get_current_store_id();
		$data = array_merge($this->data, [
			'page_title' => 'Storefront FAQs',
			'faqs' => $this->storefront_model->getStorefrontFaqs($storeId, false)
		]);
		$data['content'] = $this->load->view('online_store/faqs', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function save_faq(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$storeId = get_current_store_id();
			$id = (int)$this->input->post('faq_id');
			$question = trim((string)$this->input->post('question'));
			$answer = trim((string)$this->input->post('answer'));
			if($question === '' || trim(strip_tags($answer)) === ''){
				echo json_encode(['status' => 'error', 'message' => 'Enter a question and an answer before saving']);
				return;
			}
			if($id && !$this->db->where('id', $id)->where('store_id', $storeId)->get('db_storefront_faqs')->row()){
				echo json_encode(['status' => 'error', 'message' => 'FAQ not found for this store']);
				return;
			}
			$faqData = [
				'store_id' => $storeId,
				'question' => $question,
				'answer' => $answer,
				'is_enabled' => $this->input->post('is_enabled') ? 1 : 0,
				'sort_order' => (int)$this->input->post('sort_order')
			];
			$result = $this->storefront_model->saveStorefrontFaq($faqData, $id ?: null);
			if($result === false){
				$err = $this->db->error();
				echo json_encode(['status' => 'error', 'message' => 'Failed to save FAQ. ' . ($err['message'] ?? '')]);
			} else {
				echo json_encode(['status' => 'success', 'message' => 'FAQ saved']);
			}
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	public function delete_faq($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			if(!$this->db->where('id', (int)$id)->where('store_id', get_current_store_id())->get('db_storefront_faqs')->row()){
				echo json_encode(['status' => 'error', 'message' => 'FAQ not found for this store']);
				return;
			}
			$this->storefront_model->deleteStorefrontFaq((int)$id);
			echo json_encode(['status' => 'success', 'message' => 'FAQ deleted']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	// ============== NEWSLETTER SUBSCRIBERS ==============

	public function subscribers(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); exit; }
		$storeId = get_current_store_id();
		$search = trim($this->input->get('search', TRUE) ?: '');
		$data = array_merge($this->data, [
			'page_title' => 'Newsletter Subscribers',
			'subscribers' => $this->storefront_model->getNewsletterSubscribers($storeId, $search),
			'total_subscribers' => $this->storefront_model->countNewsletterSubscribers($storeId),
			'search' => $search
		]);
		$data['content'] = $this->load->view('online_store/subscribers', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function export_subscribers(){
		if(!$this->_can_view()){ $this->show_access_denied_page(); return; }
		$storeId = get_current_store_id();
		$rows = $this->storefront_model->getNewsletterSubscribers($storeId);
		$store = get_store_details($storeId);
		$filename = 'newsletter-subscribers-' . preg_replace('/[^a-z0-9]+/i', '-', strtolower($store->store_name ?? 'store')) . '-' . date('Ymd') . '.csv';

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		$out = fopen('php://output', 'w');
		fputcsv($out, ['Email', 'Source', 'Subscribed At', 'IP Address']);
		foreach($rows as $r){
			fputcsv($out, [$r->email, $r->source, $r->created_at, $r->ip_address]);
		}
		fclose($out);
		exit;
	}

	public function delete_subscriber($id = 0){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$this->storefront_model->deleteNewsletterSubscriber($id, get_current_store_id());
			echo json_encode(['status' => 'success', 'message' => 'Subscriber removed']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	// ============== INSTAGRAM SYNC ==============

	public function fetch_instagram(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$storeId = get_current_store_id();
			$settings = $this->storefront_model->getSettings($storeId);
			$token = trim($settings->instagram_access_token ?? '');
			if(!$token){
				echo json_encode(['status' => 'error', 'message' => 'Instagram access token not configured. Add it in Settings.']); return;
			}
			$url = 'https://graph.instagram.com/me/media?fields=id,caption,media_url,permalink,thumbnail_url&access_token='.urlencode($token).'&limit=10';
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 15);
			$response = curl_exec($ch);
			$err = curl_error($ch);
			curl_close($ch);
			if($err){
				echo json_encode(['status' => 'error', 'message' => 'Connection error: '.$err]); return;
			}
			$data = json_decode($response, true);
			if(!empty($data['error'])){
				echo json_encode(['status' => 'error', 'message' => 'Instagram API error: '.($data['error']['message'] ?? 'Unknown')]); return;
			}
			$posts = $data['data'] ?? [];
			if(empty($posts)){
				echo json_encode(['status' => 'error', 'message' => 'No posts found. Check your access token.']); return;
			}
			// Clear existing auto-fetched posts (optional: keep manual ones)
			$this->db->where('store_id', $storeId)->delete('db_storefront_instagram');
			$count = 0;
			foreach($posts as $p){
				$imageUrl = $p['thumbnail_url'] ?? $p['media_url'] ?? '';
				if(!$imageUrl) continue;
				$this->storefront_model->saveStorefrontInstagram([
					'store_id' => $storeId,
					'image_url' => $imageUrl,
					'caption' => $p['caption'] ?? '',
					'link_url' => $p['permalink'] ?? '',
					'is_enabled' => 1,
					'sort_order' => $count
				]);
				$count++;
			}
			echo json_encode(['status' => 'success', 'message' => $count.' Instagram posts fetched and saved.']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}

	// ============== MESSAGING INBOX (WhatsApp / Instagram / Messenger) ==============

	public function messaging(){
        if(!$this->_can_view_orders()){$this->show_access_denied_page();return;}$channel=$this->input->get('channel');$workspace=in_array($channel,array('instagram','messenger'),true)?'socials':'whatsapp';$q=array('section'=>'inbox');if($workspace==='socials')$q['inbox_channel']=$channel;if($this->input->get('screen')==='mobile' || is_mobile())$q['screen']='mobile';redirect('communications/channel/'.$workspace.'?'.http_build_query($q));
    }
    public function messaging_conversation($conversationId=0){
        if(!$this->_can_view_orders()){$this->show_access_denied_page();return;}redirect('communications/conversation/'.(int)$conversationId.(($this->input->get('screen')==='mobile' || is_mobile())?'?screen=mobile':''));
    }
    public function messaging_send(){
        if($this->input->method()!=='post' || !$this->_can_edit_orders()){echo json_encode(array('status'=>'error','message'=>'Reply permission is required.'));return;}
        $this->load->model('communication_inbox_model');$store=get_current_store_id();$id=(int)$this->input->post('conversation_id');$c=$this->communication_inbox_model->conversation($store,$id);if(!$c){echo json_encode(array('status'=>'error','message'=>'Conversation not found.'));return;}
        try{$r=$this->communication_inbox_model->reply($store,$id,$c['channel'],(string)$this->input->post('text'),(string)$this->input->post('request_key'));echo json_encode(array('status'=>!empty($r['success'])?'success':'error','message'=>$r['message']));}catch(Throwable $e){echo json_encode(array('status'=>'error','message'=>'Open this conversation in Communications to send your reply.'));}
    }

	// ============== GOOGLE MY BUSINESS SYNC ==============

	public function fetch_gmb_reviews(){
		if(!$this->_can_edit()){
			echo json_encode(['status' => 'error', 'message' => 'Access denied']); return;
		}
		try{
			$storeId = get_current_store_id();
			$settings = $this->storefront_model->getSettings($storeId);
			$apiKey = trim($settings->google_places_api_key ?? '');
			$placeId = trim($settings->gmb_place_id ?? '');
			if(!$apiKey || !$placeId){
				echo json_encode(['status' => 'error', 'message' => 'Google Places API Key and GMB Place ID are required. Add them in Settings.']); return;
			}
			$url = 'https://maps.googleapis.com/maps/api/place/details/json?place_id='.urlencode($placeId).'&fields=reviews&key='.urlencode($apiKey);
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 15);
			$response = curl_exec($ch);
			$err = curl_error($ch);
			curl_close($ch);
			if($err){
				echo json_encode(['status' => 'error', 'message' => 'Connection error: '.$err]); return;
			}
			$data = json_decode($response, true);
			if(!empty($data['error_message'])){
				echo json_encode(['status' => 'error', 'message' => 'Google API error: '.$data['error_message']]); return;
			}
			$reviews = $data['result']['reviews'] ?? [];
			if(empty($reviews)){
				echo json_encode(['status' => 'error', 'message' => 'No reviews found for this Place ID.']); return;
			}
			$count = 0;
			foreach($reviews as $r){
				$this->storefront_model->saveStorefrontTestimonial([
					'store_id' => $storeId,
					'customer_name' => $r['author_name'] ?? 'Google User',
					'testimonial_text' => $r['text'] ?? '',
					'rating' => min(5, max(1, (int)($r['rating'] ?? 5))),
					'is_enabled' => 1,
					'sort_order' => $count
				]);
				$count++;
			}
			// Mark testimonial source as GMB
			$this->storefront_model->saveSettings($storeId, ['testimonial_source' => 'gmb']);
			echo json_encode(['status' => 'success', 'message' => $count.' Google reviews imported.']);
		} catch(Exception $e){
			echo json_encode(['status' => 'error', 'message' => 'Error: '.$e->getMessage()]);
		}
	}
}
