<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Central-owned pricing rules and immutable per-payment quote/reconciliation ledger. */
class Payment_pricing_model extends CI_Model {
	private $providers = array('paystack','nomba','monnify','payaza');
	private $methods = array('all','card','bank_transfer','ussd','bank');

	public function rules(){
		if(!$this->db->table_exists('db_payment_pricing_rules')) return array();
		return $this->db->order_by('provider')->order_by('currency')->order_by('payment_method')
			->get('db_payment_pricing_rules')->result();
	}

	public function save_rule(array $input, $user_id){
		$provider = strtolower(trim((string)($input['provider'] ?? '')));
		$method = strtolower(trim((string)($input['payment_method'] ?? 'all')));
		$currency = strtoupper(trim((string)($input['currency'] ?? 'NGN')));
		if(!in_array($provider,$this->providers,true) || !in_array($method,$this->methods,true) || !preg_match('/^[A-Z]{3}$/',$currency))
			return array('status'=>false,'message'=>'Choose a supported provider, payment method and three-letter currency.');
		$fields = array('provider_fee_percent','provider_fee_fixed','provider_fee_min','provider_fee_cap','provider_tax_percent','settlement_fee_percent','settlement_fee_fixed','martpoint_fee_percent','martpoint_fee_fixed','martpoint_fee_min','martpoint_fee_cap');
		$row = array('provider'=>$provider,'payment_method'=>$method,'currency'=>$currency,'updated_by'=>(int)$user_id ?: null,
			'negative_margin_authorized'=>!empty($input['negative_margin_authorized'])?1:0,'active'=>!empty($input['active'])?1:0,
			'customer_fee_allowed'=>!empty($input['customer_fee_allowed'])?1:0,'merchant_fee_allowed'=>!empty($input['merchant_fee_allowed'])?1:0);
		foreach($fields as $field){
			$value = trim((string)($input[$field] ?? '0'));
			if(!is_numeric($value) || (float)$value < 0) return array('status'=>false,'message'=>'Pricing values must be zero or greater.');
			$row[$field] = (float)$value;
		}
		if($row['provider_fee_percent']>100 || $row['provider_tax_percent']>100 || $row['settlement_fee_percent']>100 || $row['martpoint_fee_percent']>100)
			return array('status'=>false,'message'=>'Percentage values cannot exceed 100.');
		$exists=$this->db->where(array('provider'=>$provider,'payment_method'=>$method,'currency'=>$currency))->count_all_results('db_payment_pricing_rules')>0;
		if($exists)$this->db->where(array('provider'=>$provider,'payment_method'=>$method,'currency'=>$currency))->update('db_payment_pricing_rules',$row);
		else $this->db->insert('db_payment_pricing_rules',$row);
		return array('status'=>!$this->db->error()['code'],'message'=>$this->db->error()['code']?'Could not save pricing rule.':'Pricing rule saved.');
	}

	public function update_provider_approval($provider,$commercial,$settlement,$note){
		$provider = strtolower(trim((string)$provider));
		if(!in_array($provider,$this->providers,true) || !$this->db->table_exists('db_payment_gateway_accounts')) return array('status'=>false,'message'=>'Provider settings are unavailable.');
		$cols = $this->db->list_fields('db_payment_gateway_accounts');
		$providerField = in_array('provider',$cols,true)?'provider':(in_array('gateway',$cols,true)?'gateway':null);
		if(!$providerField) return array('status'=>false,'message'=>'Provider account schema is unavailable.');
		$data = array('commercial_terms_approved'=>!empty($commercial)?1:0,'settlement_model_approved'=>!empty($settlement)?1:0,'approval_note'=>substr(trim((string)$note),0,500));
		foreach(array_keys($data) as $col) if(!$this->db->field_exists($col,'db_payment_gateway_accounts')) unset($data[$col]);
		if(!$data) return array('status'=>false,'message'=>'Run the latest database update first.');
		$this->db->where($providerField,$provider)->update('db_payment_gateway_accounts',$data);
		return array('status'=>!$this->db->error()['code'],'message'=>$this->db->error()['code']?'Could not save provider approval.':'Provider approval saved.');
	}

