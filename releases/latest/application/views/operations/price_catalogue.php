<?php $this->load->view('admin/desktop/_styles'); ?>
<?php $CI =& get_instance(); ?>
<?php
$store_name = $this->session->userdata('store_name') ?: 'MartPoint';
$catalogueStoreId = (int)get_current_store_id();
$catalogueStore = function_exists('get_store_details') ? get_store_details($catalogueStoreId) : null;
$catalogueLogo = function_exists('mp_get_store_theme_setting') ? trim((string)mp_get_store_theme_setting($catalogueStoreId, 'store_logo', '')) : '';
if($catalogueLogo === '' && !empty($catalogueStore->store_logo)) $catalogueLogo = (string)$catalogueStore->store_logo;
$catalogueLogoUrl = $catalogueLogo !== '' ? (preg_match('#^(https?:)?//#i', $catalogueLogo) ? $catalogueLogo : base_url(ltrim($catalogueLogo, '/'))) : '';
$catalogueFooter = function_exists('mp_get_store_receipt_setting') ? (string)mp_get_store_receipt_setting($catalogueStoreId, 'sales_invoice_footer_text', '') : '';
if(trim($catalogueFooter) === '' && !empty($catalogueStore->sales_invoice_footer_text)) $catalogueFooter = (string)$catalogueStore->sales_invoice_footer_text;
if(trim($catalogueFooter) === '') $catalogueFooter = 'Thank you for your business.';
?>

<style>
.mp-card { background: var(--mp-surface); border: 1px solid var(--mp-border); border-radius: 16px; box-shadow: var(--mp-shadow-sm); overflow: hidden; margin-bottom: 24px; }
.mp-card .mp-card-head { display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 14px; border-bottom: 1px solid var(--mp-border); }
.mp-card .mp-card-head h3 { font-size: 15px; font-weight: 700; margin: 0; color: var(--mp-text); }
.mp-card .mp-card-body { padding: 20px; }
.mp-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
.mp-tbl th { text-align: left; font-size: 11px; font-weight: 700; color: var(--mp-muted); text-transform: uppercase; letter-spacing: .04em; padding: 10px 16px; border-bottom: 1px solid var(--mp-border); }
.mp-tbl td { padding: 12px 16px; color: var(--mp-ink); border-bottom: 1px solid var(--mp-border); }
.mp-tbl tr:last-child td { border-bottom: none; }
.mp-tbl tr:hover td { background: var(--mp-bg); }
.mp-empty-state { text-align: center; padding: 30px 16px; color: var(--mp-muted); font-size: 13px; }
.mp-empty-state.error { color: var(--mp-danger); }

.pc-filter-bar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; }
.pc-filter-bar select { min-width: 180px; }
.pc-filter-bar input { min-width: 240px; flex: 1; }

.price-edit-input { width: 100px; padding: 6px 10px; border: 1px solid var(--mp-primary); border-radius: 8px; font-size: 13px; font-weight: 600; color: var(--mp-ink); background: var(--mp-surface); }
.price-edit-input:focus { outline: none; box-shadow: 0 0 0 3px rgba(0,87,255,.15); }
.price-display { cursor: pointer; font-weight: 700; color: var(--mp-primary); }
.price-display:hover { text-decoration: underline; }

.pc-service-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid var(--mp-border); }
.pc-service-row:last-child { border-bottom: none; }
.pc-service-name { font-size: 14px; font-weight: 600; color: var(--mp-ink); }
.pc-service-meta { font-size: 12px; color: var(--mp-muted); margin-top: 2px; }
.pc-service-price { font-size: 14px; font-weight: 700; color: var(--mp-primary); font-variant-numeric: tabular-nums; }

