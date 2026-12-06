<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Fleet-scoped authentication and Central relay for Paystack payout routes. */
class Paystack_route_api extends MY_Controller {
    public function __construct() {
        parent::__construct();
        if (!mp_is_central()) show_404();
        $this->load->library('messaging_pricing');
    }

    public function register() {
        try {
            if (strtoupper($this->input->method()) !== 'POST') throw new RuntimeException('POST is required.');
            $installUrl = (string)$this->input->post('install_url');
            $timestamp = (string)$this->input->post('timestamp');
            $rawPayload = (string)$this->input->post('payload');
            $signature = (string)$this->input->post('signature');
            if (!ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 300 || strlen($rawPayload) > 4000
                || !preg_match('/^[a-f0-9]{64}$/D', $signature) || !$this->db->table_exists('db_fleet_installs')) {
                throw new RuntimeException('Fleet authentication failed.');
            }

            $fleet = $this->db->where('install_url', $installUrl)->get('db_fleet_installs')->row_array();
            if (!$fleet || strlen($fleet['install_key'] ?? '') < 32
                || !hash_equals(Messaging_pricing::signature('paystack_payout_route_register', $timestamp, $installUrl, $rawPayload, $fleet['install_key']), $signature)) {
                throw new RuntimeException('Fleet authentication failed.');
            }

            $payload = json_decode($rawPayload, true);
            if (!is_array($payload) || !is_int($payload['store_id'] ?? null) || $payload['store_id'] < 1
                || !is_string($payload['subaccount_code'] ?? null) || !preg_match('/^ACCT_[A-Za-z0-9]+$/D', $payload['subaccount_code'])
                || !is_bool($payload['enabled'] ?? null)) {
                throw new RuntimeException('Invalid payout route request.');
            }

            $this->load->library('central_billing_client');
            if (!$this->central_billing_client->ready()) throw new RuntimeException('Central-to-Next route relay is unavailable.');
            $this->central_billing_client->post('payout-subaccount', array(
                'fleet_install_id' => (int)$fleet['id'],
                'install_url' => rtrim((string)$fleet['install_url'], '/'),
                'store_id' => $payload['store_id'],
                'subaccount_code' => $payload['subaccount_code'],
                'enabled' => $payload['enabled'],
            ));
            $this->rememberFleetPaystackRoute((int)$fleet['id'], $payload['store_id'], $payload['subaccount_code'], $payload['enabled']);

            return $this->respond(array('success' => true, 'message' => 'Payout route registered.'));
        } catch (Throwable $e) {
            log_message('error', 'Fleet Paystack payout route relay failed: ' . mb_substr(strip_tags($e->getMessage()), 0, 300));
            return $this->respond(array('success' => false, 'message' => 'Central could not confirm the payout route. Check the Central error log.'));
        }
    }

    /** Return fleet-safe Paystack settings; secret keys never leave Central. */
    public function settings() {
        try {
            $payload = $this->verifiedFleetRequest('settings', 2000);
            $storeId = (int)($payload['store_id'] ?? 0);
            if ($storeId < 1) throw new RuntimeException('Invalid store.');
            $this->load->model('paystack_model', 'paystack');
            $settings = $this->paystack->get_settings($storeId);
            if (!$settings) return $this->respond(array('success'=>true, 'settings'=>array('configured'=>false,'enabled'=>0,'test_mode'=>1)));
            $safe = array('configured'=>!empty($settings->secret_key) && !empty($settings->public_key));
            foreach (array('public_key','enabled','test_mode','platform_fee_type','platform_fee_value',
                'platform_fee_percent','platform_fee_fixed','platform_fee_cap','fee_bearer','callback_url') as $key) {
                if (isset($settings->$key)) $safe[$key] = $settings->$key;
            }
            return $this->respond(array('success'=>true, 'settings'=>$safe));
        } catch (Throwable $e) {
            log_message('error', 'Paystack fleet settings relay failed: '.mb_substr(strip_tags($e->getMessage()), 0, 300));
            return $this->output->set_status_header(503)->set_content_type('application/json')
                ->set_header('Cache-Control', 'no-store')
                ->set_output(json_encode(array('success'=>false, 'message'=>'Central Paystack settings are unavailable.')));
        }
    }

