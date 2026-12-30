<?php /* Loader shared by both screens. The screen defines window.scpRender(data, tools) first. */ ?>
<script>
(function(){
  var form=document.getElementById('scp-form'), period=document.getElementById('period'), request=0, page=0, size=50, data=null;
  var endpoint=<?= json_encode(base_url('reports/selling_cost_profit_data')); ?>, exportBase=<?= json_encode(base_url('reports/selling_cost_profit_export')); ?>;
  var currency=<?= json_encode(html_entity_decode((string)get_instance()->currency(), ENT_QUOTES, 'UTF-8')); ?>, today=<?= json_encode(date('Y-m-d')); ?>;
  var tools={
    esc:function(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});},
    money:function(v){return Number(v||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});},
    qty:function(v){return Number(v||0).toLocaleString(undefined,{maximumFractionDigits:2});},
    margin:function(v){return v===null?'—':Number(v).toFixed(1)+'%';}
  };
  function el(id){return document.getElementById(id);}
  function iso(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2);}
  function applyPeriod(){
    if(period.value==='custom')return;
    var p=today.split('-').map(Number), y=p[0], m=p[1]-1, d=p[2], monday=d-((new Date(y,m,d).getDay()+6)%7);
    var r={this_week:[new Date(y,m,monday),new Date(y,m,d)],last_week:[new Date(y,m,monday-7),new Date(y,m,monday-1)],
      this_month:[new Date(y,m,1),new Date(y,m,d)],last_month:[new Date(y,m-1,1),new Date(y,m,0)],
      this_year:[new Date(y,0,1),new Date(y,m,d)],last_year:[new Date(y-1,0,1),new Date(y-1,11,31)]}[period.value];
    el('from_date').value=iso(r[0]);el('to_date').value=iso(r[1]);
  }
  function query(){return new URLSearchParams(new FormData(form)).toString();}
  function draw(){
    var pages=Math.max(1,Math.ceil(data.rows.length/size));
    window.scpRender({rows:data.rows.slice(page*size,(page+1)*size),total:data.total,heading:data.heading},tools);
    el('scp-page').textContent='Page '+(page+1)+' of '+pages+' · '+data.rows.length.toLocaleString()+' rows';
    el('scp-prev').disabled=page<=0;el('scp-next').disabled=page+1>=pages;
    [['selling',data.total.selling],['cost',data.total.cost],['profit',data.total.profit]].forEach(function(x){el('scp-total-'+x[0]).textContent=(currency+' '+tools.money(x[1])).trim();});
  }
  function load(){
    var mine=++request, q=query(), status=el('scp-status');
    status.textContent='Loading…';
    ['csv','excel','pdf'].forEach(function(t){el('scp-export-'+t).href=exportBase+'/'+t+'?'+q;});
    fetch(endpoint+'?'+q,{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){if(!r.ok)throw new Error();return r.json();}).then(function(d){
      if(mine!==request)return;data=d;page=0;status.textContent=d.rows.length?d.period:'No sales found for these filters.';draw();
    }).catch(function(){if(mine===request)status.textContent='Could not load this report. Please try again.';});
  }
  period.addEventListener('change',function(){applyPeriod();load();});
  ['from_date','to_date'].forEach(function(id){el(id).addEventListener('change',function(){period.value='custom';period.dispatchEvent(new Event('scp:sync'));if(form.checkValidity())load();});});
  ['group_by','scp_warehouse','category_id'].forEach(function(id){el(id).addEventListener('change',load);});
  form.addEventListener('submit',function(e){e.preventDefault();load();});
  el('scp-reset').addEventListener('click',function(){form.reset();applyPeriod();form.querySelectorAll('select').forEach(function(s){s.dispatchEvent(new Event('scp:sync'));});load();});
  el('scp-prev').addEventListener('click',function(){page--;draw();});el('scp-next').addEventListener('click',function(){page++;draw();});
  load();
})();
</script>
