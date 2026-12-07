<?php $this->load->view('admin/desktop/_styles'); $s=$settings??null; $account=$store_account??null; ?>
<div class="mp-page-head"><h1 class="mp-page-title">Nomba Settings</h1><?php if(!empty($is_central)): ?><a class="btn btn-default" href="<?=base_url('payment_pricing');?>">MartPoint Pay pricing and settlement</a><?php endif; ?></div>
<div class="mp-card"><div class="mp-card-body">
<div class="alert alert-info">Nomba checkout creates hosted payments. Configure Nomba credentials in Central, then map each merchant's Nomba sub-account here. Webhook URL: <code><?=htmlspecialchars(base_url('nomba/webhook'),ENT_QUOTES);?></code></div>
<?php if(!empty($is_central)): ?>
<form id="nomba-settings-form">
<div class="form-group"><label>Enable Nomba</label><select class="form-control" name="enabled"><option value="0" <?=empty($s->enabled)?'selected':'';?>>Disabled</option><option value="1" <?=!empty($s->enabled)?'selected':'';?>>Enabled</option></select></div>
<div class="form-group"><label>Show Nomba to fleet owners</label><select class="form-control" name="fleet_available"><option value="0" <?=isset($s->fleet_available)&&(int)$s->fleet_available===0?'selected':'';?>>Hidden from fleet choices</option><option value="1" <?=!isset($s->fleet_available)||(int)$s->fleet_available===1?'selected':'';?>>Available to configured fleet stores</option></select></div>
<div class="form-group"><label>Mode</label><select class="form-control" name="test_mode"><option value="1" <?=!empty($s->test_mode)?'selected':'';?>>Sandbox</option><option value="0" <?=isset($s->test_mode)&&!(int)$s->test_mode?'selected':'';?>>Live</option></select></div>
<div class="form-group"><label>Client ID</label><input class="form-control" name="api_key" value="<?=htmlspecialchars($s->api_key??'',ENT_QUOTES);?>"></div>
<div class="form-group"><label>Client secret</label><input type="password" class="form-control" name="secret_key" value="<?=htmlspecialchars($s->secret_key??'',ENT_QUOTES);?>"></div>
<div class="form-group"><label>Parent account ID</label><input class="form-control" name="contract_code" value="<?=htmlspecialchars($s->contract_code??'',ENT_QUOTES);?>"></div>
<div class="form-group"><label>Webhook signing secret</label><input type="password" class="form-control" name="webhook_secret" value="<?=htmlspecialchars($s->webhook_secret??'',ENT_QUOTES);?>"></div>
<div class="form-group"><label>MartPoint platform fee</label><div class="row"><div class="col-sm-4"><select class="form-control" name="platform_fee_type"><option value="none">No fee</option><option value="percentage" <?=($s->platform_fee_type??'')==='percentage'?'selected':'';?>>Percentage</option><option value="flat" <?=($s->platform_fee_type??'')==='flat'?'selected':'';?>>Fixed NGN</option></select></div><div class="col-sm-4"><input class="form-control" type="number" min="0" step="0.01" name="platform_fee_value" value="<?=htmlspecialchars($s->platform_fee_value??'0',ENT_QUOTES);?>" placeholder="Fee"></div><div class="col-sm-4"><input class="form-control" type="number" min="0" step="0.01" name="platform_fee_cap" value="<?=htmlspecialchars($s->platform_fee_cap??'3000',ENT_QUOTES);?>" placeholder="Fee cap"></div></div></div>
<button type="button" id="save-nomba" class="btn btn-primary">Save Nomba settings</button></form>
<hr><h4>Assign store sub-account</h4><form id="nomba-store-form"><div class="form-group"><label>Store ID</label><input class="form-control" type="number" min="1" name="store_id" required></div><div class="form-group"><label>Nomba sub-account ID</label><input class="form-control" name="account_id" required></div><input type="hidden" name="enabled" value="1"><button type="button" id="save-nomba-store" class="btn btn-default">Verify and assign</button></form>
<?php else: ?>
<p><?=!empty($central_managed)?'Nomba credentials and fees are managed by Central.':'Nomba has not been enabled centrally yet.';?></p>
<div class="form-group"><label>Your Nomba sub-account ID</label><input class="form-control" id="nomba-account-id" value="<?=htmlspecialchars($account->account_id??'',ENT_QUOTES);?>" placeholder="Sub-account ID"></div>
<div class="form-group"><label>Accept Nomba payments</label><select class="form-control" id="nomba-account-enabled"><option value="0" <?=empty($account->enabled)?'selected':'';?>>Off</option><option value="1" <?=!empty($account->enabled)?'selected':'';?>>On</option></select></div>
<button type="button" id="save-nomba-store" class="btn btn-primary">Verify and save Nomba account</button>
<?php $this->load->view('payment_provider_choice',array('central_managed'=>$central_managed??false,'provider_options'=>$provider_options??array(),'preferred_provider'=>$preferred_provider??'','enabled_providers'=>$enabled_providers??array())); ?>
<?php endif; ?>
</div></div>
<script>
$(function(){
$('#save-nomba').on('click',function(){var b=$(this);b.prop('disabled',true);$.post('<?=base_url('nomba/save_settings');?>',$('#nomba-settings-form').serialize(),function(r){r==='success'?toastr.success('Nomba settings saved'):toastr.error(r||'Could not save Nomba settings');}).always(function(){b.prop('disabled',false);});});
$('#save-nomba-store').on('click',function(){var f=$('#nomba-store-form').length?$('#nomba-store-form'):null;var data=f?f.serialize():{account_id:$('#nomba-account-id').val(),enabled:$('#nomba-account-enabled').val()};$.post('<?=base_url('nomba/save_store_account');?>',data,function(r){if(typeof r==='string')r=JSON.parse(r);r.status?toastr.success(r.message):toastr.error(r.message);},'json');});
});
</script>
