<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Tyre and auto parts shops: fitting bay, fleet accounts, tyre claims, credit company payments. */
class Tyre_suite extends MY_Controller {

    private $store;
    private $branches;

    public function __construct() {
        parent::__construct();
        $this->load_global();
        if (!mp_vehicle_register_mode()) show_404();
        $this->store = (int)get_current_store_id();
        $allowed = mp_allowed_warehouse_ids($this->store);
        $this->branches = $allowed === null ? null : array_map('intval', array_values($allowed));
        $this->load->helper('form');
    }

    private function _phone() {
        return is_mobile() || $this->input->get('mobile') === '1';
    }

    /** One body view inside the desktop shell or the phone shell. */
    private function _page($title, $sub, $nav, $body, array $data) {
        $data = array_merge($this->data, $data, array('page_title' => $title, 'suite_title' => $title, 'suite_sub' => $sub, 'suite_nav' => $nav, 'suite_body' => $body, 'suite_phone' => $this->_phone()));
        if ($data['suite_phone']) {
            $this->load->view('mobile/tyre_suite', $data);
            return;
        }
        $data['content'] = $this->load->view('tyre_suite/page', $data, TRUE);
        $this->load->view('mp_layout', $data);
    }

    private function _allow(array $any) {
        foreach ($any as $permission) if ($this->permissions($permission)) return true;
        $this->permission_check($any[0]);
        return false;
    }

    /** Run a form action, then go back to where the form was. */
    private function _act($back, $done, callable $work) {
        if ($this->input->method() !== 'post') redirect(base_url($back));
        try {
            $result = $work();
            $this->session->set_flashdata('success', $done);
            if (is_string($result)) $back = $result;
        } catch (InvalidArgumentException $e) {
            $this->session->set_flashdata('error', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Tyre suite: '.$e->getMessage());
            $this->session->set_flashdata('error', 'That could not be saved. Please try again.');
        }
        redirect(base_url($back));
    }

    /* ---------- fitting bay ---------- */

    public function bay() {
        $this->_allow(array('sales_view', 'service_jobs_view'));
        $this->load->model('Fitting_bay_model', 'bay');
        $this->load->model('Tyre_model', 'tyres');
        $choices = $this->db->select('id, warehouse_name')->where('store_id', $this->store)->where('status', 1)->order_by('id', 'ASC');
        if ($this->branches !== null) $choices->where_in('id', $this->branches ?: array(0));
        $list = array(); foreach ($choices->get('db_warehouse')->result() as $w) $list[(int)$w->id] = $w->warehouse_name;
        $branch = (int)$this->input->get('branch'); if (!isset($list[$branch])) $branch = 0;
        $data = array('bay' => $this->bay->board($this->store, $branch ? array($branch) : $this->branches), 'bay_branches' => $list, 'bay_branch' => $branch, 'bay_people' => $this->bay->technicians($this->store), 'bay_can_edit' => $this->permissions('sales_add') || $this->permissions('service_jobs_edit'), 'suite_phone' => $this->_phone());
        if ($this->input->get('part') === '1') { $this->load->view('tyre_suite/bay_board', $data); return; }
        $data['bay_services'] = $this->tyres->job_services($this->store);
        $home = (int)$this->session->userdata('default_warehouse_id');
        $data['bay_home'] = $branch ?: (isset($list[$home]) ? $home : (int)key($list));
        $this->_page('Fitting Bay', 'Cars waiting, being worked on and ready to go', 'suite-bay', 'tyre_suite/bay', $data);
    }

    private function _bay_url() {
        $branch = (int)$this->input->post('branch');
        return 'tyre_suite/bay'.($branch ? '?branch='.$branch : '');
    }

    public function bay_add() {
        $this->_allow(array('sales_add', 'service_jobs_add'));
        $this->load->model('Fitting_bay_model', 'bay');
        $this->_act($this->_bay_url(), 'Car added to the board.', function () {
            $at = (int)$this->input->post('warehouse_id');
            $real = $this->db->where('id', $at)->where('store_id', $this->store)->where('status', 1)->count_all_results('db_warehouse');
            if (!$real || ($this->branches !== null && !in_array($at, $this->branches, true))) throw new InvalidArgumentException('Choose the branch the car is at.');
            $work = array_merge((array)$this->input->post('work'), array($this->input->post('other_work')));
            $this->bay->add($this->store, $at, array('work' => $work) + array_intersect_key($this->input->post(), array_flip(array('plate', 'customer_name', 'phone'))));
        });
    }

    public function bay_move($id = 0) {
        $this->_allow(array('sales_add', 'service_jobs_edit'));
        $this->load->model('Fitting_bay_model', 'bay');
        $this->_act($this->_bay_url(), 'Board updated.', function () use ($id) {
            $this->bay->move($this->_job($id), (string)$this->input->post('move'));
        });
    }

    public function bay_details($id = 0) {
        $this->_allow(array('sales_add', 'service_jobs_edit'));
        $this->load->model('Fitting_bay_model', 'bay');
        $this->_act($this->_bay_url(), 'Details saved.', function () use ($id) {
            $job = $this->_job($id); $other = (int)$this->input->post('same_as');
            if ($other) { $this->bay->merge($job, $this->_job($other)); return; }
            $this->bay->details($job, $this->input->post());
        });
    }

    private function _job($id) {
        $job = $this->bay->get($this->store, $id, $this->branches);
        if (!$job) throw new InvalidArgumentException('That car is not on your board.');
        return $job;
    }

    /* ---------- fleet accounts ---------- */

    private function _month() {
        $month = (string)$this->input->get('month');
        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month) && $month <= date('Y-m') ? $month : date('Y-m');
    }

