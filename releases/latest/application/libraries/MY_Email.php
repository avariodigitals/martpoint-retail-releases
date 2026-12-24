<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CI3 library subclass: protect direct email callers and managed adapters. */
class MY_Email extends CI_Email {
    public function send($auto_clear = true) {
        if (function_exists('get_config') && !empty(get_config()['demo_workspace_id'])) return false;
        return parent::send($auto_clear);
    }
}
