<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Operates only on the freshly created, schema-scoped workspace connection. */
class Demo_database_refresh {
    public static function dates(mysqli $db,array $fixture) {
        $anchor=$fixture['seed_date'] ?? gmdate('Y-m-d',(int)($fixture['created_at'] ?? time()));
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$anchor))throw new RuntimeException('Invalid demo seed date.');
        $days=(int)round((strtotime(gmdate('Y-m-d'))-strtotime($anchor))/86400);
        if($days===0)return;
        $tables=$db->query('SHOW TABLES');if(!$tables)throw new RuntimeException('Cannot inspect demo dates.');
        while($row=$tables->fetch_row()){
            $table=$row[0];if(!preg_match('/^[a-zA-Z0-9_]+$/D',$table))throw new RuntimeException('Invalid fixture table.');
            $fields=$db->query('SHOW COLUMNS FROM `'.$table.'`');if(!$fields)throw new RuntimeException('Cannot inspect demo date fields.');
            $assignments=array();
            while($field=$fields->fetch_assoc()){
                $name=$field['Field'];
                if(!preg_match('/^(date|datetime|timestamp)\b/i',$field['Type']) || preg_match('/dob|birth/i',$name) || preg_match('/(?:VIRTUAL|STORED) GENERATED/i',$field['Extra']))continue;
                if(!preg_match('/^[a-zA-Z0-9_]+$/D',$name))throw new RuntimeException('Invalid fixture date field.');
                $assignments[]='`'.$name.'`=CASE WHEN `'.$name."` >= '1900-01-01' THEN DATE_ADD(`".$name.'`,INTERVAL '.$days.' DAY) ELSE `'.$name.'` END';
            }
            // One update preserves original timestamps, including ON UPDATE columns.
            if($assignments&&!$db->query('UPDATE `'.$table.'` SET '.implode(',',$assignments)))throw new RuntimeException('Could not refresh fictional demo dates.');
        }
    }
    public static function schema(mysqli $db,$runtimeRoot,$target) {
        $registryFile=$runtimeRoot.'/application/config/migrations.php';
        if(!is_file($registryFile))throw new RuntimeException('Runtime migration registry is missing.');
        $registry=require $registryFile;
        if(!is_array($registry))throw new RuntimeException('Invalid runtime migrations.');
        $version=$db->query('SELECT version FROM db_sitesettings WHERE id=1');
        $row=$version?$version->fetch_row():null;$current=$row?$row[0]:null;
        if(!$current || version_compare($current,$target,'>'))throw new RuntimeException('Fixture schema is newer than this runtime.');
        if(!class_exists('CI_Model',false))require_once BASEPATH.'core/Model.php';
        require_once APPPATH.'models/Updates_model.php';
        $runner=(new ReflectionClass('Updates_model'))->newInstanceWithoutConstructor();
        $runner->db=(object)array('conn_id'=>$db);
        $execute=new ReflectionMethod('Updates_model','_run_sql_file');$execute->setAccessible(true);
        $found=false;
        foreach($registry as$key=>$files){
            $version=rtrim((string)$key,'v');
            if($version===$target)$found=true;
            if(version_compare($version,$current,'<=')||version_compare($version,$target,'>'))continue;
            foreach((array)$files as$file){
                if(!preg_match('/^[a-zA-Z0-9_.-]+\.sql$/D',$file))throw new RuntimeException('Unsafe runtime migration path.');
                $path=$runtimeRoot.'/updates/migrations/'.$file;
                if(!is_file($path))throw new RuntimeException('New workspace schema upgrade failed: update file '.$file.' is missing from the demo runtime. Re-upload the release; the previous demo remains active.');
                if(!$execute->invoke($runner,$path))throw new RuntimeException('New workspace schema upgrade failed in '.$file.' (the statement errors are logged just before this line); the previous demo remains active.');
            }
        }
        if(!$found)throw new RuntimeException('Runtime version is not registered.');
        if(!$db->query("UPDATE db_sitesettings SET version='".$db->real_escape_string($target)."' WHERE id=1"))throw new RuntimeException('Could not record the workspace schema version.');
    }
}
