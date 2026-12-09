
//On Enter Move the cursor to desigtation Id
function shift_cursor(kevent,target){

    if(kevent.keyCode==13){
		$("#"+target).focus();
    }
	
}


$(document).off('click.mpSalesSave','#save,#update').on('click.mpSalesSave','#save,#update',function (e) {
  
	var base_url=$("#base_url").val();
  var this_id=this.id;
    //Initially flag set true
    var flag=true;
    var missingFields=[];

    function field_label(id)
    {
      var label=$('label[for="'+id+'"]').first().clone().children().remove().end().text().trim();
      if(label){ return label.replace(/\s+/g,' '); }

      var fallbackLabels={customer_id:'Customer',sales_date:'Sales Date',count_id:'Count #'};
      if(fallbackLabels[id]){ return fallbackLabels[id]; }
      return id.replace(/_/g,' ').replace(/\b\w/g,function(letter){return letter.toUpperCase();});
    }

    function check_field(id)
    {

      if(!$("#"+id).val() ) //Also check Others????
        {

            $('#'+id+'_msg').fadeIn(200).show().html('Required Field').addClass('required');
           // $('#'+id).css({'background-color' : '#E8E2E9'});
            flag=false;
            missingFields.push(field_label(id));
        }
        else
        {
             $('#'+id+'_msg').fadeOut(200).hide();
             //$('#'+id).css({'background-color' : '#FFFFFF'});    //White color
        }
    }


   //Validate Input box or selection box should not be blank or empty
	  check_field("customer_id");
    check_field("sales_date");
    check_field("count_id");
    //check_field("warehouse_id");
	/*if(!isNaN($("#amount").val()) && parseInt($("#amount").val())==0){
        toastr["error"]("You have entered Payment Amount! <br>Please Select Payment Type!");
        return;
    }*/
    
    
	if(flag==false)
	{
		toastr["error"]("Please complete the following required field(s): " + missingFields.join(", ") + ".");
		return;
	}

	//Atleast one record must be added in sales table 
    var rowcount=document.getElementById("hidden_rowcount").value;
	var flag1=false;
	for(var n=1;n<=rowcount;n++){
		if($("#td_data_"+n+"_3").val()!=null && $("#td_data_"+n+"_3").val()!=''){
			flag1=true;
		}	
	}
	
    if(flag1==false){
    	toastr["warning"]("Please Select Item!!");
        $("#item_search").focus();
		return;
    }
    //end


    var standardInvoice = $('#standard_invoice_editor').length > 0;
    if(standardInvoice && window.MPInvoiceWorkflow){
      var invoiceError = window.MPInvoiceWorkflow.validate({
        state: $('#invoice_status').val() || $('[name="invoice_status"]:checked').val() || 'issued',
        timing: Number(String($('#amount').val() || '0').replace(/,/g,'')) > 0 ? 'now' : 'later',
        amount: Number(String($('#amount').val() || '0').replace(/,/g,'')),
        total: Number(String($('#total_amt').text() || '0').replace(/,/g,'')),
        paidPreviously: Number($('#invoice_previous_paid').val() || 0),
        customerIsWalkIn: isWalkInCustomer()
      });
      if(invoiceError){toastr['error'](invoiceError);return;}
    }
    if(!standardInvoice){
    // WALK-IN CUSTOMER CANNOT HAVE CREDIT — must pay in full or create a customer profile
    if(this_id=='save' && isWalkInCustomer()){
      var total_amt = parseFloat($("#total_amt").text()) || 0;
      var paid_amt = parseFloat($("#amount").val()) || 0;
      if(paid_amt < total_amt){
        $("#amount").focus();
        toastr["error"]("Walk-in Customer must pay in full. Credit is not allowed. Please collect full payment or create a registered customer profile.");
        return;
      }

     
        if($("#payment_type").val()==''){
          toastr["warning"]("Please Select Payment Type!!");
          return;
        }
     


    }
    if(this_id=='save'){
      if($("#amount").val()!=''){
          if($("#payment_type").val()==''){
            toastr["warning"]("Please Select Payment Type!!");
            return;
          }
      }
  }

    } // Keep the legacy walk-in/full-payment validation on POS-style callers only.
    var tot_subtotal_amt=$("#subtotal_amt").text();
    var other_charges_amt=$("#other_charges_amt").text();//other_charges include tax calcualated amount
    var tot_discount_to_all_amt=$("#discount_to_all_amt").text();
    var tot_round_off_amt=$("#round_off_amt").text();
    var tot_total_amt=$("#total_amt").text();
    var coupon_discount_amt=$("#coupon_discount_amt").text();

    
    
			//if(confirm("Do You Wants to Save Record ?")){
				e.preventDefault();
				data = new FormData($('#sales-form')[0]);//form name
        /*Check XSS Code*/
        if(!xss_validation(data)){ return false; }
        
        $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
        $("#"+this_id).attr('disabled',true);  //Enable Save or Update button
				var salesId = $('#sales_id').val() || '';
				$.ajax({
				type: 'POST',
				url: base_url+'sales/sales_save_and_update?command='+this_id+'&sales_id='+encodeURIComponent(salesId)+'&rowcount='+rowcount+'&tot_subtotal_amt='+tot_subtotal_amt+'&tot_discount_to_all_amt='+tot_discount_to_all_amt+'&tot_round_off_amt='+tot_round_off_amt+'&tot_total_amt='+tot_total_amt+"&other_charges_amt="+other_charges_amt+"&coupon_discount_amt="+coupon_discount_amt,
				data: data,
				cache: false,
				contentType: false,
				processData: false,
				success: function(result){
         // alert(result);return;
				result=result.split("<<<###>>>");
					if(result[0]=="success")
					{
						location.href=base_url+"sales/invoice/"+result[1];
					}
					else if(result[0]=="failed")
					{
					   toastr['error']("Sorry! Failed to save Record.Try again");
					}
					else
					{
						// Show plain text errors as toastr instead of ugly alert
						var errMsg = result[0] || "";
						if(errMsg.length > 0){
							toastr["error"](errMsg);
							failed.currentTime = 0;
							failed.play();
						}
						else {
							toastr["error"]("Sorry! Failed to save Record. Try again");
						}
					}
					$("#"+this_id).attr('disabled',false);  //Enable Save or Update button
					$(".overlay").remove();

			   },
			   error: function(){
					toastr["error"]("Could not save the invoice. Check your connection and try again.");
					$("#"+this_id).attr('disabled',false);
					$(".overlay").remove();
			   }
			   });
		//}
  
});


