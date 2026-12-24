<?php
require_once APPPATH.'libraries/Demo_environment.php';
if (Demo_environment::current()): ?>
<div style="grid-column:1/-1;padding:10px 16px;background:#e9f5ef;color:#164c3b;text-align:center;position:relative;z-index:2">
  <a href="<?= base_url('demo_workspaces'); ?>" style="color:inherit;font-weight:600">Demo workspaces · choose an industry or start again</a>
</div>
<?php endif; ?>
