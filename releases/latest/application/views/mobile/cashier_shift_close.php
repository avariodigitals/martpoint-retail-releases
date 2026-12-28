<?php
$store_label = $store_name ?? $SITE_TITLE ?? 'MartPoint';
$methods = (!empty($expected['methods']) && is_array($expected['methods'])) ? $expected['methods'] : array();
if ($shift && empty($methods)) {
  $methods = array(array('payment_type' => 'cash', 'affects_cash' => 1, 'expected' => (float)($expected['expected_cash'] ?? 0), 'txn_count' => 0));
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($store_label); ?> — Close Shift</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root { --mp-primary:#0057FF; --mp-bg:#F1F5F9; --mp-surface:#fff; --mp-text:#0F172A; --mp-muted:#64748B; --mp-border:#E2E8F0; --mp-success:#059669; --mp-danger:#DC2626; --mp-warning:#EA580C; }
    * { box-sizing:border-box; } html,body { margin:0; min-height:100%; font-family:Inter,-apple-system,BlinkMacSystemFont,sans-serif; background:var(--mp-bg); color:var(--mp-text); }
    .screen { min-height:100vh; padding:12px 16px 160px; }
    .topbar { display:flex; align-items:center; gap:12px; margin-bottom:16px; padding-top:calc(8px + env(safe-area-inset-top, 0px)); }
    .back { color:var(--mp-primary); font-size:20px; text-decoration:none; } .topbar-titles { flex:1; min-width:0; }
    .store-name { color:var(--mp-muted); font-size:11px; font-weight:600; letter-spacing:.4px; overflow:hidden; text-overflow:ellipsis; text-transform:uppercase; white-space:nowrap; }
    h1 { margin:2px 0 0; font-size:22px; }
    .card { background:var(--mp-surface); border:1px solid var(--mp-border); border-radius:14px; padding:14px; margin-bottom:12px; }
    .shift-head { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; }
    .shift-code { font-size:16px; font-weight:700; } .meta { color:var(--mp-muted); font-size:13px; margin-top:3px; line-height:1.5; }
    .float { text-align:right; } .float span { display:block; color:var(--mp-muted); font-size:12px; } .float strong { font-size:16px; }
    .hint { border-radius:14px; font-size:13px; line-height:1.5; margin-bottom:12px; padding:13px 14px; }
    .hint.info { background:#EFF6FF; border:1px solid #BFDBFE; color:#1E40AF; } .hint.warn { background:#FFFBEB; border:1px solid #FDE68A; color:#92400E; }
    .hint i { margin-right:6px; }
    .method { padding:12px 0; border-top:1px solid var(--mp-border); } .method:first-child { border-top:0; padding-top:0; }
    .method-top { display:flex; justify-content:space-between; gap:10px; align-items:baseline; }
    .method-name { font-weight:700; font-size:15px; text-transform:capitalize; } .method-sub { color:var(--mp-muted); font-size:12px; }
    .method-expected { color:var(--mp-muted); font-size:13px; white-space:nowrap; } .method-expected b { color:var(--mp-text); }
    .count-row { display:flex; gap:10px; align-items:center; margin-top:8px; }
    .count-row input { flex:1; min-height:50px; padding:12px 14px; border:1px solid var(--mp-border); border-radius:12px; font-size:17px; font-weight:600; text-align:right; background:#fff; color:var(--mp-text); }
    .count-row input:focus { outline:0; border-color:var(--mp-primary); box-shadow:0 0 0 3px rgba(0,87,255,.12); }
    .variance { min-width:96px; text-align:right; font-size:13px; font-weight:700; }
    .variance.zero { color:var(--mp-success); } .variance.neg { color:var(--mp-danger); } .variance.pos { color:var(--mp-warning); } .variance.blank { color:var(--mp-muted); font-weight:500; }
    .totals .line { display:flex; justify-content:space-between; padding:6px 0; font-size:14px; } .totals .line strong { font-variant-numeric:tabular-nums; }
    .totals .line.big { border-top:1px solid var(--mp-border); margin-top:4px; padding-top:10px; font-size:16px; }
    label.field { display:block; font-size:14px; font-weight:600; margin:4px 0 6px; } label.field small { color:var(--mp-muted); font-weight:500; } label.field small.req { color:var(--mp-danger); }
    textarea, input.pin { width:100%; padding:13px 14px; border:1px solid var(--mp-border); border-radius:12px; font:inherit; font-size:16px; background:#fff; color:var(--mp-text); }
    textarea { min-height:80px; resize:vertical; margin-bottom:12px; }
    .btn { display:block; width:100%; min-height:52px; border:0; border-radius:12px; font:600 16px Inter,sans-serif; text-align:center; text-decoration:none; line-height:52px; padding:0 16px; cursor:pointer; }
    .btn-danger { background:var(--mp-danger); color:#fff; } .btn-light { background:#fff; color:var(--mp-text); border:1px solid var(--mp-border); margin-top:10px; }
    .btn-primary { background:var(--mp-primary); color:#fff; }
    .btn:disabled { opacity:.6; }
    .empty { text-align:center; padding:28px 16px; color:var(--mp-muted); } .empty i { font-size:30px; margin-bottom:8px; display:block; }
    .result-icon { font-size:40px; text-align:center; margin:6px 0 8px; }
  </style>
</head>
<body>
  <main class="screen">
    <header class="topbar">
      <a class="back" href="<?= base_url('mobile/pos'); ?>" aria-label="Back"><i class="fa fa-chevron-left"></i></a>
      <div class="topbar-titles"><div class="store-name"><?= htmlspecialchars($store_label); ?></div><h1>Close Shift</h1></div>
    </header>

    <?php if(!$shift): ?>
      <div class="card empty">
        <i class="fa fa-unlock-alt"></i>
        <p style="margin:0 0 14px;">You have no open shift. Open one from the POS when you start taking payments.</p>
        <a class="btn btn-primary" href="<?= base_url('mobile/pos'); ?>">Go to POS</a>
      </div>
    <?php else: ?>
      <section id="closeForm">
        <div class="card">
          <div class="shift-head">
            <div>
              <div class="shift-code"><?= htmlspecialchars($shift->shift_code); ?></div>
              <div class="meta"><?= htmlspecialchars($shift->till_label ?: 'Default till'); ?> · opened <?= htmlspecialchars(date('d M, H:i', strtotime($shift->opened_at))); ?></div>
            </div>
            <div class="float"><span>Opening float</span><strong><?= store_number_format($shift->opening_float); ?></strong></div>
          </div>
        </div>

        <div class="hint info"><i class="fa fa-info-circle"></i>Count what is physically in the till and enter each amount. The difference against the recorded payments shows as you type.</div>
        <div class="hint warn" id="unsyncedWarning" style="display:none;"><i class="fa fa-exclamation-triangle"></i><span id="unsyncedText"></span></div>

        <div class="card" id="methods">
          <?php foreach($methods as $i => $m):
            $is_cash = (int)($m['affects_cash'] ?? 0) === 1; ?>
          <div class="method" data-cash="<?= $is_cash ? 1 : 0; ?>" data-expected="<?= htmlspecialchars((string)(float)($m['expected'] ?? 0)); ?>" data-type="<?= htmlspecialchars((string)$m['payment_type'], ENT_QUOTES); ?>">
            <div class="method-top">
              <div>
                <div class="method-name"><?= htmlspecialchars((string)$m['payment_type']); ?></div>
                <div class="method-sub"><?= $is_cash ? 'Cash · includes opening float' : 'Bank / POS'; ?><?= !empty($m['txn_count']) ? ' · '.(int)$m['txn_count'].' transactions' : ''; ?></div>
              </div>
              <div class="method-expected">Expected <b><?= store_number_format($m['expected'] ?? 0); ?></b></div>
            </div>
            <div class="count-row">
              <input type="number" class="counted" min="0" step="0.01" inputmode="decimal" placeholder="Counted" aria-label="Counted amount for <?= htmlspecialchars((string)$m['payment_type'], ENT_QUOTES); ?>">
              <div class="variance blank" data-var>Not counted</div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="card totals">
          <div class="line"><span>Expected cash</span><strong id="expCash"><?= store_number_format($expected['expected_cash'] ?? 0); ?></strong></div>
          <div class="line"><span>Counted cash</span><strong id="cntCash">0.00</strong></div>
          <div class="line big"><span>Cash variance</span><strong id="varCash">—</strong></div>
          <div class="line" style="margin-top:6px;"><span>Non-cash variance</span><strong id="varOther">—</strong></div>
        </div>

        <div class="card">
          <label class="field" for="closeNote">Close notes <small>(explain any variance)</small></label>
          <textarea id="closeNote" placeholder="Add a note for the shift record"></textarea>
          <label class="field" for="managerPin">Manager sign-off PIN
            <?php if(!empty($signoff_required)): ?><small class="req">(required — a manager other than you)</small><?php else: ?><small>(optional)</small><?php endif; ?>
          </label>
          <input type="password" class="pin" id="managerPin" autocomplete="off" inputmode="numeric" placeholder="<?= !empty($signoff_required) ? 'Manager enters their PIN' : 'Only if a manager is signing off'; ?>">
        </div>

        <button type="button" class="btn btn-danger" id="closeBtn"><i class="fa fa-lock"></i> Confirm &amp; Close Shift</button>
        <a class="btn btn-light" href="<?= base_url('mobile/pos'); ?>">Keep shift open</a>
      </section>

      <section id="closedResult" class="card" style="display:none;text-align:center;">
        <div class="result-icon" id="resultIcon"></div>
        <h2 style="margin:0 0 6px;font-size:19px;">Shift closed</h2>
        <p class="meta" id="resultText" style="margin:0 0 16px;"></p>
        <a class="btn btn-primary" href="<?= base_url('mobile'); ?>">Done</a>
      </section>
    <?php endif; ?>
  </main>

  <?php $this->load->view('mobile/bottom_nav', ['active' => 'pos']); ?>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
  <?php if($shift): ?>
  <script src="<?= base_url('theme/js/mp-offline-db.js'); ?>?v=6"></script>
  <script>
  (function(){
    var baseUrl = <?= json_encode(base_url()); ?>;
    var csrfName = <?= json_encode($this->security->get_csrf_token_name()); ?>;
    var csrfHash = <?= json_encode($this->security->get_csrf_hash()); ?>;
    var shiftId = <?= (int)$shift->id; ?>;
    var signoffRequired = <?= !empty($signoff_required) ? 'true' : 'false'; ?>;
    var expectedCash = <?= json_encode((float)($expected['expected_cash'] ?? 0)); ?>;
    var expectedOther = <?= json_encode((float)($expected['expected_other'] ?? 0)); ?>;

    function num(v){ var n = parseFloat(v); return isNaN(n) ? 0 : n; }
    function fmt(n){ return (n * 1).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
    function tone(el, v){ el.className = el.className.replace(/\b(zero|neg|pos|blank)\b/g, '').trim() + ' ' + (Math.abs(v) < 0.005 ? 'zero' : (v < 0 ? 'neg' : 'pos')); }
    function toast(msg, type){ if (typeof mpError === 'function' && type === 'error') { mpError(msg); } else { alert(msg); } }

    var rows = Array.prototype.slice.call(document.querySelectorAll('#methods .method'));
    function recalc(){
      var countedCash = 0, countedOther = 0, allCounted = true;
      rows.forEach(function(row){
        var input = row.querySelector('.counted'), out = row.querySelector('[data-var]');
        if (input.value === '') { allCounted = false; out.textContent = 'Not counted'; out.className = 'variance blank'; return; }
        var v = num(input.value) - num(row.dataset.expected);
        out.textContent = (v > 0 ? '+' : '') + fmt(v); out.className = 'variance'; tone(out, v);
        if (row.dataset.cash === '1') countedCash += num(input.value); else countedOther += num(input.value);
      });
      document.getElementById('cntCash').textContent = fmt(countedCash);
      var vc = document.getElementById('varCash'), vo = document.getElementById('varOther');
      if (!allCounted) { vc.textContent = '—'; vc.className = ''; vo.textContent = '—'; vo.className = ''; return false; }
      var cashVar = countedCash - expectedCash, otherVar = countedOther - expectedOther;
      vc.textContent = (cashVar > 0 ? '+' : '') + fmt(cashVar); vc.className = 'variance'; tone(vc, cashVar);
      vo.textContent = (otherVar > 0 ? '+' : '') + fmt(otherVar); vo.className = 'variance'; tone(vo, otherVar);
      return allCounted;
    }
    rows.forEach(function(row){ row.querySelector('.counted').addEventListener('input', recalc); });

    // Sales saved offline on this phone are not on the server yet.
    if (window.MPOfflineDB && MPOfflineDB.countPendingSales) {
      MPOfflineDB.countPendingSales().then(function(n){
        if (!n) return;
        document.getElementById('unsyncedText').textContent = n + ' sale' + (n === 1 ? ' is' : 's are') + ' saved on this device but not yet synced, so the expected amounts do not include ' + (n === 1 ? 'it' : 'them') + '. Reconnect and open the POS to sync before closing.';
        document.getElementById('unsyncedWarning').style.display = 'block';
      }).catch(function(){});
    }

    var btn = document.getElementById('closeBtn');
    btn.addEventListener('click', function(){
      if (!recalc()) { toast('Enter a counted amount for every payment method — use 0 if there is none.', 'error'); return; }
      var pin = document.getElementById('managerPin').value.trim();
      if (signoffRequired && !pin) { toast('A manager must enter their PIN to sign off this close.', 'error'); document.getElementById('managerPin').focus(); return; }
      var counts = rows.map(function(row){ return {payment_type: row.dataset.type, counted_amount: num(row.querySelector('.counted').value)}; });
      var body = new URLSearchParams();
      body.append(csrfName, csrfHash);
      body.append('shift_id', String(shiftId));
      body.append('counts', JSON.stringify(counts));
      body.append('manager_pin', pin);
      body.append('close_note', document.getElementById('closeNote').value);
      btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Closing…';
      fetch(baseUrl + 'cashier_shifts/close', {
        method: 'POST', credentials: 'same-origin', body: body,
        headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
      }).then(function(r){ return r.json(); }).then(function(r){
        if (!r || r.status !== 'success') { toast((r && r.message) || 'Could not close the shift.', 'error'); return; }
        var v = num(r.cash_variance);
        document.getElementById('resultIcon').innerHTML = Math.abs(v) < 0.005
          ? '<i class="fa fa-check-circle" style="color:var(--mp-success)"></i>'
          : '<i class="fa fa-exclamation-circle" style="color:' + (v < 0 ? 'var(--mp-danger)' : 'var(--mp-warning)') + '"></i>';
        document.getElementById('resultText').textContent = Math.abs(v) < 0.005
          ? 'Cash reconciled exactly. The Z-report is saved.'
          : 'Cash ' + (v < 0 ? 'short' : 'over') + ' by ' + fmt(Math.abs(v)) + '. The Z-report is saved with this variance.';
        document.getElementById('closeForm').style.display = 'none';
        document.getElementById('closedResult').style.display = 'block';
        window.scrollTo(0, 0);
      }).catch(function(){
        toast('Could not reach the server. Your shift is still open — check the connection and try again.', 'error');
      }).then(function(){ btn.disabled = false; btn.innerHTML = '<i class="fa fa-lock"></i> Confirm &amp; Close Shift'; });
    });
    recalc();
  })();
  </script>
  <?php endif; ?>
</body>
</html>