	public function provider_approved($provider){
		if(!$this->db->table_exists('db_payment_gateway_accounts')) return false;
		$cols=$this->db->list_fields('db_payment_gateway_accounts');
		$field=in_array('provider',$cols,true)?'provider':(in_array('gateway',$cols,true)?'gateway':null);
		if(!$field || !$this->db->field_exists('commercial_terms_approved','db_payment_gateway_accounts') || !$this->db->field_exists('settlement_model_approved','db_payment_gateway_accounts')) return false;
		$row=$this->db->where($field,strtolower((string)$provider))->get('db_payment_gateway_accounts')->row();
		return $row && (int)$row->commercial_terms_approved===1 && (int)$row->settlement_model_approved===1;
	}

	public function provider_config($provider){
		$provider=strtolower((string)$provider);
		if(!$this->db->table_exists('db_payment_gateway_accounts'))return array('pricing_model'=>'separate','gateway_fee_handling'=>$provider==='paystack'?'native':'merchant_absorbed');
		$row=$this->db->where('provider',$provider)->get('db_payment_gateway_accounts')->row();
		return array('pricing_model'=>$row && ($row->pricing_model??'')==='inclusive'?'inclusive':'separate',
			'gateway_fee_handling'=>$row?strtolower((string)($row->gateway_fee_handling??'')):($provider==='paystack'?'native':'merchant_absorbed'),
			'native_passthrough_disabled'=>$row?(int)($row->native_passthrough_disabled??0):0);
	}

	public function inclusive_ready($provider){
		$config=$this->provider_config($provider);
		return $config['pricing_model']==='inclusive' && $config['gateway_fee_handling']==='martpoint_calculated'
			&& ($provider!=='paystack'||$config['native_passthrough_disabled']===1)
			&& $this->provider_approved($provider) && (bool)$this->active_rule($provider,'NGN','all');
	}

	public function save_provider_config($provider,$pricing_model,$handling,$native_disabled=false){
		$provider=strtolower(trim((string)$provider));$pricing_model=$pricing_model==='inclusive'?'inclusive':'separate';$handling=strtolower(trim((string)$handling));
		if(!in_array($provider,$this->providers,true)||!in_array($handling,array('native','martpoint_calculated','merchant_absorbed'),true))return array('status'=>false,'message'=>'Choose a supported provider fee-handling option.');
		if($handling==='native'&&$provider!=='paystack')return array('status'=>false,'message'=>'Native customer pass-through is currently supported only by Paystack.');
		if($pricing_model==='inclusive'&&$handling!=='martpoint_calculated')return array('status'=>false,'message'=>'Inclusive Fees require MartPoint-calculated processing fees from an active verified provider rate.');
		if($provider==='paystack'&&$pricing_model==='inclusive'&&!$native_disabled)return array('status'=>false,'message'=>'Confirm that Paystack Dashboard fee pass-through has been disabled before activating Inclusive Fees.');
		if($pricing_model==='inclusive'&&(!$this->provider_approved($provider)||!$this->active_rule($provider,'NGN','all')))return array('status'=>false,'message'=>'Approve the negotiated terms and settlement model, and save an active NGN all-method rule before switching this provider to Inclusive Fees.');
		if(!$this->db->table_exists('db_payment_gateway_accounts'))return array('status'=>false,'message'=>'Provider settings are unavailable.');
		$update=array('pricing_model'=>$pricing_model,'gateway_fee_handling'=>$handling,'native_passthrough_disabled'=>$provider==='paystack'?(int)(bool)$native_disabled:0);
		// Existing Paystack/Monnify split APIs already expose who bears processing costs.
		// Preserve the current value for native Paystack pass-through.
		if(in_array($provider,array('paystack','monnify'),true) && $handling!=='native' && $this->db->field_exists('fee_bearer','db_payment_gateway_accounts'))
			$update['fee_bearer']=$handling==='merchant_absorbed'?'merchant':'platform';
		$this->db->where('provider',$provider)->update('db_payment_gateway_accounts',$update);
		if($this->db->affected_rows()===0 && $this->db->where('provider',$provider)->count_all_results('db_payment_gateway_accounts')===0)return array('status'=>false,'message'=>'Configure this provider in Central before setting pricing.');
		return array('status'=>!$this->db->error()['code'],'message'=>$this->db->error()['code']?'Could not save provider pricing configuration.':'Provider pricing configuration saved.');
	}

