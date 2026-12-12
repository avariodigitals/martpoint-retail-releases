<div class="content-wrapper">
  <section class="content-header"><h1>MartPoint Pay <small>Financial overview</small></h1><a class="btn btn-default" href="<?=base_url('payment_pricing');?>">Pricing and settlement controls</a></section>
  <section class="content">
    <form method="get" action="<?=base_url('payment_pricing/overview');?>" class="form-inline" style="margin-bottom:16px">
      <label>From <input type="date" name="from" class="form-control" value="<?=html_escape($financial['from']);?>"></label>
      <label>To <input type="date" name="to" class="form-control" value="<?=html_escape($financial['to']);?>"></label>
      <button class="btn btn-primary" type="submit">Apply</button>
    </form>
    <div class="alert alert-warning">Payment volume includes verified Paystack, Nomba, Monnify and Payaza activity found in the online payment and sales payment ledgers. MartPoint fees and estimated margin require pricing snapshots; actual margin requires actual provider costs. Older or Separate Fees payments may not have pricing snapshots, so these totals are operational reporting rather than a complete accounting statement.</div>
    <div class="row">
      <?php $cards=array(
        array('Total payment volume','₦'.number_format((float)$financial['volume'],2)),
        array('Successful transactions',number_format((int)$financial['transactions'])),
        array('Gateway processing costs (expected)','₦'.number_format((float)$financial['gateway_expected'],2)),
        array('Actual gateway costs received','₦'.number_format((float)$financial['gateway_actual'],2).' / '.number_format((int)$financial['gateway_actual_count']).' priced'),
        array('MartPoint transaction revenue (tracked)','₦'.number_format((float)$financial['tracked_revenue'],2)),
        array('Gross margin (quoted / expected)','₦'.number_format((float)$financial['gross_margin'],2)),
        array('Pending merchant settlements','₦'.number_format((float)$financial['pending_settlement'],2).' / '.number_format((int)$financial['pending_settlement_count'])),
        array('Settlement discrepancies',(int)$financial['discrepancy_count'].' / ₦'.number_format((float)$financial['discrepancy_amount'],2)),
        array('Transactions without pricing snapshots',number_format((int)$financial['unpriced_transactions'])),
        array('Refunds awaiting profitability review','₦'.number_format((float)$financial['refund_review'],2)),
        array('Chargebacks awaiting profitability review','₦'.number_format((float)$financial['chargeback_review'],2)),
      ); foreach($cards as $card): ?>
      <div class="col-lg-3 col-md-4 col-sm-6"><div class="small-box bg-white" style="border:1px solid #ddd;padding:16px;margin-bottom:14px;min-height:90px"><div class="inner"><small><?=html_escape($card[0]);?></small><h4 style="margin:8px 0 0;font-weight:700"><?=html_escape((string)$card[1]);?></h4></div></div></div>
      <?php endforeach; ?>
    </div>
    <div class="box"><div class="box-header"><h3 class="box-title">Volume and revenue by provider</h3></div><div class="box-body table-responsive"><table class="table table-striped"><thead><tr><th>Provider</th><th>Successful volume</th><th>Transactions</th><th>Tracked MartPoint revenue</th><th>Pricing coverage</th></tr></thead><tbody>
      <?php foreach((array)$financial['by_provider'] as $provider=>$p): ?><tr><td><a href="<?=base_url('payment_pricing/provider/'.$provider.'?from='.rawurlencode($financial['from']).'&to='.rawurlencode($financial['to']));?>"><?=html_escape(ucfirst($provider));?> dashboard</a></td><td>₦<?=number_format((float)$p['volume'],2);?></td><td><?=number_format((int)$p['transactions']);?></td><td>₦<?=number_format((float)$p['revenue'],2);?></td><td><?=number_format((int)$p['priced_transactions']);?> / <?=number_format((int)$p['transactions']);?></td></tr><?php endforeach; ?>
      <tr style="font-weight:700"><td>Total</td><td>₦<?=number_format((float)$financial['volume'],2);?></td><td><?=number_format((int)$financial['transactions']);?></td><td>₦<?=number_format((float)$financial['tracked_revenue'],2);?></td><td><?=number_format((int)$financial['priced_transactions']);?> / <?=number_format((int)$financial['transactions']);?></td></tr>
    </tbody></table></div></div>
  </section>
</div>
