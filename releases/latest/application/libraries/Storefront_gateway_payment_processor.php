<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Provider-neutral fulfilment path for verified storefront gateway payments. */
class Storefront_gateway_payment_processor {
	private $CI;

	public function __construct(){ $this->CI =& get_instance(); }

	/**
	 * Recheck a Paystack order from its saved attempt. This is used by the
	 * browser return, webhooks and the scheduled recovery job so a missed
	 * notification cannot leave a provider-confirmed charge unpaid locally.
	 */
	public function verifyAndFulfilPaystack($reference, $store_id = null){
		$CI=$this->CI;
		$CI->load->model('storefront_model');
		$CI->load->model('paystack_model','paystack');
		$CI->load->model('online_payments_model','onlinepay');
		$CI->load->model('payment_reconcile_model','recon');
		$order=$CI->storefront_model->getOrderByPaymentReference((string)$reference,'paystack');
		if(!$order||($store_id&&(int)$order->store_id!==(int)$store_id))return array('status'=>false,'message'=>'No Paystack order matches this payment reference.');
		$verify=$CI->paystack->verify_transaction((string)$reference,(int)$order->store_id);
		if(empty($verify['status'])||strtolower((string)($verify['payment_status']??''))!=='success'
			||(string)($verify['reference']??'')!==(string)$reference){
			return array('status'=>false,'message'=>'Paystack has not confirmed this payment yet.');
		}
		$expected=(float)($order->provider_checkout_amount??$order->paystack_checkout_amount??$order->grand_total??0);
		$requested=(float)($verify['requested_amount']??$verify['amount']??0);
		$actual=(float)($verify['amount']??0);
		$currency=strtoupper((string)($verify['currency']??''));
		if($expected<=0||abs($requested-$expected)>=0.01||$actual+0.01<$expected||($currency!==''&&$currency!=='NGN')){
			$CI->recon->queue((int)$order->store_id,array(
				'exception_type'=>'discrepancy','provider'=>'paystack','reference'=>(string)$reference,
				'order_id'=>(int)$order->id,'amount'=>$actual,'expected_amount'=>$expected,
				'currency'=>$currency?:null,
				'detail'=>'Verified Paystack payment did not match the saved checkout total for order '.$order->order_code.'. It was held for reconciliation.',
				'detected_by'=>'storefront_payment_recovery','payload'=>$verify,
			));
			return array('status'=>false,'message'=>'Paystack confirmed a payment, but it needs amount or currency reconciliation before it can be applied.');
		}
		$CI->paystack->update_online_order_payment_attempt((string)$reference,'success',(int)$order->store_id);
		$money=$CI->onlinepay->recordGatewayMoney($order,array(
			'provider'=>'paystack','reference'=>(string)$reference,'amount'=>(float)$order->grand_total,
			'transaction_amount'=>$actual,'currency'=>$currency?:null,'transaction_currency'=>$currency?:null,
			'provider_status'=>'SUCCESS','payment_status'=>'success','settle'=>false,
		),'Paystack server verification');
		if(empty($money['recorded'])&&empty($money['duplicate']))return array('status'=>false,'message'=>$money['message']?:'Verified payment could not be recorded safely.');
		$claimed=$CI->storefront_model->claimPaidOrder((int)$order->id,array(
			'paystack_reference'=>(string)$reference,'paystack_amount'=>(float)$order->grand_total,
			'payment_status'=>'paid',
		));
		if(!$claimed&&(string)$order->payment_status!=='paid'){
			if(empty($money['duplicate']))$CI->recon->queue_late_payment((int)$order->store_id,array(
				'provider'=>'paystack','reference'=>(string)$reference,'order_id'=>(int)$order->id,
				'amount'=>$actual,'expected_amount'=>$order->grand_total,'currency'=>$currency?:null,
				'detail'=>'Verified payment received for order '.$order->order_code.' which is no longer payable.',
				'detected_by'=>'storefront_payment_recovery','payload'=>$verify,
			));
			return array('status'=>false,'message'=>'Payment verified but the order is no longer payable; it was sent for reconciliation.');
		}
		$CI->storefront_model->adjustStock((int)$order->id);
		$stock=$CI->storefront_model->getOrder((int)$order->id);
		if(isset($stock->stock_state)&&$stock->stock_state!=='committed')return array('status'=>false,'message'=>'Payment is recorded; stock commitment is still being reconciled.');
		$salesId=(int)$CI->storefront_model->ensureSalesLedger((int)$order->id);
		if(!$salesId)return array('status'=>false,'message'=>'Payment is recorded; the sales ledger is still being reconciled.');
		$CI->onlinepay->postVerifiedLines((int)$order->store_id,(int)$order->id,$salesId);
		if($CI->onlinepay->hasUnpostedVerifiedLines((int)$order->store_id,(int)$order->id))return array('status'=>false,'message'=>'Payment is recorded; sales payment posting is still being reconciled.');
		if($claimed)$CI->storefront_model->recordPurchaseEvent((int)$order->id,'paystack_recovery');
		$CI->storefront_model->fulfilPaidOrder((int)$order->id);
		return array('status'=>true,'claimed'=>(bool)$claimed,'order'=>$CI->storefront_model->getOrder((int)$order->id),'verification'=>$verify);
	}

