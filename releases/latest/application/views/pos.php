<!DOCTYPE html>
<html>

<head>
<!-- TABLES CSS CODE -->
<?php include"comman/code_css.php"; ?>
<!-- iCheck -->
  <link rel="stylesheet" href="<?php echo $theme_link; ?>plugins/iCheck/square/blue.css">
  <link rel="stylesheet" href="<?= base_url('theme/css/pos.css') ?>">
  <!-- MartPoint Retail Reskin -->
  <link rel="stylesheet" href="<?php echo $theme_link; ?>dist/css/martpoint-reskin.css?v=29">
</head>

<!-- ADD THE CLASS layout-top-nav TO REMOVE THE SIDEBAR. -->
<body class="hold-transition skin-blue layout-top-nav">
  <?php $CI =& get_instance(); ?>
<div class="wrapper">
  
  
  <header class="main-header">
    <nav class="navbar navbar-static-top">
      <div class="container">
        <div class="navbar-header">
          <a href="<?php echo $base_url; ?>dashboard" class="navbar-brand" title="<?= htmlspecialchars($this->session->userdata('store_name') ?? 'Go to Dashboard!'); ?>"><b class="hidden-xs"><?= $this->session->userdata('store_name'); ?></b><b class="hidden-lg">MP</b></a>
          <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar-collapse">
            <i class="fa fa-bars"></i>
          </button>
        </div>

        <!-- Collect the nav links, forms, and other content for toggling -->
        <div class="collapse navbar-collapse pull-left" id="navbar-collapse">
          <ul class="nav navbar-nav">
            <?php if($CI->permissions('sales_view')) { ?>
            <li class=""><a href="<?php echo $base_url; ?>sales" title="View Sales List!"><i class="fa fa-list text-yellow" ></i> <span><?= $this->lang->line('sales_list'); ?></span></a></li>
            <?php } ?>
            <?php if($CI->permissions('sales_add')) { ?>
            <li class=""><a href="<?php echo $base_url; ?>pos" title="Create New POS Invoice"><i class="fa fa-calculator text-yellow " ></i> <span><?= $this->lang->line('new_invoice'); ?></span></a></li>
            <?php } ?>
          </ul>
        </div>
        <!-- /.navbar-collapse -->
        <!-- Navbar Right Menu -->
        <div class="navbar-custom-menu">
          <ul class="nav navbar-nav">
            
            <!-- User Account Menu -->
            <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown" title="Click To View Hold Invoices">
             
              <span class=""><?= $this->lang->line('hold_list'); ?></span>
              <span class="label label-danger hold_invoice_list_count"><?=$tot_count?></span>
            </a>

            <ul class="dropdown-menu dropdown-width-lg">
              
              <!-- Menu Body -->
              <li class="user-body">
                <div class="row">
                  <div class="col-xs-12 text-center " style="max-height:300px;overflow-y: scroll;">
                    <table class="table table-bordered" width="100%">
                      <thead>
                      <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Ref.ID</th>
                        <th>Action</th>
                      </tr>
                      </thead>
                      <tbody id="hold_invoice_list" >
                       <?=$result?>
                      </tbody>
                    </table>
                  </div>
                </div>
                <!-- /.row -->
              <!--</li>-->
            </ul>
          </li>

            <!-- Messages: style can be found in dropdown.less-->
            <li class="hidden-xs" id="fullscreen"><a title="Fullscreen On/Off"><i class="fa fa-tv text-white" ></i> </a></li>
            <?php if(empty($attendance_exempt)): ?>
            <li class="text-center" id="clockInBtnWrap">
              <a id="clockInBtn" title="Clock In" href="#"><i class="fa fa-clock-o text-yellow"></i><b class="hidden-xs"> Clock In</b></a>
            </li>
            <?php endif; ?>
            <?php if(!empty($can_manage_shifts)): ?>
            <li class="text-center" id="shiftBtnWrap">
              <?php if(!empty($open_shift)): ?>
              <a id="closeShiftBtn" title="Close Shift &amp; Count Cash" href="javascript:void(0)" data-toggle="modal" data-target="#closeShiftModal" style="position:relative;">
                <i class="fa fa-money text-red"></i><b class="hidden-xs"> Close Shift</b>
                <span style="position:absolute;top:4px;right:4px;background:#e74c3c;color:#fff;font-size:9px;font-weight:700;padding:1px 5px;border-radius:8px;">!</span>
              </a>
              <?php else: ?>
              <a id="openShiftBtn" title="Open Cashier Shift" href="javascript:void(0)" data-toggle="modal" data-target="#openShiftModal">
                <i class="fa fa-play-circle text-green"></i><b class="hidden-xs"> Open Shift</b>
              </a>
              <?php endif; ?>
            </li>
            <?php endif; ?>
            <li class="text-center">
              <a id="syncOfflineBtn" title="Sync Items for Offline Use" href="#" style="position:relative;">
                <i class="fa fa-refresh text-yellow"></i><b class="hidden-xs"> Sync</b>
                <span id="pendingSalesBadge" style="display:none;position:absolute;top:4px;right:4px;background:#e74c3c;color:#fff;font-size:9px;font-weight:700;padding:1px 4px;border-radius:8px;min-width:14px;text-align:center;">0</span>
              </a>
            </li>
            <li class="text-center" id="retrySalesLi" style="display:none;">
              <a id="retrySalesBtn" title="Retry Queued Sales Now" href="#"><i class="fa fa-cloud-upload text-yellow"></i><b class="hidden-xs"> Retry</b></a>
            </li>
            <li class="text-center">
              <a id="clearCacheBtn" title="Clear Offline Cache" href="#"><i class="fa fa-trash-o text-yellow"></i><b class="hidden-xs"> Clear</b></a>
            </li>
            <li class="text-center" id="offlineBadgeLi" style="display:none;">
              <a href="#" style="background:linear-gradient(135deg,#ff6b6b 0%,#ee5a5a 100%) !important;color:#fff !important;cursor:default;border-radius:20px;padding:6px 14px;margin:8px 2px;box-shadow:0 2px 8px rgba(238,90,90,0.35);font-size:12px;letter-spacing:0.5px;">
                <i class="fa fa-wifi" style="color:#fff;margin-right:4px;"></i><b class="hidden-xs" style="font-weight:600;">OFFLINE</b>
              </a>
            </li>
            <li class="text-center" id="">
            <a title="Dashboard" href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard text-yellow" ></i><b class="hidden-xs"><?= $this->lang->line('dashboard'); ?></b></a>
          </li>

            <!-- User Account Menu -->
            <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="<?php echo get_profile_picture(); ?>" class="user-image" alt="User Image">
              <span class="hidden-xs"><?php print ucfirst($this->session->userdata('display_name')); ?></span>
            </a>

            <ul class="dropdown-menu">
              <!-- User image -->
              <li class="user-header">
                <img src="<?php echo get_profile_picture(); ?>" class="img-circle" alt="User Image">

                <p>
                 <?php print ($this->session->userdata('display_name')); ?>
                  <small>Year <?=date("Y");?></small>
                  <small class='text-uppercase text-bold'>Role: <?=$this->session->userdata('role_name');?></small>
                </p>
              </li>
              <!-- Menu Body -->
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-left">
                  <a href="<?php echo $base_url; ?>users/edit/<?= $this->session->userdata('inv_userid'); ?>" class="btn btn-default btn-flat">Profile</a>
                </div>
                <div class="pull-right">
                  <a href="<?php echo $base_url; ?>logout" class="btn btn-default btn-flat">Sign out</a>
                </div>
              </li>
            </ul>
          </li>
          </ul>
        </div>
        <!-- /.navbar-custom-menu -->
      </div>
      <!-- /.container-fluid -->
    </nav>
  </header>

  <?php $css = ($this->session->userdata('language')=='Arabic' || $this->session->userdata('language')=='Urdu') ? 'margin-right: 0 !important;': '';?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper" style="<?=$css;?>">
    <!-- Content Header (Page header) -->
   <!--  <section class="content-header">
      <h1>
        General Form Elements
        <small>Preview</small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="#">Forms</a></li>
        <li class="active">General Elements</li>
      </ol>
    </section> -->

    <?php if(!empty($needs_clock_in)): ?>
    <div class="callout callout-warning" id="posClockInBanner" style="margin:10px 15px 0 15px;border-radius:8px;">
      <h4><i class="fa fa-clock-o"></i> Clock In Required</h4>
      <p>You must <strong>clock in</strong> before you can process sales. <button type="button" class="btn btn-xs btn-warning" onclick="$('#clockInBtn').trigger('click');"><i class="fa fa-sign-in"></i> Clock In Now</button></p>
    </div>
    <?php endif; ?>

    <?php if(!empty($can_manage_shifts) && empty($open_shift) && empty($needs_clock_in)): ?>
    <div class="callout callout-info" id="posOpenShiftBanner" style="margin:10px 15px 0 15px;border-radius:8px;border-left:4px solid #3C8DBC;background:#F0F7FF;">
      <h4 style="margin-top:0;"><i class="fa fa-play-circle"></i> Open Your Cashier Shift</h4>
      <p style="margin-bottom:8px;">Count your opening float and open a shift to start tracking sales against your till. You'll reconcile (count vs expected) when you close.</p>
      <a href="javascript:void(0)" data-toggle="modal" data-target="#openShiftModal" class="btn btn-sm btn-primary" style="border-radius:6px;"><i class="fa fa-play"></i> Open Shift Now</a>
      <button type="button" class="btn btn-sm btn-default pull-right" onclick="$('#posOpenShiftBanner').slideUp();" style="border-radius:6px;">Dismiss</button>
    </div>
    <?php elseif(!empty($can_manage_shifts) && !empty($open_shift)): ?>
    <div class="callout callout-danger" id="posCloseShiftBanner" style="margin:10px 15px 0 15px;border-radius:8px;border-left:4px solid #DD4B39;background:#FFF5F5;">
      <h4 style="margin-top:0;"><i class="fa fa-money"></i> Shift Open — Reconcile Before Closing</h4>
      <p style="margin-bottom:8px;">You have an open shift <strong><?=htmlspecialchars($open_shift->shift_code);?></strong> with opening float <strong><?=store_number_format($open_shift->opening_float);?></strong>. Count your cash and close the shift when you're done.</p>
      <a href="javascript:void(0)" data-toggle="modal" data-target="#closeShiftModal" class="btn btn-sm btn-danger" style="border-radius:6px;"><i class="fa fa-lock"></i> Close Shift &amp; Count Cash</a>
      <button type="button" class="btn btn-sm btn-default pull-right" onclick="$('#posCloseShiftBanner').slideUp();" style="border-radius:6px;">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- **********************MODALS***************** -->
    <?php include"modals/modal_customer.php"; ?>
    <?php include"modals/modal_sales_item.php"; ?>
    <?php include"modals/modal_item.php"; ?>
    <?php include"modals/modal_item_or_service.php"; ?>
    
    <?php /*include"modals/modal_service.php";*/ ?>

    
    <!-- **********************MODALS END***************** -->
    <!-- Main content -->
    <section class="content">
      <div class="row">
        <!-- left column -->
        <div class="col-md-7">
         
          <!-- general form elements -->
          <div class="box box-primary">
            <!-- form start -->
            <form class="form-horizontal" id="pos-form" >
            <div class="box-header with-border" style="padding-bottom: 0px;">
              <div class="row" >
                <div class="col-md-12" >
               
                  
                <?php if(isset($sales_id)): ?>
                  <?php if($CI->permissions('sales_add')) { ?>
                  <div class="col-md-4 pull-right">
                    <a href='<?= $base_url;?>pos' class="btn btn-primary pull-right">New Invoice</a>
                  </div>
                  <?php } ?>
                <?php endif; ?>
                
              </div>
              </div>
               
            
            
            
          </div>
            <!-- /.box-header -->
            
              <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
              <input type="hidden" value='0' id="hidden_rowcount" name="hidden_rowcount">
              <input type="hidden" value='' id="hidden_invoice_id" name="hidden_invoice_id">
              <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
              <input type="hidden" id="pos_till_account_id" value="<?php echo $till_account_id; ?>">
              <input type="hidden" class="scroll_or_not" value="true">
