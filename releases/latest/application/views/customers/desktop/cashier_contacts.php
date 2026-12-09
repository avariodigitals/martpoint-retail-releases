<div class="mp-page-head">
  <div>
    <h2>Customer Contacts</h2>
    <div class="mp-page-sub">View customer details and update email or address.</div>
  </div>
</div>

<?php if($this->session->flashdata('success')): ?>
  <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success'), ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="mp-card">
  <div class="mp-card-body table-responsive">
    <table class="table table-striped table-hover">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Mobile</th>
          <th>Email</th>
          <th>Address</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($customers as $customer): ?>
        <tr>
          <td><?= htmlspecialchars($customer->customer_name, ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?= htmlspecialchars($customer->mobile ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?= htmlspecialchars($customer->email ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?= nl2br(htmlspecialchars($customer->address ?? '', ENT_QUOTES, 'UTF-8')); ?></td>
          <td>
            <a class="btn btn-primary btn-xs" href="<?= base_url('customers/cashier_contact_edit/'.(int)$customer->id); ?>">
              <i class="fa fa-edit"></i> Edit Contact
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($customers)): ?>
        <tr><td colspan="5" class="text-muted text-center">No customers found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
