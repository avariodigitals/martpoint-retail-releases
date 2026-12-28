/* MartPoint Retail PWA Service Worker */
const CACHE_NAME = 'martpoint-v37';
const OFFLINE_PAGE = '/offline.html';

/* Core shell pages.
 *
 * /login and / are deliberately NOT here. Caching a login page is how a user
 * gets served stale HTML from a previous session — and worse, an authenticated
 * user can be handed a cached logged-out page. They are also not worth
 * pre-caching: someone signing in is by definition online.
 *
 * A page only belongs here if serving it from cache on a dead connection is
 * genuinely better than an honest error. The live app shell (/dashboard, /pos)
 * qualifies. A sign-in form does not. */
const SHELL_PAGES = [
  '/dashboard',
  '/pos',
  OFFLINE_PAGE
];

/* Static theme assets — safe to cache aggressively */
const STATIC_ASSETS = [
  /* Bootstrap & core CSS */
  '/theme/bootstrap/css/bootstrap.min.css',
  '/theme/bootstrap/js/bootstrap.min.js',
  /* Fonts */
  '/theme/css/font-awesome-4.7.0/css/font-awesome.min.css',
  '/theme/css/ionicons-2.0.1/css/ionicons.min.css',
  /* AdminLTE */
  '/theme/dist/css/AdminLTE.min.css',
  '/theme/dist/css/newcustom.css',
  '/theme/dist/css/custom.css',
  '/theme/dist/css/martpoint-reskin.css',
  '/theme/dist/css/skins/_all-skins.min.css',
  /* jQuery */
  '/theme/plugins/jQuery/jquery-2.2.3.min.js',
  /* Select2 */
  '/theme/plugins/select2/select2.min.css',
  '/theme/plugins/select2/select2.full.min.js',
  /* iCheck */
  '/theme/plugins/iCheck/square/blue.css',
  '/theme/plugins/iCheck/square/orange.css',
  '/theme/plugins/iCheck/icheck.min.js',
  /* Toastr */
  '/theme/toastr/toastr.css',
  /* Daterangepicker */
  '/theme/plugins/daterangepicker/daterangepicker.css',
  /* Datepicker */
  '/theme/plugins/datepicker/datepicker3.css',
  /* Autocomplete */
  '/theme/plugins/autocomplete/autocomplete.css',
  /* Pace */
  '/theme/plugins/pace/pace.min.css',
  /* Slimscroll */
  '/theme/plugins/slimScroll/jquery.slimscroll.min.js',
  /* FastClick */
  '/theme/plugins/fastclick/fastclick.js',
  /* Shortcuts */
  '/theme/plugins/shortcuts/shortcuts.js',
  /* Assist */
  '/theme/css/assist.css',
  /* POS */
  '/theme/css/pos.css',
  /* App JS */
  '/theme/dist/js/bootstrap3-typeahead.min.js',
  '/theme/js/fullscreen.js',
  '/theme/js/modals.js',
  '/theme/js/modals/modal_item.js',
  '/theme/js/ajaxselect/customer_select_ajax.js',
  '/theme/js/coupons/coupon.js',
  '/theme/js/coupons/generate.js',
  '/theme/js/mp-offline-db.js',
  '/theme/js/customer_pricing.js',
  '/theme/js/pos.js',
  '/theme/js/approval-modal.js'
];

const ALL_CACHED = SHELL_PAGES.concat(STATIC_ASSETS);

/* ─── INSTALL ─── */
self.addEventListener('install', function(event) {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      // One missing file must not leave the whole till uncached: addAll()
      // is all-or-nothing, so cache each entry on its own.
      return Promise.all(ALL_CACHED.map(function(url) {
        return cache.add(url).catch(function(err) {
          console.warn('[SW] Precache skipped ' + url + ':', err);
        });
      }));
    })
  );
});

/* ─── ACTIVATE ─── */
self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(keys) {
      return Promise.all(
        keys.filter(function(key) { return key !== CACHE_NAME; })
            .map(function(key) { return caches.delete(key); })
      );
    })
  );
  self.clients.claim();
});

/* ─── HELPERS ─── */
function isApiOrAjax(req) {
  // Skip API / AJAX calls — always go to network
  if (req.url.includes('/api/')) return true;
  if (req.headers.get('X-Requested-With') === 'XMLHttpRequest') return true;
  // Skip POST / PUT / DELETE entirely
  if (req.method !== 'GET') return true;
  // Skip CodeIgniter controller AJAX endpoints (GET requests to PHP methods)
  // These are dynamic and should never be cached
  var urlPath = new URL(req.url).pathname;
  // Match patterns like /items/get_json_items_details, /sales/search_item, etc.
  if (urlPath.match(/\/(items|sales|purchase|category|brand|customers|suppliers|pos|quotation|reports|warehouse|tax|units|payment_types|accounts|expense|stock_adjustment|stock_transfer|services|users|roles|dashboard|mobile)\/[a-z_]+/)) return true;
  return false;
}

