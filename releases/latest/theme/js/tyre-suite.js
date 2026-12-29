(function () {
  'use strict';

  // Keep the board current without disturbing someone who is typing in it.
  var board = document.getElementById('bay-board');
  if (board) {
    setInterval(function () {
      if (document.hidden || board.querySelector('details[open]') || board.contains(document.activeElement)) return;
      fetch(board.dataset.refresh, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) {
        return r.ok && !r.redirected ? r.text() : null;
      }).then(function (html) {
        if (html && html.indexOf('ts-board') !== -1 && !board.querySelector('details[open]') && !board.contains(document.activeElement)) board.innerHTML = html;
      }).catch(function () {});
    }, 20000);
  }

  // One tap must not move a car two stages.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.closest || !form.closest('.ts') || form.method !== 'post') return;
    if (form.dataset.sent) { event.preventDefault(); return; }
    form.dataset.sent = '1';
    setTimeout(function () { delete form.dataset.sent; }, 8000);
  });

  document.addEventListener('change', function (event) {
    var input = event.target;
    if (input.dataset && input.dataset.fill) document.getElementById(input.dataset.fill).value = input.value.replace(/\D/g, '').slice(-4);
    if (input.type === 'file' && input.closest('form[data-photos]')) shrink(input, Number(input.closest('form').dataset.photos));
  });

  // Phone photos are several megabytes; send ones a phone connection can manage.
  function shrink(input, limit) {
    var form = input.closest('form'), button = form.querySelector('button[type=submit]'), files = Array.prototype.slice.call(input.files, 0, limit);
    if (!files.length || !window.createImageBitmap || !window.DataTransfer) return;
    button.disabled = true;
    Promise.all(files.map(function (file) {
      return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (picture) {
        var scale = Math.min(1, 1600 / Math.max(picture.width, picture.height)), canvas = document.createElement('canvas');
        canvas.width = Math.round(picture.width * scale); canvas.height = Math.round(picture.height * scale);
        canvas.getContext('2d').drawImage(picture, 0, 0, canvas.width, canvas.height);
        return new Promise(function (done) {
          canvas.toBlob(function (blob) { done(blob && blob.size < file.size ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.82);
        });
      }).catch(function () { return file; });
    })).then(function (ready) {
      var bag = new DataTransfer();
      ready.forEach(function (file) { bag.items.add(file); });
      input.files = bag.files;
    }).catch(function () {}).then(function () { button.disabled = false; });
  }
}());
