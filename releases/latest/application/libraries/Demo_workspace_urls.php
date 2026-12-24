<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Keep legacy root-relative links and AJAX paths inside a mounted demo. */
class Demo_workspace_urls {
    public static function rewrite($text, $id) {
        if (!preg_match('/^[a-f0-9]{32}$/D',$id)) return $text;
        $prefix='/demo-runs/'.$id.'/';
        // PHP's default JSON encoder escapes slashes in inline script config.
        $escapedPrefix=str_replace('/','\\/',$prefix);
        $escapedSlash=preg_quote('\\/','~');
        $escapedHost=preg_quote('https:\\/\\/demo.martpoint.com.ng\\/','~');
        $text=preg_replace_callback('~'.$escapedHost.'(?!demo-runs'.$escapedSlash.')~',function()use($escapedPrefix){return $escapedPrefix;},$text);
        $text=preg_replace_callback('~(["\x27`])'.$escapedSlash.'(?!'.$escapedSlash.'|demo-runs'.$escapedSlash.'|["\x27`])~',function($m)use($escapedPrefix){return $m[1].$escapedPrefix;},$text);
        $text=preg_replace('~https://demo\.martpoint\.com\.ng/(?!demo-runs/)~',$prefix,$text);
        $text=preg_replace_callback('~(["\x27`])/(?!/|demo-runs/|["\x27`])~',function($m)use($prefix){return $m[1].$prefix;},$text);
        $text=preg_replace('~((?:href|action)=["\x27])/(?=["\x27])~i','$1'.$prefix,$text);
        return preg_replace('~url\(/(?!/|demo-runs/)~','url('.$prefix,$text);
    }
    public static function json($value,$id) {
        if (is_array($value)) { foreach($value as &$entry) $entry=self::json($entry,$id); unset($entry); return $value; }
        if (is_object($value)) { foreach($value as $key=>$entry) $value->{$key}=self::json($entry,$id); return $value; }
        if (!is_string($value)) return $value;
        if (substr($value,0,1)==='/' && substr($value,0,2)!=='//' && strpos($value,'/demo-runs/')!==0) return '/demo-runs/'.$id.$value;
        return self::rewrite($value,$id);
    }
}
