<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** One-time demo hosting setup. Never called by an updater or migration. */
class Demo_setup_store {
    public static function privateDirectory($root,$home) {
        $root=realpath($root);$home=realpath($home);
        if(!$root||!$home||$root===$home||strpos($root,$home.'/')!==0||preg_match('~/(?:public_html|www|htdocs)(?:/|$)~',$home))throw new RuntimeException('The hosting account home could not be verified. Ask the hosting administrator to check the PHP account.');
        $private=$home.'/.martpoint-demo-'.substr(hash('sha256',$root),0,12);
        if(!is_dir($private)&&!mkdir($private,0700))throw new RuntimeException('Could not create private demo storage.');
        if(is_link($private))throw new RuntimeException('Private demo storage cannot be a symbolic link.');
        chmod($private,0700);file_put_contents($private.'/.htaccess',"Require all denied\n");
        return $private;
    }
    public static function importStarter($archive,$directory) {
        require_once APPPATH.'libraries/Demo_fixture_sql.php';
        $zip=new ZipArchive();if($zip->open($archive)!==true)throw new RuntimeException('Choose the supplied demo starter ZIP.');
        $items=array();$total=0;
        try{
            for($i=0;$i<$zip->numFiles;$i++){
                $name=$zip->getNameIndex($i);$stat=$zip->statIndex($i);$total+=(int)$stat['size'];
                if($total>200*1024*1024||!preg_match('/^[a-z_]+\.(?:json|sql)$/D',$name))throw new RuntimeException('The starter ZIP contains an unexpected file.');
                $system=0;$attributes=0;$zip->getExternalAttributesIndex($i,$system,$attributes);if((($attributes>>16)&0170000)===0120000)throw new RuntimeException('Starter ZIP cannot contain symbolic links.');
                if(isset($items[$name]))throw new RuntimeException('Duplicate starter ZIP entry.');
                $items[$name]=$zip->getFromIndex($i);
            }
        }finally{$zip->close();}
        $fixtures=array();
        foreach($items as$name=>$bytes){
            if(substr($name,-5)!=='.json')continue;
            $industry=substr($name,0,-5);$entry=json_decode($bytes,true);$sql=$items[$industry.'.sql']??null;
            if(!is_array($entry)||($entry['fictional']??false)!==true||!is_string($sql)||!preg_match('/^\d+\.\d+\.\d+(?:\.\d+)?$/D',$entry['version']??'')||version_compare($entry['version'],app_version(),'>')||empty($entry['created_at'])||!hash_equals($entry['sha256']??'',hash('sha256',$sql)))throw new RuntimeException('Starter data validation failed for '.$industry.'.');
            Demo_fixture_sql::statements($sql);
            $path=$directory.'/'.$industry.'-'.hash('sha256',$sql).'.sql';
            if(!is_file($path)||!hash_equals(hash('sha256',$sql),hash_file('sha256',$path))){
                $temp=tempnam($directory,'starter-');
                if(!$temp||file_put_contents($temp,$sql)===false||!chmod($temp,0600)||!rename($temp,$path))throw new RuntimeException('Cannot save private starter data.');
            }
            $entry['path']=$path;$fixtures[$industry]=$entry;
        }
        if(!$fixtures||count($items)!==count($fixtures)*2)throw new RuntimeException('The starter ZIP is incomplete.');
        return $fixtures;
    }
    public static function writePrivate($path,array $settings) {
        $temp=tempnam(dirname($path),'demo-config-');
        if(!$temp||file_put_contents($temp,"<?php\nreturn ".var_export($settings,true).";\n")===false||!chmod($temp,0600)||!rename($temp,$path))throw new RuntimeException('Could not save private demo configuration.');
    }
    public static function enable($path,$privateConfig) {
        if(is_link($path)||!is_writable($path))throw new RuntimeException('The hosting account must be able to update its own application/config/config.php.');
        $body=file_get_contents($path);
        $body=preg_replace('~/\* MP_DEMO_SETUP_BEGIN \*/.*?/\* MP_DEMO_SETUP_END \*/~s','',$body);
        $body=preg_replace('/\?>\s*$/','',rtrim($body));
        $flags=array('base_url'=>'https://demo.martpoint.com.ng/','demo_workspace_enabled'=>true,'demo_installation_domain'=>'demo.martpoint.com.ng','demo_private_config'=>$privateConfig,'enable_hooks'=>true,'demo_worker_enabled'=>true);
        $body.="\n/* MP_DEMO_SETUP_BEGIN */\n";
        // Build literal PHP assignments; no shell interpolation or credential output.
        foreach($flags as$key=>$value)$body.='$config['.var_export($key,true).'] = '.var_export($value,true).";\n";
        $body.="/* MP_DEMO_SETUP_END */\n";
        $temp=tempnam(dirname($path),'demo-enable-');$mode=fileperms($path)&0777;
        if(!$temp||file_put_contents($temp,$body)===false||!chmod($temp,$mode)||!rename($temp,$path))throw new RuntimeException('Could not enable the demo configuration.');
    }
    public static function routing($path) {
        if(is_link($path)||!is_writable($path))throw new RuntimeException('The demo account must be able to update its own .htaccess routing.');
        $body=file_get_contents($path);
        $body=preg_replace('/^# MP_DEMO_ROUTES_BEGIN\R.*?^# MP_DEMO_ROUTES_END\R?/ms','',$body);
        $rule="# MP_DEMO_ROUTES_BEGIN\nRewriteEngine On\nRewriteRule ^demo-runs/[a-f0-9]{32}(?:/|$) - [L]\n# MP_DEMO_ROUTES_END\n";
        $temp=tempnam(dirname($path),'demo-routes-');$mode=fileperms($path)&0777;
        if(!$temp||file_put_contents($temp,$rule.$body)===false||!chmod($temp,$mode)||!rename($temp,$path))throw new RuntimeException('Could not enable demo routing.');
    }
}
