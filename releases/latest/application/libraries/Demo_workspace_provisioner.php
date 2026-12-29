<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Builds a new installation from a reviewed runtime ZIP and fictional fixture.
 * Never copies a merchant database, and never drops/reuses an existing schema.
 */
class Demo_workspace_provisioner {
    private $settings;
    public function __construct(array $settings) { $this->settings=$settings; }
    public function industries() {
        $available=array();
        foreach(($this->settings['fixtures'] ?? array()) as $industry=>$fixture) {
            if (($fixture['fictional'] ?? false)===true && version_compare((string)($fixture['version'] ?? '9999'),(string)($this->settings['runtime']['version'] ?? '0'),'<=') && !empty($fixture['created_at'])) $available[]=$industry;
        }
        return $available;
    }
    private function artifact(array $artifact) {
        $path = realpath($artifact['path'] ?? '');
        if (!$path || !is_file($path) || !preg_match('/^[a-f0-9]{64}$/D',$artifact['sha256'] ?? '') || !hash_equals($artifact['sha256'],hash_file('sha256',$path))) throw new RuntimeException('Demo artifact is missing or its checksum changed.');
        if (strpos($path,realpath($this->settings['document_root']).'/') === 0) throw new RuntimeException('Demo artifacts must be stored outside the document root.');
        return $path;
    }
    public function preflight($industry) {
        if (!in_array($industry,$this->industries(),true)) throw new RuntimeException('This industry does not have a compatible validated starter pack.');
        foreach(array('host','user','token') as $key) if (empty($this->settings['cpanel'][$key])) throw new RuntimeException('Demo hosting access is not configured.');
        $sql=$this->artifact($this->settings['fixtures'][$industry]);
        $this->artifact($this->settings['runtime']);
        require_once APPPATH.'libraries/Demo_fixture_sql.php';
        Demo_fixture_sql::statements(file_get_contents($sql));
    }
    protected function cpanel($action, array $parameters) {
        $cp=$this->settings['cpanel'];
        $ch=curl_init('https://'.$cp['host'].':2083/execute/Mysql/'.$action);
        curl_setopt_array($ch,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($parameters),CURLOPT_TIMEOUT=>45,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>array('Authorization: cpanel '.$cp['user'].':'.$cp['token'])));
        $raw=curl_exec($ch); $http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        $result=is_string($raw) ? json_decode($raw,true) : null;
        // Never expose tokens, credentials, API URLs or server error bodies to users.
        if(is_array($result)&&isset($result['result']))$result=$result['result'];
        if ($http !== 200 || !is_array($result) || (int)($result['status'] ?? 0)!==1) throw new RuntimeException('Demo database provisioning failed at '.$action.'. Ask the operator to check cPanel.');
        return $result;
    }
    public function checkHosting() {
        $result=$this->cpanel('get_restrictions',array());$data=$result['data']??array();
        $limit=(int)($data['max_username_length']??0);$prefix=$data['prefix']??'';
        if($limit<8||!is_string($prefix)||!preg_match('/^[a-zA-Z0-9_]*$/D',$prefix))throw new RuntimeException('Could not verify the hosting database limits.');
        return array('mysql_username_limit'=>min(32,$limit),'database_prefix'=>$prefix);
    }
    protected function connect($database,$user,$password) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $db=@new mysqli($this->settings['mysql_host'] ?? 'localhost',$user,$password,$database,(int)($this->settings['mysql_port'] ?? 3306));
        if ($db->connect_errno) throw new RuntimeException('The new demo database is unavailable.');
        $db->set_charset('utf8mb4');
        return $db;
    }
    protected function query($db,$sql) {
        $result=$db->query($sql);
        if ($result===false) {
            $reference='D'.strtoupper(substr(bin2hex(random_bytes(4)),0,8));
            $details='Demo preparation failed ['.$reference.'] MySQL '.$db->errno.': '.preg_replace('/[\r\n\t]+/',' ',substr((string)$db->error,0,240));
            log_message('error',$details);
            throw new RuntimeException('The sample data could not be loaded. Give support reference '.$reference.' to the demo operator.');
        }
        return $result;
    }
    /** Resources the current build() call created itself, for rollback if it fails. */
    private $created=array();
    private $released=false;
    public function build(array $run) {
        $this->created=array();$this->released=false;
        try { return $this->assemble($run); }
        catch (Throwable $e) { $this->released=$this->releaseFailedBuild(); throw $e; }
    }
    /** After a failed build(): true when everything it had created was removed again. */
    public function releasedAfterFailure() { return $this->released; }
    /**
     * Undo only what this build created. Its names come from a fresh random run id,
     * and creation refuses an existing name, so this can never reach a demo in use.
     */
    private function releaseFailedBuild() {
        $ok=true;
        foreach (array('user'=>'delete_user','database'=>'delete_database') as $kind=>$action) {
            if (empty($this->created[$kind])) continue;
            try { $this->cpanel($action,array('name'=>$this->created[$kind])); }
            catch (Throwable $e) { $ok=false; log_message('error','Demo rollback could not remove the failed build\'s MySQL '.$kind.': '.$e->getMessage()); }
        }
        if (!empty($this->created['directory']) && is_dir($this->created['directory']) && !is_link($this->created['directory'])) {
            try { $this->removeDirectory($this->created['directory']); }
            catch (Throwable $e) { $ok=false; log_message('error','Demo rollback could not remove the failed build folder: '.$e->getMessage()); }
        }
        $this->created=array();
        return $ok;
    }
    /**
     * A failed build the host stopped before it could roll back (marked failed by the
     * registry). Removes its exact database, user and folder if they exist, checked
     * against cPanel's own lists. Returns true when nothing of it remains.
     */
    public function releaseQuarantined(array $run) {
        $id=$run['id'] ?? '';
        if (($run['status'] ?? '')!=='failed' || !preg_match('/^[a-f0-9]{32}$/D',$id)) throw new RuntimeException('Only failed demo builds can be released.');
        $prefix=$this->settings['database_prefix'] ?? $this->settings['cpanel']['user'].'_';
        $userLimit=(int)($this->settings['mysql_username_limit'] ?? 16);
        $database=$prefix.'mpd_'.substr($id,0,20);
        $username=$prefix.'d'.substr($id,0,$userLimit-strlen($prefix)-1);
        $databases=array();foreach(($this->cpanel('list_databases',array())['data'] ?? array()) as $row) if (isset($row['database'])) $databases[]=$row['database'];
        $users=array();foreach(($this->cpanel('list_users',array())['data'] ?? array()) as $row) if (isset($row['user'])) $users[]=$row['user'];
        if (in_array($username,$users,true)) $this->cpanel('delete_user',array('name'=>$username));
        if (in_array($database,$databases,true)) $this->cpanel('delete_database',array('name'=>$database));
        $root=realpath($this->settings['document_root']);$directory=$root.'/demo-runs/'.$id;
        if ($root && is_dir($directory) && !is_link($directory) && realpath($directory)===$directory) $this->removeDirectory($directory);
        return true;
    }
    private function assemble(array $run) {
        $id=$run['id']; $industry=$run['industry'];
        if (!preg_match('/^[a-f0-9]{32}$/D',$id) || !isset($this->settings['fixtures'][$industry])) throw new RuntimeException('This industry is not available for demonstrations.');
        $fixture=$this->settings['fixtures'][$industry];
        if(!in_array($industry,$this->industries(),true))throw new RuntimeException('This industry does not have a compatible validated starter pack.');
        $sqlPath=$this->artifact($fixture); $zipPath=$this->artifact($this->settings['runtime']);
        $webroot=realpath($this->settings['document_root']);
        if (!$webroot || !is_file($webroot.'/index.php')) throw new RuntimeException('Invalid demo document root.');
        $runRoot=$webroot.'/demo-runs';
        if (!is_dir($runRoot) && !mkdir($runRoot,0755)) throw new RuntimeException('Cannot create demo directory.');
        if (is_link($runRoot) || realpath($runRoot)!==$runRoot) throw new RuntimeException('Invalid demo directory.');
        $destination=$runRoot.'/'.$id;
        if (!mkdir($destination,0755)) throw new RuntimeException('Demo directory already exists.');
        $this->created['directory']=$destination;
        // A failed build remains quarantined and is never selected as active.
        file_put_contents($destination.'/.htaccess',"Require all denied\n");
        $zip=new ZipArchive();
        if ($zip->open($zipPath)!==true) throw new RuntimeException('Cannot open reviewed demo runtime.');
        try {
            $configTemplate=$zip->getFromName('setup/install/includes/config_file.php');
            if (!is_string($configTemplate)) throw new RuntimeException('Runtime lacks a clean installation configuration template.');
            $htaccess=$zip->getFromName('.htaccess');
            // Installer lists fill starters that were exported without them.
            $installerSql=array();
            foreach(array('db.txt','db_install_extensions.sql','db_models_schema_part2.sql','db_models_schema_part3.sql','db_schema_catchup.sql') as $installerFile){
                $text=$zip->getFromName('setup/install/includes/'.$installerFile);
                if(is_string($text))$installerSql[$installerFile]=$text;
            }
            if (!is_string($htaccess)) throw new RuntimeException('Runtime lacks routing rules.');
            for ($i=0;$i<$zip->numFiles;$i++) {
                $name=$zip->getNameIndex($i);
                if (!is_string($name) || strpos($name,'\\')!==false || strpos($name,"\0")!==false || preg_match('~(^/|(^|/)\.\.(/|$))~',$name)) throw new RuntimeException('Unsafe runtime archive path.');
                $opsys=0;$attributes=0;$zip->getExternalAttributesIndex($i,$opsys,$attributes);
                if ((($attributes>>16)&0170000)===0120000) throw new RuntimeException('Symlinks are not allowed in demo runtimes.');
                if (preg_match('~(^|/)(\.env|central\.php|database\.php|config\.php|installed\.lock)$~',$name)) continue;
                if (preg_match('~\.(zip|log|bak)$~i',$name) || (substr($name,-4)==='.sql'&&strpos($name,'updates/migrations/')!==0)) continue;
                if (!preg_match('~^(application/|system/|vendor/|theme/|assets/|uploads/|updates/migrations/|index\.php$|favicon\.ico$|manifest\.json$|sw\.js$|\.htaccess$)~',$name)) continue;
                if ($name==='.htaccess' || strpos($name,'application/logs/')===0 || strpos($name,'application/cache/')===0) continue;
                // Uploaded assets may contain executable files: ship placeholders only.
                if (strpos($name,'uploads/')===0 && !in_array(basename($name),array('index.html','.htaccess'),true)) continue;
                if (substr($name,-1)==='/') { if (!is_dir($destination.'/'.$name)) mkdir($destination.'/'.$name,0755,true); continue; }
                $parent=dirname($destination.'/'.$name); if (!is_dir($parent)) mkdir($parent,0755,true);
                $content=$zip->getFromIndex($i);
                if ($name==='index.php' && is_string($content)) $content=preg_replace('/^<\?php/','<?php chdir(__DIR__);',$content,1);
                if ($content===false || file_put_contents($destination.'/'.$name,$content)===false) throw new RuntimeException('Cannot extract demo runtime.');
            }
        } finally { $zip->close(); }
        foreach (array('index.php','application/libraries/Demo_environment.php','application/libraries/Demo_workspace_registry.php','application/libraries/Demo_workspace_provisioner.php','application/libraries/Demo_runtime_builder.php','application/libraries/Demo_database_refresh.php','application/config/migrations.php','application/libraries/Demo_fixture_sql.php','application/libraries/Demo_workspace_urls.php','application/hooks/Demo_workspace_guard.php','application/controllers/Demo_workspaces.php','application/controllers/Demo_assets.php','application/core/MY_Output.php','application/libraries/MY_Email.php','theme/js/demo_workspace_storage.js') as $required) if (!is_file($destination.'/'.$required)) throw new RuntimeException('Runtime is missing the demo isolation code.');
        if (strpos(file_get_contents($destination.'/application/config/hooks.php'),'Demo_workspace_guard')===false) throw new RuntimeException('Runtime does not register the demo request guard.');
        $prefix=$this->settings['database_prefix'] ?? $this->settings['cpanel']['user'].'_';
        if (!preg_match('/^[a-zA-Z0-9_]*$/D',$prefix)) throw new RuntimeException('Invalid cPanel account prefix.');
        $database=$prefix.'mpd_'.substr($id,0,20);
        $userLimit=(int)($this->settings['mysql_username_limit'] ?? 16);
        if ($userLimit>32 || $userLimit-strlen($prefix)-1<4) throw new RuntimeException('Configure a supported cPanel MySQL username limit.');
        $username=$prefix.'d'.substr($id,0,$userLimit-strlen($prefix)-1);
        $password=bin2hex(random_bytes(24));
        // Existing resources are errors, not candidates for resetting.
        $this->cpanel('create_database',array('name'=>$database));
        $this->created['database']=$database;
        $this->cpanel('create_user',array('name'=>$username,'password'=>$password));
        $this->created['user']=$username;
        $this->cpanel('set_privileges_on_database',array('user'=>$username,'database'=>$database,'privileges'=>'ALL PRIVILEGES'));
        $db=$this->connect($database,$username,$password);
        try {
            if ($this->query($db,'SHOW TABLES')->num_rows!==0) throw new RuntimeException('Refusing to import into a nonempty database.');
            $sql=file_get_contents($sqlPath);
            if ($sql===false) throw new RuntimeException('Cannot read demo fixture.');
            require_once APPPATH.'libraries/Demo_fixture_sql.php';
            $sql=Demo_fixture_sql::compatible($sql);
            foreach(Demo_fixture_sql::statements($sql) as $statement) $this->query($db,$statement);
            require_once APPPATH.'libraries/Demo_database_refresh.php';
            Demo_database_refresh::dates($db,$fixture);
            Demo_database_refresh::references($db,$installerSql,$destination);
            Demo_database_refresh::schema($db,$destination,$this->settings['runtime']['version']);
            $storeId=(int)($fixture['store_id'] ?? 0); $userId=(int)($fixture['partner_user_id'] ?? 0);
            if ($storeId<2 || $userId<3) throw new RuntimeException('Invalid fixture identity.');
            $store=$this->query($db,'SELECT industry_type FROM db_store WHERE id='.$storeId)->fetch_assoc();
            if (!$store || $store['industry_type']!==$industry) throw new RuntimeException('Fixture industry does not match the selection.');
            $user=$this->query($db,'SELECT u.id,u.store_id,r.role_name FROM db_users u JOIN db_roles r ON r.id=u.role_id WHERE u.id='.$userId)->fetch_assoc();
            if (!$user || (int)$user['store_id']!==$storeId || strtoupper(trim($user['role_name']))!=='PARTNER') throw new RuntimeException('Fixture lacks an isolated Partner account.');
            // Imported administrator/default passwords must never become usable.
            $hash=$db->real_escape_string(password_hash(bin2hex(random_bytes(32)),PASSWORD_BCRYPT));
            $this->query($db,"UPDATE db_users SET status=0,password='".$hash."'");
            $this->query($db,'UPDATE db_users SET status=1 WHERE id='.$userId);
            // Fictional snapshots still cannot carry provider credentials into a run.
            $tables=$this->query($db,'SHOW TABLES');
            while ($table=$tables->fetch_row()) {
                $name=$table[0]; if (!preg_match('/^[a-zA-Z0-9_]+$/D',$name)) throw new RuntimeException('Unsafe fixture table name.');
                $fields=$this->query($db,'SHOW COLUMNS FROM `'.$name.'`');
                while ($field=$fields->fetch_assoc()) {
                    $column=$field['Field'];
                    if (preg_match('/(?:api_key|secret_key|private_key|access_token|smtp_password|smtp_pass|client_secret|merchant_key|authorization_key)/i',$column)) $this->query($db,'UPDATE `'.$name.'` SET `'.$column."`=''");
                    if ($name==='db_storefront_settings' && preg_match('/^allow_(?:paystack|monnify|stripe|nomba|payaza|online_payment)$/D',$column)) $this->query($db,'UPDATE `'.$name.'` SET `'.$column.'`=0');
                }
            }
            $this->query($db,"CREATE TABLE db_demo_workspace_identity (id varchar(32) PRIMARY KEY,industry varchar(80) NOT NULL)");
            $this->query($db,"INSERT INTO db_demo_workspace_identity VALUES ('".$id."','".$db->real_escape_string($industry)."')");
            $this->query($db,"UPDATE db_sitesettings SET auto_update_enabled=0");
        } finally { $db->close(); }
        $base='https://demo.martpoint.com.ng/demo-runs/'.$id.'/';
        $overrides=array('base_url'=>$base,'enable_hooks'=>true,'encryption_key'=>bin2hex(random_bytes(32)),'cookie_path'=>'/demo-runs/'.$id.'/','cookie_domain'=>'','cookie_secure'=>true,'sess_cookie_name'=>'mpd_'.$id,'sess_driver'=>'files','sess_save_path'=>$destination.'/application/sessions','csrf_cookie_name'=>'mpd_csrf_'.$id,'csrf_regenerate'=>true,'cron_secret_key'=>bin2hex(random_bytes(32)),'demo_workspace_enabled'=>true,'demo_installation_domain'=>'demo.martpoint.com.ng','demo_private_config'=>$this->settings['private_config_path'],'demo_workspace_id'=>$id,'demo_workspace_store_id'=>$storeId,'demo_workspace_partner_id'=>$userId,'demo_workspace_database'=>$database);
        $configTemplate=str_replace('%ENCRYPTION_KEY%',bin2hex(random_bytes(32)),$configTemplate);
        foreach ($overrides as $key=>$value) $configTemplate.="\n\$config[".var_export($key,true)."] = ".var_export($value,true).";\n";
        $params=array('dsn'=>'','hostname'=>$this->settings['mysql_host'] ?? 'localhost','port'=>(int)($this->settings['mysql_port'] ?? 3306),'username'=>$username,'password'=>$password,'database'=>$database,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'cache_on'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_general_ci','stricton'=>false,'save_queries'=>false);
        $dbConfig="<?php\ndefined('BASEPATH') OR exit('No direct script access allowed');\n\$active_group='default';\n\$query_builder=true;\n\$db['default']=".var_export($params,true).";\n";
        foreach (array('application/logs','application/cache','application/sessions') as $dir) { if (!is_dir($destination.'/'.$dir)) mkdir($destination.'/'.$dir,0700,true); file_put_contents($destination.'/'.$dir.'/.htaccess',"Require all denied\n"); }
        foreach (array('config.php'=>$configTemplate,'database.php'=>$dbConfig,'installed.lock'=>'Disposable demo '.$id) as $file=>$body) {
            if (file_put_contents($destination.'/application/config/'.$file,$body)===false) throw new RuntimeException('Cannot write demo configuration.');
            chmod($destination.'/application/config/'.$file,0600);
        }
        // No shared offline caches or root-scoped service worker in a mounted demo.
        file_put_contents($destination.'/sw.js',"self.addEventListener('activate',function(e){e.waitUntil(self.registration.unregister());});\n");
        // Registry activation and the request guard still block access until handoff.
        $assetRules="RewriteEngine On\nRewriteRule ^((?:theme|assets)/.*\\.js)$ index.php/demo_assets/script/\$1 [L,QSA]\n";
        if (file_put_contents($destination.'/.htaccess',$assetRules.$htaccess)===false) throw new RuntimeException('Cannot activate demo routing.');
        return array('url'=>$base,'database'=>$database,'database_user'=>$username,'partner_user_id'=>$userId,'store_id'=>$storeId,'runtime_version'=>$this->settings['runtime']['version']);
    }
    public function cleanup(array $run, Demo_workspace_registry $registry) {
        $id=$run['id'] ?? '';
        if (!preg_match('/^[a-f0-9]{32}$/D',$id)) throw new RuntimeException('Invalid cleanup identity.');
        $registry->cleanup_progress($id,array());
        $run=$registry->read($id);
        $prefix=$this->settings['database_prefix'] ?? $this->settings['cpanel']['user'].'_';
        $expectedDatabase=$prefix.'mpd_'.substr($id,0,20);
        $expectedUser=$prefix.'d'.substr($id,0,(int)($this->settings['mysql_username_limit'] ?? 16)-strlen($prefix)-1);
        if (($run['database'] ?? '')!==$expectedDatabase || ($run['database_user'] ?? '')!==$expectedUser) throw new RuntimeException('Cleanup resource identity mismatch.');
        $root=realpath($this->settings['document_root']);$directory=$root.'/demo-runs/'.$id;
        if (!$root || is_link($directory)) throw new RuntimeException('Cleanup directory identity mismatch.');
        if (!is_dir($directory) && !empty($run['database_deleted']) && !empty($run['user_deleted'])) { $registry->cleanup_progress($id,array('files_deleted'=>true,'complete'=>true)); return; }
        if (!is_dir($directory) || realpath($directory)!==$directory) throw new RuntimeException('Cleanup directory identity mismatch.');
        if (empty($run['database_deleted'])) {
            $file=$directory.'/application/config/database.php';
            $params=(static function($file){$db=array();include $file;return $db['default'] ?? array();})($file);
            if (($params['database'] ?? '')!==$expectedDatabase || ($params['username'] ?? '')!==$expectedUser) throw new RuntimeException('Cleanup database configuration mismatch.');
            $db=$this->connect($expectedDatabase,$expectedUser,$params['password']);
            try { $identity=$this->query($db,'SELECT id FROM db_demo_workspace_identity')->fetch_assoc(); if (!$identity || $identity['id']!==$id) throw new RuntimeException('Cleanup database marker mismatch.'); }
            finally { $db->close(); }
            $this->cpanel('delete_database',array('name'=>$expectedDatabase));
            $registry->cleanup_progress($id,array('database_deleted'=>true));
        }
        if (empty($run['user_deleted'])) {
            $this->cpanel('delete_user',array('name'=>$expectedUser));
            $registry->cleanup_progress($id,array('user_deleted'=>true));
        }
        $this->removeDirectory($directory);
        $registry->cleanup_progress($id,array('files_deleted'=>true,'complete'=>true));
    }
    private function removeDirectory($path) {
        if (is_dir($path) && !is_link($path)) {
            foreach(scandir($path) as $entry) if ($entry!=='.' && $entry!=='..') $this->removeDirectory($path.'/'.$entry);
            if (!rmdir($path)) throw new RuntimeException('Could not finish demo file cleanup.');
        } elseif (!unlink($path)) throw new RuntimeException('Could not finish demo file cleanup.');
    }
}