	public function active_rule($provider,$currency='NGN',$method='all'){
		if(!$this->db->table_exists('db_payment_pricing_rules')) return null;
		$currency=strtoupper((string)$currency);$method=strtolower((string)$method);
		$row=$this->db->where(array('provider'=>strtolower((string)$provider),'payment_method'=>$method,'currency'=>$currency,'active'=>1))->get('db_payment_pricing_rules')->row();
		if(!$row && $method!=='all') $row=$this->db->where(array('provider'=>strtolower((string)$provider),'payment_method'=>'all','currency'=>$currency,'active'=>1))->get('db_payment_pricing_rules')->row();
		return $row;
	}

	/** Quote one total fee. Provider costs and MartPoint margin are components of that fee. */
	public function quote($provider,$base_amount,$currency='NGN',$fee_payer='customer',$method='all'){
		if(!$this->inclusive_ready($provider))return array('status'=>false,'message'=>'Inclusive Fees are not active and approved for this provider.');
		$rule=$this->active_rule($provider,$currency,$method);
		if(!$rule) return array('status'=>false,'message'=>'Central has not configured an active pricing rule for this provider and currency.');
		$base=max(0,(float)$base_amount);$payer=$fee_payer==='merchant'?'merchant':'customer';
		if($payer==='customer' && (int)$rule->customer_fee_allowed!==1)return array('status'=>false,'message'=>'Central has disabled customer-borne MartPoint fees for this provider and payment method.');
		if($payer==='merchant' && (int)$rule->merchant_fee_allowed!==1)return array('status'=>false,'message'=>'Central has disabled merchant-borne MartPoint fees for this provider and payment method.');
		$providerCost=function($amount)use($rule){
			$providerFee=(float)$amount*(float)$rule->provider_fee_percent/100+(float)$rule->provider_fee_fixed;
			if((float)$rule->provider_fee_min>0)$providerFee=max($providerFee,(float)$rule->provider_fee_min);
			if((float)$rule->provider_fee_cap>0)$providerFee=min($providerFee,(float)$rule->provider_fee_cap);
			$providerFee += (float)$amount*(float)$rule->settlement_fee_percent/100+(float)$rule->settlement_fee_fixed;
			$providerFee += $providerFee*(float)$rule->provider_tax_percent/100;
			return round($providerFee,2);
		};
		$total=(float)$base*(float)$rule->martpoint_fee_percent/100+(float)$rule->martpoint_fee_fixed;
		if((float)$rule->martpoint_fee_min>0)$total=max($total,(float)$rule->martpoint_fee_min);
		if((float)$rule->martpoint_fee_cap>0)$total=min($total,(float)$rule->martpoint_fee_cap);
		$total=round($total,2);$checkout=round($base+($payer==='customer'?$total:0),2);
		// Provider cost is estimated on the actual collected amount; MartPoint's fee remains the single published total.
		$providerCost=$providerCost($checkout);
		$margin=round($total-$providerCost,2);
		$settlement=round($base-($payer==='merchant'?$total:0),2);
		if($margin<0 && empty($rule->negative_margin_authorized)) return array('status'=>false,'message'=>'This pricing rule would create a negative MartPoint margin and has not been authorised by Central.');
		if($settlement<0) return array('status'=>false,'message'=>'The fee exceeds the order amount; checkout is blocked.');
		return array('status'=>true,'rule'=>$rule,'base_amount'=>round($base,2),'checkout_amount'=>$checkout,'total_fee'=>$total,
			'expected_provider_cost'=>round($providerCost,2),'martpoint_gross_margin'=>round($margin,2),
			'expected_merchant_settlement'=>$settlement,'fee_payer'=>$payer,'payment_method'=>$method,'currency'=>strtoupper($currency));
	}

