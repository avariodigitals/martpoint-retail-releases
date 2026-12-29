<?php
$stages = array('waiting' => array('Waiting', 'No car is waiting.', 'Start work'), 'in_progress' => array('In progress', 'No car is being worked on.', 'Mark ready'), 'ready' => array('Ready to go', 'No car is ready yet.', 'Hand over'));
$wait = function ($m) { return $m < 60 ? $m.' min' : ($m < 1440 ? floor($m / 60).' h '.($m % 60).' min' : floor($m / 1440).(floor($m / 1440) == 1 ? ' day' : ' days')); };
$unpaid = array(); foreach ($bay as $jobs) foreach ($jobs as $j) if (!(int)$j->sales_id) $unpaid[] = $j;
?>
<div class="ts-board">
<?php foreach ($stages as $stage => $words): ?>
  <section class="ts-lane is-<?= $stage; ?>">
    <h3><?= $words[0]; ?> <span><?= count($bay[$stage]); ?></span></h3>
    <?php if (!$bay[$stage]): ?><p class="ts-none"><?= $words[1]; ?></p><?php endif; ?>
    <?php foreach ($bay[$stage] as $j): $title = $j->reg ?: ($j->car ?: ($j->who ?: 'Car')); ?>
    <article class="ts-job">
      <header><strong><?= htmlspecialchars($title); ?></strong><span class="<?= $stage === 'waiting' && $j->minutes >= 45 ? 'is-late' : ''; ?>"><?= $wait($j->minutes); ?></span></header>
      <p><?= htmlspecialchars(implode(', ', array_filter(array($j->reg ? $j->car : '', $title === $j->who ? '' : (string)$j->who)))); ?></p>
      <p class="ts-work"><?= htmlspecialchars($j->work); ?></p>
      <?php $facts = array_filter(array($j->technician_name, $j->bay ? 'Bay '.$j->bay : '', count($bay_branches) > 1 && !$bay_branch ? $j->warehouse_name : '')); if ($facts): ?><p class="ts-dim"><?= htmlspecialchars(implode(' · ', $facts)); ?></p><?php endif; ?>
      <?php if ($j->note): ?><p class="ts-dim"><?= htmlspecialchars($j->note); ?></p><?php endif; ?>
      <p class="ts-pay"><?php if (!(int)$j->sales_id): ?><b class="is-owing">No invoice yet</b><?php elseif ((float)$j->owing > 0.5): ?><b class="is-owing"><?= mp_format_money($j->owing); ?> to pay</b> <?= htmlspecialchars($j->sales_code); ?><?php else: ?><b class="is-paid">Paid</b> <?= htmlspecialchars($j->sales_code); ?><?php endif; ?></p>
      <?php if ($bay_can_edit): ?>
      <div class="ts-row">
        <?= form_open('tyre_suite/bay_move/'.(int)$j->id); ?><input type="hidden" name="branch" value="<?= (int)$bay_branch; ?>"><button type="submit" name="move" value="next" class="ts-btn is-main"><?= $words[2]; ?></button><?= form_close(); ?>
        <?php if ($j->link !== ''): ?><a class="ts-btn" href="<?= htmlspecialchars($j->link, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      </div>
      <details class="ts-more"><summary>Fitter and details</summary>
        <?= form_open('tyre_suite/bay_details/'.(int)$j->id, array('class' => 'ts-form')); ?>
          <input type="hidden" name="branch" value="<?= (int)$bay_branch; ?>">
          <fieldset><legend>Fitter</legend><div class="ts-picks is-small"><?php foreach ($bay_people as $id => $name): ?><label><input type="radio" name="technician_id" value="<?= $id; ?>"<?= (int)$j->technician_id === $id ? ' checked' : ''; ?>><span><?= htmlspecialchars($name); ?></span></label><?php endforeach; ?></div></fieldset>
          <div class="ts-grid is-two">
            <label>Bay<input type="text" name="bay" maxlength="20" value="<?= htmlspecialchars((string)$j->bay); ?>"></label>
            <label>Mileage (km)<input type="text" inputmode="numeric" name="mileage" maxlength="9" value="<?= $j->mileage ? (int)$j->mileage : ''; ?>"<?= (int)$j->last_mileage ? ' placeholder="Last '.number_format((int)$j->last_mileage).'"' : ''; ?>></label>
          </div>
          <label>Note<input type="text" name="note" maxlength="500" value="<?= htmlspecialchars((string)$j->note); ?>"></label>
          <button type="submit" class="ts-btn">Save</button>
          <?php if ((int)$j->sales_id && $j->source === 'sale'): foreach ($unpaid as $u): if ((int)$u->warehouse_id !== (int)$j->warehouse_id) continue; ?>
          <button type="submit" name="same_as" value="<?= (int)$u->id; ?>" class="ts-link">Same car as <?= htmlspecialchars($u->reg ?: $u->who); ?></button>
          <?php endforeach; endif; ?>
        <?= form_close(); ?>
        <?= form_open('tyre_suite/bay_move/'.(int)$j->id, array('class' => 'ts-row')); ?><input type="hidden" name="branch" value="<?= (int)$bay_branch; ?>">
          <?php if ($stage !== 'waiting'): ?><button type="submit" name="move" value="back" class="ts-link">Move back</button><?php endif; ?>
          <button type="submit" name="move" value="remove" class="ts-link is-bad">Not fitting, take off</button>
        <?= form_close(); ?>
      </details>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
</div>