<script>
var mp_staff_list = <?= json_encode(array_map(function($s){ return ['id'=>$s->id, 'name'=>$s->username]; }, $staff_list ?? [])); ?>;
var mp_service_staff_map = <?= json_encode($service_staff_map ?? []); ?>;
</script>


              
              <input type="hidden" value='' id="walk_in_customer_name" value="<?=get_walk_in_customer_name();?>">
              
              <!-- **********************MODALS***************** -->
             <?php include"modals_pos_payment/modal_payments_multi.php"; ?>

             <?php include"modals/modal_terms.php"; ?>

              <!-- **********************MODALS END***************** -->
              <!-- **********************MODALS***************** -->
              <div class="modal fade" id="discount-modal" tabindex='-1'>
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title">Set Discount</h4>
                    </div>
                    <div class="modal-body">
                      
                        <div class="row">
                          <div class="col-md-6">
                            <div class="box-body">
                              <div class="form-group">
                                <label for="discount_input">Discount</label>
                                <input type="text" class="form-control" id="discount_input" name="discount_input" placeholder="" value="0">
                              </div>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="box-body">
                              <div class="form-group">
                                <label for="discount_type">Discount Type</label>
                                <select class="form-control" id='discount_type' name="discount_type">
                                  <option value='in_percentage'>Per%</option>
                                  <option value='in_fixed'>Fixed</option>
                                </select>
                              </div>
                            </div>
                          </div>
                        </div>
                     
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-warning" data-dismiss="modal">Close</button>
                      <button type="button" class="btn btn-primary discount_update">Update</button>
                    </div>
                  </div>
                  <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
              </div>
              <!-- /.modal -->
              <!-- **********************MODALS END***************** -->
              <div class="box-body">                
              <!-- Store Code -->
              <?php $store_id=''; ?>
            <?php 
             /*if(store_module() && is_admin()) {$this->load->view('store/store_code',array('show_store_select_box_2'=>true,'store_id'=>$store_id)); }else{*/
                echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>";
              echo "<input type='hidden' name='store_name' id='store_name' value='".$this->session->userdata('store_name')."'>";
              /*}*/
              ?>
            <!-- Store Code end -->


              <details class="mp-sale-help" style="margin:0 0 12px;padding:10px 14px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;">
                <summary style="cursor:pointer;color:#174ea6;font-weight:700;"><i class="fa fa-question-circle" aria-hidden="true"></i> How to complete a sale</summary>
                <ol style="margin:8px 0 0;padding-left:22px;line-height:1.6;">
                  <li>Select a customer or keep Walk-in Customer.</li>
                  <li>Scan or search for an item, then add it to the cart and review quantities.</li>
                  <li>Check discounts and totals, then choose Pay to record the payment.</li>
                </ol>
              </details>
              <div class="martpoint-pos-header-grid">
                <div class="mp-col-left">
                  <div class="input-group" data-toggle="tooltip" title="Branch">
                    <span class="input-group-addon"><i class="fa fa-building text-red"></i></span>
                     <select class="form-control select2" id="posOutletSelector" name="warehouse_id"  style="width: 100%;"  >
                          <?php if (!empty($warehouse_options)): ?>
                            <?php foreach ($warehouse_options as $outlet): ?>
                              <option value="<?= (int)$outlet['id']; ?>" <?= (int)$warehouse_id === (int)$outlet['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($outlet['warehouse_name']); ?></option>
                            <?php endforeach; ?>
                          <?php else: ?>
                            <?= get_warehouse_select_list($warehouse_id,get_current_store_id()); ?>
                          <?php endif; ?>
                      </select>
                  </div>
                  <div class="input-group" data-toggle="tooltip" title="<?= mp_label('customer'); ?>">
                    <span class="input-group-addon"><i class="fa fa-user"></i></span>
                     <select class="form-control select2" id="customer_id" name="customer_id"  style="width: 100%;"  >
                      </select>
                    <span class="input-group-addon pointer" data-toggle="modal" data-target="#customer-modal" title="New <?= mp_label('customer'); ?>?"><i class="fa fa-user-plus text-primary fa-lg"></i></span>
                  </div>
                  <div id="pos_customer_contact_summary" style="font-size:12px;color:#64748b;margin:3px 0 5px;"></div>
                  <div class="form-group" style="margin-top:5px;<?= mp_feature_enabled('pos_customer_address') ? '' : 'display:none;'; ?>">
                    <label for="customer_address">Customer Address</label>
                    <textarea class="form-control" id="customer_address" name="customer_address" rows="2" placeholder="Enter customer address"></textarea>
                    <input type="hidden" id="customer_address_loaded" name="customer_address_loaded" value="0">
                  </div>
                  <div class="form-group" style="margin-top:5px;<?= mp_feature_enabled('pos_customer_email') ? '' : 'display:none;'; ?>">
                    <label for="customer_email">Customer Email</label>
                    <input class="form-control" id="customer_email" type="email" readonly placeholder="No email on file">
                  </div>
                  <?php if(!empty($is_restaurant) && !empty($tables)): ?>
                  <div class="input-group" style="margin-top:4px;" data-toggle="tooltip" title="Table">
                    <span class="input-group-addon"><i class="fa fa-table text-success"></i></span>
                    <select class="form-control select2" id="table_id" name="table_id" style="width:100%;">
                      <option value="0">No Table</option>
                      <?php foreach($tables as $t): ?>
                      <option value="<?= (int)$t->id; ?>"><?= htmlspecialchars($t->table_name); ?><?= !empty($t->zone) ? ' (' . htmlspecialchars($t->zone) . ')' : ''; ?> — <?= (int)$t->capacity; ?> seats</option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <?php endif; ?>
                  <?php if(!empty($pos_vehicle_picker)): ?>
                  <div class="input-group" style="margin-top:4px;" data-toggle="tooltip" title="Fit this sale to one of the customer's vehicles">
                    <span class="input-group-addon"><i class="fa fa-car text-info"></i></span>
                    <select class="form-control" id="vehicle_id" name="vehicle_id" style="width:100%;">
                      <?php if(!empty($sale_vehicle)): ?>
                      <option value="<?= (int)$sale_vehicle['id']; ?>" selected><?= htmlspecialchars($sale_vehicle['label']); ?></option>
                      <?php else: ?>
                      <option value="0">No vehicle</option>
                      <?php endif; ?>
                    </select>
                  </div>
                  <?php endif; ?>
                  <div id="walkin-warning" class="alert alert-warning" style="display:none;margin-top:6px;padding:6px 10px;font-size:12px;">
                    <i class="fa fa-exclamation-triangle"></i> <strong>Walk-in <?= mp_label('customer'); ?>:</strong> Must pay in full — any payment method allowed. Credit is not allowed.
                  </div>
                  <div id="membership-badge" class="alert alert-success" style="display:none;margin-top:6px;padding:6px 10px;font-size:12px;">
                    <i class="fa fa-id-card"></i> <strong>Member:</strong> <span id="membership-plan-name"></span> — <span class="text-bold" id="membership-discount"></span>
                  </div>
                  <div class="input-group" style="margin-top:4px;" data-toggle="tooltip" title="Scan <?= mp_label('customer'); ?> ID Card">
                    <span class="input-group-addon"><i class="fa fa-id-card-o text-primary"></i></span>
                    <input type="text" class="form-control" placeholder="Scan <?= strtolower(mp_label('customer')); ?> barcode or type ID" id="customer_barcode_scan" onkeydown="if(event.keyCode==13){event.preventDefault();fetchCustomerByBarcode();}">
                    <span class="input-group-addon pointer" onclick="fetchCustomerByBarcode()" title="Fetch <?= mp_label('customer'); ?>"><i class="fa fa-search text-primary"></i></span>
                  </div>
                    <span class="customer_points text-success" style="display: none;"></span>
                    <lable><?= $this->lang->line('previous_due'); ?> :<label class="customer_previous_due text-red" style="font-size: 18px;"><?=store_number_format(0)?></label></lable>
                    <div id="loyalty_customer_info" style="margin-top:6px;font-size:12px;display:none;">
                      <span class="label label-info" id="customer_tier_display">Bronze</span>
                      <span class="text-success"><i class="fa fa-star"></i> <span id="customer_points_display">0</span> pts</span>
                      <span class="text-warning"><i class="fa fa-credit-card"></i> <span id="customer_store_credit_display">0</span> Credit</span>
                      <span class="text-maroon"><i class="fa fa-ticket"></i> <span id="customer_gift_card_display">0</span> Gift</span>
                      <button type="button" class="btn btn-xs btn-info" id="btnViewBenefits" style="display:none;margin-left:6px;" onclick="showCustomerBenefits()">Benefits</button>
                    </div>
                </div>
                <div class="mp-col-middle">
                  <div class="input-group" data-toggle="tooltip" title="Invoice Initial Code">
                    <span class="input-group-addon"><i class="fa fa-th-list"></i></span>
                     <input type="text" class="form-control" placeholder="Invioce Initial Code" id="init_code" name="init_code" value="<?= $init_code ?>">
                  </div>
                  <div class="input-group" data-toggle="tooltip" title="Select Items">
                    <span class="input-group-addon"><i class="fa fa-barcode"></i></span>
                     <input type="text" class="form-control" placeholder="Item name / Barcode / IMEI / Serial / Itemcode" id="item_search">
                     <span class="input-group-addon pointer show_item_service" title="New Item?"><i class="fa fa-plus text-primary fa-lg"></i></span>
                  </div>
                  <div class="input-group" style="margin-top:4px;" data-toggle="tooltip" title="Price Type">
                    <span class="input-group-addon"><i class="fa fa-tag"></i></span>
                    <select class="form-control" id="price_type" name="price_type" style="width:100%;">
                      <?php if(!empty($is_restaurant)): ?>
                      <option value="retail" selected>Menu Price</option>
                      <?php elseif(!empty($is_laundry)): ?>
                      <option value="retail" selected>Service Price</option>
                      <?php else: ?>
                      <option value="retail" selected>Retail (MRP)</option>
                      <option value="wholesale">Wholesale</option>
                      <?php endif; ?>
                    </select>
                  </div>
                </div>
                <div class="mp-col-right">
                     <input type="text" class="form-control" data-toggle="tooltip" title="Invoice Count ID" placeholder="Invioce Number" id="count_id" name="count_id" value="<?= $count_id ?>" <?= !is_admin() ? 'readonly' : ''; ?>>
                </div>
              </div>
             
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <div class="col-sm-12" style="overflow-y:auto;height: 300px;border:1px solid #337ab7;" >
                      <table class="table table-condensed table-bordered  table-responsive items_table" style="">
                        <thead class="bg-gray">
                          <th width="30%"><?= $this->lang->line('item_name'); ?></th>
                          <th width="10%"><?= $this->lang->line('stock'); ?></th>
                          <th width="25%"><?= $this->lang->line('quantity'); ?></th>
                          <th width="15%"><?= $this->lang->line('price'); ?></th>
                          <th width="10%"><?= $this->lang->line('discount'); ?></th>
                          <th width="10%"><?= $this->lang->line('tax'); ?></th>
                          <th width="15%"><?= $this->lang->line('subtotal'); ?></th>
                          <th width="5%"><i class="fa fa-close"></i></th>
                        </thead>
                        <tbody id="pos-form-tbody" style="font-size: 16px;font-weight: bold;overflow: scroll;">
                          <!-- body code -->
                        </tbody>        
                        <tfoot>
                          <!-- footer code -->
                        </tfoot>              
                      </table>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                 <!-- SMS Sender while saving -->
                      <?php 
                         //Change Return
                          $send_sms_checkbox='disabled';
                          if($CI->is_sms_enabled()){
                            if(!isset($sales_id)){
                              $send_sms_checkbox='checked';  
                            }else{
                              $send_sms_checkbox='';
                            }
                          }

                    ?>
                   
                    <div class="col-xs-4 ">
                           <div class="checkbox icheck">
                            <label>
                              <input type="checkbox" <?=$send_sms_checkbox;?> class="form-control" id="send_sms" name="send_sms" > <label for="sales_discount" class=" control-label"><?= $this->lang->line('send_sms_to_customer'); ?>
                                <i class="hover-q " data-container="body" data-toggle="popover" data-placement="top" data-content="If checkbox is Disabled! You need to enable it from SMS -> SMS API <br><b>Note:<i>Walk-in Customer will not receive SMS!</i></b>" data-html="true" data-trigger="hover" data-original-title="" title="Do you wants to send SMS ?">
                                  <i class="fa fa-info-circle text-maroon text-black hover-q"></i>
                                </i>
                              </label>
                            </label>
                          </div>
                    </div> 
                    
                    <div class="col-md-6">
                        <label class="control-label pull-right hide div2 text-blue">
                          <?= $this->lang->line('couponApplied'); ?>: <span class="coupon_value">0.00 </span> <span class="coupon_type"></span>
                        </label>
                      </div>

                      <div class="col-md-2">
                      <label class="control-label pull-left text-blue pointer" toggle="tooltip" title="<?= $this->lang->line('edit_invoice_tc')?>" data-toggle="modal" data-target="#terms-modal">
                         <span class="glyphicon glyphicon-list-alt" aria-hidden="true"></span> T&C
                        </label>
                    </div>
                </div>
           
              </div>
              <!-- /.box-body -->

              <div class="box-footer bg-gray">
                <?php if(!empty($shipping_fees)): ?>
                <div class="row" style="margin-bottom:8px;">
                  <div class="col-md-12">
                    <label><i class="fa fa-truck"></i> Shipping / Delivery:</label>
                    <div class="input-group">
                      <select class="form-control" id="shipping_fee_id" name="shipping_fee_id" onchange="onShippingFeeChange()">
                        <option value="" data-fee="0" data-label="">No shipping</option>
                        <?php foreach($shipping_fees as $sf): ?>
                        <option value="<?= (int)$sf->id; ?>" data-fee="<?= htmlspecialchars($sf->fee); ?>" data-label="<?= htmlspecialchars($sf->label); ?>" <?= (!empty($sale_shipping) && $sale_shipping['id'] == $sf->id) ? 'selected' : ''; ?>><?= htmlspecialchars($sf->label); ?><?= !empty($sf->location) ? ' (' . htmlspecialchars($sf->location) . ')' : ''; ?> — <?= htmlspecialchars(store_number_format($sf->fee)); ?></option>
                        <?php endforeach; ?>
                      </select>
                      <span class="input-group-addon" id="shipping_fee_display" style="font-weight:700;"></span>
                    </div>
                    <input type="hidden" name="shipping_fee" id="shipping_fee" value="<?= !empty($sale_shipping) ? htmlspecialchars($sale_shipping['fee']) : '0'; ?>">
                    <input type="hidden" name="shipping_label" id="shipping_label" value="<?= !empty($sale_shipping) ? htmlspecialchars($sale_shipping['label']) : ''; ?>">
                  </div>
                </div>
                <?php else: ?>
                    <input type="hidden" name="shipping_fee_id" id="shipping_fee_id" value="">
                    <input type="hidden" name="shipping_fee" id="shipping_fee" value="0">
                    <input type="hidden" name="shipping_label" id="shipping_label" value="">
                <?php endif; ?>
                <div class="row">
                  <div class="col-md-3 text-right">
                          <label> <?= $this->lang->line('quantity'); ?>:</label><br>
                          <span class="text-bold tot_qty"></span>
                  </div>
                  <div class="col-md-3 text-right">
                          <label><?= $this->lang->line('total_amount'); ?>:</label><br>
                          <?= $CI->currency('<span style="font-size: 19px;" class="tot_amt text-bold"></span>');?>
                  </div>
                  <div class="col-md-3 text-right">
                          <label><?= $this->lang->line('total_discount'); ?>:<a class="fa fa-pencil-square-o cursor-pointer" data-toggle="modal" data-target="#discount-modal"></a></label><br>
                          <?= $CI->currency('<span style="font-size: 19px;" class="tot_disc text-bold"></span>');?>
                  </div>
                  <div class="col-md-3 text-right">
                          <label><?= $this->lang->line('grand_total'); ?>:</label><br>
                          <?= $CI->currency('<span style="font-size: 19px;" class="tot_grand text-bold"></span>');?>
                  </div>
                </div>
               
               <div class="row">
                
                  <?php if(isset($sales_id)){ $btn_id='update';$btn_name="Pay"; ?>
                    <input type="hidden" name="sales_id" id="sales_id" value="<?php echo $sales_id;?>"/>
                  <?php } else{ $btn_id='save';$btn_name="Pay";} ?>

                  <div class="col-md-12 text-right">

                    <div class="col-sm-3">
                      <button type="button" id="hold_invoice" name="" class="btn bg-maroon btn-block btn-flat btn-lg btnhold" title="Hold Invoice [Alt+H]" style="">
                      <i class="fa fa-hand-paper-o" aria-hidden="true"></i>
                       Hold
                    </button>
                    </div>
                    <div class="col-sm-3">
                      <button type="button" id="" name="" class="btn btn-primary btnhold btn-block btn-flat btn-lg show_payments_modal" title="Multiple payment Method. Like Cash Card Bank Transfer [Alt+M]" style="">
                            <i class="fa fa-credit-card" aria-hidden="true"></i>
                             Split Pay
                          </button>
                    </div>
                    <div class="col-sm-3">
                      <button type="button" id="<?php echo "show_cash_modal";?>" name="" class="btn btnhold btn-success btn-block btn-flat btn-lg Alt_c" title="Use when customer is paying only in cash [Alt+C]" style="">
                            <i class="fa fa-money" aria-hidden="true"></i>
                             <?php echo $btn_name;?>
                          </button>
                    </div>

                    <?php if(mp_feature_enabled('payplan')) { ?>
                    <div class="col-sm-3">
                      <button type="button" id="pay_all" name="" class="btn bg-purple btnhold btn-block btn-flat btn-lg Alt_a" title="Buy Now Pay Later - customer pays in installments [Alt+A]" style="">
                            <i class="fa fa-calendar-check-o" aria-hidden="true"></i>
                             PayPlan
                          </button>
                    </div>
                    <?php } ?>
                    

                          
                  </div>
                </div>
              </div>
            </form>
          </div>
          <!-- /.box -->
        </div>
        <!--/.col (left) -->
        <!-- right column -->
        <div class="col-md-5">
          <!-- Horizontal Form -->
          <div class="box box-info">
            <!-- form start -->
            
              <div class="box-body">
                
              <div class="row">

                <div class="col-md-6">
                  <div class="input-group input-group-md mp-pos-filter">
                      <select class="form-control select2" id="category_id" name="category_id"  style="width: 100%;"  >
                        <option value="">-All Categories-</option>
                        <?= get_categories_select_list();  ?>
                      </select>
                          <span class="input-group-btn">
                            <button type="button" class="btn text-blue btn-flat reset_categories" title="Reset Categories" data-toggle="tooltip" data-placement="top">
                              <i class="fa fa-undo"></i>
                            </button>
                          </span>
                    </div>
                </div>


                <div class="col-md-6">
                  <div class="input-group input-group-md mp-pos-filter">
                      <select class="form-control select2" id="brand_id" name="brand_id"  style="width: 100%;"  >
                        <option value="">-All Brands-</option>
                        <?= get_brands_select_list();  ?>
                      </select>
                          <span class="input-group-btn">
                            <button type="button" class="btn text-blue btn-flat reset_brands" title="Reset Brand" data-toggle="tooltip" data-placement="top">
                              <i class="fa fa-undo"></i>
                            </button>
                          </span>
                    </div>
                </div>                

              </div><!-- row end -->

              <br>
              <div class="row">

                <div class="col-md-12">
                  <div class="input-group input-group-md mp-pos-filter">
                   
                      <input type="text" class="form-control" data-toggle="tooltip" title="Enter Item Name" placeholder="Item Name" id="item_name" name="item_name">

                          <span class="input-group-btn">
                            <button type="button" class="btn text-blue btn-flat reset_item_name" title="Reset Item Name" data-toggle="tooltip" data-placement="top">
                              <i class="fa fa-undo"></i>
                            </button>
                          </span>
                    </div>
                </div>               

              </div><!-- row end -->


             
              <div class="row">
                <div class="col-md-12">
                  <!-- <div class="form-group"> -->
                   <!--  <div class="col-sm-12"> -->
                      <!-- <style type="text/css">
                        
                      </style> -->
                     

                            <section class="content .sec_div" >
                              <div class="row search_div" style="overflow-y: scroll;min-height: 100px;height: 550px">
                              </div>
                              <h4 class='text-danger text-center error_div' style="display: none;">No More Records Found</h4>
                            </section>
                            <div class="ajax-load text-center" style="display:none;">
                                <button type="button" class="btn btn-default btn-lrg ajax" title="Ajax Request">
                                <i class="fa fa-spin fa-refresh"></i>&nbsp; Loading More Data
                              </button>
                              </div>
                      
                         
                    <!-- </div> -->
                  <!-- </div> -->
                </div>
              </div>
           
              </div>
              <!-- /.box-body -->

              
           
          </div>
          <!-- /.box -->
          
          <!-- /.box -->
        </div>
        <!--/.col (right) -->
      </div>
      <!-- /.row -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  <?php include"footer.php";?>
</div>
<!-- ./wrapper -->

<!-- SOUND CODE -->
<?php include"comman/code_js_sound.php"; ?>
<!-- GENERAL CODE -->
<?php include"comman/code_js.php"; ?>

<!-- iCheck -->
<script src="<?php echo $theme_link; ?>plugins/iCheck/icheck.min.js"></script>

<script src="<?php echo $theme_link; ?>js/fullscreen.js"></script>
<script src="<?php echo $theme_link; ?>js/modals.js?v=2"></script>
<script src="<?php echo $theme_link; ?>js/modals/modal_item.js"></script>
<script src="<?php echo $theme_link; ?>js/ajaxselect/customer_select_ajax.js?v=2"></script>  

<!-- DROP DOWN -->
<script src="<?php echo $theme_link; ?>dist/js/bootstrap3-typeahead.min.js"></script>  
<!-- DROP DOWN END-->

<script type="text/javascript">
  
  var warehouse_module=false;
  <?php if(warehouse_module() && warehouse_count()>1){ ?> 
    warehouse_module=true;
  <?php } ?>

  var store_module=false;
  <?php if(store_module()){ ?> 
    store_module=true;
  <?php } ?>
  var walkin_customer_id = <?=json_encode($walkin_customer_id ?? null);?>;
</script>
<script src="<?php echo $theme_link; ?>js/mp-offline-db.js?v=3"></script>
<script src="<?php echo $theme_link; ?>js/pos.js?v=17"></script>
<script src="<?php echo $theme_link; ?>js/pos-custom-orders.js?v=1"></script>
<script src="<?php echo $theme_link; ?>js/approval-modal.js?v=4"></script>
<script>
  window.base_url = "<?php echo $base_url; ?>";
  window.csrfName = "<?php echo $this->security->get_csrf_token_name(); ?>";
  window.csrfHash = "<?php echo $this->security->get_csrf_hash(); ?>";
  window.currentUserId = "<?php echo $this->session->userdata('inv_userid') ?? '0'; ?>";
  window.managerApprovalsEnabled = <?= ($manager_approvals_enabled ?? false) ? 'true' : 'false'; ?>;

  // Cashier shift notifications
  <?php if(!empty($can_manage_shifts) && empty($open_shift) && empty($needs_clock_in)): ?>
  $(function(){ setTimeout(function(){ toastr.info('Open your cashier shift to start tracking sales against your till.', 'Open Shift', {timeOut:8000, closeButton:true, positionClass:'toast-top-right'}); }, 1200); });
  <?php elseif(!empty($can_manage_shifts) && !empty($open_shift)): ?>
  $(function(){ setTimeout(function(){ toastr.warning('You have an open shift (<?=htmlspecialchars($open_shift->shift_code);?>). Count your cash and close it when done.', 'Shift Open', {timeOut:8000, closeButton:true, positionClass:'toast-top-right'}); }, 1200); });
  <?php endif; ?>

        //Customer Selection Box Search
         function getCustomerSelectionId() {
           return '#customer_id';
         }

         function isWalkInCustomer(){
           var cid = $(getCustomerSelectionId()).val();
           return (walkin_customer_id && cid == walkin_customer_id);
         }

         $(document).ready(function () {

            // var customer_id = "<?= (!empty($customer_id)) ? $customer_id : '';  ?>";

            // autoLoadFirstCustomer(customer_id);

         });
         //Customer Selection Box Search - END


    var base_url=$("#base_url").val();
    /*$("#store_id").on("change",function(){
      var store_id=$(this).val();
      $.post(base_url+"sales/get_customers_select_list",{store_id:store_id},function(result){
          $("#customer_id").html('').append(result).select2();
          <?php if(isset($sales_id) && empty($sales_id)){ ?>
            $(".items_table > tbody").empty();
          <?php } ?>
          final_total();
      });
    });*/

     $(".close_btn").on("click",function(){
       if(typeof swal === 'undefined'){
         if(!confirm('Are you sure you want to navigate away from this page?')) return;
         window.location='<?php echo $base_url; ?>dashboard';
       } else {
         swal({
           title: "Leave Page?",
           text: "Are you sure you want to navigate away from this page? Unsaved changes may be lost.",
           icon: "warning",
           buttons: true,
           dangerMode: true
         }).then(function(willLeave){
           if(willLeave) window.location='<?php echo $base_url; ?>dashboard';
         });
       }
     });


  /*Branch*/
    $("#posOutletSelector").on("change",function(){
      var warehouse_id=$(this).val();
      $(".items_table > tbody").empty();
      get_details(null,true);
      final_total();
    });
    /*Price Type*/
    $("#price_type").on("change",function(){
      $(".items_table > tbody").empty();
      get_details(null,true);
    });
    /*Branch end*/

  //RIGHT SIT DIV:-> FILTER ITEM INTO THE ITEMS LIST
  function search_it(){
  
  /*var input = $("#search_it").val();
  var item_count=$(".search_div .search_item").length;
  var error_count=item_count;
  for(i=0; i<item_count; i++){
    console.log("item_count ->"+i+" =>"+$("#item_"+i).html());
    console.log($("#item_"+i).html().toUpperCase().indexOf(input.toUpperCase()));
    if($("#item_"+i).html().toUpperCase().indexOf(input.toUpperCase())>-1){
      console.log("found");
      $("#item_"+i).show();
      $("#item_parent_"+i).show();
    }
    else{
     console.log("not-found"); 
     $("#item_"+i).hide();
     $("#item_parent_"+i).hide();
     error_count--;
    }
    if(error_count==0){
      $(".error_div").show();
    }
    else{
      $(".error_div").hide();
    }
    
  }*/
  }




//LEFT SIDE: ON CLICK ITEM ADD TO INVOICE LIST
function addrow(id='',item_obj=''){

  // Multi-unit selling picker for manual product-grid clicks
  if(id!='' && (item_obj=='' || item_obj==null)){
    var sellingUnitsAttr = $('#div_'+id).attr('data-item-selling-units');
    var sellingUnits = [];
    try{ sellingUnits = JSON.parse(sellingUnitsAttr || '[]'); }catch(e){ sellingUnits = []; }
    if(sellingUnits.length > 1){
      openSellingUnitPicker(id, sellingUnits, function(selectedUnit){
        var unitObj = buildPosItemObjFromDiv(id, selectedUnit);
        addrow(id, unitObj);
      });
      return;
    } else if(sellingUnits.length == 1){
      item_obj = buildPosItemObjFromDiv(id, sellingUnits[0]);
    } else {
      item_obj = buildPosItemObjFromDiv(id, null);
    }
  }

    // A zero stock value is meaningful on POS: it must block adding this
    // product even when the row is added from a barcode/unit-picker path.
    var directItem = item_obj !== '' && item_obj != null;
    var initialStock = parseFloat(directItem ? item_obj.stock : $('#div_'+id).attr('data-item-available-qty'));
    if(!isFinite(initialStock)) initialStock = 0;
    var initialService = Number(directItem ? item_obj.service_bit : $('#div_'+id).attr('data-service_bit')) === 1;
    var initialPackage = Number(directItem ? item_obj.package_bit : ($('#div_'+id).attr('data-package-bit') || 0)) === 1;
    var initialConversion = parseFloat(directItem ? item_obj.conversion_factor : $('#div_'+id).attr('data-conversion-factor')) || 1;
    if(!initialService && !initialPackage && initialStock + 0.000001 < initialConversion){
      zero_stock();
      return false;
    }

    var item_id = (item_obj=='') ? $('#div_'+id).attr('data-item-id') : item_obj.item_id;
    var price_type = (item_obj=='') ? $('#price_type').val() || 'retail' : (item_obj.price_type || 'retail');
    var barcode_id = (item_obj=='') ? 0 : (item_obj.barcode_id || 0);
    var unit_id = (item_obj=='') ? '' : (item_obj.unit_id || '');

    //CHECK SAME ITEM ALREADY EXIST IN ITEMS TABLE
    var item_check=check_same_item(item_id, price_type, barcode_id, unit_id);
    if(!item_check){return false;}
    var rowcount        =$("#hidden_rowcount").val();//0,1,2...
    var item_name = (item_obj=='') ? $('#div_'+id).attr('data-item-name') : item_obj.item_name; 

    var stock   =(item_obj=='') ? $('#div_'+id).attr('data-item-available-qty') : item_obj.stock;
        stock     =(parseFloat(stock)).toFixed(2);

    var tax_type   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-type') : item_obj.tax_type;  
    var tax_id   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-id') : item_obj.tax_id;  
    var tax_value   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-value') : item_obj.tax;
    
    var tax_name   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-name'):item_obj.tax_name;  
    var tax_amt   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-amt') : item_obj.item_tax_amt; 
    //var purchase_price   =(item_obj=='') ? $('#div_'+id).attr('data-purchase_price') : item_obj.purchase_price; 
    var discount_type   =(item_obj=='') ? $('#div_'+id).attr('data-discount_type') :item_obj.discount_type; 
    var discount   =(item_obj=='') ? $('#div_'+id).attr('data-discount') : item_obj.discount; 
 
    
    var service_bit   =(item_obj=='') ? $('#div_'+id).attr('data-service_bit') : item_obj.service_bit;
    var package_bit   =(item_obj=='') ? ($('#div_'+id).attr('data-package-bit')||0) : (item_obj.package_bit||0);
    var commission_type =(item_obj=='') ? ($('#div_'+id).attr('data-commission-type')||'none') : (item_obj.commission_type||'none');
    var commission_value=(item_obj=='') ? parseFloat($('#div_'+id).attr('data-commission-value')||0) : parseFloat(item_obj.commission_value||0); 
    //var gst_per         =$('#div_'+id).attr('data-item-tax-per');
    //var gst_amt         =$('#div_'+id).attr('data-item-gst-amt');

    var item_cost     =(item_obj=='') ? $('#div_'+id).attr('data-item-cost') : item_obj.purchase_price;
    var batch_lot     =(item_obj=='') ? '' : (item_obj.batch_lot || '');
    var barcode       =(item_obj=='') ? '' : (item_obj.barcode || '');
    var serial_number =(item_obj=='') ? ($('#div_'+id).attr('data-item-serial-number')||'') : (item_obj.serial_number || '');
    var imei_number   =(item_obj=='') ? ($('#div_'+id).attr('data-item-imei-number')||'') : (item_obj.imei_number || '');
    var imei_number_2 =(item_obj=='') ? '' : (item_obj.imei_number_2 || '');
    var warranty_months =(item_obj=='') ? (parseInt($('#div_'+id).attr('data-item-warranty-months'))||0) : (parseInt(item_obj.warranty_months)||0);
    var track_serial  =(item_obj=='') ? (parseInt($('#div_'+id).attr('data-item-track-serial'))||0) : (parseInt(item_obj.track_serial)||0);
    var track_imei    =(item_obj=='') ? (parseInt($('#div_'+id).attr('data-item-track-imei'))||0) : (parseInt(item_obj.track_imei)||0);
    var sales_price;
    if(item_obj==''){
      sales_price = (price_type=='retail') ? $('#div_'+id).attr('data-item-mrp') : $('#div_'+id).attr('data-item-sales-price');
      if(!sales_price || sales_price=='undefined'){ sales_price = $('#div_'+id).attr('data-item-sales-price'); }
    } else {
      sales_price = item_obj.sales_price;
    }
    var sales_price_temp=sales_price;
        sales_price     =to_Fixed(sales_price);

    var quantity        ='<div class="input-group input-group-sm"><span class="input-group-btn"><button onclick="decrement_qty('+item_id+','+rowcount+')" type="button" class="btn btn-default btn-flat"><i class="fa fa-minus text-danger"></i></button></span>';
        quantity       +='<input typ="text" value="'+format_qty(1)+'" class="form-control no-padding text-center min_width" onchange="item_qty_input('+item_id+','+rowcount+')" id="item_qty_'+rowcount+'" name="item_qty_'+rowcount+'">';
        quantity       +='<span class="input-group-btn"><button onclick="increment_qty('+item_id+','+rowcount+')" type="button" class="btn btn-default btn-flat"><i class="fa fa-plus text-success"></i></button></span></div>';
    var sub_total       =(to_Fixed(1)*to_Fixed(sales_price));//Initial
    var remove_btn      ='<a class="fa fa-fw fa-trash-o text-red" style="cursor: pointer;font-size: 20px;" onclick="removerow('+rowcount+')" title="Delete Item?"></a>';

    var str=' <tr id="row_'+rowcount+'" data-row="0" data-item-id='+item_id+'>';/*item id*/
        str+='<td id="td_'+rowcount+'_0"><a data-toggle="tooltip" title="Click to Change Tax" class="pointer" id="td_data_'+rowcount+'_0" onclick="show_sales_item_modal('+rowcount+')">'+ item_name     +'</a> <i onclick="show_sales_item_modal('+rowcount+')" class="fa fa-edit pointer"></i></td>';/* td_0_0 item name*/ 
        str+='<td id="td_'+rowcount+'_1">'+ stock +'</td>';/* td_0_1 item available qty*/
        str+='<td id="td_'+rowcount+'_2">'+ quantity      +'</td>';/* td_0_2 item available qty*/
            info='<input data-toggle="tooltip" title="Click to Change Price" onclick="show_sales_item_modal('+rowcount+')" id="sales_price_'+rowcount+'" readonly name="sales_price_'+rowcount+'" type="text" class="form-control no-padding min_width pointer" value="'+sales_price+'">';
        str+='<td id="td_'+rowcount+'_3" class="text-right">'+ info   +'</td>';/* td_0_3 item sales price*/

        /*Discount*/
         info='<input data-toggle="tooltip" title="Click to Change" onclick="show_sales_item_modal('+rowcount+')" id="item_discount_'+rowcount+'" readonly name="item_discount_'+rowcount+'" type="text" class="form-control no-padding min_width pointer" value="0">';
         
        str+='<td id="td_'+rowcount+'_6" class="text-right">'+ info   +'</td>';

        /*Tax amt*/
        str+='<td id="td_'+rowcount+'_11"><input data-toggle="tooltip" title="Click to Change" id="td_data_'+rowcount+'_11" onclick="show_sales_item_modal('+rowcount+')" name="td_data_'+rowcount+'_11" type="text" class="form-control no-padding pointer min_width" readonly value="'+tax_amt+'"></td>';

        str+='<td id="td_'+rowcount+'_4" class="text-right"><input data-toggle="tooltip" title="Total" id="td_data_'+rowcount+'_4" name="td_data_'+rowcount+'_4" type="text" class="form-control no-padding pointer" readonly value="'+sub_total+'"></td>';/* td_0_4 item sub_total */
        str+='<td id="td_'+rowcount+'_5">'+ remove_btn    +'</td>';/* td_0_5 item gst_amt */

        str+='<input type="hidden" name="tr_item_id_'+rowcount+'" id="tr_item_id_'+rowcount+'" value="'+item_id+'">';
       // str+='<input type="hidden" id="tr_item_per_'+rowcount+'" name="tr_item_per_'+rowcount+'" value="'+gst_per+'">';
        str+='<input type="hidden" id="tr_sales_price_temp_'+rowcount+'" name="tr_sales_price_temp_'+rowcount+'" value="'+sales_price_temp+'">';
        str+='<input type="hidden" id="tr_tax_type_'+rowcount+'" name="tr_tax_type_'+rowcount+'" value="'+tax_type+'">';
        str+='<input type="hidden" id="tr_tax_id_'+rowcount+'" name="tr_tax_id_'+rowcount+'" value="'+tax_id+'">';
        str+='<input type="hidden" id="tr_tax_value_'+rowcount+'" name="tr_tax_value_'+rowcount+'" value="'+tax_value+'">';
        str+='<input type="hidden" id="description_'+rowcount+'" name="description_'+rowcount+'" value="">';
        str+='<input type="hidden" id="service_bit_'+rowcount+'" name="service_bit_'+rowcount+'" value="'+service_bit+'">';
        str+='<input type="hidden" id="package_bit_'+rowcount+'" name="package_bit_'+rowcount+'" value="'+package_bit+'">';
        str+='<input type="hidden" id="price_type_'+rowcount+'" name="price_type_'+rowcount+'" value="'+price_type+'">';
        str+='<input type="hidden" id="batch_lot_'+rowcount+'" name="batch_lot_'+rowcount+'" value="'+batch_lot+'">';
        str+='<input type="hidden" id="barcode_'+rowcount+'" name="barcode_'+rowcount+'" value="'+barcode+'">';
        str+='<input type="hidden" id="barcode_id_'+rowcount+'" name="barcode_id_'+rowcount+'" value="'+barcode_id+'">';
        str+='<input type="hidden" id="unit_id_'+rowcount+'" name="unit_id_'+rowcount+'" value="'+(item_obj=="" ? "":item_obj.unit_id)+'">';
        str+='<input type="hidden" id="unit_name_'+rowcount+'" name="unit_name_'+rowcount+'" value="'+(item_obj=="" ? "":item_obj.unit_name)+'">';
        str+='<input type="hidden" id="conversion_factor_'+rowcount+'" name="conversion_factor_'+rowcount+'" value="'+(item_obj=="" ? 1:item_obj.conversion_factor)+'">';
        str+='<input type="hidden" id="sold_serial_number_'+rowcount+'" name="sold_serial_number_'+rowcount+'" value="">';
        str+='<input type="hidden" id="sold_imei_number_'+rowcount+'" name="sold_imei_number_'+rowcount+'" value="">';
        str+='<input type="hidden" id="sold_imei_number_2_'+rowcount+'" name="sold_imei_number_2_'+rowcount+'" value="">';
        str+='<input id="item_discount_type_'+rowcount+'" name="item_discount_type_'+rowcount+'" type="hidden" value="'+discount_type+'">';
         str+='<input id="item_discount_input_'+rowcount+'" name="item_discount_input_'+rowcount+'" type="hidden" value="'+discount+'">';
        str+='<input type="hidden" id="commission_type_'+rowcount+'" name="commission_type_'+rowcount+'" value="'+commission_type+'">';
        str+='<input type="hidden" id="commission_value_'+rowcount+'" name="commission_value_'+rowcount+'" value="'+commission_value+'">';
        str+='<input type="hidden" id="commission_amount_'+rowcount+'" name="commission_amount_'+rowcount+'" value="0">';
        str+='<input type="hidden" id="staff_id_'+rowcount+'" name="staff_id_'+rowcount+'" value="0">';
        str+='</tr>';   

    //LEFT SIDE: ADD OR APPEND TO SALES INVOICE TERMINAL
    $('#pos-form-tbody').append(str);

    //Prompt for Serial / IMEI if item requires tracking
    <?php if(mp_feature_enabled('serial_number_tracking') || mp_feature_enabled('imei_tracking')) { ?>
    if(track_serial || track_imei || serial_number || imei_number || warranty_months > 0){
      setTimeout(function(){
        // If exact unit was found via barcode/IMEI/serial search, auto-fill without prompt
        if(barcode_id > 0){
          <?php if(mp_feature_enabled('serial_number_tracking')) { ?>
          if(serial_number){ $('#sold_serial_number_'+rowcount).val(serial_number); }
          <?php } ?>
          <?php if(mp_feature_enabled('imei_tracking')) { ?>
          if(imei_number){ $('#sold_imei_number_'+rowcount).val(imei_number); }
          if(imei_number_2){ $('#sold_imei_number_2_'+rowcount).val(imei_number_2); }
          <?php } ?>
        } else {
          // Grid click: prompt cashier to enter serial/IMEI
          <?php if(mp_feature_enabled('serial_number_tracking')) { ?>
          if(track_serial || serial_number || warranty_months > 0){
            var serialVal = prompt('Enter Serial Number for: ' + item_name, serial_number);
            if(serialVal){ $('#sold_serial_number_'+rowcount).val(serialVal); }
          }
          <?php } ?>
          <?php if(mp_feature_enabled('imei_tracking')) { ?>
          if(track_imei || imei_number){
            var imeiVal = prompt('Enter IMEI for: ' + item_name, imei_number);
            if(imeiVal){ $('#sold_imei_number_'+rowcount).val(imeiVal); }
            var imeiVal2 = prompt('Enter second IMEI if this phone has one (optional):', imei_number_2);
            if(imeiVal2){ $('#sold_imei_number_2_'+rowcount).val(imeiVal2); }
          }
          <?php } ?>
        }
      }, 100);
    }
    <?php } ?>

    //LEFT SIDE: INCREMANT ROW COUNT
    $("#hidden_rowcount").val(parseFloat($("#hidden_rowcount").val())+1);
    failed.currentTime = 0;
    failed.play();
    //CALCULATE FINAL TOTAL AND OTHER OPERATIONS
    make_subtotal(item_id,rowcount);
  }

function buildPosItemObjFromDiv(id, selectedUnit){
  var $div = $('#div_'+id);
  var unitConv = selectedUnit ? parseFloat(selectedUnit.conversion_factor || 1) : parseFloat($div.attr('data-conversion-factor') || 1);
  var unitId = selectedUnit ? selectedUnit.unit_id : '';
  var unitName = selectedUnit ? (selectedUnit.unit_shortcode || selectedUnit.unit_name || '') : '';
  var priceType = $('#price_type').val() || 'retail';
  // Use the server-adjusted default price when it is the default unit; otherwise use the raw unit price
  var defaultSalesPrice = $div.attr('data-item-sales-price');
  var rawUnitPrice = (priceType == 'wholesale' && selectedUnit.wholesale_price && parseFloat(selectedUnit.wholesale_price) > 0)
                        ? selectedUnit.wholesale_price
                        : selectedUnit.selling_price;
  var salesPrice = selectedUnit ? (selectedUnit.is_default ? defaultSalesPrice : rawUnitPrice) : defaultSalesPrice;
  var purchasePrice = selectedUnit ? (selectedUnit.purchase_price || $div.attr('data-item-cost')) : $div.attr('data-item-cost');
  return {
    item_id: $div.attr('data-item-id'),
    item_name: $div.attr('data-item-name'),
    stock: $div.attr('data-item-available-qty'),
    sales_price: salesPrice,
    purchase_price: purchasePrice,
    tax_id: $div.attr('data-item-tax-id'),
    tax_type: $div.attr('data-item-tax-type'),
    tax: $div.attr('data-item-tax-value'),
    tax_name: $div.attr('data-item-tax-name'),
    item_tax_amt: $div.attr('data-item-tax-amt'),
    discount_type: $div.attr('data-discount_type'),
    discount: $div.attr('data-discount'),
    service_bit: $div.attr('data-service_bit'),
    package_bit: $div.attr('data-package-bit') || 0,
    price_type: $('#price_type').val() || 'retail',
    batch_lot: '',
    barcode: selectedUnit ? (selectedUnit.barcode || '') : '',
    barcode_id: 0,
    serial_number: $div.attr('data-item-serial-number') || '',
    imei_number: $div.attr('data-item-imei-number') || '',
    imei_number_2: '',
    warranty_months: $div.attr('data-item-warranty-months') || 0,
    track_serial: $div.attr('data-item-track-serial') || 0,
    track_imei: $div.attr('data-item-track-imei') || 0,
    unit_id: unitId,
    unit_name: unitName,
    conversion_factor: unitConv
  };
}

function openSellingUnitPicker(id, sellingUnits, callback){
  var $body = $('#selling_unit_picker_body');
  var priceType = $('#price_type').val() || 'retail';
  $body.empty();
  $.each(sellingUnits, function(i, unit){
    var $btn = $('<button type="button" class="btn btn-default btn-block text-left" style="margin-bottom:8px;"></button>');
    var unitPrice = (priceType == 'wholesale' && unit.wholesale_price && parseFloat(unit.wholesale_price) > 0)
                      ? unit.wholesale_price
                      : unit.selling_price;
    $btn.html('<strong>'+(unit.unit_shortcode || unit.unit_name || 'Unit')+'</strong> <small class="text-muted">x '+unit.conversion_factor+'</small> <span class="pull-right">'+to_Fixed(parseFloat(unitPrice || 0))+'</span>');
    $btn.on('click', function(){
      $('#selling_unit_picker_modal').modal('hide');
      callback(unit);
    });
    $body.append($btn);
  });
  $('#selling_unit_picker_modal').modal('show');
}

function update_price(row_id,item_cost){
  /*Input*/
  /*var sales_price=$("#sales_price_"+row_id).val();
  if(sales_price!='' || sales_price==0) {sales_price = parseFloat(sales_price); }

  Default set from item master
  var item_price=parseFloat($("#tr_sales_price_temp_"+row_id).val());

  if(sales_price<item_cost){
    //toastr["warning"]("Minimum Sales Price is "+item_cost);
    $("#sales_price_"+row_id).parent().addClass('has-error');
  }else{
    $("#sales_price_"+row_id).parent().removeClass('has-error');
  }*/

  make_subtotal($("#tr_item_id_"+row_id).val(),row_id);
  calculateCommission(row_id);
}

function set_to_original(row_id,item_cost) {
  var originalPrice = parseFloat($("#tr_sales_price_temp_"+row_id).val()) || 0;
  var currentPrice = parseFloat($("#sales_price_"+row_id).val()) || 0;

  if(originalPrice !== currentPrice && typeof MPApproval !== 'undefined'){
    // IMMEDIATELY revert to original price while we wait for approval
    // (update_price already changed it on every keystroke)
    $("#sales_price_"+row_id).val(originalPrice);
    make_subtotal($("#tr_item_id_"+row_id).val(),row_id);
    calculateCommission(row_id);

    MPApproval.request('price_override', {
      original_price: originalPrice,
      new_price: currentPrice
    }, function(approved, ctx){
      if(approved){
        // Re-apply the new price that the user wanted
        $("#sales_price_"+row_id).val(currentPrice);
        toastr['success']('Price change approved');
      } else {
        toastr['warning']('Price change cancelled — reverted to original');
      }
      make_subtotal($("#tr_item_id_"+row_id).val(),row_id);
      calculateCommission(row_id);
    });
    return;
  }

  make_subtotal($("#tr_item_id_"+row_id).val(),row_id);
}


//INCREMENT ITEM
function increment_qty(item_id,rowcount){
  var service_bit=$("#service_bit_"+rowcount).val();
  var package_bit=$("#package_bit_"+rowcount).val();
  var item_qty=$("#item_qty_"+rowcount).val();
  var stock=$("#td_"+rowcount+"_1").html();
  if(service_bit==1 || package_bit==1 || parseFloat(item_qty)<parseFloat(stock)){
    item_qty=parseFloat(item_qty)+1;
    $("#item_qty_"+rowcount).val(format_qty(item_qty));
  }
  make_subtotal(item_id,rowcount);
  calculateCommission(rowcount);
}
//DECREMENT ITEM
function decrement_qty(item_id,rowcount){
  var item_qty=$("#item_qty_"+rowcount).val();
  if(item_qty<=1){
    $("#item_qty_"+rowcount).val(format_qty(1));
    return;
  }
  $("#item_qty_"+rowcount).val(format_qty(parseFloat(item_qty)-1));
  make_subtotal(item_id,rowcount);
  calculateCommission(rowcount);
}
//LEFT SIDE: IF ITEM QTY CHANGED MANUALLY
function item_qty_input(item_id,rowcount){
  var item_qty=$("#item_qty_"+rowcount).val();
  var service_bit=$("#service_bit_"+rowcount).val();
  var package_bit=$("#package_bit_"+rowcount).val();
  var stock=$("#td_"+rowcount+"_1").html();

  if(service_bit!=1 && package_bit!=1){
    var availableStock = parseFloat(stock);
    if(!isFinite(availableStock) || availableStock <= 0){
      toastr["warning"]("Item is not available in stock and was removed from the sale.");
      removerow(rowcount);
      return;
    }
    if(parseFloat(item_qty)>availableStock){
      $("#item_qty_"+rowcount).val(format_qty(availableStock));
      toastr["warning"]("Oops! You have only "+stock+" items in Stock");
    }
    if(item_qty==0){
      $("#item_qty_"+rowcount).val(format_qty(1));
      toastr["warning"]("You must have atlease one Quantity");
    }
  }

  make_subtotal(item_id,rowcount);
  calculateCommission(rowcount);
}

function zero_stock(){
  toastr["error"]("Out of Stock!");
  return;
}

function expired_item(){
  toastr["error"]("Expired Item! Cannot sell expired products.");
  failed.currentTime = 0;
  failed.play();
  return;
}
//LEFT SIDE: REMOVE ROW 
function removerow(id){//id=Rowid  
    $("#row_"+id).remove();
    failed.currentTime = 0;
    failed.play();
    final_total();
}

//MAKE SUBTOTAL


function make_subtotal(item_id,rowcount){
  set_tax_value(rowcount);

   //Find the Tax type and Tax amount
   var tax_type = $("#tr_tax_type_"+rowcount).val();
   var tax_amount = $("#td_data_"+rowcount+"_11").val();

  var sales_price     =$("#sales_price_"+rowcount).val();
  //var gst_per         =$("#tr_item_per_"+rowcount).val();
  var item_qty        =$("#item_qty_"+rowcount).val();

  var tot_sales_price =parseFloat(item_qty)*parseFloat(sales_price);
  //var gst_amt=(tot_sales_price * gst_per)/100;

  var subtotal        =parseFloat(tot_sales_price);
  /*Discounr*/
  var discount_amt    =$("#item_discount_"+rowcount).val();

  subtotal = (tax_type=='Inclusive') ? subtotal : parseFloat(subtotal) + parseFloat(tax_amount);

  subtotal -= parseFloat(discount_amt);
  
  $("#td_data_"+rowcount+"_4").val(to_Fixed(subtotal));
  final_total();
}


function calulate_discount(discount_input,discount_type,total){
  if(discount_type=='in_percentage'){
    return parseFloat((total*discount_input)/100);
  }
  else{//in_fixed
    return parseFloat(discount_input);
  }
}
//LEFT SIDE: FINAL TOTAL



function calculateCommission(rowcount){
    var staff_id = parseInt($('#staff_id_'+rowcount).val()) || 0;
    var commission_type = $('#commission_type_'+rowcount).val();
    var commission_value = parseFloat($('#commission_value_'+rowcount).val()) || 0;
    var sales_price = parseFloat($('#sales_price_'+rowcount).val()) || 0;
    var qty = parseFloat($('#item_qty_'+rowcount).val()) || 1;
    var commission_amount = 0;
    if(staff_id > 0 && commission_type != 'none' && commission_value > 0){
        if(commission_type == 'flat'){
            commission_amount = commission_value * qty;
        } else if(commission_type == 'percent'){
            commission_amount = (sales_price * qty) * (commission_value / 100);
        }
    }
    $('#commission_amount_'+rowcount).val(to_Fixed(commission_amount));
}

<?php if(mp_feature_enabled('staff_commission')): ?>
function populateStaffAssignment(){
    var html = '';
    var hasService = false;
    var rowcount = parseInt($('#hidden_rowcount').val()) || 0;
    for(var i=0; i<rowcount; i++){
        if(document.getElementById('tr_item_id_'+i) && document.getElementById('service_bit_'+i)){
            var service_bit = parseInt($('#service_bit_'+i).val()) || 0;
            if(service_bit === 1){
                hasService = true;
                var itemName = $('#td_data_'+i+'_0').text() || 'Service Item';
                var currentStaff = parseInt($('#staff_id_'+i).val()) || 0;
                var itemId = parseInt($('#tr_item_id_'+i).val()) || 0;
                // Get assigned staff for this service, or fall back to all staff if none assigned
                var assignedStaffIds = (typeof mp_service_staff_map !== 'undefined' && mp_service_staff_map[itemId]) ? mp_service_staff_map[itemId] : [];
                html += '<div class="row" style="margin-bottom:8px;">';
                html += '<div class="col-md-6"><label style="font-weight:normal;margin-top:6px;">' + itemName + '</label></div>';
                html += '<div class="col-md-6">';
                html += '<select class="form-control input-sm" id="payment_staff_id_'+i+'" onchange="onPaymentStaffSelect('+i+')" style="min-width:120px;">';
                html += '<option value="">-- Assign Staff --</option>';
                if(typeof mp_staff_list !== 'undefined'){
                    var staffShown = 0;
                    for(var s=0; s<mp_staff_list.length; s++){
                        // Show only assigned staff; if no assignments for this service, show all staff
                        var isAssigned = assignedStaffIds.indexOf(mp_staff_list[s].id) !== -1;
                        if(assignedStaffIds.length === 0 || isAssigned){
                            var selected = (currentStaff == mp_staff_list[s].id) ? ' selected' : '';
                            html += '<option value="'+mp_staff_list[s].id+'"'+selected+'>'+mp_staff_list[s].name+'</option>';
                            staffShown++;
                        }
                    }
                    if(staffShown === 0 && assignedStaffIds.length > 0){
                        html += '<option value="" disabled>No staff assigned to this service</option>';
                    }
                }
                html += '</select></div></div>';
            }
        }
    }
    if(hasService){
        $('#staff-assignment-body').html(html);
        $('#staff-assignment-box').show();
    } else {
        $('#staff-assignment-body').html('');
        $('#staff-assignment-box').hide();
    }
}
function onPaymentStaffSelect(rowcount){
    var staffId = parseInt($('#payment_staff_id_'+rowcount).val()) || 0;
    $('#staff_id_'+rowcount).val(staffId);
    calculateCommission(rowcount);
}
<?php endif; ?>

function final_total(){
  var total=0;
  var item_qty=0;
  var rowcount=$("#hidden_rowcount").val();
  var discount_input=$("#discount_input").val();
  var discount_type=$("#discount_type").val();
  /*var other_charges=parseFloat($("#other_charges").val());
      other_charges = (isNaN(other_charges)) ? parseFloat(0) :other_charges;*/

  if($(".items_table tr").length>1){
    for(i=0;i<rowcount;i++){
      if(document.getElementById('tr_item_id_'+i)){
       // set_tax_value(i);
      //var tax_amt = parseFloat($("#td_data_"+i+"_11").val());
      total=parseFloat(total)+parseFloat($("#td_data_"+i+"_4").val());
      if(document.getElementById('item_qty_'+i)){
        item_qty=parseFloat(item_qty)+parseFloat($("#item_qty_"+i).val());
        item_qty = format_qty(item_qty);
      }
      }
    }//for end
  }//items_table
  
  //total+=other_charges;
  //total =round_off(total);
  
  var discount_amt=0;
  if(total>0){
    var discount_amt=calulate_discount(discount_input,discount_type,total);//return value 
  }

  var subtotal = total-discount_amt;

  var coupon_amt = discount_coupon_tot(subtotal);
      subtotal -=coupon_amt;

  subtotal += get_shipping_fee();

  set_total(item_qty,total,discount_amt,subtotal);
}

// Manual Shipping — fee chosen from the Shipping/Delivery select
function get_shipping_fee(){
  var f = parseFloat($("#shipping_fee").val());
  return isNaN(f) ? 0 : f;
}
function onShippingFeeChange(){
  var opt = $("#shipping_fee_id option:selected");
  var fee = parseFloat(opt.data('fee')) || 0;
  $("#shipping_fee").val(fee);
  $("#shipping_label").val(opt.data('label') || '');
  $("#shipping_fee_display").text(fee > 0 ? '+' + to_Fixed(fee) : '');
  final_total();
  adjust_payments();
}
$(document).ready(function(){
  if($("#shipping_fee_id").length && $("#shipping_fee_id").val()){
    onShippingFeeChange();
  }
});
function set_total(tot_qty=0, tot_amt=0, tot_disc=0, tot_grand=0){
  $(".tot_qty   ").html(tot_qty);
  $(".tot_amt   ").html(to_Fixed(tot_amt));
  $(".tot_disc  ").html(to_Fixed(tot_disc));
  $(".tot_grand ").html(to_Fixed(round_off(tot_grand)));
}

//LEFT SIDE: FINAL TOTAL
function adjust_payments(){
  var total=0;
  var item_qty=parseFloat(0);
  var rowcount=$("#hidden_rowcount").val();
  var discount_input=$("#discount_input").val();
  var discount_type=$("#discount_type").val();
  //var discount_amt = parseFloat($(".tot_disc").html());

  if($(".items_table tr").length>1){
    for(i=0;i<rowcount;i++){
      if(document.getElementById('tr_item_id_'+i)){
      total=parseFloat(total)+parseFloat($("#td_data_"+i+"_4").val());
      if(document.getElementById('item_qty_'+i)){
        row_wise_item_qty = get_float_type_data("#item_qty_"+i);
        item_qty+=row_wise_item_qty;
      }

      }
    }//for end
  }//items_table


  //total =round_off(total);
  //Find customers payment

  var payments_row =get_id_value("payment_row_count");
  console.log("payments_row="+payments_row);
  var paid_amount =parseFloat(0);
  for (var i = 1; i <=payments_row; i++) {
    if(document.getElementById("amount_"+i)){
      var amount = parseFloat(get_id_value("amount_"+i));
          amount = isNaN(amount) ? 0 : amount;
          console.log("amount_"+i+"="+amount);
      paid_amount += amount;
    }
  }
  
  //RIGHT SIDE DIV
  var discount_amt=calulate_discount(discount_input,discount_type,total);//return value


  var change_return = 0;
  var subtotal = total-discount_amt;
  var coupon_amt = discount_coupon_tot(subtotal);
      subtotal -= coupon_amt;

  subtotal += get_shipping_fee();

  var balance = subtotal-paid_amount;

  if(balance < 0){
    //console.log("Negative");
    change_return = Math.abs(parseFloat(balance));
    balance = 0;
  }
  
  balance =round_off(balance);
  $(".sales_div_tot_qty").html(format_qty(item_qty));
  $(".sales_div_tot_amt").html((to_Fixed(total)));
  $(".sales_div_tot_discount").html((to_Fixed(discount_amt))); 
  $(".coupon_discount_div_amt").html((to_Fixed(coupon_amt))); 
  $("#coupon_discount_amt").val(coupon_amt); 
  $(".sales_div_tot_payble").html(round_off(subtotal)); 
  $(".sales_div_tot_paid").html(round_off(paid_amount));
  $(".sales_div_tot_balance ").html(round_off(balance)); 
  
  /**/
  $(".sales_div_change_return").html(to_Fixed(change_return)); 
  
}

$(document).ready(function(){
  get_coupon_details();
});
function check_same_item(item_id, price_type, barcode_id, unit_id){
  price_type = price_type || 'retail';
  barcode_id = barcode_id || 0;
  unit_id = unit_id || '';
  if($(".items_table tr").length>1){
    var rowcount=$("#hidden_rowcount").val();
    for(i=0;i<=rowcount;i++){
      var existing_item_id = $("#tr_item_id_"+i).val();
      var existing_price_type = $("#price_type_"+i).val();
      var existing_barcode_id = parseInt($("#barcode_id_"+i).val()) || 0;
      var existing_unit_id = $("#unit_id_"+i).val() || '';
      if(existing_item_id == item_id && existing_price_type == price_type && existing_unit_id == unit_id){
        // Exact same unit already in cart? Block it for unique items
        if(barcode_id > 0 && existing_barcode_id === barcode_id){
          toastr['warning']('This unit is already in the cart!');
          failed.currentTime = 0;
          failed.play();
          return false;
        }
        // Regular item: just increment qty
        increment_qty(item_id,i);
        failed.currentTime = 0;
        failed.play();
        return false;
      }
    }//end for
  }
  return true;
}




$(document).ready(function(){
  
  $("#store_id").trigger('change');

  var customer_id = "<?= (!empty($customer_id)) ? $customer_id : '';  ?>";

  autoLoadFirstCustomer(customer_id);
  updatePayPlanButtonState();

  // Toggle walk-in warning on customer change + load membership discount
  $("#customer_id").on('change', function(){
    var cid = $(this).val();
    loadPosCustomerAddress(cid);
    if(isWalkInCustomer()){
      $("#walkin-warning").show();
      $("#membership-badge").hide();
      // Clear any auto-applied membership discount for walk-in
      if(window._membershipDiscountApplied){
        $("#discount_input").val(0);
        $("#discount_type").val('in_percentage');
        final_total();
        window._membershipDiscountApplied = false;
      }
    } else {
      $("#walkin-warning").hide();
      if(cid) { loadCustomerMembershipDiscount(cid); }
    }
    updatePayPlanButtonState();
  });

  function loadPosCustomerAddress(customer_id){
    var $address = $('#customer_address');
    var $summary = $('#pos_customer_contact_summary');
    var $email = $('#customer_email');
    $('#customer_address_loaded').val('0');
    if(!customer_id || isWalkInCustomer()){
      $address.val('').prop('disabled', false);
      $summary.text('');
      $email.val('');
      $('#customer_address_loaded').val('1');
      return;
    }
    $address.val('').prop('disabled', true);
    $.post(base_url + 'customers/get_customer_details', { customer_id: customer_id, store_id: $('#store_id').val() }, function(customer){
      if(String($('#customer_id').val()) !== String(customer_id)) return;
      $address.val(customer && customer.address ? customer.address : '').prop('disabled', false);
      $summary.text(customer && customer.mobile ? customer.mobile : '');
      $email.val(customer && customer.email ? customer.email : '');
      $('#customer_address_loaded').val('1');
    }, 'json').fail(function(){
      if(String($('#customer_id').val()) === String(customer_id)) $address.prop('disabled', false);
    });
  }
  $('#customer_address').on('input', function(){ $('#customer_address_loaded').val('1'); });

  // Tyre-shop fitment: reload the vehicle list whenever the customer changes.
  function loadPosVehicles() {
    if(!$('#vehicle_id').length) return;
    var sel = document.getElementById('vehicle_id');
    var cid = $("#customer_id").val();
    var keep = <?= !empty($sale_vehicle) ? (int)$sale_vehicle['id'] : 0; ?>;
    sel.innerHTML = '';
    var none = document.createElement('option');
    none.value = '0'; none.textContent = 'No vehicle';
    sel.appendChild(none);
    if(!cid || cid == walkin_customer_id) { sel.value = '0'; return; }
    $.get(base_url + 'automobile/customer_vehicles/' + cid, function(res){
      var vs = (res && res.vehicles) || [];
      if(!vs.length){ sel.innerHTML = ''; sel.appendChild(none); return; }
      vs.forEach(function(v){
        var o = document.createElement('option');
        o.value = v.id; o.textContent = v.label;
        sel.appendChild(o);
      });
      if(keep) sel.value = String(keep);
      if(sel.value !== String(keep)) sel.value = '0';
    }, 'json').fail(function(){
      sel.innerHTML = ''; sel.appendChild(none);
    });
  }
  $("#customer_id").on('change', loadPosVehicles);
  loadPosVehicles();

  function loadCustomerMembershipDiscount(customer_id) {
    if(!customer_id || customer_id == walkin_customer_id) return;
    $.get(base_url + 'operations/ajax_get_customer_membership', { customer_id: customer_id }, function(res){
      if(res && res.discount_percent > 0){
        $("#membership-plan-name").text(res.plan_name);
        $("#membership-discount").text(res.discount_percent + '% OFF');
        $("#membership-badge").show();
        // Auto-apply discount
        $("#discount_input").val(res.discount_percent);
        $("#discount_type").val('in_percentage');
        window._membershipDiscountApplied = true;
        final_total();
        toastr.info('Member discount applied: ' + res.discount_percent + '% OFF');
      } else {
        $("#membership-badge").hide();
        if(window._membershipDiscountApplied){
          $("#discount_input").val(0);
          $("#discount_type").val('in_percentage');
          final_total();
          window._membershipDiscountApplied = false;
        }
      }
    }, 'json').fail(function(){
      // Network error — silently ignore
    });
  }

  // Cache customer details and update PayPlan tooltip; button stays enabled, click handler validates
  function updatePayPlanButtonState(){
    var $btn = $('#pay_all');
    if(!$btn.length) return;
    if(window.needsClockIn){
      $btn.prop('disabled', true).attr('title', 'Clock in required');
      window.posCustomerDetails = null;
      return;
    }
    var cid = $('#customer_id').val();
    if(!cid || isWalkInCustomer()){
      $btn.prop('disabled', false).attr('title', 'PayPlan - requires a registered customer with phone or email');
      window.posCustomerDetails = null;
      return;
    }
    $.post(base_url + 'customers/get_customer_details', { customer_id: cid, store_id: $('#store_id').val() }, function(customer){
      window.posCustomerDetails = customer || null;
      var hasPhone = customer && customer.mobile && String(customer.mobile).trim().length > 0;
      var hasEmail = customer && customer.email && String(customer.email).trim().length > 0;
      if(hasPhone || hasEmail){
        $btn.prop('disabled', false).attr('title', 'Buy Now Pay Later - customer pays in installments [Alt+A]');
      } else {
        $btn.prop('disabled', false).attr('title', 'PayPlan - customer needs a phone number or email');
      }
    }, 'json').fail(function(){
      window.posCustomerDetails = null;
      $btn.prop('disabled', false).attr('title', 'PayPlan - unable to load customer details');
    });
  }

  //FIRST TIME: LOAD
  //get_details();

  var first_div= parseFloat($(".content-wrapper").height());
  var second_div= parseFloat($("section").height());
  var items_table= parseFloat($(".items_table").height());
  $(".items_table").parent().css("height",(first_div-second_div)+items_table+230);/**/
  $(".search_div").height(((parseFloat(second_div)-parseFloat(items_table))>500) ? 500 : (second_div-items_table) );/**/
  $(".sec_div").height(((parseFloat(second_div)-parseFloat(items_table))>500) ? (parseFloat(second_div)-parseFloat(items_table)) : (second_div-items_table) );/**/

  



  //FIRST TIME: SET TOTAL ZERO
  set_total();

  <?php if(!empty($needs_clock_in)): ?>
  // Cashier not clocked in — disable checkout buttons
  $(function(){
    window.needsClockIn = true;
    $('#hold_invoice, .show_payments_modal, #show_cash_modal, #pay_all').prop('disabled', true).attr('title','Clock in required');
    $('#pos-form').on('submit', function(e){ e.preventDefault(); toastr['warning']('Please clock in before processing sales.'); return false; });
    $(document).on('click', '.show_payments_modal, #show_cash_modal, #pay_all, #hold_invoice', function(e){
      if($(this).prop('disabled')){
        e.preventDefault();
        toastr['warning']('Please clock in before processing sales.');
        return false;
      }
    });
  });
  <?php endif; ?>

  //RIGHT DIV: FILTER INPUT BOX
 /* $("#search_it").on("keyup",function(){
    search_it();
  });*/

  //CATEGORY WISE ITEM FETCH FROM SERVER
  var show_only_searched=true;
  $("#category_id,#brand_id").on("change",function () {
      get_details(null,show_only_searched);
  });

  //DISCOUNT UPDATE — with approval check
  $(".discount_update").on("click",function () {
      var discountInput = parseFloat($("#discount_input").val()) || 0;
      var discountType = $("#discount_type").val();
      var total = parseFloat($(".tot_amt").text().replace(/[^0-9.]/g,'')) || 0;
      var percentage = (discountType === 'in_percentage') ? discountInput : 0;
      if(discountInput > 0 && typeof MPApproval !== 'undefined'){
        $('#discount-modal').modal('hide');
        MPApproval.request('discount', {percentage: percentage, amount: discountInput, total: total}, function(approved, ctx){
          if(approved){
            final_total();
          }
          $('#discount-modal').modal('hide');
        });
      } else {
        final_total();
        $('#discount-modal').modal('toggle');
      }
  });

  $("#item_name").on("keyup",function () {
      get_details(null,show_only_searched);
  });

  //RIGHT SIDE: CLEAR SEARCH BOX
 /* $(".show_all").on("click",function(){
    $("#search_it").val('').trigger("keyup");
    $("#category_id").val('').trigger("change");
  });*/

  //Reset Category & brand
  $(".reset_categories").on("click",function(){
      $("#category_id").val('').trigger("change");
  });
  $(".reset_brands").on("click",function(){
      $("#brand_id").val('').trigger("change");
  });
  $(".reset_item_name").on("click",function(){
      $("#item_name").val('');
      $("#brand_id").val('').trigger("change");
  });
  
  //UPDATE PROCESS START
 <?php if(isset($sales_id) && !empty($sales_id)){ ?>
    $("#store_id").attr('readonly',true);
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $.get("<?php echo $base_url ?>pos/fetch_sales/<?php echo $sales_id ?>",{},function(result){
      console.log(result);

      result=result.split("<<<###>>>");
      $('#pos-form-tbody').append(result[0]);
      $('#discount_input').val(result[1]);
      $('#discount_type').val(result[2]);

      $('#invoice_terms').text(result[7]);
      /*if(store_module){
        $('#store_id').val(result[4]).select2();
      }
      else{*/
        $('#store_id').val(result[4]);
      /*}*/
      console.log("warehouse = "+result[5]);
      if(warehouse_module){
        $('#posOutletSelector').val(result[5]).select2();
      }
      else{
        $('#posOutletSelector').val(result[5]);
      }

      //$('#customer_id').val(result[3]).select2();
      //$("#customer_id").trigger("change");
      
      
      $("#hidden_rowcount").val(parseInt($(".items_table tr").length)-1);
      final_total();
      get_details();
      $(".overlay").remove();
      
      if(result[5]==1){
        $( "#binvoice" ).prop( "checked", true );
        $('#binvoice').parent('div').addClass('checked');
      }
    });
      //DISABLE THE HOLD BUTTON
      $("#hold_invoice,#show_cash_modal,#pay_all").attr('disabled',true).removeAttr('id');

 <?php } else{?>
  get_details();
 <?php } ?>
  //UPDATE PROCESS END


});//ready() end



//DATEPICKER INITIALIZATION
$('#order_date,#delivery_date,#cheque_date').datepicker({
      autoclose: true,
      format: 'dd-mm-yyyy',
      todayHighlight: true
    });
    $('#customer_dob,#birthday_person_dob').datepicker({
      calendarWeeks: true,
      todayHighlight: true,
      autoclose: true,
      format: 'dd-mm-yyyy',
      startView: 2
    });
    
    //Datemask dd-mm-yyyy
    //$("#customer_dob,#birthday_person_dob").inputmask("dd-mm-yyyy", {"placeholder": "dd-mm-yyyy"});

    //Timepicker
    /*$('.timepicker').timepicker({
      showInputs: false,
    });*/

    //Sale Items Modal Operations Start
    function show_sales_item_modal(row_id){
      $('#sales_item').modal('toggle');
      //$("#popup_tax_id").select2();

      //Find the item details
      var item_name = $("#td_data_"+row_id+"_0").html();
      var tax_type = $("#tr_tax_type_"+row_id).val();
      var tax_id = $("#tr_tax_id_"+row_id).val();
      var description = $("#description_"+row_id).val();
      var sales_price = $("#sales_price_"+row_id).val();

      /*Discount*/
      var item_discount_input = $("#item_discount_input_"+row_id).val();
      var item_discount_type = $("#item_discount_type_"+row_id).val();

      //Set to Popup
      $("#item_discount_input").val(item_discount_input);
      $("#item_discount_type").val(item_discount_type).select2();
      $("#popup_sales_price").val(sales_price);

      $("#popup_item_name").html(item_name);
      $("#popup_tax_type").val(tax_type).select2();
      $("#popup_tax_id").val(tax_id).select2();
      $("#popup_row_id").val(row_id);
      $("#popup_description").val(description);
    }

    function doSetInfo(row_id, tax_type, tax_id, description, item_discount_input, item_discount_type, newPrice){
      console.log('[doSetInfo] row:', row_id, 'price:', newPrice, 'discount:', item_discount_input);
      var tax = parseFloat($('option:selected', "#popup_tax_id").attr('data-tax'));
      if(typeof newPrice !== 'undefined'){
        $("#sales_price_"+row_id).val(newPrice);
      }
      $("#item_discount_input_"+row_id).val(item_discount_input);
      $("#item_discount_type_"+row_id).val(item_discount_type);
      $("#tr_tax_type_"+row_id).val(tax_type);
      $("#tr_tax_id_"+row_id).val(tax_id);
      $("#description_"+row_id).val(description);
      $("#tr_tax_value_"+row_id).val(tax);
      var item_id=$("#tr_item_id_"+row_id).val();
      make_subtotal(item_id,row_id);
      $('#sales_item').modal('hide');
    }

    function set_info(){
      var row_id = $("#popup_row_id").val();
      var tax_type = $("#popup_tax_type").val();
      var tax_id = $("#popup_tax_id").val();
      var description = $("#popup_description").val();
      var item_discount_input = $("#item_discount_input").val();
      var item_discount_type = $("#item_discount_type").val();
      var popupPrice = parseFloat($("#popup_sales_price").val()) || 0;

      var originalPrice = parseFloat($("#tr_sales_price_temp_"+row_id).val()) || 0;
      var currentPrice = parseFloat($("#sales_price_"+row_id).val()) || 0;
      var priceChanged = (popupPrice !== currentPrice && popupPrice > 0);

      var oldDiscount = parseFloat($("#item_discount_input_"+row_id).val()) || 0;
      var newDiscount = parseFloat(item_discount_input) || 0;
      var discountChanged = (oldDiscount !== newDiscount && newDiscount > 0);

      console.log('[set_info] priceChanged:', priceChanged, 'discountChanged:', discountChanged, 'popupPrice:', popupPrice, 'currentPrice:', currentPrice);

      // Price change needs approval — close modal first so SweetAlert isn't blocked
      if(priceChanged && typeof MPApproval !== 'undefined'){
        $('#sales_item').modal('hide');
        MPApproval.request('price_override', {
          original_price: originalPrice,
          new_price: popupPrice
        }, function(approved, ctx){
          console.log('[set_info] price_override approved:', approved);
          if(approved){
            // Discount also changed? Check that too
            if(discountChanged && typeof MPApproval !== 'undefined'){
              var percentage = (item_discount_type === 'Percentage') ? newDiscount : 0;
              MPApproval.request('discount', {percentage: percentage, amount: newDiscount}, function(discApproved, discCtx){
                if(discApproved){
                  doSetInfo(row_id, tax_type, tax_id, description, item_discount_input, item_discount_type, popupPrice);
                } else {
                  doSetInfo(row_id, tax_type, tax_id, description, 0, item_discount_type, popupPrice);
                }
              });
            } else {
              doSetInfo(row_id, tax_type, tax_id, description, item_discount_input, item_discount_type, popupPrice);
            }
          } else {
            toastr['warning']('Price change cancelled');
          }
        });
        return;
      }

      // Only discount changed — close modal first so SweetAlert isn't blocked
      if(discountChanged && typeof MPApproval !== 'undefined'){
        $('#sales_item').modal('hide');
        var percentage = (item_discount_type === 'Percentage') ? newDiscount : 0;
        MPApproval.request('discount', {percentage: percentage, amount: newDiscount}, function(approved, ctx){
          console.log('[set_info] discount approved:', approved);
          if(approved){
            doSetInfo(row_id, tax_type, tax_id, description, item_discount_input, item_discount_type, popupPrice);
          } else {
            toastr['warning']('Discount cancelled');
          }
        });
        return;
      }

      doSetInfo(row_id, tax_type, tax_id, description, item_discount_input, item_discount_type, popupPrice);
    }
    function set_tax_value(row_id){
      //get the sales price of the item
      var tax_type = $("#tr_tax_type_"+row_id).val();
      var tax = $("#tr_tax_value_"+row_id).val(); //%
      var qty=($("#item_qty_"+row_id).val());
          qty = (isNaN(qty)) ? 0 :qty;

      var sales_price = parseFloat($("#sales_price_"+row_id).val());
          sales_price = (isNaN(sales_price)) ? 0 :sales_price;
          sales_price = sales_price * qty;

      /*Discount*/
      var item_discount_type = $("#item_discount_type_"+row_id).val();
      var item_discount_input = parseFloat($("#item_discount_input_"+row_id).val());
          item_discount_input = (isNaN(item_discount_input)) ? 0 :item_discount_input;
      
      //Calculate discount      
      var discount_amt;
      if(String(item_discount_type).toLowerCase()==='finalprice'){
        discount_amt=Math.max(0, sales_price-Math.min(sales_price, item_discount_input*qty));
      } else {
        discount_amt=(String(item_discount_type).toLowerCase()==='percentage') ? ((sales_price) * item_discount_input)/100 : (item_discount_input*qty);
      }
     
      sales_price-=parseFloat(discount_amt);

      var tax_amount = (tax_type=='Inclusive') ? calculate_inclusive(sales_price,tax) : calculate_exclusive(sales_price,tax);
      
      $("#item_discount_"+row_id).val(to_Fixed(discount_amt));
      $("#td_data_"+row_id+"_11").val(to_Fixed(tax_amount));
    }
    //Sale Items Modal Operations End

</script>
<script>
  $(function () {
    $('input').iCheck({
      checkboxClass: 'icheckbox_square-blue',
      radioClass: 'iradio_square-blue',
      increaseArea: '20%' // optional
    });
  });
</script>
<script type="text/javascript">
  shortcut.add("Alt+m",function(e) {
        e.preventDefault();
        $(".show_payments_modal").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });

  shortcut.add("Alt+h",function(e) {
        e.preventDefault();
        $("#hold_invoice").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });
  shortcut.add("Alt+c",function(e) {
        e.preventDefault();
        $(".Alt_c").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });
  shortcut.add("Alt+a",function(e) {
        e.preventDefault();
        $(".Alt_a").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });
</script>

<script>

//Reset Tooltip
function reset_tooltip() {
  $('[data-toggle="tooltip"]').tooltip("destroy");
  $('[data-toggle="tooltip"]').tooltip(); // re-enabling 
}
$('.search_div').on('scroll', function() {
    if ($(this).scrollTop() + $(this).innerHeight() >= $(this)[0].scrollHeight) {

      if($(".scroll_or_not").val()=="true"){

        //Scroll Restriction Enabled
        $(".scroll_or_not").val("false");
        //Ajax Loader
        $('.ajax-load').show();

        setTimeout(function() {
          //Ajax Request
          load_next_details();  
          //Scroll Restriction Disabled
          $(".scroll_or_not").val("true");
          //Ajax Loader End
          $('.ajax-load').hide();    
        }, 1000);
        
        
      }
      
    }
});

function load_next_details(){
  var last_id = $(".item_box:last").attr("data-item-id");
  get_details(last_id);
}



function get_details(last_id='',show_only_searched=false){

  warehouse_id = $("#posOutletSelector").val();

  $.ajax({
      url: '<?php echo $base_url; ?>pos/get_details',
      type: "post",
      data:{
        last_id       : (!show_only_searched) ? last_id : '',
        customer_id   : $("#customer_id").val(),
        id            : $("#category_id").val(),
        store_id      : $("#store_id").val(),
        warehouse_id  : $("#posOutletSelector").val(),
        price_type    : $("#price_type").val() || 'retail',
        item_name     : $("#item_name").val(),
        //search_it  : $("#search_it").val(),
        brand_id  : $("#brand_id").val(),

      },
      beforeSend: function(){
          $('.ajax-load').show();
      }
  }).done(function(data){
      $('.ajax-load').hide();
      
      if(data=='') {
        $(".error_div").show();
      }
      else{
        $(".error_div").hide();
      }


      if(show_only_searched){
        $(".search_div").html('');
      }
      $(".search_div").append(data);
      reset_tooltip();
  }).fail(function(jqXHR, ajaxOptions, thrownError){
      toastr.error('Server not responding. Please try again.');
  });
}


</script>

<script>
// Payment Mode UI Logic — show/hide reference and confirmation fields
function updatePaymentModeFields(container) {
  container = container || document;
  $(container).find('.payment-mode-select').each(function(){
    var $select = $(this);
    var $row = $select.closest('.box-body');
    var requiresRef = $select.find(':selected').data('requires-reference');
    var requiresConfirm = $select.find(':selected').data('requires-confirmation');
    
    var $ref = $row.find('.payment-reference').closest('.row');
    var $confirm = $row.find('.confirmation-status').closest('.row');
    
    if(requiresRef == 1) { $ref.show(); } else { $ref.hide(); $row.find('.payment-reference').val(''); }
    if(requiresConfirm == 1) { $confirm.show(); } else { $confirm.hide(); $row.find('.confirmation-status').val('1'); }
  });
}

// On page load
$(document).ready(function(){
  updatePaymentModeFields();
});

// On change of payment mode
$(document).on('change', '.payment-mode-select', function(){
  updatePaymentModeFields($(this).closest('.payments_div, .box'));
  var suffix = ($(this).attr('id') || '').match(/_(\d+)$/);
  if($(this).val() === 'paystack' && suffix && $('#confirmation_status_' + suffix[1]).length){
    $('#confirmation_status_' + suffix[1]).val('0');
  }
  togglePaystackButton();
  toggleMoniepointButton();
});

// After adding new payment row, re-initialize
$(document).ajaxComplete(function(){
  updatePaymentModeFields();
  togglePaystackButton();
  toggleMoniepointButton();
});

// Show/hide Generate Paystack Link button
function togglePaystackButton(){
  var hasPaystack = false;
  $('.payment-mode-select').each(function(){
    if($(this).val() == 'paystack'){ hasPaystack = true; }
  });
  if(hasPaystack){
    $('#btn-generate-paystack').removeClass('hide');
  } else {
    $('#btn-generate-paystack').addClass('hide');
  }
}

// Generate Paystack Payment Link
function generatePaystackLink(savedSalesId, requestedAmount, requestedCustomerId){
  var base_url = $('#base_url').val();
  var grand_total = $('.sales_div_tot_payble').text().replace(/,/g,'').trim();
  var outstanding = $('.sales_div_tot_balance').text().replace(/,/g,'').trim();
  var $selectedPaystackMode = $('.payment-mode-select').filter(function(){ return $(this).val() === 'paystack'; }).first();
  var selectedSuffix = ($selectedPaystackMode.attr('id') || '').match(/_(\d+)$/);
  var selectedPaymentAmount = selectedSuffix
    ? parseFloat(String($('#amount_' + selectedSuffix[1]).val() || '').replace(/,/g,'')) : 0;
  var amount = parseFloat(requestedAmount) || selectedPaymentAmount || parseFloat(outstanding) || parseFloat(grand_total) || 0;
  var customer_id = requestedCustomerId || $('#customer_id').val();
  if(!savedSalesId && $('#sales_id').length){ savedSalesId = $('#sales_id').val(); }
  if(!$selectedPaystackMode.length){
    toastr['error']('Select MartPoint Pay as the payment method first.');
    return;
  }

  // A Paystack charge needs a saved sale reference to post against. For a new
  // POS sale, save it as pending first, then create the payment link.
  if(!savedSalesId){
    if(pendingPaystackLinkRequest){ return; }
    var $paystackMode = $selectedPaystackMode;
    if(!$paystackMode.length){
      toastr['error']('Select MartPoint Pay as the payment method first.');
      return;
    }
    var suffix = ($paystackMode.attr('id') || '').match(/_(\d+)$/);
    var row = suffix ? suffix[1] : '1';
    var selectedAmount = selectedPaymentAmount || amount;
    if($('#confirmation_status_' + row).length){ $('#confirmation_status_' + row).val('0'); }
    pendingPaystackLinkRequest = { amount: selectedAmount, customer_id: customer_id };
    toastr.info('Saving the sale before creating its payment link…');
    save(false, false);
    return;
  }

  if(amount <= 0){
    toastr['error']('Total amount must be greater than zero');
    return;
  }

  // Get customer email and phone
  $.ajax({
    type: 'POST',
    url: base_url + 'customers/get_customer_details',
    data: { customer_id: customer_id, store_id: $('#store_id').val() },
    dataType: 'json',
    success: function(customer){
      var email = (customer && customer.email) ? customer.email : '';
      var phone = (customer && customer.mobile) ? customer.mobile : '';
      var customer_name = (customer && customer.customer_name) ? customer.customer_name : '';

      if(!email){
        // Prompt for email if not available
        email = prompt('Customer email is required for MartPoint Pay. Enter email:');
        if(!email) { return; }
      }

      $('#paystack-link-modal').modal('show');
      $('#paystack-link-loading').removeClass('hide');
      $('#paystack-link-result').addClass('hide');
      $('#paystack-link-error').addClass('hide');

      $.ajax({
        type: 'POST',
        url: base_url + <?= json_encode(($payment_provider ?? 'paystack') === 'nomba' ? 'nomba/generate_link' : ((($payment_provider ?? '') === 'payaza') ? 'payaza/generate_link' : 'paystack/generate_link')); ?>,
        data: {
          amount: amount,
          email: email,
          phone: phone,
          customer_id: customer_id,
          sales_id: savedSalesId
        },
        dataType: 'json',
        success: function(res){
          $('#paystack-link-loading').addClass('hide');
          if(res.status){
            if(res.merchant_key&&res.split_account_code){startPayazaPosCheckout(res,email);return;}
            var checkoutUrl=res.authorization_url||res.checkout_url||res.checkoutLink||'';
            $('#paystack-link-url').val(checkoutUrl);
            $('#paystack-whatsapp-share').attr('href', 'https://wa.me/?text=' + encodeURIComponent('Hi ' + customer_name + ', please complete your payment of ₦' + amount.toFixed(2) + ' here: ' + checkoutUrl));
            $('#paystack-email-share').attr('href', 'mailto:' + email + '?subject=Payment Link&body=Please complete your payment of ₦' + amount.toFixed(2) + ' here: ' + encodeURIComponent(checkoutUrl));

            // Generate QR Code
            var qrApi = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(checkoutUrl);
            $('#paystack-qr-code').html('<img src="' + qrApi + '" alt="QR Code" style="max-width:100%;">');

            $('#paystack-link-result').removeClass('hide');
          } else {
            $('#paystack-link-error').text(res.message || 'Failed to generate link').removeClass('hide');
          }
        },
        error: function(){
          $('#paystack-link-loading').addClass('hide');
          $('#paystack-link-error').text('Network error. Please try again.').removeClass('hide');
        }
      });
    }
  });
}

function startPayazaPosCheckout(res,email){
  if(Number(res.platform_fee||0)>0&&!window.confirm('MartPoint platform fee: NGN '+Number(res.platform_fee).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2})+'. Customer checkout total: NGN '+Number(res.amount).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2})+'. Continue?')){$('#paystack-link-modal').modal('hide');return;}
  var launch=function(){if(!window.PayazaCheckout){$('#paystack-link-error').text('Payaza checkout could not load.').removeClass('hide');return;}var verified=false;var checkout=PayazaCheckout.setup({merchant_key:res.merchant_key,connection_mode:res.connection_mode,checkout_amount:Number(res.amount),currency_code:'NGN',email_address:res.email||email,first_name:res.first_name||'Customer',last_name:res.last_name||'Customer',phone_number:res.phone||'0000000000',transaction_reference:res.reference,split_accounts:[{code:res.split_account_code}],additional_details:{sales_id:String(res.sales_id||'')},callback:function(){ $.getJSON(base_url+'payaza/verify_checkout',{reference:res.reference}).done(function(v){if(v.status){verified=true;toastr.success(v.message||'Payaza payment confirmed.');$('#paystack-link-modal').modal('hide');setTimeout(function(){window.location.reload();},500);}else{$('#paystack-link-error').text(v.message||'Payment is not confirmed yet.').removeClass('hide');}}).fail(function(){$('#paystack-link-error').text('Could not verify yet. Check the sale before requesting another payment.').removeClass('hide');});},onClose:function(){if(!verified)toastr.info('Checkout closed. Sale payment remains pending verification.');}});checkout.showPopup();};
  if(window.PayazaCheckout){launch();return;}var script=document.createElement('script');script.src='https://checkout-v2.payaza.africa/js/v1/bundle.js';script.onload=launch;script.onerror=function(){$('#paystack-link-error').text('Payaza checkout could not load.').removeClass('hide');};document.head.appendChild(script);
}

