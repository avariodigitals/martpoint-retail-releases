<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Reception visitor register. These records never create clinical encounters. */
class Visitors extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
		if(!function_exists('physio_enabled')) $this->load->helper('physio');
		if(!physio_enabled() || !mp_feature_enabled('patient_registry')){ $this->show_feature_not_activated('patient_registry'); return; }
		if(!physio_can_any(array('visitors_view','visitors_manage'))){ $this->show_access_denied_page(); return; }
		$this->load->model('Clinic_visitors_model','visitors');
	}

	public function index(){
		if(!physio_can_any(array('visitors_view','visitors_manage'))){ $this->show_access_denied_page(); return; }
		$storeId = (int)get_current_store_id();
		$admissionFilter=(int)$this->input->get('admission_id');
		$date = trim((string)$this->input->get('date', TRUE));
		if($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) $date = '';
		$data = array_merge($this->data,array(
			'page_title'=>'Visitors Log', 'visitors'=>$this->visitors->listForStore($storeId,$admissionFilter ? null : ($date ?: date('Y-m-d')),trim((string)$this->input->get('search',TRUE)),$admissionFilter),
			'patients'=>$this->db->table_exists('db_patients') ? $this->loadPatients($storeId) : array(),
			'staff'=>$this->visitors->staffForStore($storeId),
			'branches'=>physio_branch_ids() ? $this->db->where('store_id',$storeId)->where_in('id',physio_branch_ids())->get('db_warehouse')->result() : array(),
			'admissions'=>$this->activeAdmissions($storeId), 'selected_admission'=>$admissionFilter,
			'can_manage'=>physio_can('visitors_manage'),'filter_date'=>$date ?: date('Y-m-d'), 'search'=>trim((string)$this->input->get('search',TRUE)),
		));
		$data['content']=$this->load->view('visitors/index',$data,TRUE);
		$this->load->view('mp_layout',$data);
	}

	private function activeAdmissions($storeId){
		return $this->db->select('a.id,a.admission_code,a.patient_id,c.customer_name AS patient_name')
			->from('db_admissions a')->join('db_patients p','p.id=a.patient_id AND p.store_id=a.store_id')
			->join('db_customers c','c.id=p.customer_id')->where('a.store_id',(int)$storeId)
			->where('a.status','active')->order_by('a.admitted_at','DESC')->limit(200)->get()->result();
	}

	private function loadPatients($storeId){
		$this->load->model('patients_model','patients');
		return $this->patients->getPatients($storeId,'active','',500);
	}

	public function save(){
		if(!physio_can('visitors_manage')){ show_error('Access denied',403); return; }
		$storeId=(int)get_current_store_id();
		$name=trim((string)$this->input->post('visitor_name',TRUE));
		$purpose=trim((string)$this->input->post('purpose',TRUE));
		$category=(string)$this->input->post('visitor_category',TRUE);
		$patientId=(int)$this->input->post('patient_id');
		$admissionId=(int)$this->input->post('admission_id');
		$scheduled=trim((string)$this->input->post('scheduled_at',TRUE));
		$personChoice=trim((string)$this->input->post('person_to_see',TRUE));
		$personToSee=null;
		if($personChoice === 'other'){
			$personToSee=trim((string)$this->input->post('person_to_see_other',TRUE)) ?: null;
		} elseif(preg_match('/^staff:(\d+)$/', $personChoice, $staffMatch)) {
			$staff=$this->db->select('first_name,last_name,username')->where('id',(int)$staffMatch[1])
				->where('store_id',$storeId)->where('status',1)->get('db_users')->row();
			if(!$staff){ $this->session->set_flashdata('error','Choose an active staff member or select Other.'); redirect('visitors'); return; }
			$personToSee=trim((string)$staff->first_name.' '.(string)$staff->last_name);
			if($personToSee === '') $personToSee=(string)$staff->username;
		} elseif($personChoice !== '') {
			$this->session->set_flashdata('error','Choose a staff member or select Other.'); redirect('visitors'); return;
		}
		if($name==='' || $purpose===''){ $this->session->set_flashdata('error','Enter the visitor name and reason for visit.'); redirect('visitors'); return; }
		$categories=array('general','enquiry','government_official','vendor_delivery','contractor_service','patient_visit','other');
		if(!in_array($category,$categories,true)) $category='general';
		if($admissionId){
			$admission=$this->db->select('id,patient_id')->where('id',$admissionId)->where('store_id',$storeId)->where('status','active')->get('db_admissions')->row();
			if(!$admission){ $this->session->set_flashdata('error','Choose an active inpatient admission from this clinic.'); redirect('visitors'); return; }
			$patientId=(int)$admission->patient_id; $category='patient_visit';
		}
		if($category==='patient_visit' && !$patientId){ $this->session->set_flashdata('error','Choose the patient or inpatient admission this visitor is seeing.'); redirect('visitors'); return; }
		if($category!=='patient_visit'){ $patientId=0; $admissionId=0; }
		if($patientId){
			$p=$this->db->where('id',$patientId)->where('store_id',$storeId)->get('db_patients')->row();
			if(!$p){ $this->session->set_flashdata('error','Choose a patient from this clinic.'); redirect('visitors'); return; }
		}
		$dt=null;
		if($scheduled!==''){
			$time=strtotime($scheduled);
			if(!$time){ $this->session->set_flashdata('error','Choose a valid visit time.'); redirect('visitors'); return; }
			$dt=date('Y-m-d H:i:s',$time);
		}
		$warehouseId=(int)$this->input->post('warehouse_id');
		if($warehouseId && !physio_can_branch($warehouseId)){ show_error('Branch not in your scope',403); return; }
		$row=array('store_id'=>$storeId,'warehouse_id'=>$warehouseId ?: null,'patient_id'=>$patientId ?: null,'admission_id'=>$admissionId ?: null,
			'visitor_name'=>$name,'organization_name'=>trim((string)$this->input->post('organization_name',TRUE)) ?: null,'phone'=>trim((string)$this->input->post('phone',TRUE)) ?: null,
			'visitor_category'=>$category,'visit_type'=>$category==='patient_visit'?'patient_visit':($dt ? 'other' : 'walk_in'),
			'purpose'=>$purpose,'person_to_see'=>$personToSee,
			'scheduled_at'=>$dt,'status'=>'scheduled','notes'=>trim((string)$this->input->post('notes',TRUE)) ?: null,
			'created_by'=>(int)$this->session->userdata('inv_userid'));
		$id=$this->visitors->create($row);
		if(!$id){ $this->session->set_flashdata('error','Could not save this visitor. Please try again.'); redirect('visitors'); return; }
		$this->session->set_flashdata('success','Visitor saved. Ticket '.$this->visitors->get($id,$storeId)->ticket_no.' is ready.');
		redirect('visitors/ticket/'.$id);
	}

	public function check_in($id=0){
		if(!physio_can('visitors_manage')){ show_error('Access denied',403); return; }
		$ok=$this->visitors->checkIn((int)$id,(int)get_current_store_id(),(int)$this->session->userdata('inv_userid'));
		$this->session->set_flashdata($ok?'success':'error',$ok?'Visitor checked in.':'Could not check in this visitor.');
		$this->redirectAfterLogAction();
	}

	public function check_out($id=0){
		if(!physio_can('visitors_manage')){ show_error('Access denied',403); return; }
		$ok=$this->visitors->checkOut((int)$id,(int)get_current_store_id(),(int)$this->session->userdata('inv_userid'));
		$this->session->set_flashdata($ok?'success':'error',$ok?'Visitor checked out.':'Could not check out this visitor.');
		$this->redirectAfterLogAction();
	}

	private function redirectAfterLogAction(){
		$target=trim((string)$this->input->post('return_to',TRUE));
		if($target==='mobile'){ redirect('mobile/visitors'); return; }
		if(preg_match('/^admission:(\d+)$/',$target,$m)) { redirect('inpatient/view/'.(int)$m[1].'#admission-visitors'); return; }
		redirect('visitors');
	}

	public function ticket($id=0){
		if(!physio_can_any(array('visitors_view','visitors_manage'))){ show_error('Access denied',403); return; }
		$row=$this->visitors->get((int)$id,(int)get_current_store_id());
		if(!$row) show_404();
		$data=array_merge($this->data,array('visitor'=>$row,'page_title'=>'Visitor Ticket'));
		$this->load->view('visitors/ticket',$data);
	}
}
