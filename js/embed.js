/* Opens the photos of a post in a dialog over the post, keeping the URL in sync. */
(function () {
  'use strict';

  var config = window.GLRY_embed;
  if (!config || !window.HTMLDialogElement) return;

  var album = config.album;
  var current = -1;
  var dialog = null;
  var els = {};

  function indexOfUrl(url) {
    var key = GLRY_photo.key(url);
    return album.photos.findIndex(function (photo) {
      return GLRY_photo.key(photo.permalink) === key;
    });
  }

  function build() {
    dialog = document.createElement('dialog');
    dialog.className = 'glry_embed';
    dialog.setAttribute('aria-labelledby', 'glry_embed_title');
    dialog.innerHTML =
      '<div class="glry_embed_header">' +
        '<h2 class="glry_embed_title" id="glry_embed_title"></h2>' +
        '<div class="glry_embed_links">' +
          '<a data-el="albumLink">View Album</a>' +
          '<a data-el="galleries">More galleries</a>' +
          '<button type="button" data-el="close">Close</button>' +
        '</div>' +
      '</div>' +
      '<div class="glry_embed_body">' +
        '<div class="glry_embed_sidebar">' +
          '<div class="glry_embed_nav">' +
            '<button type="button" data-el="prev">Previous</button>' +
            '<span data-el="info" aria-live="polite"></span>' +
            '<button type="button" data-el="next">Next</button>' +
          '</div>' +
          '<div data-el="description"></div>' +
          '<div class="glry_tag_list" data-el="tags"></div>' +
        '</div>' +
        '<div class="glry_embed_photo"><span class="glry_marked" data-el="photo"><img alt=""></span></div>' +
      '</div>';
    dialog.querySelectorAll('[data-el]').forEach(function (el) {
      els[el.dataset.el] = el;
    });

    dialog.querySelector('.glry_embed_title').innerHTML = album.album_title;
    els.albumLink.href = album.album_url;
    els.galleries.href = config.galleries_url;

    els.prev.addEventListener('click', function () { go(current - 1); });
    els.next.addEventListener('click', function () { go(current + 1); });
    els.close.addEventListener('click', close);
    dialog.addEventListener('cancel', function (e) {
      e.preventDefault();
      close();
    });
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog) close();
    });
    dialog.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') go(current - 1);
      if (e.key === 'ArrowRight') go(current + 1);
    });
    document.body.appendChild(dialog);
  }

  function show(index) {
    var photo = album.photos[index];
    if (!dialog) build();
    current = index;
    GLRY_photo.render(els.photo, els.tags, photo);
    els.info.textContent = (index + 1) + ' of ' + album.photos.length;
    els.description.innerHTML = photo.description;
    els.prev.disabled = index === 0;
    els.next.disabled = index === album.photos.length - 1;
    if (!dialog.open) dialog.showModal();
  }

  function go(index) {
    if (!album.photos[index]) return;
    history.pushState(null, '', album.photos[index].permalink);
    show(index);
  }

  function close() {
    history.pushState(null, '', album.post_url);
    dialog.close();
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var link = e.target.closest('a[href]');
    if (!link || link.target === '_blank' || link.origin !== location.origin) return;
    var index = link.classList.contains('glry_launch') ? 0 : indexOfUrl(link.href);
    if (index < 0) return;
    e.preventDefault();
    go(index);
  });

  window.addEventListener('popstate', function () {
    var index = indexOfUrl(location.href);
    if (index >= 0) show(index);
    else if (dialog && dialog.open) dialog.close();
  });
})();
