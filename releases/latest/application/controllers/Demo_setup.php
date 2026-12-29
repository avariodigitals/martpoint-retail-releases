<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** One-time setup on the exact demo installation. Not a fleet-wide setting. */
class Demo_setup extends MY_Controller {
    public function __construct() {
        require_once APPPATH.'libraries/Demo_environment.php';
        if(!Demo_environment::demoAddress(get_config(),$_SERVER)||!empty(get_config()['demo_workspace_id'])){show_404();exit;}
        parent::__construct();$this->load_global();
        // Match MartPoint's existing privileged access rule: the install Admin
        // and the demo installation's Store Admin are both authorised here.
        if(!special_access()){show_error('Demo hosting setup requires an Admin or Store Admin account.',403);exit;}
    }
    private function location() {
        require_once APPPATH.'libraries/Demo_setup_store.php';
        if(Demo_environment::current()){$settings=Demo_environment::settings();return array(dirname($this->config->item('demo_private_config')),$this->config->item('demo_private_config'),$settings);}
        $home='';if(function_exists('posix_getpwuid')){$user=posix_getpwuid(posix_geteuid());$home=$user['dir']??'';}
        if($home==='')$home=(string)getenv('HOME');
        $directory=Demo_setup_store::privateDirectory(FCPATH,$home);
        $path=$directory.'/config.php';$settings=is_file($path)?require $path:array();
        return array($directory,$path,$settings);
    }
    public function index() {
        $data=$this->data;$data['page_title']='Demo setup';
        try{list($directory,$path,$settings)=$this->location();$data['hosting']=$settings['cpanel']??array();unset($data['hosting']['token']);$data['token_saved']=!empty($settings['cpanel']['token']);$data['setup_ready']=is_file($directory.'/setup-ready.json');$data['demo_enabled']=Demo_environment::current();}
        catch(Throwable$e){$data['setup_error']=$e->getMessage();}
        $data['demo_mobile']=$this->input->get('mobile')===null?is_mobile():$this->input->get('mobile')==='1';
        if($data['demo_mobile'])$this->load->view('mobile/demo_setup',$data);
        else{$data['content']=$this->load->view('demo_setup',$data,true);$this->load->view('mp_layout',$data);}
    }
    public function save() {
        if($this->input->method()!=='post'){show_404();return;}
        $this->output->set_content_type('application/json')->set_header('Cache-Control: no-store');
        try{
            if(PHP_MAJOR_VERSION!==7||PHP_MINOR_VERSION!==4)throw new RuntimeException('Set this demo site to PHP 7.4 before enabling it.');
            @set_time_limit(300);ignore_user_abort(true);
            list($directory,$path,$old)=$this->location();
            $host=strtolower(trim((string)$this->input->post('hosting_host',true)));$user=trim((string)$this->input->post('hosting_user',true));
            $token=trim((string)$this->input->post('hosting_token')) ?: ($old['cpanel']['token']??'');
            if(!preg_match('/^[a-z0-9.-]+$/D',$host)||!preg_match('/^[a-zA-Z0-9_]+$/D',$user)||$token==='')throw new RuntimeException('Enter the cPanel server hostname, account name and API token.');
            if(!empty($old['cpanel'])&&(($old['cpanel']['user']??'')!==$user||($old['cpanel']['host']??'')!==$host))throw new RuntimeException('Keep the existing hosting account while demo resources exist. Ask the hosting operator to plan an account move.');
            $settings=$old;$settings['document_root']=realpath(FCPATH);$settings['state_dir']=$old['state_dir']??$directory.'/state';
            if(!is_dir($settings['state_dir'])&&!mkdir($settings['state_dir'],0700))throw new RuntimeException('Could not prepare private demo state.');
            $settings['owner_secret']=$old['owner_secret']??bin2hex(random_bytes(32));$settings['max_runs']=$old['max_runs']??20;
            $settings['mysql_host']=$old['mysql_host']??'localhost';$settings['mysql_port']=$old['mysql_port']??3306;$settings['mysql_username_limit']=$old['mysql_username_limit']??32;
            $settings['cpanel']=array('host'=>$host,'user'=>$user,'token'=>$token);$settings['auto_runtime']=true;
            if(isset($_FILES['starter'])&&(int)$_FILES['starter']['error']!==UPLOAD_ERR_NO_FILE){
                if((int)$_FILES['starter']['error']!==UPLOAD_ERR_OK||!is_uploaded_file($_FILES['starter']['tmp_name']))throw new RuntimeException('The starter ZIP upload failed. Check the hosting upload limit.');
                $settings['fixtures']=Demo_setup_store::importStarter($_FILES['starter']['tmp_name'],$directory);
            }
            if(empty($settings['fixtures']))throw new RuntimeException('Attach the supplied demo starter ZIP once.');
            require_once APPPATH.'libraries/Demo_runtime_builder.php';require_once APPPATH.'libraries/Demo_workspace_provisioner.php';
            $settings['restore_migrations']=function(array $files){$this->load->library('Updater');return $this->updater->restoreMigrationFiles($files);};
            $settings['runtime']=Demo_runtime_builder::prepare($settings);
            unset($settings['restore_migrations']);
            $provisioner=new Demo_workspace_provisioner($settings);$limits=$provisioner->checkHosting();
            if(isset($old['database_prefix'])&&$old['database_prefix']!==$limits['database_prefix'])throw new RuntimeException('The hosting database prefix changed. Ask the operator to migrate existing demo resources first.');
            $settings=array_merge($settings,$limits);$provisioner=new Demo_workspace_provisioner($settings);
            foreach($provisioner->industries()as$industry)$provisioner->preflight($industry);
            if(!$provisioner->industries())throw new RuntimeException('The starter pack has no compatible industries.');
            Demo_setup_store::writePrivate($path,$settings);
            file_put_contents($directory.'/setup-ready.json',json_encode(array('config_hash'=>hash_file('sha256',$path),'version'=>app_version(),'checked_at'=>time())));chmod($directory.'/setup-ready.json',0600);
            $this->output->set_output(json_encode(array('status'=>'success','message'=>'Checks passed. The demo is ready to enable. Other fleets have not been changed.','csrf_hash'=>$this->security->get_csrf_hash())));
        }catch(Throwable$e){$this->output->set_status_header(422)->set_output(json_encode(array('status'=>'error','message'=>$e->getMessage(),'csrf_hash'=>$this->security->get_csrf_hash())));}
    }
    public function enable() {
        if($this->input->method()!=='post'){show_404();return;}
        if(Demo_environment::current()){redirect('https://demo.martpoint.com.ng/index.php/demo_workspaces','location',303);return;}
        try{
            list($directory,$path)=$this->location();$receipt=is_file($directory.'/setup-ready.json')?json_decode(file_get_contents($directory.'/setup-ready.json'),true):null;
            if(!$receipt||($receipt['version']??'')!==app_version()||($receipt['checked_at']??0)<time()-3600||!hash_equals($receipt['config_hash'],hash_file('sha256',$path)))throw new RuntimeException('Run Check and save again before enabling this demo.');
            $backup=$directory.'/config-before-enable-'.date('YmdHis').'-'.bin2hex(random_bytes(4)).'.php';if(!copy(APPPATH.'config/config.php',$backup)||!chmod($backup,0600))throw new RuntimeException('Could not save the demo configuration rollback copy.');
            if(!copy(FCPATH.'.htaccess',$backup.'.htaccess')||!chmod($backup.'.htaccess',0600))throw new RuntimeException('Could not save the demo routing rollback copy.');
            Demo_setup_store::routing(FCPATH.'.htaccess');
            Demo_setup_store::enable(APPPATH.'config/config.php',$path);
            redirect('https://demo.martpoint.com.ng/index.php/demo_workspaces','location',303);
        }catch(Throwable$e){show_error(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'),409);}
    }
}
