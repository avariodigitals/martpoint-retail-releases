<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cron Controller
 * Run scheduled reports. Should be called by a server cron job.
 *
 * Example cron (every hour at minute 0):
 * 0 * * * * curl -s "https://yoursite.com/cron/run_scheduled_reports?key=YOUR_SECRET_KEY" > /dev/null 2>&1
 *
 * Or via CLI (local scheduler, no key required):
 * php index.php cron run_scheduled_reports
 */
class Cron extends CI_Controller {

	public function __construct(){
		parent::__construct();
		$this->load->model('report_schedule_model');
		$this->load->model('dashboard_model');
		$this->load->model('email_service');
		$this->load->model('sms_model');
		$this->load->model('debt_reminder_model');
	}

	/**
	 * Recover successful Paystack payments whose browser return or webhook was
	 * missed. Schedule this endpoint every few minutes (or run it from CLI).
	 */
	public function reconcile_storefront_payments($cliKey = ''){
		$requestKey=$this->input->get('key')?:$cliKey;
		$isCli=(php_sapi_name()==='cli');
		if(!$isCli&&!$this->cronKeyValid($requestKey)){
			$this->output->set_status_header(403)->set_content_type('application/json')
				->set_output(json_encode(array('status'=>'error','message'=>'Invalid or missing cron key.')));
			return;
		}
		$result=$this->_runStorefrontPaymentReconciliation();
		if($isCli)echo json_encode($result).PHP_EOL;
		else $this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	protected function _runStorefrontPaymentReconciliation(){
		if(!$this->db->table_exists('db_online_order_paystack_attempts')||!$this->db->table_exists('db_online_orders')){
			return array('status'=>'skipped','checked'=>0,'recovered'=>0,'message'=>'Online Paystack attempt tables are not installed.');
		}
		$attempts=$this->db->select('a.reference,a.store_id')
			->from('db_online_order_paystack_attempts a')
			->join('db_online_orders o','o.id=a.online_order_id AND o.store_id=a.store_id','inner')
			->where_in('a.status',array('initializing','initialized','success'))
			->where_in('o.payment_status',array('unpaid','partially_paid'))
			->where('o.order_status !=','cancelled')
			->where('a.created_at >=',date('Y-m-d H:i:s',time()-7*86400))
			->order_by('a.updated_at','ASC')->limit(50)->get()->result();
		$this->load->library('storefront_gateway_payment_processor');
		$recovered=0;$checked=0;
		foreach($attempts as $attempt){
			$checked++;
			$result=$this->storefront_gateway_payment_processor->verifyAndFulfilPaystack((string)$attempt->reference,(int)$attempt->store_id);
			if(!empty($result['status']))$recovered++;
		}
		return array('status'=>'completed','checked'=>$checked,'recovered'=>$recovered);
	}

    public function communications($cliKey=''){
        $secret=(string)$this->config->item('cron_secret_key');$key=(string)($this->input->get('key')?:$cliKey);
        if(PHP_SAPI!=='cli' && ($secret==='' || $secret==='martpoint_cron_2024' || !hash_equals($secret,$key))){show_error('Invalid cron key. Configure a unique cron_secret_key before using web cron endpoints.',403);return;}
        if(mp_is_central()){$this->load->model('communications_model');$result=$this->communications_model->ready()?$this->communications_model->notify(5):0;}
        else{$this->load->model('communication_automation_model');$result=$this->communication_automation_model->run();}
        $this->output->set_content_type('application/json')->set_output(json_encode(array('success'=>true,'processed'=>$result)));
    }

	/**
	 * Run all due scheduled reports
	 */
	public function run_scheduled_reports($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');

		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}

		$schedules = $this->report_schedule_model->getDueSchedules();
		$results = [];

		foreach($schedules as $schedule){
			$result = $this->_processSchedule($schedule);
			$results[] = $result;
		}
		$paymentRecovery = $this->_runStorefrontPaymentReconciliation();

		$response = [
			'status' => 'completed',
			'processed' => count($results),
			'results' => $results,
			'storefront_payment_recovery' => $paymentRecovery
		];

		if($isCli){
			echo "Cron completed. Processed: {$response['processed']}\n";
			foreach($results as $r){
				echo "  [{$r['report_type']}] {$r['status']}: {$r['message']}\n";
			}
		} else {
			header('Content-Type: application/json');
			echo json_encode($response);
		}
	}

