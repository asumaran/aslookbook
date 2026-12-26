/* Attachment screen: click on the photo to add a product mark. */
(function () {
  'use strict';

  var editor = document.getElementById('glry_tags_editor');
  if (!editor) return;

  var photo = editor.querySelector('.glry_marked');
  var image = photo.querySelector('img');
  var rows = editor.querySelector('.glry_tag_rows');
  var fields = { title: 'Product', price: 'Price', via: 'Store', link: 'Link' };
  var count = 0;

  function input(index, name, value, type) {
    var node = document.createElement('input');
    node.type = type;
    node.name = 'glry_tags[' + index + '][glry_tag_' + name + ']';
    node.value = value === undefined ? '' : value;
    return node;
  }

  function add(tag) {
    var index = count++;
    var row = document.createElement('div');
    var mark = document.createElement('span');
    var dot = document.createElement('button');
    var remove = document.createElement('button');

    mark.className = 'glry_mark';
    mark.style.left = tag.glry_tag_mark_posx + '%';
    mark.style.top = tag.glry_tag_mark_posy + '%';
    dot.type = 'button';
    dot.className = 'glry_mark_button';
    dot.setAttribute('aria-label', 'Edit product ' + (index + 1));
    mark.appendChild(dot);
    photo.appendChild(mark);

    row.className = 'glry_tag_row';
    Object.keys(fields).forEach(function (name) {
      var label = document.createElement('label');
      label.append(fields[name], input(index, name, tag['glry_tag_' + name], 'text'));
      row.appendChild(label);
    });
    row.appendChild(input(index, 'mark_posx', tag.glry_tag_mark_posx, 'hidden'));
    row.appendChild(input(index, 'mark_posy', tag.glry_tag_mark_posy, 'hidden'));
    remove.type = 'button';
    remove.className = 'button';
    remove.textContent = 'Remove';
    row.appendChild(remove);
    rows.appendChild(row);

    dot.addEventListener('click', function () { row.querySelector('input').focus(); });
    row.addEventListener('focusin', function () { mark.classList.add('is-active'); });
    row.addEventListener('focusout', function () { mark.classList.remove('is-active'); });
    remove.addEventListener('click', function () { mark.remove(); row.remove(); });
    return row;
  }

  JSON.parse(editor.dataset.tags).forEach(add);

  image.addEventListener('click', function (e) {
    var box = image.getBoundingClientRect();
    add({
      glry_tag_mark_posx: ((e.clientX - box.left) / box.width * 100).toFixed(2),
      glry_tag_mark_posy: ((e.clientY - box.top) / box.height * 100).toFixed(2)
    }).querySelector('input').focus();
  });
})();
