<?php
/**
 * Plugin Name: aslookbook
 * Plugin URI: https://github.com/asumaran/bnw-gallery
 * Description: Shoppable photo galleries. Photos open over the post, each with its own URL and products pinned on the picture.
 * Version: 0.5.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Alfredo Sumaran
 * Author URI: https://github.com/asumaran
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/helpers.php';
require __DIR__ . '/tags.php';
require __DIR__ . '/api.php';

// Must run on every request, otherwise the next rewrite flush drops the album URLs.
add_action( 'init', 'glry_add_endpoint' );
// Changing the permalinks clears the endpoints right before flushing the rules.
add_action( 'permalink_structure_changed', 'glry_add_endpoint' );
add_filter( 'pre_option_wp_attachment_pages_enabled', 'glry_enable_photo_pages' );
add_filter( 'template_include', 'glry_template', 99 );
add_action( 'wp_enqueue_scripts', 'glry_enqueue_assets' );
add_filter( 'the_content', 'glry_add_launch_button' );
add_filter( 'wp_get_attachment_image_attributes', 'glry_add_photo_id', 10, 2 );

register_activation_hook( __FILE__, 'glry_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

function glry_add_endpoint() {
  add_rewrite_endpoint( 'album', EP_PERMALINK );
}

function glry_activate() {
  glry_add_endpoint();
  flush_rewrite_rules();
}

/**
 * WordPress 6.4+ redirects attachment pages to the file on new sites. Keep them
 * for the photos this plugin displays, whatever the site setting is.
 */
function glry_enable_photo_pages( $value ) {
  if ( did_action( 'wp' ) && is_attachment() && glry_is_photo( get_queried_object() ) ) {
    return '1';
  }
  return $value;
}

/**
 * The gallery page being requested, or null when the theme should handle it.
 */
function glry_current_view() {
  if ( is_tag( 'gallery' ) ) {
    return array(
      'type'  => 'gallery',
      'paged' => max( 1, (int) get_query_var( 'paged' ) ),
    );
  }

  $post = get_queried_object();
  if ( is_attachment() && glry_is_photo( $post ) ) {
    return array(
      'type'  => 'photo',
      'album' => $post->post_parent,
      'photo' => $post->ID,
    );
  }
  if ( is_singular( 'post' ) && null !== get_query_var( 'album', null ) && glry_can_view_album( $post ) ) {
    $photo_id = (int) get_query_var( 'album' );
    if ( $photo_id && in_array( $photo_id, wp_list_pluck( glry_get_photos( $post->ID ), 'ID' ), true ) ) {
      return array(
        'type'  => 'photo',
        'album' => $post->ID,
        'photo' => $photo_id,
      );
    }
    return array(
      'type'  => 'album',
      'album' => $post->ID,
    );
  }
  return null;
}

function glry_template( $template ) {
  return glry_current_view() ? __DIR__ . '/template/template.php' : $template;
}

function glry_enqueue_assets() {
  $view = glry_current_view();

  if ( $view ) {
    glry_enqueue_style( 'glry_css', 'css/style.css' );
    glry_enqueue_style( 'glry_photo', 'css/photo.css' );
    glry_enqueue_script( 'glry_photo', 'js/photo.js' );
    glry_enqueue_script( 'glry_scripts', 'js/scripts.js', array( 'jquery', 'underscore', 'backbone', 'wp-util', 'glry_photo' ) );
    glry_add_script_data(
      'glry_scripts',
      'GLRY_data',
      array(
        'albums_api'    => rest_url( 'aslookbook/v1/albums/' ),
        'galleries_api' => rest_url( 'aslookbook/v1/galleries' ),
        'galleries_url' => glry_galleries_url(),
        'view'          => $view,
        'data'          => 'gallery' === $view['type'] ? glry_get_galleries( $view['paged'] ) : glry_get_album( get_post( $view['album'] ) ),
      )
    );
    return;
  }

  $post = get_queried_object();
  if ( ! is_singular( 'post' ) || ! glry_can_view_album( $post ) ) {
    return;
  }
  $album = glry_get_album( $post );
  if ( ! $album['photos'] ) {
    return;
  }
  glry_enqueue_style( 'glry_photo', 'css/photo.css' );
  glry_enqueue_style( 'glry_embed', 'css/embed.css' );
  glry_enqueue_script( 'glry_photo', 'js/photo.js' );
  glry_enqueue_script( 'glry_embed', 'js/embed.js', array( 'glry_photo' ) );
  glry_add_script_data(
    'glry_embed',
    'GLRY_embed',
    array(
      'galleries_url' => glry_galleries_url(),
      'album'         => $album,
    )
  );
}

// Image blocks already have their ID in a class, the [gallery] shortcode does not.
function glry_add_photo_id( $attributes, $attachment ) {
  if ( is_singular( 'post' ) ) {
    $attributes['data-glry-photo'] = $attachment->ID;
  }
  return $attributes;
}

function glry_add_launch_button( $content ) {
  if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || ! has_tag( 'gallery' ) ) {
    return $content;
  }
  $post = get_post();
  if ( ! glry_can_view_album( $post ) || ! glry_get_photos( $post->ID ) ) {
    return $content;
  }
  return $content . '<p class="glry_launch_wrap"><a class="glry_launch" href="' . esc_url( glry_album_url( $post ) ) . '">Launch Gallery</a></p>';
}