function copyPaystackLink(){
  var copyText = document.getElementById('paystack-link-url');
  copyText.select();
  document.execCommand('copy');
  toastr['success']('Link copied to clipboard!');
}

// Show/hide Moniepoint Transfer button
function toggleMoniepointButton(){
  var hasMoniepoint = false;
  $('.payment-mode-select').each(function(){
    if($(this).val() == 'moniepoint'){ hasMoniepoint = true; }
  });
  if(hasMoniepoint){
    $('#btn-generate-moniepoint').removeClass('hide');
  } else {
    $('#btn-generate-moniepoint').addClass('hide');
  }
}

// Generate a Monnify dynamic transfer account for this sale
function generateMoniepointAccount(){
  var base_url = $('#base_url').val();
  var grand_total = $('.sales_div_tot_payble').text().replace(/,/g,'').trim();
  var amount = parseFloat(grand_total) || 0;
  var customer_id = $('#customer_id').val();

  if(amount <= 0){
    toastr['error']('Total amount must be greater than zero');
    return;
  }

  $.ajax({
    type: 'POST',
    url: base_url + 'customers/get_customer_details',
    data: { customer_id: customer_id, store_id: $('#store_id').val() },
    dataType: 'json',
    success: function(customer){
      var email = (customer && customer.email) ? customer.email : '';
      var phone = (customer && customer.mobile) ? customer.mobile : '';
      var customer_name = (customer && customer.customer_name) ? customer.customer_name : '';

      $('#moniepoint-transfer-modal').modal('show');
      $('#moniepoint-loading').removeClass('hide');
      $('#moniepoint-result').addClass('hide');
      $('#moniepoint-error').addClass('hide');
      $('#moniepoint-status').html('');

      $.ajax({
        type: 'POST',
        url: base_url + 'monnify/generate_transfer_account',
        data: {
          amount: amount,
          email: email,
          phone: phone,
          customer_name: customer_name,
          customer_id: customer_id
        },
        dataType: 'json',
        success: function(res){
          $('#moniepoint-loading').addClass('hide');
          if(res.status){
            $('#moniepoint-account-number').text(res.account_number);
            $('#moniepoint-bank-name').text(res.bank_name);
            $('#moniepoint-account-name').text(res.account_name);
            $('#moniepoint-amount').text('₦' + amount.toFixed(2));
            $('#moniepoint-expiry').text(res.expiry_time || 'one-time account');
            $('#moniepoint-reference').text(res.payment_reference);

            // Auto-fill the reference input on the moniepoint payment row so the
            // webhook can reconcile the saved sale to this transaction.
            $('.payments_div').each(function(){
              if($(this).find('.payment-mode-select').val() == 'moniepoint'){
                $(this).find('.payment-reference').val(res.payment_reference);
              }
            });

            $('#moniepoint-result').removeClass('hide');
          } else {
            $('#moniepoint-error').text(res.message || 'Failed to generate account').removeClass('hide');
          }
        },
        error: function(){
          $('#moniepoint-loading').addClass('hide');
          $('#moniepoint-error').text('Network error. Please try again.').removeClass('hide');
        }
      });
    }
  });
}