	/**
	 * Automated abandoned-cart recovery. Runs per store that enabled
	 * auto_recovery in Online Store settings. Sends through the store's
	 * configured email/SMS provider only — with no provider configured or
	 * test mode on, nothing reaches a real customer and every attempt is
	 * still audited in db_storefront_cart_reminders.
	 *
	 * GET /cron/cart_recovery?key=<cron_secret_key>  (or CLI)
	 */
	public function cart_recovery($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
        if($this->db->table_exists('db_communication_auto_workflows') && $this->db->table_exists('db_communication_cart_sends')){$this->load->model('communication_automation_model');$processed=$this->communication_automation_model->run('abandoned_cart');$this->_cartRecoveryOut($isCli,array('status'=>'completed','processed'=>$processed,'message'=>'Cart recovery is managed by Automation workflows.'));return;}
		$this->load->model('storefront_model');
		if(!$this->db->table_exists('db_storefront_carts') || !$this->db->field_exists('auto_recovery_enabled', 'db_storefront_settings')){
			$this->_cartRecoveryOut($isCli, ['status'=>'skipped','message'=>'feature tables not installed']);
			return;
		}
		$stores = $this->db->where('auto_recovery_enabled', 1)
			->where('cart_recovery_enabled', 1)
			->where('store_status', 'active')
			->get('db_storefront_settings')->result();
		$results = [];
		foreach($stores as $st){
			$storeId = (int)$st->store_id;
			$testMode = (int)($st->auto_recovery_test ?? 1) === 1;
			$channel = ($st->auto_recovery_channel === 'sms') ? 'sms' : 'email';
			$hours = max(1, (int)($st->abandoned_after_hours ?? 24));
			$store = $this->db->where('id', $storeId)->get('db_store')->row();
			$testRecipient = $store->email ?? null;

			foreach($this->storefront_model->getAbandonedCartsForRecovery($hours, 500, $storeId) as $cart){
				if((int)$cart->store_id !== $storeId) continue;
				// Recheck eligibility at send time — ordered/opted-out/
				// recently-nudged carts are skipped even if just listed.
				if(!$this->storefront_model->cartReminderEligible($cart, $hours)) continue;

				// Atomically claim the reminder slot first so concurrent
				// cron runs / manual nudges can never double-send.
				$claimed = $this->storefront_model->claimCartReminder(
					$cart->id, $storeId, $channel, 'auto',
					$testMode ? $testRecipient : ($channel === 'sms' ? $cart->customer_phone : $cart->customer_email),
					$testMode ? 'test-mode send' : 'auto recovery send', 'cron');
				if(!$claimed) continue;

				$restoreUrl = base_url('store/' . $st->store_slug . '/cart?cart=' . $cart->cart_token);
				$body = $this->_cartRecoveryMessage($store->store_name ?? 'our store', $cart, $restoreUrl);
				$sent = false; $note = '';

				if($testMode){
					$note = 'test mode — redirected to store owner';
				}
				if($channel === 'email'){
					$to = $testMode ? $testRecipient : $cart->customer_email;
					if(empty($to)){ $note = trim($note . ' no recipient'); }
					else {
						$this->email_service->setStoreId($storeId);
						$res = $this->email_service->sendRaw($to, 'You left items in your cart', $body['html'], $body['text'], ['messaging_key'=>'cart:'.$cart->id.':'.date('Y-m-d'),'template_key' => 'cart_recovery', 'related_module' => 'storefront_cart', 'related_record_id' => $cart->id]);
						$sent = !empty($res['success']);
						$note = trim($note . ' ' . ($sent ? 'sent' : 'send failed: ' . $res['message']));
					}
				} else {
					$to = $testMode ? ($store->phone ?? $testRecipient) : $cart->customer_phone;
					if(empty($to)){ $note = trim($note . ' no recipient'); }
					else {
						$resp = $this->sms_model->send_sms($to, $body['text'],array('store_id'=>$storeId,'message_category'=>'promotional','template_key'=>'cart_recovery','messaging_key'=>'cart:'.$cart->id.':'.date('Y-m-d')));
						$sent = is_string($resp) ? (stripos($resp, 'success') !== false || stripos($resp, 'sent') !== false) : (bool)$resp;
						$note = trim($note . ' ' . ($sent ? 'sent' : 'send failed'));
					}
				}
				if(!$sent){ $this->storefront_model->recordCartSendAttempt($cart->id, $storeId); }
				$results[] = ['cart' => (int)$cart->id, 'store' => $storeId, 'channel' => $channel, 'sent' => $sent, 'note' => $note];
			}
		}
		$this->_cartRecoveryOut($isCli, ['status'=>'completed','processed'=>count($results),'results'=>$results]);
	}

	/**
	 * Back-in-stock notifier. Finds subscribed alerts whose item now has
	 * stock and emails each subscriber once (idempotent via notified flag).
	 * GET /cron/back_in_stock?key=<cron_secret_key>  (or CLI)
	 */
	public function back_in_stock($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		$this->load->model('marketing_model', 'marketing_m');
		if(!$this->db->table_exists('db_stock_alerts')){
			$this->_cartRecoveryOut($isCli, ['status'=>'skipped','message'=>'stock_alerts table not installed']);
			return;
		}
		// Recover alerts stranded in the claimed state (notified=2) by a
		// crashed run — last_attempt_at is stamped at claim time, so a claim
		// older than 30 minutes is released back to pending. send_attempts
		// still caps total retries at 5.
		$this->db->where('notified', 2)
			->where('(last_attempt_at IS NULL OR last_attempt_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE))', null, false)
			->update('db_stock_alerts', ['notified' => 0]);
		$sent = 0; $failed = 0;
		foreach($this->marketing_m->getRestockableAlerts(200) as $alert){
			// Claim first — a second cron run can never re-notify.
			$this->db->where('id', $alert->id)->where('notified', 0)
				->update('db_stock_alerts', ['notified' => 2, 'last_attempt_at' => date('Y-m-d H:i:s')]);
			if($this->db->affected_rows() !== 1) continue;
			$store = $this->db->where('id', $alert->store_id)->get('db_store')->row();
			$settings = $this->db->where('store_id', $alert->store_id)->get('db_storefront_settings')->row();
			$itemUrl = base_url('store/' . ($settings->store_slug ?? '') . '/product/' . $alert->item_id);
			$unsub = base_url('storefront/stock_unsubscribe/' . $alert->token);
			$name = $alert->live_name ?: $alert->item_name;
			$ok = false; $err = 'no provider';
			if(!empty($alert->email)){
				$this->email_service->setStoreId($alert->store_id);
				$res = $this->email_service->sendRaw($alert->email,
					$name . ' is back in stock at ' . ($store->store_name ?? 'our store'),
					'<p>Good news — <b>' . htmlspecialchars($name) . '</b> is back in stock.</p>'
					. '<p><a href="' . htmlspecialchars($itemUrl) . '">View it here</a></p>'
					. '<p style="color:#888;font-size:12px;"><a href="' . htmlspecialchars($unsub) . '">Stop these alerts</a></p>',
					$name . " is back in stock — view: {$itemUrl}\nStop alerts: {$unsub}",
					['messaging_key'=>'stock-alert:'.$alert->id.':'.date('Y-m-d'),'template_key' => 'back_in_stock', 'related_module' => 'stock_alert', 'related_record_id' => $alert->id]);
				$ok = !empty($res['success']);
				$err = $ok ? null : ($res['message'] ?? 'send failed');
			}
			// Settle the claim: notified on success; on failure increment
			// send_attempts — the resolver drops alerts after 5 attempts.
			$this->db->where('id', $alert->id)->update('db_stock_alerts', [
				'notified' => $ok ? 1 : 0,
				'notified_at' => $ok ? date('Y-m-d H:i:s') : null,
				'send_attempts' => $ok ? $alert->send_attempts : $alert->send_attempts + 1,
				'last_attempt_at' => date('Y-m-d H:i:s'),
			]);
			$ok ? $sent++ : $failed++;
		}
		$this->_cartRecoveryOut($isCli, ['status'=>'completed','sent'=>$sent,'failed'=>$failed]);
	}

