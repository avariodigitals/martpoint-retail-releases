<div class="mp-page-head">
  <div>
    <h2>Update Customer Contact</h2>
    <div class="mp-page-sub">Cashiers can update the address and email only.</div>
  </div>
</div>

<?php if($this->session->flashdata('failed')): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('failed'), ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="mp-card">
  <div class="mp-card-body">
    <form method="post" action="<?= base_url('customers/cashier_contact_save'); ?>">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
      <input type="hidden" name="customer_id" value="<?= (int)$customer->id; ?>">
      <div class="form-group">
        <label>Customer Name</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars($customer->customer_name, ENT_QUOTES, 'UTF-8'); ?>" readonly>
      </div>
      <div class="form-group">
        <label>Mobile</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars($customer->mobile ?? '', ENT_QUOTES, 'UTF-8'); ?>" readonly>
      </div>
      <div class="form-group">
        <label for="customer-email">Email</label>
        <input type="email" class="form-control" id="customer-email" name="email" value="<?= htmlspecialchars($customer->email ?? '', ENT_QUOTES, 'UTF-8'); ?>">
      </div>
      <div class="form-group">
        <label for="customer-address">Address</label>
        <textarea class="form-control" id="customer-address" name="address" rows="3"><?= htmlspecialchars($customer->address ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Save Contact Details</button>
      <a href="<?= base_url('customers'); ?>" class="btn btn-default">Cancel</a>
    </form>
  </div>
</div>
