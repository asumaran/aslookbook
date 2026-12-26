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

// An image shown in the gallery of the post it was uploaded to.
function glry_is_photo( $post ) {
  return $post instanceof WP_Post
    && 'attachment' === $post->post_type
    && $post->post_parent
    && glry_can_view_album( get_post( $post->post_parent ) )
    && in_array( $post->ID, wp_list_pluck( glry_get_photos( $post->post_parent ), 'ID' ), true );
}

/**
 * Photos of the galleries in the content, in the same order. A post without
 * galleries uses the images uploaded to it.
 */
function glry_get_photos( $post_id, $content = null ) {
  if ( null === $content ) {
    $content = get_post_field( 'post_content', $post_id, 'raw' );
  }
  $ids = glry_get_gallery_ids( parse_blocks( $content ), $post_id );
  if ( null === $ids ) {
    $ids = glry_get_uploaded_ids( $post_id );
  }
  $ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
  if ( ! $ids ) {
    return array();
  }
  return get_posts(
    array(
      'post__in'       => $ids,
      'post_type'      => 'attachment',
      'post_status'    => 'inherit',
      'post_mime_type' => 'image',
      'orderby'        => 'post__in',
      'numberposts'    => -1,
    )
  );
}

// IDs of every gallery block and [gallery] shortcode, or null when there are none.
function glry_get_gallery_ids( $blocks, $post_id ) {
  $ids = null;
  foreach ( $blocks as $block ) {
    if ( 'core/gallery' === $block['blockName'] ) {
      // Before WordPress 5.9 the block kept its images in an attribute.
      $found = isset( $block['attrs']['ids'] ) ? (array) $block['attrs']['ids'] : array();
      foreach ( $block['innerBlocks'] as $image ) {
        if ( isset( $image['attrs']['id'] ) ) {
          $found[] = $image['attrs']['id'];
        }
      }
    } elseif ( $block['innerBlocks'] ) {
      $found = glry_get_gallery_ids( $block['innerBlocks'], $post_id );
    } else {
      $found = glry_get_shortcode_ids( $block['innerHTML'], $post_id );
    }
    if ( null !== $found ) {
      $ids = array_merge( (array) $ids, $found );
    }
  }
  return $ids;
}

function glry_get_shortcode_ids( $content, $post_id ) {
  if ( ! preg_match_all( '/' . get_shortcode_regex( array( 'gallery' ) ) . '/s', $content, $matches ) ) {
    return null;
  }
  $ids = array();
  foreach ( $matches[3] as $text ) {
    $atts = (array) shortcode_parse_atts( $text );
    if ( ! empty( $atts['ids'] ) ) {
      $ids = array_merge( $ids, wp_parse_id_list( $atts['ids'] ) );
    } else {
      $ids = array_merge( $ids, glry_get_uploaded_ids( empty( $atts['id'] ) ? $post_id : (int) $atts['id'] ) );
    }
  }
  return $ids;
}

// Same order as the [gallery] shortcode.
function glry_get_uploaded_ids( $post_id ) {
  if ( ! $post_id ) {
    return array();
  }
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
      'fields'         => 'ids',
    )
  );
}

// `$photo_id` opens the album in that photo.
function glry_album_url( $post, $photo_id = 0 ) {
  $permalink = get_permalink( $post );
  if ( ! get_option( 'permalink_structure' ) ) {
    return add_query_arg( 'album', $photo_id ? $photo_id : 'all', $permalink );
  }
  return user_trailingslashit( trailingslashit( $permalink ) . 'album' . ( $photo_id ? '/' . $photo_id : '' ) );
}

// The page of a photo belongs to the post it was uploaded to. Other posts use their album.
function glry_photo_url( $photo, $post ) {
  return $photo->post_parent === $post->ID ? get_permalink( $photo ) : glry_album_url( $post, $photo->ID );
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
