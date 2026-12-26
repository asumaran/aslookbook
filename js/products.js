/* Product editor of a photo, for the photo screen, the classic editor and the block editor. */
(function () {
  'use strict';

  var FIELDS = { title: 'Product', price: 'Price', via: 'Store', link: 'Link' };
  var api = wp.apiFetch;
  var unsaved = 0;
  var queues = {}; // Last save of each photo, so that they arrive in order.

  function el(name, className, text) {
    var node = document.createElement(name);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  function button(className, text) {
    var node = el('button', className, text);
    node.type = 'button';
    return node;
  }

  // Shows the editor of a photo inside `root`. Changes are saved as they are made.
  // Returns a function that saves what is pending, to call before removing it.
  function edit(root, photo, onSave) {
    var tags = photo.tags.map(function (tag) { return Object.assign({}, tag); });
    var help = el('p', 'glry_help', 'Click on the photo to add a product. Drag a mark to move it.');
    var stage = el('div', 'glry_marked');
    var image = el('img');
    var rows = el('div', 'glry_tag_rows');
    var status = el('p', 'glry_save_status');
    var timer = null;

    function save() {
      if (!timer) return;
      clearTimeout(timer);
      timer = null;
      // A product needs a title. Until then only the editor knows about it.
      var data = tags.filter(function (tag) { return (tag.glry_tag_title || '').trim(); })
        .map(function (tag) { return Object.assign({}, tag); });
      photo.tags = data;
      queues[photo.id] = Promise.resolve(queues[photo.id]).then(function () {
        return api({ path: '/aslookbook/v1/photos/' + photo.id, method: 'POST', data: { tags: data } });
      }).then(function () {
        status.textContent = tags.length > data.length ? 'Saved. Products without a title are not saved.' : 'Saved';
        if (onSave) onSave(photo);
      }).catch(function () {
        status.textContent = 'The products could not be saved. Change any field to try again.';
      }).then(function () { unsaved--; });
    }

    function changed() {
      status.textContent = 'Saving…';
      if (timer) clearTimeout(timer);
      else unsaved++;
      timer = setTimeout(save, 600);
    }

    function position(e) {
      var box = image.getBoundingClientRect();
      var percent = function (value) { return Math.round(Math.min(100, Math.max(0, value * 100)) * 100) / 100; };
      return { x: percent((e.clientX - box.left) / box.width), y: percent((e.clientY - box.top) / box.height) };
    }

    function add(tag) {
      var row = el('div', 'glry_tag_row');
      var mark = el('span', 'glry_mark');
      var dot = button('glry_mark_button');
      var remove = button('button', 'Remove');

      function place() {
        mark.style.left = tag.glry_tag_mark_posx + '%';
        mark.style.top = tag.glry_tag_mark_posy + '%';
      }
      function name() { dot.setAttribute('aria-label', 'Edit ' + (tag.glry_tag_title || 'new product')); }

      Object.keys(FIELDS).forEach(function (field) {
        var label = el('label', '', FIELDS[field]);
        var input = el('input');
        input.type = 'text';
        input.value = tag['glry_tag_' + field] || '';
        input.addEventListener('input', function () {
          tag['glry_tag_' + field] = input.value;
          name();
          changed();
        });
        // Enter would submit the form of the post.
        input.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
        label.appendChild(input);
        row.appendChild(label);
      });
      row.appendChild(remove);
      rows.appendChild(row);
      mark.appendChild(dot);
      stage.appendChild(mark);
      place();
      name();

      dot.addEventListener('click', function () { row.querySelector('input').focus(); });
      dot.addEventListener('pointerdown', function (e) {
        e.preventDefault();
        dot.setPointerCapture(e.pointerId);
        dot.onpointermove = function (move) {
          var point = position(move);
          tag.glry_tag_mark_posx = point.x;
          tag.glry_tag_mark_posy = point.y;
          place();
          changed();
        };
      });
      dot.addEventListener('lostpointercapture', function () { dot.onpointermove = null; });
      row.addEventListener('focusin', function () { mark.classList.add('is-active'); });
      row.addEventListener('focusout', function () { mark.classList.remove('is-active'); });
      remove.addEventListener('click', function () {
        tags.splice(tags.indexOf(tag), 1);
        mark.remove();
        row.remove();
        changed();
      });
      return row;
    }

    image.src = photo.large_src;
    image.alt = '';
    image.addEventListener('click', function (e) {
      var point = position(e);
      var tag = { glry_tag_mark_posx: point.x, glry_tag_mark_posy: point.y };
      tags.push(tag);
      add(tag).querySelector('input').focus();
    });
    status.setAttribute('role', 'status');
    stage.appendChild(image);
    root.replaceChildren(help, stage, rows, status);
    tags.forEach(add);
    return save;
  }

  function load(id) {
    return Promise.resolve(queues[id]).then(function () { return api({ path: '/aslookbook/v1/photos/' + id }); });
  }

  // Photo screen.
  function photoBox(root) {
    load(root.dataset.photo).then(function (photo) { edit(root, photo); }, function () {
      root.textContent = 'The products could not be loaded. Reload the page to try again.';
    });
  }

  // Classic editor: the photos of the galleries in the content, as it is now.
  function postBox(root) {
    var list = el('div', 'glry_photo_list');
    var editor = el('div');
    var known = {}; // Photos already seen, with their latest products.
    var selected = null;
    var flush = null;
    var last = null;
    var timer = null;
    root.append(list, editor);

    function content() {
      var visual = window.tinymce && window.tinymce.get('content');
      return visual && !visual.isHidden() ? visual.getContent() : document.getElementById('content').value;
    }

    function count(node, photo) {
      node.querySelector('span').textContent = photo.tags.length || '';
      node.title = photo.title;
      node.setAttribute('aria-label', photo.title + ', ' + photo.tags.length + ' products');
    }

    function select(photo, node) {
      if (flush) flush();
      selected = photo.id;
      list.querySelectorAll('button').forEach(function (other) { other.setAttribute('aria-pressed', other === node); });
      flush = edit(editor, photo, function () {
        var current = list.querySelector('[data-id="' + photo.id + '"]');
        if (current) count(current, photo);
      });
    }

    function draw(photos) {
      list.replaceChildren();
      photos = photos.map(function (photo) { return known[photo.id] || (known[photo.id] = photo); });
      photos.forEach(function (photo) {
        var node = button('glry_photo_button');
        var image = el('img');
        image.src = photo.thumb_src;
        image.alt = '';
        node.dataset.id = photo.id;
        node.append(image, el('span'));
        node.setAttribute('aria-pressed', photo.id === selected);
        node.addEventListener('click', function () { select(photo, node); });
        count(node, photo);
        list.appendChild(node);
      });
      if (!photos.length) {
        list.textContent = 'Add a gallery to the post to pin products on its photos.';
      }
      // Keep the open photo, unless it left the gallery.
      if (!photos.some(function (photo) { return photo.id === selected; })) {
        if (flush) flush();
        flush = selected = null;
        editor.replaceChildren();
        if (photos.length) list.querySelector('button').click();
      }
    }

    function refresh() {
      var now = content();
      if (now === last) return;
      last = now;
      api({ path: '/aslookbook/v1/posts/' + root.dataset.post + '/photos', method: 'POST', data: { content: now } })
        .then(function (photos) { if (now === last) draw(photos); }, function () { last = null; });
    }
    function later() {
      clearTimeout(timer);
      timer = setTimeout(refresh, 800);
    }

    document.getElementById('content').addEventListener('input', later);
    if (window.jQuery) {
      window.jQuery(document).on('tinymce-editor-init', function (e, visual) {
        if (visual.id === 'content') visual.on('change SetContent input undo redo', later);
      });
      // Uploads change what [gallery] shows without changing the content.
      window.jQuery(document).on('ajaxComplete', function (e, xhr, settings) {
        if (/save-attachment-order|send-attachment/.test(settings.data || '')) { last = null; later(); }
      });
    }
    refresh();
  }

  window.addEventListener('beforeunload', function (e) { if (unsaved) e.preventDefault(); });

  document.querySelectorAll('.glry_products[data-photo]').forEach(photoBox);
  document.querySelectorAll('.glry_products[data-post]').forEach(postBox);

  window.GLRY_products = { load: load, edit: edit };
})();
