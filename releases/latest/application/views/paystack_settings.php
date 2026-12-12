<?php
/* MartPoint Pay settings — content-only view for mp_layout */
?>
<?php $this->load->view('admin/desktop/_styles'); ?>
<?php
  $s = $settings ?? null;
  $secret_key = $s ? $s->secret_key : '';
  $public_key = $s ? $s->public_key : '';
  $enabled = $s ? $s->enabled : 0;
  $test_mode = $s ? ($s->test_mode ?? 1) : 1;
  $webhook_secret = $s ? ($s->webhook_secret ?? '') : '';
  $platform_fee_percent = $s
    ? ($s->platform_fee_percent ?? (($s->platform_fee_type ?? 'none') === 'percentage' ? $s->platform_fee_value : 2.0))
    : 2.0;
  $platform_fee_fixed = 0.0;
  $platform_fee_cap = $s ? ($s->platform_fee_cap ?? 3000.0) : 3000.0;
  $fee_bearer = $s ? ($s->fee_bearer ?? 'platform') : 'platform';
  $payout = $payout_account ?? null;
  $checkout_fee_policy = in_array(($checkout_fee_policy ?? ($payout->checkout_fee_policy ?? 'buyer_pays_all')), array('buyer_pays_all','shared'), true)
    ? ($checkout_fee_policy ?? ($payout->checkout_fee_policy ?? 'buyer_pays_all')) : 'buyer_pays_all';
  $central_paystack_configured = $s && !empty($s->configured);
  $percent_label = rtrim(rtrim(number_format((float)$platform_fee_percent, 2, '.', ''), '0'), '.');
  $platform_fee_label = rtrim(rtrim(number_format((float)$platform_fee_percent, 2, '.', ''), '0'), '.') . '% per payment, capped at ₦' . number_format($platform_fee_cap, 0) . ' (no fixed fee)';
  $example_platform_fee = min($platform_fee_cap, round(10000 * (float)$platform_fee_percent / 100, 2));
  $has_current_fee_acceptance = !empty($paystack_terms_accepted);
?>
<?php include"comman/code_flashdata.php"; ?>

<div class="mp-page-head">
  <h1 class="mp-page-title">MartPoint Pay</h1>
  <?php if(empty($central_managed)): ?><a class="btn btn-default" href="<?=base_url('payment_pricing');?>">Pricing and settlement controls</a><?php endif; ?>
</div>

<div class="mp-card">
  <div class="mp-card-body">
    <form class="form-horizontal mp-settings-form mp-paystack-settings" id="paystack-settings-form">
      <input type="hidden" id="base_url" value="<?=htmlspecialchars(base_url(), ENT_QUOTES, 'UTF-8');?>">
      <input type="hidden" name="<?=htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8');?>" value="<?=htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8');?>">
<?php if(empty($central_managed)): ?>
      <div class="alert alert-info mp-settings-note">
        <i class="fa fa-info-circle"></i> <strong>Single Paystack webhook managed by Next:</strong> <code><?=htmlspecialchars($paystack_shared_webhook_url ?? 'https://martpoint.com.ng/api/payments/webhooks/paystack', ENT_QUOTES, 'UTF-8');?></code><br>
        <small>Configure the Next Admin → Integrations → Paystack webhook URL in Paystack once. Next verifies events and forwards mapped subaccount payments internally to the owning fleet. Fleets do not need separate Paystack webhook registrations.</small>
      </div>
<?php endif; ?>

<?php if(!empty($central_managed)): ?>
      <?php $this->load->view('payment_provider_choice', array('central_managed'=>$central_managed, 'provider_options'=>$provider_options ?? array(), 'preferred_provider'=>$preferred_provider ?? '', 'enabled_providers'=>$enabled_providers ?? array())); ?>
      <div class="alert <?= !empty($enabled) ? 'alert-success' : 'alert-warning'; ?> mp-settings-status">
        <i class="fa <?= !empty($enabled) ? 'fa-check-circle' : 'fa-clock-o'; ?>" aria-hidden="true"></i>
        <div><strong><?= !empty($enabled) ? 'Central MartPoint Pay is active' : 'Central MartPoint Pay is off'; ?></strong><br><?= !empty($enabled) ? 'This fleet can activate payments by verifying and saving its payout account below.' : 'A Central administrator must configure the provider keys and enable MartPoint Pay before fleets can activate.'; ?></div>
      </div>