	public function record_quote($provider,$reference,$store_id,$order_id,$quote){
		if(empty($quote['status'])||!$this->db->table_exists('db_payment_pricing_ledger')) return 0;
		$existing=$this->db->where(array('provider'=>strtolower((string)$provider),'provider_reference'=>(string)$reference))->get('db_payment_pricing_ledger')->row();
		if($existing)return (int)$existing->id;
		$row=array('provider'=>strtolower((string)$provider),'provider_reference'=>(string)$reference,'store_id'=>(int)$store_id,'online_order_id'=>(int)$order_id,
			'payment_type'=>'checkout','payment_method'=>$quote['payment_method'],'currency'=>$quote['currency'],'base_amount'=>$quote['base_amount'],'checkout_amount'=>$quote['checkout_amount'],
			'quoted_total_fee'=>$quote['total_fee'],'expected_provider_cost'=>$quote['expected_provider_cost'],'expected_merchant_settlement'=>$quote['expected_merchant_settlement'],
			'martpoint_gross_margin'=>$quote['martpoint_gross_margin'],'fee_payer'=>$quote['fee_payer'],'negative_margin_authorized'=>(int)$quote['rule']->negative_margin_authorized,
			'rule_id'=>(int)$quote['rule']->id,'pricing_snapshot'=>json_encode($quote['rule']),'settlement_status'=>'quoted',
			'net_martpoint_revenue'=>(float)$quote['total_fee'],'profitability_status'=>'quoted');
		$this->db->insert('db_payment_pricing_ledger',$row);
		return $this->db->insert_id() ?: 0;
	}

	public function saved_quote($provider,$reference){
		if(!$this->db->table_exists('db_payment_pricing_ledger'))return null;
		$row=$this->db->where(array('provider'=>strtolower((string)$provider),'provider_reference'=>(string)$reference))->get('db_payment_pricing_ledger')->row();
		if(!$row)return null;
		$snapshot=json_decode((string)$row->pricing_snapshot,true);
		return array('status'=>true,'rule'=>(object)(is_array($snapshot)?$snapshot:array('id'=>$row->rule_id,'negative_margin_authorized'=>$row->negative_margin_authorized)),
			'base_amount'=>(float)$row->base_amount,'checkout_amount'=>(float)$row->checkout_amount,'total_fee'=>(float)$row->quoted_total_fee,
			'expected_provider_cost'=>(float)$row->expected_provider_cost,'martpoint_gross_margin'=>(float)$row->martpoint_gross_margin,
			'expected_merchant_settlement'=>(float)$row->expected_merchant_settlement,'fee_payer'=>$row->fee_payer,
			'payment_method'=>$row->payment_method,'currency'=>$row->currency);
	}

	public function recent_ledger(){
		if(!$this->db->table_exists('db_payment_pricing_ledger'))return array();
		return $this->db->order_by('id','DESC')->limit(100)->get('db_payment_pricing_ledger')->result();
	}

	/** Store refund reversals without inventing whether the published fee was refunded. */
	public function record_refund($provider,$reference,$refund_amount,$status='completed'){
		$row=$this->db->where(array('provider'=>strtolower((string)$provider),'provider_reference'=>(string)$reference))->get('db_payment_pricing_ledger')->row();
		if(!$row)return false;
		$data=array('refunded_amount'=>max((float)$row->refunded_amount,(float)$refund_amount),'profitability_status'=>'refund_review','net_martpoint_revenue'=>null,'net_gross_margin'=>null,'updated_at'=>date('Y-m-d H:i:s'));
		return $this->db->where('id',(int)$row->id)->update('db_payment_pricing_ledger',$data);
	}

