/* Shows a photo with its loading state, its product marks and the list of products. */
(function () {
  'use strict';

  function el(name, className, text) {
    var node = document.createElement(name);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  function product(tag, className) {
    var hasLink = /^https?:\/\//i.test(tag.glry_tag_link || '');
    var node = el(hasLink ? 'a' : 'span', className);
    if (hasLink) {
      node.href = tag.glry_tag_link;
      node.target = '_blank';
      node.rel = 'noopener';
    }
    if (tag.glry_tag_price) node.appendChild(el('span', 'glry_tag_price', tag.glry_tag_price));
    node.appendChild(el('span', 'glry_tag_title', tag.glry_tag_title));
    if (tag.glry_tag_via) node.appendChild(el('span', 'glry_tag_via', 'Via ' + tag.glry_tag_via));
    return node;
  }

  function drawMarks(photo, list, tags) {
    tags.forEach(function (tag) {
      var x = Number(tag.glry_tag_mark_posx);
      var y = Number(tag.glry_tag_mark_posy);
      var mark = el('span', 'glry_mark' + (x > 50 ? ' is-right' : '') + (y > 50 ? ' is-bottom' : ''));
      var button = el('button', 'glry_mark_button');
      mark.style.left = x + '%';
      mark.style.top = y + '%';
      button.type = 'button';
      button.setAttribute('aria-label', tag.glry_tag_title);
      mark.appendChild(button);
      mark.appendChild(product(tag, 'glry_mark_tip'));
      photo.appendChild(mark);
      list.appendChild(product(tag, 'glry_tag_item'));
    });
  }

  // Touch screens have no hover: tapping a mark opens it and closes the others.
  document.addEventListener('click', function (e) {
    var button = e.target.closest('.glry_mark_button');
    document.querySelectorAll('.glry_mark.is-open').forEach(function (mark) {
      if (!mark.contains(e.target)) mark.classList.remove('is-open');
    });
    if (button) button.parentNode.classList.toggle('is-open');
  });

  window.GLRY_photo = {
    // Identifies a page by its URL, with or without pretty permalinks.
    key: function (url) {
      var parsed = new URL(url, location.href);
      return parsed.pathname.replace(/\/$/, '') + parsed.search;
    },

    // `photo` is the positioned element that wraps the image.
    render: function (photo, list, data) {
      var image = photo.querySelector('img');
      var status = el('span', 'glry_status', 'Loading…');

      photo.querySelectorAll('.glry_mark, .glry_status').forEach(function (node) { node.remove(); });
      list.textContent = '';
      status.setAttribute('role', 'status');
      photo.appendChild(status);
      photo.classList.add('is-loading');

      image.onload = function () {
        photo.classList.remove('is-loading');
        status.remove();
      };
      image.onerror = function () { status.textContent = 'This photo could not be loaded.'; };
      image.alt = data.alt || data.title;
      image.src = data.full_src;
      drawMarks(photo, list, data.tags);
    }
  };
})();