$("#item_search").bind("paste", function(e){
    $("#item_search").autocomplete('search');
} );

$("#item_search").autocomplete({
    source: function(data, cb){
        $.ajax({
        	autoFocus:true,
            url: $("#base_url").val()+'items/get_json_items_details',
            method: 'GET',
            dataType: 'json',
            /*showHintOnFocus: true,
			autoSelect: true, 
			
			selectInitial :true,*/
			
            data: {
                name: data.term,
                store_id:$("#store_id").val(),
                warehouse_id:$("#warehouse_id").val(),
                search_for:"sales",
            },
            beforeSend: function() {
                if($("#warehouse_id").val()==''){
                  toastr['warning']("Please Select Branch!");
                  $("#warehouse_id").select2('open');
                  $("#item_search").removeClass('ui-autocomplete-loading');
                  return;
                }
                $("#item_search").addClass('ui-autocomplete-loading');
            },
            success: function(res){
              //console.log(res);
                var result;
                result = [
                    {
                        //label: 'No Records Found '+data.term,
                        label: 'No Records Found ',
                        value: ''
                    }
                ];

                if (res.length) {
                    result = $.map(res, function(el){
                      qty_ = (el.service_bit!=1) ? '--[Qty:'+el.stock+'] --' : '--';
                      pur_price = (el.purchase_price!='') ? '[Pur.Price:'+el.purchase_price+'] --' : '';


                        return {
                            label: el.item_code +qty_+ pur_price + el.label,
                            value: '',
                            id: el.id,
                            item_name: el.value,
                            stock: el.stock,
                            service_bit: el.service_bit,
                            expired: el.expired,
                            barcode: el.barcode || '',
                            batch_lot: el.batch_lot || '',
                            barcode_price: el.barcode_price || '',
                            barcode_mrp: el.barcode_mrp || '',
                        };
                    });
                }

                cb(result);
            },
            error: function(){
                cb([]);
                toastr["error"]("Could not search items. Please try again.");
            }
        });
    },
     response:function(e,ui){
          if(ui.content.length==1){
            $(this).data('ui-autocomplete')._trigger('select', 'autocompleteselect', ui);
            $(this).autocomplete("close");
          }
          //console.log(ui.content[0].id);
        },
        //loader start
        search: function (e, ui) {
        },
        select: function (e, ui) {
            var barcodeData = {};
            if(typeof ui.content!='undefined'){
              console.log("Autoselected first");
              if(isNaN(ui.content[0].id)){
                return;
              }
              var stock=ui.content[0].stock;
              var item_id=ui.content[0].id;
              var service_bit=ui.content[0].service_bit;
              barcodeData = ui.content[0];
            }
            else{
              console.log("manual Selected");
              var stock=ui.item.stock;
              var item_id=ui.item.id;
              var service_bit=ui.item.service_bit;
              barcodeData = ui.item;
            }
            if(service_bit==0 && parseFloat(stock)<=0){
              toastr["warning"](stock+" Items in Stock!!");
              failed.currentTime = 0;
              failed.play();
              return false;
            }

            // Block expired items
            var is_expired = false;
            if(typeof ui.content!='undefined' && ui.content[0].expired){
              is_expired = true;
            }
            else if(typeof ui.item!='undefined' && ui.item.expired){
              is_expired = true;
            }
            if(is_expired){
              toastr["error"]("Expired Item! Cannot sell expired products.");
              failed.currentTime = 0;
              failed.play();
              return false;
            }

            if(service_bit==1){
              return_row_with_data(item_id, barcodeData);
            }
            else {
              if(restrict_quantity(item_id)){
                return_row_with_data(item_id, barcodeData);
              }
            }
            $("#item_search").val('');
            
            
        },   
        //loader end
});


