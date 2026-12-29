<?php $this->load->view('tyre_suite/month', array('month_url' => 'tyre_suite/fleet/'.(int)$customer->id)); ?>
<div class="ts-row ts-tools">
  <a class="ts-btn is-main" href="<?= base_url('tyre_suite/fleet/'.(int)$customer->id.'?month='.$month.'&print=1'); ?>" target="_blank" rel="noopener">Print or save as PDF</a>
  <?php if ($share !== ''): ?><a class="ts-btn" href="<?= htmlspecialchars($share, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Send summary on WhatsApp</a><?php endif; ?>
</div>
<?php $this->load->view('tyre_suite/fleet_figures'); ?>
