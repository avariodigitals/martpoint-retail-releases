<div class="mp-page-head"><div><h2><?= htmlspecialchars($suite_title); ?></h2><div class="mp-page-sub"><?= htmlspecialchars($suite_sub); ?></div></div></div>
<?php foreach (array('success', 'error') as $kind): if ($this->session->flashdata($kind)): ?><p class="ts-notice is-<?= $kind; ?>" role="<?= $kind === 'error' ? 'alert' : 'status'; ?>"><?= htmlspecialchars($this->session->flashdata($kind)); ?></p><?php endif; endforeach; ?>
<link rel="stylesheet" href="<?= $theme_link; ?>css/tyre-suite.css?v=1">
<div class="ts"><?php $this->load->view($suite_body); ?></div>
<script src="<?= $theme_link; ?>js/tyre-suite.js?v=1" defer></script>
<script>$(function(){ var link = $(".<?= $suite_nav; ?>-active-li"); if (!link.length) return; $(".mp-nav-item.active").removeClass("active"); link.addClass("active").parents(".mp-nav-group").addClass("open"); });</script>