	/**
	 * Background campaign dispatch sweep. Resumes campaigns left
	 * 'partial'/'sending' (batch limit hit, interruption, or rate limit)
	 * and processes up to 60 queued sends per run. Same claim + suppression
	 * + retry semantics as the interactive send path.
	 * GET /cron/campaign_sends?key=<cron_secret_key>  (or CLI)
	 */
	public function campaign_sends($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		$this->load->model('marketing_model', 'marketing_m');
		if(!$this->db->table_exists('db_campaign_sends')){
			$this->_cartRecoveryOut($isCli, ['status'=>'skipped','message'=>'campaign tables not installed']);
			return;
		}
        $this->load->model('communication_schedule_model');$this->communication_schedule_model->run();
		$this->marketing_m->releaseStuckSends();
		$done = 0; $rateLimited = false; $dispatchStarted=microtime(true);
		foreach($this->marketing_m->getUnfinishedCampaigns() as $campaign){
            if(!$this->db->table_exists('db_messaging_campaign_approvals') || !$this->db->where('store_id',$campaign->store_id)->where('campaign_id',$campaign->id)->count_all_results('db_messaging_campaign_approvals')) continue;

			foreach($this->marketing_m->getPendingSends($campaign->id, 5 - $done) as $send){
				if($done >= 5 || microtime(true)-$dispatchStarted>12) break 2;
				$claimed = $this->marketing_m->claimSend($send->id);
				if(!$claimed) continue;
				if($this->marketing_m->isSuppressed($campaign->store_id, $campaign->channel, $send->recipient)){
					$this->marketing_m->markSend($send->id, 'suppressed', 'recipient opted out');
					continue;
				}
				// Dispatch via the store's own controller path so provider
				// handling (Resend/SMTP/SMS) stays in one place.
				$res = $this->_campaignProviderSend($campaign, $send);
				if(!empty($res['rate_limited'])){
					$this->db->where('id', $send->id)->update('db_campaign_sends', ['status' => 'pending', 'error' => $res['error'] ?? 'Messaging paused']);
					$this->db->query('UPDATE db_campaign_sends SET attempts=GREATEST(0,attempts-1) WHERE id=?',array($send->id));
					$rateLimited = true;
					break 2;
				}
				$this->marketing_m->markSend($send->id, $res['ok'] ? 'sent' : 'failed', $res['error'] ?? null);
				$done++;
			}
			$stats = $this->marketing_m->campaignSendStats($campaign->id);
			if(($stats['pending'] + $stats['sending']) === 0){
				$this->db->where('id', $campaign->id)->update('db_campaigns', ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')]);
			}
		}
		$this->_cartRecoveryOut($isCli, ['status'=>'completed','sent'=>$done,'rate_limited'=>$rateLimited]);
	}

    private function _campaignProviderSend($campaign,$send){
        $this->load->library('campaign_messaging');
        return $this->campaign_messaging->send($campaign,$send);
    }

	private function _cartRecoveryOut($isCli, $payload){
		if($isCli){ echo "Cart recovery: " . json_encode($payload) . "\n"; return; }
		header('Content-Type: application/json'); echo json_encode($payload);
	}

	private function _cartRecoveryMessage($storeName, $cart, $restoreUrl){
		$items = json_decode((string)$cart->items_json, true) ?: [];
		$lines = [];
		foreach(array_slice($items, 0, 10) as $i){
			$lines[] = '- ' . ($i['qty'] ?? 1) . ' x ' . ($i['name'] ?? 'Item');
		}
		$text = "Hi " . ($cart->customer_name ?: 'there') . ",\n\n"
			. "You left items in your cart at {$storeName}:\n" . implode("\n", $lines)
			. "\n\nComplete your order: {$restoreUrl}\n\n"
			. "To stop these reminders, open the link and choose \"Don't remind me\".";
		$html = '<p>Hi ' . htmlspecialchars($cart->customer_name ?: 'there') . ',</p>'
			. '<p>You left items in your cart at <b>' . htmlspecialchars($storeName) . '</b>:</p>'
			. '<ul><li>' . implode('</li><li>', array_map('htmlspecialchars', $lines)) . '</li></ul>'
			. '<p><a href="' . htmlspecialchars($restoreUrl) . '">Complete your order</a></p>'
			. '<p style="color:#888;font-size:12px;">To stop these reminders, open the link and choose "Don\'t remind me".</p>';
		return ['html' => $html, 'text' => $text];
	}

	protected function _processSchedule($schedule){
		$storeId = $schedule->store_id;
        $this->email_service->setStoreId($storeId);
		$type = $schedule->report_type;
		$date = date('Y-m-d');

		// Load store context for this schedule
		$storeRec = $this->db->where('id', $storeId)->get('db_store')->row();
		if(!$storeRec){
			return ['report_type' => $type, 'status' => 'error', 'message' => 'Store not found'];
		}

		$storeName = $storeRec->store_name;
		$result = ['report_type' => $type, 'status' => 'skipped', 'message' => ''];

		// Build report data
		$reportData = [];
		if($type === 'daily_summary'){
			if(!function_exists('physio_enabled')) $this->load->helper('physio');
			$isPhysio = function_exists('physio_enabled') && physio_enabled($storeId);
			$reportData = $isPhysio
				? $this->dashboard_model->get_physio_daily_summary($date,null,$storeId)
				: $this->dashboard_model->get_daily_summary($date);
			if(!$reportData['has_data']){
				$this->report_schedule_model->updateLastRun($schedule->id);
				return ['report_type' => $type, 'status' => 'skipped', 'message' => 'No business data for today'];
			}
		} else if($type === 'low_stock_alert'){
			$reportData = [
				'low_stock_items' => $this->dashboard_model->get_low_stock_items(),
				'has_data' => true
			];
			if(count($reportData['low_stock_items']) === 0){
				$this->report_schedule_model->updateLastRun($schedule->id);
				return ['report_type' => $type, 'status' => 'skipped', 'message' => 'No low stock items'];
			}
		} else {
			return ['report_type' => $type, 'status' => 'error', 'message' => 'Unknown report type'];
		}

		$errors = [];

		// Send Email
		if($schedule->email_enabled && !empty($schedule->email_recipients)){
			$emails = array_filter(array_map('trim', explode(',', $schedule->email_recipients)));
			foreach($emails as $email){
				if(!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
				if($type === 'daily_summary'){
					if(isset($reportData['sessions'])){
						$res = $this->email_service->sendPhysioDailySummary($email,$storeName,$date,$reportData,
							array('messaging_key'=>'scheduled-report:'.$schedule->id.':'.$date,'related_module'=>$type,'related_record_id'=>$date));
						if(!$res['success']) $errors[] = "Email to {$email}: " . $res['message'];
						continue;
					}
					$topProducts = $this->_buildTopProductsHtml($reportData['top_products'] ?? []);
					$lowStock = $this->_buildLowStockHtml($reportData['low_stock_items'] ?? []);
					$res = $this->email_service->sendTemplate(
						$schedule->email_template_key,
						$email,
						[
							'store_name' => $storeName,
							'report_date' => show_date($date),
							'total_sales' => $this->_currency($reportData['sales']['total'] ?? 0),
							'total_profit' => ($reportData['profit']['available'] ?? false) ? $this->_currency($reportData['profit']['gross_profit']) : 'N/A',
							'total_expenses' => $this->_currency($reportData['expenses']['total'] ?? 0),
							'net_position' => $this->_currency($reportData['net_position'] ?? 0),
							'cash_expected' => $this->_currency($reportData['sales']['cash_expected'] ?? 0),
							'outstanding_debts' => $this->_currency($reportData['outstanding_debts']['total'] ?? 0),
							'top_selling_products' => $topProducts,
							'low_stock_items' => $lowStock,
							'transaction_count' => $reportData['sales']['transactions'] ?? 0,
						],
						['messaging_key'=>'scheduled-report:'.$schedule->id.':'.$date,'related_module' => $type, 'related_record_id' => $date]
					);
					if(!$res['success']){
						$errors[] = "Email to {$email}: " . $res['message'];
					}
				} else if($type === 'low_stock_alert'){
					$lowStock = $this->_buildLowStockHtml($reportData['low_stock_items'] ?? []);
					$res = $this->email_service->sendTemplate(
						$schedule->email_template_key,
						$email,
						[
							'store_name' => $storeName,
							'low_stock_items' => $lowStock,
						],
						['messaging_key'=>'scheduled-report:'.$schedule->id.':'.$date,'related_module' => $type, 'related_record_id' => $date]
					);
					if(!$res['success']){
						$errors[] = "Email to {$email}: " . $res['message'];
					}
				}
			}
		}

		// Send WhatsApp
		if($schedule->whatsapp_enabled && !empty($schedule->whatsapp_numbers)){
			$numbers = array_filter(array_map('trim', explode(',', $schedule->whatsapp_numbers)));
			foreach($numbers as $number){
				$msg = $this->_buildWhatsAppMessage($type, $storeName, $date, $reportData, $schedule->whatsapp_message_template);
				$res = $this->sms_model->send_sms($number, $msg,array('store_id'=>$storeId,'channel'=>'whatsapp','message_category'=>'transactional'));
				if($res !== 'success'){
					$errors[] = "WhatsApp to {$number}: {$res}";
				}
			}
		}

		// Update last run
		$this->report_schedule_model->updateLastRun($schedule->id);

		if(empty($errors)){
			$result = ['report_type' => $type, 'status' => 'success', 'message' => 'Sent successfully'];
		} else {
			$result = ['report_type' => $type, 'status' => 'partial', 'message' => implode('; ', $errors)];
		}

		return $result;
	}

	protected function _buildTopProductsHtml($products){
		if(count($products) === 0) return '<p>No top products for this date.</p>';
		$html = '<ul>';
		foreach($products as $p){
			$html .= '<li>' . htmlspecialchars($p['name']) . ' — Qty: ' . number_format($p['qty']) . ' — Revenue: ' . $this->_currency($p['revenue']) . '</li>';
		}
		$html .= '</ul>';
		return $html;
	}

	protected function _buildLowStockHtml($items){
		if(count($items) === 0) return '<p>No low stock items.</p>';
		$html = '<ul>';
		foreach($items as $item){
			$html .= '<li>' . htmlspecialchars($item['name']) . ' — ' . number_format($item['qty']) . ' left (reorder at ' . number_format($item['min']) . ')</li>';
		}
		$html .= '</ul>';
		return $html;
	}

	protected function _buildWhatsAppMessage($type, $storeName, $date, $reportData, $template){
		if($type === 'daily_summary'){
			if(isset($reportData['sessions'])){
				return "*Daily Practice Summary*\n\nStore: {$storeName}\nDate: ".show_date($date)
					."\n\n*Open Sessions:* ".(int)$reportData['sessions']['open']
					."\n*Completed Sessions:* ".(int)$reportData['sessions']['completed']
					."\n*Appointments:* ".(int)$reportData['appointments']['total']
					."\n*Patient Visits:* ".(int)$reportData['visits']['total']
					."\n*New Patients:* ".(int)$reportData['new_patients']
					."\n*Patient Revenue:* ".number_format((float)$reportData['revenue'],2)
					."\n*Expenses:* ".number_format((float)$reportData['expenses'],2)
					."\n*Net Position:* ".number_format((float)$reportData['net_position'],2)
					."\n\nView Report:\n".base_url('dashboard/daily_summary?date='.$date);
			}
			$msg = "*MartPoint Daily Report*\n\n";
			$msg .= "Store: " . $storeName . "\n";
			$msg .= "Date: " . show_date($date) . "\n\n";
			$msg .= "*Sales:* " . ($reportData['sales']['total'] ? number_format($reportData['sales']['total']) : '0') . "\n";
			$msg .= "*Profit:* " . (($reportData['profit']['available'] ?? false) ? number_format($reportData['profit']['gross_profit']) : 'N/A') . "\n";
			$msg .= "*Expenses:* " . number_format($reportData['expenses']['total'] ?? 0) . "\n";
			$msg .= "*Net Position:* " . number_format($reportData['net_position'] ?? 0) . "\n\n";
			$msg .= "*Transactions:* " . ($reportData['sales']['transactions'] ?? 0) . "\n";
			if(count($reportData['top_products'] ?? []) > 0){
				$msg .= "\n*Best Seller:*\n" . $reportData['top_products'][0]['name'] . "\n";
			}
			if(count($reportData['low_stock_items'] ?? []) > 0){
				$msg .= "\n*Low Stock:*\n";
				$limit = min(5, count($reportData['low_stock_items']));
				for($i=0; $i<$limit; $i++){
					$msg .= $reportData['low_stock_items'][$i]['name'] . " - " . $reportData['low_stock_items'][$i]['qty'] . " left\n";
				}
			}
			$msg .= "\n*Outstanding Debts:* " . number_format($reportData['outstanding_debts']['total'] ?? 0) . "\n";
			$msg .= "*Cash Expected:* " . number_format($reportData['sales']['cash_expected'] ?? 0) . "\n\n";
			$msg .= "View Report:\n" . base_url('dashboard/daily_summary?date=' . $date) . "\n\n";
			$msg .= "Powered by MartPoint Retail";
			return $msg;
		}

		if($type === 'low_stock_alert'){
			$msg = "*MartPoint Low Stock Alert*\n\n";
			$msg .= "Store: " . $storeName . "\n\n";
			foreach($reportData['low_stock_items'] as $item){
				$msg .= "• " . $item['name'] . " - " . $item['qty'] . " left (reorder at " . $item['min'] . ")\n";
			}
			$msg .= "\nPlease reorder where necessary.";
			return $msg;
		}

		return '';
	}

	/**
	 * Send debt reminders to customers with outstanding balances
	 * Should be called daily via cron.
	 *
	 * Example: curl -s "https://yoursite.com/cron/send_debt_reminders?key=YOUR_SECRET_KEY"
	 */
	public function send_debt_reminders($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');

		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}

		$results = [
			'status' => 'completed',
			'invoices_checked' => 0,
			'emails_sent' => 0,
			'sms_sent' => 0,
			'errors' => []
		];

		// Stores enabled at store, customer, or individual-invoice level.
		$storeSql = "SELECT store_id FROM db_debt_reminder_settings WHERE enabled=1";
		if($this->db->table_exists('db_debt_reminder_invoice_state')) $storeSql .= " UNION SELECT store_id FROM db_debt_reminder_invoice_state WHERE enabled=1";
		if($this->db->table_exists('db_debt_reminder_config')) $storeSql .= " UNION SELECT store_id FROM db_debt_reminder_config WHERE enabled=1";
		$storeIds = $this->db->query($storeSql)->result_array();
		foreach($storeIds as $storeRow){
			$storeId = $storeRow['store_id'];
            $this->email_service->setStoreId($storeId);

			// Single delivery path — one of the two schedulers drives a store;
			// never both. The switch is per-store on db_debt_reminder_config:
			//   enabled=1  → outbox scheduler (debt_reminder_v2_model::schedule)
			//                queues one event for each unpaid invoice.
			//   enabled=0  → legacy direct-send path below, which itself only
			//                runs when db_debt_reminder_settings.enabled=1.
			// Disabling the outbox toggle therefore does NOT restart legacy for
			// a store that had legacy disabled — it simply re-enters the legacy
			// branch, which still honours its own enabled flag.
			if($this->db->table_exists('db_debt_reminder_config')){
				$cfg = $this->db->where('store_id', $storeId)->get('db_debt_reminder_config')->row();
				if($cfg && (int)$cfg->enabled === 1){
					$this->load->model('debt_reminder_v2_model', 'drv2');
					$sched = $this->drv2->schedule($storeId);
					$results['invoices_checked'] += ($sched['queued'] + $sched['skipped'] + $sched['paused'] + $sched['suppressed']);
					$results['errors'][] = "store {$storeId}: deferred to outbox scheduler (queued {$sched['queued']})";
					continue;
				}
			}

			$invoices = $this->debt_reminder_model->getCustomersDueForReminder($storeId);
			$results['invoices_checked'] += count($invoices);

			foreach($invoices as $customer){
				$amountDue = $customer->amount_due;
				$sendEmail = $customer->send_email;
				$sendSms = $customer->send_sms;

				$email = $customer->email;
				$mobile = $customer->mobile;
				$customerName = $customer->customer_name;

				$emailOk = false;
				$smsOk = false;

				// Send Email
				if($sendEmail && !empty($email)){
					$invoiceNumber = $customer->sales_code;
					$dueDate = !empty($customer->due_date) ? show_date($customer->due_date) : 'N/A';
					$this->load->library('invoice_payment_link');
					$paymentLink = $this->invoice_payment_link->forSales((int)$customer->invoice_id,(int)$storeId);

					$res = $this->email_service->sendTemplate(
						'debt_reminder',
						$email,
						[
							'customer_name' => $customerName,
							'store_name' => get_store_name($storeId),
							'invoice_number' => $invoiceNumber,
							'amount_due' => $this->_currency($amountDue),
							'due_date' => $dueDate,
							'payment_link' => $paymentLink
						],
						['messaging_key'=>'debt:'.$customer->invoice_id.':'.date('Y-m-d'),'related_module' => 'debt_reminder', 'related_record_id' => $customer->invoice_id]
					);

					if($res['success']){
						$emailOk = true;
						$results['emails_sent']++;
					} else {
						$results['errors'][] = "Email to {$email}: " . $res['message'];
					}
					$this->debt_reminder_model->logHistory(
						$storeId, $customer->customer_id, $customerName, $amountDue, 'email',
						$res['success'] ? 'sent' : 'failed',
						$res['success'] ? '' : $res['message'], $customer->invoice_id
					);
				}

				// Send SMS
				if($sendSms && !empty($mobile)){
					$msg = "Hi {$customerName}, invoice {$customer->sales_code} has an outstanding balance of {$this->_currency($amountDue)}" . (!empty($customer->due_date) ? ' and was due on ' . show_date($customer->due_date) : '') . '. Please settle at your earliest convenience. Thank you, ' . get_store_name($storeId);
					$res = $this->sms_model->send_sms($mobile, $msg,array('store_id'=>$storeId,'message_category'=>'transactional','messaging_key'=>'debt:'.$customer->invoice_id.':'.date('Y-m-d')));
					if($res === 'success'){
						$smsOk = true;
						$results['sms_sent']++;
					} else {
						$results['errors'][] = "SMS to {$mobile}: {$res}";
					}
					$this->debt_reminder_model->logHistory(
						$storeId, $customer->customer_id, $customerName, $amountDue, 'sms',
						$smsOk ? 'sent' : 'failed',
						$smsOk ? '' : $res, $customer->invoice_id
					);
				}

				// Mark as sent if at least one channel succeeded
				if($emailOk || $smsOk){
					$this->debt_reminder_model->markSent($customer->invoice_id, $storeId, $amountDue);
				}
			}
		}

		if($isCli){
			echo "Debt Reminder Cron completed.\n";
			echo "Invoices checked: {$results['invoices_checked']}\n";
			echo "Emails sent: {$results['emails_sent']}\n";
			echo "SMS sent: {$results['sms_sent']}\n";
			if(!empty($results['errors'])){
				echo "Errors:\n";
				foreach($results['errors'] as $e){
					echo "  - {$e}\n";
				}
			}
		} else {
			header('Content-Type: application/json');
			echo json_encode($results);
		}
	}

	/**
	 * Vehicle service-due reminders.
	 *
	 * Stores with the vehicle register (tyre shops and auto-parts shops) that
	 * have deliberately enabled reminders in Vehicle History → Service
	 * Reminders get one sweep: service records whose explicitly configured
	 * next_due_date falls inside the store's window. Delivery reuses the
	 * established infrastructure — the vehicle_service_due email template
	 * through Email_service (db_email_logs records every attempt) and
	 * Sms_model for SMS, exactly like the debt reminders.
	 *
	 * Duplicate prevention: last_reminder_slot on the record marks the due
	 * date already messaged, so daily re-runs never re-send; editing the due
	 * date clears it and re-arms the reminder. A per-store same-day sweep
	 * stamp backs that up at the store level. Consent: sends honour the
	 * store's marketing suppression list, the email template's own disable
	 * switch, and the per-channel SMS/email switches; a record with no
	 * contact details on file is simply skipped.
	 *
	 * CLI: php index.php cron vehicle_service_reminders
	 * Web: /cron/vehicle_service_reminders?key=<cron_secret_key>
	 */
	public function vehicle_service_reminders($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		$this->load->model('vehicle_service_model','vsm');
		$result = array('stores'=>0,'checked'=>0,'emailed'=>0,'texted'=>0,'skipped'=>0,'failed'=>0,'suppressed'=>0,'errors'=>array());
		if(!$this->db->table_exists('db_vehicle_service_records') || !$this->db->table_exists('db_vehicle_reminder_config')){
			if($isCli){ echo "Vehicle reminders: tables not installed yet\n"; }
			else { header('Content-Type','application/json'); echo json_encode(array('status'=>'ok')+$result); }
			return;
		}
		$stores = $this->db->where_in('industry_type', array('tyre_shop','auto_parts'))
			->where('feature_flags_json IS NOT NULL', null, false)
			->get('db_store_industry_settings')->result();
		foreach($stores as $s){
			$sid = (int)$s->store_id;
			if(!mp_feature_enabled_for_store('automobile_workflow',$sid)) continue;
			$cfg = $this->vsm->reminder_config($sid);
			if(!$cfg || (int)$cfg->enabled !== 1) continue;
			$today = date('Y-m-d');
			// The slot stamp records the last day a message went out; the
			// per-record due slot below is the real dedupe.
			if((string)$cfg->last_sweep_slot === $today) continue;
			$result['stores']++;
			$this->email_service->setStoreId($sid);
			// Stores created after the template migration ran have no template
			// rows at all; seed the key before the first attempt so the sweep
			// works on every store, while a merchant's own copy is left alone.
			$this->load->model('email_template_model');
			$this->email_template_model->ensureTemplate('vehicle_service_due', $sid);
			$rows = $this->vsm->due_for_reminder(max(0,(int)$cfg->days_before), array($sid), 200);
			$result['checked'] += count($rows);
			// One message per vehicle, not per open service record: a car can be
			// due for a rotation this week and plugs the week after, and the
			// owner should hear about the soonest date once. Rows already come
			// back ordered by due date, so the first row for a vehicle leads.
			$by_vehicle = array();
			foreach($rows as $r){
				$vid = (int)$r->vehicle_id;
				if(!isset($by_vehicle[$vid])) $by_vehicle[$vid] = array();
				$by_vehicle[$vid][] = $r;
			}
			$blocked = $this->_reminderSuppressions($sid);
			$anySent = false;
			foreach($by_vehicle as $group){
				$r = $group[0];
				$slot = date('Y-m-d', strtotime($r->next_due_date));
				$vehicleLabel = $this->_vehicleReminderLabel($r);
				$data = array(
					'customer_name' => (string)$r->customer_name,
					'store_name'    => get_store_name($sid),
					'vehicle_label' => $vehicleLabel,
					'service_type'  => Vehicle_service_model::TYPES[$r->service_type] ?? Vehicle_service_model::TYPES['general'],
					'service_date'  => date('d M Y', strtotime((string)$r->service_date)),
					'due_date'      => date('d M Y', strtotime((string)$r->next_due_date)),
				);
				$sentHere = false; $failedHere = false;
				if((int)$cfg->email_enabled === 1 && !empty($r->email)){
					$to = trim($r->email);
					if(isset($blocked['email'][$to]) || isset($blocked['all'][$to])){ $result['suppressed']++; }
					else {
						$res = $this->email_service->sendTemplate('vehicle_service_due', $to, $data, array(
							'messaging_key'    => 'vehsvc:'.$r->id.':'.$slot,
							'related_module'   => 'vehicle_service',
							'related_record_id'=> (int)$r->id,
						));
						// A merchant-disabled template reports success without
						// sending — treat it as a skip, not a delivery.
						if(!empty($res['success']) && strpos((string)($res['message'] ?? ''), 'Skipped.') === false){ $sentHere = true; $result['emailed']++; }
						elseif(!empty($res['success'])){ $result['skipped']++; }
						else { $failedHere = true; $result['failed']++; $result['errors'][] = "store {$sid} record {$r->id} email: ".$res['message']; }
					}
				}
				if((int)$cfg->sms_enabled === 1 && !empty($r->mobile)){
					$to = trim($r->mobile);
					$smsBlocked = isset($blocked['sms'][$to]) || isset($blocked['all'][$to]) || isset($blocked['sms'][preg_replace('/\D+/','',$to)]);
					if($smsBlocked){ $result['suppressed']++; }
					else {
						$msg = 'Hi '.(explode(' ', (string)$r->customer_name)[0] ?: 'there').', your '.$vehicleLabel
							.' is due for service on '.$data['due_date'].' at '.$data['store_name'].'. Reply here or call to book a slot.';
						$sres = $this->sms_model->send_sms($to, $msg, array('store_id'=>$sid,'message_category'=>'transactional','messaging_key'=>'vehsvc:'.$r->id.':'.$slot));
						if($sres === 'success'){ $sentHere = true; $result['texted']++; }
						else { $failedHere = true; $result['failed']++; $result['errors'][] = "store {$sid} record {$r->id} sms: ".$sres; }
					}
				}
				if($sentHere){
					// The due slot is closed once any channel reaches the
					// customer — same rule as debt reminders. A failed channel
					// without a success stays un-stamped and is retried on the
					// next daily sweep. Every date this one message covered is
					// stamped, so none of them fires a second reminder today.
					foreach($group as $member){
						$this->vsm->mark_reminder_queued($member->id, date('Y-m-d', strtotime($member->next_due_date)));
					}
					$anySent = true;
				} elseif(!$failedHere){
					$result['skipped']++;
				}
			}
			if($anySent){ $this->vsm->mark_sweep($sid, $today); }
		}
		if($isCli){
			echo "Vehicle service reminders: stores={$result['stores']} checked={$result['checked']} emailed={$result['emailed']} texted={$result['texted']} skipped={$result['skipped']} suppressed={$result['suppressed']} failed={$result['failed']}\n";
			foreach($result['errors'] as $e){ echo "  - {$e}\n"; }
		} else {
			header('Content-Type','application/json');
			echo json_encode(array('status'=>'ok')+$result);
		}
	}

	/** Recipients this store has asked us never to message, per channel. */
	private function _reminderSuppressions($sid){
		$out = array('email'=>array(),'sms'=>array(),'all'=>array());
		if(!$this->db->table_exists('db_marketing_suppressions')) return $out;
		foreach($this->db->select('channel, recipient')->where('store_id',(int)$sid)->where_in('channel',array('email','sms','all'))->get('db_marketing_suppressions')->result() as $b){
			$rec = trim((string)$b->recipient);
			if($rec === '') continue;
			$out[$b->channel][$rec] = true;
			if($b->channel !== 'email') $out[$b->channel][preg_replace('/\D+/','',$rec)] = true;
		}
		return $out;
	}

	/** How a reminder should name the vehicle to its owner. */
	private function _vehicleReminderLabel($r){
		$label = trim($r->make.' '.$r->model);
		if($label === '') $label = 'vehicle';
		if(!empty($r->year)) $label .= ' '.substr((string)$r->year, -4);
		if(!empty($r->license_plate)) $label .= (' ('.$r->license_plate.')');
		return $label;
	}

	/**
	 * Daily expiry list — the shop's own warning window, sent to the people who
	 * asked for it instead of waiting for somebody to open the report.
	 *
	 * The list comes out of the batch ledger through
	 * Pharmacy_expiry_alert_model, which calls the same report /batch_reports
	 * shows, so a message can never promise a shelf the till would refuse. Each
	 * shop is stamped with the day a digest actually reached it, so a re-run —
	 * or a cron that fires twice — sends one list per shop per day. A shop with
	 * nothing expiring is not stamped, so stock that moves later the same day
	 * still gets its list.
	 *
	 * Example: curl -s "https://yoursite.com/cron/expiry_alerts?key=YOUR_SECRET_KEY"
	 * Or CLI:  php index.php cron expiry_alerts YOUR_SECRET_KEY
	 */
	public function expiry_alerts($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		$this->load->model('pharmacy_expiry_alert_model','expiry_list');
		$result = array('stores'=>0,'sent'=>0,'skipped'=>0,'failed'=>0,'errors'=>array());
		if(!$this->expiry_list->ready()){
			if($isCli){ echo "Expiry alerts: the batch ledger or the alert settings are not installed on this server yet\n"; }
			else { header('Content-Type','application/json'); echo json_encode(array('status'=>'ok')+$result); }
			return;
		}
		$result = $this->expiry_list->sweep();
		if($isCli){
			echo "Expiry alerts: stores={$result['stores']} sent={$result['sent']} skipped={$result['skipped']} failed={$result['failed']}\n";
			foreach($result['errors'] as $e){ echo "  - {$e}\n"; }
		} else {
			header('Content-Type','application/json');
			echo json_encode(array('status'=>'ok')+$result);
		}
	}

	/**
	 * Unattended system update — pulls the pending release from the update
	 * channel and applies it. Runs within a wall-clock budget and resumes on
	 * the next invocation, so a daily cron is enough.
	 *
	 * Example: curl -s "https://yoursite.com/cron/auto_update?key=YOUR_SECRET_KEY"
	 * Or CLI:  php index.php cron auto_update YOUR_SECRET_KEY
	 */
	/**
	 * Lightweight fleet wake-up — heartbeat + pending command execution ONLY.
	 * Unlike auto_update this never touches the update pipeline, so Central's
	 * ping executes queued commands (license, OTP, suspend, settings, backup)
	 * in seconds even when the release channel is slow.
	 */
	public function fleet_ping(){
		if(!$this->cronKeyValid($this->input->get('key'))){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		// No time limit — the SAME treatment System_updates::run_step gives the
		// browser path, and for the same reason.
		//
		// This used to be set_time_limit(60) while the block below asked
		// runUpdateToCompletion for a 110-SECOND budget. The request was
		// therefore guaranteed to be killed part-way through its own slice —
		// mid-download, or worse mid-file-write. That is a strong candidate for
		// the "stalled mid-step" reports: the updater believed it had 110s and
		// the host cut it off at 60s.
		//
		// runStep()'s resetTimer() raises the limit to 120 as it goes, but that
		// only ever papered over the mismatch. A wake ping is a user-triggered
		// action — someone clicked Update and is waiting — so it should behave
		// like the browser click, which sets no limit at all.
		@set_time_limit(0);
		@ini_set('max_execution_time', '0');
		// Central's curl gives up after ~6s and the install keeps working.
		// Without this the whole run is aborted the moment Central hangs up.
		@ignore_user_abort(true);
		header('Content-Type: application/json');
		try {
			$this->load->library('Updater');
			$this->updater->sendHeartbeat();
			$commands = $this->updater->pollFleetCommands();
			if(!empty($commands)){ $this->updater->sendHeartbeat(); } // report post-command state (license, suspension…)

			// NOTE: no second runUpdateToCompletion() here.
			//
			// pollFleetCommands() above ALREADY executes a queued `update_now`
			// — it calls executeFleetCommand(), which for update_now runs
			// runUpdateToCompletion(110) itself. The explicit call that used to
			// sit here was therefore running the update TWICE per wake ping:
			// up to 220 seconds of work, of which the second pass was usually a
			// no-op but could silently continue the first.
			//
			// When that first pass runs out of budget it returns `resume`,
			// pollFleetCommands reports that to Central, and Central re-queues
			// the command and wakes the install again — so the update still
			// drives itself to completion. The duplicate added nothing but
			// time-to-first-report, which is exactly the delay that made
			// "Update now" look like it had not started.
			$update = null;
			foreach ((array) $commands as $c) {
				if (($c['command'] ?? '') === 'update_now') {
					$update = $c;
					unset($update['payload']);
					break;
				}
			}
			$this->updater->sendHeartbeat(); // final state, now that any update finished

			echo json_encode(['status'=>'ok','commands'=>$commands,'update'=>$update]);
		} catch (Throwable $e) {
			// Never blank-500 a wake ping — report the fault so Central shows it.
			log_message('error', 'fleet_ping failed: ' . $e->getMessage());
			echo json_encode(['status'=>'error','message'=>get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()]);
		}
	}

	public function auto_update($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');

		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}

		// Must cover the WORST case of one tick, not the typical case.
		//
		// This request can do two long things back to back: pollFleetCommands()
		// executes a queued `update_now` (up to 110s), and then the scheduled
		// runUpdateToCompletion() below gets its own 110s budget. That is 220s
		// of work against a previously 120s limit — so a tick that had both a
		// queued command and real update work was killed part-way through the
		// second pass.
		//
		// Deliberately bounded rather than 0: with no concurrency lock in
		// Updater.php, an unlimited tick could still be running when the next
		// */30 tick starts, and two runners share one state file. 600s is
		// comfortably past one tick's work while staying well inside the
		// schedule.
		@set_time_limit(600);
		// Central pings this URL to wake the install for queued commands —
		// keep running even if the caller disconnects early.
		@ignore_user_abort(true);
		$commands = [];
		try {
			$this->load->library('Updater');
			// Heartbeat + command poll FIRST — this request is usually Central's
			// wake ping; queued commands (update_now, set_license, OTP…) must run
			// even if the update pipeline below stalls on a slow channel fetch.
			$this->updater->sendHeartbeat();
			$commands = $this->updater->pollFleetCommands();
			// auto_update is the scheduled full-update path. Run it to
			// completion so a */30 schedule does not mean a 34-hour update.
			$result = $this->updater->runUpdateToCompletion(110);
			// Report the post-update state back immediately.
			$this->updater->sendHeartbeat();
		} catch (Throwable $e) {
			log_message('error', 'auto_update failed: ' . $e->getMessage());
			$result = ['status'=>'error','message'=>get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()];
		}
		$result['commands'] = $commands;

		if($isCli){
			echo "Auto-update: [{$result['status']}] {$result['message']}\n";
		} else {
			header('Content-Type: application/json');
			echo json_encode($result);
		}
	}

	/**
	 * Notification outbox consumer — queued lead/appointment events.
	 * CLI: php index.php cron physio_notifications
	 * Web: /cron/physio_notifications?key=<cron_secret_key>
	 * Per-event isolation: a failed delivery marks that row only; business
	 * records (leads, appointments) are never touched here. Define
	 * MP_NOTIFY_SINK to a log path as the development test email sink.
	 */
	public function physio_notifications($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		if(!function_exists('physio_notification_process')){ $this->load->helper('physio'); }
		$result = physio_notification_process(50);
		if($isCli){
			echo "Notifications: sent={$result['sent']} failed={$result['failed']} suppressed={$result['suppressed']}\n";
		} else {
			header('Content-Type: application/json');
			echo json_encode(['status'=>'ok'] + $result);
		}
	}

	/**
	 * Queue appointment reminders — confirmed appointments inside the
	 * store's reminder_hours_before window are queued once (reminder_queued
	 * flag) and delivered by physio_notifications with suppression recheck.
	 * CLI: php index.php cron physio_appointment_reminders
	 */
	public function physio_appointment_reminders($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		if(!function_exists('physio_notify')){ $this->load->helper('physio'); }
		if(!$this->db->table_exists('db_portal_policies')){ echo "no portal policies\n"; return; }
		$queued = 0;
		$stores = $this->db->select('store_id')->distinct()
			->where('industry_type','physiotherapy_rehabilitation')
			->get('db_store_industry_settings')->result();
		foreach($stores as $s){
			$sid = (int)$s->store_id;
			$pol = $this->db->where('store_id',$sid)->where('policy_key','reminder_hours_before')
				->get('db_portal_policies')->row();
			$hours = $pol ? max(1, (int)$pol->policy_value) : 24;
			$rows = $this->db->where('store_id',$sid)->where('status','confirmed')
				->where('reminder_queued',0)
				->where('scheduled_at >=', date('Y-m-d H:i:s'))
				->where('scheduled_at <=', date('Y-m-d H:i:s', strtotime('+'.$hours.' hours')))
				->get('db_appointments')->result();
			foreach($rows as $a){
				// Key the reminder to the slot, not just the appointment —
				// a reschedule queues a fresh reminder (and suppresses the
				// stale one) instead of replaying the old key.
				if(physio_notify('appt.reminder.'.$a->id.'.'.strtotime($a->scheduled_at), array(
					'store_id'=>$sid,'channel'=>'email','template_key'=>'appt_reminder',
					'payload'=>array('appointment_id'=>(int)$a->id,'patient_id'=>(int)$a->patient_id,
						'scheduled_at'=>$a->scheduled_at),
				))){
					$this->db->where('id',$a->id)->update('db_appointments', array('reminder_queued'=>1));
					$queued++;
				}
			}
		}
		if($isCli){ echo "Appointment reminders queued: {$queued}\n"; }
		else { header('Content-Type: application/json'); echo json_encode(['status'=>'ok','queued'=>$queued]); }
	}

	/**
	 * Post inpatient daily charges for every physiotherapy store.
	 * Retry-safe: db_daily_charges UNIQUE(admission_id, charge_date,
	 * charge_code) makes re-runs no-ops; wallet auto-settlement replays on
	 * payment_reference. CLI: php index.php cron inpatient_daily_billing
	 */
	public function inpatient_daily_billing($cliKey = ''){
		$requestKey = $this->input->get('key') ?: $cliKey;
		$isCli = (php_sapi_name() === 'cli');
		if(!$isCli && !$this->cronKeyValid($requestKey)){
			http_response_code(403);
			echo json_encode(['status'=>'error','message'=>'Invalid or missing cron key.']);
			return;
		}
		$this->load->model('inpatient_model','ipd');
		$date = $this->input->get('date') ?: date('Y-m-d');
		$stores = $this->db->select('store_id')->distinct()
			->where('industry_type','physiotherapy_rehabilitation')
			->get('db_store_business_profile')->result();
		$total = array('posted'=>0,'skipped'=>0,'settled'=>0);
		foreach($stores as $s){
			$r = $this->ipd->postDailyCharges((int)$s->store_id, $date);
			$total['posted'] += $r['posted']; $total['skipped'] += $r['skipped']; $total['settled'] += $r['settled'];
		}
		if($isCli){
			echo "Inpatient billing {$date}: posted={$total['posted']} skipped={$total['skipped']} settled={$total['settled']}\n";
		} else {
			header('Content-Type: application/json');
			echo json_encode(['status'=>'ok','date'=>$date] + $total);
		}
	}

	/**
	 * Accepts the configured per-install cron secret or a
	 * wake token derived from this install's install_key — Central can always
	 * compute it (the heartbeat reports install_key), so pings no longer
	 * depend on the install's cron_secret_key being known. An unset cron secret
	 * never authenticates web requests by itself.
	 */
	protected function cronKeyValid($key){
		$secret = (string)$this->config->item('cron_secret_key');
		$key = (string)$key;
		if($secret !== '' && $secret !== 'martpoint_cron_2024' && $key !== '' && hash_equals($secret, $key)){ return true; }
		try {
			$this->load->database();
			if($this->db->field_exists('install_key','db_sitesettings')){
				$ik = $this->db->select('install_key')->where('id',1)->get('db_sitesettings')->row();
				if($ik && $ik->install_key !== ''
					&& hash_equals(hash_hmac('sha256','mp_wake',$ik->install_key), (string)$key)){
					return true;
				}
			}
		} catch (Exception $e) {}
		return false;
	}

	protected function _currency($amount){
		return store_number_format($amount);
	}
}
