<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Private state outside the web root; a generation is never recycled. */
class Demo_workspace_registry {
    private $directory;
    public function __construct($directory) {
        $this->directory = realpath($directory);
        $root = realpath(FCPATH);
        if (!$this->directory || !$root || strpos($this->directory.'/', $root.'/') === 0 || is_link($directory)) {
            throw new RuntimeException('Workspace registry must be outside the document root.');
        }
    }
    private function locked(callable $fn) {
        $handle = fopen($this->directory.'/workspaces.lock', 'c');
        if (!$handle || !flock($handle, LOCK_EX)) throw new RuntimeException('Demo registry is busy.');
        @chmod($this->directory.'/workspaces.lock', 0600);
        try {
            $file = $this->directory.'/workspaces.json';
            $state = is_file($file) ? json_decode(file_get_contents($file), true) : array('runs'=>array(), 'active'=>array());
            if (!is_array($state) || !isset($state['runs'], $state['active'])) throw new RuntimeException('Invalid demo registry.');
            $result = $fn($state);
            $temp = tempnam($this->directory, 'state-');
            if (!$temp) throw new RuntimeException('Cannot write demo registry.');
            try {
                if (file_put_contents($temp, json_encode($state, JSON_THROW_ON_ERROR)) === false || !chmod($temp,0600) || !rename($temp,$file)) throw new RuntimeException('Cannot save demo registry.');
            } finally { if (is_file($temp)) unlink($temp); }
            return $result;
        } finally { flock($handle, LOCK_UN); fclose($handle); }
    }
    public function reserve($owner, $industry, $expected, $maximum = 20) {
        return $this->locked(function (&$state) use ($owner,$industry,$expected,$maximum) {
            if (!preg_match('/^[a-f0-9]{64}$/D', $owner)) throw new RuntimeException('Invalid workspace owner.');
            if (($state['active'][$owner] ?? '') !== $expected) throw new RuntimeException('This demo changed in another window. Open the current demo before switching.');
            self::expireStale($state);
            foreach ($state['runs'] as $pendingId=>$run) if ($run['owner'] === $owner && in_array($run['status'],array('building','ready'),true)) {
                if ($run['status']==='ready' && $run['expires']<time()) {
                    $state['runs'][$pendingId]['status']='retired';$state['runs'][$pendingId]['retired_at']=time();continue;
                }
                if ($run['status']==='ready' && $run['industry']===$industry) return $run;
                throw new RuntimeException('A demo is already being prepared. Retry the same industry to recover its invitation.');
            }
            // No automatic reclamation: never erase an ongoing demonstration.
            // A failed build whose leftovers were removed holds nothing, so it is not counted.
            $allocated=array_filter($state['runs'],function($run){return $run['status']!=='deleted' && !($run['status']==='failed' && !empty($run['resources_released']));});
            if (count($allocated) >= $maximum) throw new RuntimeException('Demo capacity reached. Ask the operator to add capacity or retire completed runs.');
            $id = bin2hex(random_bytes(16));
            $state['runs'][$id] = array('id'=>$id,'owner'=>$owner,'industry'=>$industry,'previous'=>$expected,'status'=>'building','created'=>time());
            return $state['runs'][$id];
        });
    }
    public function ready($id, array $details) {
        if (array_diff(array_keys($details),array('url','database','database_user','partner_user_id','store_id','runtime_version'))) throw new RuntimeException('Invalid demo resource metadata.');
        return $this->locked(function (&$state) use ($id,$details) {
            $run = $state['runs'][$id] ?? null;
            if (!$run || !in_array($run['status'],array('building','ready'),true)) throw new RuntimeException('Invalid demo build.');
            $ticket = bin2hex(random_bytes(32));
            // Resource details contain identifiers only; credentials stay in local config.
            $state['runs'][$id] = array_merge($run,$details,array('status'=>'ready','ticket_hash'=>hash('sha256',$ticket),'expires'=>time()+300));
            return $ticket;
        });
    }
    /** Record a failed build and the user-safe reason the launcher shows. */
    /** $released: the build already removed everything it created, so it frees its capacity. */
    public function fail($id, $reason = '', $released = false) {
        $this->locked(function (&$state) use ($id,$reason,$released) {
            if (isset($state['runs'][$id]) && $state['runs'][$id]['status'] === 'building') {
                $state['runs'][$id]['status']='failed';
                $state['runs'][$id]['failed_at']=time();
                if ($released===true) $state['runs'][$id]['resources_released']=true;
                if ($reason!=='') $state['runs'][$id]['error']=substr(preg_replace('/[\r\n\t]+/',' ',(string)$reason),0,300);
            }
        });
    }
    /**
     * A build runs after the launcher's request has been answered. If the
     * host ends PHP before it finishes, nothing marks it failed, and the
     * owner would wait on a 'building' run forever. Past this age it is
     * reported as failed; its resources stay quarantined for the operator.
     */
    const BUILD_STALE_SECONDS = 900;
    private static function expireStale(array &$state) {
        foreach ($state['runs'] as $id=>$run) {
            if (($run['status'] ?? '')==='building' && (int)($run['created'] ?? 0) < time()-self::BUILD_STALE_SECONDS) {
                $state['runs'][$id]['status']='failed';
                $state['runs'][$id]['failed_at']=time();
                $state['runs'][$id]['error']='Preparation stopped before it finished (the server ended it). Start the demo again; if it repeats, contact the demo operator.';
            }
        }
    }
    /**
     * The owner's latest run of this industry, for the launcher to poll while
     * it is prepared: building, ready, failed — or null if none was reserved.
     * An expired ready run is retired, exactly as reserve() does.
     */
    public function poll($owner, $industry) {
        return $this->locked(function (&$state) use ($owner,$industry) {
            if (!preg_match('/^[a-f0-9]{64}$/D', $owner)) throw new RuntimeException('Invalid workspace owner.');
            self::expireStale($state);
            $latest=null;
            foreach ($state['runs'] as $id=>$run) {
                if ($run['owner']!==$owner || $run['industry']!==$industry || !in_array($run['status'],array('building','ready','failed'),true)) continue;
                if ($latest===null || (int)$run['created']>=(int)$latest['created']) $latest=$run;
            }
            if ($latest && $latest['status']==='ready' && $latest['expires']<time()) {
                $state['runs'][$latest['id']]['status']='retired';$state['runs'][$latest['id']]['retired_at']=time();
                return null;
            }
            return $latest;
        });
    }
    public function activate($id, $ticket, callable $beforeCommit = null) {
        return $this->locked(function (&$state) use ($id,$ticket,$beforeCommit) {
            $run = $state['runs'][$id] ?? null;
            if (!$run || $run['status'] !== 'ready' || $run['expires'] < time() || !hash_equals($run['ticket_hash'],hash('sha256',$ticket))) throw new RuntimeException('This demo invitation has expired or was already used.');
            $owner = $run['owner'];
            if (($state['active'][$owner] ?? '') !== $run['previous']) throw new RuntimeException('This demo was replaced in another window.');
            // Hold the invitation lock while saving the isolated login. A failed
            // session write must leave the previous generation usable.
            if ($beforeCommit) $beforeCommit($run);
            if ($run['previous'] !== '') { $state['runs'][$run['previous']]['status']='retired'; $state['runs'][$run['previous']]['retired_at']=time(); }
            unset($state['runs'][$id]['ticket_hash']);
            $state['runs'][$id]['status']='active';
            $state['active'][$owner]=$id;
            return $state['runs'][$id];
        });
    }
    public function invitation($id,$ticket) {
        $run=$this->read($id);
        if(!$run || $run['status']!=='ready' || $run['expires']<time() || !hash_equals($run['ticket_hash'],hash('sha256',$ticket)))throw new RuntimeException('This demo invitation has expired or was already used.');
        return $run;
    }
    public function read($id) {
        return $this->locked(function (&$state) use ($id) { return $state['runs'][$id] ?? null; });
    }
    public function active($owner) {
        return $this->locked(function (&$state) use ($owner) { return $state['active'][$owner] ?? ''; });
    }
    public function finish($owner,$id) {
        $this->locked(function (&$state) use ($owner,$id) {
            if (($state['active'][$owner] ?? '')!==$id || $id==='') throw new RuntimeException('This demo has already changed.');
            $state['runs'][$id]['status']='retired';$state['runs'][$id]['retired_at']=time();unset($state['active'][$owner]);
        });
    }
    /** Failed builds still holding resources (for example stopped by the host), an hour after failing. */
    public function failed_release_candidates($now) {
        return $this->locked(function (&$state) use ($now) {
            self::expireStale($state);
            return array_values(array_filter($state['runs'],function($run)use($now,$state){return $run['status']==='failed' && empty($run['resources_released']) && (int)($run['failed_at'] ?? $now)<=$now-3600 && !in_array($run['id'],$state['active'],true);}));
        });
    }
    public function mark_released($id) {
        $this->locked(function (&$state) use ($id) {
            $run=$state['runs'][$id] ?? null;
            if (!$run || $run['status']!=='failed' || in_array($id,$state['active'],true)) throw new RuntimeException('Only failed demo builds can be released.');
            $state['runs'][$id]['resources_released']=true;$state['runs'][$id]['released_at']=time();
        });
    }
    public function cleanup_candidates($now) {
        return $this->locked(function (&$state) use ($now) {
            return array_values(array_filter($state['runs'],function($run)use($now){return $run['status']==='deleting' || ($run['status']==='retired' && ($run['retired_at'] ?? $now)<=$now-3600); }));
        });
    }
    public function cleanup_progress($id,array $flags) {
        $this->locked(function (&$state) use ($id,$flags) {
            $run=$state['runs'][$id] ?? null;
            if (!$run || !in_array($run['status'],array('retired','deleting'),true) || in_array($id,$state['active'],true)) throw new RuntimeException('Cannot clean an active demonstration.');
            if ($run['status']==='retired' && ($run['retired_at'] ?? time())>time()-3600) throw new RuntimeException('Demo cleanup grace period has not elapsed.');
            if (array_diff(array_keys($flags),array('database_deleted','user_deleted','files_deleted','complete'))) throw new RuntimeException('Invalid cleanup state.');
            foreach($flags as$value)if($value!==true)throw new RuntimeException('Cleanup flags must record successful operations.');
            $state['runs'][$id]=array_merge($run,$flags,array('status'=>!empty($flags['complete'])?'deleted':'deleting'));
        });
    }
}