function isNavigationRequest(req) {
  return req.mode === 'navigate';
}

function isStaticAsset(req) {
  // Pages load assets with a version suffix (mp-offline-db.js?v=6). Match on
  // the path alone, or the till's offline scripts are never served from cache.
  var path = new URL(req.url).pathname;
  return STATIC_ASSETS.some(function(asset) {
    return path === asset || path.endsWith(asset);
  });
}

/* ─── FETCH ─── */
self.addEventListener('fetch', function(event) {
  // Disposable installations own their sessions and browser storage.
  if (self.location.hostname === 'demo.martpoint.com.ng' && new URL(event.request.url).pathname.indexOf('/demo-runs/') === 0) return;
  var req = event.request;

  // Pass through external requests
  if (!req.url.startsWith(self.location.origin)) {
    return;
  }

  // Pass through API/AJAX/non-GET
  if (isApiOrAjax(req)) {
    return;
  }

  // Navigation requests (page loads) — only handle core shell pages
  // so dynamic CRUD pages (customer_coupon, discount_coupon, etc.)
  // are always fetched fresh and never become stale.
  if (isNavigationRequest(req)) {
    var urlPath = new URL(req.url).pathname;
    var isShell = SHELL_PAGES.some(function(page) { return urlPath === page; });
    if (!isShell) {
      // Let the browser fetch dynamic pages directly from the network.
      // Importantly: no catch, no offline page. If the request fails the user
      // sees the real browser error, not a service-worker page pretending the
      // whole app is down.
      return;
    }
    event.respondWith(
      fetch(req).then(function(response) {
        // Only cache valid shell page responses
        if (response && response.status === 200 && response.type === 'basic') {
          var clone = response.clone();
          caches.open(CACHE_NAME).then(function(cache) {
            cache.put(req, clone).catch(function(){});
          });
        }
        return response;
      }).catch(function(err) {
        return caches.match(req, { ignoreSearch: true }).then(function(cached) {
          if (cached) return cached;
          return caches.match(OFFLINE_PAGE);
        }).then(function(response) {
          if (response) return response;
          // Last resort. This page used to claim "MartPoint is currently
          // offline", which was often false — a single failed fetch, a
          // restarting server, or a 500 all produced it, and the user was told
          // the product was down. It now says what actually happened and
          // offers the one action that helps.
          return new Response(
            '<!DOCTYPE html><html><head><meta charset="utf-8">'
            + '<meta name="viewport" content="width=device-width,initial-scale=1">'
            + '<title>Could not load</title>'
            + '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;'
            + 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;'
            + 'background:#F5F5F4;color:#1C1917;text-align:center;padding:24px}'
            + 'h1{font-size:20px;margin:0 0 8px}p{color:#57534E;font-size:14px;margin:0 0 18px;line-height:1.6}'
            + 'button{background:#0057FF;color:#fff;border:0;border-radius:8px;padding:10px 18px;'
            + 'font-size:14px;font-weight:600;cursor:pointer}</style></head><body><div>'
            + '<h1>This page could not load</h1>'
            + '<p>The server did not respond. Check your connection, then try again.</p>'
            + '<button onclick="location.reload()">Try again</button>'
            + '</div></body></html>',
            { status: 503, statusText: 'Unavailable', headers: { 'Content-Type': 'text/html; charset=utf-8' } }
          );
        });
      })
    );
    return;
  }

  // Static assets — cache-first for performance
  if (isStaticAsset(req)) {
    event.respondWith(
      caches.match(req, { ignoreSearch: true }).then(function(cached) {
        if (cached) {
          // Background refresh
          fetch(req).then(function(response) {
            if (response && response.status === 200) {
              caches.open(CACHE_NAME).then(function(cache) {
                cache.put(req, response);
              });
            }
          }).catch(function(){});
          return cached;
        }
        return fetch(req).then(function(response) {
          if (response && response.status === 200) {
            var clone = response.clone();
            caches.open(CACHE_NAME).then(function(cache) {
              cache.put(req, clone);
            });
          }
          return response;
        });
      })
    );
    return;
  }

  // Everything else — pass through directly to the network.
  // Do not return synthetic 503s for resources we don't explicitly cache.
  return;
});
