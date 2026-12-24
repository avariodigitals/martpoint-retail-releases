<?php $labels=mp_get_business_types(); $selected=(string)$this->input->get('industry',true); ?>
<section class="demo-launcher" style="max-width:760px;margin:24px auto;padding:20px">
  <?php if(empty($demo_mobile)): ?><div><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint',ENT_QUOTES,'UTF-8'); ?></div><h1>Demo workspaces</h1><?php endif; ?>
  <p>Choose an industry to start a fresh demonstration. Your current demo stays available until the new one opens.</p>
  <?php if($selected!=='' && !in_array($selected,$demo_industries,true)): ?><p role="status">A demo for <?= htmlspecialchars($labels[$selected] ?? ucwords(str_replace('_',' ',$selected)),ENT_QUOTES,'UTF-8'); ?> is currently unavailable. Choose one of the available industries below.</p><?php endif; ?>
  <form id="demo-workspace-form" action="<?= base_url('demo_workspaces/start'); ?>" method="post">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <input type="hidden" name="generation" value="<?= htmlspecialchars($demo_generation,ENT_QUOTES,'UTF-8'); ?>">
    <input type="hidden" name="lineage" value="<?= htmlspecialchars($demo_lineage,ENT_QUOTES,'UTF-8'); ?>">
    <fieldset style="max-height:360px;overflow-y:auto;border:1px solid #ddd;padding:16px"><legend>Available industries</legend>
      <?php foreach ($demo_industries as $industry): ?>
      <label style="display:block;padding:12px;border-bottom:1px solid #eee"><input type="radio" name="industry" required value="<?= htmlspecialchars($industry,ENT_QUOTES,'UTF-8'); ?>" <?= $selected===$industry ? 'checked' : ''; ?>> <?= htmlspecialchars($labels[$industry] ?? ucwords(str_replace('_',' ',$industry)),ENT_QUOTES,'UTF-8'); ?></label>
      <?php endforeach; ?>
      <?php if (!$demo_industries): ?><p>No validated industry demos are available yet. Contact the demo operator.</p><?php endif; ?>
    </fieldset>
    <p>Starting a fresh demo replaces your current demo. Other partners’ demonstrations continue independently.</p>
    <button type="submit" <?= !$demo_industries ? 'disabled' : ''; ?> style="padding:12px 20px">Start fresh demo</button>
    <p id="demo-workspace-status" role="status" aria-live="polite"></p>
  </form>
  <?php if ($this->config->item('demo_workspace_id')): ?>
  <form action="<?= base_url('demo_workspaces/finish'); ?>" method="post">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <button type="submit" style="padding:12px 20px">Finish this demo</button>
  </form>
  <?php endif; ?>
</section>
<script>
(function(){
  var mode=matchMedia('(max-width:768px), (max-width:1024px) and (orientation:portrait)'),preparing=false;
  function applyMode(){if(preparing)return;var mobile=mode.matches;if(mobile!==<?= !empty($demo_mobile)?'true':'false'; ?>){var url=new URL(location.href);url.searchParams.set('mobile',mobile?'1':'0');location.replace(url.href);}}
  if(mode.addEventListener)mode.addEventListener('change',applyMode);else mode.addListener(applyMode);
  applyMode();
  var form=document.getElementById('demo-workspace-form'),status=document.getElementById('demo-workspace-status'),button=form.querySelector('button');
  form.addEventListener('submit',async function(event){
    event.preventDefault();preparing=true;button.disabled=true;status.textContent='Preparing your demo. This may take a minute…';
    try {
      var response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}),result=await response.json();
      if(result.csrf_hash){var csrfName=form.querySelector('input[type="hidden"]').name;Array.from(document.getElementsByName(csrfName)).forEach(function(input){input.value=result.csrf_hash;});}
      if(response.ok&&result.status==='success'&&result.redirect){location.assign(result.redirect);return;}
      status.textContent=result.message||'The demo could not be prepared. Your current demo is still available.';
    }catch(error){status.textContent='The connection was interrupted. Open the demo launcher to check the current run before trying again.';}
    preparing=false;button.disabled=false;applyMode();
  });
})();
</script>