// Verify the transfer live against Monnify
function checkMoniepointPayment(){
  var base_url = $('#base_url').val();
  var reference = $('#moniepoint-reference').text().trim();
  if(!reference){ return; }

  $('#btn-check-moniepoint').prop('disabled', true);
  $('#moniepoint-status').html('<i class="fa fa-spinner fa-spin"></i> Checking...');

  $.ajax({
    type: 'POST',
    url: base_url + 'monnify/verify',
    data: { payment_reference: reference },
    dataType: 'json',
    success: function(res){
      $('#btn-check-moniepoint').prop('disabled', false);
      if(res.status && (res.payment_status == 'PAID' || res.payment_status == 'OVERPAID')){
        $('#moniepoint-status').html('<span class="label label-success" style="font-size:14px;"><i class="fa fa-check"></i> Payment confirmed — save the sale</span>');
        // Flip the confirmation select on the moniepoint row to Confirmed
        $('.payments_div').each(function(){
          if($(this).find('.payment-mode-select').val() == 'moniepoint'){
            $(this).find('.confirmation-status').val('1');
          }
        });
      } else if(res.status){
        $('#moniepoint-status').html('<span class="label label-warning">Status: ' + res.payment_status + ' — ask the customer to complete the transfer</span>');
      } else {
        $('#moniepoint-status').html('<span class="label label-danger">' + (res.message || 'Could not verify') + '</span>');
      }
    },
    error: function(){
      $('#btn-check-moniepoint').prop('disabled', false);
      $('#moniepoint-status').html('<span class="label label-danger">Network error. Try again.</span>');
    }
  });
}
</script>

