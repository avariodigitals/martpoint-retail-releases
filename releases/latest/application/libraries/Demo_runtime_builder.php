<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Demo-only: derive a clean runtime from an already-installed fleet release. */
class Demo_runtime_builder {
    public static function prepare(array $settings) {
        @set_time_limit(300);
        $root=realpath($settings['document_root'] ?? '');
        $private=realpath($settings['state_dir'] ?? '');
        if (!$root || !$private || strpos($private.'/', $root.'/')===0) throw new RuntimeException('Invalid private demo runtime location.');
        $helper=@file_get_contents($root.'/application/helpers/custom_helper.php');
        if (!is_string($helper) || !preg_match("/function\\s+app_version\\s*\\(\\s*\\)\\s*\\{\\s*return\\s*'([0-9.]+)'/s",$helper,$match)) throw new RuntimeException('Installed demo version could not be verified.');
        $version=$match[1];
        $registry=require $root.'/application/config/migrations.php';
        if(!is_array($registry)||rtrim((string)array_key_last($registry),'v')!==$version)throw new RuntimeException('Installed code and migration registry do not yet match. Finish the update first.');
        $statePath=$root.'/updates/temp/update-state.json';
        $checkUpdate=function()use($statePath){if (is_file($statePath)) {
            $state=json_decode(file_get_contents($statePath),true);
            // Updater's done flag means one STEP completed, until step 8.
            if (!is_array($state) || empty($state['done']) || (int)($state['step']??0)<8) throw new RuntimeException('The demo update must finish before preparing a new runtime. Existing demonstrations remain available.');
        }};
        // Every registered update must be on disk: an interrupted upload (for example a
        // full disk) otherwise yields a runtime whose schema upgrade fails without detail.
        $required=array();
        foreach($registry as$files)foreach((array)$files as$file)$required[]='updates/migrations/'.$file;
        $missing=array();
        $findMissing=function()use($required,$root){$missing=array();foreach($required as$file)if(!is_file($root.'/'.$file)||!is_readable($root.'/'.$file))$missing[]=basename($file);return $missing;};
        $missing=$findMissing();
        // In-app updates run migrations without saving them, so fetch the gap
        // from the same update channel instead of asking for a manual upload.
        if($missing&&isset($settings['restore_migrations'])&&is_callable($settings['restore_migrations'])){
            try{call_user_func($settings['restore_migrations'],$missing);}catch(Throwable $e){}
            $missing=$findMissing();
        }
        if($missing){
            $folder=$root.'/updates/migrations';
            $found=is_dir($folder)?count(glob($folder.'/*.sql')?:array()):0;
            throw new RuntimeException('The demo install is missing '.count($missing).' of '.count($required).' update file(s): '.implode(', ',array_slice($missing,0,5)).(count($missing)>5?', ...':'').'. Checked '.$folder.' ('.$found.' .sql files found) and could not download them from the update channel. Extract demo-update-files.zip in '.$root.', then try again. Existing demonstrations remain available.');
        }
        $checkUpdate();$registryHash=hash_file('sha256',$root.'/application/config/migrations.php');
        $lock=fopen($private.'/runtime.lock','c');
        if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Demo runtime preparation is busy.');
        try {
            @chmod($private.'/runtime.lock',0600);
            $metaPath=$private.'/runtime-current.json';
            $meta=is_file($metaPath)?json_decode(file_get_contents($metaPath),true):null;
            if (is_array($meta) && ($meta['version'] ?? '')===$version && is_file($meta['path'] ?? '') && hash_equals((string)($meta['sha256'] ?? ''),hash_file('sha256',$meta['path']))) {
                // A runtime cached from an incomplete install is rebuilt, never reused.
                $cached=new ZipArchive();$complete=$cached->open($meta['path'])===true;
                if($complete){foreach($required as$file)if($cached->locateName($file)===false){$complete=false;break;}$cached->close();}
                if($complete)return $meta;
                @unlink($meta['path']);
            }
            $zipPath=$private.'/runtime-'.$version.'-'.bin2hex(random_bytes(6)).'.zip';
            $zip=new ZipArchive();
            if ($zip->open($zipPath,ZipArchive::CREATE|ZipArchive::EXCL)!==true) throw new RuntimeException('Cannot prepare the demo runtime.');
            $denied=array('application/config/config.php','application/config/database.php','application/config/central.php','application/config/installed.lock');
            $skip=array('application/cache/','application/logs/','application/sessions/','application/config/production/','application/config/development/','application/config/testing/');
            try {
                foreach(array('application','system','vendor','theme','assets','updates/migrations','setup/install/includes') as $directory) {
                    if (!is_dir($root.'/'.$directory)) continue;
                    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory,FilesystemIterator::SKIP_DOTS));
                    foreach($iterator as$file){
                        if ($file->isLink()) continue;
                        $relative=substr($file->getPathname(),strlen($root)+1);
                        if(in_array($relative,$denied,true))continue;
                        $omit=false;foreach($skip as$prefix)if(strpos($relative,$prefix)===0)$omit=true;
                        if($omit || preg_match('/\.(?:bak|log|zip)$/i',$relative) || substr($relative,-4)==='.env')continue;
                        if(!$zip->addFile($file->getPathname(),$relative))throw new RuntimeException('Cannot copy an installed runtime file.');
                    }
                }
                foreach(array('index.php','.htaccess','favicon.ico','manifest.json','sw.js')as$file)if(is_file($root.'/'.$file)&&!$zip->addFile($root.'/'.$file,$file))throw new RuntimeException('Cannot copy the runtime entry point.');
                if(!$zip->close())throw new RuntimeException('Cannot finish the demo runtime archive.');
                $checkUpdate();
                if($helper!==file_get_contents($root.'/application/helpers/custom_helper.php')||!hash_equals($registryHash,hash_file('sha256',$root.'/application/config/migrations.php')))throw new RuntimeException('The demo release changed during preparation. Try again when the update is complete.');
                chmod($zipPath,0600);
                $meta=array('path'=>$zipPath,'sha256'=>hash_file('sha256',$zipPath),'version'=>$version);
                $temp=tempnam($private,'runtime-meta-');
                if(!$temp || file_put_contents($temp,json_encode($meta))===false || !chmod($temp,0600) || !rename($temp,$metaPath))throw new RuntimeException('Cannot activate the prepared runtime.');
                return $meta;
            } catch(Throwable$e) { @$zip->close();if(is_file($zipPath))unlink($zipPath);throw $e; }
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    }
}
