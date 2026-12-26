/* Gallery pages: list of galleries, album and photo, without reloading between them. */
jQuery(function ($) {
  'use strict';

  var $base = $('#gallery_base');
  // What each known URL shows. Any other URL is left to the server.
  var routes = {};
  var albums = {};
  var galleries = {};
  var current = null;

  var Album = Backbone.Model.extend({
    url: function () { return GLRY_data.albums_api + this.id; }
  });
  var Gallery = Backbone.Model.extend({
    url: function () {
      var url = new URL(GLRY_data.galleries_api);
      url.searchParams.set('paged', this.get('paged'));
      return url.href;
    }
  });

  var BaseView = Backbone.View.extend({
    render: function () {
      this.$el.html(_.template($('#' + this.template).html())(this.data()));
      return this;
    },
    data: function () { return this.model.toJSON(); }
  });
  var GalleryView = BaseView.extend({ template: 'GalleryView' });
  var AlbumView = BaseView.extend({ template: 'AlbumView' });
  var PhotoView = BaseView.extend({
    template: 'PhotoView',
    initialize: function (options) { this.photoId = options.photoId; },
    data: function () {
      var album = this.model.toJSON();
      var index = _.findIndex(album.photos, { id: this.photoId });
      return _.extend(album, {
        photo: album.photos[index],
        previous: album.photos[index - 1],
        next: album.photos[index + 1],
        position: index + 1,
        total: album.photos.length
      });
    },
    render: function () {
      BaseView.prototype.render.call(this);
      GLRY_photo.render(this.$('.glry_marked')[0], this.$('.glry_tag_list')[0], this.data().photo);
      return this;
    }
  });

  function rememberAlbum(album) {
    albums[album.id] = album;
    routes[GLRY_photo.key(album.get('album_url'))] = { type: 'album', album: album.id };
    album.get('photos').forEach(function (photo) {
      routes[GLRY_photo.key(photo.permalink)] = { type: 'photo', album: album.id, photo: photo.id };
    });
  }

  function rememberGallery(gallery) {
    galleries[gallery.get('paged')] = gallery;
    gallery.get('pages').forEach(function (url, index) {
      routes[GLRY_photo.key(url)] = { type: 'gallery', paged: index + 1 };
    });
    gallery.get('albums').forEach(function (album) {
      routes[GLRY_photo.key(album.permalink)] = { type: 'album', album: album.id };
    });
  }

  function draw(view) {
    var element = $('<div>');
    if (view.type === 'gallery') new GalleryView({ el: element, model: galleries[view.paged] }).render();
    else if (view.type === 'album') new AlbumView({ el: element, model: albums[view.album] }).render();
    else new PhotoView({ el: element, model: albums[view.album], photoId: view.photo }).render();
    $base.empty().append(element);
  }

  function show(view) {
    var isGallery = view.type === 'gallery';
    var model = isGallery ? galleries[view.paged] : albums[view.album];

    current = view;
    if (model) return draw(view);

    $base.html('<p class="glry_message" role="status">Loading…</p>');
    model = isGallery ? new Gallery({ paged: view.paged }) : new Album({ id: view.album });
    model.fetch({
      success: function () {
        if (isGallery) rememberGallery(model);
        else rememberAlbum(model);
        // The visitor may have moved on while this was loading.
        if (current === view) draw(view);
      },
      error: function () {
        if (current !== view) return;
        $base.html('<p class="glry_message" role="alert">The gallery could not be loaded. <a href="">Try again</a></p>');
      }
    });
  }

  $base.on('click', 'a', function (e) {
    if (e.isDefaultPrevented() || e.which > 1 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var view = $(this).attr('href') && this.target !== '_blank' && routes[GLRY_photo.key(this.href)];
    if (!view) return;
    e.preventDefault();
    history.pushState(null, '', this.href);
    show(view);
    if (view.type !== 'photo') window.scrollTo(0, 0);
  });

  window.addEventListener('popstate', function () {
    var view = routes[GLRY_photo.key(location.href)];
    if (view) show(view);
    else location.reload();
  });

  routes[GLRY_photo.key(GLRY_data.galleries_url)] = { type: 'gallery', paged: 1 };
  if (GLRY_data.view.type === 'gallery') rememberGallery(new Gallery(GLRY_data.data));
  else rememberAlbum(new Album(GLRY_data.data));
  routes[GLRY_photo.key(location.href)] = GLRY_data.view;
  show(GLRY_data.view);
});