    /** Use Central's Paystack account for an allowlisted provider operation. */
    public function request() {
        try {
            $payload = $this->verifiedFleetRequest('request', 20000);
            $storeId = (int)($payload['store_id'] ?? 0);
            $method = strtoupper((string)($payload['method'] ?? ''));
            $endpoint = (string)($payload['endpoint'] ?? '');
            if ($storeId < 1 || !$this->allowedProviderRequest($method, $endpoint)
                || (!is_null($payload['data'] ?? null) && !is_array($payload['data']))) {
                throw new RuntimeException('Invalid Paystack request.');
            }
            $this->load->model('paystack_model', 'paystack');
            $result = $this->paystack->central_api_request($method, $endpoint, $payload['data'] ?? null, $storeId);
            return $this->respond(array(
                'success'=>true,
                'status'=>!empty($result['status']),
                'data'=>$result['data'] ?? array(),
                'raw'=>$result['raw'] ?? array(),
                'message'=>$result['message'] ?? null,
            ));
        } catch (Throwable $e) {
            log_message('error', 'Paystack fleet provider relay failed: '.mb_substr(strip_tags($e->getMessage()), 0, 300));
            return $this->output->set_status_header(503)->set_content_type('application/json')
                ->set_header('Cache-Control', 'no-store')
                ->set_output(json_encode(array('success'=>false, 'message'=>'Central could not process this MartPoint Pay request.')));
        }
    }

    /** Return only the signed fleet's registered store subaccount transactions. */
    public function statement() {
        try {
            $payload = $this->verifiedFleetRequest('statement', 2000);
            $storeId = (int)($payload['store_id'] ?? 0);
            $page = (int)($payload['page'] ?? 1);
            $queryFilters = array();
            foreach(array('from', 'to') as $key){
                $value = trim((string)($payload[$key] ?? ''));
                if($value !== ''){
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s\\Z', $value, new DateTimeZone('UTC'));
                    if(!$date || $date->format('Y-m-d\\TH:i:s\\Z') !== $value) throw new RuntimeException('Invalid statement date filter.');
                    $queryFilters[$key] = $value;
                }
            }
            if(isset($queryFilters['from'], $queryFilters['to']) && $queryFilters['from'] > $queryFilters['to']){
                throw new RuntimeException('Invalid statement date range.');
            }
            $status = strtolower(trim((string)($payload['status'] ?? '')));
            if(!in_array($status, array('success','failed','abandoned'), true)){
                throw new RuntimeException('Invalid statement status filter.');
            }
            $queryFilters['status'] = $status;
            if ($storeId < 1 || $page < 1 || $page > 100000 || !$this->db->table_exists('db_fleet_paystack_routes')) {
                throw new RuntimeException('Invalid statement request.');
            }
            $installUrl = (string)$this->input->post('install_url');
            $fleet = $this->db->select('id')->where('install_url', $installUrl)->get('db_fleet_installs')->row();
            if (!$fleet) throw new RuntimeException('Fleet authentication failed.');
            $route = $this->db->where('fleet_install_id', (int)$fleet->id)->where('store_id', $storeId)
                ->where('enabled', 1)->get('db_fleet_paystack_routes')->row();
            if (!$route || !preg_match('/^ACCT_[A-Za-z0-9]+$/D', (string)$route->subaccount_code)) {
                throw new RuntimeException('MartPoint Pay is not active for this store.');
            }

            $endpoint = '/transaction?' . http_build_query(array_merge(array(
                'subaccount_code'=>$route->subaccount_code, 'perPage'=>50, 'page'=>$page,
            ), $queryFilters), '', '&', PHP_QUERY_RFC3986);
            $this->load->model('paystack_model', 'paystack');
            $result = $this->paystack->central_api_request('GET', $endpoint, null, $storeId);
            if (empty($result['status'])) throw new RuntimeException($result['message'] ?? 'Paystack transactions could not be loaded.');

            // Return the fields needed for reconciliation only. Fee, split and
            // settlement details stay out of the fleet statement response.
            $items = array();
            $summary = array('count'=>0, 'amount'=>0.0, 'currency'=>'NGN');
            foreach ((array)($result['data'] ?? array()) as $row) {
                if (!is_array($row)) continue;
                $items[] = array(
                    'reference' => (string)($row['reference'] ?? ''),
                    'amount' => (int)($row['amount'] ?? 0),
                    'currency' => (string)($row['currency'] ?? ''),
                    'status' => (string)($row['status'] ?? 'unknown'),
                    'created_at' => (string)($row['created_at'] ?? ''),
                    'paid_at' => (string)($row['paid_at'] ?? ''),
                );
            }
            $meta = $result['raw']['meta'] ?? array();
            $pageCount = max(1, (int)($meta['pageCount'] ?? 1));
            for($summaryPage=1; $summaryPage<=$pageCount; $summaryPage++){
                $summaryItems = $summaryPage === $page ? (array)($result['data'] ?? array()) : null;
                if($summaryItems === null){
                    $summaryQuery = array_merge(array('subaccount_code'=>$route->subaccount_code, 'perPage'=>50, 'page'=>$summaryPage), $queryFilters);
                    $summaryResult = $this->paystack->central_api_request('GET', '/transaction?'.http_build_query($summaryQuery, '', '&', PHP_QUERY_RFC3986), null, $storeId);
                    if(empty($summaryResult['status'])) throw new RuntimeException('Filtered statement totals could not be confirmed.');
                    $summaryItems = (array)($summaryResult['data'] ?? array());
                }
                foreach($summaryItems as $summaryItem){
                    if(!is_array($summaryItem)) continue;
                    $summary['count']++;
                    $summary['amount'] += ((float)($summaryItem['amount'] ?? 0)) / 100;
                    if(!empty($summaryItem['currency'])) $summary['currency'] = strtoupper((string)$summaryItem['currency']);
                }
            }
            return $this->respond(array('success'=>true, 'data'=>$items, 'summary'=>$summary, 'meta'=>array(
                'page'=>(int)($meta['page'] ?? $page),
                'pageCount'=>(int)($meta['pageCount'] ?? 1),
                'total'=>(int)($meta['total'] ?? count($items)),
            )));
        } catch (Throwable $e) {
            log_message('error', 'Paystack fleet statement relay failed: '.mb_substr(strip_tags($e->getMessage()), 0, 300));
            return $this->output->set_status_header(503)->set_content_type('application/json')
                ->set_header('Cache-Control', 'no-store')
                ->set_output(json_encode(array('success'=>false, 'message'=>'MartPoint Pay statement is unavailable.')));
        }
    }

