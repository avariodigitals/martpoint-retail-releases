<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Runs before controller constructors and database/session autoloads. */
class Demo_workspace_guard {
    public function check() {
        $config=get_config();
        $id=$config['demo_workspace_id'] ?? '';
        require_once APPPATH.'libraries/Demo_environment.php';
        if ($id==='') {
            if (!Demo_environment::current()) return; // Ordinary fleets stay unchanged.
            $router=load_class('Router','core');
            if (Demo_environment::hubRoute($router->fetch_class())) return;
            // The existing demo becomes a launcher, never a shared business
            // workspace. Redirect before database/session autoloads can run.
            if (PHP_SAPI!=='cli' && ($_SERVER['REQUEST_METHOD'] ?? 'GET')==='GET') {
                header('Location: https://demo.martpoint.com.ng/index.php/demo_workspaces',true,303);exit;
            }
            set_status_header(409);header('Content-Type: application/json');
            echo json_encode(array('status'=>'error','message'=>'Open an independent demo workspace before using business tools.'));exit;
        }
        require_once APPPATH.'libraries/Demo_workspace_registry.php';
        try {
            if (!Demo_environment::current()) throw new RuntimeException('This demo installation is disabled.');
            if (PHP_SAPI==='cli') throw new RuntimeException('Background tasks are disabled in disposable demos.');
            $settings=Demo_environment::settings();
            if (realpath(FCPATH)!==realpath($settings['document_root'].'/demo-runs/'.$id)) throw new RuntimeException('This demo configuration belongs to another installation.');
            if (($config['cookie_path'] ?? '')!=='/demo-runs/'.$id.'/' || ($config['sess_cookie_name'] ?? '')!=='mpd_'.$id) throw new RuntimeException('Demo sessions are not isolated.');
            $registry=new Demo_workspace_registry($settings['state_dir']);
            $run=$registry->read($id);
            if (!$run || ($run['database'] ?? '')!==($config['demo_workspace_database'] ?? '')) throw new RuntimeException('Demo database ownership mismatch.');
            if(!empty($run['runtime_version'])){
                $helper=file_get_contents(APPPATH.'helpers/custom_helper.php');
                if(!preg_match("/function\\s+app_version\\s*\\(\\s*\\)\\s*\\{\\s*return\\s*'([0-9.]+)'/s",$helper,$version)||$version[1]!==$run['runtime_version'])throw new RuntimeException('This demo runtime identity has changed.');
            }
            $router=load_class('Router','core');
            $controller=strtolower($router->fetch_class()); $method=strtolower($router->fetch_method());
            $enter=$controller==='demo_workspaces' && $method==='enter';
            if (!$run || !in_array($run['status'],$enter ? array('ready') : array('active'),true)) throw new RuntimeException('This demonstration has been replaced. Open the current demo from the launcher.');
            // No installers, updaters, cron, external provider callbacks or technical administration.
            if (in_array($controller,array('demo_setup','install_seed','demo_examples','system_updates','cron','fleet','release','manifest','paystack','monnify','nomba','payaza','stripe','ninverify','ai_ads','communications_admin','messaging_admin','messaging_api'),true) || ($controller==='pharmacy_demo' && $method==='seed_demo')) throw new RuntimeException('This operation is unavailable in a disposable demonstration.');
            header('Cache-Control: no-store');
            header('Referrer-Policy: no-referrer');
        } catch (Throwable $e) {
            set_status_header(409);
            $json=strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''))==='xmlhttprequest' || strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''),'application/json')!==false;
            if($json){header('Content-Type: application/json');echo json_encode(array('status'=>'error','code'=>'demo_unavailable','message'=>$e->getMessage(),'redirect'=>'https://demo.martpoint.com.ng/index.php/demo_workspaces'));exit;}
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!doctype html><title>MartPoint — Demo workspace</title><p>'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="https://demo.martpoint.com.ng/index.php/demo_workspaces">Open demo launcher</a>';
            exit;
        }
    }
}
