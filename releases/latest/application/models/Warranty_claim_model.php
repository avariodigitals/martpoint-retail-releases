<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Warranty_claim_model extends CI_Model {
	private $transitions = array(
		'reported' => array('inspecting','approved','rejected','cancelled'),
		'inspecting' => array('approved','rejected','awaiting_parts','repaired','replaced','refunded','resolved','cancelled'),
		'approved' => array('awaiting_parts','repaired','replaced','refunded','resolved'),
		'awaiting_parts' => array('inspecting','repaired','replaced','resolved'),
		'repaired' => array('resolved'), 'replaced' => array('resolved'), 'refunded' => array('resolved'),
		'rejected' => array(), 'resolved' => array(), 'cancelled' => array(),
	);

	public function next_statuses($current) { return $this->transitions[(string)$current] ?? array(); }

	public function list_claims($search = '') {
		$store = (int)get_current_store_id();
		$this->db->select('c.*,si.sold_serial_number,si.sold_imei_number,si.sold_imei_number_2,si.warranty_end,s.sales_code,s.sales_date,i.item_name,cu.customer_name,cu.mobile', false)
			->from('db_warranty_claims c')
			->join('db_salesitems si','si.id=c.salesitems_id AND si.store_id=c.store_id','left')
			->join('db_sales s','s.id=c.sales_id AND s.store_id=c.store_id','left')
			->join('db_items i','i.id=c.item_id AND i.store_id=c.store_id','left')
			->join('db_customers cu','cu.id=c.customer_id AND cu.store_id=c.store_id','left')
			->where('c.store_id',$store);
		if(trim((string)$search)!=='') {
			$term = $this->db->escape_like_str(trim((string)$search));
			$this->db->group_start()->like('c.claim_code',$term)->or_like('si.sold_serial_number',$term)->or_like('si.sold_imei_number',$term)->or_like('si.sold_imei_number_2',$term)->or_like('cu.customer_name',$term)->or_like('cu.mobile',$term)->or_like('s.sales_code',$term)->or_like('i.item_name',$term)->group_end();
		}
		return $this->db->order_by('c.id','DESC')->limit(200)->get()->result();
	}

	public function get_claim($id) {
		return $this->db->select('c.*,si.sold_serial_number,si.sold_imei_number,si.sold_imei_number_2,si.warranty_start,si.warranty_end,s.sales_code,s.sales_date,i.item_name,cu.customer_name,cu.mobile',false)
			->from('db_warranty_claims c')->join('db_salesitems si','si.id=c.salesitems_id AND si.store_id=c.store_id','left')
			->join('db_sales s','s.id=c.sales_id AND s.store_id=c.store_id','left')->join('db_items i','i.id=c.item_id AND i.store_id=c.store_id','left')
			->join('db_customers cu','cu.id=c.customer_id AND cu.store_id=c.store_id','left')
			->where('c.id',(int)$id)->where('c.store_id',(int)get_current_store_id())->get()->row();
	}

	public function events($claim_id) {
		if (!$this->get_claim($claim_id)) return array();
		return $this->db->where('store_id',(int)get_current_store_id())->where('claim_id',(int)$claim_id)->order_by('id','ASC')->get('db_warranty_claim_events')->result();
	}

	public function create($sales_item_id,$issue) {
		$store = (int)get_current_store_id(); $sales_item_id=(int)$sales_item_id; $issue=trim((string)$issue);
		if ($sales_item_id<=0 || $issue==='' || strlen($issue)>8000) throw new InvalidArgumentException('Choose a sold device and describe the fault (up to 8,000 characters).');
		$this->db->trans_begin();
		try {
			$this->db->query('SELECT id FROM db_store WHERE id=? FOR UPDATE',array($store));
			$device=$this->db->select('si.id,si.sales_id,si.item_id,si.barcode_id,si.warranty_end,si.sold_serial_number,si.sold_imei_number,si.sold_imei_number_2,s.customer_id,s.sales_status,b.serial_number AS unit_serial,b.imei_number AS unit_imei,b.imei_number_2 AS unit_imei_2')
				->from('db_salesitems si')->join('db_sales s','s.id=si.sales_id AND s.store_id=si.store_id','inner')->join('db_item_barcodes b','b.id=si.barcode_id AND b.item_id=si.item_id','inner')
				->where('si.id',$sales_item_id)->where('si.store_id',$store)->where('s.sales_status','Final')->get()->row();
			if (!$device || (int)$device->barcode_id<=0) throw new InvalidArgumentException('Warranty claims require a sold, serialized device from this store.');
			if (empty($device->sold_serial_number) && empty($device->sold_imei_number) && empty($device->sold_imei_number_2) && empty($device->unit_serial) && empty($device->unit_imei) && empty($device->unit_imei_2)) throw new InvalidArgumentException('This device has no serial number or IMEI on record.');
			if (empty($device->warranty_end) || $device->warranty_end < date('Y-m-d')) throw new InvalidArgumentException('This unit has no active recorded warranty.');
			$now=date('Y-m-d H:i:s');
			$claim_code=$this->_next_code($store);
			$actor=(int)$this->session->userdata('inv_userid');
			$data=array('store_id'=>$store,'claim_code'=>$claim_code,'sales_id'=>(int)$device->sales_id,'salesitems_id'=>$sales_item_id,'barcode_id'=>(int)$device->barcode_id,'customer_id'=>(int)$device->customer_id ?: null,'item_id'=>(int)$device->item_id,'status'=>'reported','issue'=>$issue,'received_at'=>$now,'created_by'=>$actor,'updated_by'=>$actor,'created_at'=>$now,'updated_at'=>$now);
			if (!$this->db->insert('db_warranty_claims',$data)) throw new RuntimeException('Could not create the warranty claim.');
			$id=(int)$this->db->insert_id();
			$this->db->insert('db_warranty_claim_events',array('store_id'=>$store,'claim_id'=>$id,'from_status'=>null,'to_status'=>'reported','note'=>$issue,'created_by'=>$actor,'created_at'=>$now));
			if ($this->db->trans_status()===false) throw new RuntimeException('Could not save the warranty claim.');
			$this->db->trans_commit(); return $id;
		} catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
	}

	const TYRE_FAULTS = array('bulge'=>'Bulge or bubble','separation'=>'Tread lifting','sidewall'=>'Sidewall crack or cut','bead'=>'Bead damage','wear'=>'Uneven or fast wear','vibration'=>'Vibration or not round','air_loss'=>'Losing air','other'=>'Other');
	const WORN_OUT_MM = 1.6;
	const PHOTO_LIMIT = 6;

	/** Tyres this shop has sold, found by invoice, customer, phone, plate or DOT. */
	public function find_sold_tyres($term, $line_id = 0) {
		$store=(int)get_current_store_id(); $term=trim((string)$term); $line_id=(int)$line_id;
		if ($line_id<=0 && mb_strlen($term)<3) return array();
		$this->db->select("si.id,si.sales_id,si.item_id,si.price_per_unit,si.warranty_end,COALESCE(NULLIF(si.base_unit_qty,0),si.sales_qty) AS qty,s.sales_code,s.sales_date,s.customer_id,s.vehicle_id,i.item_name,cat.category_name,cu.customer_name,cu.mobile,v.make,v.model,v.license_plate",false)
			->from('db_salesitems si')->join('db_sales s','s.id=si.sales_id AND s.store_id=si.store_id','inner')->join('db_items i','i.id=si.item_id','inner')
			->join('db_category cat','cat.id=i.category_id','left')->join('db_customers cu','cu.id=s.customer_id','left')->join('db_vehicles v','v.id=s.vehicle_id AND v.store_id=s.store_id','left')
			->where('si.store_id',$store)->where('s.sales_status','Final')->where('COALESCE(i.service_bit,0)=0',null,false);
		if ($line_id>0) $this->db->where('si.id',$line_id);
		else {
			$like=$this->db->escape_like_str($term); $plate=$this->db->escape_like_str(preg_replace('/[^A-Za-z0-9]/','',$term));
			$this->db->group_start()->like('s.sales_code',$term)->or_like('cu.customer_name',$term)->or_like('cu.mobile',$term);
			if ($plate!=='') $this->db->or_where("REPLACE(REPLACE(COALESCE(v.license_plate,''),'-',''),' ','') LIKE '%".$plate."%'",null,false);
			$this->db->or_where("EXISTS (SELECT 1 FROM db_salesitem_batch_allocations ba WHERE ba.salesitems_id=si.id AND ba.batch_lot LIKE '%".$like."%')",null,false)->group_end();
		}
		$out=array();
		foreach ($this->db->order_by('s.sales_date','DESC')->order_by('si.id','DESC')->limit(120)->get()->result() as $line) {
			if (!mp_is_tyre($line->item_name,$line->category_name)) continue;
			$line->lots=$this->_sold_lots((int)$line->id);
			$line->left=$this->_claimable($line);
			$out[]=$line;
			if (count($out)>=30) break;
		}
		return $out;
	}

	private function _sold_lots($line_id) {
		$out=array();
		foreach ($this->db->select('batch_lot')->where('salesitems_id',(int)$line_id)->where('batch_lot <>','')->get('db_salesitem_batch_allocations')->result() as $a) $out[]=$a->batch_lot;
		return array_values(array_unique($out));
	}

	/** Tyres on the line that were not returned and are not in another claim. */
	private function _claimable($line) {
		// A warranty return is the claim's own paperwork, so it is not counted twice.
		$returned=(float)$this->db->select('COALESCE(SUM(COALESCE(NULLIF(ri.base_unit_qty,0),ri.return_qty)),0) AS n',false)->from('db_salesitemsreturn ri')->join('db_salesreturn r','r.id=ri.return_id','inner')->where('ri.sales_id',(int)$line->sales_id)->where('ri.item_id',(int)$line->item_id)->where("COALESCE(r.return_status,'') <> 'Warranty'",null,false)->get()->row()->n;
		$claimed=(float)$this->db->select('COALESCE(SUM(claim_qty),0) AS n',false)->where('salesitems_id',(int)$line->id)->where('claim_kind','tyre')->where_not_in('status',array('rejected','cancelled'))->get('db_warranty_claims')->row()->n;
		return max(0,(float)$line->qty-$returned-$claimed);
	}

	/** Open a claim for a tyre on one of our invoices. $photos are saved paths. */
	public function create_tyre($line_id,array $in,array $photos=array()) {
		$store=(int)get_current_store_id(); $issue=trim((string)($in['issue'] ?? '')); $fault=(string)($in['fault_code'] ?? '');
		if (!isset(self::TYRE_FAULTS[$fault])) throw new InvalidArgumentException('Choose what is wrong with the tyre.');
		if (mb_strlen($issue)>2000) throw new InvalidArgumentException('Keep the description under 2,000 characters.');
		$issue=self::TYRE_FAULTS[$fault].($issue!=='' ? ': '.$issue : '');
		if (!mp_tyre_dot($in['batch_lot'] ?? '')) throw new InvalidArgumentException('Enter the DOT on the tyre as four digits, week then year. For example 2324.');
		$dot=mp_tyre_dot($in['batch_lot']); $lot=sprintf('DOT %02d%02d',$dot['week'],$dot['year']%100);
		$tread=$this->_tread($in['tread_mm'] ?? '','tread left on the tyre'); $new=$this->_tread($in['tread_new_mm'] ?? '','tread when new');
		if ($tread===null) throw new InvalidArgumentException('Measure the tread left on the tyre, in millimetres.');
		if ($new!==null && $new<$tread) throw new InvalidArgumentException('The tread when new cannot be less than the tread left.');
		$mileage=preg_replace('/\D/','',(string)($in['mileage'] ?? '')); $qty=(int)($in['claim_qty'] ?? 1);
		$this->db->trans_begin();
		try {
			$this->db->query('SELECT id FROM db_store WHERE id=? FOR UPDATE',array($store));
			$found=$this->find_sold_tyres('',$line_id);
			if (!$found) throw new InvalidArgumentException('Choose a tyre from one of your invoices.');
			$line=$found[0];
			if ($qty<1 || $qty>$line->left) throw new InvalidArgumentException($line->left>0 ? 'Only '.(float)$line->left.' of these tyres can still be claimed.' : 'Every tyre on that line was returned or is already in a claim.');
			$now=date('Y-m-d H:i:s'); $actor=(int)$this->session->userdata('inv_userid');
			$data=array('store_id'=>$store,'claim_code'=>$this->_next_code($store),'claim_kind'=>'tyre','sales_id'=>(int)$line->sales_id,'salesitems_id'=>(int)$line->id,'barcode_id'=>null,'customer_id'=>(int)$line->customer_id ?: null,'item_id'=>(int)$line->item_id,'batch_lot'=>$lot,'claim_qty'=>$qty,'fault_code'=>$fault,'tread_mm'=>$tread,'tread_new_mm'=>$new,'mileage'=>$mileage!=='' ? min(9999999,(int)$mileage) : null,'status'=>'reported','issue'=>$issue,'received_at'=>$now,'created_by'=>$actor,'updated_by'=>$actor,'created_at'=>$now,'updated_at'=>$now);
			if (!$this->db->insert('db_warranty_claims',$data)) throw new RuntimeException('Could not create the warranty claim.');
			$id=(int)$this->db->insert_id();
			$this->db->insert('db_warranty_claim_events',array('store_id'=>$store,'claim_id'=>$id,'from_status'=>null,'to_status'=>'reported','note'=>$issue,'created_by'=>$actor,'created_at'=>$now));
			$this->add_photos($id,$photos);
			if ($this->db->trans_status()===false) throw new RuntimeException('Could not save the warranty claim.');
			$this->db->trans_commit(); return $id;
		} catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
	}

	private function _tread($value,$what) {
		$value=trim(str_replace(',','.',(string)$value));
		if ($value==='') return null;
		if (!is_numeric($value) || $value<0 || $value>40) throw new InvalidArgumentException('Enter the '.$what.' in millimetres, between 0 and 40.');
		return round((float)$value,1);
	}

	public function add_photos($claim_id,array $paths) {
		foreach ($paths as $path) $this->db->insert('db_warranty_claim_photos',array('store_id'=>(int)get_current_store_id(),'claim_id'=>(int)$claim_id,'path'=>$path,'created_by'=>(int)$this->session->userdata('inv_userid'),'created_at'=>date('Y-m-d H:i:s')));
	}

	public function photos($claim_id) {
		return $this->db->where('store_id',(int)get_current_store_id())->where('claim_id',(int)$claim_id)->order_by('id','ASC')->get('db_warranty_claim_photos')->result();
	}

	public function tyre_claims($search='',$open_only=true) {
		$store=(int)get_current_store_id();
		$this->db->select('c.*,s.sales_code,s.sales_date,i.item_name,cu.customer_name,cu.mobile,v.license_plate',false)->from('db_warranty_claims c')
			->join('db_sales s','s.id=c.sales_id AND s.store_id=c.store_id','left')->join('db_items i','i.id=c.item_id AND i.store_id=c.store_id','left')
			->join('db_customers cu','cu.id=c.customer_id AND cu.store_id=c.store_id','left')->join('db_vehicles v','v.id=s.vehicle_id AND v.store_id=c.store_id','left')
			->where('c.store_id',$store)->where('c.claim_kind','tyre');
		if ($open_only) $this->db->where_not_in('c.status',array('rejected','resolved','cancelled'));
		if (trim((string)$search)!=='') { $term=trim((string)$search); $this->db->group_start()->like('c.claim_code',$term)->or_like('c.batch_lot',$term)->or_like('c.supplier_ref',$term)->or_like('cu.customer_name',$term)->or_like('cu.mobile',$term)->or_like('s.sales_code',$term)->or_like('i.item_name',$term)->or_like('v.license_plate',$term)->group_end(); }
		return $this->db->order_by('c.id','DESC')->limit(200)->get()->result();
	}

	/** Everything the person deciding a tyre claim needs on one page. */
	public function tyre_claim($id) {
		$claim=$this->get_claim($id);
		if (!$claim || $claim->claim_kind!=='tyre') return null;
		$line=$this->db->select('price_per_unit,warranty_end')->where('id',(int)$claim->salesitems_id)->where('store_id',(int)$claim->store_id)->get('db_salesitems')->row();
		$claim->price=(float)($line->price_per_unit ?? 0); $claim->photos=$this->photos($id); $claim->history=$this->events($id);
		$dot=mp_tyre_dot($claim->batch_lot); $claim->age=$dot ? mp_tyre_age_label($dot['months']) : '';
		$sold=array_filter(array_map('mp_tyre_dot',$this->_sold_lots((int)$claim->salesitems_id)));
		$codes=array_map(function($d){ return $d['built']; },$sold);
		$claim->dot_known=(bool)$codes; $claim->dot_matches=$dot && in_array($dot['built'],$codes,true);
		$claim->warranty_over=!empty($claim->warranty_end) && $claim->warranty_end<substr($claim->received_at,0,10);
		// Share of usable tread left, down to the 1.6 mm wear limit.
		$claim->left_percent=null; $claim->guide=null;
		if ($claim->tread_mm!==null && (float)$claim->tread_new_mm>self::WORN_OUT_MM) {
			$share=max(0,min(1,((float)$claim->tread_mm-self::WORN_OUT_MM)/((float)$claim->tread_new_mm-self::WORN_OUT_MM)));
			$claim->left_percent=(int)round($share*100); $claim->guide=round($share*$claim->price*(float)$claim->claim_qty,2);
		}
		return $claim;
	}

	public function save_tyre_outcome($claim_id,$credit,$supplier_ref) {
		$credit=str_replace(',','',trim((string)$credit));
		if ($credit!=='' && (!is_numeric($credit) || $credit<0)) throw new InvalidArgumentException('Enter the credit as an amount of money.');
		$this->db->where('id',(int)$claim_id)->where('store_id',(int)get_current_store_id())->where('claim_kind','tyre')->update('db_warranty_claims',array('credit_amount'=>$credit!=='' ? round((float)$credit,2) : null,'supplier_ref'=>mb_substr(trim(strip_tags((string)$supplier_ref)),0,100) ?: null,'updated_at'=>date('Y-m-d H:i:s')));
	}

	private function _next_code($store) {
		$count=(int)$this->db->query('SELECT COUNT(*) AS n FROM db_warranty_claims WHERE store_id=?',array((int)$store))->row()->n;
		return 'WC-'.date('ym').'-'.str_pad((string)($count+1),6,'0',STR_PAD_LEFT);
	}

	public function update_status($claim_id,$status,$decision_note='',$resolution_note='') {
		$claim_id=(int)$claim_id; $status=trim((string)$status); $decision_note=trim((string)$decision_note); $resolution_note=trim((string)$resolution_note);
		if (strlen($decision_note)>8000 || strlen($resolution_note)>8000) throw new InvalidArgumentException('Notes are limited to 8,000 characters.');
		$this->db->trans_begin();
		try {
			$store=(int)get_current_store_id();
			$claim=$this->db->where('id',$claim_id)->where('store_id',$store)->get('db_warranty_claims')->row();
			if (!$claim) throw new InvalidArgumentException('Warranty claim not found.');
			if (!in_array($status,$this->transitions[$claim->status] ?? array(),true)) throw new InvalidArgumentException('That status change is not allowed for this claim.');
			if (in_array($status,array('approved','rejected'),true) && $decision_note==='') throw new InvalidArgumentException('Record the inspection decision before approving or rejecting the claim.');
			if (in_array($status,array('repaired','replaced','refunded','resolved'),true) && $resolution_note==='') throw new InvalidArgumentException('Record how the customer issue was resolved.');
			$now=date('Y-m-d H:i:s'); $actor=(int)$this->session->userdata('inv_userid');
			$update=array('status'=>$status,'updated_by'=>$actor,'updated_at'=>$now);
			if ($decision_note!=='') $update['decision_note']=$decision_note;
			if ($resolution_note!=='') $update['resolution_note']=$resolution_note;
			if (in_array($status,array('rejected','resolved','cancelled'),true)) $update['closed_at']=$now;
			$this->db->where('id',$claim_id)->where('store_id',$store)->update('db_warranty_claims',$update);
			$event_note=trim($decision_note."\n".$resolution_note);
			$this->db->insert('db_warranty_claim_events',array('store_id'=>$store,'claim_id'=>$claim_id,'from_status'=>$claim->status,'to_status'=>$status,'note'=>$event_note ?: null,'created_by'=>$actor,'created_at'=>$now));
			if ($this->db->trans_status()===false) throw new RuntimeException('Could not update the warranty claim.');
			$this->db->trans_commit(); return true;
		} catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
	}
}