<!-- Clock In Modal -->
<div class="modal fade" id="clockInModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-clock-o"></i> <span id="clockTitle">Clock In</span></h4>
      </div>
      <div class="modal-body text-center">
        <video id="clockVideo" autoplay playsinline muted style="width:100%;max-width:300px;border-radius:8px;"></video>
        <canvas id="clockCanvas" style="display:none;"></canvas>
        <p id="clockStatus" class="text-muted">Click the button below to capture your face.</p>
        <button id="captureBtn" class="btn btn-primary btn-block"><i class="fa fa-camera"></i> Capture Face</button>
        <button id="confirmClockBtn" class="btn btn-success btn-block" style="display:none;"><i class="fa fa-check"></i> Confirm Clock In</button>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  var clockStream = null;
  var clockImage = null;
  var isClockedIn = false;

  function updateClockUi(state){
    isClockedIn = state;
    $('#clockInBtn b').text(isClockedIn ? ' Clock Out' : ' Clock In');
    $('#clockInBtn i').attr('class', isClockedIn ? 'fa fa-sign-out text-red' : 'fa fa-clock-o text-yellow');
    $('#clockTitle').text(isClockedIn ? 'Clock Out' : 'Clock In');
    $('#confirmClockBtn').html(isClockedIn ? '<i class="fa fa-check"></i> Confirm Clock Out' : '<i class="fa fa-check"></i> Confirm Clock In');
  }

  function checkStatus(){
    $.getJSON('<?= base_url('attendance/status_ajax'); ?>', function(res){
      updateClockUi(res.clocked_in);
    });
  }
  checkStatus();

  $('#clockInBtn').click(function(e){
    e.preventDefault();
    // Reset modal for current state
    updateClockUi(isClockedIn);
    $('#captureBtn').show();
    $('#confirmClockBtn').hide();
    $('#clockStatus').text('Click the button below to capture your face.');
    clockImage = null;
    $('#clockInModal').modal('show');
    startCamera();
  });

  function startCamera(){
    var video = document.getElementById('clockVideo');
    if(navigator.mediaDevices && navigator.mediaDevices.getUserMedia){
      navigator.mediaDevices.getUserMedia({video:{facingMode:'user'}, audio:false}).then(function(stream){
        clockStream = stream;
        video.srcObject = stream;
        video.muted = true;
        video.play();
      }).catch(function(err){
        $('#clockStatus').text('Camera access denied or unavailable. Please allow camera access or check your device.');
        console.error('Clock-in camera error:', err);
      });
    } else {
      $('#clockStatus').text('Camera is not supported on this browser/device.');
    }
  }

  function stopCamera(){
    if(clockStream){ clockStream.getTracks().forEach(function(t){ t.stop(); }); clockStream = null; }
  }

  $('#captureBtn').click(function(){
    var video = document.getElementById('clockVideo');
    var canvas = document.getElementById('clockCanvas');
    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 480;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    clockImage = canvas.toDataURL('image/png');
    $('#clockStatus').text('Face captured. Click Confirm to proceed.');
    $('#captureBtn').hide();
    $('#confirmClockBtn').show();
  });

  $('#confirmClockBtn').click(function(){
    if(!clockImage){ toastr.warning('Please capture your face first.'); return; }
    $('#clockStatus').text('Getting location...');
    var payload = {face_image: clockImage};
    if(navigator.geolocation){
      navigator.geolocation.getCurrentPosition(function(pos){
        payload.lat = pos.coords.latitude;
        payload.lng = pos.coords.longitude;
        sendClock(payload);
      }, function(){
        sendClock(payload);
      });
    } else {
      sendClock(payload);
    }
  });

  function enablePosCheckout(){
    $('#posClockInBanner').slideUp();
    $('#hold_invoice, .show_payments_modal, #show_cash_modal, #pay_all').prop('disabled', false).removeAttr('title');
    updateClockUi(true); // top bar now shows Clock Out
  }

  function sendClock(payload){
    var wasClockedIn = isClockedIn;
    var url = isClockedIn ? '<?= base_url('attendance/clock_out'); ?>' : '<?= base_url('attendance/clock_in'); ?>';
    $.post(url, payload, function(res){
      if(res.status === 'success'){
        toastr['success'](res.message);
        $('#clockInModal').modal('hide');
        // Immediately flip local UI — don't wait for async status check
        updateClockUi(!wasClockedIn);
        if(!wasClockedIn){
          enablePosCheckout();
        }
        // Verify with server in background
        setTimeout(checkStatus, 500);
      } else {
        toastr['error'](res.message || 'Clock action failed');
      }
    }, 'json').fail(function(xhr){
      toastr['error']('Network error. Please try again.');
      console.log('Clock action error:', xhr.responseText);
    });
  }

  $('#clockInModal').on('hidden.bs.modal', function(){ stopCamera(); });
})();
</script>

