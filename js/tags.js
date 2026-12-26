/* Draws the product marks over a photo and lists the products next to it. */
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

  window.GLRY_tags = {
    // `photo` is the positioned element that wraps the image.
    render: function (photo, list, tags) {
      photo.querySelectorAll('.glry_mark').forEach(function (mark) { mark.remove(); });
      list.textContent = '';

      (tags || []).forEach(function (tag) {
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
  };
})();
