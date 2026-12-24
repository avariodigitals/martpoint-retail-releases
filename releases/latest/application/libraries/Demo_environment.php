<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Installation-local policy. Nothing in a fleet migration enables this. */
class Demo_environment {
    const HOST = 'demo.martpoint.com.ng';
    public static function hubRoute($controller) {
        return in_array(strtolower($controller),array('login','logout','demo_setup','demo_workspaces','system_updates'),true);
    }
    public static function demoAddress(array $config,array $server) {
        $candidate=$config;
        $candidate['demo_workspace_enabled']=true;
        $candidate['enable_hooks']=true;
        $candidate['demo_installation_domain']=self::HOST;
        return self::enabled($candidate,$server,false);
    }
    public static function enabled(array $config, array $server, $cli = false) {
        if (($config['demo_workspace_enabled'] ?? false) !== true) return false;
        if (($config['enable_hooks'] ?? false) !== true) return false;
        if (($config['demo_installation_domain'] ?? '') !== self::HOST) return false;
        $base = parse_url((string)($config['base_url'] ?? ''));
        if (($base['scheme'] ?? '') !== 'https' || ($base['host'] ?? '') !== self::HOST) return false;
        if ($cli) return ($config['demo_worker_enabled'] ?? false) === true;
        foreach (array('HTTP_HOST', 'SERVER_NAME') as $key) {
            $host = strtolower(rtrim(preg_replace('/:\d+$/', '', (string)($server[$key] ?? '')), '.'));
            if ($host !== self::HOST) return false;
        }
        return true;
    }
    public static function current() {
        return self::enabled(get_config(), $_SERVER, PHP_SAPI === 'cli');
    }
    public static function settings() {
        if (!self::current()) throw new RuntimeException('Demo workspaces are disabled on this installation.');
        $config = get_config();
        $path = $config['demo_private_config'] ?? '';
        $real = is_string($path) ? realpath($path) : false;
        $root = realpath(FCPATH);
        if (!$real || !$root || strpos($real, $root.DIRECTORY_SEPARATOR) === 0 || is_link($path)) {
            throw new RuntimeException('Demo configuration must be a private file outside the document root.');
        }
        $settings = require $real;
        if (!is_array($settings)) throw new RuntimeException('Invalid demo configuration.');
        $hub=realpath($settings['document_root'] ?? '');
        $id=(string)($config['demo_workspace_id'] ?? '');
        if ($id!=='' && !preg_match('/^[a-f0-9]{32}$/D',$id)) throw new RuntimeException('Invalid demo installation identity.');
        $expected=$id==='' ? $hub : $hub.'/demo-runs/'.$id;
        if (!$hub || $root!==$expected) throw new RuntimeException('Demo configuration belongs to another installation.');
        return $settings;
    }
}
