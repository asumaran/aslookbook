<?php
/**
 * Seeds the local WordPress with demo galleries. Run by dev/blueprint.json.
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

const BNW_ALBUMS = 12;
const BNW_PHOTOS = 5;

if ( get_term_by( 'slug', 'gallery', 'post_tag' ) ) {
  return;
}

// New installs disable attachment pages since WordPress 6.4, the plugin needs them.
update_option( 'wp_attachment_pages_enabled', 1 );
update_option( 'blogname', 'BnW Gallery' );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%category%/%postname%.html' );

$result = activate_plugin( 'bnw-gallery/glry.php' );
if ( is_wp_error( $result ) ) {
  throw new Exception( $result->get_error_message() );
}

function bnw_seed_photo( $post_id, $album, $number ) {
  $image = imagecreatetruecolor( 1200, 800 );
  $shade = 30 + ( $album * 37 + $number * 29 ) % 150;
  imagefill( $image, 0, 0, imagecolorallocate( $image, $shade, $shade, $shade ) );
  for ( $i = 0; $i < 6; $i++ ) {
    $tone = min( 255, $shade + 12 * ( $i + 1 ) );
    $size = 700 - $i * 100;
    imagefilledellipse( $image, 200 * $number, 400, $size, $size, imagecolorallocate( $image, $tone, $tone, $tone ) );
  }
  imagestring( $image, 5, 40, 40, "Album $album / Photo $number", imagecolorallocate( $image, 255, 255, 255 ) );
  ob_start();
  imagejpeg( $image, null, 85 );
  $upload = wp_upload_bits( "album-$album-photo-$number.jpg", null, ob_get_clean() );

  $id = wp_insert_attachment(
    array(
      'post_title'     => "Album $album photo $number",
      'post_content'   => "Description of photo $number in album $album.",
      'post_mime_type' => 'image/jpeg',
      'menu_order'     => $number,
    ),
    $upload['file'],
    $post_id
  );
  wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
  return $id;
}

for ( $album = 1; $album <= BNW_ALBUMS; $album++ ) {
  $post_id = wp_insert_post(
    array(
      'post_title'   => "Demo album $album",
      'post_content' => "Demo post for album $album.\n\n[gallery link=\"post\" columns=\"5\"]",
      'post_status'  => 'publish',
      'post_date'    => sprintf( '2024-01-%02d 10:00:00', $album ),
      'tags_input'   => array( 'Gallery' ),
    )
  );
  for ( $number = 1; $number <= BNW_PHOTOS; $number++ ) {
    $photo_id = bnw_seed_photo( $post_id, $album, $number );
    if ( $number <= 2 ) {
      foreach ( array( array( 'Leather Tote', '$900', 16.6 * $number, 50 ), array( 'Snakeskin Clutch', '$450', 75, 80 ) ) as $product ) {
        add_post_meta(
          $photo_id,
          'glry_tag',
          array(
            'glry_tag_title'     => $product[0],
            'glry_tag_price'     => $product[1],
            'glry_tag_via'       => 'Demo Store',
            'glry_tag_link'      => 'https://example.com/',
            'glry_tag_mark_posx' => $product[2],
            'glry_tag_mark_posy' => $product[3],
          )
        );
      }
    }
    // Odd albums get a featured image, even ones exercise the first photo fallback.
    if ( 1 === $number && $album % 2 ) {
      set_post_thumbnail( $post_id, $photo_id );
    }
  }
}

flush_rewrite_rules();
