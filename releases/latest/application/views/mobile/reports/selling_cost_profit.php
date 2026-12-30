<?php $storeTitle = htmlspecialchars($SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $storeTitle; ?> — Selling, Cost &amp; Profit</title>
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root{--mp-primary:#0057FF;--mp-bg:#F1F5F9;--mp-surface:#fff;--mp-text:#0F172A;--mp-muted:#64748B;--mp-border:#E2E8F0;--safe-bottom:env(safe-area-inset-bottom,0px)}
    *{box-sizing:border-box}html,body{margin:0;background:var(--mp-bg);color:var(--mp-text);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}#app{max-width:520px;margin:0 auto;background:var(--mp-surface);min-height:100vh}.screen{padding:14px 14px 24px}.topbar{display:flex;align-items:center;gap:12px;margin:4px 0 18px}.topbar a{font-size:19px;color:var(--mp-primary)}.store-name{font-size:11px;color:var(--mp-muted);font-weight:700;text-transform:uppercase;letter-spacing:.4px}.topbar h1{font-size:20px;margin:2px 0 0}.intro{color:var(--mp-muted);font-size:13px;line-height:1.5;margin:-6px 0 16px}.card{background:#fff;border:1px solid var(--mp-border);border-radius:14px;padding:14px;margin-bottom:12px}.filters label{display:block;font-size:12px;font-weight:650;margin:10px 0 5px}.filters input,.select-trigger{width:100%;min-height:44px;border:1px solid var(--mp-border);border-radius:10px;background:#fff;padding:10px 12px;font-size:14px;color:var(--mp-text)}.select-wrap{width:100%}.select-trigger{display:flex;align-items:center;justify-content:space-between;cursor:pointer}.select-options{display:none;max-height:190px;overflow-y:auto;border:1px solid var(--mp-border);border-radius:10px;margin-top:5px}.select-wrap.open .select-options{display:block}.select-option{padding:11px 12px;border-bottom:1px solid var(--mp-border)}.select-option.active{color:var(--mp-primary);font-weight:700;background:#eff6ff}.mp-select{display:none}.actions,.exports,.pager{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.btn{border:0;border-radius:10px;padding:11px 13px;background:var(--mp-primary);color:#fff;font-weight:650;text-decoration:none;font-size:13px}.btn.secondary{background:#eef2f7;color:#243247}.exports .btn{padding:9px 11px}.kpis{display:grid;grid-template-columns:1fr 1fr;gap:8px}.kpi{background:#f3f7fb;border-radius:10px;padding:11px}.kpi small{display:block;color:var(--mp-muted);font-size:11px}.kpi strong{display:block;font-size:16px;margin-top:4px}.kpi.total{grid-column:1/-1;background:#f0edff}.line{border-top:1px solid var(--mp-border);padding:12px 0}.line:first-child{border-top:0}.line-head{display:flex;justify-content:space-between;gap:8px}.line-title{font-weight:700;font-size:14px}.line-meta{color:var(--mp-muted);font-size:12px;margin-top:5px;line-height:1.5}.line-amount{font-weight:700;white-space:nowrap}.badge{display:inline-block;border-radius:20px;background:#eaf2ff;color:#1449a8;padding:3px 8px;font-size:11px;font-weight:700}.badge.retail{background:#eef2f7;color:#475569}.empty{text-align:center;color:var(--mp-muted);padding:24px}.pager{align-items:center;justify-content:space-between}.pager span{font-size:12px;color:var(--mp-muted)}.select-wrap.open .select-options{position:static}button:disabled{opacity:.45}
    .figures{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:8px}.figures small{display:block;color:var(--mp-muted);font-size:11px}.figures b{font-size:13px;overflow-wrap:anywhere}.loss{color:#b91c1c}
  </style>
</head><body><div id="app"><main class="screen">
  <header class="topbar"><a href="<?= base_url('mobile/reports'); ?>" aria-label="Back to reports"><i class="fa fa-chevron-left"></i></a><div><div class="store-name"><?= $storeTitle; ?></div><h1>Selling, Cost &amp; Profit</h1></div></header>
  <p class="intro">Selling − Cost = Profit, after returns, discounts and tax. Expenses are not deducted here; see Profit &amp; Loss for net profit.</p>
  <section class="card"><div class="kpis"><div class="kpi"><small>Total selling</small><strong id="scp-total-selling">—</strong></div><div class="kpi"><small>Total cost</small><strong id="scp-total-cost">—</strong></div><div class="kpi total"><small>Total profit</small><strong id="scp-total-profit">—</strong></div></div></section>
  <form id="scp-form" class="card filters">
    <?php $this->load->view('reports/shared/selling_cost_profit_fields', ['field_class'=>'mp-select','wrap_class'=>'field']); ?>
    <div class="actions"><button class="btn" type="submit"><i class="fa fa-eye"></i> Show</button><button class="btn secondary" type="button" id="scp-reset">Reset</button></div>
    <div class="exports"><a class="btn secondary" id="scp-export-excel" href="#"><i class="fa fa-file-excel-o"></i> Excel</a><a class="btn secondary" id="scp-export-pdf" href="#"><i class="fa fa-file-pdf-o"></i> PDF</a><a class="btn secondary" id="scp-export-csv" href="#"><i class="fa fa-file-text-o"></i> CSV</a></div>
  </form>
  <section class="card"><div id="scp-status" role="status" style="font-size:12px;color:var(--mp-muted)"></div><div id="scp-rows"></div>
    <div class="pager"><button class="btn secondary" id="scp-prev" type="button">Previous</button><span id="scp-page"></span><button class="btn secondary" id="scp-next" type="button">Next</button></div></section>
</main>
<?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
</div>
<script>
window.scpRender=function(d,t){
  document.getElementById('scp-rows').innerHTML=d.rows.map(function(r){return '<div class="line"><div class="line-head"><span class="line-title">'+t.esc(r.label)+'</span><span class="line-meta" style="margin:0">'+t.margin(r.margin)+' margin</span></div><div class="figures"><div><small>Selling</small><b>'+t.money(r.selling)+'</b></div><div><small>Cost</small><b>'+t.money(r.cost)+'</b></div><div><small>Profit</small><b class="'+(r.profit<0?'loss':'')+'">'+t.money(r.profit)+'</b></div></div></div>';}).join('');
};
// In-app selects: options open inline, the hidden <select> keeps the value
document.querySelectorAll('select.mp-select').forEach(function(sel){
  var wrap=document.createElement('div'),trigger=document.createElement('button'),options=document.createElement('div');
  wrap.className='select-wrap';trigger.type='button';trigger.className='select-trigger';options.className='select-options';
  function sync(){
    trigger.textContent=sel.options[sel.selectedIndex]?sel.options[sel.selectedIndex].text:'Choose';options.innerHTML='';
    Array.prototype.forEach.call(sel.options,function(o){var row=document.createElement('div');row.className='select-option'+(o.selected?' active':'');row.textContent=o.text;
      row.addEventListener('click',function(){sel.value=o.value;wrap.classList.remove('open');sync();sel.dispatchEvent(new Event('change',{bubbles:true}));});options.appendChild(row);});
  }
  sel.parentNode.insertBefore(wrap,sel);wrap.appendChild(sel);wrap.appendChild(trigger);wrap.appendChild(options);
  trigger.addEventListener('click',function(){wrap.classList.toggle('open');});sel.addEventListener('scp:sync',sync);sync();
});
</script>
<?php $this->load->view('reports/shared/selling_cost_profit_js'); ?>
<?php $this->load->view('mobile/chat'); ?>
</body></html>