<script>
/* ─── Network Status Indicator ─── */
function updateNetworkStatus() {
  var badgeLi = document.getElementById('offlineBadgeLi');
  if (!badgeLi) return;
  if (navigator.onLine) {
    badgeLi.style.display = 'none';
  } else {
    badgeLi.style.display = '';
    toastr.warning('You are offline. Some features may be limited.', 'Network Status');
  }
}

window.addEventListener('online', updateNetworkStatus);
window.addEventListener('offline', updateNetworkStatus);
updateNetworkStatus();

/* ─── Offline Sync & Retry Buttons ─── */
function checkCacheAge(){
  if (typeof MPOfflineDB === 'undefined') return;
  MPOfflineDB.getMeta('lastSync').then(function(ts){
    if (ts) {
      var d = new Date(ts);
      var hoursAgo = Math.round((Date.now() - d) / 3600000);
      var label = hoursAgo < 1 ? 'just now' : hoursAgo + 'h ago';
      $('#syncOfflineBtn').attr('title', 'Last synced: ' + d.toLocaleString() + ' (' + label + ')');
      if (hoursAgo >= 24) {
        toastr.warning('Your offline cache is ' + hoursAgo + ' hours old. Please sync for latest data.', 'Cache Stale');
        $('#syncOfflineBtn').find('i').addClass('text-red').removeClass('text-yellow');
      }
    } else {
      $('#syncOfflineBtn').attr('title', 'Never synced — click to cache offline data');
    }
  }).catch(function(){});
}
function checkRetryButton(){
  if (typeof MPOfflineDB === 'undefined') return;
  MPOfflineDB.countPendingSales().then(function(count){
    $('#retrySalesLi').toggle(count > 0 && navigator.onLine);
  }).catch(function(){});
}

