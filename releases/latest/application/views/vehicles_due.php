<?php $this->load->helper('form'); ?>
<div class="mp-page-head">
  <div>
    <h2>Vehicles Due Back</h2>
    <div class="mp-page-sub">Customers to call back for a tyre check, new tyres or a service</div>
  </div>
  <a href="<?= base_url('automobile/reminders'); ?>" class="mp-card-link" style="margin-left:auto;">Reminder settings</a>
</div>
<?php include APPPATH . 'views/comman/code_flashdata.php'; ?>
<div class="mp-card" style="margin-top:16px;"><div class="mp-card-body"><?php $this->load->view('vehicles_due_body'); ?></div></div>
<script>$(function(){ var link = $(".automobile-due-active-li"); if (!link.length) return; $(".mp-nav-item.active").removeClass("active"); link.addClass("active").parents(".mp-nav-group").addClass("open"); });</script>