<?php else: ?>
      <div class="alert <?= !empty($enabled) ? 'alert-success' : 'alert-warning'; ?> mp-settings-status">
        <i class="fa <?= !empty($enabled) ? 'fa-check-circle' : 'fa-clock-o'; ?>" aria-hidden="true"></i>
        <div><strong><?= !empty($enabled) ? 'MartPoint Pay is active' : 'MartPoint Pay is currently off'; ?></strong><br><?= !empty($enabled) ? 'Customers can pay eligible outstanding invoices after each fleet activates its payout account.' : 'Save valid Live Paystack credentials, then enable MartPoint Pay here.'; ?></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Enable MartPoint Pay</label>
        <div class="col-sm-6">
          <select class="form-control" id="enabled" name="enabled">
            <option value="0" <?=($enabled==0)?'selected':'';?>>Disabled</option>
            <option value="1" <?=($enabled==1)?'selected':'';?>>Enabled</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Show Paystack to fleet owners</label>
        <div class="col-sm-6">
          <select class="form-control" name="fleet_available">
            <option value="0" <?=isset($settings->fleet_available) && (int)$settings->fleet_available===0?'selected':'';?>>Hidden from fleet choices</option>
            <option value="1" <?=!isset($settings->fleet_available) || (int)$settings->fleet_available===1?'selected':'';?>>Available to configured fleet stores</option>
          </select>
        </div>
      </div>
<?php endif; ?>

<?php if(empty($central_managed)): ?>
      <section class="mp-settings-section">
      <h4 class="mp-settings-section-title"><i class="fa fa-random"></i> Payment fee policy</h4>
      <div class="alert alert-info mp-settings-note">For a per-fleet choice, set the Paystack fee bearer to MartPoint and turn Paystack Dashboard “Pass fees to customers” off. Central's platform charge can then be added to the buyer's total or deducted from a fleet payout using that fleet's Checkout charge option. The platform charge must include enough to cover Paystack processing if MartPoint is paying that cost.</div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Platform charge</label>
        <div class="col-sm-6">
          <div class="input-group" style="max-width:250px;">
            <input type="number" min="0" max="100" step="0.00001" class="form-control" name="platform_fee_percent" value="<?=htmlspecialchars((string)$platform_fee_percent, ENT_QUOTES, 'UTF-8');?>">
            <span class="input-group-addon">%</span>
          </div>
          <small class="help-block">Percentage of the listed payment amount. No fixed fee. Example: 5.66038% of ₦5,300 is ₦300.00.</small>
          <label for="platform_fee_cap" style="margin-top:10px;">Maximum fee per payment (₦)</label>
          <input type="number" min="0" step="0.01" class="form-control" id="platform_fee_cap" name="platform_fee_cap" value="<?=htmlspecialchars((string)$platform_fee_cap, ENT_QUOTES, 'UTF-8');?>" style="max-width:250px;">
        </div>
        <input type="hidden" name="platform_fee_fixed" value="0">
        <div class="col-sm-6 col-sm-offset-3"><small class="help-block" id="paystack-fee-example"></small></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label" for="paystack_fee_bearer">Separate Fees: who pays Paystack's processing fee?</label>
        <div class="col-sm-6">
          <select class="form-control" id="paystack_fee_bearer" name="fee_bearer">
            <option value="platform" <?= $fee_bearer === 'platform' ? 'selected' : ''; ?>>MartPoint main account</option>
            <option value="merchant" <?= $fee_bearer === 'merchant' ? 'selected' : ''; ?>>Fleet owner's Paystack subaccount</option>
          </select>
          <small class="help-block">Use MartPoint main account for this setup. The bearer applies across Paystack's enabled local methods (card, transfer, bank and USSD), so Paystack's processing cost comes from MartPoint's platform share. Turn Paystack Dashboard “Pass fees to customers” off; then each fleet's Checkout charge option can decide whether the platform charge is added to the buyer's total or deducted from the fleet payout. This keeps that choice per fleet without adding a separate Paystack fee at checkout.</small>
        </div>
      </div>
      </section>
<?php else: ?>
      <div class="alert alert-info mp-settings-note mp-managed-note">
        <strong>Choose how your store and buyer share checkout charges.</strong><br>
