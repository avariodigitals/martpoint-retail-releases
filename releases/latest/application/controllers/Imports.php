<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Imports — Stage 7 legacy-migration console (physio business type).
 *
 * Accepts a reviewed normalized patient JSON extract. Financial balances,
 * clinical visits and admissions are outside this endpoint's scope.
 */
class Imports extends MY_Controller {

	public function __construct(){
		parent::__construct();
		$this->load_global();
		if(!function_exists('physio_enabled')){ $this->load->helper('physio'); }
		if(!physio_enabled() || !physio_can('imports_view')){
			$this->show_access_denied_page(); return;
		}
		$this->load->model('imports_model', 'imports');
	}

	private function _json($arr){
		$this->output->set_content_type('application/json')->set_output(json_encode($arr));
	}

	public function index(){
		$data = array_merge($this->data, array(
			'page_title'     => 'Legacy Import — Migration Console',
			'batches'        => $this->imports->batches(),
			'reconciliation' => $this->imports->storeReconciliation(),
			'can' => array(
				'run'      => physio_can('imports_run'),
				'rollback' => physio_can('imports_rollback'),
			),
			'source_ready'   => true, // Normalized patient mapping reviewed; no SQL is executed here.
		));
		$data['content'] = $this->load->view('imports/index', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	public function patient_template(){
		if(!physio_can('imports_run')){ show_error('Access denied',403); return; }
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="physio-patient-import-template.csv"');
		$out = fopen('php://output', 'w');
		fputcsv($out, array('legacy_id','name','phone','email','gender','dob','address','deceased','deceased_date','deceased_notes','inactive'));
		fclose($out);
		exit;
	}

	public function batch($id = 0){
		$batch = $this->imports->batch((int)$id);
		if(!$batch){ $this->show_access_denied_page(); return; }
		$data = array_merge($this->data, array(
			'page_title'     => 'Import Batch #' . $batch->id,
			'batch'          => $batch,
			'rows'           => $this->imports->batchRows($batch->id),
			'reconciliation' => $this->imports->reconciliation($batch->id),
			'can' => array(
				'run'      => physio_can('imports_run'),
				'rollback' => physio_can('imports_rollback'),
			),
		));
		$data['content'] = $this->load->view('imports/batch', $data, TRUE);
		$this->load->view('mp_layout', $data);
	}

	/**
	 * Start a batch from a normalized JSON extract or patient CSV file:
	 *   { "patients": [ {legacy_id,name,phone,email,gender,dob,address,
	 *                    deceased,deceased_date,deceased_notes,inactive} ] }
	 * mode=dry_run validates and records nothing.
	 */
	public function run(){
		if(!physio_can('imports_run')){ $this->_json(array('status' => 'error', 'message' => 'Access denied')); return; }
		$mode  = $this->input->post('mode') === 'dry_run' ? 'dry_run' : 'import';
		$label = trim($this->input->post('label', TRUE) ?: '');
		$json  = (string)$this->input->post('extract_json');
		$src   = trim($this->input->post('source_system', TRUE) ?: 'smarthospital4');
		$rows = array();
		if(isset($_FILES['patient_csv']) && (int)$_FILES['patient_csv']['error'] !== UPLOAD_ERR_NO_FILE){
			$csv = $this->readPatientCsv($_FILES['patient_csv']);
			if(!empty($csv['error'])){ $this->_json(array('status'=>'error','message'=>$csv['error'])); return; }
			$rows = $csv['rows'];
		} else {
			$extract = json_decode($json, true);
			if(!is_array($extract) || empty($extract['patients']) || !is_array($extract['patients'])){
				$this->_json(array('status' => 'error', 'message' => 'Choose a patient CSV file or provide JSON with a patients array.')); return;
			}
			$rows = $extract['patients'];
		}
		if(empty($rows)){
			$this->_json(array('status'=>'error','message'=>'The selected file contains no patient rows.')); return;
		}
		$batchId = $this->imports->startBatch($src, $label, $mode);
		$done = 0; $checkpoint = array('patients_cursor' => 0);
		if($mode === 'dry_run'){
			foreach($rows as $i => $r){
				$bad = empty($r['legacy_id']) || empty($r['name']);
				$action = 'skipped';
				$hint = 'dry run — no existing match found';
				if($bad){
					$action = 'failed'; $hint = 'missing required field';
				} elseif($this->imports->seen('patients', (string)$r['legacy_id'])){
					$hint = 'already imported in an earlier batch';
				} else {
					$match = $this->imports->findExistingPatient(get_current_store_id(), $r);
					if($match){
						$action = !empty($match['ambiguous']) ? 'conflict' : 'skipped';
						$hint = $match['hint'];
					}
				}
				$this->imports->record($batchId, 'patients', (string)($r['legacy_id'] ?? '?'),
					$action, array(), $hint);
				$checkpoint['patients_cursor'] = $i + 1;
			}
		} else {
			foreach($rows as $i => $r){
				$res = $this->imports->importPatient($batchId, $r);
				if(empty($res['ok']) && empty($res['skipped'])){
					$this->imports->record($batchId, 'patients', (string)($r['legacy_id'] ?? '?'), 'failed', array(), null, $res['error'] ?? 'import failed');
				}
				$checkpoint['patients_cursor'] = $i + 1;
				$done++;
			}
		}
		$this->imports->checkpoint($batchId, $checkpoint);
		$this->imports->finishBatch($batchId);
		$this->_json(array('status' => 'success', 'message' => ($mode === 'dry_run' ? 'Dry run complete' : 'Import complete'),
			'batch_id' => $batchId));
	}

	/** Parse the normalized patient CSV contract without storing the upload. */
	private function readPatientCsv(array $file){
		if((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK){
			return array('error'=>'The CSV upload did not complete. Please choose the file again.');
		}
		if(empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])){
			return array('error'=>'The CSV upload could not be read. Please choose the file again.');
		}
		if(strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'csv'){
			return array('error'=>'Choose a .csv patient file.');
		}
		$handle = fopen($file['tmp_name'], 'rb');
		if(!$handle) return array('error'=>'The CSV file could not be opened.');
		$header = fgetcsv($handle);
		if(!is_array($header) || !$header){ fclose($handle); return array('error'=>'The CSV file is empty or has no header row.'); }
		$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
		$normalize = function($value){
			$value = strtolower(trim((string)$value));
			return trim(preg_replace('/[^a-z0-9]+/', '_', $value), '_');
		};
		$positions = array();
		foreach($header as $index => $name) $positions[$normalize($name)] = (int)$index;
		$aliases = array(
			'legacy_id'=>array('legacy_id','patient_id','patient_code','mrn','medical_record_number','record_id','id'),
			'name'=>array('name','patient_name','full_name','customer_name'),
			'phone'=>array('phone','mobile','mobile_number','phone_number','telephone'),
			'email'=>array('email','email_address'),
			'gender'=>array('gender','sex'),
			'dob'=>array('dob','date_of_birth','birth_date'),
			'address'=>array('address','home_address'),
			'deceased'=>array('deceased','is_deceased'),
			'deceased_date'=>array('deceased_date','date_of_death'),
			'deceased_notes'=>array('deceased_notes','death_notes'),
			'inactive'=>array('inactive','is_inactive'),
			'marital_status'=>array('marital_status'),
			'blood_group'=>array('blood_group'),
			'guardian_name'=>array('guardian_name','next_of_kin','nok_name'),
			'age_hint'=>array('age_hint','age'),
			'source_notes'=>array('source_notes','notes'),
		);
		$columns = array();
		foreach($aliases as $field => $choices){
			foreach($choices as $choice){ if(isset($positions[$choice])){ $columns[$field] = $positions[$choice]; break; } }
		}
		if(!isset($columns['legacy_id']) || !isset($columns['name'])){
			fclose($handle);
			return array('error'=>'CSV headers must include legacy_id (or patient_code/MRN) and name (or patient_name). Download the template for the full column list.');
		}
		$rows = array();
		$truthy = array('1','yes','true','y','deceased','inactive');
		while(($values = fgetcsv($handle)) !== false){
			if(count($values) === 1 && trim((string)$values[0]) === '') continue;
			$row = array();
			foreach($columns as $field => $index) $row[$field] = trim((string)($values[$index] ?? ''));
			foreach(array('deceased','inactive') as $flag){
				if(array_key_exists($flag,$row)) $row[$flag] = in_array(strtolower($row[$flag]),$truthy,true) ? 1 : 0;
			}
			$rows[] = $row;
		}
		fclose($handle);
		return array('rows'=>$rows);
	}

	public function resume($batchId = 0){
		if(!physio_can('imports_run')){ $this->_json(array('status' => 'error', 'message' => 'Access denied')); return; }
		$cursor = $this->imports->resumeBatch((int)$batchId);
		$this->_json(array('status' => 'success', 'message' => 'Batch resumed', 'cursor' => $cursor));
	}

	public function pause($batchId = 0){
		if(!physio_can('imports_run')){ $this->_json(array('status' => 'error', 'message' => 'Access denied')); return; }
		$this->imports->pauseBatch((int)$batchId);
		$this->_json(array('status' => 'success', 'message' => 'Batch paused'));
	}

	public function rollback($batchId = 0){
		if(!physio_can('imports_rollback')){ $this->_json(array('status' => 'error', 'message' => 'Access denied')); return; }
		$res = $this->imports->rollback((int)$batchId);
		$this->_json($res['ok']
			? array('status' => 'success', 'message' => !empty($res['replayed']) ? 'Already rolled back' : 'Rolled back — ' . (int)$res['deleted'] . ' target rows removed')
			: array('status' => 'error', 'message' => $res['error']));
	}
}
