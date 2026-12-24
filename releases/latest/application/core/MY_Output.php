<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keep connected custom-domain storefront URLs on the merchant's host and
 * remove the internal /store/{slug} dispatch path from rendered HTML.
 * The path remains available on MartPoint's shared domain, where the slug is
 * required to identify a store.
 */
class MY_Output extends CI_Output {

	public function _display($output = ''){
		$demoConfig = function_exists('get_config') ? get_config() : array();
		$demoId = (string)($demoConfig['demo_workspace_id'] ?? '');
		if ($demoId !== '' && preg_match('/^[a-f0-9]{32}$/D', $demoId)) {
			require_once APPPATH.'libraries/Demo_workspace_urls.php';
			if ($output === '') $output = $this->final_output;
			$type = strtolower((string)$this->get_content_type());
			if (strpos($type, 'application/json') === 0) {
				$value = json_decode($output);
				if (json_last_error() === JSON_ERROR_NONE) $output = json_encode(Demo_workspace_urls::json($value, $demoId));
			} elseif (strpos($type, 'text/html') === 0 || strpos($type, 'application/javascript') === 0 || strpos($type, 'text/css') === 0) {
				$output = Demo_workspace_urls::rewrite($output, $demoId);
				if (strpos($type, 'text/html') === 0) {
					$bootstrap='<script src="/demo-runs/'.$demoId.'/theme/js/demo_workspace_storage.js"></script>';
					$output=preg_replace('~<head(?:\s[^>]*)?>~i','$0'.$bootstrap,$output,1);
				}
			}
		}
		$slug = trim((string)($_SERVER['MP_CUSTOM_DOMAIN_STORE_SLUG'] ?? ''));
		$contentType = strtolower((string)$this->get_content_type());
		if($slug !== '' && strpos($contentType, 'text/html') === 0){
			if($output === '') $output = $this->final_output;
			$config =& load_class('Config', 'core');
			$base = rtrim((string)$config->item('base_url'), '/');
			if($base !== ''){
				$internal = $base . '/store/' . rawurlencode($slug);
				$pattern = '~' . preg_quote($internal, '~') . '(?![A-Za-z0-9_-])~';
				$output = preg_replace($pattern, $base, (string)$output);
			}
		}

		parent::_display($output);
	}
}