	/** Paystack disputes are tracked idempotently by provider reference and current dispute state. */
	public function record_dispute($provider,$reference,$amount,$state){
		$row=$this->db->where(array('provider'=>strtolower((string)$provider),'provider_reference'=>(string)$reference))->get('db_payment_pricing_ledger')->row();
		if(!$row)return false;
		$state=strtolower((string)$state);$won=in_array($state,array('won','resolved_won','reversed','deleted'),true);
		$data=array('chargeback_status'=>$won?'won':(in_array($state,array('lost','resolved_lost'),true)?'lost':'open'),
			'chargeback_amount'=>$won?0:max(0,(float)$amount),'profitability_status'=>'chargeback_review','net_martpoint_revenue'=>null,'net_gross_margin'=>null,'updated_at'=>date('Y-m-d H:i:s'));
		return $this->db->where('id',(int)$row->id)->update('db_payment_pricing_ledger',$data);
	}

	/** Central financial view; legacy Separate Fees activity is counted, but its unpriced history stays visibly uncovered. */
	public function financial_overview($from,$to){
		$byProvider=array();foreach($this->providers as $p)$byProvider[$p]=array('volume'=>0.0,'transactions'=>0,'revenue'=>0.0,'priced_transactions'=>0,'provider_cost_expected'=>0.0,'provider_cost_actual'=>0.0,'actual_cost_transactions'=>0,'margin_expected'=>0.0,'margin_actual'=>0.0,'actual_margin_transactions'=>0);
		$successful=array();$salesPaymentIds=array();$seenTransactions=array();$totalVolume=0.0;$transactionCount=0;
		if($this->db->table_exists('db_online_order_payments')){
			$this->db->where('status','verified');
			if($from)$this->db->where('COALESCE(verified_at,recorded_at) >=',$from.' 00:00:00');
			if($to)$this->db->where('COALESCE(verified_at,recorded_at) <=',$to.' 23:59:59');
			$rows=$this->db->get('db_online_order_payments')->result();
			foreach($rows as $r){
				$date=(string)($r->verified_at??$r->recorded_at??'');if($date && (($from&&substr($date,0,10)<$from)||($to&&substr($date,0,10)>$to)))continue;
				$p=strtolower((string)$r->provider);if(!isset($byProvider[$p]))continue;
				if(!empty($r->salespayment_id))$salesPaymentIds[(int)$r->salespayment_id]=true;
				$ref=trim((string)($r->provider_reference??$r->reference??''));$transactionKey=$ref!==''?$p.'|'.$ref:'online-payment|'.(int)$r->id;
				if(isset($seenTransactions[$transactionKey]))continue;
				$seenTransactions[$transactionKey]=true;
				$amount=(float)($r->transaction_amount??$r->amount??0);$byProvider[$p]['volume']+=$amount;$byProvider[$p]['transactions']++;$totalVolume+=$amount;$transactionCount++;
				if($ref!=='')$successful[$p.'|'.$ref]=true;
			}
		}
		if($this->db->table_exists('db_salespayments')){
			if($from)$this->db->where('COALESCE(payment_date,created_date) >=',$from.' 00:00:00');
			if($to)$this->db->where('COALESCE(payment_date,created_date) <=',$to.' 23:59:59');
			$rows=$this->db->get('db_salespayments')->result();
			foreach($rows as $r){
				if((int)($r->status??0)!==1 || (isset($r->confirmation_status)&&(int)$r->confirmation_status!==1))continue;
				if(isset($salesPaymentIds[(int)$r->id]))continue;
				$p=strtolower(trim((string)($r->payment_type??'')));$p=str_replace(' ','',$p);if(!isset($byProvider[$p]))continue;
				$date=(string)($r->payment_date??$r->created_date??'');if($date&&(($from&&substr($date,0,10)<$from)||($to&&substr($date,0,10)>$to)))continue;
				$ref=trim((string)($r->payment_reference??''));$transactionKey=$ref!==''?$p.'|'.$ref:'sales-payment|'.(int)$r->id;
				if(isset($seenTransactions[$transactionKey]))continue;
				$seenTransactions[$transactionKey]=true;
				$amount=(float)($r->payment??0);$byProvider[$p]['volume']+=$amount;$byProvider[$p]['transactions']++;$totalVolume+=$amount;$transactionCount++;
				if($ref!=='')$successful[$p.'|'.$ref]=true;
			}
		}
		$pricedTransactions=0;$trackedRevenue=0.0;$gatewayExpected=0.0;$gatewayActual=0.0;$gatewayActualCount=0;$expectedMargin=0.0;$pendingSettlement=0.0;$pendingCount=0;$discrepancyCount=0;$discrepancyAmount=0.0;$refundReview=0.0;$chargebackReview=0.0;
		if(!$this->db->table_exists('db_payment_pricing_ledger'))$rows=array();
		else{
			$this->db->from('db_payment_pricing_ledger');
			if($from)$this->db->where('created_at >=',$from.' 00:00:00');
			if($to)$this->db->where('created_at <=',$to.' 23:59:59');
			$rows=$this->db->get()->result();
		}
		foreach($rows as $r){
			$date=(string)$r->created_at;if(($from&&substr($date,0,10)<$from)||($to&&substr($date,0,10)>$to))continue;
			$p=strtolower((string)$r->provider);$key=$p.'|'.(string)$r->provider_reference;
			if(!isset($successful[$key]))continue;
			$pricedTransactions++;$trackedRevenue+=(float)$r->quoted_total_fee;$gatewayExpected+=(float)$r->expected_provider_cost;$expectedMargin+=(float)$r->martpoint_gross_margin;
			if($r->actual_provider_cost!==null){$gatewayActual+=(float)$r->actual_provider_cost;$gatewayActualCount++;}
			if(in_array($r->settlement_status,array('pending_settlement','quoted'),true)){$pendingCount++;$pendingSettlement+=(float)$r->expected_merchant_settlement;}
			if(in_array($r->settlement_status,array('discrepancy','negative_margin'),true)){$discrepancyCount++;$discrepancyAmount+=(float)$r->expected_merchant_settlement;}
			if((float)$r->refunded_amount>0){$refundReview+=(float)$r->refunded_amount;}
			if((float)$r->chargeback_amount>0||$r->chargeback_status==='open'){$chargebackReview+=(float)$r->chargeback_amount;}
			if(isset($byProvider[$p])){
				$byProvider[$p]['revenue']+=(float)$r->quoted_total_fee;
				$byProvider[$p]['priced_transactions']++;
				$byProvider[$p]['provider_cost_expected']+=(float)$r->expected_provider_cost;
				$byProvider[$p]['margin_expected']+=(float)$r->martpoint_gross_margin;
				if($r->actual_provider_cost!==null){
					$byProvider[$p]['provider_cost_actual']+=(float)$r->actual_provider_cost;
					$byProvider[$p]['actual_cost_transactions']++;
					$byProvider[$p]['margin_actual']+=round((float)$r->quoted_total_fee-(float)$r->actual_provider_cost,2);
					$byProvider[$p]['actual_margin_transactions']++;
				}
			}
		}
		return array('volume'=>$totalVolume,'transactions'=>$transactionCount,'by_provider'=>$byProvider,'priced_transactions'=>$pricedTransactions,
			'unpriced_transactions'=>max(0,$transactionCount-$pricedTransactions),'tracked_revenue'=>$trackedRevenue,'gateway_expected'=>$gatewayExpected,
			'gateway_actual'=>$gatewayActual,'gateway_actual_count'=>$gatewayActualCount,'gross_margin'=>$expectedMargin,
			'pending_settlement'=>$pendingSettlement,'pending_settlement_count'=>$pendingCount,'discrepancy_count'=>$discrepancyCount,
			'discrepancy_amount'=>$discrepancyAmount,'refund_review'=>$refundReview,'chargeback_review'=>$chargebackReview,'from'=>$from,'to'=>$to);
	}

