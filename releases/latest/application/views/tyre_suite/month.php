<?php $prev = date('Y-m', strtotime($month.'-01 -1 month')); $next = date('Y-m', strtotime($month.'-01 +1 month')); $extra = !empty($search) ? '&q='.rawurlencode($search) : ''; ?>
<nav class="ts-month" aria-label="Month">
  <a class="ts-btn" href="<?= base_url($month_url.'?month='.$prev.$extra); ?>" aria-label="Previous month"><i class="fa fa-chevron-left" aria-hidden="true"></i></a>
  <strong><?= date('F Y', strtotime($month.'-01')); ?></strong>
  <?php if ($next <= date('Y-m')): ?><a class="ts-btn" href="<?= base_url($month_url.'?month='.$next.$extra); ?>" aria-label="Next month"><i class="fa fa-chevron-right" aria-hidden="true"></i></a><?php else: ?><span class="ts-btn is-off" aria-hidden="true"><i class="fa fa-chevron-right"></i></span><?php endif; ?>
</nav>
