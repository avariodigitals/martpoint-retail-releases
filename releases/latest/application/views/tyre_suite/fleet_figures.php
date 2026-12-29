<dl class="ts-sum">
  <div><dt>Brought forward</dt><dd><?= mp_format_money($st['opening']); ?></dd></div>
  <div><dt>Billed this month</dt><dd><?= mp_format_money($st['billed']); ?></dd></div>
  <div><dt>Paid and credited</dt><dd><?= mp_format_money($st['credited']); ?></dd></div>
  <div class="is-total"><dt>Balance due</dt><dd><?= mp_format_money($st['closing']); ?></dd></div>
</dl>
<?php foreach ($st['groups'] as $g): ?>
<section class="ts-vehicle">
  <h3><span><?= htmlspecialchars($g['label']); ?></span><span><?= mp_format_money($g['total']); ?></span></h3>
  <p class="ts-dim"><?= mp_format_money($g['year']); ?> so far in <?= substr($st['from'], 0, 4); ?></p>
  <?php foreach ($g['invoices'] as $i): ?>
  <div class="ts-line">
    <span><b><?= htmlspecialchars($i->sales_code); ?></b> <?= date('d M', strtotime($i->sales_date)); ?><?= $i->warehouse_name ? ', '.htmlspecialchars($i->warehouse_name) : ''; ?><?php foreach ($i->lines as $line): ?><small><?= htmlspecialchars($line); ?></small><?php endforeach; ?></span>
    <span class="ts-num"><?= mp_format_money($i->grand_total); ?><?php $due = (float)$i->grand_total - (float)$i->paid_amount; ?><small><?= $due <= 0.5 ? 'Paid' : mp_format_money($due).' unpaid today'; ?></small></span>
  </div>
  <?php endforeach; ?>
  <?php if (!$g['invoices']): ?><p class="ts-dim">Nothing bought this month.</p><?php endif; ?>
</section>
<?php endforeach; ?>
<?php if ($st['credits']): ?>
<section class="ts-vehicle"><h3><span>Payments and credits</span><span><?= mp_format_money($st['credited']); ?></span></h3>
  <?php foreach ($st['credits'] as $c): ?><div class="ts-line"><span><?= date('d M', strtotime($c['date'])); ?> <?= htmlspecialchars($c['description']); ?><small><?= htmlspecialchars($c['reference']); ?></small></span><span class="ts-num"><?= $c['debit'] > 0 ? '-' : ''; ?><?= mp_format_money($c['credit'] ?: $c['debit']); ?></span></div><?php endforeach; ?>
</section>
<?php endif; ?>
