/**
 * MartPoint Offline IndexedDB
 * Caches item search results and item details for offline POS use
 */
var MPOfflineDB = (function() {
  'use strict';

  var DB_NAME = 'MartPointOffline';
  var DB_VERSION = 6;
  var db = null;

  function openDatabase() {
    return new Promise(function(resolve, reject) {
      if (db) { resolve(db); return; }
      var request = indexedDB.open(DB_NAME, DB_VERSION);
      request.onerror = function() { reject(request.error); };
      request.onsuccess = function() {
        db = request.result;
        // Another tab upgrading the schema must not be blocked by this one.
        db.onversionchange = function() { try { db.close(); } catch (e) {} db = null; };
        resolve(db);
      };
      request.onupgradeneeded = function(event) {
        var database = event.target.result;
        // Items store: caches autocomplete results
        if (!database.objectStoreNames.contains('items')) {
          var itemStore = database.createObjectStore('items', { keyPath: 'id' });
          itemStore.createIndex('name', 'value', { unique: false });
          itemStore.createIndex('item_code', 'item_code', { unique: false });
          itemStore.createIndex('barcode', 'barcode', { unique: false });
        }
        // Item details store: caches full item details from pos/get_item_details
        if (!database.objectStoreNames.contains('itemDetails')) {
          var detailStore = database.createObjectStore('itemDetails', { keyPath: 'id' });
          detailStore.createIndex('timestamp', 'timestamp', { unique: false });
        }
        // Customers store: caches customer search results
        if (!database.objectStoreNames.contains('customers')) {
          var custStore = database.createObjectStore('customers', { keyPath: 'id' });
          custStore.createIndex('name', 'text', { unique: false });
          custStore.createIndex('mobile', 'mobile', { unique: false });
        }
        // Suppliers store: caches suppliers for offline PO
        if (!database.objectStoreNames.contains('suppliers')) {
          var supStore = database.createObjectStore('suppliers', { keyPath: 'id' });
          supStore.createIndex('name', 'supplier_name', { unique: false });
        }
        // Sales queue: stores completed sales for background sync
        if (!database.objectStoreNames.contains('salesQueue')) {
          var queueStore = database.createObjectStore('salesQueue', { keyPath: 'queueId', autoIncrement: true });
          queueStore.createIndex('timestamp', 'timestamp', { unique: false });
          queueStore.createIndex('status', 'status', { unique: false });
        }
        // Purchase queue: stores purchase orders for background sync
        if (!database.objectStoreNames.contains('purchaseQueue')) {
          var pqStore = database.createObjectStore('purchaseQueue', { keyPath: 'queueId', autoIncrement: true });
          pqStore.createIndex('timestamp', 'timestamp', { unique: false });
          pqStore.createIndex('status', 'status', { unique: false });
        }
        // Hold invoices: stored locally when offline
        if (!database.objectStoreNames.contains('holdInvoices')) {
          var holdStore = database.createObjectStore('holdInvoices', { keyPath: 'holdId', autoIncrement: true });
          holdStore.createIndex('reference_id', 'reference_id', { unique: false });
          holdStore.createIndex('timestamp', 'timestamp', { unique: false });
        }
        // POS products: full desktop-till product records, keyed per
        // store + outlet so a shared device never mixes catalogues.
        if (!database.objectStoreNames.contains('posProducts')) {
          var posStore = database.createObjectStore('posProducts', { keyPath: 'key' });
          posStore.createIndex('scope', 'scope', { unique: false });
        }
        // Metadata store
        if (!database.objectStoreNames.contains('meta')) {
          database.createObjectStore('meta', { keyPath: 'key' });
        }
      };
    });
  }

  /* ─── ITEMS (autocomplete cache) ─── */
  function saveItems(items) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('items', 'readwrite');
        var store = tx.objectStore('items');
        var count = 0;
        items.forEach(function(item) {
          // Normalize barcode to string for index
          if (!item.barcode) item.barcode = '';
          if (!item.batch_lot) item.batch_lot = '';
          if (!item.barcode_price) item.barcode_price = '';
          if (!item.barcode_mrp) item.barcode_mrp = '';
          if (!item.barcode_pprice) item.barcode_pprice = '';
          var req = store.put(item);
          req.onsuccess = function() {
            count++;
            if (count === items.length) resolve(count);
          };
          req.onerror = function() { /* ignore single-item failures */ };
        });
        if (items.length === 0) resolve(0);
        tx.onerror = function() { reject(tx.error); };
      });
    });
  }

  function searchItems(term, limit) {
    limit = limit || 20;
    term = (term || '').toLowerCase().trim();
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('items', 'readonly');
        var store = tx.objectStore('items');
        var results = [];
        var cursor = store.openCursor();
        cursor.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) { resolve(results.slice(0, limit)); return; }
          var item = cur.value;
          if (term === '' ||
              (item.value && item.value.toLowerCase().indexOf(term) !== -1) ||
              (item.item_code && item.item_code.toLowerCase().indexOf(term) !== -1) ||
              (item.barcode && item.barcode.toLowerCase().indexOf(term) !== -1)) {
            results.push(item);
          }
          cur.continue();
        };
        cursor.onerror = function() { resolve(results.slice(0, limit)); };
      });
    });
  }

  function getItemById(id) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('items', 'readonly');
        var store = tx.objectStore('items');
        var req = store.get(id);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  /* ─── POS PRODUCTS (desktop till catalogue) ─── */
  function posProductSearchText(p) {
    var parts = [p.name, p.sku, p.item_code, p.brand, p.variant_name, p.part_no, p.oem_ref, p.xref, p.category];
    (p.selling_units || []).forEach(function(u) { if (u && u.barcode) parts.push(u.barcode); });
    (p.batch_candidates || []).forEach(function(b) { if (b && b.barcode) parts.push(b.barcode); });
    (p.barcodes || []).forEach(function(b) { if (b) parts.push(typeof b === 'string' ? b : b.barcode); });
    return parts.filter(Boolean).join(' \u0001 ').toLowerCase();
  }

  function savePosProducts(scope, products) {
    products = products || [];
    if (!products.length) return Promise.resolve(0);
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('posProducts', 'readwrite');
        var store = tx.objectStore('posProducts');
        var now = Date.now();
        products.forEach(function(p) {
          if (!p || p.id === undefined || p.id === null) return;
          store.put({
            key: scope + ':' + p.id,
            scope: scope,
            id: Number(p.id),
            name: String(p.name || ''),
            category: String(p.category || 'Uncategorized'),
            search: posProductSearchText(p),
            product: p,
            savedAt: now
          });
        });
        tx.oncomplete = function() { resolve(products.length); };
        tx.onerror = function() { reject(tx.error); };
      });
    });
  }

  /* Search the cached catalogue the way the till's server search does:
   * name, SKU, code, brand, variant, part numbers and barcodes. An exact
   * code/barcode hit is returned first so scanning keeps working. */
  function searchPosProducts(scope, query, category, offset, limit) {
    query = String(query || '').toLowerCase().trim();
    category = category || 'All';
    offset = Math.max(0, Number(offset) || 0);
    limit = Math.max(1, Number(limit) || 40);
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('posProducts', 'readonly');
        var req = tx.objectStore('posProducts').index('scope').openCursor(IDBKeyRange.only(scope));
        var exact = [];
        var matches = [];
        req.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) {
            var sortByName = function(a, b) { return a.name.localeCompare(b.name) || (a.id - b.id); };
            exact.sort(sortByName); matches.sort(sortByName);
            var all = exact.concat(matches);
            resolve({
              products: all.slice(offset, offset + limit).map(function(r) { return r.product; }),
              has_more: all.length > offset + limit,
              total: all.length
            });
            return;
          }
          var row = cur.value;
          if (category === 'All' || row.category === category) {
            if (!query) {
              matches.push(row);
            } else if (row.search.indexOf(query) !== -1) {
              var tokens = row.search.split(' \u0001 ');
              if (tokens.indexOf(query) !== -1) exact.push(row); else matches.push(row);
            }
          }
          cur.continue();
        };
        req.onerror = function() { resolve({ products: [], has_more: false, total: 0 }); };
      });
    });
  }

  /* Drop products not refreshed by the latest full download (deleted or
   * disabled on the server since). */
  function prunePosProducts(scope, olderThan) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('posProducts', 'readwrite');
        var req = tx.objectStore('posProducts').index('scope').openCursor(IDBKeyRange.only(scope));
        var removed = 0;
        req.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) return;
          if ((cur.value.savedAt || 0) < olderThan) { cur.delete(); removed++; }
          cur.continue();
        };
        tx.oncomplete = function() { resolve(removed); };
        tx.onerror = function() { reject(tx.error); };
      });
    });
  }

  function countPosProducts(scope) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('posProducts', 'readonly');
        var req = tx.objectStore('posProducts').index('scope').count(IDBKeyRange.only(scope));
        req.onsuccess = function() { resolve(req.result || 0); };
        req.onerror = function() { resolve(0); };
      });
    });
  }

  /* ─── ITEM DETAILS (full data cache) ─── */
  function saveItemDetails(item) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('itemDetails', 'readwrite');
        var store = tx.objectStore('itemDetails');
        item.timestamp = Date.now();
        var req = store.put(item);
        req.onsuccess = function() { resolve(); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function getItemDetails(id) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('itemDetails', 'readonly');
        var store = tx.objectStore('itemDetails');
        var req = store.get(id);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  /* ─── CUSTOMERS ─── */
  function saveCustomers(customers) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('customers', 'readwrite');
        var store = tx.objectStore('customers');
        var count = 0;
        customers.forEach(function(cust) {
          if (!cust.mobile) cust.mobile = '';
          if (!cust.previous_due) cust.previous_due = '0';
          if (!cust.tot_advance) cust.tot_advance = '0';
          if (typeof cust.delete_bit === 'undefined') cust.delete_bit = 0;
          var req = store.put(cust);
          req.onsuccess = function() {
            count++;
            if (count === customers.length) resolve(count);
          };
          req.onerror = function() { /* ignore single-item failures */ };
        });
        if (customers.length === 0) resolve(0);
        tx.onerror = function() { reject(tx.error); };
      });
    });
  }

  function searchCustomers(term, limit) {
    limit = limit || 20;
    term = (term || '').toLowerCase().trim();
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('customers', 'readonly');
        var store = tx.objectStore('customers');
        var results = [];
        var cursor = store.openCursor();
        cursor.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) { resolve(results.slice(0, limit)); return; }
          var cust = cur.value;
          if (term === '' ||
              (cust.text && cust.text.toLowerCase().indexOf(term) !== -1) ||
              (cust.mobile && cust.mobile.toLowerCase().indexOf(term) !== -1)) {
            results.push(cust);
          }
          cur.continue();
        };
        cursor.onerror = function() { resolve(results.slice(0, limit)); };
      });
    });
  }

  function getCustomerById(id) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('customers', 'readonly');
        var store = tx.objectStore('customers');
        var req = store.get(id);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  /* ─── SALES QUEUE ─── */
  function queueSale(saleData) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('salesQueue', 'readwrite');
        var store = tx.objectStore('salesQueue');
        saleData.timestamp = saleData.timestamp || Date.now();
        saleData.idempotencyKey = saleData.idempotencyKey || ('offline:' + Date.now() + ':' + Math.random().toString(36).slice(2));
        saleData.status = 'pending';
        var req = store.add(saleData);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function updateSaleStatus(queueId, status, errorMessage) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('salesQueue', 'readwrite');
        var store = tx.objectStore('salesQueue');
        var req = store.get(queueId);
        req.onsuccess = function() {
          if (!req.result) { resolve(false); return; }
          req.result.status = status;
          req.result.lastAttemptAt = Date.now();
          req.result.lastError = errorMessage || '';
          var put = store.put(req.result);
          put.onsuccess = function() { resolve(true); };
          put.onerror = function() { reject(put.error); };
        };
        req.onerror = function() { reject(req.error); };
        tx.onerror = function() { reject(tx.error); };
      });
    });
  }

  function getPendingSales() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('salesQueue', 'readwrite');
        var store = tx.objectStore('salesQueue');
        var results = [];
        var req = store.openCursor();
        req.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) { resolve(results); return; }
          // A browser restart can interrupt a request after it was marked
          // syncing. Recover that row so it can be retried with the same
          // idempotency key instead of becoming invisible forever.
          if (cur.value.status === 'syncing') {
            cur.value.status = 'failed';
            cur.value.lastError = cur.value.lastError || 'Recovered after interrupted sync';
            cur.value.lastAttemptAt = Date.now();
            store.put(cur.value);
          }
          if (cur.value.status === 'pending' || cur.value.status === 'failed') results.push(cur.value);
          cur.continue();
        };
        req.onerror = function() { resolve(results); };
      });
    });
  }

  function removeQueuedSale(queueId) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('salesQueue', 'readwrite');
        var store = tx.objectStore('salesQueue');
        var req = store.delete(queueId);
        req.onsuccess = function() { resolve(); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function countPendingSales() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('salesQueue', 'readonly');
        var store = tx.objectStore('salesQueue');
        var req = store.openCursor();
        var count = 0;
        req.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) { resolve(count); return; }
          if (cur.value.status === 'pending' || cur.value.status === 'failed') count++;
          cur.continue();
        };
        req.onerror = function() { resolve(0); };
      });
    });
  }

  /* ─── HOLD INVOICES ─── */
  function saveHoldInvoice(holdData) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('holdInvoices', 'readwrite');
        var store = tx.objectStore('holdInvoices');
        holdData.timestamp = Date.now();
        var req = store.put(holdData);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function getHoldInvoices() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('holdInvoices', 'readonly');
        var store = tx.objectStore('holdInvoices');
        var results = [];
        var req = store.openCursor(null, 'prev'); // newest first
        req.onsuccess = function(event) {
          var cur = event.target.result;
          if (!cur) { resolve(results); return; }
          results.push(cur.value);
          cur.continue();
        };
        req.onerror = function() { resolve(results); };
      });
    });
  }

  function deleteHoldInvoice(holdId) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('holdInvoices', 'readwrite');
        var store = tx.objectStore('holdInvoices');
        var req = store.delete(holdId);
        req.onsuccess = function() { resolve(); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function getHoldInvoiceByRef(refId) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('holdInvoices', 'readonly');
        var store = tx.objectStore('holdInvoices');
        var index = store.index('reference_id');
        var req = index.get(refId);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function countHoldInvoices() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('holdInvoices', 'readonly');
        var store = tx.objectStore('holdInvoices');
        var req = store.count();
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { resolve(0); };
      });
    });
  }

  /* ─── METADATA ─── */
  function setMeta(key, value) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('meta', 'readwrite');
        var store = tx.objectStore('meta');
        var req = store.put({ key: key, value: value });
        req.onsuccess = function() { resolve(); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  function getMeta(key) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('meta', 'readonly');
        var store = tx.objectStore('meta');
        var req = store.get(key);
        req.onsuccess = function() { resolve(req.result ? req.result.value : null); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }

  /* ─── SUPPLIERS ─── */
  function saveSuppliers(suppliers) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('suppliers', 'readwrite');
        var store = tx.objectStore('suppliers');
        var count = 0;
        suppliers.forEach(function(s) {
          var req = store.put(s);
          req.onsuccess = function() { count++; if(count === suppliers.length) resolve(count); };
          req.onerror = function() {};
        });
        if(suppliers.length === 0) resolve(0);
      });
    });
  }
  function searchSuppliers(term, limit) {
    limit = limit || 20;
    term = (term || '').toLowerCase().trim();
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('suppliers', 'readonly');
        var store = tx.objectStore('suppliers');
        var results = [];
        var cursor = store.openCursor();
        cursor.onsuccess = function(event) {
          var cur = event.target.result;
          if(!cur) { resolve(results.slice(0, limit)); return; }
          var s = cur.value;
          if(term === '' || (s.supplier_name && s.supplier_name.toLowerCase().indexOf(term) !== -1)) {
            results.push(s);
          }
          cur.continue();
        };
        cursor.onerror = function() { resolve(results.slice(0, limit)); };
      });
    });
  }

  /* ─── PURCHASE QUEUE ─── */
  function queuePurchase(purchaseData) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('purchaseQueue', 'readwrite');
        var store = tx.objectStore('purchaseQueue');
        purchaseData.timestamp = Date.now();
        purchaseData.status = 'pending';
        var req = store.add(purchaseData);
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }
  function getPendingPurchases() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('purchaseQueue', 'readonly');
        var store = tx.objectStore('purchaseQueue');
        var index = store.index('status');
        var results = [];
        var req = index.openCursor('pending');
        req.onsuccess = function(event) {
          var cur = event.target.result;
          if(!cur) { resolve(results); return; }
          results.push(cur.value);
          cur.continue();
        };
        req.onerror = function() { resolve(results); };
      });
    });
  }
  function removeQueuedPurchase(queueId) {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction('purchaseQueue', 'readwrite');
        var store = tx.objectStore('purchaseQueue');
        var req = store.delete(queueId);
        req.onsuccess = function() { resolve(); };
        req.onerror = function() { reject(req.error); };
      });
    });
  }
  function countPendingPurchases() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve) {
        var tx = database.transaction('purchaseQueue', 'readonly');
        var store = tx.objectStore('purchaseQueue');
        var index = store.index('status');
        var req = index.count('pending');
        req.onsuccess = function() { resolve(req.result); };
        req.onerror = function() { resolve(0); };
      });
    });
  }

  /* ─── CLEAR ─── */
  function clearAll() {
    return openDatabase().then(function(database) {
      return new Promise(function(resolve, reject) {
        var tx = database.transaction(['items', 'itemDetails', 'posProducts', 'customers', 'suppliers', 'salesQueue', 'purchaseQueue', 'holdInvoices', 'meta'], 'readwrite');
        tx.objectStore('items').clear();
        tx.objectStore('posProducts').clear();
        tx.objectStore('itemDetails').clear();
        tx.objectStore('customers').clear();
        tx.objectStore('suppliers').clear();
        tx.objectStore('salesQueue').clear();
        tx.objectStore('purchaseQueue').clear();
        tx.objectStore('holdInvoices').clear();
        tx.objectStore('meta').clear();
        tx.oncomplete = function() { resolve(); };
        tx.onerror = function() { reject(tx.error); };
      });
    });
  }

  /* ─── PUBLIC API ─── */
  return {
    open: openDatabase,
    saveItems: saveItems,
    searchItems: searchItems,
    getItemById: getItemById,
    saveItemDetails: saveItemDetails,
    getItemDetails: getItemDetails,
    savePosProducts: savePosProducts,
    searchPosProducts: searchPosProducts,
    countPosProducts: countPosProducts,
    prunePosProducts: prunePosProducts,
    saveCustomers: saveCustomers,
    searchCustomers: searchCustomers,
    getCustomerById: getCustomerById,
    queueSale: queueSale,
    getPendingSales: getPendingSales,
    removeQueuedSale: removeQueuedSale,
    updateSaleStatus: updateSaleStatus,
    countPendingSales: countPendingSales,
    saveHoldInvoice: saveHoldInvoice,
    getHoldInvoices: getHoldInvoices,
    deleteHoldInvoice: deleteHoldInvoice,
    getHoldInvoiceByRef: getHoldInvoiceByRef,
    countHoldInvoices: countHoldInvoices,
    saveSuppliers: saveSuppliers,
    searchSuppliers: searchSuppliers,
    queuePurchase: queuePurchase,
    getPendingPurchases: getPendingPurchases,
    removeQueuedPurchase: removeQueuedPurchase,
    countPendingPurchases: countPendingPurchases,
    setMeta: setMeta,
    getMeta: getMeta,
    clearAll: clearAll
  };
})();