function check_same_item(item_id, price_type){
  price_type = price_type || 'wholesale';
  if($("#sales_table tr").length>1){
    var rowcount=$("#hidden_rowcount").val();
    for(i=0;i<=rowcount;i++){
      if($("#tr_item_id_"+i).val()==item_id && $("#price_type_"+i).val()==price_type){
        increment_qty(i);
        failed.currentTime = 0;
        failed.play();
        return false;
      }
    }//end for
  }
  return true;
}

function return_row_with_data(item_id, barcodeData){
  var price_type = $("#price_type").val() || 'wholesale';
  //CHECK SAME ITEM ALREADY EXIST IN ITEMS TABLE
  var item_check=check_same_item(item_id, price_type);
  if(!item_check){return false;}
  //END

  $("#item_search").addClass('ui-autocomplete-loader-center');
  var base_url=$("#base_url").val();
  var rowcount=$("#hidden_rowcount").val();
  var warehouse_id=$("#warehouse_id").val();
  var customer_id=$("#customer_id").val();
  var price_type=$("#price_type").val() || 'wholesale';
  var postData = {customer_id:customer_id,warehouse_id:warehouse_id,price_type:price_type};
  if(barcodeData && barcodeData.barcode){
    postData.barcode = barcodeData.barcode;
    postData.batch_lot = barcodeData.batch_lot || '';
  }
  $.post(base_url+"sales/return_row_with_data/"+rowcount+"/"+item_id,postData,function(result){
        //alert(result);
        // Handle JSON error responses gracefully
        try {
          var parsed = JSON.parse(result);
          if(parsed.error){
            toastr["error"](parsed.error);
            failed.currentTime = 0;
            failed.play();
            $("#item_search").removeClass('ui-autocomplete-loader-center');
            $("#item_search").removeClass('ui-autocomplete-loading');
            return;
          }
        } catch(e) {
          // Not JSON, proceed normally
        }
        if(typeof result !== 'string' || !/<tr[\s>]/i.test(result)){
          toastr["error"]("Could not add this item to the invoice. Please try again.");
          return;
        }
        $('#sales_table tbody').append(result);
        $("#items_empty_state").remove();
        $("#hidden_rowcount").val(parseInt(rowcount)+1);
        success.currentTime = 0;
        success.play();
        enable_or_disable_item_discount();
    }).fail(function(){
        toastr["error"]("Could not add this item to the invoice. Please try again.");
    }).always(function(){
        $("#item_search").removeClass('ui-autocomplete-loader-center ui-autocomplete-loading');
    });
}
//INCREMENT ITEM
function increment_qty(rowcount){
  var service_bit =$("#service_bit_"+rowcount).val();
  var flag = restrict_quantity($("#tr_item_id_"+rowcount).val(),service_bit);
  if(!flag){ return false;}

  var item_qty=$("#td_data_"+rowcount+"_3").val();
  var available_qty=$("#tr_available_qty_"+rowcount+"_13").val();
  if(service_bit==1 || parseFloat(item_qty)<parseFloat(available_qty)){
    item_qty=parseFloat(item_qty)+1;
    $("#td_data_"+rowcount+"_3").val(format_qty(item_qty));
  }
  calculate_tax(rowcount);
}
//DECREMENT ITEM
function decrement_qty(rowcount){
  var service_bit =$("#service_bit_"+rowcount).val();
  var item_qty=parseFloat($("#td_data_"+rowcount+"_3").val());
  if(service_bit==1 || item_qty<=1){
    $("#td_data_"+rowcount+"_3").val(format_qty(1));
    return;
  }
  $("#td_data_"+rowcount+"_3").val(format_qty(item_qty-1));
  calculate_tax(rowcount);
}