    /** Return successful payments and provider-reported payout facts for one registered fleet store. */
    public function settlements() {
        try {
            $payload = $this->verifiedFleetRequest('settlements', 2000);
            $storeId = (int)($payload['store_id'] ?? 0);
            $page = (int)($payload['page'] ?? 1);
            $queryFilters = array('status'=>'success');
            foreach(array('from', 'to') as $key){
                $value = trim((string)($payload[$key] ?? ''));
                if($value !== ''){
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s\\Z', $value, new DateTimeZone('UTC'));
                    if(!$date || $date->format('Y-m-d\\TH:i:s\\Z') !== $value) throw new RuntimeException('Invalid settlement date filter.');
                    $queryFilters[$key] = $value;
                }
            }
            if(isset($queryFilters['from'], $queryFilters['to']) && $queryFilters['from'] > $queryFilters['to']) throw new RuntimeException('Invalid settlement date range.');
            if($storeId < 1 || $page < 1 || $page > 100000 || !$this->db->table_exists('db_fleet_paystack_routes')) throw new RuntimeException('Invalid settlement request.');
            $installUrl = (string)$this->input->post('install_url');
            $fleet = $this->db->select('id')->where('install_url', $installUrl)->get('db_fleet_installs')->row();
            if(!$fleet) throw new RuntimeException('Fleet authentication failed.');
            $route = $this->db->where('fleet_install_id', (int)$fleet->id)->where('store_id', $storeId)->where('enabled', 1)->get('db_fleet_paystack_routes')->row();
            if(!$route || !preg_match('/^ACCT_[A-Za-z0-9]+$/D', (string)$route->subaccount_code)) throw new RuntimeException('MartPoint Pay is not active for this store.');

            $this->load->model('paystack_model', 'paystack');
            $txQuery = array_merge(array('subaccount_code'=>$route->subaccount_code, 'perPage'=>50, 'page'=>$page), $queryFilters);
            $tx = $this->paystack->central_api_request('GET', '/transaction?'.http_build_query($txQuery, '', '&', PHP_QUERY_RFC3986), null, $storeId);
            if(empty($tx['status'])) throw new RuntimeException('Paystack transactions could not be loaded.');
            $transactions = (array)($tx['data'] ?? array());
            $subaccount = $this->paystack->central_api_request('GET', '/subaccount/'.rawurlencode($route->subaccount_code), null, $storeId);
            $subaccountId = (int)($subaccount['data']['id'] ?? 0);
            if(empty($subaccount['status']) || $subaccountId < 1) throw new RuntimeException('Paystack could not confirm the store payout account.');
            $settlementIds = array();
            foreach($transactions as $item){ $sid=(int)($item['settlement'] ?? 0); if($sid > 0) $settlementIds[$sid]=true; }
            $settlements = array();
            if($settlementIds){
                for($settlementPage=1; $settlementPage<=20; $settlementPage++){
                    $settle = $this->paystack->central_api_request('GET', '/settlement?'.http_build_query(array('subaccount'=>$subaccountId, 'perPage'=>100, 'page'=>$settlementPage), '', '&', PHP_QUERY_RFC3986), null, $storeId);
                    if(empty($settle['status'])) throw new RuntimeException('Paystack settlement records could not be loaded.');
                    foreach((array)($settle['data'] ?? array()) as $item) if(isset($item['id'])) $settlements[(int)$item['id']]=$item;
                    $meta = (array)($settle['raw']['meta'] ?? array());
                    if($settlementPage >= max(1, (int)($meta['pageCount'] ?? 1)) || count(array_intersect(array_keys($settlementIds), array_keys($settlements))) === count($settlementIds)) break;
                }
            }
            $rows = array();
            foreach($transactions as $item){
                if(!is_array($item) || strtolower((string)($item['status'] ?? '')) !== 'success') continue;
                $reference = trim((string)($item['reference'] ?? ''));
                if($reference === '') continue;
                $share = $item['fees_split']['subaccount'] ?? null;
                if(!is_numeric($share)){
                    $verified = $this->paystack->central_api_request('GET', '/transaction/verify/'.rawurlencode($reference), null, $storeId);
                    $share = $verified['data']['fees_split']['subaccount'] ?? null;
                    if(empty($verified['status']) || strtolower((string)($verified['data']['status'] ?? '')) !== 'success') $share = null;
                }
                $sid = (int)($item['settlement'] ?? 0);
                $settlement = $settlements[$sid] ?? null;
                $rows[] = array('reference'=>$reference, 'amount'=>is_numeric($share) ? ((float)$share / 100) : null,
                    'currency'=>(string)($item['currency'] ?? ''), 'date'=>(string)(($item['paid_at'] ?? '') ?: ($item['created_at'] ?? '')),
                    'payout_date'=>(string)($settlement['settlement_date'] ?? ''),
                    'payout_status'=>$settlement ? strtolower((string)($settlement['status'] ?? 'pending')) : 'pending');
            }
            $meta = (array)($tx['raw']['meta'] ?? array());
            $summary = $this->paystack->paystack_settlement_summary($storeId, (string)$route->subaccount_code,
                max(1, (int)($meta['pageCount'] ?? 1)), $page, $transactions, $queryFilters);
            if(empty($summary['status'])) throw new RuntimeException($summary['message'] ?? 'Filtered payout totals could not be confirmed.');
            return $this->respond(array('success'=>true, 'rows'=>$rows, 'summary'=>$summary, 'meta'=>array(
                'page'=>(int)($meta['page'] ?? $page), 'pageCount'=>(int)($meta['pageCount'] ?? 1), 'total'=>(int)($meta['total'] ?? count($rows)))));
        } catch (Throwable $e) {
            log_message('error', 'Paystack fleet settlements relay failed: '.mb_substr(strip_tags($e->getMessage()), 0, 300));
            return $this->output->set_status_header(503)->set_content_type('application/json')->set_header('Cache-Control', 'no-store')
                ->set_output(json_encode(array('success'=>false, 'message'=>'Paystack settlement information is unavailable.')));
        }
    }

