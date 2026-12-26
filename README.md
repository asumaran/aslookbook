# aslookbook

A WordPress plugin that opens the photos of a post in a gallery over the post. Each photo has its own URL, and you can pin products on it with a price and a link to the store.

**[Try the demo in your browser](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/asumaran/bnw-gallery/master/dev/demo.json)**. It runs a full WordPress with [WordPress Playground](https://wordpress.org/playground/), already logged in as admin. Nothing to install, and closing the tab deletes it.

![A photo with two products pinned on it, open over a post](docs/gallery.png)

<p align="center">
  <a href="docs/editor.png"><img src="docs/editor.png" width="360" alt="A photo selected in the block editor, with the Products button in its toolbar"></a>
  <a href="docs/products.png"><img src="docs/products.png" width="360" alt="Editing the products pinned on a photo"></a>
  <br>
  <sub>Select a photo in the block editor, click Products and pin them on the picture.</sub>
</p>

## Features

- The gallery opens over the post. The URL changes with each photo, so the back button works and links can be shared.
- Opening a shared photo URL shows that photo on its own page, with links to the post and the whole album.
- Products have a title, price, store and link. You place them by clicking on the photo while you edit the post.
- Works with the block editor and the classic editor.
- A page lists every post with a gallery.
- Works with any permalink structure and on phones.

## Requirements

WordPress 6.0 and PHP 7.4, or newer.

## Installation

1. Download `aslookbook.zip` from the [latest release](https://github.com/asumaran/bnw-gallery/releases/latest).
2. In WordPress, go to Plugins > Add New > Upload Plugin, choose the file and activate it.

## Usage

1. Create a post and add a Gallery block, or a gallery in the classic editor.
2. Add the tag `Gallery` to the post. This adds the Launch Gallery button after the content and lists the post in `/tag/gallery/`.

To pin products in the block editor, select a photo of the gallery and click "Products" in its toolbar. In the classic editor, use the "Gallery products" box below the content. Click on the photo where the product is and fill in the fields. Drag a mark to move it.

Products are saved as you edit them. They belong to the photo, so they appear in every gallery that uses it.

The gallery shows the photos of the galleries in the post, in the same order. A post without galleries shows the images uploaded to it. Photos of drafts, private posts and password-protected posts stay hidden.

## Development

You need Node.js. PHP, MySQL and Docker are not required.

```sh
npm start      # WordPress with demo galleries on http://127.0.0.1:9400/tag/gallery/
npm run build  # aslookbook.zip from the last commit
```

Log in at `/wp-admin/` with `admin` and `password`. Every start creates the site again, so changes made in it are lost.

## Changelog

### 0.5.0

- Edit the products of each photo from the post, in the block editor and in the classic editor
- Drag the marks to move them
- Show the photos of the galleries in the post, in the same order, including photos uploaded to other posts
- Open the gallery from photos without a link or linked to the image file

### 0.4.2

- Sanitize each product field as it is read

### 0.4.1

- Use the WordPress template syntax

### 0.4.0

- Rename the plugin from BnW Gallery to aslookbook. To update from 0.3.0, install the new one and delete the old one. Photos, products and URLs stay the same
- The REST API moves to `aslookbook/v1`

### 0.3.0

- Open the photos over the post, with one URL per photo
- Pin products on the photos
- Add the Launch Gallery button
- Support any permalink structure
- Support phones
- Show loading and error messages
- Stop showing photos of drafts, private posts and password-protected posts
- List only posts tagged Gallery
- Replace `api.php` with REST API routes
- Use the jQuery, Underscore and Backbone included in WordPress
- WP-PageNavi is no longer needed
- Require WordPress 6.0 and PHP 7.4

### 0.2

- Compatible with the latest version of WordPress

### 0.1

- First release

## License

[GPLv3](licence.html). Created by [@asumaran](https://github.com/asumaran), originally at [Bell & Whistle](https://github.com/BellandWhistle).
