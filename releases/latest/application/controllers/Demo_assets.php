<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Demo_assets extends CI_Controller {
    public function script() {
        $id=(string)$this->config->item('demo_workspace_id');
        if (!preg_match('/^[a-f0-9]{32}$/D',$id)) { show_404(); return; }
        $parts=func_get_args();
        if (!$parts || !in_array($parts[0],array('theme','assets'),true)) { show_404(); return; }
        foreach($parts as $part) if (!preg_match('/^[a-zA-Z0-9_.-]+$/D',$part) || $part==='..') { show_404(); return; }
        $path=realpath(FCPATH.implode('/',$parts));
        $root=realpath(FCPATH.$parts[0]);
        if (!$path || !$root || strpos($path,$root.'/')!==0 || substr($path,-3)!=='.js') { show_404(); return; }
        require_once APPPATH.'libraries/Demo_workspace_urls.php';
        $this->output->set_content_type('application/javascript')->set_header('Cache-Control: no-store')->set_output(Demo_workspace_urls::rewrite(file_get_contents($path),$id));
    }
}
