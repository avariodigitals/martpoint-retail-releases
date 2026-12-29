<?php $v = function ($k, $d = '') use ($old) { return htmlspecialchars((string)($old[$k] ?? $d), ENT_QUOTES, 'UTF-8'); }; ?>
<?php if ($error !== ''): ?><p class="ts-notice is-error" role="alert"><?= htmlspecialchars($error); ?></p><?php endif; ?>
<?php if (!$line): ?>
<form method="get" action="<?= base_url('tyre_suite/claim_new'); ?>" class="ts-search"><label class="ts-hide" for="sold-q">Find the sale</label><input id="sold-q" type="search" name="q" value="<?= htmlspecialchars($search); ?>" placeholder="Plate, phone, customer, invoice or DOT" autofocus><button type="submit" class="ts-btn is-main">Find</button></form>
<?php if ($search !== '' && !$found): ?><p class="ts-none">No tyre sale matches that. The claim must start from one of your own invoices.</p><?php endif; ?>
<?php foreach ($found as $f): $label = '<span><strong>'.(float)$f->qty.' x '.htmlspecialchars($f->item_name).'</strong><small>'.htmlspecialchars(implode(' · ', array_filter(array($f->customer_name, trim($f->make.' '.$f->model), $f->license_plate)))).'</small>'.($f->lots ? '<small>'.htmlspecialchars(implode(', ', $f->lots)).'</small>' : '').'</span><span class="ts-num">'.htmlspecialchars($f->sales_code).'<small>'.date('d M Y', strtotime($f->sales_date)).'</small></span>'; ?>
<?php if ($f->left > 0): ?><a class="ts-item" href="<?= base_url('tyre_suite/claim_new/'.(int)$f->id); ?>"><?= $label; ?></a><?php else: ?><div class="ts-item is-off"><?= $label; ?><small>Already returned or claimed</small></div><?php endif; ?>
<?php endforeach; ?>
<?php else: ?>
<div class="ts-card"><strong><?= htmlspecialchars($line->item_name); ?></strong><p class="ts-dim"><?= htmlspecialchars(implode(' · ', array_filter(array($line->customer_name, $line->license_plate, $line->sales_code, date('d M Y', strtotime($line->sales_date)))))); ?></p></div>
<?php if ($line->left <= 0): ?><p class="ts-none">Every tyre on that line was returned or is already in a claim.</p><?php else: ?>
<?= form_open_multipart('tyre_suite/claim_new/'.(int)$line->id, array('class' => 'ts-form', 'data-photos' => (int)$photo_limit)); ?>
  <fieldset><legend>What is wrong?</legend><div class="ts-picks"><?php foreach ($faults as $code => $name): ?><label><input type="radio" name="fault_code" value="<?= $code; ?>" required<?= ($old['fault_code'] ?? '') === $code ? ' checked' : ''; ?>><span><?= htmlspecialchars($name); ?></span></label><?php endforeach; ?></div></fieldset>
  <?php if ($line->lots): ?><fieldset><legend>DOT sold on this invoice</legend><div class="ts-picks"><?php foreach ($line->lots as $lot): ?><label><input type="radio" name="dot_pick" value="<?= htmlspecialchars($lot); ?>" data-fill="batch_lot"><span><?= htmlspecialchars($lot); ?></span></label><?php endforeach; ?></div></fieldset><?php endif; ?>
  <div class="ts-grid">
    <label>DOT on the tyre<input type="text" id="batch_lot" name="batch_lot" value="<?= $v('batch_lot'); ?>" maxlength="20" required placeholder="2324" aria-describedby="dot-help"><small id="dot-help">Last four digits: week, then year</small></label>
    <label>Tread left (mm)<input type="text" inputmode="decimal" name="tread_mm" value="<?= $v('tread_mm'); ?>" required placeholder="5.5"></label>
    <label>Tread when new (mm)<input type="text" inputmode="decimal" name="tread_new_mm" value="<?= $v('tread_new_mm'); ?>" placeholder="8.0"></label>
    <label>Number of tyres<input type="number" name="claim_qty" value="<?= $v('claim_qty', '1'); ?>" min="1" max="<?= (int)$line->left; ?>" required></label>
    <label>Mileage (km)<input type="text" inputmode="numeric" name="mileage" value="<?= $v('mileage'); ?>" maxlength="9"></label>
  </div>
  <label>What the customer said<textarea name="issue" rows="3" maxlength="2000"><?= $v('issue'); ?></textarea></label>
  <label>Photos (up to <?= (int)$photo_limit; ?>)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple><small>The damage, the DOT and the tread gauge</small></label>
  <button type="submit" class="ts-btn is-main">Open claim</button>
<?= form_close(); ?>
<?php endif; endif; ?>
