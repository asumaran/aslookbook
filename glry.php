<?php
/*
Plugin Name: BnW Gallery
Description: Gallery
Version: 0.1
Author: Bell & Whistle
Author URI: http://www.bell-n-whistle.com/
*/


// Plugin helpers
include('helpers.php');

// Product marks
include('tags.php');

// Add plugin CSS & Javascript
add_action('template_redirect', 'glry_add_assets');
add_action('wp_enqueue_scripts', 'glry_add_embed_assets');

// Launch Gallery button after the post content
add_filter('the_content', 'glry_add_launch_button');

// Put in header gallery information in json format
add_action('wp_head', 'add_gallery_data');

// Custom template
add_filter( 'attachment_template', 'glry_image_template');
add_filter( 'tag_template', 'glry_tag_template' );
add_filter( 'single_template', 'glry_single_template' );

// Custom Permalink
add_filter( 'query_vars', 'add_query_vars' );
// add_action( 'generate_rewrite_rules', 'my_rewrite_rules' );

// Must run on every request, otherwise the next rewrite flush drops the album URLs
add_action( 'init', 'glry_add_endpoint' );

register_activation_hook( __FILE__, 'glry_activation');


function glry_add_endpoint()
{
  add_rewrite_endpoint('album', EP_PERMALINK);
}

function glry_activation()
{
  global $wp_rewrite;

  glry_add_endpoint();

  $wp_rewrite->flush_rules();
}


function add_gallery_data()
{
  $gallery_data = array(
            'base_dir'      => glry_plugin_url('/'),
            'glry_base_url'   => get_bloginfo('home')
          );
  echo '<script> var GLRY_data = '.json_encode($gallery_data).'; </script>';
}

function glry_add_assets()
{
  global $wp_query;

  if( is_attachment() or is_tag('gallery') or isset( $wp_query->query['album'] ) )
  {
    // CSS
    wp_enqueue_style('glry_css', glry_plugin_url('css/style.css') );

    wp_enqueue_style( 'twentytwelve-style', glry_plugin_url('css/blank.css') );
    wp_enqueue_style( 'twentytwelve-fonts', glry_plugin_url('css/blank.css') );

    // JS
    wp_deregister_script( 'comment-reply' );
    wp_deregister_script( 'jquery' );
    wp_register_script( 'jquery', glry_plugin_url('js/jquery.js') );
    wp_enqueue_script( 'jquery' );

    wp_register_script( 'glry_libs', glry_plugin_url('js/libs.js'), array( 'jquery' ) );
    wp_enqueue_script( 'glry_libs' );

    glry_add_tags_assets();

    wp_register_script( 'glry_scripts', glry_plugin_url('js/scripts.js'), array( 'jquery', 'glry_libs', 'glry_tags' ), glry_asset_version('js/scripts.js') );
    wp_enqueue_script( 'glry_scripts' );
  }
}

function glry_add_tags_assets()
{
  wp_enqueue_style( 'glry_tags', glry_plugin_url('css/tags.css'), array(), glry_asset_version('css/tags.css') );
  wp_enqueue_script( 'glry_tags', glry_plugin_url('js/tags.js'), array(), glry_asset_version('js/tags.js') );
}

function glry_add_launch_button( $content )
{
  if( ! is_singular('post') or ! in_the_loop() or ! is_main_query() or ! has_tag('gallery') or ! get_attached_media('image') )
  {
    return $content;
  }

  return $content.'<p class="glry_launch_wrap"><a class="glry_launch" href="'.esc_url( get_permalink().'/album' ).'">Launch Gallery</a></p>';
}

// Open the photos of a post in a dialog over the post itself
function glry_add_embed_assets()
{
  if( ! is_singular('post') or get_query_var( 'album', null ) !== null )
  {
    return;
  }

  $post = get_queried_object();
  $galleries_url = get_term_link('gallery', 'post_tag');

  $data = array(
            'api_url'       => add_query_arg( array( 'action' => 'get_album', 'albumname' => $post->post_name ), glry_plugin_url('api.php') ),
            'post_url'      => get_permalink($post),
            'galleries_url' => is_wp_error($galleries_url) ? home_url('/') : $galleries_url
          );

  glry_add_tags_assets();
  wp_enqueue_style( 'glry_embed', glry_plugin_url('css/embed.css'), array(), glry_asset_version('css/embed.css') );
  wp_enqueue_script( 'glry_embed', glry_plugin_url('js/embed.js'), array( 'glry_tags' ), glry_asset_version('js/embed.js'), true );
  wp_add_inline_script( 'glry_embed', 'var GLRY_embed = '.wp_json_encode($data).';', 'before' );
}

function glry_image_template($single_template)
{
  global $post, $query;

  if($post->post_type == 'attachment')
  {
     $single_template = dirname( __FILE__ ) . '/template/template.php';
     // $single_template = dirname( __FILE__ ) . '/template/attachment.php';
  }
  return $single_template;
}


function glry_tag_template( $template_file )
{
    global $post;

  $tag = get_queried_object();

     if ( is_tag ( 'gallery' ) ) {
    $template_file = dirname( __FILE__ ) . '/template/template.php';
    // $template_file = dirname( __FILE__ ) . '/template/tag.php';
     }

     return $template_file;
}


function glry_single_template( $template_file )
{
    global $wp_query;

  $tag = get_queried_object();

     if(isset( $wp_query->query['album'] )){
    $template_file = dirname( __FILE__ ) . '/template/template.php';
    // $template_file = dirname( __FILE__ ) . '/template/gallery.php';
     }

     return $template_file;
}


/* Modificamos permalink */
function add_query_vars($vars)
{
  $vars[] = 'album';
  return $vars;
}
