(function () {
  'use strict';
  var root = document.getElementById('tyreFinder');
  if (!root) return;
  var $ = function (id) { return document.getElementById(id); };
  var input = $('tfQuery'), status = $('tfStatus'), results = $('tfResults'), quote = $('tfQuote'), totals = $('tfTotals');
  var items = [], picked = [], qty = 4, trade = false, heading = '', request = 0;

  function money(value) {
    var text = Number(value || 0).toLocaleString('en', { maximumFractionDigits: 2 });
    return root.dataset.place === 'Right' ? text + ' ' + root.dataset.currency : root.dataset.currency + ' ' + text;
  }
  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function services() {
    return Array.prototype.filter.call(root.querySelectorAll('.tf-service'), function (box) { return box.checked; })
      .map(function (box) { return { name: box.dataset.name, price: Number(box.dataset.price) || 0 }; });
  }
  function price(item) { return trade && item.trade > 0 ? item.trade : item.price; }
  function jobTotal(item) {
    return price(item) * qty + services().reduce(function (sum, s) { return sum + s.price * (/per (tyre|wheel)/i.test(s.name) ? qty : 1); }, 0);
  }
  function drawQuote() {
    var chosen = items.filter(function (item) { return picked.indexOf(item.id) !== -1; });
    quote.hidden = chosen.length === 0;
    totals.textContent = '';
    chosen.forEach(function (item) {
      var row = el('div');
      row.appendChild(el('span', '', item.name + ' × ' + qty));
      row.appendChild(el('strong', '', money(jobTotal(item))));
      totals.appendChild(row);
    });
    return chosen;
  }
  function card(item) {
    var box = el('article', 'tf-card' + (item.stock > 0 ? '' : ' is-out'));
    var top = el('div', 'tf-top'), image = el('img'), text = el('div');
    image.src = item.image; image.alt = ''; image.loading = 'lazy';
    text.appendChild(el('div', 'tf-name', item.name));
    var meta = [item.brand, item.size, item.tier].filter(Boolean).join(' · ');
    if (meta) text.appendChild(el('div', 'tf-meta', meta));
    if (item.spec) text.appendChild(el('div', 'tf-meta', item.spec));
    top.appendChild(image); top.appendChild(text); box.appendChild(top);
    box.appendChild(el('div', 'tf-price', money(item.price)));
    if (item.trade > 0) box.appendChild(el('div', 'tf-meta', 'Wholesale ' + money(item.trade)));
    var stock = el('div', 'tf-stock');
    stock.appendChild(el('strong', item.stock > 0 ? '' : 'none', item.stock > 0 ? item.stock + ' in stock' : 'Out of stock'));
    if (item.branches.length > 1) stock.appendChild(document.createTextNode(' — ' + item.branches.map(function (b) { return b.name + ' ' + b.qty; }).join(', ')));
    box.appendChild(stock);
    if (item.dot) box.appendChild(el('div', 'tf-stock' + (item.aged ? ' tf-aged' : ''), 'Oldest DOT: ' + item.dot));
    var actions = el('div', 'tf-actions'), pick = el('button', '', 'Compare'), sell = el('a', '', 'Sell');
    pick.type = 'button'; pick.setAttribute('aria-pressed', 'false');
    pick.addEventListener('click', function () {
      var at = picked.indexOf(item.id);
      if (at === -1) picked.push(item.id); else picked.splice(at, 1);
      pick.setAttribute('aria-pressed', at === -1 ? 'true' : 'false');
      pick.textContent = at === -1 ? 'Added' : 'Compare';
      box.classList.toggle('is-picked', at === -1);
      drawQuote();
    });
    sell.href = root.dataset.pos + '?find=' + encodeURIComponent(item.name);
    actions.appendChild(pick);
    if (item.stock > 0) actions.appendChild(sell);
    box.appendChild(actions);
    return box;
  }
  function search() {
    var term = input.value.trim(), current = ++request;
    if (!term) { input.focus(); return; }
    status.textContent = 'Searching…';
    fetch(root.dataset.search + '?q=' + encodeURIComponent(term), { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (response) { if (!response.ok) throw new Error('HTTP ' + response.status); return response.json(); })
      .then(function (data) {
        if (current !== request) return;
        items = data.items || []; picked = []; heading = data.heading || term;
        results.textContent = '';
        items.forEach(function (item) { results.appendChild(card(item)); });
        var count = items.length + (items.length === 1 ? ' match' : ' matches');
        if (!items.length) status.textContent = data.mode === 'vehicle'
          ? 'No tyre is recorded as fitting ' + heading + ' yet. Search by the size on the sidewall, or add the vehicle to the tyre under Fits These Vehicles.'
          : 'Nothing found for “' + term + '”. Check the size on the sidewall, for example 195/65R15.';
        else status.textContent = count + ' for ' + heading + ', cheapest first.' + (data.mode === 'vehicle' ? ' Confirm the size on the sidewall before fitting.' : '');
        drawQuote();
      })
      .catch(function () { if (current === request) status.textContent = 'The search did not go through. Check your connection and try again.'; });
  }
  $('tfForm').addEventListener('submit', function (event) { event.preventDefault(); search(); });
  root.querySelectorAll('.tf-qty:not(.tf-basis) button').forEach(function (button) {
    button.addEventListener('click', function () {
      qty = Number(button.dataset.qty);
      root.querySelectorAll('.tf-qty:not(.tf-basis) button').forEach(function (other) { other.setAttribute('aria-pressed', String(other === button)); });
      drawQuote();
    });
  });
  root.querySelectorAll('.tf-basis button').forEach(function (button) {
    button.addEventListener('click', function () {
      trade = button.dataset.trade === '1';
      root.querySelectorAll('.tf-basis button').forEach(function (other) { other.setAttribute('aria-pressed', String(other === button)); });
      drawQuote();
    });
  });
  root.querySelectorAll('.tf-service').forEach(function (box) { box.addEventListener('change', drawQuote); });
  $('tfSend').addEventListener('click', function () {
    var chosen = drawQuote(), work = services();
    if (!chosen.length) return;
    var lines = [root.dataset.store, 'Tyre options for ' + heading, ''];
    chosen.forEach(function (item, index) {
      lines.push((index + 1) + '. ' + item.name + (item.tier ? ' (' + item.tier + ')' : ''));
      lines.push('   ' + money(price(item)) + ' each. ' + qty + (qty === 1 ? ' tyre' : ' tyres') + (work.length ? ' with ' + work.map(function (s) { return s.name.toLowerCase(); }).join(', ') : '') + ': ' + money(jobTotal(item)));
    });
    lines.push('', 'Reply with the number you want.');
    window.open('https://wa.me/' + $('tfPhone').value.replace(/\D/g, '').replace(/^0(\d{10})$/, '234$1') + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
  });
  if (input.value.trim()) search();
})();