function update_paid_payment_total() {
  var rowcount=$("#paid_amt_tot").attr("data-rowcount");
  var tot=0;
  for(i=1;i<rowcount;i++){
    if(document.getElementById("paid_amt_"+i)){
      tot += parseFloat($("#paid_amt_"+i).html());
    }
  }
  $("#paid_amt_tot").html(format_money(tot));
}
function delete_payment(payment_id){
   swal({
     title: "Are you sure?",
     text: "You want to delete this record?",
     icon: "warning",
     buttons: ["Cancel", "Yes, Delete"],
     dangerMode: true,
   }).then(function(willDelete){
     if(willDelete){
       var base_url=$("#base_url").val();
       $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
       $.post(base_url+"sales/delete_payment",{payment_id:payment_id},function(result){
         if(result=="success")
         {
           toastr["success"]("Record Deleted Successfully!");
           $("#payment_row_"+payment_id).remove();
           success.currentTime = 0;
           success.play();
         }
         else if(result=="failed"){
           toastr["error"]("Failed to Delete .Try again!");
           failed.currentTime = 0;
           failed.play();
         }
         else{
           toastr["error"](result);
           failed.currentTime = 0;
           failed.play();
         }
         $(".overlay").remove();
         update_paid_payment_total();
         restore_customer_list();
       });
     }
   });
}

function restore_customer_list(){
   var base_url=$("#base_url").val();
   var customer_id = $("#customer_id").val();
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $.post(base_url+"customers/restore_customer_list",{customer_id,customer_id},function(result){
        $("#customer_id").select2().empty();
        $("#customer_id").html(result).select2();
        $("#customer_id").trigger('change');
        
        $(".overlay").remove();
        return false;
   });
}

  //Delete Record start
