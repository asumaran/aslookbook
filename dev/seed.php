<?php
/**
 * Fills a WordPress Playground site with demo galleries. Run by the blueprints.
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

const DEMO_ALBUMS = array( 'Living Room Ideas', 'Reading Corners', 'Loft Style', 'Small Spaces', 'Bedroom Refresh', 'Desk Setups', 'Work From Home', 'Office Makeover', 'Minimal Desks', 'Afternoon Light', 'Coffee Corners', 'Editor Favorites' );
const DEMO_PHOTOS = 5;

if ( get_term_by( 'slug', 'gallery', 'post_tag' ) ) {
  return;
}

update_option( 'blogname', 'aslookbook' );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%category%/%postname%.html' );

$result = activate_plugin( 'aslookbook/aslookbook.php' );
if ( is_wp_error( $result ) ) {
  throw new Exception( $result->get_error_message() );
}

// Credits in photos/README.md.
function demo_seed_photo( $post_id, $album, $number ) {
  static $photos = null;
  if ( null === $photos ) {
    $photos = json_decode( file_get_contents( __DIR__ . '/photos/photos.json' ), true );
  }
  // Every album starts with a different photo and never repeats one.
  $photo  = $photos[ ( $album - 1 + ( $number - 1 ) * 4 ) % count( $photos ) ];
  $upload = wp_upload_bits( "album-$album-{$photo['file']}", null, file_get_contents( __DIR__ . '/photos/' . $photo['file'] ) );

  $id = wp_insert_attachment(
    array(
      'post_title'     => $photo['title'],
      'post_name'      => "album-$album-photo-$number",
      'post_content'   => $photo['description'],
      'post_mime_type' => 'image/jpeg',
      'menu_order'     => $number,
    ),
    $upload['file'],
    $post_id
  );
  update_post_meta( $id, '_wp_attachment_image_alt', $photo['description'] );
  wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );

  foreach ( $photo['products'] as $product ) {
    add_post_meta(
      $id,
      'glry_tag',
      array(
        'glry_tag_title'     => $product['title'],
        'glry_tag_price'     => $product['price'],
        'glry_tag_via'       => 'Demo Store',
        'glry_tag_link'      => 'https://example.com/',
        'glry_tag_mark_posx' => $product['x'],
        'glry_tag_mark_posy' => $product['y'],
      )
    );
  }
  return $id;
}

foreach ( DEMO_ALBUMS as $index => $name ) {
  $album   = $index + 1;
  $post_id = wp_insert_post(
    array(
      'post_title'   => $name,
      'post_name'    => "demo-album-$album",
      'post_content' => '',
      'post_status'  => 'publish',
      'post_date'    => sprintf( '2024-01-%02d 10:00:00', $album ),
      'tags_input'   => array( 'Gallery' ),
    )
  );
  $images = '';
  for ( $number = 1; $number <= DEMO_PHOTOS; $number++ ) {
    $photo_id = demo_seed_photo( $post_id, $album, $number );
    // Odd albums get a featured image, even ones exercise the first photo fallback.
    if ( 1 === $number && $album % 2 ) {
      set_post_thumbnail( $post_id, $photo_id );
    }
    $images .= sprintf(
      '<!-- wp:image {"id":%1$d,"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/></figure><!-- /wp:image -->',
      $photo_id,
      esc_url( wp_get_attachment_image_url( $photo_id, 'large' ) ),
      esc_attr( get_post_meta( $photo_id, '_wp_attachment_image_alt', true ) )
    );
  }
  // One post uses the shortcode of the classic editor.
  $content = 2 === $album
    ? "Click on a photo, or launch the gallery below.\n\n[gallery link=\"post\" columns=\"5\"]"
    : '<!-- wp:paragraph --><p>Click on a photo, or launch the gallery below.</p><!-- /wp:paragraph --><!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped">' . $images . '</figure><!-- /wp:gallery -->';
  wp_update_post(
    array(
      'ID'           => $post_id,
      'post_content' => $content,
    )
  );
}

flush_rewrite_rules();
