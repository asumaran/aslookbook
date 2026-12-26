<?php
/**
 * Product marks: products pinned on a photo. Each one is a `glry_tag` meta row
 * of the attachment, with its position stored as a percentage of the image.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_attachment', 'glry_tags_add_meta_box' );
add_action( 'admin_enqueue_scripts', 'glry_tags_admin_assets' );
add_action( 'edit_attachment', 'glry_tags_save' );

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

function glry_tags_add_meta_box( $post ) {
  if ( wp_attachment_is_image( $post->ID ) ) {
    add_meta_box( 'glry_tags', 'Gallery products', 'glry_tags_meta_box', null, 'normal', 'high' );
  }
}

function glry_tags_admin_assets() {
  $screen = get_current_screen();
  if ( ! $screen || 'attachment' !== $screen->id ) {
    return;
  }
  glry_enqueue_style( 'glry_photo', 'css/photo.css' );
  glry_enqueue_script( 'glry_admin_tags', 'js/admin-tags.js' );
}

function glry_tags_meta_box( $post ) {
  wp_nonce_field( 'glry_tags_save', 'glry_tags_nonce' );
  $image = wp_get_attachment_image_src( $post->ID, 'large' );
  ?>
  <p>Click on the photo to add a product. Products without a title are removed when you save.</p>
  <div id="glry_tags_editor" data-tags="<?php echo esc_attr( wp_json_encode( glry_get_tags( $post->ID ) ) ); ?>">
    <div class="glry_marked"><img src="<?php echo esc_url( $image[0] ); ?>" alt="" style="cursor: crosshair"></div>
    <div class="glry_tag_rows"></div>
  </div>
  <?php
}

function glry_tags_save( $post_id ) {
  if ( ! isset( $_POST['glry_tags_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['glry_tags_nonce'] ) ), 'glry_tags_save' ) ) {
    return;
  }
  if ( ! current_user_can( 'edit_post', $post_id ) ) {
    return;
  }

  // One list per field, all with the same keys. Links have their own function
  // because sanitize_text_field() removes the encoded characters of a URL.
  $fields = array(
    'glry_tag_title'     => isset( $_POST['glry_tag_title'] ) ? map_deep( wp_unslash( $_POST['glry_tag_title'] ), 'sanitize_text_field' ) : array(),
    'glry_tag_price'     => isset( $_POST['glry_tag_price'] ) ? map_deep( wp_unslash( $_POST['glry_tag_price'] ), 'sanitize_text_field' ) : array(),
    'glry_tag_via'       => isset( $_POST['glry_tag_via'] ) ? map_deep( wp_unslash( $_POST['glry_tag_via'] ), 'sanitize_text_field' ) : array(),
    'glry_tag_link'      => isset( $_POST['glry_tag_link'] ) ? map_deep( wp_unslash( $_POST['glry_tag_link'] ), 'esc_url_raw' ) : array(),
    'glry_tag_mark_posx' => isset( $_POST['glry_tag_mark_posx'] ) ? map_deep( wp_unslash( $_POST['glry_tag_mark_posx'] ), 'sanitize_text_field' ) : array(),
    'glry_tag_mark_posy' => isset( $_POST['glry_tag_mark_posy'] ) ? map_deep( wp_unslash( $_POST['glry_tag_mark_posy'] ), 'sanitize_text_field' ) : array(),
  );
  $tags = array();
  foreach ( $fields as $name => $values ) {
    foreach ( (array) $values as $index => $value ) {
      $tags[ $index ][ $name ] = $value;
    }
  }

  delete_post_meta( $post_id, 'glry_tag' );
  foreach ( array_filter( array_map( 'glry_tags_sanitize', $tags ) ) as $tag ) {
    add_post_meta( $post_id, 'glry_tag', wp_slash( $tag ) );
  }
}
