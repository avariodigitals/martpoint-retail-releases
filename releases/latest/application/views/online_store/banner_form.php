<?php $this->load->view('admin/desktop/_styles'); ?>
<?php $CI =& get_instance(); ?>
<style>
.os-form-grid{display:grid!important;grid-template-columns:1fr 1fr!important;gap:18px 24px!important}
.os-form-grid .full{grid-column:1/-1!important}
.os-form-grid .mp-form-group{display:flex!important;flex-direction:column!important;gap:6px!important}
.os-form-grid .mp-form-group>label{font-size:13px!important;font-weight:600!important;color:var(--mp-ink)!important;margin:0!important}
.os-form-narrow{max-width:760px!important}
.os-image-preview{margin-top:8px;border-radius:10px;overflow:hidden;border:1px solid var(--mp-border);max-width:240px}
.os-image-preview img{display:block;width:100%;height:auto}
</style>

<div class="mp-page-head">
  <div>
    <h2><?= htmlspecialchars($page_title); ?></h2>
    <div class="mp-page-sub"><a href="<?= base_url('online_store/banners'); ?>"><i class="fa fa-arrow-left"></i> Back to Banners</a></div>
  </div>
</div>

<form id="banner-form" method="post" enctype="multipart/form-data" onsubmit="return false;" class="os-form-narrow">
  <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
  <input type="hidden" name="banner_id" value="<?= $banner ? (int)$banner->id : ''; ?>">

  <div class="mp-card-form">
    <div class="mp-card-head"><h3>Banner Details</h3></div>
    <div class="mp-card-body">
      <div class="os-form-grid">
        <div class="mp-form-group full"><label for="banner_type">Banner Type</label>
          <select class="mp-form-control" name="banner_type" id="banner_type">
            <option value="hero" <?= ($banner->banner_type ?? 'hero') == 'hero' ? 'selected' : ''; ?>>Homepage Hero</option>
            <option value="promo" <?= ($banner->banner_type ?? '') == 'promo' ? 'selected' : ''; ?>>Promotional</option>
          </select>
          <p class="mp-form-hint">For Market Fresh, Lumière and Skinora, the first active Hero banner controls the desktop and mobile hero images, title, subtitle and button. Blank titles and subtitles use the store headline and subheadline as fallback. Skinora’s first and second active Promotional banners control its left and right editorial cards. Each image can be up to 5 MB.</p>
        </div>
        <div class="mp-form-group full"><label for="banner_title">Banner Title</label><input type="text" class="mp-form-control" name="banner_title" id="banner_title" value="<?= htmlspecialchars($banner->banner_title ?? ''); ?>"></div>
        <div class="mp-form-group full"><label for="banner_subtitle">Banner Subtitle</label><input type="text" class="mp-form-control" name="banner_subtitle" id="banner_subtitle" value="<?= htmlspecialchars($banner->banner_subtitle ?? ''); ?>"></div>
        <div class="mp-form-group"><label for="button_text">Button Text</label><input type="text" class="mp-form-control" name="button_text" id="button_text" value="<?= htmlspecialchars($banner->button_text ?? ''); ?>"></div>
        <div class="mp-form-group"><label for="button_url">Button URL</label><input type="text" class="mp-form-control" name="button_url" id="button_url" value="<?= htmlspecialchars($banner->button_url ?? ''); ?>"></div>
        <div class="mp-form-group"><label for="display_order">Display Order</label><input type="number" class="mp-form-control" name="display_order" id="display_order" value="<?= (int)($banner->display_order ?? 0); ?>"></div>
        <div class="mp-form-group"><label for="status">Active</label><label class="os-check-inline" style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--mp-ink);margin:0;padding:10px 14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface);"><input type="checkbox" name="status" value="1" <?= (!isset($banner) || $banner->status) ? 'checked' : ''; ?>> Yes, display this banner</label></div>
        <div class="mp-form-group"><label for="start_date">Start Date</label><input type="date" class="mp-form-control" name="start_date" id="start_date" value="<?= htmlspecialchars($banner->start_date ?? ''); ?>"></div>
        <div class="mp-form-group"><label for="end_date">End Date</label><input type="date" class="mp-form-control" name="end_date" id="end_date" value="<?= htmlspecialchars($banner->end_date ?? ''); ?>"></div>
        <div class="mp-form-group full"><label for="desktop_image">Desktop Image</label><input type="file" name="desktop_image" id="desktop_image" accept="image/*" class="mp-form-control" style="padding:8px!important;">
          <input type="hidden" name="desktop_image_reuse" id="desktop_image_reuse"><button type="button" class="mp-qa-btn os-banner-media-open" data-field="desktop_image_reuse">Choose existing image</button>
          <?php if($banner && !empty($banner->desktop_image) && file_exists($banner->desktop_image)): ?><div class="os-image-preview"><img src="<?= base_url($banner->desktop_image); ?>" alt="Desktop preview"></div><?php endif; ?>
        </div>
        <div class="mp-form-group full"><label for="mobile_image">Mobile Image</label><input type="file" name="mobile_image" id="mobile_image" accept="image/*" class="mp-form-control" style="padding:8px!important;">
          <input type="hidden" name="mobile_image_reuse" id="mobile_image_reuse"><button type="button" class="mp-qa-btn os-banner-media-open" data-field="mobile_image_reuse">Choose existing image</button>
          <?php if($banner && !empty($banner->mobile_image) && file_exists($banner->mobile_image)): ?><div class="os-image-preview"><img src="<?= base_url($banner->mobile_image); ?>" alt="Mobile preview"></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="mp-form-actions" style="margin-top:20px;">
    <button type="button" class="mp-btn-primary" onclick="saveBanner()"><i class="fa fa-check"></i> Save Banner</button>
    <a href="<?= base_url('online_store/banners'); ?>" class="mp-btn-secondary"><i class="fa fa-arrow-left"></i> Back</a>
  </div>
