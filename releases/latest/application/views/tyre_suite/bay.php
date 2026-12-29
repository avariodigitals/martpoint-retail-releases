<?php if (count($bay_branches) > 1): ?>
<nav class="ts-chips" aria-label="Branch">
  <a href="<?= base_url('tyre_suite/bay'); ?>" class="<?= $bay_branch ? '' : 'is-on'; ?>">All branches</a>
  <?php foreach ($bay_branches as $id => $name): ?><a href="<?= base_url('tyre_suite/bay?branch='.$id); ?>" class="<?= $bay_branch === $id ? 'is-on' : ''; ?>"><?= htmlspecialchars($name); ?></a><?php endforeach; ?>
</nav>
<?php endif; ?>
<?php if ($bay_can_edit): ?>
<details class="ts-add">
  <summary><i class="fa fa-plus" aria-hidden="true"></i> Add a car that has not paid yet</summary>
  <?= form_open('tyre_suite/bay_add', array('class' => 'ts-form')); ?>
    <input type="hidden" name="branch" value="<?= (int)$bay_branch; ?>">
    <div class="ts-grid">
      <label>Plate number<input type="text" name="plate" maxlength="50" autocomplete="off" autocapitalize="characters"></label>
      <label>Customer name<input type="text" name="customer_name" maxlength="150" autocomplete="off"></label>
      <label>Phone<input type="tel" name="phone" maxlength="30" autocomplete="off"></label>
    </div>
    <fieldset><legend>What is it here for?</legend><div class="ts-picks">
      <?php foreach ($bay_services as $s): $label = trim(preg_replace('/\s*\(per [a-z]+\)/i', '', $s['name'])); ?><label><input type="checkbox" name="work[]" value="<?= htmlspecialchars($label); ?>"><span><?= htmlspecialchars($label); ?></span></label><?php endforeach; ?>
    </div></fieldset>
    <label>Anything else<input type="text" name="other_work" maxlength="120" autocomplete="off"></label>
    <?php if (count($bay_branches) > 1): ?>
    <fieldset><legend>Branch</legend><div class="ts-picks"><?php foreach ($bay_branches as $id => $name): ?><label><input type="radio" name="warehouse_id" value="<?= $id; ?>"<?= $id === $bay_home ? ' checked' : ''; ?>><span><?= htmlspecialchars($name); ?></span></label><?php endforeach; ?></div></fieldset>
    <?php else: ?><input type="hidden" name="warehouse_id" value="<?= (int)$bay_home; ?>"><?php endif; ?>
    <button type="submit" class="ts-btn is-main">Add to board</button>
  <?= form_close(); ?>
</details>
<?php endif; ?>
<div id="bay-board" data-refresh="<?= base_url('tyre_suite/bay?part=1'.($bay_branch ? '&branch='.$bay_branch : '').($suite_phone ? '&mobile=1' : '')); ?>"><?php $this->load->view('tyre_suite/bay_board'); ?></div>
<p class="ts-foot">Cars join the board when a sale includes a fitting service, or tyres for a named vehicle.</p>