function delete_sales(q_id)
{
  var base_url=$("#base_url").val();
   swal({
     title: "Are you sure?",
     text: "You want to delete this record?",
     icon: "warning",
     buttons: ["Cancel", "Yes, Delete"],
     dangerMode: true,
   }).then(function(willDelete){
     if(willDelete){
       $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
       $.post(base_url+"sales/delete_sales",{q_id:q_id},function(result){
         if(result=="success")
         {
           toastr["success"]("Record Deleted Successfully!");
           if($('#example2').length){$('#example2').DataTable().ajax.reload();}else{window.location.reload();}
         }
         else if(result=="failed"){
           toastr["error"]("Failed to Delete .Try again!");
         }
         else{
           toastr["error"](result);
         }
         $(".overlay").remove();
         return false;
       });
     }
   });
}
//Delete Record end
function cancel_invoice(invoice_id){
  var reason=window.prompt('Why is this invoice being cancelled?');
  if(reason===null){return;}
  reason=$.trim(reason);
  if(!reason){toastr["error"]('Enter a reason to cancel this invoice.');return;}
  var base_url=$("#base_url").val();
  swal({
    title: "Cancel this invoice?",
    text: "The invoice will remain in the records and its stock will be returned.",
    icon: "warning",
    buttons: ["Keep invoice", "Cancel invoice"],
    dangerMode: true
  }).then(function(confirmed){
    if(!confirmed){return;}
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $.post(base_url+"sales/cancel_invoice",{id:invoice_id,reason:reason},function(result){
      if(result==="success"){
        toastr["success"]("Invoice cancelled. Its record has been preserved.");
        if($('#example2').length){$('#example2').DataTable().ajax.reload();}else{window.location.reload();}
      }else{
        toastr["error"](result||'Could not cancel this invoice.');
      }
      $(".overlay").remove();
    }).fail(function(){
      toastr["error"]('Could not cancel this invoice. Please try again.');
      $(".overlay").remove();
    });
  });
}
function multi_delete(){
  var base_url=$("#base_url").val();
    var this_id=this.id;
    
   swal({
     title: "Are you sure?",
     text: "You want to delete selected records?",
     icon: "warning",
     buttons: ["Cancel", "Yes, Delete"],
     dangerMode: true,
   }).then(function(willDelete){
     if(willDelete){
       data = new FormData($('#table_form')[0]);
       if(!xss_validation(data)){ return false; }
       $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
       $("#"+this_id).attr('disabled',true);
       $.ajax({
         type: 'POST',
         url: base_url+'sales/multi_delete',
         data: data,
         cache: false,
         contentType: false,
         processData: false,
         success: function(result){
           if(result=="success")
           {
             toastr["success"]("Record Deleted Successfully!");
             success.currentTime = 0;
             success.play();
             if($('#example2').length){$('#example2').DataTable().ajax.reload();}else{window.location.reload();}
             $(".delete_btn").hide();
             $(".group_check").prop("checked",false).iCheck('update');
           }
           else if(result=="failed")
           {
             toastr["error"]("Sorry! Failed to save Record.Try again!");
             failed.currentTime = 0;
             failed.play();
           }
           else
           {
             toastr["error"](result);
             failed.currentTime = 0;
             failed.play();
           }
           $("#"+this_id).attr('disabled',false);
           $(".overlay").remove();
         }
       });
     }
   });
}

function closeSalesActionMenu(trigger){
	if(!trigger)return;
	var $group=$(trigger).closest('.btn-group');
	$group.removeClass('open');
	$group.find('[data-toggle="dropdown"]').attr('aria-expanded','false');
}