$(document).ready(function(){
  // Check for any pending sales on load
  if (typeof updatePendingSalesBadge === 'function') {
    setTimeout(updatePendingSalesBadge, 1000);
  }
  checkCacheAge();
  checkRetryButton();
  window.addEventListener('online', checkRetryButton);
  window.addEventListener('offline', function(){$('#retrySalesLi').hide();});

  // Retry button
  $('#retrySalesBtn').on('click', function(e){
    e.preventDefault();
    if (!navigator.onLine) {
      toastr.warning('Cannot retry while offline.');
      return;
    }
    if (typeof retryQueuedSales === 'function') {
      retryQueuedSales();
    }
  });

  // Clear Cache button
  $('#clearCacheBtn').on('click', function(e){
    e.preventDefault();
    if (typeof MPOfflineDB === 'undefined') {
      toastr.error('Offline database not available.');
      return;
    }
    swal({
      title: "Clear Offline Cache?",
      text: "This will remove all cached items, customers and hold invoices. Queued sales will NOT be deleted.",
      icon: "warning",
      buttons: ["Cancel", "Clear Cache"],
      dangerMode: true
    }).then(function(willClear){
      if (willClear) {
        // Preserve queued sales by selectively clearing stores
        MPOfflineDB.open().then(function(db){
          var tx = db.transaction(['items', 'itemDetails', 'customers', 'holdInvoices'], 'readwrite');
          tx.objectStore('items').clear();
          tx.objectStore('itemDetails').clear();
          tx.objectStore('customers').clear();
          tx.objectStore('holdInvoices').clear();
          tx.oncomplete = function(){
            toastr.success('Offline cache cleared. Queued sales preserved.', 'Cache Cleared');
            $('#syncOfflineBtn').attr('title', 'Never synced — click to cache offline data');
            $('#syncOfflineBtn').find('i').removeClass('text-red').addClass('text-yellow');
          };
        }).catch(function(){
          toastr.error('Failed to clear cache.');
        });
      }
    });
  });

  $('#syncOfflineBtn').on('click', function(e){
    e.preventDefault();
    if (!navigator.onLine) {
      toastr.warning('Cannot sync while offline. Please connect to network first.');
      return;
    }
    if (typeof MPOfflineDB === 'undefined') {
      toastr.error('Offline database not available.');
      return;
    }
    var $btn = $(this);
    var originalHtml = $btn.html();
    $btn.html('<i class="fa fa-refresh fa-spin text-yellow"></i><b class="hidden-xs"> Syncing...</b>');
    toastr.info('Syncing data for offline use...', 'Offline Sync');

    // Sync items
    $.ajax({
      url: window.base_url + 'items/sync_items_for_offline',
      method: 'GET',
      dataType: 'json',
      data: { store_id: $('#store_id').val(), warehouse_id: $('#posOutletSelector').val() }
    }).then(function(itemRes){
      return MPOfflineDB.saveItems(itemRes);
    }).then(function(itemCount){
      toastr.info(itemCount + ' items cached. Syncing customers...', 'Offline Sync');
      // Sync customers next
      return $.ajax({
        url: window.base_url + 'customers/sync_customers_for_offline',
        method: 'GET',
        dataType: 'json',
        data: { store_id: $('#store_id').val() }
      });
    }).then(function(custRes){
      return MPOfflineDB.saveCustomers(custRes);
    }).then(function(custCount){
      var now = new Date();
      var timeStr = now.toLocaleTimeString();
      MPOfflineDB.setMeta('lastSync', now.toISOString()).catch(function(){});
      toastr.success('Offline sync complete: ' + custCount + ' customers cached.', 'Sync Complete');
      $('#syncOfflineBtn').attr('title', 'Last synced: ' + timeStr).find('i').removeClass('text-red').addClass('text-yellow');
    }).catch(function(err){
      toastr.error('Sync failed. Some data may not be available offline.');
      console.error('Offline sync error:', err);
    }).finally(function(){
      $btn.html(originalHtml);
    });
  });
});