    public function fleets() {
        $this->permission_check('customers_view'); $this->permission_check('sales_view');
        $this->load->model('Fleet_account_model', 'fleets');
        $month = $this->_month(); $search = mb_substr(trim((string)$this->input->get('q', TRUE)), 0, 60);
        $this->_page('Fleet Accounts', 'Companies with two or more vehicles, billed on one monthly statement', 'suite-fleets', 'tyre_suite/fleets', array('month' => $month, 'search' => $search, 'companies' => $this->fleets->companies($this->store, $month, $search)));
    }

    public function fleet($customer_id = 0) {
        $this->belong_to('db_customers', (int)$customer_id);
        $this->permission_check('customers_view'); $this->permission_check('sales_view');
        $this->load->model('Fleet_account_model', 'fleets');
        $month = $this->_month();
        $customer = $this->db->where('id', (int)$customer_id)->where('store_id', $this->store)->get('db_customers')->row();
        $statement = $this->fleets->statement($this->store, (int)$customer_id, $month);
        $phone = mp_format_whatsapp_phone(trim((string)$customer->mobile));
        $data = array('customer' => $customer, 'month' => $month, 'st' => $statement, 'share' => $phone !== '' ? 'https://wa.me/'.$phone.'?text='.rawurlencode($this->fleets->message($customer, $statement, get_store_name($this->store))) : '');
        if ($this->input->get('print') === '1') {
            $data['store'] = $this->db->where('id', $this->store)->get('db_store')->row();
            $data['accounts'] = $this->_bank_accounts();
            $this->load->view('tyre_suite/fleet_print', array_merge($this->data, $data));
            return;
        }
        $this->_page('Fleet Statement', $customer->customer_name.', '.date('F Y', strtotime($month.'-01')), 'suite-fleets', 'tyre_suite/fleet', $data);
    }

    /** Where the company can pay: the bank accounts the shop also offers on invoices. */
    private function _bank_accounts() {
        if (!$this->db->field_exists('bank_account_number', 'ac_accounts')) return array();
        return $this->db->select('bank_name, bank_account_name, bank_account_number')->where('store_id', $this->store)->where('status', 1)->where('bank_account_number !=', '')->order_by('account_name', 'ASC')->limit(3)->get('ac_accounts')->result();
    }

    /* ---------- tyre claims ---------- */

    private function _claims() {
        if (!mp_feature_enabled('warranty_tracking')) $this->show_access_denied_page('Turn on Warranty Tracking in Business Profile to record tyre claims.');
        $this->permission_check('sales_view');
        $this->load->model('Warranty_claim_model', 'claims');
    }

    private function _may_decide() {
        return $this->permissions('sales_return_add') || $this->permissions('sales_edit');
    }

