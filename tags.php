<?php
/**
 * Product marks: products pinned on a photo. Each one is a `glry_tag` meta row
 * of the attachment, with its position stored as a percentage of the image.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_attachment', 'glry_tags_add_meta_box' );
add_action( 'add_meta_boxes_post', 'glry_tags_add_post_meta_box' );
add_action( 'rest_api_init', 'glry_tags_register_routes' );
add_action( 'admin_enqueue_scripts', 'glry_tags_admin_assets' );

function glry_tags_sanitize( $tag ) {
  if ( ! is_array( $tag ) ) {
    return null;
  }

  $clean = array();
  foreach ( array( 'title', 'price', 'via' ) as $field ) {
    $value = isset( $tag["glry_tag_$field"] ) ? $tag["glry_tag_$field"] : '';
    $clean["glry_tag_$field"] = is_scalar( $value ) ? sanitize_text_field( $value ) : '';
  }
  $link = isset( $tag['glry_tag_link'] ) && is_scalar( $tag['glry_tag_link'] ) ? $tag['glry_tag_link'] : '';
  $clean['glry_tag_link'] = esc_url_raw( $link, array( 'http', 'https' ) );
  foreach ( array( 'posx', 'posy' ) as $field ) {
    $value = isset( $tag["glry_tag_mark_$field"] ) ? $tag["glry_tag_mark_$field"] : 50;
    $clean["glry_tag_mark_$field"] = is_numeric( $value ) ? round( min( 100, max( 0, (float) $value ) ), 2 ) : 50;
  }

  return '' === $clean['glry_tag_title'] ? null : $clean;
}

function glry_get_tags( $attachment_id ) {
  return array_values( array_filter( array_map( 'glry_tags_sanitize', get_post_meta( $attachment_id, 'glry_tag' ) ) ) );
}

function glry_tags_register_routes() {
  $can_edit = function ( $request ) {
    return current_user_can( 'edit_post', (int) $request['id'] );
  };
  register_rest_route(
    'aslookbook/v1',
    '/photos/(?P<id>\d+)',
    array(
      array(
        'methods'             => 'GET',
        'callback'            => 'glry_rest_photo',
        'permission_callback' => $can_edit,
      ),
      array(
        'methods'             => 'POST',
        'callback'            => 'glry_rest_save_products',
        'permission_callback' => $can_edit,
        'args'                => array(
          'tags' => array(
            'type'     => 'array',
            'items'    => array( 'type' => 'object' ),
            'maxItems' => 100,
            'required' => true,
          ),
        ),
      ),
    )
  );
  // Photos of a post while it is being edited, from the content sent by the editor.
  register_rest_route(
    'aslookbook/v1',
    '/posts/(?P<id>\d+)/photos',
    array(
      'methods'             => 'POST',
      'callback'            => 'glry_rest_post_photos',
      'permission_callback' => $can_edit,
      'args'                => array(
        'content' => array(
          'type'     => 'string',
          'required' => true,
        ),
      ),
    )
  );
}

function glry_rest_photo( $request ) {
  $id = (int) $request['id'];
  if ( ! wp_attachment_is_image( $id ) ) {
    return new WP_Error( 'glry_photo_not_found', 'Photo not found.', array( 'status' => 404 ) );
  }
  return array(
    'id'        => $id,
    'title'     => get_the_title( $id ),
    'thumb_src' => wp_get_attachment_image_url( $id ),
    'large_src' => wp_get_attachment_image_url( $id, 'large' ),
    'tags'      => glry_get_tags( $id ),
  );
}

function glry_rest_save_products( $request ) {
  $id = (int) $request['id'];
  if ( ! wp_attachment_is_image( $id ) ) {
    return new WP_Error( 'glry_photo_not_found', 'Photo not found.', array( 'status' => 404 ) );
  }
  $tags = array_filter( array_map( 'glry_tags_sanitize', $request['tags'] ) );
  delete_post_meta( $id, 'glry_tag' );
  foreach ( $tags as $tag ) {
    add_post_meta( $id, 'glry_tag', wp_slash( $tag ) );
  }
  return array( 'tags' => glry_get_tags( $id ) );
}

function glry_rest_post_photos( $request ) {
  $photos = array();
  foreach ( glry_get_photos( (int) $request['id'], $request['content'] ) as $photo ) {
    if ( current_user_can( 'edit_post', $photo->ID ) ) {
      $photos[] = glry_rest_photo( array( 'id' => $photo->ID ) );
    }
  }
  return $photos;
}

function glry_tags_add_meta_box( $post ) {
  if ( wp_attachment_is_image( $post->ID ) ) {
    add_meta_box( 'glry_products', 'Gallery products', 'glry_tags_photo_box', null, 'normal', 'high' );
  }
}

function glry_tags_add_post_meta_box() {
  // The block editor has its own button on each photo.
  add_meta_box( 'glry_products', 'Gallery products', 'glry_tags_post_box', null, 'normal', 'high', array( '__back_compat_meta_box' => true ) );
}

function glry_tags_photo_box( $post ) {
  echo '<div class="glry_products" data-photo="' . esc_attr( $post->ID ) . '"></div>';
}

function glry_tags_post_box( $post ) {
  echo '<div class="glry_products" data-post="' . esc_attr( $post->ID ) . '"></div>';
}

function glry_tags_admin_assets() {
  $screen = get_current_screen();
  if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, array( 'post', 'attachment' ), true ) ) {
    return;
  }
  glry_enqueue_style( 'glry_photo', 'css/photo.css' );
  glry_enqueue_script( 'glry_products', 'js/products.js', array( 'wp-api-fetch' ) );
  if ( $screen->is_block_editor() ) {
    glry_enqueue_script( 'glry_block', 'js/block.js', array( 'glry_products', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks' ) );
  }
}