function presentSalesPaymentModal(wrapperSelector, html, modalSelector){
	var $open=$('.pay_now_modal .modal.in, .view_payments_modal .modal.in');
	var render=function(){
		$('.pay_now_modal, .view_payments_modal').empty();
		$(wrapperSelector).html(html);
		$(modalSelector).modal('show');
	};
	if(!$open.length){render();return;}
	var remaining=$open.length;
	$open.one('hidden.bs.modal',function(){
		remaining--;
		if(remaining===0)render();
	});
	$open.modal('hide');
}

function pay_now(sales_id, trigger){
  closeSalesActionMenu(trigger);
  var base_url=$("#base_url").val();
  $.post(base_url+'sales/show_pay_now_modal', {sales_id: sales_id}, function(result) {
    presentSalesPaymentModal('.pay_now_modal', result, '#pay_now');
    //Date picker
    $('.datepicker').datepicker({
      autoclose: true,
    format: 'dd-mm-yyyy',
     todayHighlight: true
    });
  });
}
function view_payments(sales_id, trigger){
  closeSalesActionMenu(trigger);
  var base_url=$("#base_url").val();
  $.post(base_url+'sales/view_payments_modal', {sales_id: sales_id}, function(result) {
    presentSalesPaymentModal('.view_payments_modal', result, '#view_payments_modal');
  });
}

function save_payment(sales_id){
  var base_url=$("#base_url").val();

    //Initially flag set true
    var flag=true;

    function check_field(id)
    {

      if(!$("#"+id).val() ) //Also check Others????
        {

            $('#'+id+'_msg').fadeIn(200).show().html('Required Field').addClass('required');
           // $('#'+id).css({'background-color' : '#E8E2E9'});
            flag=false;
        }
        else
        {
             $('#'+id+'_msg').fadeOut(200).hide();
             //$('#'+id).css({'background-color' : '#FFFFFF'});    //White color
        }
    }


   //Validate Input box or selection box should not be blank or empty
    check_field("amount");
    check_field("payment_date");


    var payment_date=$("#payment_date").val();
    var amount=$("#amount").val();
    var payment_type=$("#payment_type").val();
    var payment_note=$("#payment_note").val();
    var account_id=$("#account_id").val();
    var customer_id=$("#customer_id").val();
    var cheque_number=$("#cheque_number").val();
    var cheque_period=$("#cheque_period").val();
    var payment_idempotency_key=$("#payment_idempotency_key").val();

    if(amount == 0){
      toastr["error"]("Please Enter Valid Amount!");
      return false; 
    }

    if(amount > parseFloat($("#due_amount_temp").html())){
      toastr["error"]("Entered Amount Should not be Greater than Due Amount!");
      return false;
    }

    //verify advance is checked or not
    allow_tot_advance = 'checked';
    if(!$("#allow_tot_advance").prop("checked")){
      allow_tot_advance='';
    }

    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $(".payment_save").attr('disabled',true);  //Enable Save or Update button
    $.post(base_url+'sales/save_payment', {payment_idempotency_key:payment_idempotency_key,cheque_number:cheque_number,cheque_period:cheque_period,allow_tot_advance:allow_tot_advance,customer_id:customer_id,account_id:account_id,sales_id: sales_id,payment_type:payment_type,amount:amount,payment_date:payment_date,payment_note:payment_note}, function(result) {
      result=result;
  //alert(result);return;
        if(result=="success")
        {
          $('#pay_now').modal('toggle');
          toastr["success"]("Payment Recorded Successfully!");
          success.currentTime = 0; 
          success.play();
          if($('#example2').length){$('#example2').DataTable().ajax.reload();}else{window.location.reload();}
        }
        else if(result=="failed")
        {
           toastr["error"]("Sorry! Failed to save Record.Try again!");
           failed.currentTime = 0; 
           failed.play();
        }
        else
        {
          toastr["error"](result);
          failed.currentTime = 0; 
          failed.play();
        }
        $(".payment_save").attr('disabled',false);  //Enable Save or Update button
        $(".overlay").remove();
    });
}

