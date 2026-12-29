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
    /** Shared lookup lists that every store reads but no store owns. */
    const REFERENCE_TABLES=array('db_languages','db_country','db_storefront_themes','ng_states','ng_places');

    /**
     * Fill shared lookup lists that a starter left empty, exactly as a fresh
     * install would hold them at the starter's version. Older starters were
     * exported without these lists, so every page stopped at the language
     * lookup. Only empty allowlisted tables are written, and only statements
     * that target them; nothing else in the workspace changes.
     *
     * @param array $installer installer file name => SQL text, in install order
     * @return array table => rows after the fill
     */
    public static function references(mysqli $db,array $installer,$runtimeRoot) {
        $empty=array();
        foreach(self::REFERENCE_TABLES as $table){
            $exists=$db->query("SHOW TABLES LIKE '".$table."'");
            if(!$exists||$exists->num_rows===0)continue;
            $count=$db->query('SELECT COUNT(*) FROM `'.$table.'`');
            if($count&&(int)$count->fetch_row()[0]===0)$empty[$table]=true;
        }
        if(!$empty)return array();
        $version=$db->query('SELECT version FROM db_sitesettings WHERE id=1');
        $row=$version?$version->fetch_row():null;$current=$row?(string)$row[0]:'';
        if($current==='')throw new RuntimeException('Starter has no schema version.');
        // The installer files reach this stamp; later releases come from migrations.
        $stamp='';
        foreach(array('db_schema_catchup.sql','db.txt') as $name){
            if(isset($installer[$name])&&preg_match_all("/UPDATE\s+`?db_sitesettings`?\s+SET\s+`?version`?\s*=\s*'([0-9.]+)'/i",$installer[$name],$m)){$stamp=end($m[1]);break;}
        }
        // Without installer files only the English safety row below is added.
        $sources=array();
        if($stamp!==''){
        foreach($installer as $name=>$sql)$sources[$name]=array('text'=>$sql);
        $registryFile=$runtimeRoot.'/application/config/migrations.php';
        $registry=is_file($registryFile)?require $registryFile:array();
        foreach((array)$registry as $key=>$files){
            $v=rtrim((string)$key,'v');
            if(version_compare($v,$stamp,'<=')||version_compare($v,$current,'>'))continue;
            foreach((array)$files as $file){
                if(!preg_match('/^[a-zA-Z0-9_.-]+\.sql$/D',$file))continue;
                $path=$runtimeRoot.'/updates/migrations/'.$file;
                if(is_file($path))$sources[$file]=array('path'=>$path);
            }
        }
        }
        $db->query('SET FOREIGN_KEY_CHECKS=0');$db->query("SET SESSION sql_mode=''");
        require_once __DIR__.'/Demo_fixture_sql.php';
        $failed=0;
        foreach($sources as $name=>$source){
            $sql=isset($source['text'])?$source['text']:file_get_contents($source['path']);
            if(!is_string($sql))continue;
            $mentioned=false;foreach(array_keys($empty) as $table)if(stripos($sql,$table)!==false){$mentioned=true;break;}
            if(!$mentioned)continue;
            foreach(self::split($sql) as $statement){
                if(!preg_match('/^(INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE|DELETE\s+FROM)\s+`?([A-Za-z0-9_]+)`?/i',$statement,$m))continue;
                if(!isset($empty[$m[2]]))continue;
                // Session variables belong to statements this replay does not run.
                $bare=preg_replace('/\'(?:\\\\.|\'\'|[^\'])*\'|"(?:\\\\.|""|[^"])*"/s',"''",$statement);
                if(strpos($bare,'@')!==false)continue;
                if(stripos($m[1],'INSERT')===0)$statement=preg_replace('/^INSERT\s+(?:IGNORE\s+)?INTO/i','INSERT IGNORE INTO',$statement,1);
                if(!$db->query(Demo_fixture_sql::compatible($statement))){$failed++;if(function_exists('log_message'))log_message('error','Demo reference fill skipped a statement in '.$name.': '.$db->error);}
            }
        }
        $db->query('SET FOREIGN_KEY_CHECKS=1');
        $result=array();
        foreach(array_keys($empty) as $table){$count=$db->query('SELECT COUNT(*) FROM `'.$table.'`');$result[$table]=$count?(int)$count->fetch_row()[0]:0;}
        if(isset($empty['db_languages'])&&$result['db_languages']===0){
            // The app always needs English; never leave a workspace without it.
            $db->query("INSERT IGNORE INTO db_languages (id,language,status) VALUES (1,'English',1)");
            $result['db_languages']=1;
        }
        if(function_exists('log_message'))log_message('info','Demo reference lists filled: '.json_encode($result).($failed?' ('.$failed.' statements skipped)':''));
        return $result;
    }

    /** Split installer or migration SQL on top-level semicolons. */
    private static function split($sql) {
        $statements=array();$buffer='';$quote=null;$length=strlen($sql);
        for($i=0;$i<$length;$i++){
            $c=$sql[$i];
            if($quote!==null){
                $buffer.=$c;
                if($c==='\\'&&$i+1<$length){$buffer.=$sql[++$i];continue;}
                if($c===$quote){if($i+1<$length&&$sql[$i+1]===$quote){$buffer.=$sql[++$i];}else $quote=null;}
                continue;
            }
            if($c==="'"||$c==='"'||$c==='`'){$quote=$c;$buffer.=$c;continue;}
            if($c==='-'&&$i+1<$length&&$sql[$i+1]==='-'&&($i+2>=$length||ctype_space($sql[$i+2]))){$end=strpos($sql,"\n",$i);$i=$end===false?$length:$end;$buffer.=' ';continue;}
            if($c==='#'){$end=strpos($sql,"\n",$i);$i=$end===false?$length:$end;$buffer.=' ';continue;}
            if($c==='/'&&$i+1<$length&&$sql[$i+1]==='*'){$end=strpos($sql,'*/',$i+2);$i=$end===false?$length:$end+1;$buffer.=' ';continue;}
            if($c===';'){if(trim($buffer)!=='')$statements[]=trim($buffer);$buffer='';continue;}
            $buffer.=$c;
        }
        if(trim($buffer)!=='')$statements[]=trim($buffer);
        return $statements;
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
