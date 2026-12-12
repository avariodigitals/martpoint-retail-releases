<?php
$providerName=ucfirst((string)$provider);
$t=(array)$provider_totals;
$money=function($value){return '₦'.number_format((float)$value,2);};
$from=(string)($financial['from']??'');$to=(string)($financial['to']??'');
?>
<div class="content-wrapper">
  <section class="content-header">
    <h1><?=html_escape($providerName);?> <small>payment dashboard</small></h1>
    <a class="btn btn-default" href="<?=base_url('payment_pricing/overview');?>">All-provider overview</a>
    <a class="btn btn-default" href="<?=base_url('payment_pricing');?>">Pricing &amp; controls</a>
  </section>
  <section class="content">
    <?php if($this->session->flashdata('payment_report_message')): ?><div class="alert alert-success" role="status"><?=html_escape($this->session->flashdata('payment_report_message'));?></div><?php endif; ?>
    <?php if(!empty($is_saved_snapshot)): ?><div class="alert alert-info">Saved report generated <?=html_escape((string)$saved_report->created_at);?>. This is the saved snapshot and does not change when new transactions arrive.</div><?php endif; ?>
    <div class="box box-primary"><div class="box-body">
      <?php if(empty($is_saved_snapshot)): ?>
      <form method="get" action="<?=base_url('payment_pricing/provider/'.$provider);?>" class="form-inline" style="display:flex;flex-wrap:wrap;align-items:end;gap:10px">
        <label>From <input type="date" name="from" class="form-control" value="<?=html_escape($from);?>"></label>
        <label>To <input type="date" name="to" class="form-control" value="<?=html_escape($to);?>"></label>
        <button class="btn btn-primary" type="submit">Update report</button>
      </form>
      <?php endif; ?>
      <p style="margin:12px 0 0;color:#666">Verified payments for <?=html_escape($from);?> through <?=html_escape($to);?>. Revenue is the tracked MartPoint fee from pricing snapshots. Actual margin is shown only where actual provider cost has been recorded; refunds and chargebacks still need separate reconciliation. This is operational reporting, not a bank settlement statement.</p>
    </div></div>
    <div class="row">
      <?php $cards=array(
        array('Processed payment volume',$money($t['volume']??0)),
        array('Successful payments',number_format((int)($t['transactions']??0))),
        array('Tracked MartPoint fees',$money($t['revenue']??0)),
        array('Estimated gross margin',$money($t['margin_expected']??0)),
        array('Actual provider costs recorded',$money($t['provider_cost_actual']??0).' · '.number_format((int)($t['actual_cost_transactions']??0)).' payments'),
        array('Margin backed by actual cost',$money($t['margin_actual']??0).' · '.number_format((int)($t['actual_margin_transactions']??0)).' payments'),
        array('Pricing snapshot coverage',number_format((int)($t['priced_transactions']??0)).' / '.number_format((int)($t['transactions']??0)).' payments'),
      ); foreach($cards as $card): ?>
      <div class="col-lg-3 col-md-4 col-sm-6"><div class="small-box bg-white" style="border:1px solid #ddd;padding:16px;margin-bottom:14px;min-height:100px"><div class="inner"><small><?=html_escape($card[0]);?></small><h4 style="margin:8px 0 0;font-weight:700"><?=html_escape((string)$card[1]);?></h4></div></div></div>
      <?php endforeach; ?>
    </div>
    <?php if(empty($is_saved_snapshot)): ?>
    <div class="box"><div class="box-header"><h3 class="box-title">Save this report</h3></div><div class="box-body">
      <p>Save a dated snapshot of the totals above. You can reopen it later from this provider page.</p>
      <?=form_open('payment_pricing/save_report',array('method'=>'post','class'=>'form-inline'));?>
        <input type="hidden" name="provider" value="<?=html_escape($provider);?>">
        <input type="hidden" name="from" value="<?=html_escape($from);?>">
        <input type="hidden" name="to" value="<?=html_escape($to);?>">
        <button class="btn btn-success" type="submit"><i class="fa fa-save"></i> Save report snapshot</button>
      <?=form_close();?>
    </div></div>
    <div class="box"><div class="box-header"><h3 class="box-title">Saved <?=html_escape($providerName);?> reports</h3></div><div class="box-body table-responsive">
      <table class="table table-striped"><thead><tr><th>Saved at</th><th>Period</th><th>Processed volume</th><th>Tracked MartPoint fees</th><th></th></tr></thead><tbody>
        <?php foreach((array)$saved_reports as $report): $snapshot=json_decode((string)$report->snapshot_json,true);$totals=is_array($snapshot)?($snapshot['totals']??array()):array(); ?>
          <tr><td><?=html_escape((string)$report->created_at);?></td><td><?=html_escape((string)$report->date_from);?> – <?=html_escape((string)$report->date_to);?></td><td><?=$money($totals['volume']??0);?></td><td><?=$money($totals['revenue']??0);?></td><td><a class="btn btn-xs btn-default" href="<?=base_url('payment_pricing/report/'.(int)$report->id);?>">Open snapshot</a></td></tr>
        <?php endforeach; ?>
        <?php if(!$saved_reports): ?><tr><td colspan="5">No saved reports yet.</td></tr><?php endif; ?>
      </tbody></table>
    </div></div>
    <?php endif; ?>
  </section>
</div>