.mp-pill { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 6px; }
.mp-pill.warn { background: rgba(245,158,11,.1); color: var(--mp-warning); }
.mp-pill.ok { background: rgba(5,150,105,.1); color: var(--mp-success); }
.pc-export { position:relative; }
.pc-export-menu { display:none; position:absolute; right:0; top:calc(100% + 6px); z-index:100; min-width:180px; padding:6px; background:#fff; border:1px solid var(--mp-border); border-radius:12px; box-shadow:0 10px 28px rgba(15,23,42,.16); }
.pc-export-menu.open { display:grid; gap:4px; }
.pc-export-menu button { border:0; background:#fff; text-align:left; padding:10px 12px; border-radius:8px; color:var(--mp-ink); font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; }
.pc-export-menu button:hover { background:var(--mp-bg); }
.pc-channels { margin:-8px 0 16px; color:var(--mp-muted); font-size:13px; }
.pc-channels strong { color:var(--mp-ink); }
.pc-pdf-preview[hidden] { display:none; }
.pc-pdf-preview { position:fixed; inset:0; z-index:10000; display:flex; align-items:center; justify-content:center; padding:20px; background:rgba(15,23,42,.68); }
.pc-pdf-dialog { display:flex; flex-direction:column; width:min(1100px,100%); height:min(92vh,980px); overflow:hidden; background:#f1f3f5; border-radius:16px; box-shadow:0 24px 80px rgba(0,0,0,.32); }
.pc-pdf-toolbar { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 18px; background:#fff; border-bottom:1px solid #dbe1e7; }
.pc-pdf-title { min-width:0; }
.pc-pdf-title strong { display:block; color:#17212b; font-size:15px; }
.pc-pdf-title span { display:block; margin-top:3px; color:#64748b; font-size:12px; }
.pc-pdf-actions { display:flex; align-items:center; gap:8px; }
.pc-pdf-actions button { min-height:40px; padding:0 14px; border:1px solid #d7dee7; border-radius:9px; background:#fff; color:#243244; font-weight:700; cursor:pointer; }
.pc-pdf-actions button.download { background:#24543d; border-color:#24543d; color:#fff; }
.pc-pdf-frame { flex:1; width:100%; min-height:0; border:0; background:#747b83; }
.pc-pdf-loading { display:none; padding:6px 18px; background:#fff; color:#64748b; font-size:12px; }
.pc-pdf-loading.visible { display:block; }

@media (max-width:767px){
  .pc-filter-bar { flex-direction: column; align-items: stretch; }
  .pc-filter-bar select, .pc-filter-bar input { min-width: 0; width: 100%; }
  .pc-pdf-preview { padding:0; }
  .pc-pdf-dialog { width:100%; height:100dvh; max-height:100dvh; border-radius:0; }
  .pc-pdf-toolbar { align-items:flex-start; flex-direction:column; gap:10px; padding:12px; }
  .pc-pdf-actions { width:100%; }
  .pc-pdf-actions button { flex:1; padding:0 8px; }
}
</style>

<div class="mp-section">
  <?php $this->load->view('comman/code_flashdata'); ?>
</div>

<!-- Page Header -->
<div class="mp-page-head">
  <div>
    <h2><?= htmlspecialchars($page_title); ?></h2>
    <div class="mp-page-sub"><?= htmlspecialchars($store_name); ?> &mdash; View and update prices across your catalogue</div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <div class="pc-export">
    <button class="mp-qa-btn" id="export-toggle" style="background:var(--mp-bg);color:var(--mp-ink);border:1px solid var(--mp-border);" type="button" aria-expanded="false">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Export
    </button>
    <div class="pc-export-menu" id="export-menu" role="menu">
      <button type="button" onclick="closeCatalogueExportMenu();exportCSV()"><i class="fa fa-file-text-o"></i> Export CSV</button>
      <button type="button" onclick="closeCatalogueExportMenu();exportCataloguePDF()"><i class="fa fa-file-pdf-o"></i> PDF (A4)</button>
      <button type="button" onclick="closeCatalogueExportMenu();exportCatalogueImage()"><i class="fa fa-picture-o"></i> Image</button>
    </div>
    </div>
  </div>
</div>

<div class="pc-channels"><strong>Order channels:</strong> Walk In <span>·</span> WhatsApp <span>·</span> Website</div>

<div class="pc-pdf-preview" id="pc-pdf-preview" hidden role="dialog" aria-modal="true" aria-labelledby="pc-pdf-preview-title">
  <div class="pc-pdf-dialog">
    <div class="pc-pdf-toolbar">
      <div class="pc-pdf-title"><strong id="pc-pdf-preview-title">Product Catalogue · A4 preview</strong><span id="pc-pdf-preview-meta">Preparing your catalogue…</span></div>
      <div class="pc-pdf-actions">
        <button type="button" class="download" id="pc-pdf-download"><i class="fa fa-download"></i> Download PDF</button>
        <button type="button" id="pc-pdf-close" aria-label="Close preview"><i class="fa fa-times"></i> Close</button>
      </div>
    </div>
    <div class="pc-pdf-loading" id="pc-pdf-loading">Preparing the A4 preview…</div>
    <iframe class="pc-pdf-frame" id="pc-pdf-frame" title="A4 product catalogue PDF preview"></iframe>
  </div>
</div>

<!-- KPI Cards -->
<div class="mp-kpi-grid">
  <div class="mp-kpi-card summary">
    <div class="mp-kpi-icon"><i class="fa fa-tags"></i></div>
    <div class="mp-kpi-label">Total Items</div>
    <div class="mp-kpi-value" id="stat-total">-</div>
  </div>
  <div class="mp-kpi-card profit">
    <div class="mp-kpi-icon"><i class="fa fa-check-circle"></i></div>
    <div class="mp-kpi-label">Active Items</div>
    <div class="mp-kpi-value" id="stat-active">-</div>
  </div>
  <div class="mp-kpi-card cash">
    <div class="mp-kpi-icon"><i class="fa fa-scissors"></i></div>
    <div class="mp-kpi-label">Services</div>
    <div class="mp-kpi-value"><?= count($services ?? []); ?></div>
  </div>
</div>

<!-- Product Price List -->
<div class="mp-card-form">
  <div class="mp-card-head">
    <h3>Product Price List</h3>
  </div>
  <div class="mp-card-body">
    <div class="pc-filter-bar">
      <select id="filter-category" class="mp-form-control">
        <option value="0">All Categories</option>
        <?php foreach($categories as $cat): ?>
        <option value="<?= $cat->id; ?>"><?= htmlspecialchars($cat->category_name); ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" id="filter-search" class="mp-form-control" placeholder="Search by name or code...">
      <button class="mp-qa-btn blue" onclick="loadPriceList()">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        Filter
      </button>
      <button class="mp-qa-btn" style="background:var(--mp-bg);color:var(--mp-ink);border:1px solid var(--mp-border);" onclick="clearFilters()">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        Clear
      </button>
    </div>

    <div class="mp-dt-scroll">
      <table id="price-table" class="mp-tbl">
        <thead>
          <tr>
            <th>#</th><th>Code</th><th>Item Name</th><th>Category</th><th>Brand</th><th>Selling Price</th><th>Stock</th>
          </tr>
        </thead>
        <tbody id="price-tbody">
          <tr><td colspan="7" class="mp-empty-state">Loading items…</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Service Price List -->
<?php if(!empty($services)): ?>
<div class="mp-card-form">
  <div class="mp-card-head">
    <h3>Service Price List</h3>
  </div>
  <div class="mp-card-body" style="padding:0;">
    <?php foreach($services as $svc): ?>
    <div class="pc-service-row">
      <div>
        <div class="pc-service-name"><?= htmlspecialchars($svc->service_name); ?></div>
        <?php if(!empty($svc->description)): ?>
        <div class="pc-service-meta"><?= htmlspecialchars(mb_substr($svc->description, 0, 80)); ?></div>
        <?php endif; ?>
      </div>
      <div class="pc-service-price"><?= store_number_format($svc->price); ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<script>
var csrfName = '<?= $this->security->get_csrf_token_name(); ?>';
var csrfHash = '<?= $this->security->get_csrf_hash(); ?>';
var canEdit = <?= !empty($can_edit) ? 'true' : 'false'; ?>;
var catalogueStoreName = <?= json_encode($store_name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
var catalogueLogoUrl = <?= json_encode($catalogueLogoUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
var catalogueFooterText = <?= json_encode($catalogueFooter, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
var cataloguePdfBlob = null;
var cataloguePdfUrl = null;
var cataloguePdfPromise = null;
var cataloguePreviousOverflow = '';
var cataloguePdfPreviewRequest = 0;
$('#export-toggle').on('click', function(){
  var open = $('#export-menu').toggleClass('open').hasClass('open');
  $(this).attr('aria-expanded', open ? 'true' : 'false');
});
function closeCatalogueExportMenu(){ $('#export-menu').removeClass('open'); $('#export-toggle').attr('aria-expanded','false'); }
$(document).on('click', function(event){
  if(!$(event.target).closest('.pc-export').length) closeCatalogueExportMenu();
});

// Debounce search input
var searchTimer;
$('#filter-search').on('input', function(){
  clearTimeout(searchTimer);
  searchTimer = setTimeout(loadPriceList, 350);
});
$('#filter-category').on('change', loadPriceList);

function loadPriceList(){
  var category = $('#filter-category').val();
  var search = $('#filter-search').val().trim();
  $('#price-tbody').html('<tr><td colspan="7" class="mp-empty-state"><i class="fa fa-spinner fa-spin"></i> Loading…</td></tr>');

  $.post('<?= base_url("operations/price_catalogue_ajax"); ?>', {
    [csrfName]: (typeof window.csrfHash !== 'undefined') ? window.csrfHash : csrfHash,
    category: category,
    search: search
  }, function(resp){
    if(typeof resp === 'string'){ try { resp = JSON.parse(resp); } catch(e){ resp = {data: []}; } }
    if(resp.csrfHash) csrfHash = resp.csrfHash;
    if(window.csrfHash && resp.csrfHash) window.csrfHash = resp.csrfHash;
    if(!resp.data || resp.data.length === 0){
      $('#price-tbody').html('<tr><td colspan="7" class="mp-empty-state">No items found. Adjust your filters and try again.</td></tr>');
      updateStats(0, 0);
      return;
    }
    var html = '';
    resp.data.forEach(function(row){
      html += '<tr>';
      row.forEach(function(cell, idx){
        if(idx === 5 && canEdit){
          var itemId = $(cell).attr('data-item-id');
          var priceText = $(cell).text();
          html += '<td><span class="price-display" data-item-id="'+itemId+'" onclick="editPrice(this)">'+priceText+'</span></td>';
        } else {
          html += '<td>'+cell+'</td>';
        }
      });
      html += '</tr>';
    });
    $('#price-tbody').html(html);
    updateStats(resp.data.length, resp.data.length);
  }).fail(function(){
    $('#price-tbody').html('<tr><td colspan="7" class="mp-empty-state error">Failed to load. Please try again.</td></tr>');
  });
}

function updateStats(total, active){
  $('#stat-total').text(total);
  $('#stat-active').text(active);
}

function editPrice(span){
  if(!canEdit) return;
  var itemId = $(span).data('item-id');
  var currentText = $(span).text().replace(/[^0-9.]/g, '');
  var currentPrice = parseFloat(currentText) || 0;

  var input = '<input type="number" class="price-edit-input" id="edit-'+itemId+'" value="'+currentPrice+'" step="0.01" min="0" onkeydown="if(event.key===\'Enter\')savePrice('+itemId+',this);if(event.key===\'Escape\')cancelEdit(this)">';
  $(span).html(input);
  $('#edit-'+itemId).focus().select();
  $(span).removeAttr('onclick');
}

function savePrice(itemId, input){
  var newPrice = parseFloat($(input).val());
  if(isNaN(newPrice) || newPrice < 0){
    toastr['error']('Please enter a valid price.');
    return;
  }
  $.post('<?= base_url("operations/price_catalogue_update_price"); ?>', {
    [csrfName]: (typeof window.csrfHash !== 'undefined') ? window.csrfHash : csrfHash,
    item_id: itemId,
    new_price: newPrice
  }, function(resp){
    if(typeof resp === 'string'){ try { resp = JSON.parse(resp); } catch(e){ resp = {success: false}; } }
    if(resp.success){
      if(resp.csrf_hash) csrfHash = resp.csrf_hash;
      toastr['success']('Price updated successfully.');
      loadPriceList();
    } else {
      toastr['error'](resp.message || 'Failed to update price.');
      loadPriceList();
    }
  }).fail(function(){ toastr['error']('Server error.'); loadPriceList(); });
}

function cancelEdit(input){
  loadPriceList();
}

function clearFilters(){
  $('#filter-category').val(0);
  $('#filter-search').val('');
  loadPriceList();
}

function exportCSV(){
  var rows = [];
  var headers = [];
  $('#price-table thead th').each(function(){ headers.push($(this).text()); });
  rows.push(headers);
  $('#price-table tbody tr').each(function(){
    var row = [];
    $(this).find('td').each(function(){ row.push($(this).text().trim()); });
    rows.push(row);
  });
  var csv = rows.map(function(r){ return r.map(function(c){ return '"'+c.replace(/"/g,'""')+'"'; }).join(','); }).join('\n');
  var blob = new Blob([csv], {type:'text/csv'});
  var link = document.createElement('a');
  link.href = window.URL.createObjectURL(blob);
  link.download = 'price_catalogue_'+new Date().toISOString().slice(0,10)+'.csv';
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

function catalogueExportRows(){
  var rows = [];
  $('#price-tbody tr').each(function(){
    var cells = $(this).find('td');
    if(cells.length !== 7) return;
    rows.push({ name: cells.eq(2).text().trim(), price: cells.eq(5).text().trim() });
  });
  return rows;
}
function catalogueEscape(value){
  return String(value).replace(/[&<>"']/g, function(ch){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]; });
}
function catalogueDocument(rows){
  var logo = catalogueLogoUrl ? '<img class="logo" src="'+catalogueEscape(catalogueLogoUrl)+'" alt="Store logo">' : '';
  var products = rows.map(function(row,index){ return '<tr><td class="number">'+(index+1)+'</td><td>'+catalogueEscape(row.name)+'</td><td class="price">'+catalogueEscape(row.price)+'</td></tr>'; }).join('');
  return '<!doctype html><html><head><meta charset="utf-8"><title>'+catalogueEscape(catalogueStoreName)+' - Product Catalogue</title><style>'+
    '@page{size:A4;margin:16mm}*{box-sizing:border-box}body{font-family:Arial,sans-serif;color:#202a23;margin:0;padding:56px}.head{display:flex;align-items:center;gap:18px;border-bottom:3px solid #284b38;padding:0 0 18px;margin-bottom:16px}.logo{width:78px;height:78px;object-fit:contain}.head h1{font-size:25px;margin:0 0 5px}.head p{color:#627267;margin:0;font-size:15px}.channels{padding:10px 12px;background:#f1f5f1;border-radius:8px;margin:0 0 18px;font-size:12px}.channels strong{margin-right:6px}.channels span{color:#718077;margin:0 6px}table{width:100%;border-collapse:collapse}th{background:#284b38;color:white;text-align:left;padding:12px 10px;font-size:12px}td{border-bottom:1px solid #dce3dd;padding:12px 10px;font-size:13px}tbody tr:nth-child(even){background:#f8faf8}.number{width:44px;color:#68766d}.price{text-align:right;font-weight:bold;white-space:nowrap}th:last-child{text-align:right}.footer{border-top:1px solid #dce3dd;margin-top:28px;padding-top:12px;text-align:center;color:#627267;font-size:11px;line-height:1.5}' +
    '</style></head><body><header class="head">'+logo+'<div><h1>'+catalogueEscape(catalogueStoreName)+'</h1><p>Product Catalogue</p></div></header><div class="channels"><strong>Order channels:</strong> Walk In <span>•</span> WhatsApp <span>•</span> Website</div><table><thead><tr><th>No.</th><th>Product</th><th>Price</th></tr></thead><tbody>'+products+'</tbody></table><footer class="footer">'+catalogueEscape(catalogueFooterText).replace(/\n/g,'<br>')+'</footer></body></html>';
}
function loadCataloguePdfLibraries(){
  if(cataloguePdfPromise) return cataloguePdfPromise;
  cataloguePdfPromise = new Promise(function(resolve,reject){
    var pdfScript = document.createElement('script');
    pdfScript.src = '<?= base_url('theme/plugins/tableExporter/libs/jsPDF/jspdf.min.js'); ?>';
    pdfScript.onload = function(){
      var PdfConstructor = window.jspdf && window.jspdf.jsPDF ? window.jspdf.jsPDF : window.jsPDF;
      if(!PdfConstructor){ reject(new Error('PDF library did not initialize')); return; }
      resolve(PdfConstructor);
    };
    pdfScript.onerror = function(){ reject(new Error('PDF library could not be loaded')); };
    document.head.appendChild(pdfScript);
  }).catch(function(error){ cataloguePdfPromise = null; throw error; });
  return cataloguePdfPromise;
}
function catalogueLogoAsDataUrl(){
  if(!catalogueLogoUrl) return Promise.resolve(null);
  return new Promise(function(resolve){
    var image = new Image();
    image.crossOrigin = 'anonymous';
    image.onload = function(){
      try { var canvas=document.createElement('canvas'); canvas.width=image.naturalWidth||image.width; canvas.height=image.naturalHeight||image.height; canvas.getContext('2d').drawImage(image,0,0); resolve(canvas.toDataURL('image/png')); }
      catch(e){ resolve(null); }
    };
    image.onerror = function(){ resolve(null); };
    image.src = catalogueLogoUrl;
  });
}
function cataloguePdfFilename(){
  var store = catalogueStoreName.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'') || 'store';
  return store+'-product-catalogue-'+new Date().toISOString().slice(0,10)+'.pdf';
}
function buildCataloguePdf(rows){
  return Promise.all([loadCataloguePdfLibraries(),catalogueLogoAsDataUrl()]).then(function(resources){
    var PdfConstructor=resources[0], logoData=resources[1];
    var doc=new PdfConstructor('p','mm','a4');
    var pageSize=doc.internal.pageSize;
    var pageWidth=typeof pageSize.getWidth==='function' ? pageSize.getWidth() : pageSize.width;
    var pageHeight=typeof pageSize.getHeight==='function' ? pageSize.getHeight() : pageSize.height;
    var left=16, right=16, contentWidth=pageWidth-left-right, rowY=73;
    doc.setProperties({title:catalogueStoreName+' Product Catalogue',subject:'Product prices',creator:'MartPoint'});
    function drawHeader(){
      var textX=left;
      if(logoData){ try { doc.addImage(logoData,'PNG',left,12,22,22); textX=left+29; } catch(e) {} }
      doc.setTextColor(32,42,35); doc.setFont('helvetica','bold'); doc.setFontSize(21); doc.text(catalogueStoreName,textX,22);
      doc.setFont('helvetica','normal'); doc.setFontSize(11); doc.setTextColor(98,114,103); doc.text('Product Catalogue',textX,30);
      doc.setDrawColor(40,75,56); doc.setLineWidth(1.2); doc.line(left,40,pageWidth-right,40);
      doc.setFillColor(241,245,241); doc.roundedRect(left,46,contentWidth,11,2,2,'F');
      doc.setTextColor(40,58,46); doc.setFont('helvetica','bold'); doc.setFontSize(9); doc.text('Order channels:',left+4,53);
      doc.setFont('helvetica','normal'); doc.text('Walk In   •   WhatsApp   •   Website',left+30,53);
      doc.setFillColor(40,75,56); doc.rect(left,63,contentWidth,9,'F');
      doc.setTextColor(255,255,255); doc.setFont('helvetica','bold'); doc.setFontSize(9);
      var priceHeaderWidth=doc.getStringUnitWidth('Price')*9/doc.internal.scaleFactor;
      doc.text('No.',left+4,69); doc.text('Product',left+18,69); doc.text('Price',pageWidth-right-4-priceHeaderWidth,69);
      rowY=75;
    }
    function drawFooter(){
      doc.setDrawColor(220,227,221); doc.setLineWidth(.3); doc.line(left,pageHeight-18,pageWidth-right,pageHeight-18);
      doc.setFont('helvetica','normal'); doc.setFontSize(8); doc.setTextColor(98,114,103);
      var footerLines=doc.splitTextToSize(catalogueFooterText || 'Thank you for your business.',contentWidth).slice(0,2);
      footerLines.forEach(function(line,index){
        var textWidth=doc.getStringUnitWidth(line)*8/doc.internal.scaleFactor;
        doc.text(line,left+Math.max(0,(contentWidth-textWidth)/2),pageHeight-12+(index*3.5));
      });
    }
    drawHeader();
    rows.forEach(function(row,index){
      doc.setFont('helvetica','normal'); doc.setFontSize(9);
      var productLines=doc.splitTextToSize(row.name,contentWidth-67);
      var rowHeight=Math.max(8.5,productLines.length*4.2+3.5);
      if(rowY+rowHeight>pageHeight-23){ drawFooter(); doc.addPage(); drawHeader(); }
      if(index%2===1){ doc.setFillColor(248,250,248); doc.rect(left,rowY,contentWidth,rowHeight,'F'); }
      doc.setTextColor(104,118,109); doc.text(String(index+1),left+4,rowY+5.6);
      doc.setTextColor(32,42,35); productLines.forEach(function(line,lineIndex){ doc.text(line,left+18,rowY+4.6+(lineIndex*4.2)); });
      doc.setFont('helvetica','bold');
      var priceWidth=doc.getStringUnitWidth(row.price)*9/doc.internal.scaleFactor;
      doc.text(row.price,pageWidth-right-4-priceWidth,rowY+Math.max(5.6,rowHeight/2+1.2));
      doc.setDrawColor(220,227,221); doc.setLineWidth(.2); doc.line(left,rowY+rowHeight,pageWidth-right,rowY+rowHeight);
      rowY+=rowHeight;
    });
    drawFooter();
    return doc.output('blob');
  });
}
function openCataloguePdfPreview(){
  var rows = catalogueExportRows();
  if(!rows.length){ toastr['info']('There are no products to export.'); return; }
  var requestId=++cataloguePdfPreviewRequest;
  var modal=document.getElementById('pc-pdf-preview');
  var loading=document.getElementById('pc-pdf-loading');
  var frame=document.getElementById('pc-pdf-frame');
  document.getElementById('pc-pdf-preview-meta').textContent=rows.length+' products · A4 portrait · store logo and invoice footer';
  loading.classList.add('visible'); modal.hidden=false; cataloguePreviousOverflow=document.body.style.overflow; document.body.style.overflow='hidden';
  buildCataloguePdf(rows).then(function(blob){
    if(requestId!==cataloguePdfPreviewRequest || modal.hidden) return;
    cataloguePdfBlob=blob;
    if(cataloguePdfUrl) URL.revokeObjectURL(cataloguePdfUrl);
    cataloguePdfUrl=URL.createObjectURL(blob);
    frame.src=cataloguePdfUrl;
    document.getElementById('pc-pdf-download').onclick=function(){
      var link=document.createElement('a'); link.href=cataloguePdfUrl; link.download=cataloguePdfFilename(); document.body.appendChild(link); link.click(); link.remove();
    };
  }).catch(function(error){
    if(requestId!==cataloguePdfPreviewRequest) return;
    modal.hidden=true; document.body.style.overflow=cataloguePreviousOverflow;
    toastr['error'](error && error.message ? error.message : 'The A4 preview could not be prepared. Please try again.');
  }).finally(function(){ loading.classList.remove('visible'); });
}
function closeCataloguePdfPreview(){
  cataloguePdfPreviewRequest++;
  var modal=document.getElementById('pc-pdf-preview');
  modal.hidden=true; document.body.style.overflow=cataloguePreviousOverflow;
  document.getElementById('pc-pdf-frame').removeAttribute('src');
  if(cataloguePdfUrl){ URL.revokeObjectURL(cataloguePdfUrl); cataloguePdfUrl=null; }
  cataloguePdfBlob=null;
}
function exportCataloguePDF(){ openCataloguePdfPreview(); }
document.getElementById('pc-pdf-close').addEventListener('click',closeCataloguePdfPreview);
document.getElementById('pc-pdf-preview').addEventListener('click',function(event){ if(event.target===this) closeCataloguePdfPreview(); });
document.addEventListener('keydown',function(event){ if(event.key==='Escape' && !document.getElementById('pc-pdf-preview').hidden) closeCataloguePdfPreview(); });
function exportCatalogueImage(){
  var rows = catalogueExportRows();
  if(!rows.length){ toastr['info']('There are no products to export.'); return; }
  var frame = document.createElement('iframe');
  frame.setAttribute('aria-hidden','true');
  frame.style.cssText='position:fixed;left:-10000px;top:0;width:794px;height:1123px;border:0;opacity:1;pointer-events:none;z-index:2147483647;';
  document.body.appendChild(frame);
  var frameDoc = frame.contentDocument || frame.contentWindow.document;
  var captured = false;
  var capture = function(){
    if(captured) return;
    captured = true;
    var script = frameDoc.createElement('script');
    script.src = '<?= base_url('theme/plugins/tableExporter/libs/html2canvas/html2canvas.min.js'); ?>';
    script.onload = function(){
      var images=Array.prototype.slice.call(frameDoc.querySelectorAll('img'));
      Promise.all(images.map(function(image){if(image.complete)return Promise.resolve();return new Promise(function(resolve){image.onload=resolve;image.onerror=resolve;setTimeout(resolve,3000);});})).then(function(){
      return frame.contentWindow.html2canvas(frameDoc.body,{backgroundColor:'#fff',scale:2,useCORS:true,windowWidth:794,windowHeight:frameDoc.body.scrollHeight,scrollX:0,scrollY:0});
      }).then(function(canvas){
    var link=document.createElement('a'); link.download=cataloguePdfFilename().replace(/\.pdf$/,'.png'); link.href=canvas.toDataURL('image/png'); link.click();
      }).catch(function(){toastr['error']('The catalogue image could not be created. Please try again.');}).finally(function(){frame.remove();});
    };
    script.onerror = function(){frame.remove();toastr['error']('Image export is unavailable. Please refresh and try again.');};
    frameDoc.head.appendChild(script);
  };
  frame.onload = capture;
  frameDoc.open(); frameDoc.write(catalogueDocument(rows)); frameDoc.close();
}

$(document).ready(function(){ loadPriceList(); });
</script>