/* ─── PayPlan / Installment Functions ─── */
var bnplActive = false;
function toggleBnplSection(){
  bnplActive = !bnplActive;
  $('#bnpl_section').toggle(bnplActive);
  $('#btn-toggle-bnpl').toggleClass('btn-purple btn-warning');
  if(bnplActive){
    calculateBnpl();
    toastr.info('PayPlan mode active. Set down payment and installments, then save.');
  } else {
    $('#amount_1').val('');
    calculate_payments();
  }
}
function calculateBnpl(){
  if(!bnplActive) return;
  var totGrand = parseFloat($('.tot_grand').text()) || 0;
  var downPct  = parseFloat($('#bnpl_down_pct').val()) || 0;
  var count    = parseInt($('#bnpl_count').val()) || 3;
  var downAmt  = Math.round((totGrand * downPct / 100) * 100) / 100;
  var remain   = Math.round((totGrand - downAmt) * 100) / 100;
  var eachAmt  = count > 0 ? (Math.round((remain / count) * 100) / 100) : 0;
  $('#bnpl_down_amt').val(downAmt.toFixed(2));
  $('#bnpl_each_amt').val(eachAmt.toFixed(2));
  // Auto-fill payment amount 1 with down payment
  $('#amount_1').val(downAmt.toFixed(2));
  syncBnplPaymentType();
  calculate_payments();
}
function syncBnplPaymentType(){
  // Keep the recorded down-payment row in sync with the chosen PayPlan method
  if(!bnplActive) return;
  var method = $('#bnpl_payment_type').val();
  if(method){
    $('#payment_type_1').val(method).trigger('change');
  }
}
function createInstallmentPlan(salesId, customerId){
  if(!bnplActive) return;
  var totGrand = parseFloat($('.tot_grand').text()) || 0;
  var downAmt  = parseFloat($('#bnpl_down_amt').val()) || 0;
  var count    = parseInt($('#bnpl_count').val()) || 3;
  var eachAmt  = parseFloat($('#bnpl_each_amt').val()) || 0;
  var freq     = $('#bnpl_frequency').val();
  var firstDue = $('#bnpl_first_due').val();
  var lateFee  = parseFloat($('#bnpl_late_fee').val()) || 0;
  var downPaid = downAmt > 0;
  var paymentType = $('#bnpl_payment_type').val() || $('#payment_type_1').val() || 'Cash';

  $.ajax({
    url: window.base_url + 'installments/create_from_pos',
    type: 'POST',
    dataType: 'json',
    data: {
      sales_id: salesId,
      customer_id: customerId,
      total_amount: totGrand,
      down_payment_amount: downAmt,
      down_payment_paid: downPaid ? 1 : 0,
      down_payment_type: paymentType,
      installment_count: count,
      installment_amount: eachAmt,
      frequency: freq,
      first_due_date: firstDue,
      late_fee_per_day: lateFee,
      [window.csrfName]: window.csrfHash
    },
    success: function(res){
      if(res.status === 'success'){
        toastr.success('Installment plan created: ' + res.plan_code, 'PayPlan');
      } else {
        toastr.warning('Sale saved but installment plan could not be created: ' + res.message);
      }
      bnplActive = false;
      $('#bnpl_section').hide();
      $('#btn-toggle-bnpl').removeClass('btn-warning').addClass('btn-purple');
    },
    error: function(){
      toastr.warning('Sale saved but PayPlan plan creation failed. Please create it manually from Installments.');
      bnplActive = false;
      $('#bnpl_section').hide();
      $('#btn-toggle-bnpl').removeClass('btn-warning').addClass('btn-purple');
    }
  });
}
</script>

<!-- Customer Benefits Modal -->
<div class="modal fade" id="customerBenefitsModal" tabindex="-1">
<div class="modal-dialog modal-md">
<div class="modal-content">
<div class="modal-header">
<button type="button" class="close" data-dismiss="modal">&times;</button>
<h4 class="modal-title"><i class="fa fa-gift"></i> Customer Benefits</h4>
</div>
<div class="modal-body" style="max-height:400px;overflow-y:auto;">
<div id="benefitsLoading" class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Loading...</div>
<table class="table table-bordered table-striped" id="benefitsTable" style="display:none;">
<thead class="bg-gray"><tr><th>Type</th><th>Detail</th><th>Value</th><th>Status</th><th>Action</th></tr></thead>
<tbody id="benefitsBody"></tbody>
</table>
<div id="benefitsEmpty" class="text-center text-muted" style="display:none;padding:20px;">No benefits available</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
</div>
</div>
</div>
</div>

<script src="<?=base_url();?>theme/js/pos_loyalty.js"></script>
<script>
var currentCustomerBenefits = [];
function fetchCustomerByBarcode(){
    var barcode = $('#customer_barcode_scan').val().trim();
    if(!barcode) return;
    var postData = { barcode: barcode };
    postData[window.csrfName] = window.csrfHash;
    $.post(base_url + 'customers/get_customer_by_barcode', postData, function(data){
        if(data && data.id){
            // Select customer in dropdown
            var option = new Option(data.customer_name + ' (' + data.mobile + ')', data.id, true, true);
            $('#customer_id').append(option).trigger('change');
            $('#customer_id').trigger({type:'select2:select', params:{data:{id:data.id, text:data.customer_name, mobile:data.mobile, previous_due:data.previous_due||0, tot_advance:data.tot_advance||0}}});
            set_the_previous_due(data.previous_due||0, data.tot_advance||0);
            loadLoyaltyData(data.id);
            currentCustomerBenefits = data.benefits || [];
            if(currentCustomerBenefits.length > 0){
                $('#btnViewBenefits').show();
                toastr.info('Customer has ' + currentCustomerBenefits.length + ' benefit(s)');
            } else {
                $('#btnViewBenefits').hide();
            }
            $('#customer_barcode_scan').val('');
        } else {
            toastr.error('Customer not found');
        }
    }, 'json').fail(function(){ toastr.error('Failed to fetch customer'); });
}
function showCustomerBenefits(){
    $('#customerBenefitsModal').modal('show');
    $('#benefitsLoading').hide();
    $('#benefitsTable').hide();
    $('#benefitsEmpty').hide();
    if(!currentCustomerBenefits || currentCustomerBenefits.length === 0){
        $('#benefitsEmpty').show();
        return;
    }
    var html = '';
    currentCustomerBenefits.forEach(function(b){
        var statusLabel = b.eligible ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Expired</span>';
        var actionBtn = '';
        if(b.type === 'gift_card' && b.eligible){
            actionBtn = '<button class="btn btn-xs btn-warning" onclick="applyGiftCard(\''+b.card_number+'\')">Apply</button>';
        } else if(b.type === 'store_credit' && b.eligible){
            actionBtn = '<button class="btn btn-xs btn-info" onclick="applyStoreCredit('+b.id+','+b.value+')">Apply</button>';
        } else if(b.type === 'coupon' && b.eligible){
            actionBtn = '<button class="btn btn-xs btn-primary" onclick="applyCoupon(\''+b.code+'\')">Apply</button>';
        }
        html += '<tr>';
        html += '<td><span class="label label-default">'+b.type.replace('_',' ').toUpperCase()+'</span></td>';
        html += '<td>'+b.label+'</td>';
        html += '<td>'+(b.type=='coupon' && b.type_ ? (b.type_=='percentage'?b.value+'%':store_number_format(b.value)) : store_number_format(b.value))+'</td>';
        html += '<td>'+statusLabel+'</td>';
        html += '<td>'+actionBtn+'</td>';
        html += '</tr>';
    });
    $('#benefitsBody').html(html);
    $('#benefitsTable').show();
}
</script>

<!-- Custom Order Capture Modal -->
<div class="modal fade" id="customOrderModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header" style="background:#F39C12;color:#fff;">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-pencil-square-o"></i> Custom Order Specs</h4>
      </div>
      <div class="modal-body">
        <p class="text-muted" style="font-size:12px;">This is a made-to-order item. Capture what the customer wants before adding to the cart.</p>
        <div id="customOrderModalBody"></div>
        <hr>
        <div class="form-group">
          <label>Sale Price <span class="text-danger">*</span></label>
          <input type="text" class="form-control only_currency" id="co_price" value="0.00">
        </div>
      </div>
      <div class="modal-footer">
        <input type="hidden" id="co_item_id">
        <input type="hidden" id="co_item_name">
        <input type="hidden" id="co_tax_id">
        <input type="hidden" id="co_tax_type">
        <input type="hidden" id="co_tax">
        <input type="hidden" id="co_tax_name">
        <input type="hidden" id="co_item_tax_amt">
        <input type="hidden" id="co_discount_type">
        <input type="hidden" id="co_discount">
        <input type="hidden" id="co_batch_lot">
        <input type="hidden" id="co_barcode">
        <input type="hidden" id="co_barcode_id">
        <input type="hidden" id="co_serial">
        <input type="hidden" id="co_imei">
        <input type="hidden" id="co_warranty">
        <input type="hidden" id="co_service_bit">
        <input type="hidden" id="co_purchase_price">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" onclick="submitCustomOrderToCart()"><i class="fa fa-plus"></i> Add to Cart</button>
      </div>
    </div>
  </div>
</div>

<!-- Selling Unit Picker Modal (pack/piece/box) -->
<div class="modal fade" id="selling_unit_picker_modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header bg-teal">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-cubes"></i> Select Unit</h4>
      </div>
      <div class="modal-body">
        <p class="text-muted" style="font-size:12px;">This product is sold in multiple units. Pick the unit to add to the cart.</p>
        <div id="selling_unit_picker_body"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
      </div>
    </div>
  </div>
</div>

<!-- Variant Attribute Picker Modal (fashion/electronics/footwear/cosmetics) -->
<div class="modal fade" id="variant-picker-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header bg-purple">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-th"></i> Select Variant</h4>
      </div>
      <div class="modal-body">
        <p class="text-muted" style="font-size:12px;">This product has variants. Pick the correct combination to add to the cart.</p>
        <div id="variant-picker-body"></div>
        <input type="hidden" id="vp_parent_id">
        <input type="hidden" id="vp_barcode_data">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="btn_add_variant_to_cart" style="background:#7C3AED;color:#fff;"><i class="fa fa-plus"></i> Add to Cart</button>
      </div>
    </div>
  </div>
</div>

<!-- Variant Picker JS -->
<script type="text/javascript">
var base_url = "<?= base_url(); ?>";
var pendingBarcodeData = null;
// Intercept item selection from pos.js and show variant picker when needed
function mpPosGetItemDetails(item_id, barcodeData){
    var pending = {item_id:item_id, barcodeData:barcodeData};
    $.post(base_url+'pos/get_item_attribute_types', {item_id:item_id, '<?=$this->security->get_csrf_token_name();?>':'<?=$this->security->get_csrf_hash();?>'}, function(res){
        if(res.status == 'success' && res.has_attributes){
            pendingBarcodeData = pending.barcodeData;
            openVariantPicker(item_id, res.attribute_types, res.attribute_map);
        } else {
            get_item_details(item_id, barcodeData);
            $("#item_search").val('');
            pendingBarcodeData = null;
        }
    }, 'json');
}

function openVariantPicker(parent_id, attribute_types, attribute_map){
    $("#vp_parent_id").val(parent_id);
    var html = '';
    attribute_types.forEach(function(type){
        var vals = attribute_map[type] || [];
        html += '<div class="form-group">';
        html += '<label class="text-capitalize">'+type+' <span class="text-danger">*</span></label>';
        html += '<select class="form-control vp-attr" data-type="'+type+'">';
        html += '<option value="">-Select '+type+'-</option>';
        vals.forEach(function(v){ html += '<option value="'+v+'">'+v+'</option>'; });
        html += '</select></div>';
    });
    $("#variant-picker-body").html(html);
    $("#variant-picker-modal").modal('show');
}

$("#btn_add_variant_to_cart").on('click', function(){
    var parent_id = $("#vp_parent_id").val();
    var attributes = {};
    var complete = true;
    $(".vp-attr").each(function(){
        var type = $(this).data('type');
        var val = $(this).val();
        if(!val){ complete = false; return false; }
        attributes[type] = val;
    });
    if(!complete){ alert('Please select all attributes.'); return; }

    $.post(base_url+'pos/find_child_item_by_attributes', {
        parent_id: parent_id,
        attributes: JSON.stringify(attributes),
        '<?=$this->security->get_csrf_token_name();?>':'<?=$this->security->get_csrf_hash();?>'
    }, function(res){
        if(res.status == 'success' && res.item_id){
            get_item_details(res.item_id, pendingBarcodeData);
            $("#variant-picker-modal").modal('hide');
            $("#item_search").val('');
            pendingBarcodeData = null;
        } else {
            alert(res.message || 'Variant not found. Please check attributes.');
        }
    }, 'json');
});
</script>

<?php include"cashier_shift/pos_modal.php"; ?>

<!-- Receipt / WhatsApp share modal -->
<div class="modal fade" id="pos-receipt-modal" tabindex="-1" role="dialog" style="z-index:99999;">
  <div class="modal-dialog" role="document" style="width: 440px; max-width: 96vw;">
    <div class="modal-content">
      <div class="modal-header" style="background:#F3F4F6;">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-receipt text-green"></i> Receipt Saved</h4>
      </div>
      <div class="modal-body" style="padding:0;">
        <iframe id="pos-receipt-iframe" src="" style="width:100%; height: 65vh; border:none;"></iframe>
      </div>
      <div class="modal-footer" style="text-align:center;">
        <a id="pos-receipt-whatsapp" href="#" target="_blank" class="btn" style="background-color:#25D366;color:#fff;">
          <i class="fa fa-whatsapp"></i> Share via WhatsApp
        </a>
        <button type="button" class="btn btn-default" data-dismiss="modal" style="min-width:90px;border:1px solid #6b7280;color:#374151;">
          <i class="fa fa-times"></i> Close
        </button>
      </div>
    </div>
  </div>
</div>

<script>
$(function(){
  var $posLogoutLink = $('a[href$="logout"]');
  if(!$posLogoutLink.length) return;

  $posLogoutLink.on('click', function(e){
    e.preventDefault();
    var href = $(this).attr('href');
    var $self = $(this);
    if($self.data('processing')) return;
    $self.data('processing', true);

    $.post('<?php echo base_url('attendance/needs_clock_out_ajax'); ?>', {
      '<?php echo $this->security->get_csrf_token_name(); ?>':'<?php echo $this->security->get_csrf_hash(); ?>'
    }, function(res){
      $self.data('processing', false);
      if(res.needs_clock_out){
        if(typeof swal === 'undefined'){
          if(confirm('You have not clocked out. Clock out now before logging out?')){
            mpClockOutAndLogout(href);
          }
          return;
        }
        swal({
          title: "Clock Out Required",
          text: "You haven't clocked out for today. Please clock out before signing out.",
          icon: "warning",
          buttons: {
            cancel: "Stay Logged In",
            clockout: {
              text: "Clock Out & Logout",
              value: "clockout",
              closeModal: false
            }
          }
        }).then(function(value){
          if(value === 'clockout'){
            mpClockOutAndLogout(href);
          }
        });
      } else {
        window.location.href = href;
      }
    }, 'json').fail(function(){
      $self.data('processing', false);
      window.location.href = href;
    });
  });

  function mpClockOutAndLogout(href){
    $.post('<?php echo base_url('attendance/clock_out_ajax'); ?>', {
      user_id: <?php echo (int)$this->session->userdata('inv_userid'); ?>,
      '<?php echo $this->security->get_csrf_token_name(); ?>':'<?php echo $this->security->get_csrf_hash(); ?>'
    }, function(res){
      if(res.status === 'success'){
        toastr.success('Clocked out successfully. Signing out...');
        setTimeout(function(){ window.location.href = href; }, 800);
      } else {
        toastr.error(res.message || 'Failed to clock out');
        $posLogoutLink.data('processing', false);
        if(typeof swal !== 'undefined'){
          swal({ title: "Clock Out Failed", text: (res.message || 'Failed to clock out') + ". Please try again or contact admin.", icon: "error" });
        }
      }
    }, 'json').fail(function(){
      toastr.error('Network error. Please try again.');
      $posLogoutLink.data('processing', false);
    });
  }
});
</script>

<?php $logout_warning = $this->session->flashdata('warning'); ?>
<?php if(!empty($logout_warning)): ?>
<script>
$(function(){
  if(typeof toastr !== 'undefined'){
    toastr.warning(<?= json_encode($logout_warning); ?>, 'Clock Out Required', {timeOut: 0, closeButton: true, positionClass: 'toast-top-right'});
  }
});
</script>
<?php endif; ?>
<?php $this->load->view('mobile/bottom_nav', ['active' => 'pos']); ?>
</body>
</html>