</form>

<script>
toastr.options = { positionClass: 'toast-top-center', closeButton: true, progressBar: true, timeOut: 3000 };
function saveBanner(){
  const btn = document.querySelector('#banner-form .mp-btn-primary');
  btn.disabled = true; btn.textContent = 'Saving...';
  const fd = new FormData(document.getElementById('banner-form'));
  fetch('<?= base_url('online_store/save_banner'); ?>', {method:'POST', body:fd})
  .then(async r=>{
    const body = await r.text();
    try { return JSON.parse(body); }
    catch(e) { throw new Error(r.status === 403 ? 'Session expired. Refresh the page and try again.' : 'Banner save failed (HTTP ' + r.status + ').'); }
  }).then(res=>{
    if(res.status==='success'){ toastr.success(res.message); location.href='<?= base_url('online_store/banners'); ?>'; }
    else { toastr.error(res.message || 'Failed to save'); btn.disabled = false; btn.innerHTML = '<i class="fa fa-check"></i> Save Banner'; }
  }).catch(err=>{ toastr.error(err.message || 'Error saving banner'); btn.disabled = false; btn.innerHTML = '<i class="fa fa-check"></i> Save Banner'; });
}
</script>
<div id="os-banner-media" class="os-banner-media" hidden><div class="os-banner-media-shade" data-banner-media-close></div><section role="dialog" aria-modal="true" aria-label="Choose a store image"><button type="button" data-banner-media-close style="float:right">×</button><h2>Choose a store image</h2><div class="os-banner-media-grid"></div><p class="os-banner-media-status" role="status"></p></section></div>
<style>.os-banner-media[hidden]{display:none}.os-banner-media{position:fixed;inset:0;z-index:10050;display:grid;place-items:center;padding:14px}.os-banner-media-shade{position:absolute;inset:0;background:#10182899}.os-banner-media section{position:relative;background:#fff;padding:22px;border-radius:14px;width:min(850px,100%);max-height:85vh;overflow:auto}.os-banner-media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:12px}.os-banner-media-choice{border:1px solid #ddd;background:#fff;border-radius:8px;padding:8px;text-align:left;cursor:pointer}.os-banner-media-choice img{width:100%;height:110px;object-fit:cover}.os-banner-media-choice span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:11px}</style>
<script>(function(){var modal=document.getElementById('os-banner-media'),grid=modal.querySelector('.os-banner-media-grid'),status=modal.querySelector('.os-banner-media-status'),target=null,loaded=false;document.querySelectorAll('.os-banner-media-open').forEach(function(button){button.addEventListener('click',function(){target=button.dataset.field;modal.hidden=false;if(loaded)return;status.textContent='Loading images…';fetch(<?= json_encode(base_url('online_store/theme_media_library')); ?>).then(function(r){return r.json();}).then(function(data){loaded=true;(data.images||[]).forEach(function(image){var choice=document.createElement('button');choice.type='button';choice.className='os-banner-media-choice';var img=document.createElement('img');img.src=image.url;img.alt=image.label;var label=document.createElement('span');label.textContent=image.label;choice.appendChild(img);choice.appendChild(label);choice.addEventListener('click',function(){document.getElementById(target).value=image.path;var file=document.getElementById(target.replace('_reuse',''));if(file)file.value='';modal.hidden=true;});grid.appendChild(choice);});status.textContent=data.images&&data.images.length?'':'No uploaded store images found yet.';}).catch(function(){status.textContent='Could not load store images.';});});});modal.querySelectorAll('[data-banner-media-close]').forEach(function(button){button.addEventListener('click',function(){modal.hidden=true;});});})();</script>
<script>$(".online_store-banners-active-li").addClass("active").closest(".mp-nav-group").addClass("open");</script>
