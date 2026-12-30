<?php /* Filter fields shared by the desktop and mobile Selling, Cost & Profit Summary. */
$h = function($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$cls = $field_class ?? 'form-control'; $wrap = $wrap_class ?? 'mp-form-group'; ?>
<div class="<?= $wrap; ?>"><label for="period">Period</label><select class="<?= $cls; ?>" id="period">
  <option value="this_week">This week</option><option value="last_week">Last week</option><option value="this_month">This month</option><option value="last_month">Last month</option>
  <option value="this_year" selected>This year</option><option value="last_year">Last year</option><option value="custom">Custom dates</option></select></div>
<div class="<?= $wrap; ?>"><label for="from_date">From date</label><input type="date" class="form-control" id="from_date" name="from_date" value="<?= $h($scp_filters['from_date']); ?>" required></div>
<div class="<?= $wrap; ?>"><label for="to_date">To date</label><input type="date" class="form-control" id="to_date" name="to_date" value="<?= $h($scp_filters['to_date']); ?>" required></div>
<div class="<?= $wrap; ?>"><label for="group_by">Show by</label><select class="<?= $cls; ?>" id="group_by" name="group_by"><?php foreach($scp_groups as $k=>$v): ?><option value="<?= $h($k); ?>"<?= $k === $scp_filters['group_by'] ? ' selected' : ''; ?>><?= $h($v); ?></option><?php endforeach; ?></select></div>
<div class="<?= $wrap; ?>"><label for="scp_warehouse">Branch</label><select class="<?= $cls; ?>" id="scp_warehouse" name="warehouse_id"><option value="">All branches</option><?php foreach($scp_warehouses as $w): ?><option value="<?= (int)$w->id; ?>"><?= $h($w->warehouse_name); ?></option><?php endforeach; ?></select></div>
<div class="<?= $wrap; ?>"><label for="category_id">Category</label><select class="<?= $cls; ?>" id="category_id" name="category_id"><option value="">All categories</option><?php foreach($scp_categories as $c): ?><option value="<?= (int)$c->id; ?>"><?= $h(html_entity_decode($c->category_name, ENT_QUOTES, 'UTF-8')); ?></option><?php endforeach; ?></select></div>
<div class="<?= $wrap; ?>"><label for="scp_search">Search</label><input type="text" class="form-control" id="scp_search" name="search" maxlength="100" placeholder="Item name, item code or invoice"></div>
