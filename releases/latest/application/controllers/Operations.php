<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Operations Controller — Placeholder foundation for Phase 4 feature engines
 * Handles: Custom Orders, Packages, Memberships, Kitchen, Laundry, Production, Recipes, Price Catalogue, Public Catalogue
 */
class Operations extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load_info();
        $this->load->model('Business_profile_model', 'bp_model');
        // Defines physio_staff_select() — a no-op filter for non-physio stores.
        if (!function_exists('physio_staff_select')) { $this->load->helper('physio'); }
    }

    private function _check_feature($flag) {
        if (in_array($flag,['production_workflow','recipe_tracking'],true) && (mp_get_store_profile()['industry_type'] ?? '')==='garden_centre_landscaping') {
            if ($this->input->method()==='post') { show_error('Use the Garden production workspace to retain material and output controls.',403);exit; }
            redirect($flag==='recipe_tracking' ? 'garden/materials' : 'garden/production','auto',302);exit;
        }
        if (!mp_feature_enabled($flag)) {
            $this->_render_feature_not_activated($flag);
        }
    }

    private function _render_feature_not_activated($flag, $description = '') {
        $profile = function_exists('mp_get_store_profile') ? mp_get_store_profile() : [];
        $industry_label = '';
        if (is_array($profile) && !empty($profile['industry_type'])) {
            $presets = function_exists('mp_get_business_presets') ? mp_get_business_presets() : [];
            $key = $profile['industry_type'];
            if (is_array($presets) && isset($presets[$key])) {
                $industry_label = ucwords(str_replace(['_','-'], ' ', $key));
            } else {
                $industry_label = ucwords(str_replace(['_','-'], ' ', $key));
            }
        }
        $icons = [
            'treatment_notes'    => 'fa-file-text-o',
            'medical_notes'      => 'fa-file-medical-o',
            'custom_orders'      => 'fa-pencil-square-o',
            'memberships'        => 'fa-id-card',
            'packages'           => 'fa-gift',
            'production_workflow'=> 'fa-industry',
            'recipe_tracking'    => 'fa-cutlery',
            'kitchen_workflow'   => 'fa-utensils',
            'laundry_workflow'   => 'fa-tint',
            'price_catalogue'    => 'fa-book',
            'public_catalogue'   => 'fa-globe',
            'staff_assignment'   => 'fa-user-md',
            'staff_commission'   => 'fa-percent',
            'table_management'   => 'fa-table',
            'delivery_scheduling'=> 'fa-truck',
        ];
        $icon = $icons[$flag] ?? 'fa-lock';

        set_status_header(403);
        $d = $this->data ?? [];
        $d['page_title']      = function_exists('mp_feature_label') ? mp_feature_label($flag) : ucwords(str_replace(['_','-'],' ',$flag));
        $d['feature_label']   = $d['page_title'];
        $d['feature_key']     = $flag;
        $d['industry_label']  = $industry_label;
        $d['icon']            = $icon;
        $d['description']     = $description;
        $d['enable_url']      = base_url('business_profile');
        $d['back_url']        = base_url('dashboard');
        $d['content']         = $this->load->view('operations/feature_not_activated.php', $d, TRUE);
        // Echo before exit — a bare load->view() only fills CI_Output, which
        // exit discards, producing a blank 200.
        echo $this->load->view('mp_layout', $d, TRUE);
        exit;
    }

    private function _render($page_title, $view, $data = []) {
        $d = $this->data ?? [];
        $d['page_title'] = $page_title;
        $d = array_merge($d, $data);
        $d['content'] = $this->load->view($view, $d, TRUE);
        $this->load->view('mp_layout', $d);
    }

    /**
     * Resolve the outlet context used by the restaurant KDS.  A blank outlet
     * means all outlets for consolidated users, or all assigned outlets for
     * staff.  A requested outlet is always checked against both this store and
     * the signed-in user's warehouse assignments.
     */
    private function _kitchen_branch_context() {
        $store_id = get_current_store_id();
        $allowed = function_exists('mp_allowed_warehouse_ids')
            ? mp_allowed_warehouse_ids($store_id)
            : null;
        $branch = (string) $this->input->post_get('branch_id', TRUE);

        if ($this->input->get('branch_id') === NULL && $this->input->post('branch_id') === NULL) {
            $branch = (string) ($this->session->userdata('selected_branch_id') ?: '');
        }

        if ($branch !== '') {
            $valid = $this->db->where('id', (int) $branch)
                ->where('store_id', $store_id)
                ->where('status', 1)
                ->count_all_results('db_warehouse') > 0;
            if (!$valid || ($allowed !== null && !in_array((int) $branch, $allowed, true))) {
                return ['ok' => false];
            }
        }

        if ($this->input->get('branch_id') !== NULL || $this->input->post('branch_id') !== NULL) {
            $this->session->set_userdata('selected_branch_id', $branch);
        }

        if ($branch === '' && $allowed !== null && count($allowed) === 1) {
            $branch = (string) $allowed[0];
            $this->session->set_userdata('selected_branch_id', $branch);
        }

        $this->db->where('store_id', $store_id)->where('status', 1);
        if ($allowed !== null) {
            if (empty($allowed)) {
                $rows = [];
            } else {
                $rows = $this->db->where_in('id', $allowed)
                    ->order_by('warehouse_name', 'asc')->get('db_warehouse')->result();
            }
        } else {
            $rows = $this->db->order_by('warehouse_name', 'asc')->get('db_warehouse')->result();
        }

        $options = [];
        $names = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $names[$id] = (string) $row->warehouse_name;
            $options[] = ['id' => $id, 'name' => (string) $row->warehouse_name];
        }

        return [
            'ok' => true,
            'branch' => $branch,
            'allowed' => $allowed,
            'options' => count($options) > 1 ? $options : [],
            'names' => $names,
            'can_view_all' => $allowed === null,
        ];
    }

    /* ===================== CUSTOM ORDERS ===================== */
    public function custom_orders() {
        $this->_check_feature('custom_orders');
        $this->permission_check('custom_orders_view');
        $this->load->model('custom_orders_model', 'custom_orders');
        $store_id = get_current_store_id();
        $data['counts'] = [];
        foreach (['new','quoted','deposit_paid','in_production','ready','delivered'] as $s) {
            $data['counts'][$s] = $this->custom_orders->count_by_status($store_id, $s);
        }
        $this->_render('Custom Orders', 'operations/custom_orders', $data);
    }

    public function custom_orders_ajax() {
        $this->_check_feature('custom_orders');
        $this->permission_check('custom_orders_view');
        $this->load->model('custom_orders_model', 'custom_orders');
        $list = $this->custom_orders->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $order) {
            $no++;
            $badge = Custom_orders_model::status_badge($order->status);
            $row = [];
            $row[] = $no;
            $row[] = '<span class="label label-default">'.htmlspecialchars($order->order_code).'</span>';
            $row[] = htmlspecialchars($order->customer_name ?: '-');
            $row[] = htmlspecialchars($order->template_item_name ?: $order->item_name ?: '-');
            $row[] = '<span class="label label-'.$badge.'">'.Custom_orders_model::status_label($order->status).'</span>';
            $row[] = show_date($order->due_date);
            $row[] = store_number_format($order->total_amount);
            $actions = '<a href="'.base_url('operations/custom_order/'.$order->id).'" class="btn btn-xs btn-primary" title="Edit"><i class="fa fa-pencil"></i></a> ';
            $actions .= '<button onclick="delete_custom_order('.$order->id.')" class="btn btn-xs btn-danger" title="Delete"><i class="fa fa-trash"></i></button>';
            $row[] = $actions;
            $data[] = $row;
        }
        $output = [
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->custom_orders->count_all(),
            "recordsFiltered" => $this->custom_orders->count_filtered(),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    public function custom_order($id = null) {
        $this->_check_feature('custom_orders');
        $this->permission_check('custom_orders_add');
        $this->load->model('custom_orders_model', 'custom_orders');
        $store_id = get_current_store_id();
        $data['edit_order'] = null;
        $data['history'] = [];
        if ($id) {
            $data['edit_order'] = $this->custom_orders->get($id);
            $data['history'] = $this->custom_orders->get_history($id);
        }
        $data['customers'] = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_customers')->result();
        // Only items that accept custom orders
        $data['items'] = $this->db->where('store_id', $store_id)->where('status', 1)->where('accept_custom_order', 1)->get('db_items')->result();
        $data['staff'] = physio_staff_select($store_id, false);
        $data['preselect_customer_id'] = $this->input->get('customer_id', TRUE) ?: null;
        $this->_render($id ? 'Edit Custom Order' : 'New Custom Order', 'operations/custom_order', $data);
    }

    public function custom_order_save() {
        $this->_check_feature('custom_orders');
        $this->permission_check('custom_orders_add');
        $this->load->model('custom_orders_model', 'custom_orders');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('customer_id', 'Customer', 'trim|required|numeric');
        $this->form_validation->set_rules('item_id', 'Item', 'trim|required|numeric');
        $this->form_validation->set_rules('order_date', 'Order Date', 'trim|required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $customer = $this->db->where('id', $this->input->post('customer_id', TRUE))->get('db_customers')->row();
        $item = $this->db->where('id', $this->input->post('item_id', TRUE))->get('db_items')->row();
        $staff = $this->db->where('id', $this->input->post('staff_id', TRUE))->get('db_users')->row();

        $specs = [];
        $spec_labels = $this->input->post('spec_label', TRUE) ?: [];
        $spec_values = $this->input->post('spec_value', TRUE) ?: [];
        for ($i = 0; $i < count($spec_labels); $i++) {
            if (!empty($spec_labels[$i])) {
                $specs[$spec_labels[$i]] = $spec_values[$i] ?? '';
            }
        }

        $quoted = floatval($this->input->post('quoted_price', TRUE) ?: 0);
        $deposit = floatval($this->input->post('deposit_amount', TRUE) ?: 0);
        $deposit_paid = floatval($this->input->post('deposit_paid', TRUE) ?: 0);
        $total = floatval($this->input->post('total_amount', TRUE) ?: 0);
        $balance = $total - $deposit_paid;

        $order_data = [
            'store_id' => $store_id,
            'customer_id' => (int)$this->input->post('customer_id', TRUE),
            'item_id' => (int)$this->input->post('item_id', TRUE),
            'item_name' => $item ? $item->item_name : '',
            'specifications_json' => !empty($specs) ? json_encode($specs) : null,
            'quoted_price' => $quoted,
            'deposit_amount' => $deposit,
            'deposit_paid' => $deposit_paid,
            'total_amount' => $total,
            'balance_due' => $balance,
            'status' => $this->input->post('status', TRUE) ?: 'new',
            'workflow_template_key' => $item ? ($item->workflow_template_key ?: 'standard') : 'standard',
            'notes' => $this->input->post('notes', TRUE),
            'staff_id' => (int)($this->input->post('staff_id', TRUE) ?: 0),
            'staff_name' => $staff ? $staff->first_name . ' ' . $staff->last_name : '',
            'order_date' => $this->input->post('order_date', TRUE),
            'due_date' => $this->input->post('due_date', TRUE) ?: null,
        ];

        $id = $this->input->post('id', TRUE) ?: null;
        $saved_id = $this->custom_orders->save($order_data, $id);
        echo json_encode(['success' => true, 'id' => $saved_id, 'message' => $id ? 'Order updated.' : 'Order saved.']);
    }

    public function custom_order_delete() {
        $this->_check_feature('custom_orders');
        $this->permission_check('custom_orders_delete');
        $this->load->model('custom_orders_model', 'custom_orders');
        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }
        $this->custom_orders->delete($id);
        echo json_encode(['success' => true, 'message' => 'Order deleted.']);
    }

    public function custom_order_update_status() {
        $this->_check_feature('custom_orders');
        $this->permission_check('custom_orders_edit');
        $this->load->model('custom_orders_model', 'custom_orders');
        $id = $this->input->post('id', TRUE);
        $status = $this->input->post('status', TRUE);
        if (!$id || !$status) {
            echo json_encode(['success' => false, 'message' => 'Missing data']);
            return;
        }
        $this->custom_orders->save(['status' => $status], $id);
        echo json_encode(['success' => true, 'message' => 'Status updated to ' . Custom_orders_model::status_label($status)]);
    }

    /* ===================== PRODUCTION BATCHES ===================== */
    public function production_schedule() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_view');
        $this->load->model('production_batches_model', 'pb');
        $this->load->model('custom_orders_model'); // ensures db_custom_orders table exists
        $store_id = get_current_store_id();

        // Default to this week
        $date_from = $this->input->get('from') ?: date('Y-m-d');
        $date_to = $this->input->get('to') ?: date('Y-m-d', strtotime('+6 days'));
        $status_filter = $this->input->get('status') ?: null;

        $data['date_from'] = $date_from;
        $data['date_to'] = $date_to;
        $data['status_filter'] = $status_filter;
        $data['batches'] = $this->pb->get_schedule($store_id, $date_from, $date_to, $status_filter);
        $data['pending_items'] = $this->pb->get_pending_items($store_id);

        $data['counts'] = [];
        foreach (['planned','prepping','in_production','ready','completed'] as $s) {
            $data['counts'][$s] = $this->pb->count_by_status($store_id, $s);
        }

        $this->_render('Production Schedule', 'operations/production_schedule', $data);
    }

    public function production_batches_ajax() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_view');
        $this->load->model('production_batches_model', 'pb');
        $can_edit = $this->permissions('production_batches_edit');
        $list = $this->pb->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        $warehouse_id = get_store_warehouse_id();
        $store_id = get_current_store_id();
        foreach ($list as $batch) {
            $no++;
            $badge = Production_batches_model::status_badge($batch->status);
            $statuses = Production_batches_model::get_statuses(null, $batch->batch_type);
            $row = [];
            $row[] = $no;
            $row[] = '<span class="label label-default">'.htmlspecialchars($batch->batch_code).'</span>';
            $row[] = htmlspecialchars($batch->batch_name);
            $row[] = show_date($batch->scheduled_date) . ($batch->scheduled_time ? ' <small class="text-muted">'.$batch->scheduled_time.'</small>' : '');
            // Interactive status dropdown
            $statusDropdown = '<select class="form-control input-xs batch-status-select" data-batch-id="'.$batch->id.'" data-current-status="'.$batch->status.'" style="min-width:130px;font-size:12px;">';
            foreach ($statuses as $st) {
                $selected = ($st === $batch->status) ? 'selected' : '';
                $label = Production_batches_model::status_label($st);
                $statusDropdown .= '<option value="'.$st.'" '.$selected.'>'.$label.'</option>';
            }
            $statusDropdown .= '</select> <span class="label label-'.$badge.' status-badge-inline" style="display:none;">'.Production_batches_model::status_label($batch->status).'</span>';
            $row[] = $statusDropdown;
            // Stock check: planned qty vs available for the batch's product item
            $batch_items = $this->pb->get_items($batch->id);
            $stockInfo = '';
            foreach ($batch_items as $bi) {
                $product_item_id = null;
                $planned = (float)$bi->quantity;
                if ($bi->item_type == 'recipe_product') {
                    $rec = $this->db->where('id', $bi->item_id)->get('db_recipes')->row();
                    $product_item_id = $rec ? $rec->product_item_id : null;
                } else if ($bi->item_type == 'custom_order') {
                    $co = $this->db->where('id', $bi->item_id)->get('db_custom_orders')->row();
                    if ($co && $co->item_id) {
                        $product_item_id = $co->item_id;
                    }
                }
                if ($product_item_id && $planned > 0) {
                    $avail = total_available_qty_items_of_warehouse($warehouse_id, $store_id, $product_item_id);
                    $color = ($avail >= $planned) ? 'green' : (($avail > 0) ? 'orange' : 'red');
                    $stockInfo .= '<small class="text-'.$color.'">'.format_qty($planned).' needed / '.format_qty($avail).' in stock</small><br>';
                }
            }
            $row[] = $stockInfo ?: '<small class="text-muted">-</small>';
            $row[] = htmlspecialchars($batch->equipment ?: '-');
            $row[] = htmlspecialchars($batch->staff_name ?: '-');
            $actions = '<a href="'.base_url('operations/production_batch/'.$batch->id).'" class="btn btn-xs btn-primary" title="Edit"><i class="fa fa-pencil"></i></a> ';
            $actions .= '<button onclick="delete_production_batch('.$batch->id.')" class="btn btn-xs btn-danger" title="Delete"><i class="fa fa-trash"></i></button>';
            $row[] = $actions;
            $data[] = $row;
        }
        $output = [
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->pb->count_all(),
            "recordsFiltered" => $this->pb->count_filtered(),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    public function production_batch($id = null) {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_add');
        $this->load->model('production_batches_model', 'pb');
        $this->load->model('custom_orders_model', 'custom_orders');
        $store_id = get_current_store_id();

        $data['edit_batch'] = null;
        $data['batch_items'] = [];
        if ($id) {
            $data['edit_batch'] = $this->pb->get($id);
            $data['batch_items'] = $this->pb->get_items($id);
        }

        $data['staff'] = physio_staff_select($store_id, false);
        // Pending custom orders that can be batched
        $data['pending_orders'] = $this->pb->get_pending_items($store_id);
        $data['preselect_order_id'] = $this->input->get('order_id', TRUE) ?: null;
        // Active recipes for direct recipe-based production
        $data['active_recipes'] = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_recipes')->result();

        // Perfumery: bottling-run form — finished SKUs, packaging items,
        // the batch's bulk liquids, and runs already recorded against it.
        $pb_profile = function_exists('mp_get_store_profile') ? mp_get_store_profile() : [];
        $data['is_perfumery'] = (($pb_profile['industry_type'] ?? '') === 'perfume_shop');
        $data['bottle_products'] = [];
        $data['bottle_items'] = [];
        $data['bulk_items'] = [];
        $data['bottling_runs'] = [];
        if ($data['is_perfumery'] && $id) {
            $this->load->model('perfume_model', 'perfume');
            $warehouse_id = get_store_warehouse_id();
            $data['bottle_products'] = $this->db->select('a.id, a.item_name, a.stock, a.fill_qty, a.bottle_item_id, u.unit_name')
                ->from('db_items a')
                ->join('db_units u', 'u.id = a.unit_id', 'left')
                ->where('a.store_id', $store_id)->where('a.status', 1)
                ->where('a.not_for_sale', 0)->where('a.service_bit', 0)
                ->order_by('a.item_name', 'asc')->get()->result();
            $data['bottle_items'] = $this->db->select('a.id, a.item_name, a.stock, a.capacity_ml, u.unit_name')
                ->from('db_items a')
                ->join('db_units u', 'u.id = a.unit_id', 'left')
                ->where('a.store_id', $store_id)->where('a.status', 1)
                ->where('a.not_for_sale', 1)->where('a.service_bit', 0)
                ->order_by('a.item_name', 'asc')->get()->result();
            $data['bulk_items'] = $this->perfume->get_batch_bulk_items($id, $store_id, $warehouse_id);
            $data['bottling_runs'] = $this->perfume->get_bottling_runs($store_id, $id);
        }

        $this->_render($id ? 'Edit Production Batch' : 'New Production Batch', 'operations/production_batch', $data);
    }

    public function production_batch_save() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_add');
        $this->load->model('production_batches_model', 'pb');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('batch_name', 'Batch Name', 'trim|required');
        $this->form_validation->set_rules('scheduled_date', 'Scheduled Date', 'trim|required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $staff = $this->db->where('id', $this->input->post('staff_id', TRUE))->get('db_users')->row();

        $batch_type = $this->input->post('batch_type', TRUE) ?: 'general';
        $status = $this->input->post('status', TRUE) ?: 'planned';
        // A batch may only sit in statuses valid for its type (a Bottling Run
        // never macerates, a blending batch never skips the chain).
        if (!in_array($status, Production_batches_model::get_statuses(null, $batch_type), true)) {
            echo json_encode(['success' => false, 'message' => 'Status "' . Production_batches_model::status_label($status) . '" is not valid for this batch type.']);
            return;
        }

        $batch_data = [
            'store_id' => $store_id,
            'batch_name' => $this->input->post('batch_name', TRUE),
            'batch_type' => $batch_type,
            'scheduled_date' => $this->input->post('scheduled_date', TRUE),
            'scheduled_time' => $this->input->post('scheduled_time', TRUE) ?: null,
            'equipment' => $this->input->post('equipment', TRUE),
            'staff_id' => (int)($this->input->post('staff_id', TRUE) ?: 0),
            'staff_name' => $staff ? ($staff->first_name . ' ' . $staff->last_name) : '',
            'status' => $status,
            'notes' => $this->input->post('notes', TRUE),
        ];

        $id = $this->input->post('id', TRUE) ?: null;
        $batch_id = $this->pb->save($batch_data, $id);

        // Save batch items
        $item_types = $this->input->post('item_type', TRUE) ?: [];
        $item_ids = $this->input->post('item_id', TRUE) ?: [];
        $item_names = $this->input->post('item_name', TRUE) ?: [];
        $quantities = $this->input->post('quantity', TRUE) ?: [];
        $item_notes = $this->input->post('item_notes', TRUE) ?: [];

        $items = [];
        for ($i = 0; $i < count($item_ids); $i++) {
            if (!empty($item_ids[$i])) {
                $items[] = [
                    'item_type' => $item_types[$i] ?? 'custom_order',
                    'item_id' => (int)$item_ids[$i],
                    'item_name' => $item_names[$i] ?? '',
                    'quantity' => (int)($quantities[$i] ?: 1),
                    'notes' => $item_notes[$i] ?? '',
                ];
            }
        }
        $this->pb->save_items($batch_id, $items);

        echo json_encode(['success' => true, 'id' => $batch_id, 'message' => $id ? 'Batch updated.' : 'Batch saved.']);
    }

    public function production_batch_delete() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_delete');
        $this->load->model('production_batches_model', 'pb');
        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }
        $this->pb->delete($id);
        echo json_encode(['success' => true, 'message' => 'Batch deleted.']);
    }

    public function production_batch_update_status() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_edit');
        $this->load->model('production_batches_model', 'pb');
        $id = $this->input->post('id', TRUE);
        $status = $this->input->post('status', TRUE);
        if (!$id || !$status) {
            echo json_encode(['success' => false, 'message' => 'Missing data']);
            return;
        }
        $batch_for_type = $this->pb->get($id);
        if ($batch_for_type && !in_array($status, Production_batches_model::get_statuses(null, $batch_for_type->batch_type), true)) {
            echo json_encode(['success' => false, 'message' => 'Status "' . Production_batches_model::status_label($status) . '" is not valid for this batch type.']);
            return;
        }
        if ($status == 'completed') {
            $existing = $this->pb->get($id);
            if ($existing && $existing->status === 'completed') {
                echo json_encode(['success' => false, 'message' => 'This batch is already completed and its stock was already posted. Create a new batch to produce more.']);
                return;
            }
            $completed = $this->pb->complete_batch($id);
            if (!$completed) {
                echo json_encode(['success' => false, 'message' => 'Stock update failed. Please check the error log or contact support.']);
                return;
            }
        }
        $this->pb->save(['status' => $status], $id);
        echo json_encode([
            'success' => true,
            'message' => 'Status updated to ' . Production_batches_model::status_label($status),
            'csrf_hash' => $this->security->get_csrf_hash(),
        ]);
    }

    /**
     * Record a bottling run against a batch (perfumery): empties bottles and
     * bulk liquid out of stock, finished bottled units in — one adjustment.
     */
    public function production_bottle_save() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_edit');
        $this->load->model('production_batches_model', 'pb');
        $this->load->model('perfume_model', 'perfume');
        $store_id = get_current_store_id();
        $warehouse_id = get_store_warehouse_id();

        $batch_id = (int)$this->input->post('batch_id', TRUE);
        $product_item_id = (int)$this->input->post('product_item_id', TRUE);
        $bottle_item_id = (int)$this->input->post('bottle_item_id', TRUE);
        $bulk_item_id = (int)$this->input->post('bulk_item_id', TRUE);
        $fill_qty = (float)$this->input->post('fill_qty', TRUE);
        $bottles = (float)$this->input->post('bottles_filled', TRUE);

        $batch = $batch_id ? $this->pb->get($batch_id) : null;
        if (!$batch) {
            echo json_encode(['success' => false, 'message' => 'Batch not found.']);
            return;
        }
        if ($product_item_id <= 0 || $bottle_item_id <= 0 || $bottles <= 0) {
            echo json_encode(['success' => false, 'message' => 'Select the finished product, the bottle item and how many were filled.']);
            return;
        }
        if ($bulk_item_id > 0 && $fill_qty <= 0) {
            echo json_encode(['success' => false, 'message' => 'Enter the volume filled per bottle.']);
            return;
        }

        // Capacity guard: a bottle can't physically hold more than its size
        if ($fill_qty > 0 && $this->db->field_exists('capacity_ml', 'db_items')) {
            $cap = $this->db->select('capacity_ml')->where('id', $bottle_item_id)->get('db_items')->row();
            if ($cap && (float)$cap->capacity_ml > 0 && $fill_qty > (float)$cap->capacity_ml) {
                echo json_encode(['success' => false, 'message' => 'Fill of ' . format_qty($fill_qty) . ' exceeds this bottle\'s capacity of ' . format_qty($cap->capacity_ml) . ' ml.']);
                return;
            }
        }

        // Stock check — never let a fill take bottles or bulk below zero.
        $shortages = [];
        $avail_bottle = total_available_qty_items_of_warehouse($warehouse_id, $store_id, $bottle_item_id);
        if ($avail_bottle < $bottles) {
            $bi = $this->db->select('item_name')->where('id', $bottle_item_id)->get('db_items')->row();
            $shortages[] = ($bi->item_name ?? 'Bottles') . ': need ' . format_qty($bottles) . ', have ' . format_qty($avail_bottle);
        }
        if ($bulk_item_id > 0) {
            $bulk_used = $fill_qty * $bottles;
            $avail_bulk = total_available_qty_items_of_warehouse($warehouse_id, $store_id, $bulk_item_id);
            if ($avail_bulk < $bulk_used) {
                $bi = $this->db->select('item_name')->where('id', $bulk_item_id)->get('db_items')->row();
                $shortages[] = ($bi->item_name ?? 'Bulk liquid') . ': need ' . format_qty($bulk_used) . ', have ' . format_qty($avail_bulk) . ' (complete the blend batch first to post bulk stock)';
            }
        }
        if (!empty($shortages)) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock — ' . implode('; ', $shortages)]);
            return;
        }

        $run_id = $this->perfume->record_bottling([
            'batch_id'        => $batch_id,
            'product_item_id' => $product_item_id,
            'bottle_item_id'  => $bottle_item_id,
            'bulk_item_id'    => $bulk_item_id,
            'fill_qty'        => $fill_qty,
            'bottles_filled'  => $bottles,
            'notes'           => $this->input->post('notes', TRUE),
            'created_by'      => $this->session->userdata('username') ?: 'System',
        ]);
        if (!$run_id) {
            echo json_encode(['success' => false, 'message' => 'Could not record the bottling run. Please check the error log.']);
            return;
        }
        echo json_encode([
            'success' => true,
            'message' => 'Bottling recorded: ' . format_qty($bottles) . ' bottles filled and stocked in.',
            'csrf_hash' => $this->security->get_csrf_hash(),
        ]);
    }

    /**
     * Quick status change from the production schedule list.
     * Forward moves allowed freely. Backward moves require edit permission.
     */
    public function production_batch_quick_status() {
        $this->_check_feature('production_workflow');
        $this->permission_check('production_batches_view');
        $this->load->model('production_batches_model', 'pb');

        $id = $this->input->post('id', TRUE);
        $new_status = $this->input->post('status', TRUE);
        $current_status = $this->input->post('current_status', TRUE);

        if (!$id || !$new_status || !$current_status) {
            echo json_encode(['success' => false, 'message' => 'Missing data']);
            return;
        }

        $batch_for_type = $this->pb->get($id);
        $status_order = array_flip(Production_batches_model::get_statuses(null, $batch_for_type ? $batch_for_type->batch_type : null));
        $current_idx = $status_order[$current_status] ?? -1;
        $new_idx = $status_order[$new_status] ?? -1;

        if ($new_idx < $current_idx) {
            // Backward move: requires edit/approval permission
            if (!$this->permissions('production_batches_edit')) {
                echo json_encode(['success' => false, 'message' => 'Moving status backward requires manager approval. Please ask a team lead to make this change.']);
                return;
            }
        }

        if ($new_status == 'completed') {
            $existing = $this->pb->get($id);
            if ($existing && $existing->status === 'completed') {
                echo json_encode(['success' => false, 'message' => 'This batch is already completed and its stock was already posted. Create a new batch to produce more.']);
                return;
            }
            $shortages = $this->pb->validate_stock_for_batch($id);
            if (!empty($shortages)) {
                $msg = 'Cannot complete — not enough stock:\n';
                foreach ($shortages as $s) {
                    $msg .= '- ' . $s['item_name'] . ': need ' . $s['needed'] . ', have ' . $s['available'] . '\n';
                }
                echo json_encode(['success' => false, 'message' => $msg]);
                return;
            }
            $completed = $this->pb->complete_batch($id);
            if (!$completed) {
                echo json_encode(['success' => false, 'message' => 'Stock update failed. Please check the error log or contact support.']);
                return;
            }
        }
        $this->pb->save(['status' => $new_status], $id);
        echo json_encode([
            'success' => true,
            'message' => 'Status updated to ' . Production_batches_model::status_label($new_status),
            'status' => $new_status,
            'label' => Production_batches_model::status_label($new_status),
            'badge' => Production_batches_model::status_badge($new_status),
            'csrf_hash' => $this->security->get_csrf_hash(),
        ]);
    }

    /* ===================== RECIPES ===================== */
    public function recipes() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('recipes_view');
        $this->load->model('recipe_model', 'recipe');
        $store_id = get_current_store_id();

        $data['categories'] = $this->db->distinct()->select('category')->where('store_id', $store_id)->where('status', 1)->get('db_recipes')->result();
        $data['total_recipes'] = $this->recipe->count_all();

        $this->_render('Recipe Book', 'operations/recipes', $data);
    }

    public function recipes_ajax() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('recipes_view');
        $this->load->model('recipe_model', 'recipe');
        $list = $this->recipe->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $recipe) {
            $no++;
            $total_cost = $this->recipe->calculate_cost($recipe->id);
            $cost_per_unit = $this->recipe->calculate_cost_per_unit($recipe->id);
            $row = [];
            $row[] = $no;
            // Fetch linked product name if any
            $product_name = '-';
            if (!empty($recipe->product_item_id)) {
                $prod = $this->db->where('id', $recipe->product_item_id)->get('db_items')->row();
                if ($prod) $product_name = $prod->item_name;
            }
            $row[] = '<span class="label label-default">'.htmlspecialchars($recipe->recipe_code).'</span>';
            $row[] = htmlspecialchars($recipe->name);
            $row[] = htmlspecialchars($recipe->category ?: '-');
            $row[] = htmlspecialchars($product_name);
            $row[] = '<b>'.number_format($recipe->yield_qty, 2).'</b> <small>'.htmlspecialchars($recipe->yield_unit).'</small>';
            $row[] = '<span class="text-success">'.number_format($cost_per_unit, 2).'</span>';
            $row[] = number_format($total_cost, 2);
            $status = ($recipe->status == 1) ? '<span class="label label-success">Active</span>' : '<span class="label label-default">Inactive</span>';
            $row[] = $status;
            $actions = '<a href="'.base_url('operations/recipe/'.$recipe->id).'" class="btn btn-xs btn-primary" title="Edit"><i class="fa fa-pencil"></i></a> ';
            $actions .= '<button onclick="delete_recipe('.$recipe->id.')" class="btn btn-xs btn-danger" title="Delete"><i class="fa fa-trash"></i></button>';
            $row[] = $actions;
            $data[] = $row;
        }
        $output = [
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->recipe->count_all(),
            "recordsFiltered" => $this->recipe->count_filtered(),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    public function recipe($id = null) {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('recipes_add');
        $this->load->model('recipe_model', 'recipe');
        $store_id = get_current_store_id();

        $data['edit_recipe'] = null;
        $data['ingredients'] = [];
        $data['production_runs'] = [];
        if ($id) {
            $data['edit_recipe'] = $this->recipe->get($id);
            $data['ingredients'] = $this->recipe->get_ingredients($id);
            $data['production_runs'] = $this->recipe->get_production_runs($id);
            $data['total_cost'] = $this->recipe->calculate_cost($id);
            $data['cost_per_unit'] = $this->recipe->calculate_cost_per_unit($id);
        }
        // Only show not_for_sale items (raw materials) in ingredient dropdown
        // Join db_units so each option carries the real base unit_name for the unit dropdown
        $data['items'] = $this->db->select('a.*, u.unit_name')
            ->from('db_items a')
            ->join('db_units u', 'u.id = a.unit_id', 'left')
            ->where('a.store_id', $store_id)
            ->where('a.status', 1)
            ->where('a.not_for_sale', 1)
            ->get()->result();
        // Load unit hierarchy for centralized multi-unit conversion
        $data['unit_hierarchy'] = [];
        if ($this->db->field_exists('parent_unit_id', 'db_units')) {
            $all_units = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_units')->result();
            foreach ($all_units as $u) {
                $data['unit_hierarchy'][$u->id] = $u;
            }
        }
        $data['staff'] = physio_staff_select($store_id, false);
        $data['recipe_categories'] = $this->recipe->get_active_categories($store_id);
        // Product items for Final Product dropdown (items with their unit names)
        // Exclude items flagged "Not for Sale" — those are raw materials, not final products
        $data['product_items'] = $this->db->select('a.id, a.item_name, c.unit_name')
            ->from('db_items a')
            ->join('db_units c', 'c.id = a.unit_id', 'left')
            ->where('a.store_id', $store_id)
            ->where('a.status', 1)
            ->where('a.not_for_sale', 0)
            ->order_by('a.item_name', 'asc')
            ->get()->result();
        $this->_render($id ? 'Edit Recipe' : 'New Recipe', 'operations/recipe', $data);
    }

    public function recipe_save() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('recipes_add');
        $this->load->model('recipe_model', 'recipe');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('name', 'Recipe Name', 'trim|required');
        $this->form_validation->set_rules('yield_qty', 'Yield Quantity', 'trim|required|numeric');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $recipe_data = [
            'store_id' => $store_id,
            'name' => $this->input->post('name', TRUE),
            'category' => $this->input->post('category', TRUE),
            'description' => $this->input->post('description', TRUE),
            'product_item_id' => $this->input->post('product_item_id', TRUE) ? (int)$this->input->post('product_item_id', TRUE) : null,
            'yield_qty' => $this->input->post('yield_qty', TRUE),
            'yield_unit' => $this->input->post('yield_unit', TRUE) ?: 'piece',
            'prep_time' => $this->input->post('prep_time', TRUE) ?: null,
            'cook_time' => $this->input->post('cook_time', TRUE) ?: null,
            'margin_pct' => $this->input->post('margin_pct', TRUE) ?? 30,
            'notes' => $this->input->post('notes', TRUE),
            'status' => $this->input->post('status', TRUE) ?? 1,
        ];
        if ($this->db->field_exists('maceration_days', 'db_recipes')) {
            $recipe_data['maceration_days'] = $this->input->post('maceration_days', TRUE) !== '' ? (int)$this->input->post('maceration_days', TRUE) : 0;
        }

        $id = $this->input->post('id', TRUE) ?: null;
        $recipe_id = $this->recipe->save($recipe_data, $id);

        $item_ids = $this->input->post('item_id', TRUE) ?: [];
        $item_names = $this->input->post('item_name', TRUE) ?: [];
        $qtys = $this->input->post('qty', TRUE) ?: [];
        $units = $this->input->post('unit', TRUE) ?: [];
        $costs = $this->input->post('cost_per_unit', TRUE) ?: [];
        $wastages = $this->input->post('wastage_pct', TRUE) ?: [];

        $ingredients = [];
        for ($i = 0; $i < count($item_names); $i++) {
            if (!empty($item_names[$i]) && $qtys[$i] > 0) {
                $ingredients[] = [
                    'item_id' => (int)($item_ids[$i] ?: 0),
                    'item_name' => $item_names[$i],
                    'qty' => (float)$qtys[$i],
                    'unit' => $units[$i] ?: 'gram',
                    'cost_per_unit' => (float)($costs[$i] ?: 0),
                    'wastage_pct' => (float)($wastages[$i] ?: 0),
                ];
            }
        }
        $this->recipe->save_ingredients($recipe_id, $ingredients);

        // Propagate updated recipe cost to linked product items
        $this->recipe->update_linked_items_cost($recipe_id);

        echo json_encode(['success' => true, 'id' => $recipe_id, 'message' => $id ? 'Recipe updated.' : 'Recipe saved.']);
    }

    public function recipe_delete() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('recipes_delete');
        $this->load->model('recipe_model', 'recipe');
        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }
        $this->recipe->delete($id);
        echo json_encode(['success' => true, 'message' => 'Recipe deleted.']);
    }

    public function recipe_production_run_save() {
        $this->_check_feature('recipe_tracking');
        $this->load->model('recipe_model', 'recipe');
        $store_id = get_current_store_id();

        $data = [
            'store_id' => $store_id,
            'recipe_id' => $this->input->post('recipe_id', TRUE),
            'batch_id' => $this->input->post('batch_id', TRUE) ?: null,
            'planned_qty' => $this->input->post('planned_qty', TRUE),
            'actual_yield' => $this->input->post('actual_yield', TRUE) ?: null,
            'actual_cost' => $this->input->post('actual_cost', TRUE) ?: null,
            'staff_id' => $this->input->post('staff_id', TRUE) ?: null,
            'notes' => $this->input->post('notes', TRUE),
            'run_date' => $this->input->post('run_date', TRUE),
        ];
        $this->recipe->save_production_run($data);
        echo json_encode(['success' => true, 'message' => 'Production run recorded.']);
    }

    /* ===================== MEMBERSHIPS ===================== */

    /**
     * Membership Plans List
     * Route to the creator-focused memberships module so it renders in the main UI shell.
     */
    public function memberships() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_view');
        redirect('memberships');
    }

    /**
     * Add / Edit Membership Plan
     */
    public function membership_plan($id = null) {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_add');

        $this->load->model('membership_model', 'membership');
        $store_id = get_current_store_id();

        $data['edit_plan'] = null;
        if ($id) {
            $data['edit_plan'] = $this->membership->get_plan($id);
        }

        $this->_render($id ? 'Edit Plan' : 'New Plan', 'operations/membership_plan', $data);
    }

    /**
     * Save Membership Plan (AJAX)
     */
    public function membership_plan_save() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_add');

        $this->load->model('membership_model', 'membership');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('plan_name', 'Plan Name', 'trim|required');
        $this->form_validation->set_rules('price', 'Price', 'trim|required|numeric');
        $this->form_validation->set_rules('billing_cycle', 'Billing Cycle', 'trim|required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $plan_data = [
            'store_id' => $store_id,
            'plan_name' => $this->input->post('plan_name', TRUE),
            'plan_code' => $this->input->post('plan_code', TRUE),
            'description' => $this->input->post('description', TRUE),
            'price' => (float)$this->input->post('price', TRUE),
            'billing_cycle' => $this->input->post('billing_cycle', TRUE),
            'discount_percent' => (float)($this->input->post('discount_percent', TRUE) ?: 0),
            'free_services_per_period' => (int)($this->input->post('free_services_per_period', TRUE) ?: 0),
            'priority_booking' => (int)($this->input->post('priority_booking', TRUE) ?: 0),
            'status' => 1
        ];

        $id = $this->input->post('id', TRUE) ?: null;
        $saved_id = $this->membership->save_plan($plan_data, $id);

        echo json_encode(['success' => true, 'id' => $saved_id, 'message' => $id ? 'Plan updated.' : 'Plan created.']);
    }

    /**
     * Delete (deactivate) Membership Plan
     */
    public function membership_plan_delete() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_delete');

        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }

        $this->load->model('membership_model', 'membership');
        $this->membership->delete_plan($id);
        echo json_encode(['success' => true, 'message' => 'Plan deactivated.']);
    }

    /**
     * Toggle plan status
     */
    public function membership_plan_toggle_status() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_edit');

        $id = $this->input->post('id', TRUE);
        $status = $this->input->post('status', TRUE);
        if (!$id) {
            echo json_encode(['success' => false]);
            return;
        }
        $this->load->model('membership_model', 'membership');
        $this->membership->toggle_plan_status($id, $status);
        echo json_encode(['success' => true]);
    }

    /**
     * AJAX: Membership Plans Datatable
     */
    public function membership_plans_ajax() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_view');

        $this->load->model('membership_model', 'membership');

        $list = $this->membership->get_plan_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $plan) {
            $no++;
            $row = [];
            $row[] = $no;
            $row[] = '<b>' . $plan->plan_name . '</b><br><small class="text-muted">' . $plan->plan_code . '</small>';
            $row[] = $this->data['currency'] . ' ' . store_number_format($plan->price);
            $row[] = '<span class="label label-info">' . ucfirst($plan->billing_cycle) . '</span>';
            $row[] = ($plan->discount_percent > 0) ? '<span class="text-green"><b>' . $plan->discount_percent . '% OFF</b></span>' : '<span class="text-muted">-</span>';
            $row[] = ($plan->status == 1)
                ? '<span class="label label-success" style="cursor:pointer" onclick="toggle_plan_status(' . $plan->id . ',0)"> Active </span>'
                : '<span class="label label-danger" style="cursor:pointer" onclick="toggle_plan_status(' . $plan->id . ',1)"> Inactive </span>';
            $actions = '<a class="btn btn-sm btn-primary" href="' . base_url('operations/membership_plan/' . $plan->id) . '" title="Edit"><i class="fa fa-edit"></i></a> ';
            $actions .= '<a class="btn btn-sm btn-danger" href="#" onclick="delete_plan(' . $plan->id . ')" title="Deactivate"><i class="fa fa-trash"></i></a>';
            $row[] = $actions;
            $data[] = $row;
        }

        echo json_encode([
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->membership->count_plan_all(),
            "recordsFiltered" => $this->membership->count_plan_filtered(),
            "data" => $data,
        ]);
    }

    /**
     * Customer Memberships List
     */
    public function customer_memberships() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_view');

        $this->load->model('membership_model', 'membership');
        $store_id = get_current_store_id();

        $this->membership->update_expired_memberships();

        $data['memberships'] = $this->membership->get_store_memberships();
        $data['active_count'] = $this->membership->count_active_memberships($store_id);
        $data['expiring_count'] = $this->membership->count_expiring_soon(7);
        $data['plans'] = $this->membership->get_active_plans($store_id);

        $this->_render('Customer Memberships', 'operations/customer_memberships', $data);
    }

    /**
     * Assign / Renew Membership Form
     */
    public function assign_membership($customer_id = null) {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_add');

        $this->load->model('membership_model', 'membership');
        $store_id = get_current_store_id();

        $data['customer_id'] = $customer_id;
        $data['customers'] = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_customers')->result();
        $data['plans'] = $this->membership->get_active_plans($store_id);
        $data['edit_membership'] = null;

        $membership_id = $this->input->get('renew');
        if ($membership_id) {
            $data['edit_membership'] = $this->membership->get_customer_membership($membership_id);
        }

        $this->_render('Assign Membership', 'operations/assign_membership', $data);
    }

    /**
     * Save Customer Membership (AJAX)
     */
    public function membership_assign_save() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_add');

        $this->load->model('membership_model', 'membership');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('customer_id', 'Customer', 'trim|required|numeric');
        $this->form_validation->set_rules('plan_id', 'Plan', 'trim|required|numeric');
        $this->form_validation->set_rules('start_date', 'Start Date', 'trim|required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $plan = $this->membership->get_plan($this->input->post('plan_id', TRUE));
        if (!$plan) {
            echo json_encode(['success' => false, 'message' => 'Invalid plan selected.']);
            return;
        }

        $start_date = $this->input->post('start_date', TRUE);
        $billing_cycle = $plan->billing_cycle;

        // Calculate end date based on billing cycle
        switch ($billing_cycle) {
            case 'monthly': $end_date = date('Y-m-d', strtotime($start_date . ' +1 month -1 day')); break;
            case 'quarterly': $end_date = date('Y-m-d', strtotime($start_date . ' +3 months -1 day')); break;
            case 'annual': $end_date = date('Y-m-d', strtotime($start_date . ' +1 year -1 day')); break;
            default: $end_date = date('Y-m-d', strtotime($start_date . ' +1 month -1 day'));
        }

        $membership_data = [
            'store_id' => $store_id,
            'customer_id' => (int)$this->input->post('customer_id', TRUE),
            'plan_id' => (int)$this->input->post('plan_id', TRUE),
            'start_date' => $start_date,
            'end_date' => $end_date,
            'next_billing_date' => $end_date,
            'auto_renew' => (int)($this->input->post('auto_renew', TRUE) ?: 0),
            'status' => 'active',
            'payment_status' => 'paid',
            'amount_paid' => (float)($this->input->post('amount_paid', TRUE) ?: $plan->price),
            'payment_method' => $this->input->post('payment_method', TRUE) ?: 'cash',
            'notes' => $this->input->post('notes', TRUE)
        ];

        $membership_id = $this->input->post('membership_id', TRUE) ?: null;
        if ($membership_id) {
            $this->membership->renew_membership($membership_id, $membership_data);
        } else {
            $membership_id = $this->membership->assign_membership($membership_data);
        }

        echo json_encode(['success' => true, 'membership_id' => $membership_id, 'message' => 'Membership saved.']);
    }

    /**
     * Cancel Customer Membership
     */
    public function membership_cancel() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_delete');

        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }

        $this->load->model('membership_model', 'membership');
        $this->membership->cancel_membership($id);
        echo json_encode(['success' => true, 'message' => 'Membership cancelled.']);
    }

    /**
     * AJAX: Customer Memberships Datatable
     */
    public function customer_memberships_ajax() {
        $this->_check_feature('memberships');
        $this->permission_check('memberships_view');

        $this->load->model('membership_model', 'membership');
        $store_id = get_current_store_id();

        $list = $this->membership->get_store_memberships();
        $data = [];
        $no = 0;
        foreach ($list as $m) {
            $no++;
            $row = [];
            $row[] = $no;
            $row[] = '<b>' . $m->customer_name . '</b><br><small class="text-muted">' . $m->mobile . '</small>';
            $row[] = '<b>' . $m->plan_name . '</b><br><small>' . $m->plan_code . '</small>';
            $row[] = show_date($m->start_date) . ' <i class="fa fa-arrow-right text-muted"></i> ' . show_date($m->end_date);

            $today = strtotime(date('Y-m-d'));
            $end = strtotime($m->end_date);
            $days_left = round(($end - $today) / 86400);
            if ($m->status == 'active' && $days_left <= 7 && $days_left >= 0) {
                $row[] = '<span class="label label-warning">' . $days_left . ' days left</span>';
            } else if ($m->status == 'active') {
                $row[] = '<span class="label label-success">Active</span>';
            } else if ($m->status == 'expired') {
                $row[] = '<span class="label label-danger">Expired</span>';
            } else {
                $row[] = '<span class="label label-default">' . ucfirst($m->status) . '</span>';
            }

            $row[] = ($m->auto_renew ? '<span class="label label-info"><i class="fa fa-refresh"></i> Auto</span>' : '<span class="text-muted">-</span>');

            $actions = '<a class="btn btn-sm btn-success" href="' . base_url('operations/assign_membership/' . $m->customer_id . '?renew=' . $m->id) . '" title="Renew"><i class="fa fa-refresh"></i></a> ';
            $actions .= '<a class="btn btn-sm btn-danger" href="#" onclick="cancel_membership(' . $m->id . ')" title="Cancel"><i class="fa fa-times"></i></a>';
            $row[] = $actions;
            $data[] = $row;
        }

        echo json_encode([
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => count($list),
            "recordsFiltered" => count($list),
            "data" => $data,
        ]);
    }

    /**
     * AJAX: Get active membership discount for a customer (used by POS)
     */
    public function ajax_get_customer_membership() {
        $customer_id = $this->input->get('customer_id', TRUE);
        if (!$customer_id) {
            echo json_encode(null);
            return;
        }

        $this->load->model('membership_model', 'membership');
        $discount = $this->membership->get_customer_discount($customer_id);
        echo json_encode($discount);
    }

    /* ===================== TREATMENT NOTES ===================== */

    /**
     * Treatment Notes List
     */
    public function treatment_notes() {
        $this->_check_feature('treatment_notes');
        $this->permission_check('treatment_notes_view');

        $this->load->model('treatment_notes_model', 'notes');
        $store_id = get_current_store_id();

        $data['this_month_count'] = $this->notes->count_this_month($store_id);
        $data['latest_notes'] = $this->notes->get_latest($store_id, 5);

        $this->_render('Treatment Notes', 'operations/treatment_notes', $data);
    }

    /**
     * Add / Edit Treatment Note
     */
    public function treatment_note($id = null) {
        $this->_check_feature('treatment_notes');
        $this->permission_check('treatment_notes_add');

        $this->load->model('treatment_notes_model', 'notes');
        $store_id = get_current_store_id();

        $data['edit_note'] = null;
        if ($id) {
            $data['edit_note'] = $this->notes->get($id);
        }

        $data['customers'] = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_customers')->result();
        // Treatment note author is a clinical role — clinical staff only.
        $data['staff'] = physio_staff_select($store_id, true);

        $this->_render($id ? 'Edit Treatment Note' : 'New Treatment Note', 'operations/treatment_note', $data);
    }

    /**
     * Save Treatment Note (AJAX)
     */
    public function treatment_note_save() {
        $this->_check_feature('treatment_notes');
        $this->permission_check('treatment_notes_add');

        $this->load->model('treatment_notes_model', 'notes');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('customer_id', 'Customer', 'trim|required|numeric');
        $this->form_validation->set_rules('service_type', 'Service Type', 'trim|required');
        $this->form_validation->set_rules('treatment_date', 'Treatment Date', 'trim|required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $customer = $this->db->where('id', $this->input->post('customer_id', TRUE))->get('db_customers')->row();
        $staff = $this->db->where('id', $this->input->post('staff_id', TRUE))->get('db_users')->row();

        $note_data = [
            'store_id' => $store_id,
            'customer_id' => (int)$this->input->post('customer_id', TRUE),
            'service_type' => $this->input->post('service_type', TRUE),
            'notes' => $this->input->post('notes', TRUE),
            'treatment_date' => $this->input->post('treatment_date', TRUE),
            'staff_id' => (int)($this->input->post('staff_id', TRUE) ?: 0),
            'staff_name' => $staff ? $staff->first_name . ' ' . $staff->last_name : '',
            'products_used' => $this->input->post('products_used', TRUE),
            'recommendations' => $this->input->post('recommendations', TRUE),
        ];

        // Parse consumable items
        $consumables = [];
        $item_ids = $this->input->post('consumable_item_id', TRUE) ?: [];
        $item_qtys = $this->input->post('consumable_qty', TRUE) ?: [];
        for ($i = 0; $i < count($item_ids); $i++) {
            $item_id = (int) ($item_ids[$i] ?? 0);
            $qty = floatval($item_qtys[$i] ?? 0);
            if ($item_id > 0 && $qty > 0) {
                $consumables[] = ['item_id' => $item_id, 'qty' => $qty];
            }
        }

        $id = $this->input->post('id', TRUE) ?: null;
        $saved_id = $this->notes->save($note_data, $id, $consumables);

        echo json_encode(['success' => true, 'id' => $saved_id, 'message' => $id ? 'Note updated.' : 'Note saved.']);
    }

    /**
     * AJAX: Get Consumable Items (Not for Sale) for Treatment Notes
     */
    public function ajax_consumable_items() {
        $this->_check_feature('treatment_notes');
        $this->permission_check('treatment_notes_view');
        $store_id = get_current_store_id();
        $term = $this->input->get('term', TRUE);
        $this->db->select('id, item_name, stock, consumable_unit');
        $this->db->from('db_items');
        $this->db->where('store_id', $store_id);
        $this->db->where('status', 1);
        $this->db->where('(not_for_sale = 1)');
        if ($term) {
            $this->db->like('item_name', $term);
        }
        $this->db->limit(50);
        $items = $this->db->get()->result();
        echo json_encode($items);
    }

    /**
     * Delete Treatment Note
     */
    public function treatment_note_delete() {
        $this->_check_feature('treatment_notes');
        $this->permission_check('treatment_notes_delete');

        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }

        $this->load->model('treatment_notes_model', 'notes');
        $this->notes->delete($id);
        echo json_encode(['success' => true, 'message' => 'Note deleted.']);
    }

    /**
     * AJAX: Treatment Notes Datatable
     */
    public function treatment_notes_ajax() {
        $this->_check_feature('treatment_notes');
        $this->permission_check('treatment_notes_view');

        $this->load->model('treatment_notes_model', 'notes');

        $list = $this->notes->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $note) {
            $no++;
            $row = [];
            $row[] = $no;
            $row[] = '<b>' . htmlspecialchars($note->customer_name ?? 'Unknown') . '</b><br><small class="text-muted">' . htmlspecialchars($note->mobile ?? '') . '</small>';
            $row[] = htmlspecialchars($note->service_type);
            $row[] = '<span class="text-muted" style="font-size:12px;">' . nl2br(htmlspecialchars(mb_strimwidth($note->notes ?? '', 0, 100, '...'))) . '</span>';
            $row[] = htmlspecialchars($note->staff_name ?: '-');
            $row[] = show_date($note->treatment_date);
            $actions = '<a class="btn btn-sm btn-primary" href="' . base_url('operations/treatment_note/' . $note->id) . '" title="Edit"><i class="fa fa-edit"></i></a> ';
            $actions .= '<a class="btn btn-sm btn-danger" href="#" onclick="delete_note(' . $note->id . ')" title="Delete"><i class="fa fa-trash"></i></a>';
            $row[] = $actions;
            $data[] = $row;
        }

        echo json_encode([
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->notes->count_all(),
            "recordsFiltered" => $this->notes->count_filtered(),
            "data" => $data,
        ]);
    }

    /* ===================== MEDICAL NOTES (Pharmacy) ===================== */
    public function medical_notes() {
        $this->_check_feature('medical_notes');
        $this->permission_check('medical_notes_view');

        $this->load->model('medical_notes_model', 'med_notes');
        $store_id = get_current_store_id();

        $data['this_month_count'] = $this->med_notes->count_this_month($store_id);
        $data['latest_notes'] = $this->med_notes->get_latest($store_id, 5);
        $data['refill_reminders'] = $this->med_notes->get_refill_reminders($store_id, 7);

        $this->_render('Medical Notes', 'operations/medical_notes', $data);
    }

    public function medical_note($id = null) {
        $this->_check_feature('medical_notes');
        $this->permission_check('medical_notes_add');

        $this->load->model('medical_notes_model', 'med_notes');
        $store_id = get_current_store_id();

        $data['edit_note'] = null;
        if ($id) {
            $data['edit_note'] = $this->med_notes->get($id);
            if (!$data['edit_note']) {
                show_404();
                return;
            }
        }

        $data['customers'] = $this->db->where('store_id', $store_id)->where('delete_bit', 0)
            ->order_by('customer_name', 'asc')->get('db_customers')->result();
        // Medical note author is a clinical role — clinical staff only.
        $data['staff'] = physio_staff_select($store_id, true);

        $this->_render($id ? 'Edit Medical Note' : 'New Medical Note', 'operations/medical_note', $data);
    }

    public function medical_note_save() {
        $this->_check_feature('medical_notes');
        $this->permission_check('medical_notes_add');

        $this->load->model('medical_notes_model', 'med_notes');
        $store_id = get_current_store_id();

        $this->form_validation->set_rules('customer_id', 'Patient', 'trim|required|numeric');
        $this->form_validation->set_rules('note_date', 'Date', 'trim|required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $id = (int)$this->input->post('id', TRUE);
        $customer_id = (int)$this->input->post('customer_id', TRUE);

        $data = [
            'store_id' => $store_id,
            'customer_id' => $customer_id,
            'note_date' => $this->input->post('note_date', TRUE),
            'prescribing_doctor' => $this->input->post('prescribing_doctor', TRUE) ?: null,
            'doctor_contact' => $this->input->post('doctor_contact', TRUE) ?: null,
            'diagnosis' => $this->input->post('diagnosis', TRUE) ?: null,
            'prescription_ref' => $this->input->post('prescription_ref', TRUE) ?: null,
            'allergies_flagged' => $this->input->post('allergies_flagged', TRUE) ?: null,
            'dosage_instructions' => $this->input->post('dosage_instructions', TRUE) ?: null,
            'counselling_notes' => $this->input->post('counselling_notes', TRUE) ?: null,
            'next_refill_date' => $this->input->post('next_refill_date', TRUE) ?: null,
            'refills_remaining' => (int)$this->input->post('refills_remaining', TRUE) ?: 0,
            'staff_id' => (int)$this->input->post('staff_id', TRUE) ?: null,
            'staff_name' => $this->input->post('staff_name', TRUE) ?: null,
            'status' => 'active',
        ];

        // Handle prescription file upload
        if (!empty($_FILES['prescription_file']['name'])) {
            $upload_path = FCPATH . 'uploads/prescriptions/';
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0775, true);
            }
            $config['upload_path']   = $upload_path;
            $config['allowed_types'] = 'jpg|jpeg|png|gif|pdf|webp';
            $config['max_size']      = 5120;
            $config['encrypt_name']  = TRUE;
            $this->load->library('upload', $config);
            if ($this->upload->do_upload('prescription_file')) {
                $upload_data = $this->upload->data();
                $data['prescription_file'] = 'uploads/prescriptions/' . $upload_data['file_name'];
            }
        }

        if (!$id) {
            $data['created_date'] = date('Y-m-d');
            $data['created_time'] = date('H:i:s');
            $data['created_by'] = $this->session->userdata('username') ?? 'system';
        }

        $item_ids = $this->input->post('item_id', TRUE) ?: [];
        $item_qtys = $this->input->post('item_qty', TRUE) ?: [];
        $item_dosages = $this->input->post('item_dosage', TRUE) ?: [];
        $item_durations = $this->input->post('item_duration', TRUE) ?: [];
        $item_instructions = $this->input->post('item_instructions', TRUE) ?: [];

        $items = [];
        for ($i = 0; $i < count($item_ids); $i++) {
            if (!empty($item_ids[$i])) {
                $items[] = [
                    'item_id' => $item_ids[$i],
                    'qty' => $item_qtys[$i] ?? 1,
                    'dosage' => $item_dosages[$i] ?? null,
                    'duration' => $item_durations[$i] ?? null,
                    'instructions' => $item_instructions[$i] ?? null,
                ];
            }
        }

        try {
            $note_id = $this->med_notes->save($data, $id ?: null, $items);
            echo json_encode(['success' => true, 'id' => $note_id, 'message' => $id ? 'Medical note updated.' : 'Medical note saved.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function medical_note_delete() {
        $this->_check_feature('medical_notes');
        $this->permission_check('medical_notes_delete');

        $id = $this->input->post('id', TRUE);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Missing ID']);
            return;
        }

        $this->load->model('medical_notes_model', 'med_notes');
        if (!$this->med_notes->delete($id)) {
            echo json_encode(['success' => false, 'message' => 'Prescription not found in this store.']);
            return;
        }
        echo json_encode(['success' => true, 'message' => 'Medical note deleted.']);
    }

    public function medical_notes_ajax() {
        $this->_check_feature('medical_notes');
        $this->permission_check('medical_notes_view');

        $this->load->model('medical_notes_model', 'med_notes');

        $list = $this->med_notes->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $note) {
            $no++;
            $row = [];
            $row[] = $no;
            $row[] = '<b>' . htmlspecialchars($note->customer_name ?? 'Unknown') . '</b><br><small class="text-muted">' . htmlspecialchars($note->mobile ?? '') . '</small>';
            $row[] = htmlspecialchars($note->prescribing_doctor ?: '-');
            $row[] = '<span class="text-muted" style="font-size:12px;">' . htmlspecialchars(mb_strimwidth($note->diagnosis ?? '', 0, 60, '...')) . '</span>';
            $row[] = !empty($note->prescription_file)
                ? '<a href="' . base_url($note->prescription_file) . '" target="_blank" title="View Prescription" class="text-info"><i class="fa fa-file-image-o fa-lg"></i></a>'
                : '<span class="text-muted">-</span>';
            $reviewStatus = (string)($note->review_status ?? 'approved');
            $row[] = $reviewStatus === 'pending'
                ? '<span class="label label-warning"><i class="fa fa-clock-o"></i> Awaiting review</span>'
                : ($reviewStatus === 'rejected' ? '<span class="label label-danger">Rejected</span>' : '<span class="label label-success">Approved</span>');
            $row[] = $note->refills_remaining > 0
                ? '<span class="label label-info">' . $note->refills_remaining . ' refills</span>'
                : '<span class="text-muted">-</span>';
            $row[] = $note->next_refill_date
                ? '<small>' . show_date($note->next_refill_date) . '</small>'
                : '<span class="text-muted">-</span>';
            $row[] = show_date($note->note_date);
            $row[] = $note->allergies_flagged
                ? '<span class="label label-danger" title="' . htmlspecialchars($note->allergies_flagged) . '"><i class="fa fa-exclamation-triangle"></i> Allergy</span>'
                : '<span class="text-muted">-</span>';
            $dispense = !empty($note->sales_id)
                ? '<a href="' . base_url('sales/invoice/' . $note->sales_id) . '" class="btn btn-xs btn-success" title="View Sale"><i class="fa fa-file-text-o"></i></a> '
                : '<a href="' . base_url('pos?medical_note_id=' . $note->id . '&customer_id=' . $note->customer_id) . '" class="btn btn-xs btn-info" title="Dispense"><i class="fa fa-shopping-cart"></i></a> ';
            $row[] = $dispense
                   . '<a href="' . base_url('operations/medical_note/' . $note->id) . '" class="btn btn-xs btn-primary" title="Edit"><i class="fa fa-pencil"></i></a> '
                   . '<button onclick="delete_medical_note(' . $note->id . ')" class="btn btn-xs btn-danger" title="Delete"><i class="fa fa-trash"></i></button>';
            $data[] = $row;
        }

        echo json_encode([
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->med_notes->count_all(),
            "recordsFiltered" => $this->med_notes->count_filtered(),
            "data" => $data,
        ]);
    }

    public function ajax_medical_items() {
        $this->_check_feature('medical_notes');
        $this->permission_check('medical_notes_view');
        $store_id = get_current_store_id();
        $term = $this->input->get('term', TRUE);
        $this->db->select('id, item_name, item_code, stock');
        $this->db->from('db_items');
        $this->db->where('store_id', $store_id);
        $this->db->where('status', 1);
        $this->db->where('delete_bit', 0);
        if ($term) {
            $this->db->group_start();
            $this->db->like('item_name', $term);
            $this->db->or_like('item_code', $term);
            $this->db->group_end();
        }
        $this->db->limit(20);
        $results = $this->db->get()->result();
        $json = [];
        foreach ($results as $r) {
            $json[] = ['id' => $r->id, 'text' => $r->item_name . ' (' . ($r->item_code ?: 'N/A') . ')', 'stock' => $r->stock];
        }
        echo json_encode($json);
    }

    /* ===================== MENU ITEMS (Restaurant Quick-Add) ===================== */
    public function menu_items() {
        $this->_check_feature('kitchen_workflow');
        $this->permission_check('items_add');

        $this->load->model('items_model', 'items');

        $store_id = get_current_store_id();

        if ($this->input->post('save_menu_item')) {
            // Minimal restaurant item save — reuse items_model logic
            $this->form_validation->set_rules('item_name', 'Item Name', 'trim|required');
            $this->form_validation->set_rules('sales_price', 'Menu Price', 'trim|required|numeric');
            $this->form_validation->set_rules('category_id', 'Category', 'trim|required');

            if ($this->form_validation->run() == TRUE) {
                $category_id = (int)$this->input->post('category_id', TRUE);
                $unit_id = (int)$this->input->post('unit_id', TRUE);
                $tax_id = (int)$this->input->post('tax_id', TRUE);
                $category = $this->db->where('id', $category_id)->where('store_id', $store_id)->where('status', 1)->get('db_category')->row();
                $unit = $unit_id ? $this->db->where('id', $unit_id)->where('store_id', $store_id)->get('db_units')->row() : true;
                $taxQuery = $tax_id ? $this->db->where('id', $tax_id)->where('store_id', $store_id) : null;
                if ($taxQuery && $this->db->field_exists('status', 'db_tax')) $taxQuery->where('status', 1);
                $tax = $taxQuery ? $taxQuery->get('db_tax')->row() : true;
                if (!$category || !$unit || !$tax) {
                    $data['error'] = 'Choose a category, unit, and tax that belong to this store.';
                } else {
                    $result = $this->items->save_record(['command'=>'save']);
                    if ($result === 'success' || strpos($result, 'success') !== false) {
                        $this->session->set_flashdata('success', 'Menu item added! It is now available in POS search.');
                        redirect('operations/kitchen');
                    } else {
                        $data['error'] = $result;
                    }
                }
            }
        }

        $data['categories'] = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_category')->result();
        $this->db->where('store_id', $store_id);
        if ($this->db->field_exists('status', 'db_units')) $this->db->where('status', 1);
        $data['units'] = $this->db->get('db_units')->result();
        $this->db->where('store_id', $store_id);
        if ($this->db->field_exists('status', 'db_tax')) $this->db->where('status', 1);
        $data['taxes'] = $this->db->get('db_tax')->result();
        $this->_render('Menu Items', 'operations/menu_items', $data);
    }

    /* ===================== KITCHEN WORKFLOW ===================== */
    public function kitchen() {
        $this->_check_feature('kitchen_workflow');
        $this->permission_check('store_view');

        $this->load->model('kitchen_model', 'kitchen');
        $store_id = get_current_store_id();
        $branch_context = $this->_kitchen_branch_context();
        $is_ajax = (bool) $this->input->get('ajax');
        if (empty($branch_context['ok'])) {
            if ($is_ajax) {
                set_status_header(403);
                header('Content-Type: application/json');
                echo json_encode(['status' => false, 'message' => 'You are not assigned to this outlet.']);
            } else {
                $this->show_access_denied_page();
            }
            return;
        }

        // Auto-sync any new POS sales into kitchen queue
        $this->kitchen->sync_new_orders($store_id);

        // Bar lane: a separate view of the same tickets, offered only once the
        // store actually sells something routed to the bar. Asking for a lane a
        // store does not have shows its whole board, not an empty screen.
        $data['bar_lane'] = $this->kitchen->has_bar_station($store_id);
        $station = $data['bar_lane'] ? Kitchen_model::clean_station($this->input->get('station')) : 'all';
        $data['station'] = $station;

        // AJAX polling: return just JSON counts
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'status_counts' => $this->kitchen->count_by_status(
                    $store_id,
                    $branch_context['branch'],
                    $branch_context['allowed'],
                    $station
                )
            ]);
            return;
        }

        $data['orders'] = $this->kitchen->get_orders(
            $store_id,
            ['new','preparing','ready'],
            50,
            'DESC',
            $branch_context['branch'],
            $branch_context['allowed'],
            $station
        );
        $data['status_counts'] = $this->kitchen->count_by_status(
            $store_id,
            $branch_context['branch'],
            $branch_context['allowed'],
            $station
        );
        $data['served'] = $this->kitchen->get_served_orders(
            $store_id,
            10,
            $branch_context['branch'],
            $branch_context['allowed'],
            $station
        );
        $data['branch'] = $branch_context['branch'];
        $data['branch_opts'] = $branch_context['options'];
        $data['branch_names'] = $branch_context['names'];
        $data['branch_can_view_all'] = $branch_context['can_view_all'];
        $this->_render(mp_kitchen_board_label(), 'operations/kitchen', $data);
    }

    public function kitchen_update_status() {
        $this->_check_feature('kitchen_workflow');
        $this->permission_check('store_view');

        $kitchen_order_id = $this->input->post('kitchen_order_id', TRUE);
        $status = $this->input->post('status', TRUE);

        if (empty($kitchen_order_id) || empty($status)) {
            echo json_encode(['success' => false, 'message' => 'Missing parameters']);
            return;
        }

        $this->load->model('kitchen_model', 'kitchen');
        $branch_context = $this->_kitchen_branch_context();
        if (empty($branch_context['ok'])) {
            set_status_header(403);
            echo json_encode(['success' => false, 'message' => 'You are not assigned to this outlet.']);
            return;
        }
        $ticket_branch = $this->kitchen->get_order_branch_id((int) $kitchen_order_id);
        if ($ticket_branch === null
            || ($branch_context['branch'] !== '' && (int) $ticket_branch !== (int) $branch_context['branch'])
            || ($branch_context['allowed'] !== null
                && !in_array((int) $ticket_branch, $branch_context['allowed'], true))) {
            set_status_header(403);
            echo json_encode(['success' => false, 'message' => 'This ticket belongs to another outlet.']);
            return;
        }
        $ok = $this->kitchen->update_status($kitchen_order_id, $status);

        echo json_encode([
            'success' => $ok,
            'status'  => $status,
            // A refused move has to say why, or the cook assumes the board is broken.
            'message' => $ok ? '' : trim((string) ($this->kitchen->last_move['error'] ?? '')),
        ]);
    }

    /* ===================== LAUNDRY WORKFLOW ===================== */
    public function laundry() {
        $this->_check_feature('laundry_workflow');
        $this->permission_check('store_view');

        $this->load->model('laundry_model', 'laundry');
        $store_id = get_current_store_id();

        // Verify laundry tables exist; migration handles creation via Updates_model.
        $laundry_tables = ['db_laundry_orders', 'db_laundry_order_items'];
        foreach ($laundry_tables as $tbl) {
            if (!$this->db->table_exists($tbl)) {
                log_message('error', 'Missing required table: ' . $tbl . '. Run the 4.0.2 migration via login.');
            }
        }

        // Auto-sync any new POS sales into laundry queue
        $this->laundry->sync_new_orders($store_id);

        // Load workflow config from industry_settings_json
        $profile = mp_get_store_profile();
        $lw_config = [];
        if (!empty($profile['industry_settings_json'])) {
            $json = json_decode($profile['industry_settings_json'], true);
            if (!empty($json['laundry_workflow'])) {
                $lw_config = $json['laundry_workflow'];
            }
        }
        $data['lw_stages'] = [
            'has_washing' => $lw_config['has_washing'] ?? true,
            'has_ironing' => $lw_config['has_ironing'] ?? true,
        ];

        // Save workflow config if posted
        if ($this->input->post('save_lw_config')) {
            $new_config = [
                'has_washing' => (bool)$this->input->post('has_washing'),
                'has_ironing' => (bool)$this->input->post('has_ironing'),
            ];
            $json = json_decode($profile['industry_settings_json'] ?: '{}', true);
            $json['laundry_workflow'] = $new_config;
            $this->db->where('id', $store_id)->update('db_store', ['industry_settings_json' => json_encode($json)]);
            $this->session->set_flashdata('success', 'Workflow settings saved.');
            redirect('operations/laundry');
        }

        // AJAX polling: return just JSON counts
        if ($this->input->get('ajax')) {
            header('Content-Type: application/json');
            echo json_encode([
                'status_counts' => $this->laundry->count_by_status($store_id)
            ]);
            return;
        }

        $data['orders'] = $this->laundry->get_orders($store_id, ['dropped_off', 'washing', 'ironing', 'ready']);
        $data['status_counts'] = $this->laundry->count_by_status($store_id);
        $data['collected'] = $this->laundry->get_collected_orders($store_id, 10);
        $this->_render('Laundry Workflow', 'operations/laundry', $data);
    }

    public function laundry_update_status() {
        $this->_check_feature('laundry_workflow');
        $this->permission_check('store_view');

        $id = $this->input->post('laundry_order_id', TRUE);
        $status = $this->input->post('status', TRUE);
        $store_id = get_current_store_id();

        $this->load->model('laundry_model', 'laundry');
        $ok = $this->laundry->update_status((int)$id, $store_id, $status);

        header('Content-Type: application/json');
        echo json_encode(['success' => $ok]);
    }

    /* ===================== PRODUCTION WORKFLOW ===================== */
    public function production() {
        $this->_check_feature('production_workflow');
        $this->permission_check('store_view');
        $this->_render('Production Workflow', 'operations/production');
    }

    /* ===================== PRICE CATALOGUE ===================== */
    public function price_catalogue() {
        $this->_check_feature('price_catalogue');
        $this->permission_check('store_view');
        $store_id = get_current_store_id();

        // Load categories for filter
        $categories = $this->db->where('store_id', $store_id)->where('status', 1)
            ->order_by('category_name', 'asc')->get('db_category')->result();

        // Load services for the price list
        $services = $this->db->where('store_id', $store_id)->where('status', 1)
            ->order_by('service_name', 'asc')->get('db_services')->result();

        $data['categories'] = $categories;
        $data['services'] = $services;
        $data['can_edit'] = $this->permissions('items_edit');
        $this->_render('Price Catalogue', 'operations/price_catalogue', $data);
    }

    public function price_catalogue_ajax() {
        $this->_check_feature('price_catalogue');
        $this->permission_check('store_view');
        $store_id = get_current_store_id();

        $categoryId = (int)$this->input->post('category');
        $search = trim($this->input->post('search'));

        // Match the Items screen: stores using retail markup publish MRP, while
        // other stores use their standard selling price. Never show a dated
        // discount or the online checkout override in the catalogue.
        $showRetailPrice = mp_feature_enabled('auto_retail_markup');
        $this->db->select('a.id, a.item_name, a.item_code, a.sales_price, a.mrp, a.stock, a.status, b.category_name, c.brand_name');
        $this->db->from('db_items a');
        $this->db->join('db_category b', 'b.id = a.category_id', 'left');
        $this->db->join('db_brands c', 'c.id = a.brand_id', 'left');
        $this->db->where('a.store_id', $store_id);
        $this->db->where('a.status', 1);
        if($categoryId){
            $this->db->where('a.category_id', $categoryId);
        }
        if($search){
            $this->db->group_start();
            $this->db->like('a.item_name', $search);
            $this->db->or_like('a.item_code', $search);
            $this->db->group_end();
        }
        $this->db->order_by('a.item_name', 'asc');
        $items = $this->db->get()->result();

        $data = [];
        $no = 1;
        foreach($items as $item){
            $row = [];
            $row[] = $no++;
            $row[] = htmlspecialchars($item->item_code ?: '-');
            $row[] = htmlspecialchars($item->item_name);
            $row[] = htmlspecialchars($item->category_name ?: '-');
            $row[] = htmlspecialchars($item->brand_name ?: '-');
            $cataloguePrice = $showRetailPrice ? (float)($item->mrp ?? 0) : (float)$item->sales_price;
            $priceLabel = $showRetailPrice && $cataloguePrice <= 0 ? '—' : store_number_format($cataloguePrice);
            $row[] = '<span class="price-display" data-item-id="'.$item->id.'">'.$priceLabel.'</span>';
            $row[] = $item->stock !== null ? (int)$item->stock : '-';
            $data[] = $row;
        }

        echo json_encode([
            'draw' => (int)($this->input->post('draw') ?? 0),
            'recordsTotal' => count($data),
            'recordsFiltered' => count($data),
            'data' => $data,
            'csrfHash' => $this->security->get_csrf_hash(),
        ]);
    }

    public function price_catalogue_update_price() {
        $this->_check_feature('price_catalogue');
        $this->permission_check_with_msg('items_edit');
        $store_id = get_current_store_id();
        $itemId = (int)$this->input->post('item_id');
        $newPrice = (float)$this->input->post('new_price');

        if(!$itemId || $newPrice < 0){
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            return;
        }

        // Verify item belongs to this store
        $item = $this->db->where('id', $itemId)->where('store_id', $store_id)->get('db_items')->row();
        if(!$item){
            echo json_encode(['success' => false, 'message' => 'Item not found']);
            return;
        }

        $priceColumn = mp_feature_enabled('auto_retail_markup') ? 'mrp' : 'sales_price';
        $this->db->where('id', $itemId)->where('store_id', $store_id)->update('db_items', [$priceColumn => $newPrice]);
        $capture = mp_audit_capture();
        if ($capture) $capture->priceChanged($store_id, $itemId, $item,
            $this->db->where('id', $itemId)->limit(1)->get('db_items')->row(),
            'catalogue', 'price_change', 'Changed from the price list.');
        echo json_encode([
            'success' => true,
            'message' => 'Price updated',
            'new_price' => store_number_format($newPrice),
            'csrf_hash' => $this->security->get_csrf_hash(),
        ]);
    }

    /* ===================== PUBLIC CATALOGUE SETTINGS ===================== */
    public function public_catalogue_settings() {
        $this->_check_feature('public_catalogue');
        $this->permission_check('store_view');
        $store_id = get_current_store_id();
        $profile = $this->bp_model->get_profile($store_id);
        $settings = [];
        if (!empty($profile['industry_settings_json'])) {
            $decoded = json_decode($profile['industry_settings_json'], true);
            if (is_array($decoded) && isset($decoded['catalogue'])) {
                $settings = $decoded['catalogue'];
            }
        }
        $this->load->model('Storefront_model','storefront');
        $sf = $this->storefront->getSettings($store_id);
        $this->_render('Public Catalogue Settings', 'operations/public_catalogue_settings', ['settings' => $settings, 'store_slug' => ($sf ? $sf->store_slug : '')]);
    }

    /* ===================== STAFF ASSIGNMENT ===================== */
    public function staff_assignment() {
        $this->_check_feature('staff_assignment');
        $this->permission_check('store_view');

        $store_id = get_current_store_id();

        // Handle AJAX: assign/unassign staff to service
        if ($this->input->is_ajax_request()) {
            $action = $this->input->post('action', TRUE);
            $service_id = (int)$this->input->post('service_id', TRUE);
            $staff_id   = (int)$this->input->post('staff_id', TRUE);

            if ($action === 'assign' && $service_id && $staff_id) {
                // Upsert
                $exists = $this->db->where('store_id', $store_id)->where('service_id', $service_id)->where('staff_id', $staff_id)->get('db_service_staff')->row();
                if ($exists) {
                    $this->db->where('id', $exists->id)->update('db_service_staff', ['status' => 1]);
                } else {
                    $this->db->insert('db_service_staff', [
                        'store_id'   => $store_id,
                        'service_id' => $service_id,
                        'staff_id'   => $staff_id,
                        'status'     => 1
                    ]);
                }
                echo json_encode(['success' => true]);
                return;
            }
            if ($action === 'unassign' && $service_id && $staff_id) {
                $this->db->where('store_id', $store_id)->where('service_id', $service_id)->where('staff_id', $staff_id)->delete('db_service_staff');
                echo json_encode(['success' => true]);
                return;
            }
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            return;
        }

        // Load all active services for this store
        $services = $this->db->where('status', 1)->where('store_id', $store_id)->order_by('service_name', 'asc')->get('db_services')->result();

        // Load all active staff for this store — clinical roles only in physio
        // (the label reads "Therapist" there), real staff elsewhere.
        $staff_list = physio_staff_select($store_id, true);

        // Load existing assignments
        $assignments = [];
        $assigned = $this->db->where('store_id', $store_id)->where('status', 1)->get('db_service_staff')->result();
        foreach ($assigned as $a) {
            $assignments[$a->service_id][$a->staff_id] = true;
        }

        $data['services']    = $services;
        $data['staff_list']    = $staff_list;
        $data['assignments']   = $assignments;
        $this->_render('Staff Assignment', 'operations/staff_assignment', $data);
    }

    /* ===================== STAFF COMMISSION ===================== */
    public function staff_commission() {
        $this->_check_feature('staff_commission');
        $this->permission_check('store_view');

        $store_id = get_current_store_id();
        $staff_id = $this->input->get('staff_id', TRUE) ?: '';
        $from_date = $this->input->get('from_date', TRUE) ?: date('Y-m-01');
        $to_date = $this->input->get('to_date', TRUE) ?: date('Y-m-d');

        $this->db->select('si.staff_id, u.username as staff_name, si.sales_id, s.sales_code, s.sales_date, si.item_id, i.item_name, si.sales_qty, si.price_per_unit, si.commission_amount, si.total_cost');
        $this->db->from('db_salesitems si');
        $this->db->join('db_sales s', 's.id = si.sales_id', 'left');
        $this->db->join('db_items i', 'i.id = si.item_id', 'left');
        $this->db->join('db_users u', 'u.id = si.staff_id', 'left');
        $this->db->where('si.store_id', $store_id);
        $this->db->where('si.staff_id IS NOT NULL', null, false);
        $this->db->where('si.commission_amount >', 0);
        $this->db->where("(s.sales_date >= '$from_date' AND s.sales_date <= '$to_date')", null, false);
        if(!empty($staff_id)){
            $this->db->where('si.staff_id', $staff_id);
        }
        $this->db->order_by('s.sales_date', 'desc');
        $data['commissions'] = $this->db->get()->result();

        // Summary per staff
        $this->db->select('si.staff_id, u.username as staff_name, SUM(si.commission_amount) as total_commission, COUNT(DISTINCT si.sales_id) as invoice_count, SUM(si.sales_qty) as total_qty');
        $this->db->from('db_salesitems si');
        $this->db->join('db_users u', 'u.id = si.staff_id', 'left');
        $this->db->join('db_sales s', 's.id = si.sales_id', 'left');
        $this->db->where('si.store_id', $store_id);
        $this->db->where('si.staff_id IS NOT NULL', null, false);
        $this->db->where('si.commission_amount >', 0);
        $this->db->where("(s.sales_date >= '$from_date' AND s.sales_date <= '$to_date')", null, false);
        if(!empty($staff_id)){
            $this->db->where('si.staff_id', $staff_id);
        }
        $this->db->group_by('si.staff_id');
        $data['summary'] = $this->db->get()->result();

        $data['staff_list'] = physio_staff_select($store_id, false);
        $data['selected_staff_id'] = $staff_id;
        $data['from_date'] = $from_date;
        $data['to_date'] = $to_date;

        $this->_render('Staff Commission', 'operations/staff_commission', $data);
    }

    /* ===================== TABLE MANAGEMENT ===================== */
    public function table_management() {
        $this->_check_feature('table_management');
        $this->permission_check('store_view');

        $this->load->model('tables_model', 'tables');
        $store_id = get_current_store_id();
        /* A section is offered only where the switch is on and the floor already
         * has the column. A store that has not run 4.0.9.235 sees this screen
         * exactly as it did before, with nothing half-built on it. */
        $sections_on = mp_feature_enabled('waiter_assignment') && $this->tables->has_waiter_column();

        $can_manage_tables = $this->permissions('store_edit');

        // Configuration changes require edit permission and CSRF-protected POST.
        if ($this->input->post('delete_table')) {
            $this->permission_check('store_edit');
            $del_id = (int)$this->input->post('table_id', TRUE);
            $table = $this->tables->get_by_id($del_id, $store_id);
            $deleted = $table && $this->tables->delete($del_id, $store_id);
            $this->session->set_flashdata($deleted ? 'success' : 'error', $deleted ? 'Table deleted.' : 'Table could not be found.');
            redirect('operations/table_management');
        }

        /* Hand a whole area to one waiter, which is how a section is actually
         * given out at the start of the night — one table at a time is too slow
         * when the garden is sixteen seats. */
        if ($sections_on && $this->input->post('assign_section')) {
            $this->permission_check('store_edit');
            $zone = $this->tables->set_zone_waiter($store_id,
                (string) $this->input->post('zone_name', TRUE),
                (int) $this->input->post('zone_waiter_id', TRUE));
            $this->session->set_flashdata($zone['ok'] ? 'success' : 'error', $zone['message']);
            redirect('operations/table_management');
        }

        // Handle save (add / edit)
        if ($this->input->post('save_table')) {
            $this->permission_check('store_edit');
            $this->form_validation->set_rules('table_name', 'Table Name', 'trim|required');
            $this->form_validation->set_rules('capacity', 'Capacity', 'trim|integer');

            if ($this->form_validation->run() == TRUE) {
                $save_data = [
                    'store_id'    => $store_id,
                    'table_name'  => $this->input->post('table_name', TRUE),
                    'table_code'  => $this->input->post('table_code', TRUE),
                    'zone'        => $this->input->post('zone', TRUE),
                    'capacity'    => (int)$this->input->post('capacity', TRUE) ?: 4,
                    'status'      => $this->input->post('status', TRUE) ?: 'available',
                    'sort_order'  => (int)$this->input->post('sort_order', TRUE),
                ];
                $edit_id = $this->input->post('edit_id', TRUE);
                $saved_id = $this->tables->save($save_data, $edit_id ?: null);
                /* The section is on the same form but written through the model
                 * that checks the staff member belongs to this store, so a posted
                 * user id from elsewhere cannot land on this floor. */
                if ($sections_on && $saved_id) {
                    $section = $this->tables->set_waiter((int) $saved_id, $store_id,
                        (int) $this->input->post('waiter_user_id', TRUE));
                    if (!$section['ok']) {
                        $this->session->set_flashdata('error', $section['message']);
                    }
                }
                $this->session->set_flashdata('success', $edit_id ? 'Table updated.' : 'Table added.');
                redirect('operations/table_management');
            }
        }

        $data['tables'] = $this->tables->get_all($store_id);
        $data['zones'] = $this->tables->get_zones($store_id);
        $data['status_counts'] = $this->tables->count_by_status($store_id);
        $data['edit_table'] = null;
        $data['sections_on'] = $sections_on;
        $data['sections'] = $sections_on ? $this->tables->section_summary($store_id) : [];
        $data['waiter_names'] = $sections_on ? $this->tables->waiter_names($store_id) : [];
        $data['section_staff'] = $sections_on ? $this->_tab_staff_options($store_id) : [];
        $data['can_manage_tables'] = $can_manage_tables;

        $edit_id = $this->input->get('edit');
        if (!empty($edit_id)) {
            $data['edit_table'] = $this->tables->get_by_id((int)$edit_id, $store_id);
        }

        $this->_render('Table Management', 'operations/table_management', $data);
    }

    public function table_update_status() {
        $this->_check_feature('table_management');
        $this->permission_check('store_view');

        $id = $this->input->post('table_id', TRUE);
        $status = $this->input->post('status', TRUE);
        $store_id = get_current_store_id();

        $this->load->model('tables_model', 'tables');
        $ok = $this->tables->update_status((int)$id, $store_id, $status);

        header('Content-Type: application/json');
        echo json_encode(['success' => $ok]);
    }

    /* ===================== RUNNING TABS ===================== */

    /**
     * Floor board for running tabs.
     *
     * The money never lives here: every round is a normal invoice and every
     * payment is recorded against that invoice, so this screen only groups the
     * rounds a table has accumulated, names the waiter holding them and closes
     * the tab once nothing is owing.
     */
    public function tabs() {
        $this->_check_feature('running_tabs');
        $this->permission_check('store_view');

        $branch_context = $this->_kitchen_branch_context();
        if (empty($branch_context['ok'])) {
            $this->show_access_denied_page();
            return;
        }

        $this->load->model('tabs_model', 'tabs');
        $store_id = get_current_store_id();

        $data['tabs'] = $this->tabs->list_open($store_id, $branch_context['branch']);
        $data['branch'] = $branch_context['branch'];
        $data['branch_opts'] = $branch_context['options'];
        $data['branch_names'] = $branch_context['names'];
        $data['tables'] = $this->_tab_table_options($store_id);
        $data['staff'] = $this->_tab_staff_options($store_id);
        $data['available'] = $this->tabs->is_available();
        $this->_render('Table Tabs', 'operations/tabs', $data);
    }

    /** Poll-safe list: the POS and the board both read this. */
    public function tabs_ajax() {
        $this->_check_feature('running_tabs');
        $this->_tab_permission();
        $this->load->model('tabs_model', 'tabs');

        $store_id = get_current_store_id();
        $branch = (string) $this->input->get('branch_id', TRUE);
        if ($branch !== '' && !$this->_tab_warehouse_allowed((int) $branch)) {
            set_status_header(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You are not assigned to this outlet.']);
            return;
        }

        $rows = $this->tabs->is_available() ? $this->tabs->list_open($store_id, $branch) : [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id'         => (int) $row->id,
                'tab_code'   => (string) $row->tab_code,
                'table_id'   => (int) $row->table_id,
                'guest_name' => (string) $row->guest_name,
                'waiter_id'  => (int) $row->waiter_user_id,
                'rounds'     => (int) $row->rounds,
                'total'      => (float) $row->total,
                'total_fmt'  => $this->currency((float) $row->total),
                'outstanding'=> (float) $row->outstanding,
                'outstanding_fmt' => $this->currency((float) $row->outstanding),
                'opened_at'  => (string) $row->opened_at,
            ];
        }
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'tabs' => $out]);
    }

    public function tab_open() {
        $this->_tab_write_guard('running_tabs');
        $this->load->model('tabs_model', 'tabs');

        $store_id = get_current_store_id();
        $warehouse_id = (int) $this->input->post('warehouse_id', TRUE);
        if (!$this->_tab_warehouse_allowed($warehouse_id)) {
            $this->_tab_denied('You are not assigned to this outlet.');
            return;
        }

        $result = $this->tabs->open([
            'store_id'        => $store_id,
            'warehouse_id'    => $warehouse_id,
            'table_id'        => (int) $this->input->post('table_id', TRUE),
            'tab_type'        => $this->input->post('tab_type', TRUE),
            'customer_id'     => (int) $this->input->post('customer_id', TRUE),
            'guest_name'      => $this->input->post('guest_name', TRUE),
            'covers'          => (int) $this->input->post('covers', TRUE),
            'note'            => $this->input->post('note', TRUE),
            'idempotency_key' => substr(trim((string) $this->input->post('tab_key', TRUE)), 0, 96),
        ]);
        $this->_tab_respond($result, $result['tab'] ? [
            'id'       => (int) $result['tab']->id,
            'tab_code' => (string) $result['tab']->tab_code,
            'table_id' => (int) $result['tab']->table_id,
        ] : []);
    }

    public function tab_settle() {
        $this->_tab_write_guard('running_tabs');
        $this->load->model('tabs_model', 'tabs');
        $store_id = get_current_store_id();

        $tab = $this->tabs->get((int) $this->input->post('tab_id', TRUE), $store_id);
        if (!$tab) { $this->_tab_respond(['ok' => false, 'message' => 'Tab not found.']); return; }
        if (!$this->_tab_warehouse_allowed((int) $tab->warehouse_id)) {
            $this->_tab_denied('This tab belongs to another outlet.');
            return;
        }
        $this->_tab_respond($this->tabs->settle((int) $tab->id, $store_id));
    }

    public function tab_cancel() {
        $this->_tab_write_guard('running_tabs');
        $this->load->model('tabs_model', 'tabs');
        $store_id = get_current_store_id();

        $tab = $this->tabs->get((int) $this->input->post('tab_id', TRUE), $store_id);
        if (!$tab) { $this->_tab_respond(['ok' => false, 'message' => 'Tab not found.']); return; }
        if (!$this->_tab_warehouse_allowed((int) $tab->warehouse_id)) {
            $this->_tab_denied('This tab belongs to another outlet.');
            return;
        }
        $this->_tab_respond($this->tabs->cancel(
            (int) $tab->id, $store_id, (string) $this->input->post('reason', TRUE)
        ));
    }

    /** Hand a tab to another waiter (shift change, or the manager takes over). */
    public function tab_waiter() {
        $this->_tab_write_guard('running_tabs');
        $this->load->model('tabs_model', 'tabs');
        $store_id = get_current_store_id();

        $tab = $this->tabs->get((int) $this->input->post('tab_id', TRUE), $store_id);
        if (!$tab) { $this->_tab_respond(['ok' => false, 'message' => 'Tab not found.']); return; }
        if (!$this->_tab_warehouse_allowed((int) $tab->warehouse_id)) {
            $this->_tab_denied('This tab belongs to another outlet.');
            return;
        }
        $this->_tab_respond($this->tabs->set_waiter(
            (int) $tab->id, $store_id, (int) $this->input->post('waiter_id', TRUE)
        ));
    }

    /** Rounds on one tab, for the board drawer. Totals stay read-from-ledger. */
    public function tab_rounds() {
        $this->_check_feature('running_tabs');
        $this->_tab_permission();
        $this->load->model('tabs_model', 'tabs');

        $store_id = get_current_store_id();
        $tab = $this->tabs->get((int) $this->input->get('tab_id', TRUE), $store_id);
        if (!$tab) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Tab not found.']);
            return;
        }
        if (!$this->_tab_warehouse_allowed((int) $tab->warehouse_id)) {
            $this->_tab_denied('This tab belongs to another outlet.');
            return;
        }
        header('Content-Type: application/json');
        $totals = $this->tabs->totals((int) $tab->id, $store_id);
        $rounds = [];
        foreach ($this->tabs->rounds((int) $tab->id, $store_id) as $r) {
            $rounds[] = [
                'round_no'     => (int) $r->round_no,
                'sales_id'     => (int) $r->id,
                'sales_code'   => (string) $r->sales_code,
                'created_time' => (string) $r->created_time,
                'total_fmt'    => $this->currency((float) $r->grand_total),
                'unpaid'       => (float) $r->outstanding > 0.005,
                // A voided round stays on the list, struck through: the floor
                // has to see that the round happened and was pulled off.
                'voided'       => (string) $r->sales_status === 'Voided',
                'bill_url'     => base_url('operations/lounge_bill/' . (int) $r->id),
            ];
        }
        echo json_encode([
            'success' => true,
            'tab'     => ['id' => (int) $tab->id, 'tab_code' => (string) $tab->tab_code, 'status' => (string) $tab->status],
            'totals'  => ['rounds' => (int) $totals['rounds'], 'outstanding_fmt' => $this->currency((float) $totals['outstanding']),
                          'tips' => (float) $totals['tips'], 'tips_fmt' => $this->currency((float) $totals['tips'])],
            'rounds'  => $rounds,
        ]);
    }

    /** Tabs are a floor action, so they need the same page permission to write. */
    private function _tab_write_guard($flag) {
        $this->_check_feature($flag);
        $this->_tab_permission();
        if (!$this->input->post()) {
            set_status_header(405);
            $this->_tab_respond(['ok' => false, 'message' => 'Use the tab screen to change a tab.']);
            exit;
        }
    }

    /**
     * Rounds are rung up by whoever holds the `pos` permission, and the floor
     * board is read by whoever holds `store_view`. Either of the two may work a
     * tab — requiring both would lock a cashier out of their own table.
     */
    private function _tab_permission() {
        if ($this->permissions('pos') || $this->permissions('store_view')) return;
        $this->permission_check_with_msg('pos');
    }

    private function _tab_warehouse_allowed($warehouse_id) {
        $allowed = function_exists('mp_allowed_warehouse_ids')
            ? mp_allowed_warehouse_ids(get_current_store_id())
            : null;
        if ($allowed === null) return true;
        if ($warehouse_id <= 0) return true;
        return in_array((int) $warehouse_id, $allowed, true);
    }

    private function _tab_denied($message) {
        set_status_header(403);
        $this->_tab_respond(['ok' => false, 'message' => $message]);
    }

    private function _tab_respond($result, $extra = []) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(
            ['success' => !empty($result['ok']), 'message' => (string) ($result['message'] ?? '')],
            $extra
        ));
    }

    private function _tab_table_options($store_id) {
        if (!$this->db->table_exists('db_tables')) return [];
        $this->db->where('store_id', (int) $store_id);
        $this->db->order_by('sort_order', 'asc')->order_by('table_name', 'asc')->limit(200);
        $rows = $this->db->get('db_tables')->result();
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id'    => (int) $row->id,
                'name'  => (string) $row->table_name,
                'zone'  => (string) $row->zone,
                'status'=> (string) $row->status,
            ];
        }
        return $out;
    }

    private function _tab_staff_options($store_id) {
        if (!$this->db->table_exists('db_users')) return [];
        $this->db->select('id, first_name, last_name, username')->where('store_id', (int) $store_id)
            ->where('status', 1)->order_by('first_name', 'asc')->limit(100);
        $out = [];
        foreach ($this->db->get('db_users')->result() as $row) {
            $name = trim($row->first_name . ' ' . $row->last_name);
            // Floor staff are known by their first name, never by a login.
            $out[] = ['id' => (int) $row->id, 'name' => $name !== '' ? $name : 'Staff'];
        }
        return $out;
    }

    /* ============== FLOOR CORRECTIONS: VOIDS & COMPLIMENTS ============== */

    /**
     * One round, worked on from the floor.
     *
     * The bill is an ordinary invoice and stays one. This screen offers the two
     * corrections a lounge actually needs — take a round off (void) or give one
     * away (compliment) — and refuses them when the ledger says the correction
     * would corrupt something: money already paid, a return already raised, a
     * round the bar has already handed out.
     */
    public function lounge_bill($sales_id = 0) {
        $id = (int) $sales_id;
        if ($id <= 0) { redirect('operations/tabs', 'auto'); return; }
        // One screen works the whole floor: the corrections a round can be given,
        // the tip the guest left and the charge the bill carries. It opens when
        // any one of those is switched on, and shows only the panels that are.
        $floor_flags = ['sale_voids', 'complimentary_items', 'tips_gratuity', 'service_charge', 'waiter_assignment'];
        if (!array_filter($floor_flags, 'mp_feature_enabled')) {
            $this->_check_feature('sale_voids');
            return;
        }
        $this->_tab_permission();

        $this->load->model('bill_adjustments_model', 'floor');
        $bill = $this->floor->is_available() ? $this->floor->bill($id, get_current_store_id()) : null;
        if (!$bill) { $this->show_access_denied_page(); return; }
        if (!$this->_tab_warehouse_allowed((int) ($bill->warehouse_id ?? 0))) {
            show_error('This round belongs to an outlet you are not assigned to.', 403);
            return;
        }

        $data = [];
        $data['bill'] = $bill;
        $data['floor_void_on'] = mp_feature_enabled('sale_voids');
        $data['floor_comp_on'] = mp_feature_enabled('complimentary_items');
        $data['floor_tip_on'] = $this->floor->has_tip_columns() && mp_feature_enabled('tips_gratuity');
        $data['floor_charge_on'] = $this->floor->has_tip_columns() && mp_feature_enabled('service_charge');
        $data['floor_waiter_on'] = $this->floor->has_tip_columns() && mp_feature_enabled('waiter_assignment');
        $data['void_reasons'] = $this->_floor_reasons('void');
        $data['comp_reasons'] = $this->_floor_reasons('comp');
        $data['names'] = $this->_floor_names($bill);
        $data['staff'] = $this->_tab_staff_options(get_current_store_id());
        $data['void_approval'] = $this->_floor_approval_gate('void_sale', (float) $bill->grand_total);
        $this->_render('Round ' . $bill->sales_code, 'operations/lounge_bill', $data);
    }

    /** Take a round off the bill and put its stock back on the shelf. */
    public function bill_void() {
        $this->_floor_write_guard('sale_voids');
        $store_id = get_current_store_id();
        $id = (int) $this->input->post('sales_id', TRUE);

        $this->load->model('bill_adjustments_model', 'floor');
        $bill = $this->floor->bill($id, $store_id);
        if (!$bill) { $this->_tab_respond(['ok' => false, 'message' => 'That bill is not in this store.']); return; }
        if (!$this->_tab_warehouse_allowed((int) ($bill->warehouse_id ?? 0))) {
            $this->_tab_denied('This round belongs to another outlet.');
            return;
        }

        $reason = $this->_floor_reason_text($this->_floor_reasons('void'),
            (string) $this->input->post('reason', TRUE), (string) $this->input->post('reason_other', TRUE));
        if ($reason === '') {
            $this->_tab_respond(['ok' => false, 'message' => 'Say why the round is coming off the bill.']);
            return;
        }

        // A void moves money off a bill, so a store that asks for manager
        // approval on voids keeps it here; the lounge floor cannot bypass it.
        $gate = $this->_floor_approval_gate('void_sale', (float) $bill->grand_total);
        if ($gate['required'] && !$this->_floor_approval_passes($gate, 'void_sale')) {
            $this->_tab_respond(['ok' => false, 'message' => 'A manager has to approve this void. Ask them to enter their PIN.'],
                ['approval_required' => true]);
            return;
        }

        $this->_tab_respond($this->floor->void_round($id, $store_id, $reason,
            (string) $this->session->userdata('inv_username')));
    }

    /**
     * Give items away on a round.
     *
     * The cashier's own call, with no manager PIN in front of it: the house
     * absorbs the cost through COGS, the stock leaves the shelf, and the charge
     * comes off the bill. Who gave it and why are recorded on the line, so the
     * figures still say which round was free and which was only cheaper.
     */
    public function bill_comp() {
        $this->_floor_write_guard('complimentary_items');
        $store_id = get_current_store_id();
        $id = (int) $this->input->post('sales_id', TRUE);

        $this->load->model('bill_adjustments_model', 'floor');
        $bill = $this->floor->bill($id, $store_id);
        if (!$bill) { $this->_tab_respond(['ok' => false, 'message' => 'That bill is not in this store.']); return; }
        if (!$this->_tab_warehouse_allowed((int) ($bill->warehouse_id ?? 0))) {
            $this->_tab_denied('This round belongs to another outlet.');
            return;
        }

        $reason = $this->_floor_reason_text($this->_floor_reasons('comp'),
            (string) $this->input->post('reason', TRUE), (string) $this->input->post('reason_other', TRUE));
        if ($reason === '') {
            $this->_tab_respond(['ok' => false, 'message' => 'Say why the round is on the house.']);
            return;
        }

        $posted = $this->input->post('line_ids');
        $lines = [];
        foreach ((array) $posted as $line_id) {
            if ((int) $line_id > 0) $lines[] = (int) $line_id;
        }
        $lines = array_slice(array_values(array_unique($lines)), 0, 50);
        if (!$lines) {
            $this->_tab_respond(['ok' => false, 'message' => 'Choose the items to give away first.']);
            return;
        }

        $this->_tab_respond($this->floor->comp_lines($id, $store_id, $lines, $reason,
            (string) $this->session->userdata('inv_username')));
    }

    /**
     * One bill in this outlet, checked the same way for every floor write.
     * Answers the request itself and returns null when the caller may not work
     * on it, so each endpoint stays about its own change.
     */
    private function _floor_bill_for_write($flag) {
        $this->_floor_write_guard($flag);
        $this->load->model('bill_adjustments_model', 'floor');
        $bill = $this->floor->is_available()
            ? $this->floor->bill((int) $this->input->post('sales_id', TRUE), get_current_store_id())
            : null;
        if (!$bill) {
            $this->_tab_respond(['ok' => false, 'message' => 'That bill is not in this store.']);
            return null;
        }
        if (!$this->_tab_warehouse_allowed((int) ($bill->warehouse_id ?? 0))) {
            $this->_tab_denied('This round belongs to another outlet.');
            return null;
        }
        return $bill;
    }

    /** Say which waiter served this round — the bill the guest was held to. */
    public function bill_waiter() {
        $bill = $this->_floor_bill_for_write('waiter_assignment');
        if (!$bill) return;
        $this->_tab_respond($this->floor->set_waiter((int) $bill->id, get_current_store_id(),
            (int) $this->input->post('waiter_id', TRUE), (string) $this->session->userdata('inv_username')));
    }

    /**
     * Key in the tip and record the waiter it belongs to.
     *
     * The amount is taken as posted and clamped in the model; it never touches
     * grand_total, so the store's takings stay the store's and the waiter's
     * money stays the waiter's.
     */
    public function bill_tip() {
        $bill = $this->_floor_bill_for_write('tips_gratuity');
        if (!$bill) return;
        $raw = str_replace([',', ' ', '₦'], '', (string) $this->input->post('amount', TRUE));
        if (!is_numeric($raw)) {
            $this->_tab_respond(['ok' => false, 'message' => 'Enter the tip as a number, like 500.']);
            return;
        }
        $this->_tab_respond($this->floor->record_tip((int) $bill->id, get_current_store_id(),
            (float) $raw, (int) $this->input->post('for_waiter_id', TRUE),
            (string) $this->session->userdata('inv_username')));
    }

    /** Add, change or remove the optional service charge on one round. */
    public function bill_service_charge() {
        $bill = $this->_floor_bill_for_write('service_charge');
        if (!$bill) return;
        $percent = (string) $this->input->post('percent', TRUE);
        if ($percent === '' || !is_numeric($percent)) {
            $this->_tab_respond(['ok' => false, 'message' => 'Choose the service charge percentage first.']);
            return;
        }
        $this->_tab_respond($this->floor->set_service_charge((int) $bill->id, get_current_store_id(),
            (float) $percent, (string) $this->session->userdata('inv_username')));
    }

    /**
     * What the floor brought in, and what the guests left them.
     *
     * Takings and tips are never added together: one is store revenue, the
     * other is money the store is holding for a person. The exceptions panel
     * sits beside it because the same question — what happened on my floor —
     * is asked in one sitting at the end of the night.
     */
    public function waiter_takings() {
        $this->_check_feature('waiter_assignment');
        $this->permission_check('store_view');
        $this->load->model('bill_adjustments_model', 'floor');

        $from = $this->_floor_date($this->input->get('from', TRUE), date('Y-m-d', strtotime('-6 days')));
        $to   = $this->_floor_date($this->input->get('to', TRUE), date('Y-m-d'));
        if ($from > $to) { $swap = $from; $from = $to; $to = $swap; }

        $store_id = get_current_store_id();
        $data = [];
        $data['from'] = $from;
        $data['to'] = $to;
        $data['report'] = $this->floor->has_tip_columns()
            ? $this->floor->waiter_report($store_id, $from, $to)
            : ['rows' => [], 'unnamed_tips' => 0.0];
        $data['exceptions'] = $this->floor->is_available()
            ? $this->floor->exceptions_report($store_id, $from, $to)
            : ['comps' => [], 'comp_total' => 0.0, 'comp_items' => 0, 'voids' => [], 'void_total' => 0.0, 'void_rounds' => 0];
        $data['show_exceptions'] = mp_feature_enabled('sale_voids') || mp_feature_enabled('complimentary_items');
        $this->_render('Waiter Takings', 'operations/waiter_takings', $data);
    }

    /** A date the report can trust; anything else falls back to the default. */
    private function _floor_date($value, $default) {
        $date = DateTime::createFromFormat('!Y-m-d', trim((string) $value));
        return ($date && $date->format('Y-m-d') === trim((string) $value)) ? $value : $default;
    }

    /**
     * Voids and compliments are floor actions, so a store may run either one
     * alone. The write endpoints still gate on their own switch.
     */
    private function _floor_write_guard($flag) {
        $this->_check_feature($flag);
        $this->_tab_permission();
        if (!$this->input->post()) {
            set_status_header(405);
            $this->_tab_respond(['ok' => false, 'message' => 'Use the bill screen to correct a round.']);
            return;
        }
    }

    /** Fixed reasons, so the report groups them instead of reading one long note. */
    private function _floor_reasons($kind) {
        if ($kind === 'comp') {
            return ['Regular', 'Birthday or celebration', 'Apology for the wait',
                'Tasting or sample', 'Promotional night', 'Other'];
        }
        return ['Ordered wrong', 'Guest left before it arrived', 'Broken or spilled at the bar',
            'Wrong item rung up', 'Pulled by the manager', 'Other'];
    }

    /**
     * 'Other' carries free text so a lounge is never forced into a reason that
     * does not fit; everything else is stored exactly as offered, which is what
     * lets the report group by it.
     */
    private function _floor_reason_text($allowed, $posted, $other = '') {
        $posted = trim((string) $posted);
        if ($posted === '' || !in_array($posted, $allowed, true)) return '';
        if ($posted !== 'Other') return $posted;
        $other = trim(preg_replace('/\s+/u', ' ', (string) $other));
        return $other === '' ? 'Other' : mb_substr($other, 0, 200);
    }

    /** Is a manager required for this action? Mirrors the POS approval rules. */
    private function _floor_approval_gate($type, $amount = 0) {
        $out = ['required' => false, 'reason' => 'Approval system disabled', 'method' => 'none'];
        // approval_helper is not autoloaded, so its own functions have to be
        // pulled in before they can be asked anything.
        $this->load->helper('approval');
        if (!mp_feature_enabled('manager_approvals') || !function_exists('is_approval_system_enabled')
            || !is_approval_system_enabled()) {
            return $out;
        }
        $this->load->model('approval_settings_model', 'mp_approvals');
        $settings = $this->mp_approvals->getSettings();
        $enabled = $type . '_approval_enabled';
        $method = $type . '_approval_method';
        if (!$settings || empty($settings->$enabled)) {
            $out['reason'] = 'Approval type disabled';
            return $out;
        }
        $out['method'] = $settings->$method ?? 'none';
        if ($out['method'] === 'none' || $out['method'] === '') {
            $out['reason'] = 'No approval method set';
            return $out;
        }
        $out['required'] = true;
        $out['reason'] = 'Approval required';
        $out['amount'] = (float) $amount;
        return $out;
    }

    /** The manager at the bar keys their PIN; verifyApprover does the rest. */
    private function _floor_approval_passes($gate, $type) {
        if (empty($gate['required'])) return true;
        $approver_id = (int) $this->input->post('approver_id', TRUE);
        $input = (string) $this->input->post('approver_pin', TRUE);
        if ($approver_id <= 0 || $input === '') return false;
        $this->load->model('approval_settings_model', 'mp_approvals');
        $field = $type . '_approval_method';
        $settings = $this->mp_approvals->getSettings();
        return (bool) $this->mp_approvals->verifyApprover($approver_id, $input, $settings->$field ?? 'none');
    }

    /** First names for the people recorded on this bill — never logins. */
    private function _floor_names($bill) {
        $usernames = [];
        foreach ((array) ($bill->lines ?? []) as $line) {
            if (!empty($line->comp_by)) $usernames[] = (string) $line->comp_by;
        }
        if (!empty($bill->voided_by)) $usernames[] = (string) $bill->voided_by;
        if (!empty($bill->created_by)) $usernames[] = (string) $bill->created_by;
        $out = [];
        if (!$usernames || !$this->db->table_exists('db_users')) return $out;
        $this->db->select('username, first_name')->where('store_id', get_current_store_id())
            ->where_in('username', array_unique($usernames));
        foreach ($this->db->get('db_users')->result() as $row) {
            $out[(string) $row->username] = trim((string) $row->first_name) ?: (string) $row->username;
        }
        return $out;
    }

    /* ===================== DELIVERY SCHEDULING ===================== */
    public function delivery_scheduling() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $this->_render('Delivery Scheduling', 'operations/delivery_scheduling');
    }

    public function delivery_schedules_ajax() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $list = $this->delivery_model->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $row) {
            $no++;
            $status_badge = [
                'planned' => 'label-default',
                'ready' => 'label-info',
                'out_for_delivery' => 'label-warning',
                'completed' => 'label-success',
                'cancelled' => 'label-danger',
            ][$row->status] ?? 'label-default';

            $items_count = $this->db->where('schedule_id', $row->id)->count_all_results('db_delivery_schedule_items');
            $delivered = $this->db->where('schedule_id', $row->id)->where('delivery_status', 'delivered')->count_all_results('db_delivery_schedule_items');

            $r = [];
            $r[] = $no;
            $r[] = '<b>' . $row->schedule_code . '</b>';
            $r[] = $row->route_name ?: '-';
            $r[] = show_date($row->schedule_date);
            $r[] = $row->driver_name ?: '<span class="text-muted">Unassigned</span>';
            $r[] = $row->vehicle ?: '-';
            $r[] = '<span class="label ' . $status_badge . '">' . ucwords(str_replace('_', ' ', $row->status)) . '</span>';
            $r[] = '<span class="badge bg-green">' . $delivered . '</span> / ' . $items_count;

            $str = '';
            $str .= '<a class="btn btn-sm btn-info" href="' . base_url('operations/delivery_schedule_view/' . $row->id) . '" title="View"><i class="fa fa-eye"></i></a> ';
            if ($this->permissions('store_view')) {
                $str .= '<a class="btn btn-sm btn-primary" href="' . base_url('operations/delivery_schedule_form/' . $row->id) . '" title="Edit"><i class="fa fa-edit"></i></a> ';
            }
            if ($this->permissions('store_view')) {
                $str .= '<button class="btn btn-sm btn-danger" onclick="delete_schedule(' . $row->id . ')" title="Delete"><i class="fa fa-trash"></i></button>';
            }
            $r[] = $str;
            $data[] = $r;
        }
        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->delivery_model->count_all(),
            "recordsFiltered" => $this->delivery_model->count_filtered(),
            "data" => $data,
        );
        echo json_encode($output);
    }

    public function delivery_schedule_form($id = '') {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $data = [];
        if (!empty($id)) {
            $data = $this->delivery_model->get_details($id);
            if(!$data){show_404();return;}
            $data['schedule_items'] = $this->delivery_model->get_schedule_items($id);
        }
        $data['drivers'] = $this->delivery_model->get_drivers(get_current_store_id());
        $data['pending_sales'] = $this->delivery_model->get_pending_sales(get_current_store_id());
        $this->_render(empty($id) ? 'New Delivery Schedule' : 'Edit Delivery Schedule', 'operations/delivery_schedule_form', $data);
    }

    public function delivery_schedule_save() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $result = $this->delivery_model->save_and_update();
        echo $result;
    }

    public function delivery_schedule_view($id = 0) {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        if(!(int)$id){redirect('operations/delivery_scheduling');return;}
        $this->load->model('delivery_model');
        $data = $this->delivery_model->get_details((int)$id);
        if(!$data){show_404();return;}
        $data['schedule_items'] = $this->delivery_model->get_schedule_items($id);
        $this->_render('Delivery Route — ' . ($data['route_name'] ?: $data['schedule_code']), 'operations/delivery_schedule_view', $data);
    }

    public function delivery_schedule_delete() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $id = $this->input->post('q_id');
        echo $this->delivery_model->delete_schedules($id);
    }

    public function delivery_schedule_status() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $id = $this->input->post('id');
        $status = $this->input->post('status');
        echo $this->delivery_model->update_status($id, $status);
    }

    // AJAX: Get pending sales for delivery assignment
    public function ajax_sales_for_delivery() {
        $this->_check_feature('delivery_scheduling');
        $this->load->model('delivery_model');
        $sales = $this->delivery_model->get_pending_sales(get_current_store_id());
        echo json_encode($sales);
    }

    // AJAX: Get drivers
    public function ajax_drivers() {
        $this->_check_feature('delivery_scheduling');
        $this->load->model('delivery_model');
        $drivers = $this->delivery_model->get_drivers(get_current_store_id());
        echo json_encode($drivers);
    }

    // AJAX: Get single driver
    public function ajax_driver_detail() {
        $this->_check_feature('delivery_scheduling');
        $this->load->model('delivery_model');
        $id = (int)$this->input->post('id');
        $driver = $this->delivery_model->get_driver($id);
        if (!$driver) {
            echo json_encode(['status' => false, 'message' => 'Driver not found']);
            return;
        }
        echo json_encode(['status' => true, 'driver' => $driver]);
    }

    // AJAX: Save driver
    public function ajax_save_driver() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $res = $this->delivery_model->save_driver();
        echo json_encode(['status' => $res == 'success', 'message' => $res == 'success' ? 'Saved' : 'Failed', 'csrf_hash' => $this->security->get_csrf_hash()]);
    }

    // AJAX: Delete driver
    public function ajax_delete_driver() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $id = $this->input->post('id');
        $res = $this->delivery_model->delete_driver($id);
        echo json_encode(['status' => $res == 'success', 'message' => $res == 'success' ? 'Removed' : 'Failed', 'csrf_hash' => $this->security->get_csrf_hash()]);
    }

    /**
     * Driver profile page with route history
     */
    public function driver_profile($driver_id = 0) {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');

        $driver = $this->delivery_model->get_driver($driver_id);
        if (!$driver) {
            show_404();
            return;
        }

        $history = $this->delivery_model->get_driver_routes($driver_id);

        $data['page_title'] = 'Driver Profile: ' . ($driver->name ?? 'Unknown');
        $data['driver'] = $driver;
        $data['routes'] = $history['routes'];
        $data['stats'] = $history['stats'];

        $this->_render($data['page_title'], 'operations/driver_profile', $data);
    }

    // AJAX: Mark item delivered
    public function ajax_mark_delivered() {
        $this->_check_feature('delivery_scheduling');
        $this->permission_check('store_view');
        $this->load->model('delivery_model');
        $item_id = $this->input->post('item_id');
        $status = $this->input->post('status');
        $notes = $this->input->post('notes', TRUE);
        echo $this->delivery_model->mark_item_status($item_id, $status, $notes);
    }

    /* ===================== WARRANTY LOOKUP ===================== */
    public function warranty_lookup() {
        if (!mp_feature_enabled('serial_number_tracking') && !mp_feature_enabled('imei_tracking') && !mp_feature_enabled('warranty_tracking')) {
            $this->_render_feature_not_activated('warranty_tracking', 'Warranty lookup requires Serial Number, IMEI, or Warranty tracking to be enabled for your store.');
        }
        $this->permission_check('store_view');
        $search = $this->input->get('search', TRUE);
        $results = [];
        if (!empty($search)) {
            $store_id = get_current_store_id();
            $term = trim($search);

            // Search sold items by serial/IMEI, invoice, customer, or product.
            // Use UNION ALL so each branch can use the right index for a prefix LIKE search.
            $like_term = $this->db->escape_like_str($term) . '%';

            $base_sold = "SELECT si.*, s.sales_date, s.customer_id, s.sales_code, i.item_name, si.warranty_months_snapshot AS warranty_months, si.warranty_start AS effective_warranty_start, si.warranty_end AS effective_warranty_end, c.customer_name, c.mobile
                FROM db_salesitems si
                LEFT JOIN db_sales s ON s.id = si.sales_id
                LEFT JOIN db_items i ON i.id = si.item_id
                LEFT JOIN db_customers c ON c.id = s.customer_id
                WHERE s.store_id = ? AND s.sales_status = 'Final' AND %s";

            $sold_conditions = [
                "si.sold_serial_number LIKE ?",
                "si.sold_imei_number LIKE ?",
                "si.sold_imei_number_2 LIKE ?",
                "s.sales_code LIKE ?",
                "c.customer_name LIKE ?",
                "c.mobile LIKE ?",
                "i.item_name LIKE ?",
            ];

            $sold_parts = [];
            $sold_bind = [];
            foreach ($sold_conditions as $cond) {
                $sold_parts[] = sprintf($base_sold, $cond);
                $sold_bind[] = $store_id;
                $sold_bind[] = $like_term;
            }
            $sold_sql = implode(" UNION ALL ", $sold_parts) . " ORDER BY sales_date DESC LIMIT 100";
            $sold_results = $this->db->query($sold_sql, $sold_bind)->result();

            // Also search unsold units in db_item_barcodes
            $base_unsold = "SELECT b.id as barcode_id, b.item_id, b.serial_number as sold_serial_number, b.imei_number as sold_imei_number, b.imei_number_2 as sold_imei_number_2, b.warranty_months, b.created_date as sales_date, NULL as effective_warranty_start, NULL as effective_warranty_end, i.item_name, 'In Stock' as sales_code, NULL as customer_id, NULL as customer_name, NULL as mobile, 0 as sales_id
                FROM db_item_barcodes b
                LEFT JOIN db_items i ON i.id = b.item_id
                WHERE i.store_id = ? AND b.status = 1 AND %s";

            $unsold_conditions = [
                "b.serial_number LIKE ?",
                "b.imei_number LIKE ?",
                "b.imei_number_2 LIKE ?",
                "i.item_name LIKE ?",
            ];

            $unsold_parts = [];
            $unsold_bind = [];
            foreach ($unsold_conditions as $cond) {
                $unsold_parts[] = sprintf($base_unsold, $cond);
                $unsold_bind[] = $store_id;
                $unsold_bind[] = $like_term;
            }
            $unsold_sql = implode(" UNION ALL ", $unsold_parts) . " ORDER BY sales_date DESC LIMIT 100";
            $unsold_results = $this->db->query($unsold_sql, $unsold_bind)->result();

            $results = array_merge($sold_results, $unsold_results);
        }
        $this->_render('Warranty Lookup', 'operations/warranty_lookup', ['results' => $results, 'search' => $search]);
    }

    public function warranty_claims() {
        if (!mp_feature_enabled('warranty_tracking') && !mp_feature_enabled('serial_number_tracking') && !mp_feature_enabled('imei_tracking')) {
            $this->_render_feature_not_activated('warranty_tracking', 'Warranty claims require warranty, serial number, or IMEI tracking.');
        }
        $this->permission_check('store_view');
        $this->load->model('Warranty_claim_model','warranty_claims_model');
        $error=''; $success='';
        if ($this->input->method()==='post') {
            try {
                $this->warranty_claims_model->create($this->input->post('salesitems_id',TRUE),$this->input->post('issue',FALSE));
                $this->session->set_flashdata('success','Warranty claim opened.');
                redirect('operations/warranty_claims'); return;
            } catch (Throwable $e) { $error=$e->getMessage(); }
        }
        $unit=null;
        $unit_id=(int)$this->input->get('new',TRUE);
        if ($unit_id>0) {
            $unit=$this->db->select('si.id,si.sold_serial_number,si.sold_imei_number,si.sold_imei_number_2,si.warranty_end,s.sales_code,s.sales_date,c.customer_name,i.item_name',false)
                ->from('db_salesitems si')->join('db_sales s','s.id=si.sales_id AND s.store_id=si.store_id','inner')
                ->join('db_items i','i.id=si.item_id AND i.store_id=si.store_id','left')->join('db_customers c','c.id=s.customer_id AND c.store_id=s.store_id','left')
                ->where('si.id',$unit_id)->where('si.store_id',(int)get_current_store_id())->where('s.sales_status','Final')->get()->row();
        }
		$claims=$this->warranty_claims_model->list_claims($this->input->get('search',TRUE));
		foreach($claims as $claim) $claim->next_statuses=$this->warranty_claims_model->next_statuses($claim->status);
		$data=['claims'=>$claims,'search'=>$this->input->get('search',TRUE),'unit'=>$unit,'error'=>$error,'success'=>$success];
        $this->_render('Warranty Claims','operations/warranty_claims',$data);
    }

    public function warranty_claim_update($claim_id=0) {
        if (!mp_feature_enabled('warranty_tracking') && !mp_feature_enabled('serial_number_tracking') && !mp_feature_enabled('imei_tracking')) {
            $this->_render_feature_not_activated('warranty_tracking', 'Warranty claim management requires warranty, serial number, or IMEI tracking.');
        }
        $this->permission_check('store_view');
        $this->load->model('Warranty_claim_model','warranty_claims_model');
        try {
            $this->warranty_claims_model->update_status((int)$claim_id,$this->input->post('status',TRUE),$this->input->post('decision_note',FALSE),$this->input->post('resolution_note',FALSE));
            $this->session->set_flashdata('success','Warranty claim updated.');
        } catch (Throwable $e) { $this->session->set_flashdata('error',$e->getMessage()); }
        redirect('operations/warranty_claims');
    }

    /* ===================== RECIPE CATEGORIES ===================== */
    public function recipe_categories() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('store_view');
        $this->_render('Recipe Categories', 'operations/recipe-categories');
    }

    public function recipe_categories_ajax() {
        $this->_check_feature('recipe_tracking');
        $this->load->model('recipe_category_model', 'rc');
        $list = $this->rc->get_datatables();
        $data = [];
        $no = $_POST['start'] ?? 0;
        foreach ($list as $cat) {
            $no++;
            $row = [];
            $row[] = '<input type="checkbox" name="checkbox[]" value='.$cat->id.' class="checkbox column_checkbox" >';
            $row[] = htmlspecialchars($cat->name);
            $status = ($cat->status == 1)
                ? "<span onclick='update_status(".$cat->id.",0)' id='span_".$cat->id."' class='label label-success' style='cursor:pointer'>Active</span>"
                : "<span onclick='update_status(".$cat->id.",1)' id='span_".$cat->id."' class='label label-danger' style='cursor:pointer'>Inactive</span>";
            $row[] = $status;
            $actions = '<div class="btn-group"><a class="btn btn-primary btn-o dropdown-toggle" data-toggle="dropdown" href="#">Action <span class="caret"></span></a><ul class="dropdown-menu dropdown-light pull-right">';
            if ($this->permissions('store_view')) {
                $actions .= '<li><a href="'.base_url('operations/recipe_category_update/'.$cat->id).'"><i class="fa fa-fw fa-edit text-blue"></i>Edit</a></li>';
            }
            if ($this->permissions('store_view')) {
                $actions .= '<li><a style="cursor:pointer" onclick="delete_category('.$cat->id.')"><i class="fa fa-fw fa-trash text-red"></i>Delete</a></li>';
            }
            $actions .= '</ul></div>';
            $row[] = $actions;
            $data[] = $row;
        }
        $output = [
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->rc->count_all(),
            "recordsFiltered" => $this->rc->count_filtered(),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    public function recipe_category_update($id = null) {
        $this->_check_feature('recipe_tracking');
        $this->permission_check('store_view');
        $this->load->model('recipe_category_model', 'rc');
        $data = [];
        if ($id) {
            $data = $this->rc->get_details($id, $data);
        }
        $this->_render($id ? 'Edit Recipe Category' : 'New Recipe Category', 'operations/recipe-category', $data);
    }

    public function recipe_category_save() {
        $this->_check_feature('recipe_tracking');
        $this->load->model('recipe_category_model', 'rc');
        $this->form_validation->set_rules('name', 'Category Name', 'trim|required');
        if ($this->form_validation->run() == FALSE) {
            echo "Please Enter Category name.";
            return;
        }
        if ($this->input->post('q_id')) {
            echo $this->rc->update_category();
        } else {
            echo $this->rc->verify_and_save();
        }
    }

    public function recipe_category_update_status() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check_with_msg('store_view');
        $this->load->model('recipe_category_model', 'rc');
        $id = $this->input->post('id');
        $status = $this->input->post('status');
        $this->rc->update_status($id, $status);
    }

    public function recipe_category_delete() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check_with_msg('store_view');
        $this->load->model('recipe_category_model', 'rc');
        $id = $this->input->post('q_id');
        echo $this->rc->delete_categories_from_table($id);
    }

    public function recipe_category_multi_delete() {
        $this->_check_feature('recipe_tracking');
        $this->permission_check_with_msg('store_view');
        $this->load->model('recipe_category_model', 'rc');
        $ids = implode(",", $_POST['checkbox']);
        echo $this->rc->delete_categories_from_table($ids);
    }

    /* ===================== STOCK ROTATION (FEFO / FIFO) ===================== */
    public function stock_rotation() {
        $this->_check_feature('expiry_tracking');
        $this->permission_check('warehouse_view');

        $store_id = get_current_store_id();
        $purchase_id = (int) $this->input->get('purchase_id', TRUE);
        $date = $this->input->get('date', TRUE) ?: date('Y-m-d');

        $this->db->select('pi.id, pi.item_id, pi.batch_lot, pi.barcode, pi.expire_date, pi.mfg_date, pi.received_qty, p.purchase_code, p.purchase_date, i.item_name, i.item_image, u.unit_name');
        $this->db->from('db_purchaseitems pi');
        $this->db->join('db_purchase p', 'p.id = pi.purchase_id');
        $this->db->join('db_items i', 'i.id = pi.item_id', 'left');
        $this->db->join('db_units u', 'u.id = i.unit_id', 'left');
        $this->db->where('p.store_id', $store_id);
        $this->db->where('pi.purchase_status', 'Received');
        $this->db->where('pi.received_qty >', 0);
        $this->db->where('pi.expire_date IS NOT NULL');
        if ($purchase_id > 0) {
            $this->db->where('pi.purchase_id', $purchase_id);
        } else {
            $this->db->where('p.purchase_date', $date);
        }
        $received = $this->db->get()->result();

        $rotations = [];
        $has_barcodes = $this->db->table_exists('db_item_barcodes');
        $normalise_rotation_date = function ($value) {
            $value = trim((string) $value);
            if ($value === '' || !is_valid_date($value)) {
                return null;
            }
            return date('Y-m-d', strtotime($value));
        };
        foreach ($received as $r) {
            $old_batches = [];
            if ($has_barcodes) {
                $old = $this->db
                    ->where('item_id', $r->item_id)
                    ->where('status', 1)
                    ->where('qty >', 0)
                    ->where('expire_date IS NOT NULL')
                    ->order_by('expire_date', 'ASC')
                    ->order_by('id', 'ASC')
                    ->get('db_item_barcodes')->result();
                foreach ($old as $b) {
                    $same_batch = (trim((string) ($b->barcode ?? '')) === trim((string) ($r->barcode ?? '')))
                        && (trim((string) ($b->batch_lot ?? '')) === trim((string) ($r->batch_lot ?? '')));
                    if (!$same_batch) {
                        $old_batches[] = $b;
                    }
                }
            }

            // FEFO is expiry-first. Existing shelf batches with an earlier or
            // equal expiry stay in front; a later-expiring incoming batch goes
            // behind them. If the incoming batch expires sooner, it goes in
            // front of later-expiring shelf stock. Batch/lot identifies the
            // stock, while expiry determines the physical order.
            $new_expiry = $normalise_rotation_date($r->expire_date);
            $front_batches = [];
            $behind_batches = [];
            foreach ($old_batches as $batch) {
                $old_expiry = $normalise_rotation_date($batch->expire_date);
                if ($new_expiry !== null && $old_expiry !== null && $old_expiry <= $new_expiry) {
                    $front_batches[] = $batch;
                } else {
                    $behind_batches[] = $batch;
                }
            }

            $rotations[] = [
                'item_name' => $r->item_name,
                'item_image' => $r->item_image,
                'unit_name' => $r->unit_name,
                'purchase_code' => $r->purchase_code,
                'purchase_date' => $r->purchase_date,
                'new_batch' => $r,
                'old_batches' => $old_batches,
                'front_batches' => $front_batches,
                'behind_batches' => $behind_batches,
            ];
        }

        $data['rotations'] = $rotations;
        $data['purchase_id'] = $purchase_id;
        $data['date'] = $date;
        $this->_render('Stock Rotation', 'operations/stock_rotation', $data);
    }

    /* ===================== COURSES ===================== */
    public function courses(){
        $this->_check_feature('courses');
        redirect('courses');
    }

    /* ===================== EQUIPMENT REGISTER (scientific equipment) ===================== */
    public function equipment_register() {
        $this->_check_feature('equipment_register');
        $this->permission_check('equipment_view');
        $this->load->model('equipment_model', 'equipment');
        $data['equipment'] = $this->equipment->get_equipment_list(array(
            'search' => $this->input->get('search', TRUE),
            'customer_id' => $this->input->get('customer_id', TRUE),
            'warranty_expiring_days' => $this->input->get('warranty_days', TRUE),
            'calibration_due' => $this->input->get('calibration_due', TRUE),
        ));
        $data['search'] = $this->input->get('search', TRUE);
        $data['calibration_due'] = (int)$this->input->get('calibration_due', TRUE);
        $data['warranty_days'] = (int)$this->input->get('warranty_days', TRUE);
        $building=(mp_get_store_profile()['industry_type'] ?? '')==='building_materials';
        $this->_render($building?'Installed Assets':'Equipment Register', $building?'building_materials/assets':'operations/equipment_register', $data);
    }

    public function equipment_view($id = 0) {
        $this->_check_feature('equipment_register');
        $this->permission_check('equipment_view');
        $this->load->model('equipment_model', 'equipment');
        $data['eq'] = $this->equipment->get_equipment((int)$id);
        if(!$data['eq']){ show_404(); return; }
        $data['jobs'] = $this->equipment->get_job_list(array('equipment_id' => (int)$id));
        $data['sites'] = $this->db->where('customer_id', $data['eq']->customer_id)->get('db_shippingaddress')->result();
        $data['engineers'] = $this->equipment->get_engineers();
        $this->_render('Equipment — ' . $data['eq']->serial_number, 'operations/equipment_view', $data);
    }

    public function equipment_save() {
        $this->_check_feature('equipment_register');
        $this->permission_check('equipment_edit');
        $this->load->model('equipment_model', 'equipment');
        echo $this->equipment->save_equipment();
    }

    public function equipment_schedule_calibration($equipment_id = 0) {
        $this->_check_feature('equipment_register');
        $this->permission_check('service_jobs_add');
        $this->load->model('equipment_model', 'equipment');
        echo $this->equipment->schedule_calibration((int)$equipment_id);
    }

    /* ===================== SERVICE JOBS ===================== */
    public function service_jobs() {
        if ((mp_get_store_profile()['industry_type'] ?? '')==='garden_centre_landscaping') { redirect('garden/work');return; }
        $this->_check_feature('service_jobs');
        $this->permission_check('service_jobs_view');
        $this->load->model('equipment_model', 'equipment');
        $status = $this->input->get('status', TRUE);
        $filters = array(
            'status' => $status,
            'open_only' => ($status === 'open_list'),
        );
        // A fuel company runs the same jobs from several sites, and staff are
        // only meant to see their own. Other trades see the whole store.
        if(function_exists('mp_is_oil_gas_workspace') && mp_is_oil_gas_workspace()){
            $assigned = function_exists('mp_location_assigned_ids') ? mp_location_assigned_ids((int)get_current_store_id()) : null;
            if(is_array($assigned)) $filters['scope_location_ids'] = $assigned;
            $site = (int)$this->input->get('warehouse_id', TRUE);
            if($site > 0) $filters['warehouse_id'] = $site;
        }
        $data['jobs'] = $this->equipment->get_job_list($filters);
        $data['status'] = $status;
        $this->_render('Service Jobs', 'operations/service_jobs', $data);
    }

    public function service_job_form($id = 0) {
        $this->_check_feature('service_jobs');
        $this->permission_check($id ? 'service_jobs_edit' : 'service_jobs_add');
        $this->load->model('equipment_model', 'equipment');
        $store_id = get_current_store_id();
        $data['job'] = $id ? $this->equipment->get_job((int)$id) : null;
        $data['job_types'] = $this->equipment->job_types();
        $requestedType=$this->input->get('job_type',TRUE);
        $data['prefill_job_type']=is_string($requestedType)&&in_array($requestedType,$data['job_types'],true)?$requestedType:($data['job_types'][0] ?? 'installation');
        $data['job_statuses'] = $this->equipment->job_statuses();
        $data['engineers'] = $this->equipment->get_engineers();
        // A multi-location fuel company also chooses which site the work happens at.
        $data['work_sites'] = array();
        if(function_exists('mp_is_oil_gas_workspace') && mp_is_oil_gas_workspace()){
            $this->load->model('oil_gas_model', 'oilgas_sites');
            foreach($this->oilgas_sites->locations($store_id) as $site){
                $data['work_sites'][(int)$site->id] = $site->warehouse_name;
            }
        }
        $data['customers'] = $this->db->select('id, customer_name')->where('store_id', $store_id)->where('status', 1)->order_by('customer_name')->get('db_customers')->result();
        // Prefill from equipment when arriving from the register
        $equipment_id = (int)$this->input->get('equipment_id', TRUE);
        $data['prefill_equipment'] = $equipment_id ? $this->equipment->get_equipment($equipment_id) : null;
        $data['prefill_customer_id'] = $data['prefill_equipment']
            ? (int)$data['prefill_equipment']->customer_id
            : (int)$this->input->get('customer_id', TRUE);
        $this->_render($id ? 'Edit Service Job' : 'New Service Job', 'operations/service_job_form', $data);
    }

    public function service_job_save() {
        $this->_check_feature('service_jobs');
        $this->permission_check(((int)$this->input->post('job_id') > 0) ? 'service_jobs_edit' : 'service_jobs_add');
        $this->load->model('equipment_model', 'equipment');
        echo $this->equipment->save_job();
    }

    public function service_job_view($id = 0) {
        $this->_check_feature('service_jobs');
        $this->permission_check('service_jobs_view');
        $this->load->model('equipment_model', 'equipment');
        $data['job'] = $this->equipment->get_job((int)$id);
        if(!$data['job']){ show_404(); return; }
        $data['visits'] = $this->equipment->get_job_visits((int)$id);
        $data['parts'] = $this->equipment->get_job_parts((int)$id);
        $data['engineers'] = $this->equipment->get_engineers();
        $data['job_statuses'] = $this->equipment->job_statuses();
        $this->_render('Service Job — ' . $data['job']->job_code, 'operations/service_job_view', $data);
    }

    public function service_job_visit_save() {
        $this->_check_feature('service_jobs');
        $this->permission_check('service_jobs_edit');
        $this->load->model('equipment_model', 'equipment');
        echo $this->equipment->save_visit();
    }

    public function service_job_part_save() {
        $this->_check_feature('service_jobs');
        $this->permission_check('service_jobs_edit');
        $this->load->model('equipment_model', 'equipment');
        echo $this->equipment->save_part();
    }

    public function service_job_status() {
        $this->_check_feature('service_jobs');
        $this->permission_check('service_jobs_edit');
        $this->load->model('equipment_model', 'equipment');
        echo $this->equipment->update_job_status();
    }

    /* AJAX helpers for the job form */
    public function ajax_customer_equipment() {
        $this->_check_feature('service_jobs');
        $this->load->model('equipment_model', 'equipment');
        $customer_id = (int)$this->input->post_get('customer_id', TRUE);
        echo json_encode($this->equipment->get_equipment_list(array('customer_id' => $customer_id)));
    }

    public function ajax_customer_sites() {
        $this->_check_feature('service_jobs');
        $customer_id = (int)$this->input->post_get('customer_id', TRUE);
        if(!$customer_id){ echo json_encode(array()); return; }
        $this->load->model('equipment_model', 'equipment');
        $sites = $this->db->where('customer_id', $customer_id)->get('db_shippingaddress')->result();
        $out = array();
        foreach($sites as $s){
            $out[] = array('id' => $s->id, 'label' => trim(($s->site_name ? $s->site_name.' — ' : '').$s->address.($s->city ? ', '.$s->city : '')));
        }
        echo json_encode($out);
    }

    public function ajax_item_search() {
        $this->_check_feature('service_jobs');
        $term = $this->input->get('term', TRUE);
        $rows = $this->db->select('id, item_name, sales_price, stock, track_serial')
            ->from('db_items')->where('store_id', get_current_store_id())->where('status', 1)
            ->group_start()->like('item_name', $term)->or_like('item_code', $term)->group_end()
            ->limit(20)->get()->result();
        $out = array();
        foreach($rows as $r){ $out[] = array('id' => $r->id, 'label' => $r->item_name.' (stock '.$r->stock.')', 'value' => $r->item_name, 'price' => $r->sales_price); }
        echo json_encode($out);
    }
}
