<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Language_model extends CI_Model {	

	/**
	 * Store the chosen language in the session. A missing or disabled language
	 * row falls back to English, so a store whose language list is empty or
	 * points at a deleted language still opens instead of stopping every page.
	 */
	public function set($id = 1){
		$language = '';
		$requested = $id;
		$row = $this->db->select('id,language')->where('id', (int)$id)->get('db_languages')->row();
		if ($row && !empty($row->language)) {
			$language = $row->language;
		} else {
			$fallback = $this->db->select('id,language')->where('language', 'English')->limit(1)->get('db_languages')->row();
			if ($fallback && !empty($fallback->language)) {
				$id = (int)$fallback->id;
				$language = $fallback->language;
			} else {
				$id = 1;
				$language = 'English';
			}
			log_message('error', 'Language id '.var_export($requested, true).' has no db_languages row; using English.');
		}
		// Only names that have a language folder can be loaded by CI_Lang.
		if (!is_dir(APPPATH.'language/'.$language)) {
			$language = 'English';
		}
		$this->session->set_userdata(array('language' => $language, 'language_id' => $id));
	}

}

/* End of file Language_model.php */
/* Location: ./application/models/Language_model.php */
