<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Counter tool: find tyres by size or vehicle, compare, price the job, send it. */
class Tyre_finder extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load_global();
        if (!mp_vehicle_register_mode()) show_404();
        $this->permission_check('items_view');
        $this->load->model('Tyre_model', 'tyres');
    }

    public function index() {
        $data = $this->data;
        $data['page_title'] = 'Tyre Finder';
        $data['finder_services'] = $this->tyres->job_services(get_current_store_id());
        if (is_mobile() || $this->input->get('mobile') === '1') {
            $this->load->view('mobile/tyre_finder', $data);
            return;
        }
        $data['content'] = $this->load->view('tyre_finder', $data, TRUE);
        $this->load->view('mp_layout', $data);
    }

    public function search() {
        $store_id = (int)get_current_store_id();
        $term = mb_substr(trim((string)$this->input->get('q', TRUE)), 0, 60);
        $result = $this->tyres->find($store_id, $term, mp_allowed_warehouse_ids($store_id));
        $this->output->set_content_type('application/json')->set_output(json_encode($result));
    }
}
