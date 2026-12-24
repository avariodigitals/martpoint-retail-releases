<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint',ENT_QUOTES,'UTF-8'); ?> — Demo workspaces</title>
<style>body{margin:0;font-family:system-ui,sans-serif;background:#f7f8fa;color:#18212f;padding-bottom:130px}header{padding:20px;background:white;border-bottom:1px solid #ddd}header h1{font-size:22px;margin:6px 0}button{background:#155e50;color:white;border:0;border-radius:8px;font:inherit}.demo-launcher{margin:0!important;padding:20px!important}</style></head><body>
<header><div><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint',ENT_QUOTES,'UTF-8'); ?></div><h1>Demo workspaces</h1></header>
<?php $this->load->view('demo_workspaces',get_defined_vars()); ?>
<?php $this->load->view('mobile/bottom_nav',array('active'=>'more')); ?>
<?php $this->load->view('mobile/chat'); ?>
</body></html>
