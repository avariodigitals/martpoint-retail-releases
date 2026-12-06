<?php if(!empty($central_managed)): $providerOptions = (array)($provider_options ?? []); $preferredProvider = (string)($preferred_provider ?? ''); ?>
<section class="mp-settings-section" id="store-payment-provider-choice">
  <h4 class="mp-settings-section-title"><i class="fa fa-exchange"></i> Store payment provider</h4>
  <p class="text-muted">Choose which centrally approved provider will start new online payments for this store. Existing payment links stay with the provider that created them.</p>
  <?php if(empty($providerOptions)): ?>
    <div class="alert alert-warning">No provider is ready for this store yet. Central must enable a provider, then this store needs a verified active payout account.</div>
  <?php else: ?>
    <div class="form-group">
      <label class="col-sm-3 control-label" for="preferred-payment-provider">Preferred provider</label>
      <div class="col-sm-6">
        <select class="form-control" id="preferred-payment-provider">
          <?php foreach($providerOptions as $providerKey => $providerLabel): ?>
          <option value="<?=htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8');?>" <?=$preferredProvider === $providerKey ? 'selected' : '';?>><?=htmlspecialchars($providerLabel, ENT_QUOTES, 'UTF-8');?></option>
          <?php endforeach; ?>
        </select>
        <small class="help-block">Available methods: <?=htmlspecialchars(implode(', ', $providerOptions), ENT_QUOTES, 'UTF-8');?></small>
        <button type="button" id="save-preferred-payment-provider" class="mp-btn-primary">Save provider choice</button>
        <span id="preferred-payment-provider-result" class="help-block" role="status"></span>
      </div>
    </div>
  <?php endif; ?>
</section>
<script>
$(function(){
  $('#save-preferred-payment-provider').on('click', function(){
    var button=$(this), result=$('#preferred-payment-provider-result');
    button.prop('disabled',true); result.text('Saving…').removeClass('text-danger text-success');
    $.post('<?=base_url('payment_provider/save_preference');?>', {
      provider: $('#preferred-payment-provider').val(),
      '<?=$this->security->get_csrf_token_name();?>': '<?=$this->security->get_csrf_hash();?>'
    }, function(res){
      result.text(res.message || (res.status ? 'Saved.' : 'Could not save.')).addClass(res.status ? 'text-success' : 'text-danger');
    }, 'json').fail(function(xhr){
      var message='Could not save the provider choice.';
      try { message=JSON.parse(xhr.responseText).message || message; } catch(e) {}
      result.text(message).addClass('text-danger');
    }).always(function(){button.prop('disabled',false);});
  });
});
</script>
<?php endif; ?>
