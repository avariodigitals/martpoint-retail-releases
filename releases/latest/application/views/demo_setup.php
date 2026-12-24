<section style="max-width:760px;margin:24px auto;padding:20px">
<?php if(empty($demo_mobile)): ?><div><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint',ENT_QUOTES,'UTF-8'); ?></div><h1>Demo setup</h1><?php endif; ?>
<p>This page prepares only <strong>demo.martpoint.com.ng</strong>. Complete it once. After that, continue using your normal Central releases.</p>
<?php if(!empty($setup_error)): ?><p role="alert"><?= htmlspecialchars($setup_error,ENT_QUOTES,'UTF-8'); ?></p><?php else: ?>
<?php if(!empty($demo_enabled)): ?><p role="status">Demo workspaces are enabled. Saved hosting access and starter data can be reused.</p><?php endif; ?>
<h2>1. Check hosting and save</h2>
<p>Use the hosting account that owns this demo. The server hostname is the name used for cPanel, without https:// or a port. Enter the API token here; it is stored privately on this server.</p>
<form id="demo-setup-form" action="<?= base_url('demo_setup/save'); ?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
<p><label>cPanel server hostname<br><input name="hosting_host" required autocomplete="off" value="<?= htmlspecialchars($hosting['host'] ?? '',ENT_QUOTES,'UTF-8'); ?>" placeholder="server.yourhost.com"></label></p>
<p><label>cPanel account name<br><input name="hosting_user" required autocomplete="off" value="<?= htmlspecialchars($hosting['user'] ?? '',ENT_QUOTES,'UTF-8'); ?>"></label></p>
<p><label>cPanel API token<?= !empty($token_saved)?' (leave blank to keep the saved token)':''; ?><br><input name="hosting_token" type="password" autocomplete="new-password" <?= empty($token_saved)?'required':''; ?>></label></p>
<p><label>Demo starter ZIP<?= !empty($token_saved)?' (leave empty to keep the saved starter data)':''; ?><br><input name="starter" type="file" accept=".zip,application/zip" <?= empty($token_saved)?'required':''; ?>></label></p>
<button type="submit">Check and save</button><p id="demo-setup-status" role="status" aria-live="polite"></p>
</form>
<h2>2. Enable this demo</h2>
<p>Enable after the checks pass. The existing demo becomes the launcher. Each presentation gets its own sample data and workspace.</p>
<form id="demo-enable-form" action="<?= base_url('demo_setup/enable'); ?>" method="post">
<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
<button type="submit" <?= empty($setup_ready)?'disabled':''; ?>><?= !empty($demo_enabled)?'Open enabled demo':'Enable demo workspaces'; ?></button>
</form>
<?php endif; ?>
</section>
<style>#demo-setup-form input{max-width:100%;width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:6px}#demo-setup-form button,#demo-enable-form button{padding:12px 20px;border-radius:8px;border:0;background:#155e50;color:white;font:inherit}button:disabled{opacity:.5}</style>
<script>
(function(){
var mode=matchMedia('(max-width:768px), (max-width:1024px) and (orientation:portrait)'),busy=false;
function applyMode(){if(busy)return;if(mode.matches!==<?= !empty($demo_mobile)?'true':'false'; ?>){var url=new URL(location.href);url.searchParams.set('mobile',mode.matches?'1':'0');location.replace(url.href);}}
if(mode.addEventListener)mode.addEventListener('change',applyMode);else mode.addListener(applyMode);applyMode();
var form=document.getElementById('demo-setup-form');if(!form)return;
form.addEventListener('submit',async function(event){
event.preventDefault();busy=true;var button=form.querySelector('button'),status=document.getElementById('demo-setup-status');button.disabled=true;document.querySelector('#demo-enable-form button').disabled=true;status.textContent='Checking hosting and preparing the demo. Please keep this page open…';
try{var response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}),result=await response.json();
if(result.csrf_hash)Array.from(document.getElementsByName(form.querySelector('input[type="hidden"]').name)).forEach(function(input){input.value=result.csrf_hash;});
status.textContent=result.message||'The check could not finish. Reload this page before trying again.';
if(response.ok&&result.status==='success'){form.elements.hosting_token.value='';document.querySelector('#demo-enable-form button').disabled=false;}
}catch(error){status.textContent='The connection was interrupted. Reload this page to check whether setup completed.';}
busy=false;button.disabled=false;applyMode();
});
})();
</script>
