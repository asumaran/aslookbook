<?php
defined( 'ABSPATH' ) || exit;

function glry_plugin_url( $path ) {
  return plugins_url( $path, __FILE__ );
}

// Changes with the file, so browsers never keep an old copy.
function glry_asset_version( $path ) {
  return (string) filemtime( __DIR__ . '/' . $path );
}

function glry_enqueue_style( $handle, $path ) {
  wp_enqueue_style( $handle, glry_plugin_url( $path ), array(), glry_asset_version( $path ) );
}

function glry_enqueue_script( $handle, $path, $dependencies = array() ) {
  wp_enqueue_script( $handle, glry_plugin_url( $path ), $dependencies, glry_asset_version( $path ), true );
}

function glry_add_script_data( $handle, $name, $data ) {
  wp_add_inline_script( $handle, 'var ' . $name . ' = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

/**
 * Drafts, private posts and posts whose password was not entered are never shown.
 */
function glry_can_view_album( $post ) {
  return $post instanceof WP_Post
    && 'post' === $post->post_type
    && is_post_publicly_viewable( $post )
    && ! post_password_required( $post );
}

// An image attached to a post that visitors can see.
function glry_is_photo( $post ) {
  return $post instanceof WP_Post
    && 'attachment' === $post->post_type
    && $post->post_parent
    && wp_attachment_is_image( $post->ID )
    && glry_can_view_album( get_post( $post->post_parent ) );
}

// Same order as the [gallery] shortcode.
function glry_get_photos( $post_id ) {
  return get_posts(
    array(
      'post_parent'    => $post_id,
      'post_type'      => 'attachment',
      'post_status'    => 'inherit',
      'post_mime_type' => 'image',
      'orderby'        => array(
        'menu_order' => 'ASC',
        'ID'         => 'ASC',
      ),
      'numberposts'    => -1,
    )
  );
}

function glry_album_url( $post ) {
  $permalink = get_permalink( $post );
  if ( ! get_option( 'permalink_structure' ) ) {
    return add_query_arg( 'album', '1', $permalink );
  }
  return user_trailingslashit( trailingslashit( $permalink ) . 'album' );
}

function glry_galleries_url( $paged = 1 ) {
  $url = get_term_link( 'gallery', 'post_tag' );
  if ( is_wp_error( $url ) ) {
    return home_url( '/' );
  }
  if ( $paged < 2 ) {
    return $url;
  }
  if ( ! get_option( 'permalink_structure' ) ) {
    return add_query_arg( 'paged', $paged, $url );
  }
  return user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged, 'paged' );
}