	public function provider_reports($provider=null,$limit=20){
		if(!$this->db->table_exists('db_payment_provider_reports'))return array();
		if($provider!==null)$this->db->where('provider',strtolower((string)$provider));
		return $this->db->order_by('id','DESC')->limit(max(1,min(100,(int)$limit)))->get('db_payment_provider_reports')->result();
	}

	public function save_provider_report($provider,$from,$to,$snapshot,$userId){
		$provider=strtolower(trim((string)$provider));
		if(!in_array($provider,$this->providers,true)||!$this->db->table_exists('db_payment_provider_reports'))return array('status'=>false,'message'=>'Provider report storage is unavailable. Apply the latest Central update first.');
		$data=array('provider'=>$provider,'date_from'=>$from?:null,'date_to'=>$to?:null,'snapshot_json'=>json_encode($snapshot),'created_by'=>(int)$userId?:null,'created_at'=>date('Y-m-d H:i:s'));
		$this->db->insert('db_payment_provider_reports',$data);
		if($this->db->error()['code'])return array('status'=>false,'message'=>'The report could not be stored.');
		return array('status'=>true,'id'=>(int)$this->db->insert_id(),'message'=>'Report saved.');
	}

	public function saved_provider_report($id){
		if(!$this->db->table_exists('db_payment_provider_reports'))return null;
		$row=$this->db->where('id',(int)$id)->get('db_payment_provider_reports')->row();
		if(!$row)return null;
		$snapshot=json_decode((string)$row->snapshot_json,true);
		if(!is_array($snapshot))return null;
		$row->snapshot=$snapshot;
		return $row;
	}

