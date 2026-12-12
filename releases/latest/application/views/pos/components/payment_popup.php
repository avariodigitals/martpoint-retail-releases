<?php
 defined('BASEPATH') OR exit('No direct script access allowed');
 $pos_json = $pos_json ?? static function ($value) {
     return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
 };
?>
<div class="modal-backdrop" id="paymentPopup">
  <div class="modal" style="max-width: 720px;">
    <h3 id="paymentPopupTitle">Payment</h3>
    <input type="hidden" id="paymentPopupMode" value="pay">

    <div class="summary-row total" style="margin: 16px 0; padding: 12px 0; border-top: 1px solid var(--mp-border);">
      <span>Amount Due</span>
      <span id="paymentAmountDue" style="font-size: 20px;">₦0.00</span>
    </div>

    <div id="paymentRows" style="display: flex; flex-direction: column; gap: 10px; margin: 16px 0;"></div>
    <button class="pay-action" id="addPaymentRowBtn" style="width: 100%; margin-top: 8px; display: none;" onclick="addPaymentRow()">+ Add Payment Row</button>

    <div id="bnplSection" class="bnpl-card" style="display: none;">
      <h4 class="bnpl-title">Payment Plan</h4>
      <div class="bnpl-grid">
        <div class="bnpl-field">
          <label>Down Payment %</label>
          <input type="number" id="bnplDownPct" class="bnpl-input" value="30" min="0" max="100" step="1" oninput="updatePaymentBalance()">
        </div>
        <div class="bnpl-field">
          <label>Installments</label>
          <select id="bnplCount" class="bnpl-select" onchange="updatePaymentBalance()">
            <option value="2">2</option>
            <option value="3" selected>3</option>
            <option value="4">4</option>
            <option value="6">6</option>
            <option value="8">8</option>
            <option value="12">12</option>
          </select>
        </div>
        <div class="bnpl-field">
          <label>Frequency</label>
          <select id="bnplFrequency" class="bnpl-select" onchange="updatePaymentBalance()">
            <option value="weekly">Weekly</option>
            <option value="biweekly" selected>Bi-Weekly</option>
            <option value="monthly">Monthly</option>
          </select>
        </div>
      </div>
      <div class="bnpl-grid" style="margin-top: 14px;">
        <div class="bnpl-field">
          <label>Down Payment</label>
          <input type="text" id="bnplDownAmt" class="bnpl-input bnpl-computed" readonly>
        </div>
        <div class="bnpl-field">
          <label>Each Installment</label>
          <input type="text" id="bnplEachAmt" class="bnpl-input bnpl-computed" readonly>
        </div>
        <div class="bnpl-field">
          <label>First Due</label>
          <input type="date" id="bnplFirstDue" class="bnpl-input" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
        </div>
      </div>
      <div class="bnpl-field" style="margin-top: 14px;">
        <label>Late Fee / Day</label>
        <input type="number" id="bnplLateFee" class="bnpl-input" value="0" min="0" step="0.01">
      </div>
    </div>

    <div class="summary-row" style="margin-top: 12px; font-size: 15px; font-weight: 600;">
      <span>Total Paid</span>
      <span id="paymentPaid">₦0.00</span>
    </div>
    <div class="summary-row" style="font-size: 15px; font-weight: 700; color: var(--mp-danger);">
      <span>Balance</span>
      <span id="paymentBalance">₦0.00</span>
    </div>

    <div class="modal-actions" style="margin-top: 20px;">
      <button class="btn-secondary" onclick="closePaymentPopup()">Cancel</button>
      <button class="btn-primary" id="paymentSubmitBtn" onclick="processPayment()">Pay</button>
    </div>
  </div>
</div>
<?php if(!empty($martpoint_pay_enabled)): ?>
<div class="modal-backdrop" id="martpointPayPopup" role="dialog" aria-modal="true" aria-labelledby="martpointPayTitle" style="z-index:1200;">
  <div class="modal" style="max-width:520px;">
    <h3 id="martpointPayTitle">MartPoint Pay</h3>
    <p style="color:var(--mp-muted);margin:8px 0 16px;">Choose a connected provider. The sale stays pending until the provider confirms the payment.</p>
    <div id="martpointPayProviderList" style="display:grid;gap:10px;">
      <?php foreach((array)($martpoint_pay_providers ?? []) as $provider => $label): ?>
        <button type="button" class="btn-secondary martpoint-pay-provider" data-provider="<?= html_escape($provider); ?>" style="text-align:left;padding:12px 14px;font-weight:700;">
          <?= html_escape($label); ?>
        </button>
      <?php endforeach; ?>
      <?php if(empty($martpoint_pay_providers)): ?>
        <div style="padding:14px;border:1px solid var(--mp-border);border-radius:10px;color:var(--mp-muted);">No payment provider is ready for this store. Configure and enable a provider in Payment Settings.</div>
      <?php endif; ?>
    </div>
    <div id="martpointPayProgress" hidden style="margin-top:16px;padding:14px;border:1px solid var(--mp-border);border-radius:10px;">
      <strong id="martpointPayProgressTitle">Preparing payment…</strong>
      <div id="martpointPayProgressCopy" style="margin-top:6px;color:var(--mp-muted);font-size:13px;"></div>
      <div id="martpointPayTransferDetails" hidden style="margin-top:12px;padding:12px;background:var(--mp-bg);border-radius:8px;line-height:1.7;">
        <div><strong>Bank:</strong> <span id="martpointPayBank"></span></div>
        <div><strong>Account name:</strong> <span id="martpointPayAccountName"></span></div>
        <div><strong>Account number:</strong> <span id="martpointPayAccountNumber" style="font-weight:800;letter-spacing:.04em;"></span></div>
        <div><strong>Amount:</strong> <span id="martpointPayAmount"></span></div>
        <div><strong>Account expires:</strong> <span id="martpointPayExpiry"></span></div>
      </div>
      <a id="martpointPayCheckoutLink" class="btn-primary" href="#" target="_blank" rel="noopener" hidden style="margin-top:12px;text-decoration:none;">Open customer checkout</a>
      <button type="button" class="btn-secondary" id="martpointPayInvoiceBtn" hidden style="margin-top:12px;" onclick="openMartpointPayInvoice()">Open invoice</button>
    </div>
    <div class="modal-actions" style="margin-top:18px;">
      <button type="button" class="btn-secondary" onclick="closeMartpointPayPopup()">Close</button>
    </div>
  </div>
</div>
<?php endif; ?>
<script>
  window.paymentModeOptions = <?= $pos_json(get_payment_modes_select_list(get_current_store_id())) ?>;
  window.accountOptions = <?= $pos_json(get_accounts_select_list()) ?>;
  window.defaultPaymentMode = <?= $pos_json(get_default_payment_mode_code()) ?>;
  window.cashAccountId = <?= $pos_json($till_account_id ?? '') ?>;
  window.martpointPayEnabled = <?= !empty($martpoint_pay_enabled) ? 'true' : 'false' ?>;
  window.martpointPayProviders = <?= $pos_json($martpoint_pay_providers ?? []) ?>;
</script>
