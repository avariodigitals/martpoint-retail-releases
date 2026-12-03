<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$mpHasTracking = preg_match('/^G-[A-Z0-9]{6,20}$/i', trim((string)($settings->google_analytics_id ?? '')));
if((int)($settings->require_tracking_consent ?? 1) === 1 && $mpHasTracking):
?>
<div id="mp-consent-bar" style="display:none;position:fixed;inset:auto 0 0;z-index:1100;background:#17244f;color:#fff;padding:14px 18px;font:14px/1.5 Arial,sans-serif;box-shadow:0 -8px 28px rgba(0,0,0,.18);">
  <div style="max-width:1480px;margin:auto;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
    <span>MartPoint counts basic store page loads without saving a visitor ID or IP address. Allow Google Analytics and advertising measurement tags?</span>
    <span style="display:flex;gap:8px"><button type="button" onclick="mpTrackConsent.decline()" style="background:transparent;color:#fff;border:1px solid #8190bd;padding:8px 14px;border-radius:8px;cursor:pointer">No thanks</button><button type="button" onclick="mpTrackConsent.grant()" style="background:#fff;color:#17244f;border:0;padding:8px 14px;border-radius:8px;font-weight:700;cursor:pointer">Allow analytics</button></span>
  </div>
</div>
<script>(function(){try{if(localStorage.getItem(<?= json_encode('mp_track_consent_' . (int)($settings->store_id ?? 0)); ?>)===null){document.getElementById('mp-consent-bar').style.display='block';}}catch(e){document.getElementById('mp-consent-bar').style.display='block';}})();</script>
<?php endif; ?>
