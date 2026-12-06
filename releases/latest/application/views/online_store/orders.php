<?php $this->load->view('admin/desktop/_styles'); ?>
<?php $CI =& get_instance(); ?>
<?php
  $statusLabels = [
    'pending' => 'label-warning', 'paid' => 'label-success', 'processing' => 'label-info',
    'ready' => 'label-primary', 'completed' => 'label-success', 'cancelled' => 'label-danger'
  ];
  $paymentLabels = [
    'unpaid' => 'label-warning', 'paid' => 'label-success', 'partially_paid' => 'label-info',
    'failed' => 'label-danger', 'refunded' => 'label-default'
  ];
  $statuses = ['all'=>'All','pending'=>'Pending','paid'=>'Paid','processing'=>'Processing','ready'=>'Ready','completed'=>'Completed','cancelled'=>'Cancelled'];
?>
<style>
.os-filter-tabs{display:flex!important;gap:4px!important;background:var(--mp-surface)!important;border:1px solid var(--mp-border)!important;border-radius:10px!important;padding:4px!important;flex-wrap:wrap!important}
.os-filter-tabs a{border:none!important;background:none!important;padding:7px 14px!important;border-radius:7px!important;font-size:13px!important;font-weight:600!important;color:var(--mp-muted)!important;cursor:pointer!important;text-decoration:none!important;transition:all .12s ease!important}
.os-filter-tabs a:hover{color:var(--mp-ink)!important;text-decoration:none!important}
.os-filter-tabs a.active{background:var(--mp-primary)!important;color:#fff!important}
</style>

<div class="mp-page-head">
  <div>
    <h2><?= htmlspecialchars($page_title); ?></h2>
    <div class="mp-page-sub"><?= number_format((int)$total); ?> order(s) found</div>
  </div>
  <div>
  <div style="font-size:12px;font-weight:700;color:var(--mp-muted);margin:0 0 6px;">Order status</div>
  <div class="os-filter-tabs">
    <?php foreach($statuses as $key => $label): ?>
    <?php $query = array_filter($order_filters ?? [], 'strlen'); if($key !== 'all') $query['status'] = $key; if(($current_payment_status ?? 'all') !== 'all') $query['payment_status'] = $current_payment_status; ?>
    <a href="<?= base_url('online_store/orders'.($query ? '?' . http_build_query($query) : '')); ?>" class="<?= $current_status==$key ? 'active' : ''; ?>"><?= $label; ?></a>
    <?php endforeach; ?>
    <a href="<?= base_url('online_store/payment_statement'); ?>">MartPoint Pay Statement</a>
  </div>
  </div>
</div>

<div style="margin:0 0 14px;">
  <div style="font-size:12px;font-weight:700;color:var(--mp-muted);margin:0 0 6px;">Payment status</div>
  <div class="os-filter-tabs">
    <?php $paymentStatuses = ['all'=>'All payments','unpaid'=>'Unpaid','partially_paid'=>'Partially paid','paid'=>'Paid','failed'=>'Failed','refunded'=>'Refunded']; ?>
    <?php foreach($paymentStatuses as $key => $label): ?>
      <?php $query = array_filter($order_filters ?? [], 'strlen'); if(($current_status ?? 'all') !== 'all') $query['status'] = $current_status; if($key !== 'all') $query['payment_status'] = $key; ?>
      <a href="<?= base_url('online_store/orders'.($query ? '?' . http_build_query($query) : '')); ?>" class="<?= ($current_payment_status ?? 'all') === $key ? 'active' : ''; ?>"><?= $label; ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php $order_filters = $order_filters ?? array('from'=>'','to'=>''); $order_summary = $order_summary ?? array(); ?>
<form method="get" action="<?= base_url('online_store/orders'); ?>" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin:0 0 14px;padding:14px;background:var(--mp-surface);border:1px solid var(--mp-border);border-radius:10px;">
  <?php if(($current_status ?? 'all') !== 'all'): ?><input type="hidden" name="status" value="<?= htmlspecialchars($current_status, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
  <?php if(($current_payment_status ?? 'all') !== 'all'): ?><input type="hidden" name="payment_status" value="<?= htmlspecialchars($current_payment_status, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
  <div><label for="orders-from">Order date from</label><input id="orders-from" type="date" name="from" value="<?= htmlspecialchars($order_filters['from'], ENT_QUOTES, 'UTF-8'); ?>"></div>
  <div><label for="orders-to">Order date to</label><input id="orders-to" type="date" name="to" value="<?= htmlspecialchars($order_filters['to'], ENT_QUOTES, 'UTF-8'); ?>"></div>
  <button class="btn btn-primary btn-sm" type="submit"><i class="fa fa-filter"></i> Filter dates</button>
  <a class="btn btn-default btn-sm" href="<?= base_url('online_store/orders'); ?>">Clear all filters</a>
</form>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin:0 0 14px;">
  <div class="mp-table-wrap" style="padding:14px;"><small>Filtered orders</small><div style="font-size:20px;font-weight:700;"><?= number_format((int)($order_summary['order_count'] ?? $total)); ?></div></div>
  <div class="mp-table-wrap" style="padding:14px;"><small>Order value (base currency)</small><div style="font-size:20px;font-weight:700;"><?= htmlspecialchars($order_summary['currency'] ?? 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)($order_summary['order_total'] ?? 0), 2); ?></div></div>
  <div class="mp-table-wrap" style="padding:14px;"><small>Paid order value</small><div style="font-size:20px;font-weight:700;"><?= htmlspecialchars($order_summary['currency'] ?? 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)($order_summary['paid_total'] ?? 0), 2); ?></div></div>
  <div class="mp-table-wrap" style="padding:14px;"><small>Unpaid / failed value</small><div style="font-size:20px;font-weight:700;"><?= htmlspecialchars($order_summary['currency'] ?? 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)($order_summary['unpaid_total'] ?? 0), 2); ?></div></div>