<?php if($central_paystack_configured): ?>
        Central sets the platform percentage and cap. Use “Buyer pays” to add the charge to the listed price, or “Fleet pays” to deduct it from your settlement. Paystack processing is paid from MartPoint's share; the Central charge should be high enough to cover it. Paystack's native pass-through is account-wide, so Central turns it off for this per-fleet option.
<?php else: ?>
        These choices will be available after online payments are activated centrally.
<?php endif; ?>
      </div>
<?php if($central_paystack_configured && !empty($checkout_fee_policy_available)): ?>
      <div class="form-group">
        <label class="col-sm-3 control-label" for="checkout_fee_policy">Checkout charge option</label>
        <div class="col-sm-6">
          <select class="form-control" id="checkout_fee_policy" name="checkout_fee_policy">
            <option value="buyer_pays_all" <?= $checkout_fee_policy === 'buyer_pays_all' ? 'selected' : ''; ?>>Buyer pays the platform charge; it covers processing too</option>
            <option value="shared" <?= $checkout_fee_policy === 'shared' ? 'selected' : ''; ?>>Fleet pays the platform charge from its payout</option>
          </select>
          <small class="help-block">With Paystack fee pass-through off and MartPoint as the fee bearer, the buyer pays only the listed price in the fleet-pays option. The buyer-pays option adds the Central platform charge to the listed price; MartPoint pays Paystack from that charge.</small>
          <div style="margin-top:12px;"><button type="button" id="save_checkout_fee_policy" class="mp-btn-primary" <?= empty($payout) ? 'disabled title="Save a payout account first"' : ''; ?>>Save checkout option</button></div>
        </div>
      </div>
<?php endif; ?>
<?php if($central_paystack_configured && empty($checkout_fee_policy_available)): ?>
      <div class="alert alert-warning mp-settings-note">Update this fleet to enable checkout charge options.</div>
<?php endif; ?>
<?php endif; ?>

<?php if(empty($central_managed) || !empty($allow_payout_account_edit)): ?>
      <section class="mp-settings-section">
      <h4 class="mp-settings-section-title"><i class="fa fa-bank"></i> Merchant payout account</h4>
      <p class="mp-form-hint" style="margin:0 0 20px;">Choose the settlement bank and enter the account details for this store.</p>
      <div class="mp-payout-grid">
        <div class="mp-payout-field full">
          <label for="payout_bank_code">Bank</label>
          <select class="form-control" id="payout_bank_code" name="payout_bank_code"><option value="">Loading banks...</option></select>
          <input type="hidden" id="payout_bank_name" name="payout_bank_name" value="<?=htmlspecialchars($payout->bank_name ?? '');?>">
          <small class="mp-payout-help">Type a bank name to search.</small>
        </div>
        <div class="mp-payout-field">
          <label for="payout_account_number">Account number</label>
          <input type="text" inputmode="numeric" maxlength="10" class="form-control" id="payout_account_number" name="payout_account_number" value="<?=htmlspecialchars($payout->account_number ?? '');?>" placeholder="10-digit account number">
        </div>
        <div class="mp-payout-field">
          <label for="payout_account_name">Account name</label>
          <input type="text" class="form-control" id="payout_account_name" value="<?=htmlspecialchars($payout->account_name ?? '', ENT_QUOTES, 'UTF-8');?>" placeholder="Verified account name" readonly>
          <small id="payout_account_lookup_status" class="mp-payout-help">Enter an account number to verify the name.</small>
        </div>
      </div>
      <?php if(!empty($payout->status)): ?><p class="mp-payout-help" style="margin-top:16px!important;">Account status: <strong><?=htmlspecialchars($payout->status, ENT_QUOTES, 'UTF-8');?></strong></p><?php endif; ?>
      <div class="mp-payout-actions"><button type="button" id="save_payout_account" class="mp-btn-primary" <?=(!empty($central_managed) && empty($enabled)) ? 'disabled title="Available after MartPoint Pay is activated"' : '';?>><?php if(!empty($central_managed) && empty($enabled)): ?>Available after activation<?php elseif(!$has_current_fee_acceptance): ?>Review fees &amp; activate MartPoint Pay<?php elseif(empty($payout->enabled)): ?>Verify account &amp; activate<?php else: ?>Verify account and save<?php endif; ?></button></div>
      </section>