    private function rememberFleetPaystackRoute($fleetId, $storeId, $subaccountCode, $enabled) {
        if (!$this->db->table_exists('db_fleet_paystack_routes')) return;
        $this->db->query('INSERT INTO db_fleet_paystack_routes (fleet_install_id,store_id,subaccount_code,enabled,created_at,updated_at)
            VALUES (?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE subaccount_code=VALUES(subaccount_code),enabled=VALUES(enabled),updated_at=NOW()',
            array((int)$fleetId, (int)$storeId, (string)$subaccountCode, $enabled ? 1 : 0));
    }

    private function verifiedFleetRequest($action, $maxBytes) {
        if (strtoupper($this->input->method()) !== 'POST') throw new RuntimeException('POST is required.');
        $installUrl = (string)$this->input->post('install_url');
        $timestamp = (string)$this->input->post('timestamp');
        $rawPayload = (string)$this->input->post('payload');
        $signature = (string)$this->input->post('signature');
        if (!ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 300 || strlen($rawPayload) > $maxBytes
            || !preg_match('/^[a-f0-9]{64}$/D', $signature) || !$this->db->table_exists('db_fleet_installs')) {
            throw new RuntimeException('Fleet authentication failed.');
        }
        $fleet = $this->db->where('install_url', $installUrl)->get('db_fleet_installs')->row_array();
        if (!$fleet || strlen($fleet['install_key'] ?? '') < 32
            || !hash_equals(Messaging_pricing::signature('paystack_'.$action, $timestamp, $installUrl, $rawPayload, $fleet['install_key']), $signature)) {
            throw new RuntimeException('Fleet authentication failed.');
        }
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) throw new RuntimeException('Invalid fleet payload.');
        return $payload;
    }

