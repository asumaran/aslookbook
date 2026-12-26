=== aslookbook ===
Contributors: asumaran
Tags: gallery, lookbook, shoppable, photos, hotspots
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.5.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Shoppable photo galleries. Photos open over the post, each with its own URL and products pinned on the picture.

== Description ==

aslookbook turns the photos of a post into a gallery that opens over the post. You can pin products on each photo with a title, price, store and link.

* The URL changes with each photo, so the back button works and links can be shared.
* A shared photo URL opens that photo on its own page, with links to the post and the whole album.
* Products are placed by clicking on the photo while you edit the post, in the block editor and in the classic editor. Visitors see them as marks on the photo and as a list next to it.
* A page lists every post with a gallery.
* It works with any permalink structure and on phones.
* It does not need WooCommerce and does not connect to any external service.

Photos of drafts, private posts and password-protected posts stay hidden.

The source code is at https://github.com/asumaran/bnw-gallery

== Installation ==

1. Upload the plugin and activate it.
2. Create a post and add a Gallery block, or a gallery in the classic editor.
3. Add the tag "Gallery" to the post. This adds the Launch Gallery button after the content and lists the post in the galleries page, which is the archive of that tag.

== Frequently Asked Questions ==

= How do I pin a product on a photo? =

In the block editor, select a photo of the gallery and click "Products" in its toolbar. In the classic editor, use the "Gallery products" box below the content.

Click on the photo where the product is and fill in the fields. Drag a mark to move it. Products are saved as you edit them and belong to the photo, so they appear in every gallery that uses it.

= Which photos does the gallery show? =

The photos of the galleries in the post, in the same order. A post without galleries shows the images uploaded to it.

= Does it change my theme? =

It uses its own page for the archive of the "gallery" tag, for the albums and for the attachment pages of photos uploaded to a post. The rest of the site keeps your theme.

= Does it sell the products? =

No. Each product links to the store you choose.

== Changelog ==

= 0.5.0 =
* Edit the products of each photo from the post, in the block editor and in the classic editor.
* Drag the marks to move them.
* Show the photos of the galleries in the post, in the same order, including photos uploaded to other posts.
* Open the gallery from photos without a link or linked to the image file.

= 0.4.2 =
* Sanitize each product field as it is read.

= 0.4.1 =
* Use the WordPress template syntax.

= 0.4.0 =
* Rename the plugin to aslookbook.
* Move the REST API to aslookbook/v1.

= 0.3.0 =
* Open the photos over the post, with products pinned on them.
* Support any permalink structure and phones.
