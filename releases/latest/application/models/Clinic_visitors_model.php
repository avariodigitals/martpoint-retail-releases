<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Clinic_visitors_model extends CI_Model {
	public function staffForStore($storeId){
		if(!$this->db->table_exists('db_users')) return array();
		$users = $this->db->select('id, first_name, last_name, username')
			->where('store_id', (int)$storeId)->where('status', 1)
			->order_by('first_name', 'ASC')->order_by('last_name', 'ASC')
			->get('db_users')->result();
		$staff = array();
		foreach($users as $user){
			$name = trim((string)$user->first_name . ' ' . (string)$user->last_name);
			if($name === '') $name = (string)$user->username;
			if($name !== '') $staff[] = array('id'=>(int)$user->id, 'name'=>$name);
		}
		return $staff;
	}

	public function listForStore($storeId, $date = null, $search = '', $admissionId = 0){
		$this->db->select('v.*, c.customer_name AS patient_name, p.patient_code, a.admission_code, w.warehouse_name, u.username AS created_by_name')
			->from('db_clinic_visitors v')
			->join('db_patients p', 'p.id = v.patient_id AND p.store_id = v.store_id', 'left')
			->join('db_customers c', 'c.id = p.customer_id', 'left')
			->join('db_admissions a', 'a.id = v.admission_id AND a.store_id = v.store_id', 'left')
			->join('db_warehouse w', 'w.id = v.warehouse_id', 'left')
			->join('db_users u', 'u.id = v.created_by', 'left')
			->where('v.store_id', (int)$storeId);
		if($date){ $this->db->where('DATE(COALESCE(v.scheduled_at, v.checked_in_at, v.created_at)) =', $date, false); }
		if((int)$admissionId){ $this->db->where('v.admission_id',(int)$admissionId); }
		if($search !== ''){
			$this->db->group_start()->like('v.visitor_name', $search)->or_like('v.ticket_no', $search)
				->or_like('v.phone', $search)->or_like('c.customer_name', $search)->group_end();
		}
		return $this->db->order_by('COALESCE(v.scheduled_at, v.checked_in_at, v.created_at)', 'DESC', false)
			->limit(250)->get()->result();
	}

	public function forPatient($patientId, $storeId){
		return $this->db->select('v.*,a.admission_code')->from('db_clinic_visitors v')
			->join('db_admissions a','a.id=v.admission_id AND a.store_id=v.store_id','left')
			->where('v.patient_id', (int)$patientId)->where('v.store_id', (int)$storeId)
			->order_by('v.created_at', 'DESC')->limit(100)->get()->result();
	}

	public function get($id, $storeId){
		return $this->db->select('v.*, c.customer_name AS patient_name, p.patient_code, a.admission_code, w.warehouse_name')
			->from('db_clinic_visitors v')->join('db_patients p','p.id=v.patient_id AND p.store_id=v.store_id','left')
			->join('db_customers c','c.id=p.customer_id','left')->join('db_admissions a','a.id=v.admission_id AND a.store_id=v.store_id','left')->join('db_warehouse w','w.id=v.warehouse_id','left')
			->where('v.id',(int)$id)->where('v.store_id',(int)$storeId)->get()->row();
	}

	public function forAdmission($admissionId, $storeId){
		return $this->db->select('v.*, c.customer_name AS patient_name')
			->from('db_clinic_visitors v')->join('db_patients p','p.id=v.patient_id AND p.store_id=v.store_id','left')
			->join('db_customers c','c.id=p.customer_id','left')->where('v.admission_id',(int)$admissionId)
			->where('v.store_id',(int)$storeId)->order_by('v.created_at','DESC')->limit(250)->get()->result();
	}

	public function create($data){
		$storeId = (int)$data['store_id'];
		$day = date('ymd');
		$prefix = 'VIS-'.$day.'-';
		$this->db->trans_begin();
		$last = $this->db->select('ticket_no')->like('ticket_no', $prefix, 'after')->where('store_id',$storeId)
			->order_by('id','DESC')->limit(1)->get('db_clinic_visitors')->row();
		$seq = $last ? ((int)substr($last->ticket_no, -4) + 1) : 1;
		$data['ticket_no'] = $prefix.str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
		$data['created_at'] = date('Y-m-d H:i:s');
		$data['updated_at'] = $data['created_at'];
		$this->db->insert('db_clinic_visitors', $data);
		$id = (int)$this->db->insert_id();
		if($this->db->trans_status() === false){ $this->db->trans_rollback(); return false; }
		$this->db->trans_commit();
		return $id;
	}

	public function checkIn($id, $storeId, $userId){
		$row = $this->get($id, $storeId);
		if(!$row || in_array($row->status, array('inside','completed','cancelled'), true)) return false;
		return $this->db->where('id',(int)$id)->where('store_id',(int)$storeId)->where('status','scheduled')
			->update('db_clinic_visitors', array('status'=>'inside','checked_in_at'=>date('Y-m-d H:i:s'),
				'checked_in_by'=>(int)$userId,'updated_at'=>date('Y-m-d H:i:s')));
	}

	public function checkOut($id, $storeId, $userId){
		return $this->db->where('id',(int)$id)->where('store_id',(int)$storeId)->where('status','inside')
			->update('db_clinic_visitors', array('status'=>'completed','checked_out_at'=>date('Y-m-d H:i:s'),
				'checked_out_by'=>(int)$userId,'updated_at'=>date('Y-m-d H:i:s')));
	}
}
