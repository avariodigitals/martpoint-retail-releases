<?php
$labels=mp_get_business_types();
$selected=(string)$this->input->get('industry',true);
$labelFor=function($industry)use($labels){return $labels[$industry]??ucwords(str_replace('_',' ',$industry));};
?>
<main class="demo-workspaces-page">
  <section class="demo-workspaces-intro">
    <span class="demo-eyebrow">Partner demo centre</span>
    <h1>Choose a demo workspace</h1>
    <p>Pick an industry to open a fresh, ready-to-use MartPoint demo. Each presentation has its own sample data.</p>
  </section>
  <?php if($selected!==''&&!in_array($selected,$demo_industries,true)): ?>
    <div class="demo-notice" role="status">The <?= htmlspecialchars($labelFor($selected),ENT_QUOTES,'UTF-8'); ?> demo is unavailable right now. Choose an available industry below.</div>
  <?php endif; ?>
  <form id="demo-workspace-form" action="<?= base_url('demo_workspaces/start'); ?>" method="post">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <input type="hidden" name="generation" value="<?= htmlspecialchars($demo_generation,ENT_QUOTES,'UTF-8'); ?>">
    <input type="hidden" name="lineage" value="<?= htmlspecialchars($demo_lineage,ENT_QUOTES,'UTF-8'); ?>">
    <div class="demo-section-heading"><div><h2>Available industries</h2><p>Select one to continue.</p></div><span><?= count($demo_industries); ?> available</span></div>
    <?php if($demo_industries): ?>
    <fieldset class="demo-industry-grid" aria-label="Available industries">
      <?php foreach($demo_industries as$industry): $label=$labelFor($industry); ?>
      <label class="demo-industry-card <?= $selected===$industry?'is-selected':''; ?>">
        <input type="radio" name="industry" required value="<?= htmlspecialchars($industry,ENT_QUOTES,'UTF-8'); ?>" <?= $selected===$industry?'checked':''; ?>>
        <span class="demo-industry-copy"><strong><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8'); ?></strong><small>Fresh sample business and catalogue</small></span>
        <span class="demo-card-check" aria-hidden="true">✓</span>
      </label>
      <?php endforeach; ?>
    </fieldset>
    <?php else: ?><div class="demo-empty">No industry demos are ready yet. Contact the demo operator.</div><?php endif; ?>
    <div class="demo-action-panel">
      <div><strong>Your current demo stays open</strong><p>The new workspace opens only after it is prepared. Other partners’ demos are separate.</p></div>
      <button class="demo-start-button" type="submit" <?= !$demo_industries?'disabled':''; ?>><span>Start selected demo</span><span aria-hidden="true">→</span></button>
    </div>
    <div id="demo-workspace-status" class="demo-status" role="status" aria-live="polite"></div>
  </form>
  <?php if($this->config->item('demo_workspace_id')): ?>
  <form class="demo-finish-form" action="<?= base_url('demo_workspaces/finish'); ?>" method="post">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <button type="submit">Finish this presentation</button>
  </form>
  <?php endif; ?>
