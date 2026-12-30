<?php $this->load->view('reports/desktop/_styles'); ?>
<style>
.scp-kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px}
.scp-kpi{background:var(--mp-surface);border:1px solid var(--mp-border);border-radius:16px;padding:18px 20px}
.scp-kpi small{color:var(--mp-muted);font-size:13px}.scp-kpi strong{display:block;font-size:22px;margin-top:4px}
#scp-table{width:100%}#scp-table .num{text-align:right;font-variant-numeric:tabular-nums}#scp-table tfoot th{font-weight:700;border-top:2px solid var(--mp-border)}
.scp-loss{color:#b91c1c}.scp-foot{display:flex;align-items:center;justify-content:flex-end;gap:12px;margin-top:14px}
</style>
<div class="mp-page-head">
  <div><h2><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="mp-page-sub">Selling − Cost = Profit, after returns, discounts and tax. Expenses are not deducted here; see Profit &amp; Loss for net profit.</div></div>
  <div class="mp-report-actions">
    <a class="mp-btn-secondary" id="scp-export-excel" href="#"><i class="fa fa-file-excel-o"></i> Excel</a>
    <a class="mp-btn-secondary" id="scp-export-pdf" href="#"><i class="fa fa-file-pdf-o"></i> PDF</a>
    <a class="mp-btn-secondary" id="scp-export-csv" href="#"><i class="fa fa-file-text-o"></i> CSV</a>
  </div>
</div>
<form id="scp-form" class="mp-report-filter">
  <div class="mp-card-head"><h3>Report filters</h3></div>
  <div class="mp-card-body"><div class="mp-form-grid"><?php $this->load->view('reports/shared/selling_cost_profit_fields'); ?></div>
    <div class="mp-report-filter-actions" style="margin-top:18px;display:flex;gap:10px"><button type="submit" class="mp-btn-primary"><i class="fa fa-eye"></i> Show</button><button type="button" class="mp-btn-secondary" id="scp-reset">Reset</button></div></div>
</form>
<div class="scp-kpis">
  <div class="scp-kpi"><small>Total selling</small><strong id="scp-total-selling">—</strong></div>
  <div class="scp-kpi"><small>Total cost</small><strong id="scp-total-cost">—</strong></div>
  <div class="scp-kpi"><small>Total profit</small><strong id="scp-total-profit">—</strong></div>
</div>
<div class="mp-card-form">
  <div class="mp-card-head"><h3>Selling, cost and profit</h3><span id="scp-status" role="status"></span></div>
  <div class="mp-card-body" style="overflow-x:auto">
    <table class="table table-bordered table-hover" id="scp-table"><thead><tr><th id="scp-heading">Month</th><th class="num">Quantity</th><th class="num">Selling</th><th class="num">Cost</th><th class="num">Profit</th><th class="num">Margin</th></tr></thead><tbody id="scp-rows"></tbody><tfoot id="scp-foot"></tfoot></table>
    <div class="scp-foot"><span id="scp-page"></span><button type="button" class="mp-btn-secondary" id="scp-prev">Previous</button><button type="button" class="mp-btn-secondary" id="scp-next">Next</button></div>
  </div>
</div>
<script>
window.scpRender=function(d,t){
  function cells(r,tag){return '<'+tag+'>'+t.esc(r.label)+'</'+tag+'>'+[t.qty(r.qty),t.money(r.selling),t.money(r.cost),t.money(r.profit),t.margin(r.margin)].map(function(v,i){return '<'+tag+' class="num'+(i===3&&r.profit<0?' scp-loss':'')+'">'+v+'</'+tag+'>';}).join('');}
  document.getElementById('scp-heading').textContent=d.heading;
  document.getElementById('scp-rows').innerHTML=d.rows.length?d.rows.map(function(r){return '<tr>'+cells(r,'td')+'</tr>';}).join(''):'<tr><td colspan="6" class="text-center">No sales found for these filters.</td></tr>';
  document.getElementById('scp-foot').innerHTML='<tr>'+cells(d.total,'th')+'</tr>';
};
</script>
<?php $this->load->view('reports/shared/selling_cost_profit_js'); ?>
<script>$(".report-selling-cost-profit-active-li").addClass("active");</script>