    private function allowedProviderRequest($method, $endpoint) {
        if ($method === 'GET') {
            return $endpoint === '/bank?country=nigeria&perPage=100'
                || preg_match('#^/bank/resolve\?account_number=\d{10}&bank_code=[A-Za-z0-9_-]{1,30}$#D', $endpoint)
                || preg_match('#^/subaccount/ACCT_[A-Za-z0-9]+$#D', $endpoint)
                || preg_match('#^/transaction/verify/[A-Za-z0-9_-]{1,120}$#D', $endpoint)
                || preg_match('#^/refund\?reference=[A-Za-z0-9_-]{1,120}$#D', $endpoint);
        }
        if ($method === 'POST') return in_array($endpoint, array('/transaction/initialize','/subaccount','/refund'), true);
        if ($method === 'PUT') return preg_match('#^/subaccount/ACCT_[A-Za-z0-9]+$#D', $endpoint);
        return false;
    }

    /** Relay the Central-owned payout account visibility/edit policy to a fleet. */
    public function policy() {
        try {
            if (strtoupper($this->input->method()) !== 'POST') throw new RuntimeException('POST is required.');
            $installUrl = (string)$this->input->post('install_url');
            $timestamp = (string)$this->input->post('timestamp');
            $rawPayload = (string)$this->input->post('payload');
            $signature = (string)$this->input->post('signature');
            if (!ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 300 || strlen($rawPayload) > 2000
                || !preg_match('/^[a-f0-9]{64}$/D', $signature) || !$this->db->table_exists('db_fleet_installs')) {
                throw new RuntimeException('Fleet authentication failed.');
            }
            $fleet = $this->db->where('install_url', $installUrl)->get('db_fleet_installs')->row_array();
            if (!$fleet || strlen($fleet['install_key'] ?? '') < 32
                || !hash_equals(Messaging_pricing::signature('paystack_payout_account_policy', $timestamp, $installUrl, $rawPayload, $fleet['install_key']), $signature)) {
                throw new RuntimeException('Fleet authentication failed.');
            }
            $payload = json_decode($rawPayload, true);
            if (!is_array($payload) || !is_int($payload['store_id'] ?? null) || $payload['store_id'] < 1) {
                throw new RuntimeException('Invalid payout policy request.');
            }
            $this->load->library('central_billing_client');
            $policy = $this->central_billing_client->post('payout-policy', array(
                'fleet_install_id'=>(int)$fleet['id'],
                'install_url'=>rtrim((string)$fleet['install_url'], '/'),
                'store_id'=>$payload['store_id'],
            ));
            return $this->respond(array('success'=>true, 'allow_payout_account_edit'=>!empty($policy['allow_payout_account_edit'])));
        } catch (Throwable $e) {
            log_message('error', 'Paystack payout edit policy lookup failed: '.mb_substr(strip_tags($e->getMessage()), 0, 300));
            return $this->output->set_status_header(503)->set_content_type('application/json')
                ->set_header('Cache-Control', 'no-store')
                ->set_output(json_encode(array('success'=>false, 'message'=>'Central payout account policy is unavailable.')));
        }
    }

    private function respond(array $payload) {
        return $this->output->set_content_type('application/json')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