    public function claims() {
        $this->_claims();
        $search = mb_substr(trim((string)$this->input->get('q', TRUE)), 0, 60); $all = $this->input->get('show') === 'all';
        $this->_page('Tyre Claims', 'Tyres customers brought back under warranty', 'suite-claims', 'tyre_suite/claims', array('claims' => $this->claims->tyre_claims($search, !$all && $search === ''), 'search' => $search, 'all' => $all, 'faults' => Warranty_claim_model::TYRE_FAULTS));
    }

    public function claim_new($line_id = 0) {
        $this->_claims();
        $old = array(); $error = '';
        if ($this->input->method() === 'post') {
            $old = $this->input->post(); $saved = array();
            try {
                $saved = $this->_photos();
                $id = $this->claims->create_tyre((int)$line_id, $old, $saved);
                $this->session->set_flashdata('success', 'Claim opened.');
                redirect(base_url('tyre_suite/claim/'.$id));
            } catch (Throwable $e) {
                foreach ($saved as $path) @unlink(FCPATH.$path);
                if (!$e instanceof InvalidArgumentException) log_message('error', 'Tyre claim: '.$e->getMessage());
                $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'The claim could not be saved. Please try again.';
            }
        }
        $search = mb_substr(trim((string)$this->input->get('q', TRUE)), 0, 60);
        $line = (int)$line_id ? ($this->claims->find_sold_tyres('', (int)$line_id)[0] ?? null) : null;
        if ((int)$line_id && !$line) show_404();
        $this->_page('New Tyre Claim', $line ? 'Record what you can see and measure' : 'Find the sale the tyre came from', 'suite-claims', 'tyre_suite/claim_new', array('line' => $line, 'search' => $search, 'found' => $line ? array() : $this->claims->find_sold_tyres($search), 'faults' => Warranty_claim_model::TYRE_FAULTS, 'old' => $old, 'error' => $error, 'photo_limit' => Warranty_claim_model::PHOTO_LIMIT));
    }

    public function claim($id = 0) {
        $this->_claims();
        $claim = $this->claims->tyre_claim((int)$id);
        if (!$claim) show_404();
        $this->_page($claim->claim_code, $claim->customer_name ?: 'Walk-in customer', 'suite-claims', 'tyre_suite/claim', array('claim' => $claim, 'next' => $this->claims->next_statuses($claim->status), 'faults' => Warranty_claim_model::TYRE_FAULTS, 'may_decide' => $this->_may_decide(), 'may_return' => $this->permissions('sales_return_edit'), 'photo_room' => max(0, Warranty_claim_model::PHOTO_LIMIT - count($claim->photos))));
    }

    public function claim_update($id = 0) {
        $this->_claims();
        if (!$this->_may_decide()) $this->permission_check('sales_return_add');
        $this->_act('tyre_suite/claim/'.(int)$id, 'Claim updated.', function () use ($id) {
            $claim = $this->claims->tyre_claim((int)$id);
            if (!$claim) throw new InvalidArgumentException('That claim could not be found.');
            $status = (string)$this->input->post('status'); $note = trim(strip_tags((string)$this->input->post('note')));
            if ($status !== '') {
                $decision = in_array($status, array('inspecting', 'approved', 'rejected', 'cancelled', 'awaiting_parts'), true);
                if (in_array($status, array('approved', 'rejected'), true) && $note === '') throw new InvalidArgumentException('Say why the claim is being '.$status.'.');
                if (!$decision && $note === '') throw new InvalidArgumentException('Say what was done for the customer.');
                $this->claims->update_status((int)$id, $status, $decision ? $note : '', $decision ? '' : $note);
            }
            $this->claims->save_tyre_outcome((int)$id, $this->input->post('credit_amount'), $this->input->post('supplier_ref'));
        });
    }

    public function claim_photos($id = 0) {
        $this->_claims();
        $this->_act('tyre_suite/claim/'.(int)$id, 'Photos added.', function () use ($id) {
            $claim = $this->claims->tyre_claim((int)$id);
            if (!$claim) throw new InvalidArgumentException('That claim could not be found.');
            $saved = $this->_photos(Warranty_claim_model::PHOTO_LIMIT - count($claim->photos));
            if (!$saved) throw new InvalidArgumentException('Choose at least one photo.');
            $this->claims->add_photos((int)$id, $saved);
        });
    }