</div>
<?php if(count($orders ?? array()) < (int)$total): ?><p class="text-muted">Showing the latest <?= number_format(count($orders)); ?> matching orders. Use the filters to narrow the results.</p><?php endif; ?>

<div class="mp-table-wrap">
  <div class="mp-card-head"><h3>Online Orders</h3></div>
  <div class="box-body">
    <div class="mp-dt-scroll">
      <table id="os-orders-table" class="table mp-dt-table" width="100%">
        <thead>
          <tr>
            <th>Order #</th><th>Date</th><th>Customer</th><th>Phone</th><th>Type</th>
            <th>Total</th><th>Payment</th><th>Order Status</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(!empty($orders)): foreach($orders as $o): ?>
          <tr>
            <td><a href="<?= base_url('online_store/order/'.$o->id); ?>"><strong><?= htmlspecialchars($o->order_code); ?></strong></a></td>
            <td data-order="<?= htmlspecialchars(date('Y-m-d H:i:s', strtotime((string)$o->created_at)), ENT_QUOTES, 'UTF-8'); ?>"><?= show_date($o->created_at); ?> <small class="row-meta"><?= date('H:i', strtotime($o->created_at)); ?></small></td>
            <td><?= htmlspecialchars($o->customer_name); ?></td>
            <td><?= htmlspecialchars($o->customer_phone); ?></td>
            <td><span class="label label-info"><?= ucfirst($o->order_type); ?></span></td>
            <td class="amt"><?= htmlspecialchars((string)($o->transaction_currency??$o->base_currency??'')); ?> <?= number_format((float)($o->transaction_grand_total??$o->grand_total),2); ?></td>
            <td><span class="label <?= $paymentLabels[$o->payment_status] ?? 'label-default'; ?>"><?= ucfirst(str_replace('_',' ',$o->payment_status)); ?></span></td>
            <td><span class="label <?= $statusLabels[$o->order_status] ?? 'label-default'; ?>"><?= ucfirst($o->order_status); ?></span></td>
            <td>
              <div class="mp-actions">
                <a href="<?= base_url('online_store/order/'.$o->id); ?>" class="mp-edit" title="View"><i class="fa fa-eye"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="9" class="mp-empty-state">No orders found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
$(document).ready(function(){
  $('#os-orders-table').DataTable({
    "aLengthMenu": [[10,25,50,100],[10,25,50,100]],
    dom: '<"row margin-bottom-12"<"col-sm-12"<"pull-left"l><"pull-right"fr>>>t<"row mp-dt-footer"<"col-sm-5"i><"col-sm-7"p>>',
    "order": [[1,"desc"]],
    "responsive": false,
    "columnDefs": [{ "targets": [8], "orderable": false }]
  });
});
</script>
<script>$(".online_store-orders-active-li").addClass("active").closest(".mp-nav-group").addClass("open");</script>
