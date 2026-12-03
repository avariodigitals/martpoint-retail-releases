<?php
/**
 * MartPoint — PRINT storefront closing scripts.
 *
 * Deliberately tiny. The printing designs in `themes/printing/` own their own
 * interactivity: the in-app select component (`enhanceSelects`), the
 * specification fields (`specs`), the category filters, and the quote-request
 * POST to `store/<slug>/lead`. None of that belongs here.
 *
 * `themes/shared/scripts.php` is NOT loaded on a print page. It is a 357-line
 * cart / variant / pixel-tracking bundle whose every entry point assumes retail
 * cart markup (`STORE_ID`, the cart drawer, variant picker, sticky bar) that a
 * quote-first print page does not have — loading it would throw on first call.
 *
 * What remains is the one piece of genuinely shared infrastructure a print page
 * still wants: telling the store's analytics that the page was viewed, which is
 * what the merchant's storefront report counts.
 */
?>
<script>
  window.MP_STORE_ID = <?= (int) ($store->id ?? 0); ?>;
  window.MP_THEME_KEY = <?= json_encode($theme_key ?? '', JSON_UNESCAPED_SLASHES); ?>;
</script>
<?php if (!empty($mp_track_view)): ?>
<script>
(function () {
  // Record each actual page load, including immediately after consent is granted.
  function recordVisit() {
    try {
      if (!window.MP_STORE_ID) { return; }
      var fd = new FormData();
      var trackerAllowed = !window.MP_NEED_CONSENT || !!(window.mpTrackConsent && window.mpTrackConsent.granted());
      fd.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');
      fd.append('store_id', window.MP_STORE_ID);
      fd.append('page_url', trackerAllowed ? window.location.href : (window.location.origin + window.location.pathname));
      fd.append('referrer', trackerAllowed ? document.referrer : '');
      fd.append('consent', trackerAllowed ? '1' : '0');
      var ua = navigator.userAgent || '';
      var platform = navigator.userAgentData && navigator.userAgentData.platform || navigator.platform || '';
      var deviceType = 'desktop';
      if ((navigator.userAgentData && navigator.userAgentData.mobile) || /iPhone|iPod|Android.*Mobile|Windows Phone|Mobile/i.test(ua)) deviceType = 'mobile';
      else if (/iPad|Tablet/i.test(ua) || (/Mac/i.test(platform) && navigator.maxTouchPoints > 1) || (/Android/i.test(ua) && !/Mobile/i.test(ua))) deviceType = 'tablet';
      fd.append('device_type', deviceType);
      var st = trackerAllowed ? (new URLSearchParams(window.location.search).get('search') || '') : '';
      if (st) { fd.append('search_term', st); }
      fetch('<?= base_url('online_store/track_visit'); ?>', { method: 'POST', body: fd, keepalive: true }).catch(function () {});
    } catch (e) {}
  }
  recordVisit();
})();
</script>
<?php endif; ?>
