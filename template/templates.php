<?php
defined( 'ABSPATH' ) || exit;
$glry_site_title = '<div class="site_title"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a></div>';
$glry_more       = '<a href="' . esc_url( glry_galleries_url() ) . '">More galleries</a>';
?>
<!-- List of galleries -->
<script type="text/template" id="GalleryView">
<?php echo $glry_site_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
<h1 class="page_title">Galleries</h1>
<div class="thumb_list_container">
  <ul class="thumb_list">
  <% _.each(albums, function (album) { %>
    <li class="album_item">
      <a href="<%- album.permalink %>">
        <span class="thumbnail"><% if (album.thumbnail_src) { %><img src="<%- album.thumbnail_src %>" alt=""><% } %></span>
        <span class="title"><%= album.title %></span>
      </a>
    </li>
  <% }); %>
  </ul>
</div>
<% if (pages.length > 1) { %>
<div class="pagination_container">
  <div class="glry_pagination">
  <% _.each(pages, function (url, index) { %>
    <% if (index + 1 === paged) { %><span class="current"><%= index + 1 %></span><% } else { %><a href="<%- url %>"><%= index + 1 %></a><% } %>
  <% }); %>
  </div>
</div>
<% } %>
</script>

<!-- Thumbnails of an album -->
<script type="text/template" id="AlbumView">
<div class="row">
  <div class="left"><?php echo $glry_site_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></div>
  <div class="right">
    <div class="page_links">
      <a href="<%- post_url %>">View Post</a> &middot;
      <?php echo $glry_more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
    </div>
  </div>
</div>
<h1 class="page_title"><%= album_title %></h1>
<div class="thumb_list_container">
  <ul class="thumb_list">
  <% _.each(photos, function (photo) { %>
    <li class="photo_item"><a href="<%- photo.permalink %>"><img src="<%- photo.thumb_src %>" alt="<%- photo.alt || photo.title %>"></a></li>
  <% }); %>
  </ul>
</div>
</script>

<!-- One photo -->
<script type="text/template" id="PhotoView">
<div class="photo_view">
  <div class="row">
    <div class="left"><?php echo $glry_site_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></div>
    <div class="right">
      <div class="page_links">
        <a href="<%- post_url %>">View Post</a> &middot;
        <a href="<%- album_url %>">View Album</a> &middot;
        <?php echo $glry_more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
      </div>
    </div>
  </div>
  <h1 class="page_title"><a href="<%- post_url %>"><%= album_title %></a></h1>
  <div class="sidebar">
    <div class="main_navigation">
      <span class="previous"><% if (previous) { %><a href="<%- previous.permalink %>">Previous</a><% } %></span>
      <div class="info"><%= position %> of <%= total %></div>
      <span class="next"><% if (next) { %><a href="<%- next.permalink %>">Next</a><% } %></span>
    </div>
    <div class="description"><%= photo.description %></div>
    <div class="glry_tag_list"></div>
  </div>
  <div class="photo_container">
    <span class="glry_marked"><img class="full_image" alt=""></span>
  </div>
</div>
</script>