	public function verifyAndFulfilMonnify($reference, $store_id = null){
		$CI = $this->CI;
		$CI->load->model('storefront_model');
		$CI->load->model('monnify_model', 'monnify');
		$CI->load->model('online_payments_model', 'onlinepay');
		$CI->load->model('payment_reconcile_model', 'recon');
		$order = $CI->storefront_model->getOrderByPaymentReference((string)$reference, 'monnify');
		if(!$order || ($store_id && (int)$order->store_id !== (int)$store_id)){
			return array('status'=>false, 'message'=>'No Monnify order matches this payment reference.');
		}
		$verify = $CI->monnify->verify_transaction((string)$reference, (int)$order->store_id);
		if(empty($verify['status'])) return array('status'=>false, 'message'=>$verify['message'] ?? 'Monnify could not verify this payment.');
		$expected = (float)($order->provider_checkout_amount ?? 0);
		$actual = (float)($verify['amount'] ?? 0);
		$currency = strtoupper((string)($verify['currency'] ?? ''));
		if($expected <= 0 || strtoupper((string)($verify['payment_status'] ?? '')) !== 'PAID'
			|| (string)($verify['payment_reference'] ?? $reference) !== (string)$reference
			|| abs($actual - $expected) > 0.01 || ($currency !== '' && $currency !== 'NGN')){
			if(strtoupper((string)($verify['payment_status'] ?? '')) === 'PAID'){
				$CI->recon->queue((int)$order->store_id, array(
					'exception_type'=>'discrepancy', 'provider'=>'monnify', 'reference'=>(string)$reference,
					'order_id'=>(int)$order->id, 'amount'=>$actual, 'expected_amount'=>$expected,
					'currency'=>$currency ?: 'NGN',
					'detail'=>'Verified Monnify payment did not match the saved storefront checkout amount for order '.$order->order_code.'. It was held for reconciliation.',
					'detected_by'=>'storefront_monnify_verify', 'payload'=>$verify,
				));
			}
			return array('status'=>false, 'message'=>'Payment is not confirmed for the exact order amount yet.');
		}
		$CI->load->model('payment_pricing_model','payment_pricing');
		$CI->payment_pricing->reconcile('monnify',$reference,$actual,isset($verify['fee'])?(float)$verify['fee']:(isset($verify['transaction_fee'])?(float)$verify['transaction_fee']:null),null);

		$CI->db->where('provider', 'monnify')->where('provider_order_id', (string)$reference)
			->where('store_id', (int)$order->store_id)->where('online_order_id', (int)$order->id)
			->update('db_online_order_payment_attempts', array(
				'status'=>'completed', 'capture_reference'=>(string)($verify['transaction_reference'] ?? $reference),
				'updated_at'=>date('Y-m-d H:i:s'),
			));
		$money = $CI->onlinepay->recordGatewayMoney($order, array(
			'provider'=>'monnify', 'reference'=>(string)$reference,
			'amount'=>(float)$order->grand_total, 'transaction_amount'=>$actual,
			'currency'=>'NGN', 'transaction_currency'=>'NGN',
			'provider_reference'=>(string)($verify['transaction_reference'] ?? $reference),
			'provider_status'=>'PAID', 'settle'=>false,
		), 'Monnify server verification');
		if(empty($money['recorded']) && empty($money['duplicate'])) return array('status'=>false, 'message'=>$money['message'] ?? 'Verified payment could not be recorded safely.');
		$claimed = $CI->storefront_model->claimPaidOrder((int)$order->id, array(
			'payment_provider'=>'monnify', 'payment_reference'=>(string)$reference,
			'payment_status'=>'paid',
		));
		$stockCommitted = $CI->storefront_model->adjustStock((int)$order->id);
		$stockState = $CI->storefront_model->getOrder((int)$order->id);
		if(!$stockCommitted && isset($stockState->stock_state) && $stockState->stock_state !== 'committed'){
			return array('status'=>false, 'message'=>'Payment is recorded; stock and fulfilment are still being reconciled.');
		}
		$salesId = (int)$CI->storefront_model->ensureSalesLedger((int)$order->id);
		if(!$salesId) return array('status'=>false, 'message'=>'Payment is recorded; the sales ledger is still being reconciled.');
		$posted = $CI->onlinepay->postVerifiedLines((int)$order->store_id, (int)$order->id, $salesId);
		if(!$posted && $CI->db->field_exists('salespayment_id','db_online_order_payments')
			&& $CI->db->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)
			->where('status','verified')->where('salespayment_id IS NULL')->count_all_results('db_online_order_payments') > 0){
			return array('status'=>false, 'message'=>'Payment is recorded; sales payment posting is still being reconciled.');
		}
		if($claimed) $CI->storefront_model->recordPurchaseEvent((int)$order->id, 'monnify_verify');
		$CI->storefront_model->fulfilPaidOrder((int)$order->id);
		return array('status'=>true, 'claimed'=>(bool)$claimed, 'order'=>$CI->storefront_model->getOrder((int)$order->id), 'verification'=>$verify);
	}

	public function verifyAndFulfilNomba($reference,$store_id=null){
		$CI=$this->CI;$CI->load->model('storefront_model');$CI->load->model('nomba_model','nomba');
		$CI->load->model('online_payments_model','onlinepay');$CI->load->model('payment_reconcile_model','recon');
		$order=$CI->storefront_model->getOrderByPaymentReference((string)$reference,'nomba');
		if(!$order||($store_id&&(int)$order->store_id!==(int)$store_id))return array('status'=>false,'message'=>'No Nomba order matches this payment reference.');
		$verify=$CI->nomba->verify_transaction((string)$reference,(int)$order->store_id);
		if(empty($verify['status']))return array('status'=>false,'message'=>$verify['message']??'Nomba could not verify this payment.');
		$status=strtoupper((string)($verify['payment_status']??''));$expected=(float)($order->provider_checkout_amount??0);$actual=(float)($verify['amount']??0);$currency=strtoupper((string)($verify['currency']??''));
		if($expected<=0||!in_array($status,array('SUCCESS','PAID','COMPLETED','SUCCESSFUL'),true)||(string)($verify['payment_reference']??$reference)!==(string)$reference||abs($actual-$expected)>0.01||($currency!==''&&$currency!=='NGN')){
			if(in_array($status,array('SUCCESS','PAID','COMPLETED','SUCCESSFUL'),true))$CI->recon->queue((int)$order->store_id,array('exception_type'=>'discrepancy','provider'=>'nomba','reference'=>(string)$reference,'order_id'=>(int)$order->id,'amount'=>$actual,'expected_amount'=>$expected,'currency'=>$currency?:'NGN','detail'=>'Verified Nomba payment did not match the saved storefront checkout amount for order '.$order->order_code.'. It was held for reconciliation.','detected_by'=>'storefront_nomba_verify','payload'=>$verify));
			return array('status'=>false,'message'=>'Payment is not confirmed for the exact order amount yet.');
		}
		$CI->load->model('payment_pricing_model','payment_pricing');$CI->payment_pricing->reconcile('nomba',$reference,$actual,isset($verify['fee'])?(float)$verify['fee']:(isset($verify['transaction_fee'])?(float)$verify['transaction_fee']:null),null);
		$tx=(string)($verify['transaction_reference']?:$reference);$now=date('Y-m-d H:i:s');
		$CI->db->where('provider','nomba')->where('provider_order_id',(string)$reference)->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)->update('db_online_order_payment_attempts',array('status'=>'completed','capture_reference'=>$tx,'updated_at'=>$now));
		$money=$CI->onlinepay->recordGatewayMoney($order,array('provider'=>'nomba','reference'=>(string)$reference,'amount'=>(float)$order->grand_total,'transaction_amount'=>$actual,'currency'=>'NGN','transaction_currency'=>'NGN','provider_reference'=>$tx,'provider_status'=>'PAID','settle'=>false),'Nomba server verification');
		if(empty($money['recorded'])&&empty($money['duplicate']))return array('status'=>false,'message'=>$money['message']??'Verified payment could not be recorded safely.');
		$claimed=$CI->storefront_model->claimPaidOrder((int)$order->id,array('payment_provider'=>'nomba','payment_reference'=>(string)$reference,'payment_status'=>'paid'));
		$stockCommitted=$CI->storefront_model->adjustStock((int)$order->id);$stockState=$CI->storefront_model->getOrder((int)$order->id);
		if(!$stockCommitted&&isset($stockState->stock_state)&&$stockState->stock_state!=='committed')return array('status'=>false,'message'=>'Payment is recorded; stock and fulfilment are still being reconciled.');
		$salesId=(int)$CI->storefront_model->ensureSalesLedger((int)$order->id);if(!$salesId)return array('status'=>false,'message'=>'Payment is recorded; the sales ledger is still being reconciled.');
		$posted=$CI->onlinepay->postVerifiedLines((int)$order->store_id,(int)$order->id,$salesId);
		if(!$posted&&$CI->db->field_exists('salespayment_id','db_online_order_payments')&&$CI->db->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)->where('status','verified')->where('salespayment_id IS NULL')->count_all_results('db_online_order_payments')>0)return array('status'=>false,'message'=>'Payment is recorded; sales payment posting is still being reconciled.');
		if($claimed)$CI->storefront_model->recordPurchaseEvent((int)$order->id,'nomba_verify');
		$CI->storefront_model->fulfilPaidOrder((int)$order->id);
		return array('status'=>true,'claimed'=>(bool)$claimed,'order'=>$CI->storefront_model->getOrder((int)$order->id),'verification'=>$verify);
	}

	public function verifyAndFulfilPayaza($reference,$store_id=null){
		$CI=$this->CI;$CI->load->model('storefront_model');$CI->load->model('payaza_model','payaza');
		$CI->load->model('online_payments_model','onlinepay');$CI->load->model('payment_reconcile_model','recon');
		$order=$CI->storefront_model->getOrderByPaymentReference((string)$reference,'payaza');
		if(!$order||($store_id&&(int)$order->store_id!==(int)$store_id))return array('status'=>false,'message'=>'No Payaza order matches this payment reference.');
		$verify=$CI->payaza->verify_transaction((string)$reference);
		if(empty($verify['status']))return array('status'=>false,'message'=>$verify['message']??'Payaza could not verify this payment.');
		$status=strtolower(trim((string)($verify['payment_status']??'')));$expected=(float)($order->provider_checkout_amount??0);
		if($expected<=0)$expected=(float)($order->transaction_grand_total??$order->grand_total??0);
		$actual=(float)($verify['amount']??0);$currency=strtoupper((string)($verify['currency']??''));
		$success=in_array($status,array('completed','funds received','success','successful','paid'),true);
		if(in_array($status,array('failed','transaction failed'),true))$CI->db->where('provider','payaza')->where('provider_order_id',(string)$reference)->where('store_id',(int)$order->store_id)->update('db_online_order_payment_attempts',array('status'=>'failed','updated_at'=>date('Y-m-d H:i:s')));
		if(!$success||(string)($verify['payment_reference']??'')!==(string)$reference||abs($actual-$expected)>0.01||$currency!=='NGN'){
			if($success)$CI->recon->queue((int)$order->store_id,array('exception_type'=>'discrepancy','provider'=>'payaza','reference'=>(string)$reference,'order_id'=>(int)$order->id,'amount'=>$actual,'expected_amount'=>$expected,'currency'=>$currency?:'NGN','detail'=>'Verified Payaza payment did not match the saved storefront checkout amount for order '.$order->order_code.'. It was held for reconciliation.','detected_by'=>'storefront_payaza_verify','payload'=>$verify));
			return array('status'=>false,'message'=>'Payment is not confirmed for the exact order amount yet.');
		}
		$CI->load->model('payment_pricing_model','payment_pricing');$CI->payment_pricing->reconcile('payaza',$reference,$actual,isset($verify['transaction_fee'])?(float)$verify['transaction_fee']:(isset($verify['fee'])?(float)$verify['fee']:null),null);
		$tx=(string)($verify['transaction_reference']?:$reference);$now=date('Y-m-d H:i:s');
		$CI->db->where('provider','payaza')->where('provider_order_id',(string)$reference)->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)
			->update('db_online_order_payment_attempts',array('status'=>'completed','capture_reference'=>$tx,'updated_at'=>$now));
		$money=$CI->onlinepay->recordGatewayMoney($order,array('provider'=>'payaza','reference'=>(string)$reference,'amount'=>(float)$order->grand_total,'transaction_amount'=>$actual,
			'currency'=>'NGN','transaction_currency'=>'NGN','provider_reference'=>$tx,'provider_status'=>'COMPLETED','settle'=>false),'Payaza server verification');
		if(empty($money['recorded'])&&empty($money['duplicate']))return array('status'=>false,'message'=>$money['message']??'Verified payment could not be recorded safely.');
		$claimed=$CI->storefront_model->claimPaidOrder((int)$order->id,array('payment_provider'=>'payaza','payment_reference'=>(string)$reference,'payment_status'=>'paid'));
		$stockCommitted=$CI->storefront_model->adjustStock((int)$order->id);$stockState=$CI->storefront_model->getOrder((int)$order->id);
		if(!$stockCommitted&&isset($stockState->stock_state)&&$stockState->stock_state!=='committed')return array('status'=>false,'message'=>'Payment is recorded; stock and fulfilment are still being reconciled.');
		$salesId=(int)$CI->storefront_model->ensureSalesLedger((int)$order->id);if(!$salesId)return array('status'=>false,'message'=>'Payment is recorded; the sales ledger is still being reconciled.');
		$posted=$CI->onlinepay->postVerifiedLines((int)$order->store_id,(int)$order->id,$salesId);
		if(!$posted&&$CI->db->field_exists('salespayment_id','db_online_order_payments')&&$CI->db->where('store_id',(int)$order->store_id)->where('online_order_id',(int)$order->id)->where('status','verified')->where('salespayment_id IS NULL')->count_all_results('db_online_order_payments')>0)return array('status'=>false,'message'=>'Payment is recorded; sales payment posting is still being reconciled.');
		if($claimed)$CI->storefront_model->recordPurchaseEvent((int)$order->id,'payaza_verify');
		$CI->storefront_model->fulfilPaidOrder((int)$order->id);
		return array('status'=>true,'claimed'=>(bool)$claimed,'order'=>$CI->storefront_model->getOrder((int)$order->id),'verification'=>$verify);
	}
}