function delete_sales_payment(payment_id){
   swal({
     title: "Are you sure?",
     text: "You want to delete this record?",
     icon: "warning",
     buttons: ["Cancel", "Yes, Delete"],
     dangerMode: true,
   }).then(function(willDelete){
     if(willDelete){
       var base_url=$("#base_url").val();
       $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
       $.post(base_url+"sales/delete_payment",{payment_id:payment_id},function(result){
         if(result=="success")
         {
           $('#view_payments_modal').modal('toggle');
           toastr["success"]("Record Deleted Successfully!");
           success.currentTime = 0;
           success.play();
           if($('#example2').length){$('#example2').DataTable().ajax.reload();}else{window.location.reload();}
         }
         else if(result=="failed"){
           toastr["error"]("Failed to Delete .Try again!");
           failed.currentTime = 0;
           failed.play();
         }
         else{
           toastr["error"](result);
           failed.currentTime = 0;
           failed.play();
         }
         $(".overlay").remove();
       });
     }
   });
}

  function restrict_quantity(item_id,service_bit=0) {
  	var rowcount=$("#hidden_rowcount").val();
  	var available_qty = 0;
  	var count_item_qty = 0;
  	var selected_item_id = 0;
      for(i=1;i<=rowcount;i++){
        if(document.getElementById("tr_item_id_"+i)){
        	selected_item_id = $("#tr_item_id_"+i).val();
            if(parseInt(item_id)==parseInt(selected_item_id)){
	             available_qty = parseFloat($("#tr_available_qty_"+i+"_13").val());
	             count_item_qty += parseFloat($("#td_data_"+i+"_3").val());
          }

        }
      }//end for
      if( service_bit==0 && available_qty!=0 && count_item_qty>=available_qty){
        toastr["warning"]("Only "+available_qty+" Items in Stock!!");
        failed.currentTime = 0; 
        failed.play();
      	return false;
      }
      return true;
  }

  /*$("#warehouse_id").on("change",function(event) {
    $('#sales_table tbody').html('');
    final_total();
    if($("#warehouse_id").val()!=''){
      $("#item_search").attr({ disabled: false,});
    }
    else{
     $("#item_search").attr({ disabled: true,}); 
    }
  });*/

function get_coupon_details(){
  var input_box = $("#coupon_code");
  var coupon_code = $.trim(input_box.val());
  var customer_id = $("#customer_id").val();
  var base_url=$("#base_url").val();

  var coupon_type='';
  var coupon_value=0;
  if(coupon_code!=''){
    input_box.addClass('ui-autocomplete-loading');
    $.post(base_url+'customer_coupon/get_coupon_details', {invoice_type:'sales',coupon_code: coupon_code,customer_id:customer_id}, function(data, textStatus, xhr) {
      var json = $.parseJSON(data);
      coupon_value=json.coupon_value;
      coupon_type=json.coupon_type;

      $(".coupon_value").html(to_Fixed(coupon_value));
      $(".coupon_type").html(coupon_type);  

      $(".div1").removeClass('hide');
      
      if(json.expire_status=='Valid'){
        $(".msg_color").removeClass('alert-warning').addClass('alert-success');
      }
      else{
       $(".msg_color").removeClass('alert-success').addClass('alert-warning'); 
      }
      $("#coupon_code_msg").text(json.message);

      input_box.removeClass('ui-autocomplete-loading');

      final_total();
    });
  }else{
    $(".div1").addClass('hide');
    $(".coupon_value").html(to_Fixed(coupon_value));
    $(".coupon_type").html(coupon_type);  
    final_total();
  }  
}


$("#coupon_code, #customer_id").on("change",function() {
  get_coupon_details();
});
$('#coupon_code').keypress(function (e) {
 var key = e.which;
 // the enter key code
 if(key == 13){
    get_coupon_details();  
  }
});

$('#item_search').keypress(function (e) {
 var key = e.which;
 // the enter key code
 if(key == 13){
    $("#item_search").autocomplete('search');
  }
});