<?php elseif(empty($payout_edit_policy_available)): ?>
      <div class="alert alert-warning mp-settings-note"><strong>Payout account details are hidden.</strong> Central could not confirm this fleet’s policy in Next. Check the fleet’s active installation mapping under Next Admin → Businesses → this business, including the fleet URL and store ID. Enable “Allow fleet to view and edit payout account details” if the fleet needs to enter its settlement account, then reload. If the mapping is correct, check the Central-to-Next connection.</div>
<?php else: ?>
      <div class="alert alert-info mp-settings-note"><strong>Payout account details are managed by Central.</strong> The bank account and account number are hidden on this fleet. Ask your Central administrator to enable editing if these details need correction.</div>
<?php endif; ?>

<?php if(empty($central_managed)): ?>
      <section class="mp-settings-section">
      <h4 class="mp-settings-section-title"><i class="fa fa-key"></i> Payment gateway connection</h4>
      <div class="alert alert-warning mp-settings-note">
        Save and confirm the API keys here first. Bank lookup runs afterward with the saved key; a bank-list failure does not prevent saving these credentials.
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">Mode</label>
        <div class="col-sm-6">
          <select class="form-control" id="test_mode" name="test_mode">
            <option value="1" <?=($test_mode==1)?'selected':'';?>>Test Mode</option>
            <option value="0" <?=($test_mode==0)?'selected':'';?>>Live Mode</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="col-sm-3 control-label">Secret Key <span class="text-danger">*</span></label>
        <div class="col-sm-6">
          <input type="text" class="form-control" id="secret_key" name="secret_key" value="<?=htmlspecialchars($secret_key);?>" placeholder="sk_test_... or sk_live_...">
          <span id="secret_key_msg" style="display:none" class="text-danger"></span>
        </div>
      </div>

      <div class="form-group">
        <label class="col-sm-3 control-label">Public Key <span class="text-danger">*</span></label>
        <div class="col-sm-6">
          <input type="text" class="form-control" id="public_key" name="public_key" value="<?=htmlspecialchars($public_key);?>" placeholder="pk_test_... or pk_live_...">
          <span id="public_key_msg" style="display:none" class="text-danger"></span>
        </div>
      </div>

      <div class="form-group">
        <label class="col-sm-3 control-label">Webhook Secret (Optional)</label>
        <div class="col-sm-6">
          <input type="text" class="form-control" id="webhook_secret" name="webhook_secret" value="<?=htmlspecialchars($webhook_secret);?>" placeholder="For webhook signature verification">
        </div>
      </div>
      <div class="mp-settings-actions" style="margin-top:18px!important;">
        <button type="button" id="save_settings" class="mp-btn-primary">Save Paystack settings</button>
        <span class="mp-form-hint" style="align-self:center;">Saves the fee payer and platform charge with your credentials, which are checked against the selected Test or Live mode.</span>
      </div>
      </section>
<?php endif; ?>

      <div class="mp-settings-actions">
<?php if(empty($central_managed)): ?>
<?php endif; ?>
        <a href="<?=base_url('dashboard');?>" class="mp-btn-secondary close_btn">Close</a>
      </div>
    </form>
  </div>
</div>

<?php if(!empty($central_managed)): ?>
<div class="modal fade" id="martpoint-pay-terms-modal" tabindex="-1" role="dialog" aria-labelledby="martpoint-pay-terms-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border:0;border-radius:16px;overflow:hidden;">
      <div class="modal-header" style="background:#f3f7ff;border-bottom:1px solid #e5eaf3;padding:20px 24px;">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="martpoint-pay-terms-title"><i class="fa fa-credit-card"></i> MartPoint Pay fees</h4>
      </div>
      <div class="modal-body" style="padding:24px;">
        <p>Central sets the checkout percentage and maximum. Your selected option determines whether the platform share is paid by the buyer or deducted from your payout; the buyer sees the final total before confirming payment.</p>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin:16px 0;">
          <div style="font-weight:600;margin-bottom:8px;">How online payouts work</div>
          <div>The buyer sees the final total before confirming payment.</div>
          <div class="text-muted" style="font-size:13px;margin-top:6px;">If the fleet pays the platform charge, it is deducted from the payout. If the buyer pays the charge, it is added to the listed order price. MartPoint pays Paystack's processing fee from its share when Dashboard pass-through is off.</div>
        </div>
        <label style="display:flex;align-items:flex-start;gap:10px;font-weight:400;line-height:1.5;">
          <input type="checkbox" id="martpoint-pay-terms-accept" value="1" style="margin-top:4px;">
          <span>I understand Central manages checkout charges and my payout is based on the listed order price.</span>
        </label>
      </div>
      <div class="modal-footer" style="padding:16px 24px;">
        <button type="button" class="btn btn-default" data-dismiss="modal">Review later</button>
        <button type="button" class="mp-btn-primary" id="accept-martpoint-pay-terms" disabled>Accept and activate</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="<?php echo $theme_link; ?>js/paystack_settings.js?v=4.0.9.268"></script>
