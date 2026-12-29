<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Demo_workspaces extends MY_Controller {
    private function services() {
        require_once APPPATH.'libraries/Demo_environment.php';
        require_once APPPATH.'libraries/Demo_workspace_registry.php';
        require_once APPPATH.'libraries/Demo_workspace_provisioner.php';
        $settings=Demo_environment::settings();
        $settings['private_config_path']=$this->config->item('demo_private_config');
        if(!empty($settings['auto_runtime'])){
            require_once APPPATH.'libraries/Demo_runtime_builder.php';
            $settings['restore_migrations']=function(array $files){$this->load->library('Updater');return $this->updater->restoreMigrationFiles($files);};
            $settings['runtime']=Demo_runtime_builder::prepare($settings);
            unset($settings['restore_migrations']);
        }
        return array($settings,new Demo_workspace_registry($settings['state_dir']),new Demo_workspace_provisioner($settings));
    }
    private function owner(array $settings, $lineage = '') {
        if (!$this->session->userdata('logged_in')) throw new RuntimeException('Please log in to start a demonstration.');
        if ($this->config->item('demo_workspace_id')) {
            $owner=$this->session->userdata('mp_demo_owner');
            if (!$owner || $this->session->userdata('mp_demo_generation')!==$this->config->item('demo_workspace_id')) throw new RuntimeException('Open this demo through the demo launcher.');
            return $owner;
        }
        $user=$this->db->select('u.id,r.role_name')->from('db_users u')->join('db_roles r','r.id=u.role_id')->where('u.id',(int)$this->session->userdata('inv_userid'))->where('u.status',1)->get()->row();
        if (!$user || !in_array(strtoupper(trim($user->role_name)),array('PARTNER','ADMIN','STORE ADMIN'),true)) throw new RuntimeException('A Partner account is required for demonstrations.');
        if (strlen($settings['owner_secret'] ?? '')<32) throw new RuntimeException('Demo owner signing is not configured.');
        if (!preg_match('/^[a-f0-9]{32}$/D',$lineage)) throw new RuntimeException('Open a new demo form to start a demonstration.');
        return hash_hmac('sha256','demo-user:'.$user->id.':'.$lineage,$settings['owner_secret']);
    }
    private function prepareBusiness($storeId,$roleId,$industry) {
        $presets=mp_get_business_presets();
        if(!isset($presets[$industry]))throw new RuntimeException('This industry is not available in this runtime.');
        $preset=$presets[$industry];
        $this->load->model('business_profile_model');
        $profile=array('industry_type'=>$industry,'business_model'=>$preset['business_model']??'product_based','workflow_template_key'=>$preset['workflow_template']??'retail_standard','dashboard_template_key'=>$preset['dashboard_template']??'general_retail','storefront_theme_key'=>$preset['theme_key']??'general_retail','feature_flags_json'=>json_encode($preset['features']??array()),'label_overrides_json'=>json_encode($preset['labels']??array()));
        if(!$this->business_profile_model->update_profile($storeId,$profile))throw new RuntimeException('Could not prepare the latest demo profile.');
        $this->load->model('default_data_model');
        $this->default_data_model->seed_store_defaults($storeId);
        $this->load->model('demo_seeder');
        $result=$this->demo_seeder->seed_full_demo($storeId,$industry,true);
        if(empty($result['ok']))throw new RuntimeException('Could not prepare the latest industry samples.');
        $keys=$this->default_data_model->get_role_default_permissions('Partner');
        foreach($this->db->where('store_id',$storeId)->get('db_roles')->result()as$role)if(!in_array(strtoupper(trim($role->role_name)),array('ADMIN','STORE ADMIN'),true))$keys=array_merge($keys,$this->default_data_model->get_role_default_permissions($role->role_name));
        if($industry==='printing')$keys=array_merge($keys,array('print_view','print_quote','print_artwork','print_design','print_authorize','print_payments','print_payments_verify','print_production','print_costing','print_referral','print_settings','print_jobs_add','print_jobs_edit'));
        $blocked=array_merge($this->default_data_model->get_system_admin_permissions(),array('roles_add','roles_edit','roles_delete','store_add','store_delete'));
        $keys=array_values(array_unique(array_diff($keys,$blocked)));
        $this->db->trans_begin();
        $this->db->where('role_id',$roleId)->where('store_id',$storeId)->delete('db_permissions');
        $rows=array();foreach($keys as$key)$rows[]=array('store_id'=>$storeId,'role_id'=>$roleId,'permissions'=>$key);
        if($rows)$this->db->insert_batch('db_permissions',$rows);
        if(!$this->db->trans_status()){$this->db->trans_rollback();throw new RuntimeException('Could not prepare the demo role.');}
        $this->db->trans_commit();
    }
    public function index() {
        try {
            list($settings,$registry,$provisioner)=$this->services();
            $this->load_global();
            $lineage=bin2hex(random_bytes(16));
            $owner=$this->owner($settings,$lineage);
            $data=$this->data;
            $data['page_title']='Demo workspaces';
            $data['demo_industries']=$provisioner->industries();
            $data['demo_generation']=$registry->active($owner);
            $data['demo_lineage']=$lineage;
            $mobile=$this->input->get('mobile')===null ? is_mobile() : $this->input->get('mobile')==='1';
            $data['demo_mobile']=$mobile;
            if ($mobile) $this->load->view('mobile/demo_workspaces',$data);
            else { $data['content']=$this->load->view('demo_workspaces',$data,true); $this->load->view('mp_layout',$data); }
        } catch (Throwable $e) { show_error(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'),403); }
    }
    /**
     * Answer the browser now and keep running. Preparing a workspace (runtime
     * extraction, cPanel database, starter import, schema upgrade) can outlast
     * the host's or proxy's request limit; the launcher then saw only
     * "The connection was interrupted", and its reload started another build.
     */
    private function respondEarly(array $payload) {
        $body=json_encode($payload);
        while (ob_get_level()>0) @ob_end_clean(); // CI would hold it until exit
        if (!headers_sent()) {
            http_response_code(202);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('Content-Encoding: none');
            header('Content-Length: '.strlen($body));
            header('Connection: close');
        }
        echo $body;
        @flush();
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    }
    public function start() {
        $this->output->set_content_type('application/json')->set_header('Cache-Control: no-store');
        try {
            if ($this->input->method()!=='post') throw new RuntimeException('Use the demo form to start a workspace.');
            list($settings,$registry,$provisioner)=$this->services();
            $owner=$this->owner($settings,(string)$this->input->post('lineage',true));
            // Preparing a private database must not hold the user's session lock.
            if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
            ignore_user_abort(true);
            @set_time_limit(300);
            $industry=(string)$this->input->post('industry',true);
            if (!in_array($industry,$provisioner->industries(),true)) throw new RuntimeException('This industry does not yet have a validated demo fixture.');
            $provisioner->preflight($industry);
            $expected=(string)($this->config->item('demo_workspace_id') ?: $this->input->post('generation',true));
            $run=$registry->reserve($owner,$industry,$expected,(int)($settings['max_runs'] ?? 20));
            if ($run['status']==='ready') {
                $ticket=$registry->ready($run['id'],array());
                $redirect=$run['url'].'index.php/demo_workspaces/enter?ticket='.rawurlencode($ticket);
                $this->output->set_output(json_encode(array('status'=>'success','redirect'=>$redirect,'csrf_hash'=>$this->security->get_csrf_hash())));
                return;
            }
            // The launcher polls status() with the same form lineage (owner).
            $this->respondEarly(array('status'=>'building','csrf_hash'=>$this->security->get_csrf_hash()));
            try {
                $registry->ready($run['id'],$provisioner->build($run));
            } catch (Throwable $e) {
                // The build has already removed what it created; only then is it not counted.
                $registry->fail($run['id'],$e->getMessage(),$provisioner->releasedAfterFailure());
                log_message('error','Demo workspace build failed: '.$e->getMessage());
            }
            exit;
        } catch (Throwable $e) {
            log_message('error','Demo workspace start failed: '.$e->getMessage());
            $this->output->set_status_header(409)->set_output(json_encode(array('status'=>'error','message'=>$e->getMessage(),'csrf_hash'=>$this->security->get_csrf_hash())));
        }
    }
    /** Read-only progress of the workspace a launcher form started (GET: no CSRF state to go stale). */
    public function status() {
        $this->output->set_content_type('application/json')->set_header('Cache-Control: no-store');
        try {
            list($settings,$registry)=$this->services();
            $owner=$this->owner($settings,(string)$this->input->get('lineage',true));
            if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
            $run=$registry->poll($owner,(string)$this->input->get('industry',true));
            if (!$run) {
                $this->output->set_status_header(404)->set_output(json_encode(array('status'=>'none','message'=>'This demo was not started. Reload the page and start it again.')));
            } elseif ($run['status']==='building') {
                $this->output->set_output(json_encode(array('status'=>'building','elapsed'=>max(0,time()-(int)$run['created']))));
            } elseif ($run['status']==='failed') {
                $this->output->set_status_header(409)->set_output(json_encode(array('status'=>'error','message'=>($run['error'] ?? '') !== '' ? $run['error'] : 'We could not prepare this demo. Your current demo is still available. Please contact the demo operator.')));
            } else {
                $ticket=$registry->ready($run['id'],array());
                $this->output->set_output(json_encode(array('status'=>'success','redirect'=>$run['url'].'index.php/demo_workspaces/enter?ticket='.rawurlencode($ticket))));
            }
        } catch (Throwable $e) {
            $this->output->set_status_header(409)->set_output(json_encode(array('status'=>'error','message'=>$e->getMessage())));
        }
    }
    public function enter() {
        $this->output->set_header('Cache-Control: no-store')->set_header('Referrer-Policy: no-referrer');
        try {
            list($settings,$registry)=$this->services();
            $id=(string)$this->config->item('demo_workspace_id');
            if (!preg_match('/^[a-f0-9]{32}$/D',$id)) throw new RuntimeException('Open a demo invitation from the launcher.');
            $ticket=(string)$this->input->get('ticket',true);
            $registry->invitation($id,$ticket);
            $identity=$this->db->where('id',$id)->get('db_demo_workspace_identity')->row();
            if (!$identity || $this->db->database!==$this->config->item('demo_workspace_database')) throw new RuntimeException('Demo database identity mismatch.');
            $user=$this->db->select('u.*,r.role_name')->from('db_users u')->join('db_roles r','r.id=u.role_id')->where('u.id',(int)$this->config->item('demo_workspace_partner_id'))->where('u.store_id',(int)$this->config->item('demo_workspace_store_id'))->where('u.status',1)->get()->row();
            if (!$user || strtoupper(trim($user->role_name))!=='PARTNER') throw new RuntimeException('Demo Partner account is unavailable.');
            // Validate the local resources before replacing the old generation.
            $run=$registry->read($id);
            if (!$run || $run['database']!==$this->db->database || $run['industry']!==$identity->industry) throw new RuntimeException('Demo resource ownership mismatch.');
            $enterLock=fopen($settings['state_dir'].'/enter-'.$id.'.lock','c');
            if(!$enterLock||!flock($enterLock,LOCK_EX|LOCK_NB))throw new RuntimeException('This demo is already opening.');
            @chmod($settings['state_dir'].'/enter-'.$id.'.lock',0600);
            try {
            $registry->invitation($id,$ticket);
            $oldSession=$_SESSION;
            try {
                $this->session->set_userdata(array('store_id'=>(int)$user->store_id,'role_id'=>(int)$user->role_id,'role_name'=>'Partner','inv_userid'=>(int)$user->id,'inv_username'=>$user->username));
                $this->prepareBusiness((int)$user->store_id,(int)$user->role_id,$identity->industry);
            } catch(Throwable$e){$_SESSION=$oldSession;throw $e;}
            $registry->activate($id,$ticket,function($run)use($user,$id){
                $this->session->sess_regenerate(true);
                $this->session->set_userdata(array('logged_in'=>true,'inv_userid'=>(int)$user->id,'inv_username'=>$user->username,'first_name'=>$user->first_name,'user_lname'=>$user->last_name,'display_name'=>trim($user->first_name.' '.$user->last_name),'role_id'=>(int)$user->role_id,'role_name'=>$user->role_name,'store_id'=>(int)$user->store_id,'email'=>$user->email,'mp_demo_owner'=>$run['owner'],'mp_demo_generation'=>$id));
                if (!session_write_close()) throw new RuntimeException('Could not save the demo login. Your previous demo remains active.');
            });
            } finally {flock($enterLock,LOCK_UN);fclose($enterLock);}
            redirect(base_url('dashboard'),'location',303);
        } catch (Throwable $e) { show_error(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'),403); }
    }
    public function finish() {
        try {
            if ($this->input->method()!=='post') throw new RuntimeException('Use the demo form to finish a run.');
            list($settings,$registry)=$this->services();
            $owner=$this->owner($settings);
            $registry->finish($owner,(string)$this->config->item('demo_workspace_id'));
            redirect('https://demo.martpoint.com.ng/index.php/demo_workspaces','location',303);
        } catch(Throwable $e) { show_error(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'),409); }
    }
    public function maintenance() {
        if (PHP_SAPI!=='cli' || $this->config->item('demo_workspace_id')) { show_404(); return; }
        list($settings,$registry,$provisioner)=$this->services();
        $removed=0;
        foreach($registry->cleanup_candidates(time()) as $run) {
            try { $provisioner->cleanup($run,$registry);$removed++; }
            catch(Throwable $e) { log_message('error','Demo cleanup '.$run['id'].': '.$e->getMessage()); }
        }
        $released=0;
        foreach($registry->failed_release_candidates(time()) as $run) {
            try { $provisioner->releaseQuarantined($run);$registry->mark_released($run['id']);$released++; }
            catch(Throwable $e) { log_message('error','Demo failed-build release '.$run['id'].': '.$e->getMessage()); }
        }
        echo 'Removed '.$removed.' retired demo workspaces and '.$released.' failed builds. Active demos were preserved.'.PHP_EOL;
    }
}
