<?php
/**
 * Data of the galleries, for the pages themselves and for the REST API.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'glry_register_routes' );

function glry_register_routes() {
  register_rest_route(
    'aslookbook/v1',
    '/galleries',
    array(
      'methods'             => 'GET',
      'callback'            => 'glry_rest_galleries',
      'permission_callback' => '__return_true',
      'args'                => array(
        'paged' => array(
          'type'    => 'integer',
          'minimum' => 1,
          'default' => 1,
        ),
      ),
    )
  );
  register_rest_route(
    'aslookbook/v1',
    '/albums/(?P<id>\d+)',
    array(
      'methods'             => 'GET',
      'callback'            => 'glry_rest_album',
      // Public data: glry_can_view_album() decides what is visible.
      'permission_callback' => '__return_true',
    )
  );
}

function glry_rest_galleries( $request ) {
  return glry_get_galleries( $request['paged'] );
}

function glry_rest_album( $request ) {
  $post = get_post( (int) $request['id'] );
  if ( ! glry_can_view_album( $post ) ) {
    return new WP_Error( 'glry_album_not_found', 'Album not found.', array( 'status' => 404 ) );
  }
  return glry_get_album( $post );
}

function glry_get_galleries( $paged ) {
  $query = new WP_Query(
    array(
      'post_type'           => 'post',
      'post_status'         => 'publish',
      'has_password'        => false,
      'tag'                 => 'gallery',
      'paged'               => $paged,
      'ignore_sticky_posts' => true,
    )
  );

  $albums = array();
  foreach ( $query->posts as $post ) {
    $thumbnail = get_the_post_thumbnail_url( $post, 'thumbnail' );
    if ( ! $thumbnail ) {
      $photos    = glry_get_photos( $post->ID );
      $thumbnail = $photos ? wp_get_attachment_image_url( $photos[0]->ID ) : '';
    }
    $albums[] = array(
      'id'            => $post->ID,
      'title'         => get_the_title( $post ),
      'permalink'     => glry_album_url( $post ),
      'thumbnail_src' => $thumbnail ? $thumbnail : '',
    );
  }

  $pages = array();
  for ( $page = 1; $page <= $query->max_num_pages; $page++ ) {
    $pages[] = glry_galleries_url( $page );
  }

  return array(
    'paged'  => $paged,
    'pages'  => $pages,
    'albums' => $albums,
  );
}

function glry_get_album( $post ) {
  $photos = array();
  foreach ( glry_get_photos( $post->ID ) as $photo ) {
    $photos[] = array(
      'id'          => $photo->ID,
      'title'       => get_the_title( $photo ),
      'alt'         => (string) get_post_meta( $photo->ID, '_wp_attachment_image_alt', true ),
      'permalink'   => glry_photo_url( $photo, $post ),
      'page'        => get_permalink( $photo ),
      'thumb_src'   => wp_get_attachment_image_url( $photo->ID ),
      'full_src'    => wp_get_attachment_image_url( $photo->ID, 'full' ),
      'description' => wp_kses_post( $photo->post_content ),
      'tags'        => glry_get_tags( $photo->ID ),
    );
  }

  return array(
    'id'          => $post->ID,
    'album_title' => get_the_title( $post ),
    'album_url'   => glry_album_url( $post ),
    'post_url'    => get_permalink( $post ),
    'photos'      => $photos,
  );
}