<script>
$(function(){
<?php if(empty($central_managed) || !empty($allow_payout_account_edit)): ?>
  var currentBank = '<?=htmlspecialchars($payout->bank_code ?? '', ENT_QUOTES);?>';
  var lookupTimer = null, lookupRequest = null;
  function updatePlatformFeeSummary(){
    var percent = parseFloat($('[name="platform_fee_percent"]').val()) || 0;
    var cap = parseFloat($('[name="platform_fee_cap"]').val()) || 0;
    $('#paystack-fee-example').text(percent.toLocaleString(undefined, {maximumFractionDigits: 5})
      + '% of each successful payment, capped at ₦' + cap.toLocaleString(undefined, {maximumFractionDigits: 2}) + '. No fixed fee.');
  }
  $('[name="platform_fee_percent"], [name="platform_fee_cap"]').on('input change', updatePlatformFeeSummary);
  updatePlatformFeeSummary();
  function resolvePayoutAccount(){
    var bank=$('#payout_bank_code').val(), number=($('#payout_account_number').val()||'').replace(/\D/g,'');
    $('#payout_account_name').val('');
    if(number.length!==10 || !bank){ $('#payout_account_lookup_status').text('Choose a bank and enter a 10-digit account number.').removeClass('text-danger text-success').addClass('text-muted'); return; }
    if(lookupRequest && lookupRequest.readyState!==4) lookupRequest.abort();
    $('#payout_account_lookup_status').text('Verifying account…').removeClass('text-danger text-success').addClass('text-muted');
    lookupRequest=$.post('<?=base_url('paystack/resolve_payout_account');?>',{
      account_number:number, bank_code:bank,
      '<?= $this->security->get_csrf_token_name(); ?>':$('input[name="<?= $this->security->get_csrf_token_name(); ?>"]').val()
    },function(res){
      if(res.csrf_hash) $('input[name="<?= $this->security->get_csrf_token_name(); ?>"]').val(res.csrf_hash);
      if(res.status && res.account_name){
        $('#payout_account_number').val(res.account_number||number);
        $('#payout_account_name').val(res.account_name);
        $('#payout_account_lookup_status').text('Account name verified.').removeClass('text-danger text-muted').addClass('text-success');
      } else {
        $('#payout_account_lookup_status').text(res.message||'The account could not be verified. Check the bank and account number.').removeClass('text-success text-muted').addClass('text-danger');
      }
    },'json').fail(function(xhr,status){if(status!=='abort')$('#payout_account_lookup_status').text('Could not verify this account. Check the details and try again.').removeClass('text-success text-muted').addClass('text-danger');});
  }
  $.getJSON('<?=base_url('paystack/banks');?>', function(res){
    var sel=$('#payout_bank_code'); sel.empty().append('<option value="">Select bank</option>');
    (res.banks||[]).forEach(function(b){ var code=b.code||b.bank_code; var name=b.name||b.bank_name; if(code){ sel.append($('<option>',{value:code,text:name}).attr('data-name',name)); }});
    sel.val(currentBank).select2({width:'100%', placeholder:'Search or select a bank', allowClear:true});
    if(currentBank && $('#payout_account_number').val()) resolvePayoutAccount();
  }).fail(function(){ $('#payout_bank_code').html('<option value="">Banks unavailable</option>'); $('#payout_account_lookup_status').text('Could not load the Paystack bank list. Save or check the API keys first; if already saved, confirm Live mode and account access.').addClass('text-danger'); });
  $('#payout_bank_code').on('change',function(){ $('#payout_bank_name').val($(this).find('option:selected').data('name')||''); clearTimeout(lookupTimer); lookupTimer=setTimeout(resolvePayoutAccount,250); });
  $('#payout_account_number').on('input',function(){ $('#payout_account_name').val(''); clearTimeout(lookupTimer); lookupTimer=setTimeout(resolvePayoutAccount,450); });
  function savePayoutAccount(acceptedTerms){
    var f=$('#paystack-settings-form'), btn=$('#save_payout_account'); btn.prop('disabled',true);
    var payload=f.serializeArray();
    if(acceptedTerms) payload.push({name:'terms_accepted',value:'1'});
    $.post('<?=base_url('paystack/save_payout_account');?>', payload, function(res){
      if(res.csrf_hash) $('input[name="<?= $this->security->get_csrf_token_name(); ?>"]').val(res.csrf_hash);
      if(res.status){ toastr.success(res.message||'Payout account saved'); } else { toastr.error(res.message||'Could not save payout account'); }
      if(res.status) window.location.reload();
    },'json').always(function(){btn.prop('disabled',false);});
  }
<?php endif; ?>
  var savePolicyOnlyMode = false;
<?php if(!empty($central_managed) && !empty($checkout_fee_policy_available)): ?>
  function saveCheckoutFeePolicy(acceptedTerms){
    var payload=$('#paystack-settings-form').serializeArray();
    if(acceptedTerms) payload.push({name:'terms_accepted',value:'1'});
    $('#save_checkout_fee_policy').prop('disabled',true);
    $.post('<?=base_url('paystack/save_checkout_fee_policy');?>',payload,function(res){
      if(res.csrf_hash) $('input[name="<?= $this->security->get_csrf_token_name(); ?>"]').val(res.csrf_hash);
      if(res.status){toastr.success(res.message||'Checkout option saved');window.location.reload();}
      else {toastr.error(res.message||'Could not save checkout option');}
    },'json').always(function(){$('#save_checkout_fee_policy').prop('disabled',false);});
  }
  $('#save_checkout_fee_policy').on('click',function(){
    savePolicyOnlyMode = true;
    var needsTerms = <?= !$has_current_fee_acceptance ? 'true' : 'false'; ?>;
    var initialFeePolicy = '<?=htmlspecialchars($checkout_fee_policy, ENT_QUOTES, 'UTF-8');?>';
    if(needsTerms || $('#checkout_fee_policy').val() !== initialFeePolicy){
      $('#martpoint-pay-terms-accept').prop('checked',false);
      $('#accept-martpoint-pay-terms').prop('disabled',true);
      $('#martpoint-pay-terms-modal').modal('show');
    } else { saveCheckoutFeePolicy(false); }
  });
<?php endif; ?>
<?php if(empty($central_managed) || !empty($allow_payout_account_edit)): ?>
  $('#save_payout_account').on('click',function(){
    savePolicyOnlyMode = false;
    <?php if(!empty($central_managed)): ?>
    var needsTerms = <?= !$has_current_fee_acceptance ? 'true' : 'false'; ?>;
    var initialFeePolicy = '<?=htmlspecialchars($checkout_fee_policy, ENT_QUOTES, 'UTF-8');?>';
    if(needsTerms || ($('#checkout_fee_policy').length && $('#checkout_fee_policy').val() !== initialFeePolicy)){
    $('#martpoint-pay-terms-accept').prop('checked',false);
    $('#accept-martpoint-pay-terms').prop('disabled',true);
    $('#martpoint-pay-terms-modal').modal('show');
    } else {
    savePayoutAccount(false);
    }
    <?php endif; ?>
  });
<?php endif; ?>
<?php if(!empty($central_managed)): ?>
  $('#martpoint-pay-terms-accept').on('change',function(){ $('#accept-martpoint-pay-terms').prop('disabled',!this.checked); });
  $('#accept-martpoint-pay-terms').on('click',function(){
    if(!$('#martpoint-pay-terms-accept').is(':checked')) return;
    $(this).prop('disabled',true).text('Saving…');
    $('#martpoint-pay-terms-modal').modal('hide');
    if(savePolicyOnlyMode){saveCheckoutFeePolicy(true);savePolicyOnlyMode=false;}
    else {savePayoutAccount(true);}
  });
<?php endif; ?>
});
</script>
<script>$(".paystack_settings-active-li").addClass("active");$(".paystack_settings-active-li").closest(".mp-nav-group").addClass("open");</script>