	public function reconcile($provider,$reference,$actual_amount,$actual_cost=null,$actual_settlement=null){
		$row=$this->db->where(array('provider'=>strtolower((string)$provider),'provider_reference'=>(string)$reference))->get('db_payment_pricing_ledger')->row();
		if(!$row)return false;
		$data=array('actual_provider_cost'=>$actual_cost===null?null:max(0,(float)$actual_cost),'actual_merchant_settlement'=>$actual_settlement===null?null:max(0,(float)$actual_settlement),'updated_at'=>date('Y-m-d H:i:s'));
		if($actual_cost!==null){
			$actualMargin=round((float)$row->quoted_total_fee-(float)$actual_cost,2);$data['martpoint_gross_margin']=$actualMargin;
			if((float)$row->refunded_amount<=0 && (float)$row->chargeback_amount<=0 && $row->chargeback_status!=='open'){
				$data['profitability_status']='actual_provider_cost';$data['net_martpoint_revenue']=(float)$row->quoted_total_fee;$data['net_gross_margin']=$actualMargin;
			}
			if($actualMargin<0 && (int)$row->negative_margin_authorized!==1){
				$data['settlement_status']='negative_margin';
				$data['reconciliation_note']='Actual provider cost created an unauthorised negative margin; flagged for Central review.';
				$data['profitability_status']='negative_margin';$data['net_gross_margin']=null;
			}
		}
		if($actual_cost===null||$actual_settlement===null){
			if(($data['settlement_status']??'')!=='negative_margin'){
				$data['settlement_status']='pending_settlement';$data['reconciliation_note']='Gateway verification confirmed payment; actual provider cost or merchant settlement has not been provided by the API.';
			}
		}
		else{
			$margin=round((float)$row->quoted_total_fee-(float)$actual_cost,2);$data['martpoint_gross_margin']=$margin;
			$matches=abs((float)$actual_amount-(float)$row->checkout_amount)<=0.01
				&& abs((float)$actual_settlement-(float)$row->expected_merchant_settlement)<=0.01
				&& abs((float)$actual_cost-(float)$row->expected_provider_cost)<=0.01;
			$data['settlement_status']=$matches?'matched':'discrepancy';
			$data['reconciliation_note']=$matches?null:'Actual settlement does not match the quoted allocation.';
			if($margin<0 && (int)$row->negative_margin_authorized!==1){$data['settlement_status']='negative_margin';$data['reconciliation_note']='Actual provider cost created an unauthorised negative margin; flagged for Central review.';$data['profitability_status']='negative_margin';$data['net_gross_margin']=null;}
		}
		return $this->db->where('id',(int)$row->id)->update('db_payment_pricing_ledger',$data);
	}
}
