<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$mpTrackingGaId = trim((string)($settings->google_analytics_id ?? ''));
$mpTrackingGaId = preg_match('/^G-[A-Z0-9]{6,20}$/i', $mpTrackingGaId) ? strtoupper($mpTrackingGaId) : '';
$mpTrackingNeedConsent = ((int)($settings->require_tracking_consent ?? 1) === 1);
$mpTrackingConsentKey = 'mp_track_consent_' . (int)($settings->store_id ?? 0);
?>
<script>
(function(){
  var KEY=<?= json_encode($mpTrackingConsentKey); ?>, GA=<?= json_encode($mpTrackingGaId); ?>, required=<?= $mpTrackingNeedConsent ? 'true' : 'false'; ?>, loaded=false;
  window.MP_NEED_CONSENT=required;
  window.mpLoadTrackers=function(){
    if(loaded)return;loaded=true;
    if(!GA)return;
    window.dataLayer=window.dataLayer||[];
    window.gtag=window.gtag||function(){dataLayer.push(arguments);};
    gtag('js',new Date());gtag('config',GA);
    var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(GA);document.head.appendChild(s);
  };
  window.mpTrackConsent={
    granted:function(){try{return localStorage.getItem(KEY)==='yes';}catch(e){return false;}},
    grant:function(){try{localStorage.setItem(KEY,'yes');}catch(e){}window.mpLoadTrackers();var b=document.getElementById('mp-consent-bar');if(b)b.remove();},
    decline:function(){try{localStorage.setItem(KEY,'no');}catch(e){}var b=document.getElementById('mp-consent-bar');if(b)b.remove();},
    withdraw:function(){try{localStorage.setItem(KEY,'no');}catch(e){}try{if(window.gtag)gtag('consent','update',{analytics_storage:'denied',ad_storage:'denied'});}catch(e){}var b=document.getElementById('mp-consent-bar');if(b)b.remove();},
    showBar:function(){var b=document.getElementById('mp-consent-bar');if(b)b.style.display='block';}
  };
  if(!required||window.mpTrackConsent.granted())window.mpLoadTrackers();
})();
</script>
