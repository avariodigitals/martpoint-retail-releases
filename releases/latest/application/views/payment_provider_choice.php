<?php if(!empty($central_managed)): $providerOptions = (array)($provider_options ?? []); $enabledProviders = (array)($enabled_providers ?? array()); ?>
<section class="mp-settings-section" id="store-payment-provider-choice">
  <h4 class="mp-settings-section-title"><i class="fa fa-exchange"></i> Online store payment options</h4>
  <p class="text-muted">Choose the payment providers customers can select at checkout. Central controls which providers are available to fleets. Existing payment links stay with the provider that created them.</p>
  <?php if(empty($providerOptions)): ?>
    <div class="alert alert-warning">No provider is ready for this store yet. Central must enable a provider, then this store needs a verified active payout account.</div>
  <?php else: ?>
    <div class="form-group">
      <label class="col-sm-3 control-label">Who pays the total fee?</label>
      <div class="col-sm-6">
        <select class="form-control" id="store-payment-fee-payer">
          <option value="customer" <?=($fee_payer??'customer')==='customer'?'selected':'';?>>Buyer pays the combined MartPoint Pay fee</option>
          <option value="merchant" <?=($fee_payer??'customer')==='merchant'?'selected':'';?>>Fleet pays the fee from its settlement</option>
        </select>
        <small class="help-block">This per-store choice takes effect only after Central enables Inclusive Fees for the payment provider. In that mode, buyers see one combined MartPoint Pay fee, or the fee is deducted from the fleet settlement; for Paystack, the processing cost then comes from MartPoint’s share. Separate Fees keeps the existing provider behavior and cannot switch Paystack’s account-wide native pass-through separately for each fleet. Central approval and an active pricing rule are required.</small>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-3 control-label">Show at checkout</label>
      <div class="col-sm-6">
        <?php foreach($providerOptions as $providerKey => $providerLabel): ?>
        <label style="display:block;font-weight:500;margin:7px 0;">
          <input type="checkbox" class="store-payment-provider-option" value="<?=htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8');?>" <?=in_array($providerKey, $enabledProviders, true) ? 'checked' : '';?>>
          <?=htmlspecialchars($providerLabel, ENT_QUOTES, 'UTF-8');?>
        </label>
        <?php endforeach; ?>
        <small class="help-block">Customers can choose any option you enable here. A provider appears only after Central enables it and its payout account is verified.</small>
        <button type="button" id="save-store-payment-options" class="mp-btn-primary">Save payment options</button>
        <span id="store-payment-options-result" class="help-block" role="status"></span>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-3 control-label">Central availability</label>
      <div class="col-sm-6">
        <small class="help-block">Central controls fleet visibility in each provider’s Central settings. Hidden providers are removed from checkout choices while their credentials remain saved.</small>
      </div>
    </div>
  <?php endif; ?>
</section>
<script>
$(function(){
  $('#save-store-payment-options').on('click', function(){
    var button=$(this), result=$('#store-payment-options-result');
    var providers=$('.store-payment-provider-option:checked').map(function(){return this.value;}).get();
    button.prop('disabled',true); result.text('Saving…').removeClass('text-danger text-success');
    $.post('<?=base_url('payment_provider/save_options');?>', {
      providers: providers,
      fee_payer: $('#store-payment-fee-payer').val(),
      '<?=$this->security->get_csrf_token_name();?>': '<?=$this->security->get_csrf_hash();?>'
    }, function(res){
      result.text(res.message || (res.status ? 'Saved.' : 'Could not save.')).addClass(res.status ? 'text-success' : 'text-danger');
    }, 'json').fail(function(xhr){
      var message='Could not save the payment options.';
      try { message=JSON.parse(xhr.responseText).message || message; } catch(e) {}
      result.text(message).addClass('text-danger');
    }).always(function(){button.prop('disabled',false);});
  });
});
</script>
<?php endif; ?>
