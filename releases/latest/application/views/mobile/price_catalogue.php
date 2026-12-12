<!DOCTYPE html>
<html lang='en'>
<head>
  <meta charset='utf-8'>
<?php $this->load->view('comman/app_icons'); ?>
  <meta http-equiv='Cache-Control' content='no-cache, no-store, must-revalidate'>
  <meta http-equiv='Pragma' content='no-cache'>
  <meta http-equiv='Expires' content='0'>
  <meta name='viewport' content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover'>
  <title><?= $store_name ?? $SITE_TITLE ?? 'MartPoint'; ?> — Price Catalogue</title>
  <link rel='preconnect' href='https://fonts.googleapis.com'>
  <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap' rel='stylesheet'>
  <link rel='stylesheet' href='<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css'>
  <style>
    :root { --mp-primary: #0057FF; --mp-primary-dark: #0044CC; --mp-bg: #F1F5F9; --mp-surface: #FFFFFF; --mp-text: #0F172A; --mp-muted: #64748B; --mp-border: #E2E8F0; --mp-success: #10B981; --mp-danger: #EF4444; --mp-warning: #F59E0B; --mp-ink: #1E293B; --safe-bottom: env(safe-area-inset-bottom, 0px); }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: Inter, -apple-system, BlinkMacSystemFont, sans-serif; background: var(--mp-bg); color: var(--mp-text); height: 100%; overscroll-behavior: none; -webkit-tap-highlight-color: transparent; }
    #app { max-width: 430px; margin: 0 auto; background: var(--mp-surface); min-height: 100vh; position: relative; }
    .screen { padding: 12px 12px 100px; }
    .topbar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding-top: 8px; }
    .topbar .back { color: var(--mp-primary); font-size: 20px; text-decoration: none; }
    .topbar .topbar-titles { flex: 1; min-width: 0; }
    .topbar .store-name { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .topbar h1 { font-size: 20px; font-weight: 700; margin: 0; }
    .kpi-grid { display: grid; grid-template-columns: 1fr; gap: 12px; margin-bottom: 16px; }
    .kpi-card { padding: 18px 14px; border-radius: 16px; text-align: left; }
    .kpi-card.blue { background: #EFF6FF; }
    .kpi-card.orange { background: #FFFBEB; }
    .kpi-card .label { font-size: 12px; color: var(--mp-muted); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.3px; }
    .kpi-card .value { font-size: 24px; font-weight: 700; }
    .search-bar { display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 14px; padding: 10px 14px; border: 1px solid var(--mp-border); margin-bottom: 12px; }
    .search-bar i { color: var(--mp-muted); font-size: 16px; }
    .search-bar input { border: none; background: transparent; flex: 1; font-size: 16px; outline: none; min-height: 28px; color: var(--mp-text); }
    .search-bar input::placeholder { color: var(--mp-muted); }
    .catalogue-actions { display:flex; gap:8px; margin:0 0 12px; }
    .catalogue-actions button { flex:1; min-height:44px; border:1px solid var(--mp-border); border-radius:12px; background:#fff; color:var(--mp-text); font:600 14px Inter,sans-serif; }
    .catalogue-actions button.primary { background:var(--mp-primary); border-color:var(--mp-primary); color:#fff; }
    .export-options { display:none; gap:8px; margin:-4px 0 12px; }
    .export-options.open { display:flex; }
    .export-options button { flex:1; min-height:42px; border:1px solid var(--mp-border); border-radius:10px; background:#fff; color:var(--mp-text); font:600 13px Inter,sans-serif; }
    .order-channels { display:flex; align-items:center; flex-wrap:wrap; gap:7px; margin:0 0 12px; padding:12px; border:1px solid var(--mp-border); border-radius:14px; background:#fff; }
    .order-channels strong { width:100%; font-size:12px; color:var(--mp-muted); text-transform:uppercase; letter-spacing:.3px; }
    .order-channels span { padding:6px 10px; border-radius:999px; background:#EFF6FF; color:var(--mp-primary-dark); font-size:12px; font-weight:600; }
    .card { background: #fff; border-radius: 14px; padding: 12px; margin-bottom: 12px; border: 1px solid var(--mp-border); }
    .cat-item { display: flex; justify-content: space-between; align-items: flex-start; padding: 14px 0; border-bottom: 1px solid var(--mp-border); }
    .cat-item:last-child { border-bottom: none; }
    .cat-item .left { flex: 1; min-width: 0; }
    .cat-item .name { font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cat-item .meta { font-size: 12px; color: var(--mp-muted); margin-top: 3px; }
    .cat-item .right { text-align: right; flex-shrink: 0; }
    .cat-item .price { font-weight: 700; font-size: 18px; color: var(--mp-primary); }
    .cat-item .stock { font-size: 11px; color: var(--mp-muted); margin-top: 2px; }
    .catalogue-export-sheet { display:none; }
    .empty-state { text-align: center; padding: 40px 20px; color: var(--mp-muted); }
    .empty-state i { font-size: 48px; margin-bottom: 12px; display: block; color: var(--mp-border); }
    @media (min-width: 600px) { #app { max-width: 100%; margin: 0; } .screen { padding: 16px 16px 100px; } }
    @media (min-width: 1024px) { .screen { padding: 24px 48px 120px; } }
  </style>
</head>
<body>
  <div id='app'>
    <section class='screen'>
      <div class='topbar'>
        <a href='<?= base_url('mobile/more'); ?>' class='back'><i class='fa fa-chevron-left'></i></a>
        <div class='topbar-titles'>
          <div class='store-name'><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?></div>
          <h1>Price Catalogue</h1>
        </div>
      </div>

      <div class='catalogue-actions'>
        <button type='button' class='primary' id='export-toggle' aria-expanded='false'><i class='fa fa-download'></i> Export</button>
      </div>
      <div class='export-options' id='export-options' aria-label='Export options'>
        <button type='button' id='export-pdf'><i class='fa fa-file-pdf-o'></i> PDF (A4)</button>
        <button type='button' id='export-image'><i class='fa fa-picture-o'></i> Image</button>
      </div>
      <div class='order-channels'><strong>Order channels</strong><span>Walk In</span><span>WhatsApp</span><span>Website</span></div>

      <div class='kpi-grid'>
        <div class='kpi-card blue'>
          <div class='label'>Products</div>
          <div class='value'><?= number_format(count($products)); ?></div>
        </div>
      </div>

      <div class='search-bar'>
        <i class='fa fa-search'></i>
        <input type='text' id='cat-search' placeholder='Search product, code or category'>
      </div>

      <div class='card cat-list'>
        <?php if(!empty($products)): ?>
          <?php foreach($products as $item):
            $showRetailPrice = !empty($catalogue_show_retail_price);
            $price = $showRetailPrice ? (float)($item->mrp ?? 0) : (float)$item->sales_price;
            $priceLabel = $showRetailPrice && $price <= 0 ? '—' : store_number_format($price);
          ?>
            <div class='cat-item' data-name='<?= strtolower(htmlspecialchars($item->item_name, ENT_QUOTES, 'UTF-8')); ?>' data-code='<?= strtolower(htmlspecialchars($item->item_code ?? '', ENT_QUOTES, 'UTF-8')); ?>' data-category='<?= strtolower(htmlspecialchars($item->category_name ?? '', ENT_QUOTES, 'UTF-8')); ?>' data-brand='<?= strtolower(htmlspecialchars($item->brand_name ?? '', ENT_QUOTES, 'UTF-8')); ?>' data-price='<?= htmlspecialchars((string)$price, ENT_QUOTES, 'UTF-8'); ?>'>
              <div class='left'>
                <div class='name'><?= htmlspecialchars($item->item_name); ?></div>
                <div class='meta'><?= htmlspecialchars($item->item_code ?: '-'); ?> · <?= htmlspecialchars($item->category_name ?: 'No category'); ?><?= !empty($item->brand_name) ? ' · ' . htmlspecialchars($item->brand_name) : ''; ?></div>
              </div>
              <div class='right'>
                <div class='price'><?= htmlspecialchars($priceLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class='stock'><?= number_format((float)$item->stock, 0); ?> in stock</div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class='empty-state'>
            <i class='fa fa-tags'></i>
            <div>No products found.</div>
          </div>
        <?php endif; ?>
      </div>

      <?php
        $catalogueStoreId = (int)get_current_store_id();
        $catalogueStore = function_exists('get_store_details') ? get_store_details($catalogueStoreId) : null;
        $catalogueLogo = function_exists('mp_get_store_theme_setting') ? trim((string)mp_get_store_theme_setting($catalogueStoreId, 'store_logo', '')) : '';
        if($catalogueLogo === '' && !empty($catalogueStore->store_logo)) $catalogueLogo = (string)$catalogueStore->store_logo;
        $catalogueLogoUrl = $catalogueLogo !== '' ? (preg_match('#^(https?:)?//#i', $catalogueLogo) ? $catalogueLogo : base_url(ltrim($catalogueLogo, '/'))) : '';
        $catalogueFooter = function_exists('mp_get_store_receipt_setting') ? (string)mp_get_store_receipt_setting($catalogueStoreId, 'sales_invoice_footer_text', '') : '';
        if(trim($catalogueFooter) === '' && !empty($catalogueStore->sales_invoice_footer_text)) $catalogueFooter = (string)$catalogueStore->sales_invoice_footer_text;
        if(trim($catalogueFooter) === '') $catalogueFooter = 'Thank you for your business.';
      ?>
      <div class='catalogue-export-sheet' id='catalogue-export-sheet'
        data-store='<?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?>'
        data-logo='<?= htmlspecialchars($catalogueLogoUrl, ENT_QUOTES, 'UTF-8'); ?>'
        data-footer='<?= htmlspecialchars($catalogueFooter, ENT_QUOTES, 'UTF-8'); ?>'>
        <header class='export-header'>
          <?php if($catalogueLogoUrl !== ''): ?><img class='export-logo' src='<?= htmlspecialchars($catalogueLogoUrl, ENT_QUOTES, 'UTF-8'); ?>' alt='Store logo'><?php endif; ?>
          <div><h1><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?></h1><p>Product Catalogue</p></div>
        </header>
        <div class='export-channels'><strong>Order channels:</strong> Walk In <span>•</span> WhatsApp <span>•</span> Website</div>
        <table class='export-table'><thead><tr><th>No.</th><th>Product</th><th>Price</th></tr></thead><tbody>
          <?php foreach($products as $index => $item):
            $exportPrice = !empty($catalogue_show_retail_price) ? (float)($item->mrp ?? 0) : (float)$item->sales_price;
            $exportPriceLabel = !empty($catalogue_show_retail_price) && $exportPrice <= 0 ? '—' : store_number_format($exportPrice);
          ?><tr><td><?= $index + 1; ?></td><td><?= htmlspecialchars($item->item_name, ENT_QUOTES, 'UTF-8'); ?></td><td><?= htmlspecialchars($exportPriceLabel, ENT_QUOTES, 'UTF-8'); ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <footer class='export-footer'><?= nl2br(htmlspecialchars($catalogueFooter, ENT_QUOTES, 'UTF-8')); ?></footer>
      </div>
    </section>

    <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  </div>

  <script>
    var exportToggle = document.getElementById('export-toggle');
    var exportOptions = document.getElementById('export-options');
    if(exportToggle && exportOptions){
      exportToggle.addEventListener('click', function(){
        var open = exportOptions.classList.toggle('open');
        exportToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    var searchInput = document.getElementById('cat-search');
    if(searchInput){
      searchInput.addEventListener('input', function(){
        var term = this.value.toLowerCase().trim();
        document.querySelectorAll('.cat-list .cat-item').forEach(function(el){
          var name = el.dataset.name || '';
          var code = el.dataset.code || '';
          var category = el.dataset.category || '';
          var brand = el.dataset.brand || '';
          el.style.display = (name.indexOf(term) !== -1 || code.indexOf(term) !== -1 || category.indexOf(term) !== -1 || brand.indexOf(term) !== -1) ? 'flex' : 'none';
        });
      });
    }

    function catalogueExportRows(){
      return Array.prototype.slice.call(document.querySelectorAll('.cat-list .cat-item'))
        .filter(function(row){ return row.style.display !== 'none'; })
        .map(function(row){ return { name: row.querySelector('.name').textContent.trim(), price: row.querySelector('.price').textContent.trim() }; });
    }
    var cataloguePdfPromise = null;
    function loadCataloguePdf(){
      if(cataloguePdfPromise) return cataloguePdfPromise;
      cataloguePdfPromise = new Promise(function(resolve,reject){
        var script=document.createElement('script');
        script.src='<?= base_url('theme/plugins/tableExporter/libs/jsPDF/jspdf.min.js'); ?>';
        script.onload=function(){var C=window.jspdf&&window.jspdf.jsPDF?window.jspdf.jsPDF:window.jsPDF; C?resolve(C):reject(new Error('PDF library did not initialize'));};
        script.onerror=function(){reject(new Error('PDF export is unavailable. Please refresh and try again.'));};
        document.head.appendChild(script);
      }).catch(function(error){cataloguePdfPromise=null;throw error;});
      return cataloguePdfPromise;
    }
    function catalogueLogoDataUrl(url){
      if(!url) return Promise.resolve(null);
      return new Promise(function(resolve){var image=new Image();image.crossOrigin='anonymous';image.onload=function(){try{var canvas=document.createElement('canvas');canvas.width=image.naturalWidth||image.width;canvas.height=image.naturalHeight||image.height;canvas.getContext('2d').drawImage(image,0,0);resolve(canvas.toDataURL('image/png'));}catch(e){resolve(null);}};image.onerror=function(){resolve(null);};image.src=url;});
    }
    function downloadCataloguePdf(rows){
      var sheet=document.getElementById('catalogue-export-sheet');
      Promise.all([loadCataloguePdf(),catalogueLogoDataUrl(sheet.dataset.logo)]).then(function(resources){
        var C=resources[0],logo=resources[1],doc=new C('p','mm','a4');
        var page=doc.internal.pageSize,w=typeof page.getWidth==='function'?page.getWidth():page.width,h=typeof page.getHeight==='function'?page.getHeight():page.height;
        var left=16,right=16,cw=w-left-right,y=75;
        doc.setProperties({title:sheet.dataset.store+' Product Catalogue',subject:'Product prices',creator:'MartPoint'});
        function header(){
          var x=left;if(logo){try{doc.addImage(logo,'PNG',left,12,22,22);x=left+29;}catch(e){}}
          doc.setTextColor(32,42,35);doc.setFont('helvetica','bold');doc.setFontSize(21);doc.text(sheet.dataset.store,x,22);
          doc.setFont('helvetica','normal');doc.setFontSize(11);doc.setTextColor(98,114,103);doc.text('Product Catalogue',x,30);
          doc.setDrawColor(40,75,56);doc.setLineWidth(1.2);doc.line(left,40,w-right,40);
          doc.setFillColor(241,245,241);doc.roundedRect(left,46,cw,11,2,2,'F');doc.setTextColor(40,58,46);doc.setFont('helvetica','bold');doc.setFontSize(9);doc.text('Order channels:',left+4,53);doc.setFont('helvetica','normal');doc.text('Walk In   •   WhatsApp   •   Website',left+30,53);
          doc.setFillColor(40,75,56);doc.rect(left,63,cw,9,'F');doc.setTextColor(255,255,255);doc.setFont('helvetica','bold');doc.setFontSize(9);
          var pw=doc.getStringUnitWidth('Price')*9/doc.internal.scaleFactor;doc.text('No.',left+4,69);doc.text('Product',left+18,69);doc.text('Price',w-right-4-pw,69);y=75;
        }
        function footer(){
          doc.setDrawColor(220,227,221);doc.setLineWidth(.3);doc.line(left,h-18,w-right,h-18);doc.setFont('helvetica','normal');doc.setFontSize(8);doc.setTextColor(98,114,103);
          var lines=doc.splitTextToSize(sheet.dataset.footer||'Thank you for your business.',cw).slice(0,2);lines.forEach(function(line,i){var tw=doc.getStringUnitWidth(line)*8/doc.internal.scaleFactor;doc.text(line,left+Math.max(0,(cw-tw)/2),h-12+i*3.5);});
        }
        header();
        rows.forEach(function(row,index){doc.setFont('helvetica','normal');doc.setFontSize(9);var lines=doc.splitTextToSize(row.name,cw-67),rh=Math.max(8.5,lines.length*4.2+3.5);if(y+rh>h-23){footer();doc.addPage();header();}if(index%2){doc.setFillColor(248,250,248);doc.rect(left,y,cw,rh,'F');}doc.setTextColor(104,118,109);doc.text(String(index+1),left+4,y+5.6);doc.setTextColor(32,42,35);lines.forEach(function(line,i){doc.text(line,left+18,y+4.6+i*4.2);});doc.setFont('helvetica','bold');var tw=doc.getStringUnitWidth(row.price)*9/doc.internal.scaleFactor;doc.text(row.price,w-right-4-tw,y+Math.max(5.6,rh/2+1.2));doc.setDrawColor(220,227,221);doc.setLineWidth(.2);doc.line(left,y+rh,w-right,y+rh);y+=rh;});
        footer();
        var blob=doc.output('blob'),url=URL.createObjectURL(blob),link=document.createElement('a');
        link.href=url;link.download=(sheet.dataset.store.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')||'store')+'-product-catalogue-'+new Date().toISOString().slice(0,10)+'.pdf';document.body.appendChild(link);link.click();link.remove();
        setTimeout(function(){URL.revokeObjectURL(url);},60000);
      }).catch(function(error){alert(error&&error.message?error.message:'The catalogue PDF could not be created. Please try again.');});
    }
    document.getElementById('export-pdf').addEventListener('click', function(){
      exportOptions.classList.remove('open');
      exportToggle.setAttribute('aria-expanded','false');
      var rows = catalogueExportRows();
      if(!rows.length){ alert('There are no products to export.'); return; }
      downloadCataloguePdf(rows);
    });
    document.getElementById('export-image').addEventListener('click', function(){
      exportOptions.classList.remove('open');
      exportToggle.setAttribute('aria-expanded','false');
      var rows = catalogueExportRows();
      if(!rows.length){ alert('There are no products to export.'); return; }
      var sheet = document.getElementById('catalogue-export-sheet');
      var logo = sheet.dataset.logo ? '<img src="'+sheet.dataset.logo.replace(/&/g,'&amp;').replace(/"/g,'&quot;')+'" alt="" style="width:72px;height:72px;object-fit:contain">' : '';
      var escapeHtml = function(value){ return String(value).replace(/[&<>"']/g,function(ch){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];}); };
      var staging = document.createElement('div'); staging.setAttribute('aria-hidden','true'); staging.style.cssText='position:fixed;left:-10000px;top:0;width:794px;padding:56px;background:#fff;color:#202a23;font:14px Arial,sans-serif;opacity:1;pointer-events:none;z-index:2147483647;';
      staging.innerHTML='<div style="display:flex;align-items:center;gap:18px;border-bottom:3px solid #284b38;padding-bottom:18px;margin-bottom:16px">'+logo+'<div><h1 style="font-size:25px;margin:0 0 5px">'+escapeHtml(sheet.dataset.store)+'</h1><p style="margin:0;color:#627267">Product Catalogue</p></div></div><div style="padding:10px 12px;background:#f1f5f1;border-radius:8px;margin-bottom:18px;font-size:12px"><strong>Order channels:</strong> Walk In <span style="color:#718077">•</span> WhatsApp <span style="color:#718077">•</span> Website</div><table style="width:100%;border-collapse:collapse"><thead><tr style="background:#284b38;color:#fff;text-align:left"><th style="padding:12px 10px">No.</th><th style="padding:12px 10px">Product</th><th style="padding:12px 10px;text-align:right">Price</th></tr></thead><tbody>'+rows.map(function(row,index){return '<tr style="background:'+(index%2?'#f8faf8':'#fff')+'"><td style="border-bottom:1px solid #dce3dd;padding:12px 10px;color:#68766d">'+(index+1)+'</td><td style="border-bottom:1px solid #dce3dd;padding:12px 10px">'+escapeHtml(row.name)+'</td><td style="border-bottom:1px solid #dce3dd;padding:12px 10px;text-align:right;font-weight:bold">'+escapeHtml(row.price)+'</td></tr>';}).join('')+'</tbody></table><footer style="border-top:1px solid #dce3dd;margin-top:28px;padding-top:12px;text-align:center;color:#627267;font-size:11px;line-height:1.5">'+escapeHtml(sheet.dataset.footer).replace(/\n/g,'<br>')+'</footer>';
      document.body.appendChild(staging);
      var script=document.createElement('script'); script.src='<?= base_url('theme/plugins/tableExporter/libs/html2canvas/html2canvas.min.js'); ?>';
      script.onload=function(){
        var images = Array.prototype.slice.call(staging.querySelectorAll('img'));
        Promise.all(images.map(function(image){
          if(image.complete) return Promise.resolve();
          return new Promise(function(resolve){ image.onload=resolve; image.onerror=resolve; setTimeout(resolve,3000); });
        })).then(function(){
          return window.html2canvas(staging,{backgroundColor:'#fff',scale:2,useCORS:true,scrollX:0,scrollY:0,windowWidth:staging.scrollWidth,windowHeight:staging.scrollHeight});
        }).then(function(canvas){var link=document.createElement('a');link.download='product-catalogue-'+new Date().toISOString().slice(0,10)+'.png';link.href=canvas.toDataURL('image/png');link.click();}).catch(function(){alert('The catalogue image could not be created. Please try again.');}).finally(function(){staging.remove();script.remove();});
      };
      script.onerror=function(){staging.remove();alert('Image export is unavailable. Please refresh and try again.');}; document.head.appendChild(script);
    });
  </script>
  <?php $this->load->view('mobile/chat'); ?>
</body>
</html>
