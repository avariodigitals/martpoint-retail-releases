<div class="mp-page-head">
  <div>
    <h2>Tyre Finder</h2>
    <div class="mp-page-sub">Compare every brand you stock for a size or vehicle, then send the options to the customer</div>
  </div>
</div>
<div class="mp-card" style="margin-top:16px;"><div class="mp-card-body"><?php $this->load->view('tyre_finder_body', array('finder_mobile' => false)); ?></div></div>
<script>$(function(){ var link = $(".tyre_finder-active-li"); if (!link.length) return; $(".mp-nav-item.active").removeClass("active"); link.addClass("active").parents(".mp-nav-group").addClass("open"); });</script>