    /**
     * Save uploaded photos as fresh JPEGs. Redrawing them drops anything hidden
     * in the file, including where the phone was when the picture was taken.
     */
    private function _photos($room = Warranty_claim_model::PHOTO_LIMIT) {
        $files = $_FILES['photos'] ?? null; $saved = array();
        if (!$files || !is_array($files['tmp_name'])) return $saved;
        $picked = array_keys(array_filter($files['error'], function ($e) { return $e !== UPLOAD_ERR_NO_FILE; }));
        if (count($picked) > max(0, $room)) throw new InvalidArgumentException('A claim can hold '.Warranty_claim_model::PHOTO_LIMIT.' photos.');
        $dir = 'uploads/warranty_claims/'.$this->store.'/';
        try {
            foreach ($picked as $i) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($files['tmp_name'][$i]) || $files['size'][$i] > 12 * 1048576) throw new InvalidArgumentException('One photo did not upload. Use photos under 12 MB each.');
                $info = @getimagesize($files['tmp_name'][$i]);
                $open = array(IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp')[$info[2] ?? 0] ?? null;
                if (!$open || $info[0] * $info[1] > 40000000) throw new InvalidArgumentException('Photos must be JPG, PNG or WebP pictures.');
                $image = @$open($files['tmp_name'][$i]);
                if (!$image) throw new InvalidArgumentException('One photo could not be read. Please take it again.');
                $turn = $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (array(3 => 180, 6 => 270, 8 => 90)[(int)((@exif_read_data($files['tmp_name'][$i]) ?: array())['Orientation'] ?? 0)] ?? 0) : 0;
                if ($turn) $image = imagerotate($image, $turn, 0);
                $scale = min(1, 1600 / max(imagesx($image), imagesy($image)));
                $w = max(1, (int)round(imagesx($image) * $scale)); $h = max(1, (int)round(imagesy($image) * $scale));
                $clean = imagecreatetruecolor($w, $h); imagefill($clean, 0, 0, imagecolorallocate($clean, 255, 255, 255));
                imagecopyresampled($clean, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));
                if (!is_dir(FCPATH.$dir) && !@mkdir(FCPATH.$dir, 0755, true)) throw new RuntimeException('Cannot create '.$dir);
                $path = $dir.bin2hex(random_bytes(16)).'.jpg';
                if (!imagejpeg($clean, FCPATH.$path, 82)) throw new RuntimeException('Cannot write '.$path);
                imagedestroy($image); imagedestroy($clean);
                $saved[] = $path;
            }
        } catch (Throwable $e) {
            foreach ($saved as $path) @unlink(FCPATH.$path);
            throw $e;
        }
        return $saved;
    }

    /* ---------- money owed by credit companies ---------- */

    public function provider_payments() {
        $this->permission_check('sales_payment_view');
        $this->load->model('Provider_payment_model', 'provider_payments');
        $received = $this->input->get('show') === 'received'; $providers = $this->provider_payments->providers($this->store);
        $this->_page('Credit Companies', 'Sales a credit company such as StaggerPay pays you for', 'suite-providers', 'tyre_suite/providers', array('providers' => $providers, 'received' => $received, 'rows' => $providers ? $this->provider_payments->rows($this->store, $received, $this->branches) : array(), 'totals' => $providers ? $this->provider_payments->totals($this->store, $this->branches) : null, 'may_mark' => $this->permissions('sales_payment_add'), 'may_setup' => $this->permissions('payment_modes_view')));
    }

    public function provider_receive($payment_id = 0) {
        $this->permission_check('sales_payment_add');
        $this->load->model('Provider_payment_model', 'provider_payments');
        $undo = $this->input->post('undo') === '1';
        $this->_act('tyre_suite/provider_payments'.($undo ? '?show=received' : ''), $undo ? 'Moved back to waiting.' : 'Marked as received.', function () use ($payment_id, $undo) {
            if ($undo) $this->provider_payments->undo($this->store, (int)$payment_id, $this->branches);
            else $this->provider_payments->receive($this->store, (int)$payment_id, $this->input->post('amount'), (string)$this->input->post('date'), $this->branches);
        });
    }
}