</main>
<style>
.demo-workspaces-page{max-width:1120px;margin:30px auto;padding:0 28px 36px;color:#18212f}.demo-workspaces-intro{margin:0 0 30px}.demo-eyebrow{display:inline-block;color:#176b5b;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}.demo-workspaces-intro h1{font-size:clamp(30px,3vw,42px);line-height:1.15;margin:9px 0 10px;color:#17212b}.demo-workspaces-intro p,.demo-section-heading p,.demo-action-panel p{color:#61707e;margin:0;line-height:1.55}.demo-section-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}.demo-section-heading h2{font-size:21px;margin:0 0 4px}.demo-section-heading>span{font-size:13px;color:#52616d;background:#eef3f2;padding:7px 11px;border-radius:20px}.demo-industry-grid{border:0;margin:0;padding:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.demo-industry-card{position:relative;display:flex;align-items:center;gap:12px;min-height:82px;padding:16px;border:1px solid #dce4e5;border-radius:11px;background:#fff;cursor:pointer;transition:border-color .15s,box-shadow .15s,background .15s}.demo-industry-card:hover{border-color:#6ea99e;box-shadow:0 3px 12px #173e3512}.demo-industry-card.is-selected{border:2px solid #17806d;background:#f1faf7;padding:15px}.demo-industry-card input{width:18px;height:18px;accent-color:#177b69;flex:none}.demo-industry-copy{display:flex;flex-direction:column;gap:5px}.demo-industry-copy strong{font-size:15px;color:#1f2b35}.demo-industry-copy small{font-size:12px;color:#71808c}.demo-card-check{display:none;margin-left:auto;color:#177b69;font-weight:800}.demo-industry-card.is-selected .demo-card-check{display:block}.demo-action-panel{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-top:22px;padding:20px;background:#f3f6f5;border:1px solid #e1e8e6;border-radius:12px}.demo-action-panel strong{font-size:15px}.demo-action-panel p{font-size:13px;margin-top:5px}.demo-start-button{display:flex;align-items:center;gap:20px;justify-content:center;min-width:210px;padding:13px 17px;border:0;border-radius:8px;background:#146c5c;color:#fff;font-size:15px;font-weight:700;cursor:pointer}.demo-start-button:hover{background:#0e584b}.demo-start-button:disabled{opacity:.55;cursor:not-allowed}.demo-status{display:none;margin-top:14px;padding:13px 15px;border-radius:8px;line-height:1.5}.demo-status.is-visible{display:block}.demo-status.is-loading{background:#edf5ff;color:#174b7a}.demo-status.is-error{background:#fff2ed;color:#873416}.demo-status.is-success{background:#edf8f1;color:#1e6338}.demo-notice,.demo-empty{padding:14px 16px;border-radius:9px;background:#fff7e5;color:#624b13;margin:0 0 18px}.demo-empty{background:#f4f6f7;color:#53616b}.demo-finish-form{margin-top:18px}.demo-finish-form button{border:1px solid #cbd5d8;border-radius:7px;padding:10px 14px;background:#fff;color:#34434c;cursor:pointer}@media(max-width:900px){.demo-industry-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.demo-workspaces-page{margin:14px auto;padding:0 16px 26px}.demo-workspaces-intro{margin-bottom:22px}.demo-industry-grid{grid-template-columns:1fr;gap:9px}.demo-industry-card{min-height:72px}.demo-action-panel{align-items:stretch;flex-direction:column}.demo-start-button{width:100%}.demo-section-heading h2{font-size:19px}}
</style>
<script>
(function(){
var mode=matchMedia('(max-width:768px), (max-width:1024px) and (orientation:portrait)'),preparing=false;
function applyMode(){if(preparing)return;var mobile=mode.matches;if(mobile!==<?= !empty($demo_mobile)?'true':'false'; ?>){var url=new URL(location.href);url.searchParams.set('mobile',mobile?'1':'0');location.replace(url.href);}}
if(mode.addEventListener)mode.addEventListener('change',applyMode);else mode.addListener(applyMode);applyMode();
var form=document.getElementById('demo-workspace-form'),status=document.getElementById('demo-workspace-status'),button=form.querySelector('button[type="submit"]');
form.querySelectorAll('input[name="industry"]').forEach(function(input){input.addEventListener('change',function(){form.querySelectorAll('.demo-industry-card').forEach(function(card){card.classList.toggle('is-selected',card.contains(input)&&input.checked);});});});
var statusUrl=<?= json_encode(base_url('demo_workspaces/status')); ?>;
function show(kind,text){status.className='demo-status is-visible is-'+kind;status.textContent=text;}
function finish(){preparing=false;button.disabled=false;applyMode();}
// A non-JSON body (a host 502/504 page, a login redirect) is reported with its
// HTTP status instead of being mistaken for a dropped connection.
async function readJson(response){var text=await response.text();try{return JSON.parse(text);}catch(e){var err=new Error('HTTP '+response.status);err.http=response.status;throw err;}}
form.addEventListener('submit',async function(event){
event.preventDefault();preparing=true;button.disabled=true;
var picked=form.querySelector('input[name="industry"]:checked'),label=picked?.closest('label').querySelector('strong').textContent||'your demo',industry=picked?picked.value:'';
var lineage=form.querySelector('input[name="lineage"]').value,started=Date.now();
show('loading','Preparing '+label+'. This can take a few minutes. Keep this page open.');
function done(result){
if(result.status==='success'&&result.redirect){show('success','Your demo is ready. Opening it now…');location.assign(result.redirect);return true;}
return false;}
// The workspace is prepared on the server after the first reply, so a lost
// reply or a host timeout is not a failure: keep asking with the SAME form
// (lineage), which recovers the same build instead of starting another.
async function poll(misses){
if(Date.now()-started>20*60*1000){show('error','Preparation is taking longer than expected. Your current demo is still available. Reload this page to check, or contact the demo operator.');finish();return;}
var result,response;
try{response=await fetch(statusUrl+'?lineage='+encodeURIComponent(lineage)+'&industry='+encodeURIComponent(industry),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},cache:'no-store'});result=await readJson(response);}
catch(error){if(misses<15){setTimeout(function(){poll(misses+1);},5000);return;}show('error','The connection to the demo server keeps dropping ('+(error.message||'network error')+'). Your current demo is still available. Reload this page to check whether it finished.');finish();return;}
if(done(result))return;
if(result.status==='building'){var secs=Math.round((Date.now()-started)/1000);show('loading','Preparing '+label+'… '+Math.floor(secs/60)+'m '+(secs%60)+'s. Keep this page open.');setTimeout(function(){poll(0);},4000);return;}
if(result.status==='none'&&misses<3){setTimeout(function(){poll(misses+1);},4000);return;}
show('error',result.message||'We could not prepare this demo. Your current demo is still available. Please contact the demo operator.');finish();}
try{var response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}),result=await readJson(response);
if(result.csrf_hash){var csrfName=form.querySelector('input[type="hidden"]').name;Array.from(document.getElementsByName(csrfName)).forEach(function(input){input.value=result.csrf_hash;});}
if(done(result))return;
if(result.status==='building'){setTimeout(function(){poll(0);},3000);return;}
show('error',result.message||'We could not prepare this demo. Your current demo is still available. Please contact the demo operator.');finish();
}catch(error){
// The request may have reached the server and still be preparing the demo.
show('loading','Still preparing '+label+'. Checking progress…');setTimeout(function(){poll(0);},4000);}
});
})();
</script>
