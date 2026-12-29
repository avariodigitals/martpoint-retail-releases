<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Purchase_model extends CI_Model {
	//Datatable start
	var $table = 'db_purchase as a';
	var $column_order = array( 
								'a.id',
								'a.purchase_date',
								'a.purchase_code',
								'a.purchase_status',
								'a.reference_no',
								'b.supplier_name',
								'a.grand_total',
								'a.paid_amount',
								'a.payment_status',
								'a.created_by',
								'a.return_bit',
								'a.store_id'
								); //set column field database for datatable orderable
	var $column_search = array( 
								'a.id',
								'a.purchase_date',
								'a.purchase_code',
								'a.purchase_status',
								'a.reference_no',
								'b.supplier_name',
								'a.grand_total',
								'a.paid_amount',
								'a.payment_status',
								'a.created_by',
								'a.return_bit',
								'a.store_id'
								); //set column field database for datatable searchable 
	var $order = array('a.id' => 'desc'); // default order 
	private $pharmacy_store_cache = array();

	public function __construct()
	{
		parent::__construct();
	}

	private function _is_pharmacy_store($store_id = null)
	{
		$store_id = (int)($store_id ?: get_current_store_id());
		if (array_key_exists($store_id, $this->pharmacy_store_cache)) {
			return $this->pharmacy_store_cache[$store_id];
		}

		// Do not call mp_get_store_profile() here. It uses the shared query builder,
		// and this method is also called while a purchase query is being built.
		// A direct query keeps the active purchase builder untouched.
		$industry = '';
		$profile_tables = array('db_store_industry_settings', 'db_store_business_profile');
		foreach ($profile_tables as $table) {
			if (!$this->db->table_exists($table)) continue;
			$query = $this->db->query(
				"SELECT industry_type FROM {$table} WHERE store_id = ? LIMIT 1",
				array($store_id)
			);
			if ($query && $query->num_rows()) {
				$row = $query->row();
				$industry = strtolower(trim((string)($row->industry_type ?? '')));
				if ($industry !== '') break;
			}
		}

		if ($industry === '' && $this->db->table_exists('db_store') && $this->db->field_exists('industry_type', 'db_store')) {
			$query = $this->db->query(
				"SELECT industry_type FROM db_store WHERE id = ? LIMIT 1",
				array($store_id)
			);
			if ($query && $query->num_rows()) {
				$row = $query->row();
				$industry = strtolower(trim((string)($row->industry_type ?? '')));
			}
		}

		$this->pharmacy_store_cache[$store_id] = in_array($industry, array('pharmacy', 'medical_store', 'healthcare'), true);
		return $this->pharmacy_store_cache[$store_id];
	}

	private function _pharmacy_category_names()
	{
		return array(
			'Prescription Drugs', 'Over-the-Counter', 'Medical Supplies',
			'Vitamins & Supplements', 'Dermatology', 'Skincare',
			'Analgesics & Pain Relief', 'Antibiotics', 'Cold, Flu & Allergy',
			'Digestive Health', 'First Aid & Wound Care', 'Mother & Baby',
			'Personal Care & Hygiene', 'Medical Devices',
		);
	}

	private function _resolve_purchase_tax($tax_id, $store_id = null)
	{
		$store_id = (int)($store_id ?: get_current_store_id());
		$tax_id = (int)$tax_id;
		if ($tax_id > 0) {
			$row = $this->db->where('id', $tax_id)
				->where('store_id', $store_id)
				->where('status', 1)
				->get('db_tax')->row();
			if ($row) return $row;
		}

		$this->db->where('store_id', $store_id)->where('status', 1);
		if ($this->db->field_exists('is_default', 'db_tax')) {
			$this->db->order_by('is_default', 'desc');
		}
		return $this->db->order_by('id', 'asc')->get('db_tax')->row();
	}

	private function _purchase_tax_amount($amount, $tax_rate, $tax_type)
	{
		$amount = (float)$amount;
		$tax_rate = (float)$tax_rate;
		if ($amount <= 0 || $tax_rate <= 0) return 0;
		if ($tax_type === 'Inclusive') {
			return round($amount - ($amount / (1 + ($tax_rate / 100))), 2);
		}
		return round(($amount * $tax_rate) / 100, 2);
	}

	private function _pharmacy_purchase_scope_sql($alias = 'a')
	{
		$allowed = array_map(array($this->db, 'escape'), $this->_pharmacy_category_names());
		$allowed_sql = implode(',', $allowed);
		return "EXISTS (
			SELECT 1
			FROM db_purchaseitems pi_pharmacy
			INNER JOIN db_items item_pharmacy ON item_pharmacy.id = pi_pharmacy.item_id
			INNER JOIN db_category category_pharmacy ON category_pharmacy.id = item_pharmacy.category_id
			WHERE pi_pharmacy.purchase_id = {$alias}.id
			  AND item_pharmacy.store_id = {$alias}.store_id
			  AND item_pharmacy.status = 1
			  AND category_pharmacy.store_id = {$alias}.store_id
			  AND category_pharmacy.status = 1
			  AND category_pharmacy.category_name IN ({$allowed_sql})
		)
		AND NOT EXISTS (
			SELECT 1
			FROM db_purchaseitems pi_non_pharmacy
			LEFT JOIN db_items item_non_pharmacy ON item_non_pharmacy.id = pi_non_pharmacy.item_id
			LEFT JOIN db_category category_non_pharmacy ON category_non_pharmacy.id = item_non_pharmacy.category_id
			WHERE pi_non_pharmacy.purchase_id = {$alias}.id
			  AND (
				item_non_pharmacy.id IS NULL
				OR item_non_pharmacy.store_id <> {$alias}.store_id
				OR item_non_pharmacy.status <> 1
				OR category_non_pharmacy.id IS NULL
				OR category_non_pharmacy.store_id <> {$alias}.store_id
				OR category_non_pharmacy.status <> 1
				OR category_non_pharmacy.category_name NOT IN ({$allowed_sql})
			  )
		)";
	}

	private function _apply_purchase_industry_scope($alias = 'a', $store_id = null)
	{
		if ($this->_is_pharmacy_store($store_id)) {
			$this->db->where($this->_pharmacy_purchase_scope_sql($alias), null, false);
			$this->db->where($alias.'.status', 1);
		}
	}

	private function _apply_purchase_user_scope($alias = 'a')
	{
		if (!is_admin() && $this->session->userdata('role_id') != '2' && !permissions('show_all_users_purchase_invoices')) {
			$this->db->where('upper('.$alias.'.created_by)', strtoupper($this->session->userdata('inv_username')), false);
		}
	}

	public function is_visible_for_current_industry($purchase_id, $store_id = null)
	{
		$store_id = (int)($store_id ?: get_current_store_id());
		$this->db->from('db_purchase as a')
			->where('a.id', (int)$purchase_id)
			->where('a.store_id', $store_id);
		if ($this->_is_pharmacy_store($store_id)) {
			$this->db->where($this->_pharmacy_purchase_scope_sql('a'), null, false)
				->where('a.status', 1);
		}
		return $this->db->count_all_results() > 0;
	}

	public function get_purchase_summary($store_id = null)
	{
		$store_id = (int)($store_id ?: get_current_store_id());
		$summary = array('total' => 0, 'value' => 0, 'paid' => 0, 'due' => 0);

		$this->db->select('COUNT(*) AS total')->from('db_purchase as a')->where('a.store_id', $store_id);
		$this->_apply_purchase_user_scope('a');
		$this->_apply_purchase_industry_scope('a', $store_id);
		$row = $this->db->get()->row();
		$summary['total'] = (int)($row->total ?? 0);

		$this->db->select('COALESCE(SUM(a.grand_total),0) AS total')->from('db_purchase as a')
			->where('a.store_id', $store_id)->where_in('a.purchase_status', array('Received', 'Partially Received'));
		$this->_apply_purchase_user_scope('a');
		$this->_apply_purchase_industry_scope('a', $store_id);
		$row = $this->db->get()->row();
		$summary['value'] = (float)($row->total ?? 0);

		$this->db->select('COALESCE(SUM(a.paid_amount),0) AS total')->from('db_purchase as a')->where('a.store_id', $store_id);
		$this->_apply_purchase_user_scope('a');
		$this->_apply_purchase_industry_scope('a', $store_id);
		$row = $this->db->get()->row();
		$summary['paid'] = (float)($row->total ?? 0);

		if ($this->db->table_exists('db_suppliers')) {
			$this->db->select('COALESCE(SUM(s.purchase_due),0) AS total')->from('db_suppliers s')
				->where('s.store_id', $store_id);
			if ($this->db->field_exists('status', 'db_suppliers')) $this->db->where('s.status', 1);
			$row = $this->db->get()->row();
			$summary['due'] = (float)($row->total ?? 0);
		}

		return $summary;
	}

	public function is_item_allowed_for_current_industry($item_id, $store_id = null)
	{
		$store_id = (int)($store_id ?: get_current_store_id());
		$this->db->from('db_items i')->where('i.id', (int)$item_id)->where('i.store_id', $store_id)->where('i.status', 1);
		if ($this->_is_pharmacy_store($store_id)) {
			$this->db->join('db_category c', 'c.id = i.category_id AND c.store_id = i.store_id', 'inner')
				->where('c.status', 1)->where_in('c.category_name', $this->_pharmacy_category_names());
		}
		return $this->db->count_all_results() > 0;
	}

	/** Remove previously received batch quantities before purchase lines are replaced. */
	private function _reverse_purchase_batch_receipts($purchase_id, $warehouse_id)
	{
		if (!$this->db->table_exists('db_item_barcodes') || !$this->db->field_exists('received_qty', 'db_purchaseitems')) return true;
		$lines = $this->db->where('purchase_id', (int)$purchase_id)->get('db_purchaseitems')->result();
		foreach ($lines as $line) {
			// Serialised stock is one physical unit per barcode row. It may be
			// removed while editing a receipt only while every linked unit remains
			// available; sold/quarantined units must not silently disappear.
			if ($this->db->field_exists('purchaseitems_id','db_item_barcodes')) {
				$units = $this->db->where('purchaseitems_id',(int)$line->id)->get('db_item_barcodes')->result();
				foreach ($units as $unit) {
					if ((int)$unit->status !== 1) return false;
				}
				if (!empty($units)) {
					$this->db->where('purchaseitems_id',(int)$line->id)->delete('db_item_barcodes');
					continue;
				}
			}
			$received = (float)($line->received_qty ?? 0);
			$factor = (float)($line->conversion_factor ?? 1);
			if ($factor <= 0) $factor = 1;
			$receivedBaseQty = $received * $factor;
			if ($receivedBaseQty <= 0 || (empty($line->barcode) && empty($line->batch_lot) && empty($line->expire_date))) continue;

			$this->db->where('item_id', (int)$line->item_id);
			if (!empty($line->barcode)) $this->db->where('barcode', $line->barcode);
			if (!empty($line->batch_lot)) $this->db->where('batch_lot', $line->batch_lot);
			if (!empty($line->expire_date)) $this->db->where('expire_date', $line->expire_date);
			else $this->db->where('expire_date IS NULL', null, false);
			if ($this->db->field_exists('warehouse_id', 'db_item_barcodes')) $this->db->where('warehouse_id', (int)$warehouse_id);
			$batch = $this->db->order_by('id', 'ASC')->get('db_item_barcodes')->row();
			// Old receipts may not have a batch row; do not invent one while editing.
			if (!$batch) continue;
			$removed = $this->db->query(
				'UPDATE db_item_barcodes SET status = IF(qty - ? <= 0.00001, 0, 1), qty = qty - ? WHERE id = ? AND qty >= ?',
				[$receivedBaseQty, $receivedBaseQty, (int)$batch->id, $receivedBaseQty]
			);
			if (!$removed || $this->db->affected_rows() !== 1) return false;
		}
		return true;
	}

	private function _posted_pharmacy_items_are_valid($rowcount, $store_id)
	{
		if (!$this->_is_pharmacy_store($store_id)) return true;
		for ($i = 1; $i <= (int)$rowcount; $i++) {
			$item_id = (int)($_REQUEST['tr_item_id_'.$i] ?? 0);
			if ($item_id && !$this->is_item_allowed_for_current_industry($item_id, $store_id)) return false;
		}
		return true;
	}

	private function _get_datatables_query()
	{
		$this->db->select($this->column_order);
		$this->db->from($this->table);
		$this->db->join('db_suppliers as b','b.id=a.supplier_id','left');
		
		/*If warehouse selected*/
		$warehouse_id = $this->input->post('warehouse_id');
		if(!empty($warehouse_id)){
			$this->db->join('db_warehouse as w','w.id='.$warehouse_id,'left');
			$this->db->where('a.warehouse_id',$warehouse_id);
		}

		//if not admin
	    /*if(!is_admin()){*/
	      $this->db->where("a.store_id",get_current_store_id());
	    /*}*/
		$this->_apply_purchase_industry_scope('a');
		$this->_apply_purchase_user_scope('a');
		$i = 0;
	
		foreach ($this->column_search as $item) // loop column 
		{
			if(isset($_POST['search']['value']) && !empty($_POST['search']['value'])) // if datatable send POST for search
			{
				
				

				if($i===0) // first loop
				{
					$this->db->group_start(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.

					$this->db->like($item, $_POST['search']['value']);

				}
				else
				{
					$this->db->or_like($item, $_POST['search']['value']);
				}

				


				if(count($this->column_search) - 1 == $i) //last loop
					$this->db->group_end(); //close bracket
			}
			$i++;
		}
		
		if(isset($_POST['order']) && isset($_POST['order']['0']['column']) && isset($_POST['order']['0']['dir'])) // here order processing
		{
			$this->db->order_by($this->column_order[$_POST['order']['0']['column']], $_POST['order']['0']['dir']);
		} 
		else if(isset($this->order))
		{
			$order = $this->order;
			$this->db->order_by(key($order), $order[key($order)]);
		}
	}

	function get_datatables()
	{
		$this->_get_datatables_query();
		if(isset($_POST['length']) && $_POST['length'] != -1)
		$this->db->limit($_POST['length'], $_POST['start']);
		$query = $this->db->get();
		return $query->result();
	}

	function count_filtered()
	{
		$this->_get_datatables_query();
		$query = $this->db->get();
		return $query->num_rows();
	}

	public function count_all()
	{
		$this->db->from($this->table)->where('a.store_id', get_current_store_id());
		$this->_apply_purchase_industry_scope('a');
		$this->_apply_purchase_user_scope('a');
		return $this->db->count_all_results();
	}
	//Datatable end

	public function xss_html_filter($input){
		return $this->security->xss_clean(html_escape($input));
	}

	//Save Cutomers
	public function verify_save_and_update(){
		try {
			$CUR_DATE = date("Y-m-d");
			$CUR_TIME = date("H:i:s");
			$CUR_USERNAME = $this->session->userdata('username');
			$SYSTEM_IP = $this->input->ip_address();
			$SYSTEM_NAME = gethostname();

			$command = $this->input->post_get('command', TRUE);
		$pur_date = $this->input->post('pur_date', TRUE);
		$reference_no = $this->input->post('reference_no', TRUE);
		$purchase_status = $this->input->post('purchase_status', TRUE);
		$supplier_id = $this->input->post('supplier_id', TRUE);
		$other_charges_input = $this->input->post('other_charges_input', TRUE);
		$other_charges_tax_id = $this->input->post('other_charges_tax_id', TRUE);
		$other_charges_amt = $this->input->post_get('other_charges_amt', TRUE);
		$discount_to_all_input = $this->input->post('discount_to_all_input', TRUE);
		$discount_to_all_type = $this->input->post('discount_to_all_type', TRUE);
		$tot_discount_to_all_amt = $this->input->post_get('tot_discount_to_all_amt', TRUE);
		$tot_subtotal_amt = $this->input->post_get('tot_subtotal_amt', TRUE);
		$tot_round_off_amt = $this->input->post_get('tot_round_off_amt', TRUE);
		$tot_total_amt = $this->input->post_get('tot_total_amt', TRUE);
		$purchase_note = $this->input->post('purchase_note', TRUE);
		$rowcount = $this->input->post_get('rowcount', TRUE);
		$purchase_id = $this->input->post('purchase_id', TRUE);
		$warehouse_id = $this->input->post('warehouse_id', TRUE);
		$store_id = $this->input->post('store_id', TRUE);
		$amount = $this->input->post('amount', TRUE);
		$payment_type = $this->input->post('payment_type', TRUE);
		$payment_note = $this->input->post('payment_note', TRUE);
		$account_id = $this->input->post('account_id', TRUE);
		$effective_store_id = (store_module() && is_admin()) ? (int)$store_id : (int)get_current_store_id();

		if (!$this->_posted_pharmacy_items_are_valid($rowcount, $effective_store_id)) {
			return 'Only active pharmacy products from the pharmacy catalogue can be purchased for this store.';
		}
		if (warehouse_module() && warehouse_count() > 1) {
			$warehouse_row = $this->db->where('id', (int)$warehouse_id)->where('store_id', $effective_store_id)->get('db_warehouse')->row();
			if (!$warehouse_row) return 'Select a valid pharmacy branch for this purchase.';
		} else {
			$warehouse_id = get_store_warehouse_id();
		}

		//echo "<pre>";print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();

		//varify max sales usage of the package subscription
		// validate_package_offers('max_invoices','db_purchase');
		//END

		$this->db->trans_begin();
		$pur_date=system_fromatted_date($pur_date);

		if($other_charges_input=='' || $other_charges_input==0){$other_charges_input=null;}
	    if($other_charges_tax_id=='' || $other_charges_tax_id==0){$other_charges_tax_id=null;}
	    if($other_charges_amt=='' || $other_charges_amt==0){$other_charges_amt=null;}
	    if($discount_to_all_input=='' || $discount_to_all_input==0){$discount_to_all_input=null;}
	    if($tot_discount_to_all_amt=='' || $tot_discount_to_all_amt==0){$tot_discount_to_all_amt=null;}
	    if($tot_round_off_amt=='' || $tot_round_off_amt==0){$tot_round_off_amt=null;}

	    $prev_item_ids = array();

	    if($command=='save'){//Create purchase code unique if first time entry
		    
			
		    $purchase_entry = array(
		    				'purchase_code' 			=> get_init_code('purchase'), 
		    				'count_id' 					=> get_count_id('db_purchase'), 
		    				'reference_no' 				=> $reference_no, 
		    				'purchase_date' 			=> $pur_date,
		    				'purchase_status' 			=> $purchase_status,
		    				'supplier_id' 				=> $supplier_id,
		    				/*Other Charges*/
		    				'other_charges_input' 		=> $other_charges_input,
		    				'other_charges_tax_id' 		=> $other_charges_tax_id,
		    				'other_charges_amt' 		=> $other_charges_amt,
		    				/*Discount*/
		    				'discount_to_all_input' 	=> $discount_to_all_input,
		    				'discount_to_all_type' 		=> $discount_to_all_type,
		    				'tot_discount_to_all_amt' 	=> $tot_discount_to_all_amt,
		    				/*Subtotal & Total */
		    				'subtotal' 					=> $tot_subtotal_amt,
		    				'round_off' 				=> $tot_round_off_amt,
		    				'grand_total' 				=> $tot_total_amt,
		    				'purchase_note' 			=> $purchase_note,
		    				/*System Info*/
		    				'created_date' 				=> $CUR_DATE,
		    				'created_time' 				=> $CUR_TIME,
		    				'created_by' 				=> $CUR_USERNAME,
		    				'system_ip' 				=> $SYSTEM_IP,
		    				'system_name' 				=> $SYSTEM_NAME,
		    				'status' 					=> 1,
		    			);
		    $purchase_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
		    $purchase_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();  	
			$q1 = $this->db->insert('db_purchase', $purchase_entry);
			$purchase_id = $this->db->insert_id();
		}
		else if($command=='update'){	
			$oldPurchaseHeader = $this->db->select('warehouse_id')->where('id', (int)$purchase_id)->get('db_purchase')->row();
			$oldPurchaseWarehouse = (int)($oldPurchaseHeader->warehouse_id ?? $warehouse_id);
			$purchase_entry = array(
		    				'reference_no' 				=> $reference_no, 
		    				'purchase_date' 			=> $pur_date,
		    				'purchase_status' 			=> $purchase_status,
		    				'supplier_id' 				=> $supplier_id,
		    				/*'warehouse_id' 				=> $warehouse_id,*/
		    				/*Other Charges*/
		    				'other_charges_input' 		=> $other_charges_input,
		    				'other_charges_tax_id' 		=> $other_charges_tax_id,
		    				'other_charges_amt' 		=> $other_charges_amt,
		    				/*Discount*/
		    				'discount_to_all_input' 	=> $discount_to_all_input,
		    				'discount_to_all_type' 		=> $discount_to_all_type,
		    				'tot_discount_to_all_amt' 	=> $tot_discount_to_all_amt,
		    				/*Subtotal & Total */
		    				'subtotal' 					=> $tot_subtotal_amt,
		    				'round_off' 				=> $tot_round_off_amt,
		    				'grand_total' 				=> $tot_total_amt,
		    				'purchase_note' 			=> $purchase_note,
		    			);
			$purchase_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  
			$purchase_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();  		
			$q1 = $this->db->where('id',$purchase_id)->update('db_purchase', $purchase_entry);
			if (!$q1 || !$this->_reverse_purchase_batch_receipts($purchase_id, $oldPurchaseWarehouse)) {
				$this->db->trans_rollback();
				return 'Cannot edit this received purchase because its batch stock has already been used or is inconsistent. Reconcile the batch before editing the purchase.';
			}

			##############################################START
			//FIND THE PREVIOUSE ITEM LIST ID'S
			$prev_item_ids = $this->db->select("item_id")->from("db_purchaseitems")->where("purchase_id",$purchase_id)->get()->result_array();
			##############################################END

			$q11=$this->db->query("delete from db_purchaseitems where purchase_id='$purchase_id'");
			if(!$q11){
				return "failed";
			}
		}
		//end

		

		//Import post data from form
		$audit_receipts = array();
		for($i=1;$i<=$rowcount;$i++){

			if(isset($_REQUEST['tr_item_id_'.$i]) && !empty($_REQUEST['tr_item_id_'.$i])){

				$item_id 			=$this->xss_html_filter(trim($_REQUEST['tr_item_id_'.$i]));
				$purchase_qty		=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_3']));
				$price_per_unit 	=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_4']));
				$tax_id 			=$this->xss_html_filter(trim($_REQUEST['tr_tax_id_'.$i]));
				$tax_amt 			=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_5']));
				$tax_type			=$this->xss_html_filter(trim($_REQUEST['tr_tax_type_'.$i]));

				// Multi-unit purchase: the packaging unit being bought from supplier
				$purchase_unit_id 	= $this->xss_html_filter(trim($_REQUEST['purchase_unit_id_'.$i] ?? ''));
				$purchase_unit_name = $this->xss_html_filter(trim($_REQUEST['purchase_unit_name_'.$i] ?? ''));
				$conversion_factor 	= (float)($this->xss_html_filter(trim($_REQUEST['purchase_unit_conversion_'.$i] ?? 1)));
				if($conversion_factor <= 0){ $conversion_factor = 1; }

				// If no purchase unit selected (legacy/other industries), default to item's base unit
				if(empty($purchase_unit_id)){
					$item_base = $this->db->select('unit_id')->where('id',$item_id)->get('db_items')->row();
					if($item_base && !empty($item_base->unit_id)){
						$purchase_unit_id = $item_base->unit_id;
						$purchase_unit_name = $this->db->select('unit_name')->where('id',$item_base->unit_id)->get('db_units')->row()->unit_name ?? '';
					}
					$conversion_factor = 1;
				}

				$unit_total_cost	=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_10']));
				$total_cost			=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_9']));

				$discount_type 		=$this->xss_html_filter(trim($_REQUEST['item_discount_type_'.$i]));
				$discount_input 	=$this->xss_html_filter(trim($_REQUEST['item_discount_input_'.$i]));
				$discount_amt	    =$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_8']));//Amount
				$description		=$this->xss_html_filter(trim($_REQUEST['description_'.$i]));
				$batch_lot			=$this->xss_html_filter(trim($_REQUEST['batch_lot_'.$i] ?? ''));
				$barcode			=$this->xss_html_filter(trim($_REQUEST['barcode_'.$i] ?? ''));
				$serial_number		=$this->xss_html_filter(trim($_REQUEST['serial_number_'.$i] ?? ''));
				$imei_number		=$this->xss_html_filter(trim($_REQUEST['imei_number_'.$i] ?? ''));
				$unit_identity_text = trim((string)($_REQUEST['unit_identities_'.$i] ?? ''));
				$expire_date		=$this->xss_html_filter(trim($_REQUEST['expire_date_'.$i] ?? ''));
				$mfg_date			=$this->xss_html_filter(trim($_REQUEST['mfg_date_'.$i] ?? ''));
				$received_qty		=$this->xss_html_filter(trim($_REQUEST['received_qty_'.$i] ?? ''));

				// Determine received quantity based on status
				if($purchase_status == 'Received'){
					$received_qty = $purchase_qty;
				} else if($purchase_status == 'Partially Received'){
					$received_qty = (!empty($received_qty) && is_numeric($received_qty)) ? $received_qty : 0;
				} else {
					$received_qty = null; // Draft / Ordered: nothing received yet
				}

				// Base quantity for stock: selected unit quantity × conversion factor
					$purchase_qty_clean = (float)str_replace(',','',$purchase_qty);
				$received_qty_clean = ($received_qty !== null) ? (float)str_replace(',','',$received_qty) : null;
				// Receiving more than was ordered would inflate both item stock
				// and the batch ledger; reject rather than silently clamp.
				if ($received_qty_clean !== null && $received_qty_clean > $purchase_qty_clean + 0.00001) {
					return "failed: Received quantity (".format_qty($received_qty_clean).") cannot exceed the ordered quantity (".format_qty($purchase_qty_clean).") for this line.";
				}
				$stock_qty = ($received_qty_clean !== null) ? $received_qty_clean : $purchase_qty_clean;
				$base_unit_qty = $stock_qty * $conversion_factor;
				$unit_identities = array();
				$item_tracking = $this->db->select('track_serial,track_imei,warranty_months')->where('id',(int)$item_id)->get('db_items')->row();
				$requires_unit_identity = $item_tracking && ((int)$item_tracking->track_serial === 1 || (int)$item_tracking->track_imei === 1 || (int)$item_tracking->warranty_months > 0);
				if ($requires_unit_identity && $received_qty_clean !== null && $received_qty_clean > 0) {
					$raw_lines = preg_split('/\r\n|\r|\n/', $unit_identity_text);
					foreach ($raw_lines as $raw_line) {
						$raw_line = trim($raw_line);
						if ($raw_line === '') continue;
						$parts = preg_split('/\s*(?:\||,|\t)\s*/', $raw_line);
						$unit_identities[] = array(
							'serial_number' => trim((string)($parts[0] ?? '')),
							'imei_number' => trim((string)($parts[1] ?? '')),
							'imei_number_2' => trim((string)($parts[2] ?? '')),
						);
					}
					// Keep the legacy one-unit form usable for older clients and saved purchase edits.
					if (empty($unit_identities) && ($serial_number !== '' || $imei_number !== '')) {
						$unit_identities[] = array('serial_number'=>$serial_number,'imei_number'=>$imei_number,'imei_number_2'=>'');
					}
					if ((int)$base_unit_qty !== $base_unit_qty || count($unit_identities) !== (int)$base_unit_qty) {
						$this->db->trans_rollback(); return 'failed: Enter one identifier row for each received device. Use Serial, IMEI 1, IMEI 2 columns separated by tabs, commas, or |.';
					}
					$seen = array();
					foreach ($unit_identities as $unit_identity) {
						if (strlen($unit_identity['serial_number'])>100 || strlen($unit_identity['imei_number'])>50 || strlen($unit_identity['imei_number_2'])>50) { $this->db->trans_rollback(); return 'failed: Serial numbers are limited to 100 characters and IMEIs to 50 characters.'; }
						if (((int)$item_tracking->track_serial === 1 || ((int)$item_tracking->warranty_months > 0 && (int)$item_tracking->track_imei !== 1)) && $unit_identity['serial_number'] === '') { $this->db->trans_rollback(); return 'failed: Serial number is required for every received unit.'; }
						if ((int)$item_tracking->track_imei === 1 && $unit_identity['imei_number'] === '') { $this->db->trans_rollback(); return 'failed: IMEI 1 is required for every received unit.'; }
						$unit_imeis = array_filter(array($unit_identity['imei_number'],$unit_identity['imei_number_2']));
						if (count(array_unique(array_map('strtoupper',$unit_imeis))) !== count($unit_imeis)) { $this->db->trans_rollback(); return 'failed: IMEI 1 and IMEI 2 must be different.'; }
						foreach ($unit_imeis as $unit_imei) {
							$imei_key = strtoupper($unit_imei);
							if (isset($seen['imei_any'][$imei_key])) { $this->db->trans_rollback(); return 'failed: Duplicate IMEI in received units.'; }
							$seen['imei_any'][$imei_key] = true;
							$this->db->group_start()->where('imei_number',$unit_imei)->or_where('imei_number_2',$unit_imei)->group_end();
							if ($this->db->get('db_item_barcodes')->row()) { $this->db->trans_rollback(); return 'failed: IMEI '.$unit_imei.' is already registered.'; }
						}
						foreach (array('serial_number','imei_number','imei_number_2') as $identity_key) {
							$value = strtoupper($unit_identity[$identity_key]);
							if ($value === '') continue;
							if ($identity_key === 'imei_number_2' && !$this->db->field_exists('imei_number_2','db_item_barcodes')) continue;
							if (isset($seen[$identity_key][$value])) { $this->db->trans_rollback(); return 'failed: Duplicate '.str_replace('_',' ',$identity_key).' in received units.'; }
							$seen[$identity_key][$value] = true;
							$existing_identity = $this->db->where($identity_key, $unit_identity[$identity_key])->get('db_item_barcodes')->row();
							if ($existing_identity) { $this->db->trans_rollback(); return 'failed: '.str_replace('_',' ',$identity_key).' '.$unit_identity[$identity_key].' is already registered.'; }
						}
					}
				}
				// Per-base purchase price for updating item cost ledger
				$price_per_unit_clean = (float)str_replace(',','',$price_per_unit);
				$base_price_per_unit = ($conversion_factor > 0) ? ($price_per_unit_clean / $conversion_factor) : $price_per_unit_clean;
				$unit_total_cost_clean = (float)str_replace(',','',$unit_total_cost);

					// Recalculate VAT from the stored tax definition. The browser values
					// are display inputs only and previously allowed VAT to be saved as
					// zero or calculated from the wrong price basis.
					$tax_row = $this->_resolve_purchase_tax((int)$tax_id, $effective_store_id);
					if ($tax_row) {
						$tax_id = (int)$tax_row->id;
						$tax_rate = (float)$tax_row->tax;
						$taxable_amount = max(0, ($price_per_unit_clean * $purchase_qty_clean) - (float)str_replace(',', '', $discount_amt));
						$tax_amt_clean = $this->_purchase_tax_amount($taxable_amount, $tax_rate, $tax_type);
						$total_cost_clean = ($tax_type === 'Inclusive') ? $taxable_amount : $taxable_amount + $tax_amt_clean;
						$unit_total_cost_clean = $purchase_qty_clean > 0 ? $total_cost_clean / $purchase_qty_clean : 0;
						$tax_amt = $tax_amt_clean;
						$total_cost = $total_cost_clean;
						$unit_total_cost = $unit_total_cost_clean;
					} else {
						$tax_id = null;
						$tax_amt = 0;
					}

				// Format dates
				if(!empty($expire_date)){
					$expire_date = system_fromatted_date($expire_date);
				}
				if(!empty($mfg_date)){
					$mfg_date = system_fromatted_date($mfg_date);
				}

				$purchaseitems_entry = array(
		    				'purchase_id' 		=> $purchase_id,
		    				'purchase_status'	=> $purchase_status,
		    				'item_id' 			=> $item_id,
		    				'purchase_qty' 		=> $purchase_qty,
		    				'price_per_unit' 	=> $price_per_unit,
		    				'tax_id' 			=> $tax_id,
		    				'tax_amt' 			=> $tax_amt,
		    				'tax_type' 			=> $tax_type,
		    				'discount_input' 	=> $discount_input,
		    				'discount_amt' 		=> $discount_amt,
		    				'unit_total_cost' 	=> $unit_total_cost,
		    				'total_cost' 		=> $total_cost,
		    				'discount_type' 	=> $discount_type,
		    				'description' 		=> $description,
		    				'batch_lot' 		=> $batch_lot,
		    				'barcode' 			=> $barcode,
		    				'expire_date' 		=> !empty($expire_date) ? $expire_date : null,
		    				'mfg_date' 			=> !empty($mfg_date) ? $mfg_date : null,
		    				'received_qty' 		=> $received_qty,
							'sold_serial_number' => !$requires_unit_identity && !empty($serial_number) ? $serial_number : null,
							'sold_imei_number' 	=> !$requires_unit_identity && !empty($imei_number) ? $imei_number : null,
		    				'status'			=> 1,
		    			);
				$purchaseitems_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();
				
				if($this->db->field_exists('unit_id', 'db_purchaseitems')){
					$purchaseitems_entry['unit_id'] = $purchase_unit_id;
					$purchaseitems_entry['unit_name'] = $purchase_unit_name;
					$purchaseitems_entry['conversion_factor'] = $conversion_factor;
					$purchaseitems_entry['base_unit_qty'] = $base_unit_qty;
				}
				$q2 = $this->db->insert('db_purchaseitems', $purchaseitems_entry);
				if(!$q2){
					return "failed";
				}
				$purchaseitem_id = (int)$this->db->insert_id();
				
				// Only update stock and create barcode records if stock is being received
				if($purchase_status == 'Received' || $purchase_status == 'Partially Received'){
					//UPDATE itemS QUANTITY IN itemS TABLE
					$this->load->model('pos_model');				
					$q6=$this->pos_model->update_items_quantity($item_id);
					if(!$q6){
						return "failed";
					}

					// Create or update barcode/batch record in db_item_barcodes
					$hasBatchIdentity = !empty($barcode) || !empty($batch_lot) || !empty($expire_date) || !empty($serial_number) || !empty($imei_number) || !empty($unit_identities);
					if ($requires_unit_identity && !empty($unit_identities) && $received_qty > 0) {
						foreach ($unit_identities as $unit_identity) {
							$item_prices = $this->db->select('sales_price,mrp')->where('id',$item_id)->get('db_items')->row();
							$unit_row = array(
								'item_id' => (int)$item_id,
								'barcode' => '',
								'batch_lot' => !empty($batch_lot) ? $batch_lot : null,
								'serial_number' => $unit_identity['serial_number'] !== '' ? $unit_identity['serial_number'] : null,
								'imei_number' => $unit_identity['imei_number'] !== '' ? $unit_identity['imei_number'] : null,
								'warranty_months' => (int)($item_tracking->warranty_months ?? 0),
								'purchase_price' => store_number_format($base_price_per_unit,0),
								'sales_price' => store_number_format($item_prices->sales_price ?? 0,0),
								'mrp' => store_number_format($item_prices->mrp ?? 0,0),
								'qty' => 1,
								'expire_date' => !empty($expire_date) ? $expire_date : null,
								'mfg_date' => !empty($mfg_date) ? $mfg_date : null,
								'warehouse_id' => $warehouse_id,
								'status' => 1,
								'created_date' => date('Y-m-d'),
								'created_time' => date('H:i:s'),
							);
							if ($this->db->field_exists('imei_number_2','db_item_barcodes')) $unit_row['imei_number_2'] = $unit_identity['imei_number_2'] !== '' ? $unit_identity['imei_number_2'] : null;
							if ($this->db->field_exists('purchase_id','db_item_barcodes')) $unit_row['purchase_id'] = (int)$purchase_id;
							if ($this->db->field_exists('purchaseitems_id','db_item_barcodes')) $unit_row['purchaseitems_id'] = $purchaseitem_id;
							if (!$this->db->insert('db_item_barcodes',$unit_row)) { $this->db->trans_rollback(); return 'failed: Could not register received device identifiers.'; }
						}
					} else {
					if($hasBatchIdentity && $received_qty > 0){
						$this->db->where('item_id',$item_id)->where('warehouse_id',$warehouse_id);
						if(!empty($barcode)) $this->db->where('barcode',$barcode);
						if(!empty($batch_lot)) $this->db->where('batch_lot',$batch_lot);
						elseif(empty($serial_number) && empty($imei_number)) $this->db->where('batch_lot IS NULL', null, false);
						if(!empty($expire_date)) $this->db->where('expire_date',$expire_date);
						else $this->db->where('expire_date IS NULL', null, false);
						$existing_bc = $this->db->get('db_item_barcodes')->row();
						// A serial or IMEI is always one distinct physical unit.
						if(!empty($serial_number) || !empty($imei_number)) $existing_bc = null;
						$audit_lot = null;
						if($existing_bc){
							// Add to existing batch quantity (in base units for consistency with stock)
							$new_qty = $existing_bc->qty + $base_unit_qty;
							$audit_lot = array('before' => (float)$existing_bc->qty, 'after' => (float)$new_qty);
							$this->db->where('id',$existing_bc->id)->update('db_item_barcodes', array(
								'qty' => $new_qty,
								'purchase_price' => store_number_format($base_price_per_unit,0),
								'expire_date' => !empty($expire_date) ? $expire_date : $existing_bc->expire_date,
								'mfg_date' => !empty($mfg_date) ? $mfg_date : $existing_bc->mfg_date,
								'status' => 1,
								'serial_number' => !empty($serial_number) ? $serial_number : $existing_bc->serial_number,
								'imei_number' => !empty($imei_number) ? $imei_number : $existing_bc->imei_number,
							));
						} else {
							// Get item sales_price and mrp for the barcode record
							$item_details = $this->db->select('sales_price,mrp')->where('id',$item_id)->get('db_items')->row();
							$this->db->insert('db_item_barcodes', array(
								'item_id' => $item_id,
								'barcode' => $barcode,
								'batch_lot' => $batch_lot,
								'purchase_price' => store_number_format($base_price_per_unit,0),
								'sales_price' => store_number_format($item_details->sales_price ?? 0,0),
								'mrp' => store_number_format($item_details->mrp ?? 0,0),
								'qty' => $base_unit_qty,
								'expire_date' => !empty($expire_date) ? $expire_date : null,
								'mfg_date' => !empty($mfg_date) ? $mfg_date : null,
								'serial_number' => !empty($serial_number) ? $serial_number : null,
								'imei_number' => !empty($imei_number) ? $imei_number : null,
								'warehouse_id' => $warehouse_id,
								'status' => 1,
								'created_date' => date('Y-m-d'),
								'created_time' => date('H:i:s'),
							));
							$audit_lot = array('before' => 0.0, 'after' => (float)$base_unit_qty);
						}
						if($audit_lot){
							$audit_receipts[] = array(
								'item'   => mp_audit_record_name('db_items', (int)$item_id, 'item_name'),
								'batch'  => trim((string)$batch_lot),
								'from'   => $audit_lot['before'],
								'to'     => $audit_lot['after'],
								'expiry' => !empty($expire_date) ? $expire_date : null,
							);
						}
					}
					}

					// Keep the item's default cost current for non-barcoded sales (normalize to base unit)
					if($received_qty > 0){
						$cost_before = $this->db->select('item_name,price,purchase_price')->where('id',$item_id)->get('db_items')->row();
						$this->db->where('id',$item_id)->update('db_items', array(
							'price' => store_number_format($base_price_per_unit,0),
							'purchase_price' => store_number_format(($unit_total_cost_clean / $conversion_factor),0)
						));
						// A receipt silently re-prices the shelf's default cost.
						// That is a decision somebody has to be able to trace.
						$this->_audit_received_cost($cost_before, $item_id, $store_id);
					}
				}

				
			}
		
		}//for end

		if($amount=='' || $amount==0){$amount=null;}
		if($amount>0 && !empty($payment_type)){

			if($amount>$tot_total_amt){
				echo "Payble amount should not be exceeds Invoice Amount!!";exit;
			}

			/**
			 * @update
			 * Verifieng previous and current payment total with invoice amount
			*/
			if($command=='update'){
				$tot_payment = $this->db->select('coalesce(sum(payment),0) as payment')->where('purchase_id',$purchase_id)->get('db_purchasepayments')->row()->payment;
				if(($tot_payment+$amount)>$tot_total_amt){
					echo "Payble amount should not be exceeds Invoice Amount!!\nPlease check previous payments as well.";exit;
				}
			}


			$payment_code=get_init_code('purchase_payment');
			$purchasepayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_purchasepayments'),
					'purchase_id' 		=> $purchase_id, 
					'payment_date'		=> $pur_date,//Current Payment with Purchase entry
					'payment_type' 		=> $payment_type,
					'payment' 			=> $amount,
					'payment_note' 		=> $payment_note,
					'created_date' 		=> $CUR_DATE,
    				'created_time' 		=> $CUR_TIME,
    				'created_by' 		=> $CUR_USERNAME,
    				'system_ip' 		=> $SYSTEM_IP,
    				'system_name' 		=> $SYSTEM_NAME,
    				'status' 			=> 1,
    				'account_id' 		=> (empty($account_id)) ? null : $account_id,
    				'supplier_id' 		=> $supplier_id,
				);
			$purchasepayments_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
			$q3 = $this->db->insert('db_purchasepayments', $purchasepayments_entry);

			//Set the payment to specified account
			if(!empty($account_id)){
				//ACCOUNT INSERT
				$insert_bit = insert_account_transaction(array(
															'transaction_type'  	=> 'PURCHASE PAYMENT',
															'reference_table_id'  	=> $this->db->insert_id(),
															'debit_account_id'  	=> $account_id,
															'credit_account_id'  	=> null,
															'debit_amt'  			=> $amount,
															'credit_amt'  			=> 0,
															'process'  				=> 'SAVE',
															'note'  				=> $payment_note,
															'transaction_date'  	=> $CUR_DATE,
															'payment_code'  		=> $payment_code,
															'customer_id'  			=> null,
															'supplier_id'  			=> $supplier_id,
													));
				if(!$insert_bit){
					return "failed";
				}
			}
			//end
			
		}
		
		$q10=$this->update_purchase_payment_status($purchase_id);
		if($q10!=1){
			return "failed";
		}

		##############################################START
		//FIND THE PREVIOUSE ITEM LIST ID'S
		$curr_item_ids = $this->db->select("item_id")->from("db_purchaseitems")->where("purchase_id",$purchase_id)->get()->result_array();
		$two_array = array_merge($prev_item_ids,$curr_item_ids);

		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($two_array);
		if(!$q7){
			return "failed";
		}
		##############################################END
		
		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			return "failed";
		}
		$this->_audit_receipt_in($store_id, $purchase_id, $audit_receipts);
		$this->db->trans_commit();
		$this->session->set_flashdata('success', 'Success!! Record Saved Successfully!');
		return "success<<<###>>>$purchase_id";

		} catch (Exception $e) {
			log_message('error', 'verify_save_and_update error: '.$e->getMessage());
			return "Error: " . $e->getMessage();
		}
	}//verify_save_and_update() function end

	/**
	 * A receipt that re-prices the product's default cost is a decision, not a
	 * side effect: record which figure moved and what it used to be.
	 */
	private function _audit_received_cost($before, $item_id, $store_id){
		if (!$before || !function_exists('mp_audit_log')) return;
		try {
			$capture = mp_audit_capture();
			if (!$capture) return;
			$after = $this->db->select('item_name,price,purchase_price')->where('id', (int)$item_id)->limit(1)->get('db_items')->row();
			$capture->priceChanged($store_id, $item_id, $before, $after,
				'procurement', 'cost_change', 'The cost price on the shelf followed this receipt in.');
		} catch (Throwable $e) {
			log_message('error', 'Purchase cost audit capture failed: ' . $e->getMessage());
		}
	}

	/**
	 * What actually landed on the shelf: the batch, how many units it now
	 * holds, and the date it runs out. A receipt that arrives without a batch
	 * identity is an aggregate stock movement, so nothing is claimed here.
	 */
	private function _audit_receipt_in($store_id, $purchase_id, $lines){
		if(!$purchase_id || !is_array($lines) || !$lines || !function_exists('mp_audit_log')) return;
		try {
			$capture = mp_audit_capture();
			if (!$capture) return;
			$changes = array();
			$units = 0.0;
			foreach($lines as $line){
				$name = trim((string)($line['item'] ?? ''));
				if($name === '') continue;
				$label = $name . ($line['batch'] !== '' ? ' — batch ' . $line['batch'] : '');
				if(!empty($line['expiry'])) $label .= ' (expires ' . mp_audit_format_value($line['expiry'], 'date') . ')';
				$from = (float)$line['from'];
				$to = (float)$line['to'];
				if(abs($to - $from) < 0.0000001) continue;
				$changes[] = mp_audit_change($label, mp_audit_format_value($from, 'qty'), mp_audit_format_value($to, 'qty'));
				$units += max(0, $to - $from);
			}
			if(!$changes) return;
			$doc = $this->db->select('reference_no')->where('id', (int)$purchase_id)->limit(1)->get('db_purchase')->row();
			$ref = trim(mp_catalogue_name($doc->reference_no ?? ''));
			$capture->event($store_id, 'procurement', 'batch_received', (int)$purchase_id,
				$ref !== '' ? 'Purchase ' . $ref : 'Goods received', $changes,
				rtrim(rtrim(number_format($units, 4, '.', ''), '0'), '.') . ' unit(s) received onto the shelf');
		} catch(Throwable $e){
			log_message('error', 'Purchase receipt audit capture failed: ' . $e->getMessage());
		}
	}

	/**
	 * A goods receipt that is deleted takes its stock back off the shelf. That
	 * reversal is a decision somebody has to be able to account for.
	 */
	private function _audit_receipt_reversed($store_id, $ids, $item_ids){
		if(!$item_ids || !function_exists('mp_audit_log')) return;
		try {
			$capture = mp_audit_capture();
			if (!$capture) return;
			$names = array();
			foreach($item_ids as $row){
				$name = $capture->item_name((int)($row['item_id'] ?? 0));
				if($name !== '' && !in_array($name, $names, true)) $names[] = $name;
			}
			if(!$names) return;
			$said = 'Deleted a goods receipt. ' . implode(', ', array_slice($names, 0, 3));
			if(count($names) > 3) $said .= ' and ' . (count($names) - 3) . ' more';
			$said .= ' came back off the shelf.';
			$capture->event($store_id, 'procurement', 'receipt_reversed', $ids,
				count($names) . ' product(s) on this receipt', array(), $said);
		} catch(Throwable $e){
			log_message('error', 'Purchase reversal audit capture failed: ' . $e->getMessage());
		}
	}

	public function delete_payment($payment_id){
        $this->db->trans_begin();
         //ACCOUNT RESET
		$reset_accounts = $this->db->select("debit_account_id,credit_account_id")
									->where("ref_purchasepayments_id in ($payment_id)")
									->group_by("debit_account_id,credit_account_id")
									->get("ac_transactions");
		//ACCOUNT RESET END

		$purchase_id = $this->db->query("select purchase_id from db_purchasepayments where id=$payment_id")->row()->purchase_id;

		$q1=$this->db->query("delete from db_purchasepayments where id='$payment_id'");
		$q2=$this->update_purchase_payment_status($purchase_id);

		//ACCOUNT RESET
        if($reset_accounts->num_rows()>0){
        	foreach ($reset_accounts->result() as $res1) {
        		if(!update_account_balance($res1->debit_account_id)){
					return 'failed';
				}

				if(!update_account_balance($res1->credit_account_id)){
					return 'failed';
				}

        	}
        }
        //ACCOUNT RESET END


		if($q1!=1 || $q2!=1)
		{
			$this->db->trans_rollback();
		    return "failed";
		}
		else{
			$this->db->trans_commit();
		        return "success";
		}
	}

	public function update_purchase_payment_status_by_purchase_id($purchase_id){
		$q8=$this->db->query("select COALESCE(SUM(payment),0) as payment from db_purchasepayments where purchase_id='$purchase_id'");
		$sum_of_payments=$q8->row()->payment;
		

		$q9=$this->db->query("select coalesce(grand_total,0) as total from db_purchase where id='$purchase_id'");
		$payble_total=$q9->row()->total;
		
		//$pending_amt=$payble_total-$sum_of_payments;

		$payment_status='';
		if($payble_total==$sum_of_payments){
			$payment_status="Paid";
		}
		else if($sum_of_payments!=0 && ($sum_of_payments<$payble_total)){
			$payment_status="Partial";
		}
		else if($sum_of_payments==0){
			$payment_status="Unpaid";
		}


		$q7=$this->db->query("update db_purchase set 
							payment_status='$payment_status',
							paid_amount=$sum_of_payments 
							where id='$purchase_id'");
		$supplier_id =$this->db->query("select supplier_id from db_purchase where id=$purchase_id")->row()->supplier_id;

		$purchase_due =$this->db->query("select COALESCE(SUM(grand_total),0)-COALESCE(SUM(paid_amount),0) as purchase_due from db_purchase where supplier_id=$supplier_id and purchase_status IN ('Received','Partially Received')")->row()->purchase_due;
		
		$q12 = $this->db->query("update db_suppliers set purchase_due=$purchase_due where id=$supplier_id");
		if(!$q7 || !$q12)
		{
			return false;
		}
		else{
			return true;
		}
	}

	function update_purchase_payment_status($purchase_id=null){
	//UPDATE PRODUCTS QUANTITY IN PRODUCTS TABLE
		if(empty($purchase_id)){ //If purchase ID not exist you need setup all the suppliers purchase due
			$q11=$this->db->query("select id from db_suppliers");
			if($q11->num_rows()>0){
				foreach ($q11->result() as $res) {
					$q12=$this->db->query("select id from db_purchase where supplier_id=".$res->id);
					if($q12->num_rows()>0){
						foreach ($q12->result() as $res12) {
							if(!$this->update_purchase_payment_status_by_purchase_id($res12->id)){
								return false;
							}
						}
					}
					else{
						$q13=$this->db->query("update db_suppliers set purchase_due=0 where id=".$res->id);
						if(!$q13){
							return false;
						}
					}
				}
			}
			return true;
		}
		else{
					if(!$this->update_purchase_payment_status_by_purchase_id($purchase_id)){
						return false;
					}
					return true;
		}
	}

	function fun_temp_update_suppliers_purchase_due(){
		
		
		$q11=$this->db->query("select id from db_suppliers");
		if($q11->num_rows()>0){
			foreach ($q11->result() as $res) {

				$q12=$this->db->query("select id from db_purchase where supplier_id=".$res->id);
				if($q12->num_rows()>0){
					foreach ($q12->result() as $res12) {
						if(!$this->purchase_model->update_purchase_payment_status($res12->id)){
							return false;
						}
					}
				}
				else{
					$q13=$this->db->query("update db_suppliers set purchase_due=0 where id=".$res->id);
					if(!$q13){
						return false;
					}
				}
			}
		}
		return true;
	}



	public function delete_purchase($ids){
      	$this->db->trans_begin();

      	##############################################START
		//FIND THE PREVIOUS ITEM LIST ID'S
		$prev_item_ids = $this->db->select("item_id")->from("db_purchaseitems")->where("purchase_id in ($ids)")->get()->result_array();
		##############################################END

		$q8=$this->db->query("SELECT COUNT(*) AS tot_invoices,a.purchase_id,b.purchase_code FROM db_purchasereturn AS a INNER JOIN db_purchase AS b ON b.id=a.purchase_id WHERE purchase_id IN($ids) GROUP BY purchase_id");

		if($q8->num_rows()>0){
			$msg = "Return Invoices Found Against Purchases:";
			$i=1;
			foreach($q8->result() as $res){
				$msg .= "\n".$i++.".Return Invoice Against Purchase Id:".$res->purchase_code;
			}
			$msg .= "\nTo Delete Purchase! You need to Delete Purchase Return Invoices!";
			$this->db->trans_rollback();
			log_message('error', 'delete_purchase aborted: '.$msg);
			return "failed: ".$msg;
		}

		// Remove the batch ledger rows these receipts created before the
		// purchase lines disappear; if a lot was already (partly) sold, the
		// guarded subtraction fails and the delete must not proceed.
		foreach (explode(',', $ids) as $del_id) {
			$del_id = (int)$del_id;
			if ($del_id <= 0) continue;
			$del_header = $this->db->select('warehouse_id')->where('id', $del_id)->get('db_purchase')->row();
			if (!$del_header) continue;
			if (!$this->_reverse_purchase_batch_receipts($del_id, (int)$del_header->warehouse_id)) {
				$this->db->trans_rollback();
				log_message('error', 'delete_purchase aborted: batch stock already consumed for purchase '.$del_id);
				return "failed: This purchase has received batch stock that has already been sold or changed. Delete the related sales or returns first, or reconcile the batch before deleting.";
			}
		}

		//ACCOUNT RESET
		$payment_ids = $this->db->select("id")->where("purchase_id in ($ids)")->get("db_purchasepayments")->result_array();
		$payment_ids_str = get_in_comma_delimited($payment_ids);
		$reset_accounts = null;
		if(!empty($payment_ids_str)){
			$reset_accounts = $this->db->select("debit_account_id,credit_account_id")
									->where("ref_purchasepayments_id in ($payment_ids_str)")
									->group_by("debit_account_id,credit_account_id")
									->get("ac_transactions");
		}
		//ACCOUNT RESET END

		#----------------------------------
		$this->db->where("purchase_id in ($ids)");
		$q7=$this->db->delete("db_purchaseitems");
		if(!$q7){
			$this->db->trans_rollback();
			log_message('error', 'delete_purchase: db_purchaseitems delete failed');
			return "failed: db_purchaseitems delete failed";
		}
		#----------------------------------

		#----------------------------------
		$this->db->where("purchase_id in ($ids)");
		$q5=$this->db->delete("db_purchasepayments");
		if(!$q5){
			$this->db->trans_rollback();
			log_message('error', 'delete_purchase: db_purchasepayments delete failed');
			return "failed: db_purchasepayments delete failed";
		}
		#----------------------------------

		#----------------------------------
		$this->db->where("id in ($ids)");
		$q3=$this->db->delete("db_purchase");
		if(!$q3){
			$this->db->trans_rollback();
			log_message('error', 'delete_purchase: db_purchase delete failed');
			return "failed: db_purchase delete failed";
		}
		#----------------------------------

		//UPDATE STOCK OF AFFECTED ITEMS ONLY
		if(!empty($prev_item_ids)){
			$this->load->model('pos_model');
			foreach ($prev_item_ids as $row) {
				$item_id = $row['item_id'];
				$q6=$this->pos_model->update_items_quantity($item_id);
				if(!$q6){
					$this->db->trans_rollback();
					log_message('error', 'delete_purchase: update_items_quantity failed for item '.$item_id);
					return "failed: update stock for item id ".$item_id;
				}
			}
		}

		##############################################START
		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($prev_item_ids);
		if(!$q7){
			$this->db->trans_rollback();
			log_message('error', 'delete_purchase: update_warehouse_items failed');
			return "failed: update warehouse items";
		}
		##############################################END

		$q2=$this->update_purchase_payment_status();
		if(!$q2){
			$this->db->trans_rollback();
			log_message('error', 'delete_purchase: update_purchase_payment_status failed');
			return "failed: update purchase payment status";
		}

		//ACCOUNT RESET
		if(isset($reset_accounts) && $reset_accounts->num_rows()>0){
        	foreach ($reset_accounts->result() as $res1) {
        		if(!update_account_balance($res1->debit_account_id)){
					$this->db->trans_rollback();
					log_message('error', 'delete_purchase: update_account_balance failed for debit '.$res1->debit_account_id);
					return 'failed: update debit account balance';
				}

				if(!update_account_balance($res1->credit_account_id)){
					$this->db->trans_rollback();
					log_message('error', 'delete_purchase: update_account_balance failed for credit '.$res1->credit_account_id);
					return 'failed: update credit account balance';
				}

        	}
        }
        //ACCOUNT RESET END

		$this->_audit_receipt_reversed(get_current_store_id(), $ids, $prev_item_ids);
		$this->db->trans_commit();
        return "success";
	}
	public function search_item($q){
		$json_array=array();
		$store_id = (int)get_current_store_id();
		$this->db->select('i.id,i.item_name')->from('db_items i')
			->where('i.store_id', $store_id)->where('i.status', 1)
			->group_start()->like('i.item_name', $q)->or_like('i.item_code', $q)->group_end();
		if ($this->_is_pharmacy_store($store_id)) {
			$this->db->join('db_category c', 'c.id=i.category_id AND c.store_id=i.store_id', 'inner')
				->where('c.status', 1)->where_in('c.category_name', $this->_pharmacy_category_names());
		}
		$query1 = $this->db->get();

	        if($query1 && $query1->num_rows()>0){
	            foreach ($query1->result() as $value) {
            	$json_array[]=['id'=>$value->id, 'text'=>$value->item_name];
            }
        }
        return json_encode($json_array);
	}
	
	public function find_item_details($id){
		$json_array=array();
		$store_id = (int)get_current_store_id();
		$this->db->select('i.id,i.item_name,i.tax_id,i.sales_price,i.price,i.stock,i.tax_type,i.profit_margin')
			->from('db_items i')->where('i.id', (int)$id)->where('i.store_id', $store_id)->where('i.status', 1);
		if ($this->_is_pharmacy_store($store_id)) {
			$this->db->join('db_category c', 'c.id=i.category_id AND c.store_id=i.store_id', 'inner')
				->where('c.status', 1)->where_in('c.category_name', $this->_pharmacy_category_names());
		}
		$q1 = $this->db->get();
        if($q1->num_rows()>0){
            foreach ($q1->result() as $value) {
            	$json_array=['id'=>$value->id, 
        			 'item_name'=>$value->item_name,
        			 'purchase_price'=>$value->price,
        			 'sales_price'=>$value->sales_price,
        			 'tax_id'=>$value->tax_id,
        			 'stock'=>$value->stock,
        			 'profit_margin'=>$value->profit_margin,
        			 'tax_type'=>$value->tax_type,
        			];
            }
        }
        return json_encode($json_array);
	}

	

	
	public function inclusive($price, $tax_per){
		return $price/(($tax_per/100)+1)/10;
	}

	
	public function get_items_info($rowcount,$item_id){
		if (!$this->is_item_allowed_for_current_industry($item_id)) return '';
		$res1=$this->db->select('*')->from('db_items')->where('id', (int)$item_id)->get()->row();
		if (!$res1) return '';
		$tax_id = (int)($res1->tax_id ?? 0);
		$q3 = $this->_resolve_purchase_tax($tax_id, get_current_store_id());
		$tax_rate = $q3 ? (float)$q3->tax : 0;
		if ($q3) $tax_id = (int)$q3->id;
		$item_tax_amt = $this->_purchase_tax_amount($res1->price, $tax_rate, $res1->tax_type);

		$base_unit = $this->db->select('unit_name, shortcode')->where('id',$res1->unit_id)->get('db_units')->row();

		$info = array(
							'item_id' 					=> $res1->id,
							'description' 				=> '',
							'item_name' 				=> $res1->item_name,
							'item_available_qty' 		=> $res1->stock,
							'item_price' 				=> $res1->price,
							'item_purchase_price' 		=> $res1->price,
							'item_purchase_unit_id' 	=> $res1->unit_id,
							'item_purchase_unit_name' 	=> $base_unit ? ($base_unit->shortcode ?: $base_unit->unit_name) : '',
							'item_conversion_factor' 	=> 1, 
							'item_tax_name' 			=> $q3 ? $q3->tax_name : '',
							'item_purchase_qty' 		=> 1, 
							'item_tax_id' 				=> $tax_id,
							'item_tax' 					=> $tax_rate,
							'item_tax_type' 			=> $res1->tax_type, 
							'item_tax_amt' 				=> $item_tax_amt, 
							'warranty_months' 		=> $res1->warranty_months ?? 0,
							'item_discount' 			=> 0, 
							'item_discount_type' 		=> 'Percentage', 
							'item_discount_input' 		=> 0, 
							'service_bit' 				=> $res1->service_bit, 
							'track_serial' 				=> $res1->track_serial ?? 0,
							'track_imei' 				=> $res1->track_imei ?? 0,
						);

		$this->return_row_with_data($rowcount,$info);
	}

	/* For Purchase Items List Retrieve*/
	public function return_purchase_list($purchase_id){
		if (!$this->is_visible_for_current_industry($purchase_id)) return '';
		$q1=$this->db->select('*')->from('db_purchaseitems')->where("purchase_id=$purchase_id")->get();
		$rowcount =1;
		foreach ($q1->result() as $res1) {
			$res2=$this->db->query("select * from db_items where id=".$res1->item_id)->row();
			$tax_id = (int)($res1->tax_id ?? 0);
			$q3 = $tax_id
				? $this->db->select('tax_name, tax')->where('id', $tax_id)->get('db_tax')->row()
				: null;
			$base_unit = $res2 ? $this->db->select('unit_name, shortcode')->where('id',$res2->unit_id)->get('db_units')->row() : null;
			$unit_id = (!empty($res1->unit_id)) ? $res1->unit_id : ($res2 ? $res2->unit_id : null);
			$unit_name = (!empty($res1->unit_name)) ? $res1->unit_name : ($base_unit ? ($base_unit->shortcode ?: $base_unit->unit_name) : '');
			$conversion_factor = (isset($res1->conversion_factor) && $res1->conversion_factor > 0) ? (float)$res1->conversion_factor : 1;
			$unit_identity_text = '';
			if (($res2->track_serial ?? 0) || ($res2->track_imei ?? 0) || (int)($res2->warranty_months ?? 0) > 0) {
				if ($this->db->field_exists('purchaseitems_id','db_item_barcodes')) {
					$known_units = $this->db->where('purchaseitems_id',(int)$res1->id)->order_by('id','ASC')->get('db_item_barcodes')->result();
					foreach ($known_units as $known_unit) $unit_identity_text .= (string)($known_unit->serial_number ?? '')." | ".(string)($known_unit->imei_number ?? '')." | ".(string)($known_unit->imei_number_2 ?? '')."\n";
				}
			}

			$info = array(
							'item_id' 					=> $res1->item_id,
							'description' 				=> $res1->description,
							'item_name' 				=> $res2->item_name,
							'item_available_qty' 		=> $res2->stock,
							'item_price' 				=> $res2->price,
							'item_purchase_price' 		=> $res1->price_per_unit,
							'item_purchase_unit_id' 	=> $unit_id,
							'item_purchase_unit_name' 	=> $unit_name,
							'item_conversion_factor' 	=> $conversion_factor,
							'item_tax_name' 			=> $q3 ? $q3->tax_name : '',
							'item_purchase_qty' 		=> $res1->purchase_qty,
							'item_tax_id' 				=> $tax_id,
							'item_tax' 					=> $q3 ? (float)$q3->tax : 0,
							'item_tax_type' 			=> $res1->tax_type,
							'item_tax_amt' 				=> $res1->tax_amt,
							'item_discount' 			=> $res1->discount_input,
							'item_discount_type' 		=> $res1->discount_type,
							'item_discount_input' 		=> $res1->discount_input,
							'service_bit' 				=> $res2->service_bit,
							'batch_lot' 				=> $res1->batch_lot,
							'barcode' 					=> $res1->barcode,
							'expire_date' 				=> $res1->expire_date,
							'mfg_date' 					=> $res1->mfg_date,
							'received_qty' 				=> $res1->received_qty,
							'serial_number' 				=> $res1->sold_serial_number,
							'imei_number' 				=> $res1->sold_imei_number,
							'unit_identities' 			=> trim($unit_identity_text),
							'track_serial' 				=> $res2->track_serial ?? 0,
							'track_imei' 				=> $res2->track_imei ?? 0,
							'warranty_months' 		=> $res2->warranty_months ?? 0,
						);

			$result = $this->return_row_with_data($rowcount++,$info);
		}
		return $result;
	}

	public function return_row_with_data($rowcount,$info){
		$item_id = isset($info['item_id']) ? $info['item_id'] : '';
		$description = isset($info['description']) ? $info['description'] : '';
		$item_name = isset($info['item_name']) ? $info['item_name'] : '';
		$item_available_qty = isset($info['item_available_qty']) ? $info['item_available_qty'] : '';
		$item_price = isset($info['item_price']) ? $info['item_price'] : '';
		$item_purchase_price = isset($info['item_purchase_price']) ? $info['item_purchase_price'] : '';
		$item_tax_name = isset($info['item_tax_name']) ? $info['item_tax_name'] : '';
		$item_purchase_qty = isset($info['item_purchase_qty']) ? $info['item_purchase_qty'] : '';
		$item_tax_id = isset($info['item_tax_id']) ? $info['item_tax_id'] : '';
		$item_tax = isset($info['item_tax']) ? $info['item_tax'] : '';
		$item_tax_type = isset($info['item_tax_type']) ? $info['item_tax_type'] : '';
		$item_tax_amt = isset($info['item_tax_amt']) ? $info['item_tax_amt'] : '';
		$item_discount = isset($info['item_discount']) ? $info['item_discount'] : '';
		$item_discount_type = isset($info['item_discount_type']) ? $info['item_discount_type'] : '';
		$item_discount_input = isset($info['item_discount_input']) ? $info['item_discount_input'] : '';
		$service_bit = isset($info['service_bit']) ? $info['service_bit'] : '';
		$batch_lot = isset($info['batch_lot']) ? $info['batch_lot'] : '';
		$barcode = isset($info['barcode']) ? $info['barcode'] : '';
		$expire_date = isset($info['expire_date']) ? $info['expire_date'] : '';
		$mfg_date = isset($info['mfg_date']) ? $info['mfg_date'] : '';
		$received_qty = isset($info['received_qty']) ? $info['received_qty'] : '';
		$serial_number = isset($info['serial_number']) ? $info['serial_number'] : '';
		$imei_number = isset($info['imei_number']) ? $info['imei_number'] : '';
		$unit_identities = isset($info['unit_identities']) ? (string)$info['unit_identities'] : '';
		$track_serial = isset($info['track_serial']) ? $info['track_serial'] : 0;
		$track_imei = isset($info['track_imei']) ? $info['track_imei'] : 0;
		$warranty_months = isset($info['warranty_months']) ? (int)$info['warranty_months'] : 0;

		// Purchase unit selection (Pack/Piece/Carton) for multi-unit selling
		$item_purchase_unit_id = isset($info['item_purchase_unit_id']) ? $info['item_purchase_unit_id'] : null;
		$item_purchase_unit_name = isset($info['item_purchase_unit_name']) ? $info['item_purchase_unit_name'] : '';
		$item_conversion_factor = isset($info['item_conversion_factor']) ? (float)$info['item_conversion_factor'] : 1;
		$item_conversion_factor = ($item_conversion_factor > 0) ? $item_conversion_factor : 1;

		$store_id = get_current_store_id();
		// Pharmacy receiving always needs batch/expiry capture for traceability
		// and FEFO. Keep the section visible even if an older store has stale
		// feature-flag JSON that reports the pharmacy capability as inactive.
		$is_pharmacy_store = $this->_is_pharmacy_store($store_id);
		$unit_options = '';
		$multi_unit_selling_enabled = mp_feature_enabled('multi_unit_selling') && $this->db->table_exists('db_item_selling_units');
		if($multi_unit_selling_enabled && !empty($item_id)){
			if(!isset($this->selling_units)) $this->load->model('item_selling_units_model','selling_units');
			$selling_units = $this->selling_units->get_units($item_id, $store_id, 0);
			if(empty($selling_units)){
				// If this is a variant child, get parent's template units and convert to child if needed
				$item_parent = $this->db->where('id',$item_id)->get('db_items')->row();
				if($item_parent && !empty($item_parent->parent_id)){
					$selling_units = $this->selling_units->get_units($item_parent->parent_id, $store_id, 1);
				}
			}
			// Always include the base/stock unit as a fallback option
			$item_base = $this->db->select('unit_id')->where('id',$item_id)->get('db_items')->row();
			$base_unit_id = $item_base ? $item_base->unit_id : null;
			$base_unit_name = $base_unit_id ? ($this->db->select('unit_name, shortcode')->where('id',$base_unit_id)->get('db_units')->row()->shortcode ?? $this->db->select('unit_name')->where('id',$base_unit_id)->get('db_units')->row()->unit_name) : 'Piece';
			$base_price_per_unit = ($item_conversion_factor > 0) ? ((float)$item_purchase_price / $item_conversion_factor) : (float)$item_purchase_price;
			$base_found = false;
			foreach($selling_units as $su){
				if($su->unit_id == $base_unit_id && $su->conversion_factor == 1){ $base_found = true; }
				$selected = ($item_purchase_unit_id == $su->unit_id) ? 'selected' : '';
				$label = ($su->unit_shortcode ? $su->unit_shortcode : $su->unit_name).' (x'.$su->conversion_factor.')';
				$unit_options .= "<option value='".$su->unit_id."' data-unit-name='".(($su->unit_shortcode ? $su->unit_shortcode : $su->unit_name))."' data-conversion='".$su->conversion_factor."' data-purchase-price='".$su->purchase_price."' $selected>".$label."</option>";
			}
			if(!$base_found && !empty($base_unit_id)){
				$selected = ($item_purchase_unit_id == $base_unit_id) ? 'selected' : '';
				$unit_options = "<option value='".$base_unit_id."' data-unit-name='".$base_unit_name."' data-conversion='1' data-purchase-price='".$base_price_per_unit."' ".$selected.">".$base_unit_name." (x1)</option>".$unit_options;
			}
		}
		$show_unit_select = $multi_unit_selling_enabled && !empty($unit_options);

		$item_unit_cost = $item_purchase_price+$item_tax_amt;
		$item_amount = $item_unit_cost * $item_purchase_qty;

		?>
            <!-- PURCHASE ITEM CARD (compact) -->
            <div class="mp-purchase-item" id="row_<?=$rowcount;?>" data-row="<?=$rowcount;?>">
               <div class="mp-pi-head">
                  <div class="mp-pi-icon"><i class="fa fa-cube"></i></div>
                  <div class="mp-pi-name">
                     <a id="td_data_<?=$rowcount;?>_1" href="javascript:void()" onclick="show_purchase_item_modal(<?=$rowcount;?>)" title=""><?=$item_name;?></a>
                     <div class="mp-pi-meta"><?=$item_tax_name;?></div>
                  </div>
                  <div class="mp-pi-total">
                     <small>Total</small>
                     <span id="td_data_<?=$rowcount;?>_9_display"><?=store_number_format($item_amount,true);?></span>
                  </div>
                  <a class="mp-pi-del fa fa-trash" onclick="removerow(<?=$rowcount;?>)" title="Delete" name="td_data_<?=$rowcount;?>_16" id="td_data_<?=$rowcount;?>_16"></a>
               </div>
               <div class="mp-pi-body">
                  <!-- Purchase Unit -->
                  <?php if($show_unit_select): ?>
                  <div class="mp-pi-field">
                     <label>Purchase Unit</label>
                     <select class="form-control" id="purchase_unit_id_<?=$rowcount;?>" name="purchase_unit_id_<?=$rowcount;?>" onchange="change_purchase_unit(<?=$rowcount;?>)" style="width:100%;padding:6px;">
                        <?=$unit_options;?>
                     </select>
                  </div>
                  <?php endif; ?>
                  <!-- Qty -->
                  <div class="mp-pi-field">
                     <label>Qty</label>
                     <div class="mp-qty">
                        <button onclick="decrement_qty(<?=$rowcount;?>)" type="button" class="btn-qty"><i class="fa fa-minus text-danger"></i></button>
                        <input type="text" value="<?=format_qty($item_purchase_qty);?>" class="qty-input" onkeyup="calculate_tax(<?=$rowcount;?>)" id="td_data_<?=$rowcount;?>_3" name="td_data_<?=$rowcount;?>_3">
                        <button onclick="increment_qty(<?=$rowcount;?>)" type="button" class="btn-qty"><i class="fa fa-plus text-success"></i></button>
                     </div>
                  </div>
                  <!-- Purchase Price -->
                  <div class="mp-pi-field">
                     <label>Cost Price</label>
                     <input type="text" name="td_data_<?=$rowcount;?>_4" id="td_data_<?=$rowcount;?>_4" class="form-control only_currency" onkeyup="calculate_tax(<?=$rowcount;?>)" value="<?=store_number_format($item_purchase_price,0);?>">
                  </div>
                  <!-- Discount -->
                  <div class="mp-pi-field">
                     <label>Discount</label>
                     <input type="text" data-toggle="tooltip" title="Click to Change" name="td_data_<?=$rowcount;?>_8" id="td_data_<?=$rowcount;?>_8" class="form-control only_currency item_discount" value="<?=store_number_format($item_discount,0);?>" onclick="show_purchase_item_modal(<?=$rowcount;?>)" readonly>
                  </div>
                  <!-- Tax Amount -->
                  <div class="mp-pi-field">
                     <label>Tax</label>
                     <input type="text" name="td_data_<?=$rowcount;?>_5" id="td_data_<?=$rowcount;?>_5" class="form-control only_currency" readonly value="<?=store_number_format($item_tax_amt,0);?>">
                  </div>
                  <!-- Total -->
                  <div class="mp-pi-field">
                     <label>Total</label>
                     <input type="text" name="td_data_<?=$rowcount;?>_9" id="td_data_<?=$rowcount;?>_9" class="form-control only_currency" title="Total" readonly value="<?=store_number_format($item_amount,0);?>">
                  </div>
               </div>
               <!-- Hidden inputs -->
               <input type="hidden" id="tr_available_qty_<?=$rowcount;?>_13" value="<?=$item_available_qty;?>">
               <input type="hidden" id="tr_item_id_<?=$rowcount;?>" name="tr_item_id_<?=$rowcount;?>" value="<?=$item_id;?>">
               <input type="hidden" id="tr_tax_type_<?=$rowcount;?>" name="tr_tax_type_<?=$rowcount;?>" value="<?=$item_tax_type;?>">
               <input type="hidden" id="tr_tax_id_<?=$rowcount;?>" name="tr_tax_id_<?=$rowcount;?>" value="<?=$item_tax_id;?>">
               <input type="hidden" id="tr_tax_value_<?=$rowcount;?>" name="tr_tax_value_<?=$rowcount;?>" value="<?=$item_tax;?>">
               <input type="hidden" id="description_<?=$rowcount;?>" name="description_<?=$rowcount;?>" value="<?=$description;?>">
               <input type="hidden" id="service_bit_<?=$rowcount;?>" name="service_bit_<?=$rowcount;?>" value="<?=$service_bit;?>">
               <input type="hidden" id="item_discount_type_<?=$rowcount;?>" name="item_discount_type_<?=$rowcount;?>" value="<?=$item_discount_type;?>">
               <input type="hidden" id="item_discount_input_<?=$rowcount;?>" name="item_discount_input_<?=$rowcount;?>" value="<?=store_number_format($item_discount_input,0);?>">
               <!-- Purchase unit hidden fields -->
               <input type="hidden" id="purchase_unit_name_<?=$rowcount;?>" name="purchase_unit_name_<?=$rowcount;?>" value="<?=htmlspecialchars($item_purchase_unit_name);?>">
               <input type="hidden" id="purchase_unit_conversion_<?=$rowcount;?>" name="purchase_unit_conversion_<?=$rowcount;?>" value="<?=$item_conversion_factor;?>">
               <!-- Hidden fields for JS compatibility -->
               <input type="hidden" id="td_data_<?=$rowcount;?>_10" name="td_data_<?=$rowcount;?>_10" value="<?=store_number_format($item_unit_cost,0);?>">
               <span style="display:none;" id="td_data_<?=$rowcount;?>_15"><?=$item_tax_name;?></span>

			   <?php if($is_pharmacy_store || mp_feature_enabled('batch_tracking') || $batch_lot || $barcode || $expire_date || $mfg_date || $received_qty || $serial_number || $imei_number || $track_serial || $track_imei || $warranty_months){ ?>
			   <button type="button" class="mp-pi-expand<?= $is_pharmacy_store ? ' expanded' : ''; ?>"><i class="fa fa-chevron-down"></i> <?= $is_pharmacy_store ? 'Batch / Expiry Details' : 'Additional Details'; ?></button>

               <!-- BATCH / RECEIPT ROW -->
			   <div class="mp-pi-advanced<?= $is_pharmacy_store ? ' expanded' : ''; ?>" id="row_<?=$rowcount;?>_batch">
                  <div class="mp-pi-advanced-grid">
                     <div class="mp-pi-field">
                        <?php $dot_entry = mp_vehicle_register_mode(); ?>
                        <label><?= $dot_entry ? 'DOT code' : 'Batch/Lot'; ?></label>
                        <input type="text" name="batch_lot_<?=$rowcount;?>" id="batch_lot_<?=$rowcount;?>" class="form-control" value="<?=$batch_lot;?>" placeholder="<?= $dot_entry ? 'Last 4 digits, e.g. 2324' : 'Batch/Lot'; ?>">
                     </div>
                     <div class="mp-pi-field">
                        <label>Barcode</label>
                        <input type="text" name="barcode_<?=$rowcount;?>" id="barcode_<?=$rowcount;?>" class="form-control" value="<?=$barcode;?>" placeholder="Barcode">
                     </div>
				   <?php if($track_serial || $track_imei || $warranty_months || $serial_number || $imei_number){ ?>
					 <div class="mp-pi-field" style="grid-column:1/-1;">
						<label>Device identities <small>(one row per received unit)</small></label>
						<textarea name="unit_identities_<?=$rowcount;?>" id="unit_identities_<?=$rowcount;?>" class="form-control" rows="4" placeholder="Serial number | IMEI 1 | IMEI 2"><?=htmlspecialchars($unit_identities);?></textarea>
						<small>Paste one device per line. Separate Serial, IMEI 1 and IMEI 2 with a tab, comma, or |. A dual-SIM phone is still one unit.</small>
					 </div>
                     <?php } ?>
                     <div class="mp-pi-field">
                        <label>Rcv Qty</label>
                        <input type="text" name="received_qty_<?=$rowcount;?>" id="received_qty_<?=$rowcount;?>" class="form-control" value="<?=($received_qty!=='' && $received_qty!==null) ? format_qty($received_qty) : '';?>" placeholder="Received">
                     </div>
                     <div class="mp-pi-field">
                        <label>Expiry</label>
                        <input type="text" name="expire_date_<?=$rowcount;?>" id="expire_date_<?=$rowcount;?>" class="form-control datepicker" value="<?=is_valid_date($expire_date) ? show_date($expire_date) : ''?>" placeholder="Expiry" readonly>
                     </div>
                     <div class="mp-pi-field">
                        <label>MFG Date</label>
                        <input type="text" name="mfg_date_<?=$rowcount;?>" id="mfg_date_<?=$rowcount;?>" class="form-control datepicker" value="<?=is_valid_date($mfg_date) ? show_date($mfg_date) : ''?>" placeholder="MFG Date" readonly>
                     </div>
                  </div>
               </div>
               <?php } ?>
            </div>
	<?php

	}

	public function show_pay_now_modal($purchase_id){
		$q1=$this->db->query("select * from db_purchase where id=$purchase_id");
		$res1=$q1->row();
		$supplier_id = $res1->supplier_id;
		$q2=$this->db->query("select * from db_suppliers where id=$supplier_id");
		$res2=$q2->row();

		$supplier_name=$res2->supplier_name;
	    $supplier_mobile=$res2->mobile;
	    $supplier_phone=$res2->phone;
	    $supplier_email=$res2->email;
	    $supplier_state=$res2->state_id;
	    $supplier_address=$res2->address;
	    $supplier_postcode=$res2->postcode;
	    $supplier_gst_no=$res2->gstin;
	    $supplier_tax_number=$res2->tax_number;
	    $supplier_opening_balance=$res2->opening_balance;

	    $purchase_date=$res1->purchase_date;
	    $reference_no=$res1->reference_no;
	    $purchase_code=$res1->purchase_code;
	    $purchase_note=$res1->purchase_note;
	    $grand_total=$res1->grand_total;
	    $paid_amount=$res1->paid_amount;
	    $due_amount =$grand_total - $paid_amount;

	    $supplier_country = $this->db->query("select country from db_country where id=".$res2->country_id)->row()->country;
	    if(!empty($supplier_state)){
    		$supplier_state = $this->db->query("select state from db_states where id=".$res2->state_id)->row()->state;
    	}


		?>
		<div class="modal fade" id="pay_now">
		  <div class="modal-dialog ">
		    <div class="modal-content">
		      <div class="modal-header header-custom">
		        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
		          <span aria-hidden="true">&times;</span></button>
		        <h4 class="modal-title text-center"><?= $this->lang->line('payments'); ?></h4>
		      </div>
		      <div class="modal-body">
		        
		    <div class="row">
		      <div class="col-md-12">
		      	<div class="row invoice-info">
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('supplier_details'); ?>
			          <address>
			            <strong><?php echo  $supplier_name; ?></strong><br>
			            <?php echo (!empty(trim($supplier_mobile))) ? $this->lang->line('mobile').": ".$supplier_mobile."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_phone))) ? $this->lang->line('phone').": ".$supplier_phone."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_email))) ? $this->lang->line('email').": ".$supplier_email."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_gst_no))) ? $this->lang->line('gst_number').": ".$supplier_gst_no."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_tax_number))) ? $this->lang->line('tax_number').": ".$supplier_tax_number."<br>" : '';?>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('purchase_details'); ?>:
			          <address>
			            <b><?= $this->lang->line('invoice'); ?> #<?php echo  $purchase_code; ?></b><br>
			            <b><?= $this->lang->line('date'); ?> :<?php echo  show_date($purchase_date); ?></b><br>
			            <b><?= $this->lang->line('grand_total'); ?> :<?php echo $grand_total; ?></b><br>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <b><?= $this->lang->line('paid_amount'); ?> :<span><?php echo number_format($paid_amount,decimals(),'.',''); ?></span></b><br>
			          <b><?= $this->lang->line('due_amount'); ?> :<span id='due_amount_temp'><?php echo number_format($due_amount,decimals(),'.',''); ?></span></b><br>
			         
			        </div>
			        <!-- /.col -->
			      </div>
			      <!-- /.row -->
		      </div>
		      <div class="col-md-12">
		        <div>
		        <input type="hidden" name="payment_row_count" id='payment_row_count' value="1">
		        <div class="col-md-12  payments_div">
		          <div class="box box-solid bg-gray">
		            <div class="box-body">
		              <div class="row">
		         		<div class="col-md-6">
		                  <div class="">
		                  <label for="payment_date"><?= $this->lang->line('date'); ?></label>
		                    <div class="input-group date">
			                      <div class="input-group-addon">
			                      <i class="fa fa-calendar"></i>
			                      </div>
			                      <input type="text" class="form-control pull-right datepicker" value="<?= show_date(date("d-m-Y")); ?>" id="payment_date" name="payment_date" readonly>
			                    </div>
		                      <span id="payment_date_msg" style="display:none" class="text-danger"></span>
		                </div>
		               </div>
		                <div class="col-md-6">
		                  <div class="">
		                  <label for="amount"><?= $this->lang->line('amount'); ?></label>
		                    <input type="text" class="form-control text-right paid_amt" id="amount" name="amount" placeholder="" value="<?=$due_amount;?>" onkeyup="calculate_payments()">
		                      <span id="amount_msg" style="display:none" class="text-danger"></span>
		                </div>
		               </div>
		                <div class="col-md-6">
		                  <div class="">
		                    <label for="payment_type"><?= $this->lang->line('payment_type'); ?></label>
		                    <select class="form-control" id='payment_type' name="payment_type">
		                      <?php
		                        $q1=$this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
		                         if($q1->num_rows()>0){
		                             foreach($q1->result() as $res1){
		                             echo "<option value='".$res1->payment_type."'>".$res1->payment_type ."</option>";
		                           }
		                         }
		                         else{
		                            echo "No Records Found";
		                         }
		                        ?>
		                    </select>
		                    <span id="payment_type_msg" style="display:none" class="text-danger"></span>
		                  </div>
		                </div>
		                <div class="col-md-6">
		                  <div class="">
		                    <label for="account_id"><?= $this->lang->line('account'); ?></label>
		                    <select class="form-control" id='account_id' name="account_id">
		                      <?php
                                echo '<option value="">-None-</option>'; 
                                echo get_accounts_select_list();
                                ?>
		                    </select>
		                    <span id="account_id_msg" style="display:none" class="text-danger"></span>
		                  </div>
		                </div>
		            <div class="clearfix"></div>
		        </div>  
		        <div class="row">
		               <div class="col-md-12">
		                  <div class="">
		                    <label for="payment_note"><?= $this->lang->line('payment_note'); ?></label>
		                    <textarea type="text" class="form-control" id="payment_note" name="payment_note" placeholder="" ></textarea>
		                    <span id="payment_note_msg" style="display:none" class="text-danger"></span>
		                  </div>
		               </div>
		                
		            <div class="clearfix"></div>
		        </div>   
		        </div>
		        </div>
		      </div><!-- col-md-12 -->
		    </div>
		      </div><!-- col-md-9 -->
		      <!-- RIGHT HAND -->
		    </div>
		      </div>
		      <div class="modal-footer">
		      	<input type="hidden" id="supplier_id" value="<?=$supplier_id?>">
		        <button type="button" class="btn btn-default btn-lg" data-dismiss="modal">Close</button>
		        <button type="button" onclick="save_payment(<?=$purchase_id;?>)" class="btn bg-green btn-lg place_order btn-lg payment_save">Save<i class="fa  fa-check "></i></button>
		      </div>
		    </div>
		    <!-- /.modal-content -->
		  </div>
		  <!-- /.modal-dialog -->
		</div>
		<?php
	}

	public function save_payment(){
		$amount = $this->input->post('amount', TRUE);
		$payment_type = $this->input->post('payment_type', TRUE);
		$payment_date = $this->input->post('payment_date', TRUE);
		$payment_note = $this->input->post('payment_note', TRUE);
		$purchase_id = $this->input->post('purchase_id', TRUE);
		$supplier_id = $this->input->post('supplier_id', TRUE);
		$account_id = $this->input->post('account_id', TRUE);
		//print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();
    	if($amount=='' || $amount==0){$amount=null;}
		if($amount>0 && !empty($payment_type)){

			$payment_code=get_init_code('purchase_payment');

			$purchasepayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_purchasepayments'),
					'purchase_id' 		=> $purchase_id, 
					'payment_date'		=> system_fromatted_date($payment_date),//Current Payment with Purchase entry
					'payment_type' 		=> $payment_type,
					'payment' 			=> $amount,
					'payment_note' 		=> $payment_note,
					'created_date' 		=> $CUR_DATE,
    				'created_time' 		=> $CUR_TIME,
    				'created_by' 		=> $CUR_USERNAME,
    				'system_ip' 		=> $SYSTEM_IP,
    				'system_name' 		=> $SYSTEM_NAME,
    				'status' 			=> 1,
    				'account_id' 		=> (empty($account_id)) ? null : $account_id,
    				'supplier_id' 		=> $supplier_id,
				);
			$purchasepayments_entry['store_id']=$this->db->select("store_id")->where('id',$purchase_id)->get('db_purchase')->row()->store_id;
			$q3 = $this->db->insert('db_purchasepayments', $purchasepayments_entry);
			//Set the payment to specified account
			if(!empty($account_id)){
				//ACCOUNT INSERT
				$insert_bit = insert_account_transaction(array(
															'transaction_type'  	=> 'PURCHASE PAYMENT',
															'reference_table_id'  	=> $this->db->insert_id(),
															'debit_account_id'  	=> $account_id,
															'credit_account_id'  	=> null,
															'debit_amt'  			=> $amount,
															'credit_amt'  			=> 0,
															'process'  				=> 'SAVE',
															'note'  				=> $payment_note,
															'transaction_date'  	=> $CUR_DATE,
															'payment_code'  		=> $payment_code,
															'customer_id'  			=> null,
															'supplier_id'  			=> $supplier_id,
													));
				if(!$insert_bit){
					return "failed";
				}
			}
			//end
		}
		else{
			return "Please Enter Valid Amount!";
		}
		
		$q10=$this->update_purchase_payment_status($purchase_id);
		if($q10!=1){
			return "failed";
		}
		return "success";

	}
	
	public function view_payments_modal($purchase_id){
		$q1=$this->db->query("select * from db_purchase where id=$purchase_id");
		$res1=$q1->row();
		$supplier_id = $res1->supplier_id;
		$q2=$this->db->query("select * from db_suppliers where id=$supplier_id");
		$res2=$q2->row();

		$supplier_name=$res2->supplier_name;
	    $supplier_mobile=$res2->mobile;
	    $supplier_phone=$res2->phone;
	    $supplier_email=$res2->email;
	    $supplier_state=$res2->state_id;
	    $supplier_address=$res2->address;
	    $supplier_postcode=$res2->postcode;
	    $supplier_gst_no=$res2->gstin;
	    $supplier_tax_number=$res2->tax_number;
	    $supplier_opening_balance=$res2->opening_balance;

	    $purchase_date=$res1->purchase_date;
	    $reference_no=$res1->reference_no;
	    $purchase_code=$res1->purchase_code;
	    $purchase_note=$res1->purchase_note;
	    $grand_total=$res1->grand_total;
	    $paid_amount=$res1->paid_amount;
	    $due_amount =$grand_total - $paid_amount;

	    $supplier_country = $this->db->query("select country from db_country where id=".$res2->country_id)->row()->country;
	    $supplier_state=(!empty($supplier_state)) ? $this->db->query("select state from db_states where id=".$res2->state_id)->row()->state : '';
	    

		?>
		<div class="modal fade" id="view_payments_modal">
		  <div class="modal-dialog modal-lg">
		    <div class="modal-content">
		      <div class="modal-header header-custom">
		        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
		          <span aria-hidden="true">&times;</span></button>
		        <h4 class="modal-title text-center"><?= $this->lang->line('payments'); ?></h4>
		      </div>
		      <div class="modal-body">
		        
		    <div class="row">
		      <div class="col-md-12">
		      	<div class="row invoice-info">
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('supplier_details'); ?>
			          <address>
			            <strong><?php echo  $supplier_name; ?></strong><br>
			            <?php echo (!empty(trim($supplier_mobile))) ? $this->lang->line('mobile').": ".$supplier_mobile."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_phone))) ? $this->lang->line('phone').": ".$supplier_phone."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_email))) ? $this->lang->line('email').": ".$supplier_email."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_gst_no))) ? $this->lang->line('gst_number').": ".$supplier_gst_no."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_tax_number))) ? $this->lang->line('tax_number').": ".$supplier_tax_number."<br>" : '';?>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			         <?= $this->lang->line('purchase_details'); ?>:
			          <address>
			            <b><?= $this->lang->line('invoice'); ?> #<?php echo  $purchase_code; ?></b><br>
			            <b><?= $this->lang->line('date'); ?> :<?=  show_date($purchase_date); ?></b><br>
			            <b><?= $this->lang->line('grand_total'); ?> :<?php echo $grand_total; ?></b><br>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <b><?= $this->lang->line('paid_amount'); ?> :<span><?php echo number_format($paid_amount,decimals(),'.',''); ?></span></b><br>
			          <b><?= $this->lang->line('due_amount'); ?> :<span id='due_amount_temp'><?php echo number_format($due_amount,decimals(),'.',''); ?></span></b><br>
			         
			        </div>
			        <!-- /.col -->
			      </div>
			      <!-- /.row -->
		      </div>
		      <div class="col-md-12">
		       
		     
		              <div class="row">
		         		<div class="col-md-12">
		                  
		                      <table class="table table-bordered">
                                  <thead>
                                  <tr class="bg-primary">
                                    <th>#</th>
                                    <th><?= $this->lang->line('payment_date'); ?></th>
                                    <th><?= $this->lang->line('payment'); ?></th>
                                    <th><?= $this->lang->line('payment_type'); ?></th>
                                    <th><?= $this->lang->line('account'); ?></th>
                                    <th><?= $this->lang->line('payment_note'); ?></th>
                                    <th><?= $this->lang->line('created_by'); ?></th>
                                    <th><?= $this->lang->line('action'); ?></th>
                                  </tr>
                                </thead>
                                <tbody>
                                	<?php
                                	$q1=$this->db->query("select * from db_purchasepayments where purchase_id=$purchase_id");
									$i=1;
									$str = '';
									if($q1->num_rows()>0){
										foreach ($q1->result() as $res1) {
											echo "<tr>";
											echo "<td>".$i++."</td>";
											echo "<td>".show_date($res1->payment_date)."</td>";
											echo "<td>".$res1->payment."</td>";
											echo "<td>".$res1->payment_type."</td>";
											echo "<td>".get_account_name($res1->account_id)."</td>";
											echo "<td>".$res1->payment_note."</td>";
											echo "<td>".ucfirst($res1->created_by)."</td>";
										
											echo "<td><a onclick='delete_purchase_payment(".$res1->id.")' class='pointer btn  btn-danger' ><i class='fa fa-trash'></i></</td>";	
											echo "</tr>";
										}
									}
									else{
										echo "<tr><td colspan='7' class='text-danger text-center'>No Records Found</td></tr>";
									}
									?>
                                </tbody>
                            </table>
		               
		               </div>
		            <div class="clearfix"></div>
		        </div>    
		       
		     
		   
		      </div><!-- col-md-9 -->
		      <!-- RIGHT HAND -->
		    </div>
		      </div>
		      <div class="modal-footer">
		        <button type="button" class="btn btn-default btn-lg" data-dismiss="modal">Close</button>
		        
		      </div>
		    </div>
		    <!-- /.modal-content -->
		  </div>
		  <!-- /.modal-dialog -->
		</div>
		<?php
	}

	public function show_change_status_modal($purchase_id){
		$q1=$this->db->query("select * from db_purchase where id=$purchase_id");
		$res1=$q1->row();
		$current_status = $res1->purchase_status;
		$purchase_code = $res1->purchase_code;

		$q2=$this->db->query("select * from db_purchaseitems where purchase_id=$purchase_id");
		?>
		<div class="modal fade" id="change_status_modal">
		  <div class="modal-dialog modal-lg">
		    <div class="modal-content">
		      <div class="modal-header">
		        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
		          <span aria-hidden="true">&times;</span></button>
		        <h4 class="modal-title">Change Purchase Status — <?= $purchase_code; ?></h4>
		      </div>
		      <div class="modal-body">
		        <form id="change-status-form">
		        <input type="hidden" name="purchase_id" id="cs_purchase_id" value="<?= $purchase_id; ?>">
		        <div class="row">
		          <div class="col-md-6">
		            <div class="form-group">
		              <label>Current Status</label>
		              <input type="text" class="form-control" value="<?= $current_status; ?>" readonly>
		            </div>
		          </div>
		          <div class="col-md-6">
		            <div class="form-group">
		              <label>New Status <span class="text-danger">*</span></label>
		              <select class="form-control" name="new_status" id="cs_new_status" onchange="toggle_cs_batch_fields()">
		                <option value="Draft">Draft (Requisition)</option>
		                <option value="Ordered">Ordered (PO)</option>
		                <option value="Partially Received">Partially Received</option>
		                <option value="Received">Received & Completed</option>
		              </select>
		            </div>
		          </div>
		        </div>

		        <div id="cs_batch_section" style="display:none;">
		          <hr>
		          <h4 class="text-orange"><i class="fa fa-barcode"></i> Enter Receipt / Batch Details</h4>
		          <div class="table-responsive">
		            <table class="table table-bordered table-hover">
		              <thead class="bg-primary">
		                <tr>
		                  <th>Item</th>
		                  <th style="width:12%">Ordered Qty</th>
		                  <th style="width:15%">Received Qty</th>
		                  <th style="width:15%">Batch/Lot</th>
		                  <th style="width:15%">Barcode</th>
		                  <th style="width:12%">Expiry</th>
				          <th style="width:12%">MFG Date</th>
				          <th>Serial / IMEI per unit</th>
		                </tr>
		              </thead>
		              <tbody>
			        <?php foreach($q2->result() as $res2):
			          $tracked_item = $this->db->select('item_name,track_serial,track_imei,warranty_months,sales_price,mrp')->where('id',(int)$res2->item_id)->get('db_items')->row();
			          $item_name = $tracked_item->item_name ?? '';
			          $unit_identity_text = '';
						if ($tracked_item && ((int)$tracked_item->track_serial || (int)$tracked_item->track_imei || (int)$tracked_item->warranty_months>0) && $this->db->field_exists('purchaseitems_id','db_item_barcodes')) {
			            $known_units = $this->db->where('purchaseitems_id',(int)$res2->id)->order_by('id','ASC')->get('db_item_barcodes')->result();
			            foreach ($known_units as $known_unit) $unit_identity_text .= (string)($known_unit->serial_number ?? '')." | ".(string)($known_unit->imei_number ?? '')." | ".(string)($known_unit->imei_number_2 ?? '')."\n";
			          }
		                ?>
		                <tr>
		                  <td>
		                    <?= $item_name; ?>
		                    <input type="hidden" name="cs_item_id[]" value="<?= $res2->item_id; ?>">
		                    <input type="hidden" name="cs_item_row_id[]" value="<?= $res2->id; ?>">
		                  </td>
		                  <td><?= format_qty($res2->purchase_qty); ?></td>
		                  <td>
		                    <input type="text" name="cs_received_qty[]" class="form-control text-center cs-received-qty" value="<?= ($res2->received_qty!==null && $res2->received_qty!=='') ? format_qty($res2->received_qty) : format_qty($res2->purchase_qty); ?>">
		                  </td>
		                  <td>
		                    <input type="text" name="cs_batch_lot[]" class="form-control text-center" value="<?= $res2->batch_lot; ?>" placeholder="Batch/Lot">
		                  </td>
		                  <td>
		                    <input type="text" name="cs_barcode[]" class="form-control text-center" value="<?= $res2->barcode; ?>" placeholder="Barcode">
		                  </td>
		                  <td>
		                    <input type="text" name="cs_expire_date[]" class="form-control text-center datepicker" value="<?= is_valid_date($res2->expire_date) ? show_date($res2->expire_date) : ''; ?>" placeholder="dd-mm-yyyy" readonly>
		                  </td>
		                  <td>
		                    <input type="text" name="cs_mfg_date[]" class="form-control text-center datepicker" value="<?= is_valid_date($res2->mfg_date) ? show_date($res2->mfg_date) : ''; ?>" placeholder="dd-mm-yyyy" readonly>
		                  </td>
		                  <td>
					            <?php if($tracked_item && ((int)$tracked_item->track_serial || (int)$tracked_item->track_imei || (int)$tracked_item->warranty_months>0)): ?>
		                    <textarea name="cs_unit_identities[]" class="form-control cs-unit-identities" rows="3" placeholder="Serial | IMEI 1 | IMEI 2"><?= htmlspecialchars(trim($unit_identity_text)); ?></textarea>
		                    <small>One row per received device. Tabs, commas, or | separate columns.</small>
		                    <?php else: ?><input type="hidden" name="cs_unit_identities[]" value=""><?php endif; ?>
		                  </td>
		                </tr>
		                <?php endforeach; ?>
		              </tbody>
		            </table>
		          </div>
		        </div>
		        </form>
		      </div>
		      <div class="modal-footer">
		        <button type="button" class="btn btn-warning" data-dismiss="modal">Close</button>
		        <button type="button" class="btn btn-primary" id="btn_change_status_save">Update Status</button>
		      </div>
		    </div>
		  </div>
		</div>
		<script>
		function toggle_cs_batch_fields(){
		  var status = $("#cs_new_status").val();
		  if(status == 'Partially Received' || status == 'Received'){
		    $("#cs_batch_section").show();
		    if(status == 'Received'){
		      $(".cs-received-qty").each(function(){
		        $(this).prop('readonly', true);
		      });
		    } else {
		      $(".cs-received-qty").each(function(){
		        $(this).prop('readonly', false);
		      });
		    }
		  } else {
		    $("#cs_batch_section").hide();
		  }
		}
		// Initialize datepickers inside modal
		$('#change_status_modal .datepicker').datepicker({
		    autoclose: true,
		    format: 'dd-mm-yyyy',
		    todayHighlight: true
		});
		</script>
		<?php
	}

	public function change_status(){
		$purchase_id = $this->input->post('purchase_id', TRUE);
		$new_status = $this->input->post('new_status', TRUE);
		$item_row_ids = $this->input->post('cs_item_row_id', TRUE);
		$received_qtys = $this->input->post('cs_received_qty', TRUE);
		$batch_lots = $this->input->post('cs_batch_lot', TRUE);
		$barcodes = $this->input->post('cs_barcode', TRUE);
		$expire_dates = $this->input->post('cs_expire_date', TRUE);
		$mfg_dates = $this->input->post('cs_mfg_date', TRUE);
		$unit_identity_texts = $this->input->post('cs_unit_identities', TRUE) ?: array();

		$this->db->trans_begin();
		$purchaseHeader = $this->db->select('warehouse_id, purchase_status, reference_no, store_id')->where('id', (int)$purchase_id)->get('db_purchase')->row();
		$warehouse_id = (int)($purchaseHeader->warehouse_id ?? 0);
		// The shelf is read before the receipt is reversed or taken on again, so
		// the trail can say what this status change did to the stock.
		$audit_shelf_before = $purchaseHeader ? $this->_auditPurchaseShelf((int)$purchase_id) : array();
		if (!$purchaseHeader || !$this->_reverse_purchase_batch_receipts($purchase_id, $warehouse_id)) {
			$this->db->trans_rollback();
			return 'Cannot change this purchase status because its received batch stock has already been used or is inconsistent. Reconcile the batch first.';
		}

		// Update purchase status
		$q1 = $this->db->query("update db_purchase set purchase_status='$new_status' where id=$purchase_id");
		if(!$q1){ $this->db->trans_rollback(); return "failed"; }

		// Update items if status is Partially Received or Received
		if($new_status == 'Partially Received' || $new_status == 'Received'){
			for($i=0; $i<count($item_row_ids); $i++){
				$row_id = $item_row_ids[$i];
				$item_result = $this->db->where('id',(int)$row_id)->where('purchase_id',(int)$purchase_id)->get('db_purchaseitems');
				if(!$item_result || $item_result->num_rows() == 0){
					$this->db->trans_rollback();
					return "failed";
				}
				$line = $item_result->row();
				$item_id = (int)$line->item_id;
				$purchase_qty = $line->purchase_qty;
				$conversion_factor = (float)($line->conversion_factor ?? 1);
				if($conversion_factor <= 0){ $conversion_factor = 1; }

				$rcv_raw = trim($received_qtys[$i] ?? '');
				$rcv_qty = (!empty($rcv_raw) && is_numeric(str_replace(',','',$rcv_raw))) ? (float)str_replace(',','',$rcv_raw) : 0;
				if($new_status == 'Received'){
					$rcv_qty = (float)$purchase_qty;
				} elseif ($rcv_qty > (float)$purchase_qty + 0.00001) {
					$this->db->trans_rollback();
					return 'failed: Received quantity cannot exceed the ordered quantity for a purchased line.';
				}
				$base_unit_qty = $rcv_qty * $conversion_factor;
				$item = $this->db->select('track_serial,track_imei,warranty_months,sales_price,mrp')->where('id',$item_id)->get('db_items')->row();
				$tracked = $item && ((int)$item->track_serial || (int)$item->track_imei || (int)$item->warranty_months>0);
				$identities = array();
				if ($tracked && $rcv_qty > 0) {
					$raw_lines = preg_split('/\r\n|\r|\n/', (string)($unit_identity_texts[$i] ?? ''));
					foreach ($raw_lines as $raw_line) {
						$raw_line = trim($raw_line);
						if ($raw_line === '') continue;
						$parts = preg_split('/\s*(?:\||,|\t)\s*/',$raw_line);
						$identities[] = array('serial_number'=>trim((string)($parts[0] ?? '')),'imei_number'=>trim((string)($parts[1] ?? '')),'imei_number_2'=>trim((string)($parts[2] ?? '')));
					}
					if ((int)$base_unit_qty !== $base_unit_qty || count($identities) !== (int)$base_unit_qty) {
						$this->db->trans_rollback(); return 'failed: Enter one identifier row for each received device.';
					}
					$seen_imei_batch=array();
					foreach ($identities as $identity) {
						if(strlen($identity['serial_number'])>100 || strlen($identity['imei_number'])>50 || strlen($identity['imei_number_2'])>50){ $this->db->trans_rollback(); return 'failed: Serial numbers are limited to 100 characters and IMEIs to 50 characters.'; }
						if (((int)$item->track_serial || ((int)$item->warranty_months>0 && (int)$item->track_imei!==1)) && $identity['serial_number'] === '') { $this->db->trans_rollback(); return 'failed: Serial number is required for every received unit.'; }
						if ((int)$item->track_imei && $identity['imei_number'] === '') { $this->db->trans_rollback(); return 'failed: IMEI 1 is required for every received unit.'; }
						$unit_imeis=array_filter(array($identity['imei_number'],$identity['imei_number_2']));
						if(count(array_unique(array_map('strtoupper',$unit_imeis)))!==count($unit_imeis)){ $this->db->trans_rollback(); return 'failed: IMEI 1 and IMEI 2 must be different.'; }
						foreach($unit_imeis as $unit_imei){$key=strtoupper($unit_imei);if(isset($seen_imei_batch[$key])){$this->db->trans_rollback();return 'failed: Duplicate IMEI in received units.';}$seen_imei_batch[$key]=true;}
						foreach (array('serial_number','imei_number','imei_number_2') as $identity_key) {
							$value = $identity[$identity_key]; if ($value === '') continue;
							if ($identity_key === 'imei_number_2' && !$this->db->field_exists('imei_number_2','db_item_barcodes')) continue;
							$this->db->group_start()->where($identity_key,$value);
							if ($identity_key==='imei_number' && $this->db->field_exists('imei_number_2','db_item_barcodes')) $this->db->or_where('imei_number_2',$value);
							if ($identity_key==='imei_number_2') $this->db->or_where('imei_number',$value);
							if ($this->db->group_end()->get('db_item_barcodes')->row()) { $this->db->trans_rollback(); return 'failed: Identifier '.$value.' is already registered.'; }
						}
					}
				}

				$exp_date = (!empty($expire_dates[$i])) ? system_fromatted_date($expire_dates[$i]) : null;
				$mfg_date_val = (!empty($mfg_dates[$i])) ? system_fromatted_date($mfg_dates[$i]) : null;
				$batch_lot_val = (!empty($batch_lots[$i])) ? $batch_lots[$i] : null;
				$barcode_val = (!empty($barcodes[$i])) ? $barcodes[$i] : null;

				$q2 = $this->db->query("update db_purchaseitems set
									purchase_status='$new_status',
									received_qty=$rcv_qty,
									base_unit_qty=$base_unit_qty,
									batch_lot=".($batch_lot_val ? "'$batch_lot_val'" : "null").",
									barcode=".($barcode_val ? "'$barcode_val'" : "null").",
									expire_date=".($exp_date ? "'$exp_date'" : "null").",
									mfg_date=".($mfg_date_val ? "'$mfg_date_val'" : "null")."
									where id=$row_id");
				if(!$q2){ $this->db->trans_rollback(); return "failed"; }

				// Update stock
				$this->load->model('pos_model');
				$q3 = $this->pos_model->update_items_quantity($item_id);
				if(!$q3){ $this->db->trans_rollback(); return "failed"; }

				// Create/update barcode record
				$hasBatchIdentity = !empty($barcode_val) || !empty($batch_lot_val) || !empty($exp_date);
				if ($tracked && $identities && $rcv_qty > 0) {
					foreach ($identities as $identity) {
						$unit = array('item_id'=>$item_id,'barcode'=>'','batch_lot'=>$batch_lot_val,'serial_number'=>$identity['serial_number'] ?: null,'imei_number'=>$identity['imei_number'] ?: null,'warranty_months'=>(int)($item->warranty_months ?? 0),'purchase_price'=>$line->price_per_unit,'sales_price'=>$item->sales_price ?? 0,'mrp'=>$item->mrp ?? 0,'qty'=>1,'expire_date'=>$exp_date,'mfg_date'=>$mfg_date_val,'warehouse_id'=>$warehouse_id,'status'=>1,'created_date'=>date('Y-m-d'),'created_time'=>date('H:i:s'));
						if ($this->db->field_exists('imei_number_2','db_item_barcodes')) $unit['imei_number_2'] = $identity['imei_number_2'] ?: null;
						if ($this->db->field_exists('purchase_id','db_item_barcodes')) $unit['purchase_id'] = (int)$purchase_id;
						if ($this->db->field_exists('purchaseitems_id','db_item_barcodes')) $unit['purchaseitems_id'] = (int)$row_id;
						if (!$this->db->insert('db_item_barcodes',$unit)) { $this->db->trans_rollback(); return 'failed: Could not register received device.'; }
					}
				} elseif($hasBatchIdentity && !empty($rcv_qty) && $rcv_qty > 0){
					$this->db->where('item_id',$item_id);
					if(!empty($barcode_val)) $this->db->where('barcode',$barcode_val);
					if(!empty($batch_lot_val)) $this->db->where('batch_lot',$batch_lot_val);
					if(!empty($exp_date)) $this->db->where('expire_date',$exp_date);
					else $this->db->where('expire_date IS NULL', null, false);
					if(!empty($warehouse_id) && $this->db->field_exists('warehouse_id','db_item_barcodes')) $this->db->where('warehouse_id',$warehouse_id);
					$barcode_exists = $this->db->get('db_item_barcodes')->row();
					if(!empty($barcode_exists)){
						$new_barcode_qty = $barcode_exists->qty + $base_unit_qty;
						$this->db->where('id',$barcode_exists->id)->update('db_item_barcodes', array(
							'qty' => $new_barcode_qty,
							'expire_date' => $exp_date,
							'mfg_date' => $mfg_date_val,
							'status' => 1
						));
					} else {
						$this->db->insert('db_item_barcodes', array(
							'item_id' => $item_id,
							'barcode' => $barcode_val,
							'batch_lot' => $batch_lot_val,
							'qty' => $base_unit_qty,
							'expire_date' => $exp_date,
							'mfg_date' => $mfg_date_val,
							'warehouse_id' => $warehouse_id,
							'created_date' => date('Y-m-d'),
							'created_time' => date('H:i:s'),
							'status' => 1
						));
					}
				}
			}
		} else {
			// For Draft/Ordered: just update purchase_status on items, clear received_qty
			$q4 = $this->db->query("update db_purchaseitems set purchase_status='$new_status', received_qty=null where purchase_id=$purchase_id");
			if(!$q4){ $this->db->trans_rollback(); return "failed"; }
			// Re-calc stock since we may have removed received quantities
			$item_query = $this->db->query("select item_id from db_purchaseitems where purchase_id=$purchase_id");
			if(!$item_query || $item_query->num_rows() == 0){
				$item_ids = array();
			} else {
				$item_ids = $item_query->result_array();
			}
			foreach($item_ids as $itm){
				$this->load->model('pos_model');
				$this->pos_model->update_items_quantity($itm['item_id']);
			}
		}

		// Update supplier due
		$q5=$this->update_purchase_payment_status_by_purchase_id($purchase_id);
		if(!$q5){ $this->db->trans_rollback(); return "failed"; }

		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			return "failed";
		}
		$this->_audit_status_change($purchaseHeader, $purchase_id, $new_status, $audit_shelf_before);
		$this->db->trans_commit();
		$this->session->set_flashdata('success', 'Status updated successfully!');
		return "success";
	}

	/**
	 * Shelf quantities for the products on this order, read while the order
	 * still stands as it does. An unreadable witness is an empty map — never a
	 * refused status change.
	 */
	private function _auditPurchaseShelf($purchase_id){
		try {
			$capture = mp_audit_capture();
			if (!$capture) return array();
			$shelf = array();
			foreach($this->db->select('item_id')->distinct()->where('purchase_id', (int)$purchase_id)
					->where('item_id IS NOT NULL')->get('db_purchaseitems')->result() as $line){
				$shelf[(int)$line->item_id] = $capture->shelf_qty((int)$line->item_id);
			}
			return $shelf;
		} catch (Throwable $e) {
			log_message('error', 'Purchase shelf audit read failed: ' . $e->getMessage());
			return array();
		}
	}

	/**
	 * An order's status is a statement about goods: marking it Received puts
	 * stock on the shelf, marking it Ordered takes the claim back. Both belong
	 * in the trail with the figures that actually moved.
	 */
	private function _audit_status_change($header, $purchase_id, $new_status, array $shelf_before){
		if(!$header || !$purchase_id || !function_exists('mp_audit_log')) return;
		try{
			$capture = mp_audit_capture();
			if (!$capture) return;
			$changes = array();
			$from = trim((string)($header->purchase_status ?? ''));
			$to = trim((string)$new_status);
			if($from !== $to) $changes[] = mp_audit_change('Order status',
				$from === '' ? 'Not recorded' : mp_audit_format_value($from, 'word'),
				mp_audit_format_value($to, 'word'));
			foreach($shelf_before as $item_id => $before){
				$after = $capture->shelf_qty($item_id);
				if($after === null || $before === null) continue;
				if(abs((float)$before - (float)$after) < 0.0000001) continue;
				$changes[] = mp_audit_change($capture->item_name($item_id),
					mp_audit_format_value($before, 'qty'), mp_audit_format_value($after, 'qty'));
			}
			if(!$changes) return;
			$code = trim((string)($header->reference_no ?? ''));
			$capture->event((int)($header->store_id ?? get_current_store_id()), 'procurement', 'status_changed',
				(int)$purchase_id, $code !== '' ? 'Purchase ' . $code : 'A purchase order', $changes,
				$from === $to ? 'The order was re-confirmed as ' . mp_audit_format_value($to, 'word') . '.'
					: 'Marked ' . mp_audit_format_value($to, 'word') . ' (was ' . ($from === '' ? 'not recorded' : mp_audit_format_value($from, 'word')) . ').');
		}catch(Throwable $e){ log_message('error', 'Purchase status audit skipped: '.$e->getMessage()); }
	}
}
