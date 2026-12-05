# PictureSearch for FooGallery Plugin

**Version:** 2.0.4
**Tested up to:** WordPress 7.1
**Author:** Christian Schneider  
**License:** GNU GPL v2 or later

## Description

PictureSearch for FooGallery is a WordPress plugin that integrates FooGallery galleries into the WordPress default search mechanism. When users search your site using the standard WordPress search, results will now include FooGallery galleries and images matching the search term.

### Features

- **Seamless WordPress Integration**: Extends the native WordPress search to include FooGallery galleries
- **Comprehensive Image Search**: Search for images by their titles, descriptions, filenames, and URL paths
- **PictureSearch for FooGallery**: Search for galleries by name and description
- **Smart Matching**: Finds both galleries by their own metadata and by their contained images
- **Performance Optimized**: Uses efficient database queries to minimize performance impact
- **GPL v2 Compliant**: Fully compatible with WordPress standards and open-source principles

## How It Works

The plugin extends WordPress search to find:

1. **Direct Gallery Matches**
   - Galleries with matching titles
   - Galleries with matching descriptions

2. **Image-Based Gallery Matches**
   - Images with matching descriptions (in post_content)
   - Images with matching titles
   - Images with matching filenames (from URL paths)
   - Galleries containing those images

### Search Examples

- Search "Noch kann PKP-Intercity" → Finds the "Alltag in Polen" gallery containing that image
- Search "ak_751nL" → Finds galleries containing the file "ak_751nL.jpg"
- Search "Steam locomotive" → Finds galleries and images with that description

## Requirements

- WordPress 5.0 or higher
- FooGallery plugin (version 1.5 or higher recommended)
- PHP 7.2 or higher

FooGallery must be installed before PictureSearch for FooGallery can be activated. If it is
missing, WordPress will show an activation error.

## Installation

### Method 1: Upload via WordPress Admin

1. Download the plugin as a ZIP file
2. Log in to your WordPress admin panel
3. Navigate to **Plugins → Add New**
4. Click **Upload Plugin**
5. Choose the downloaded ZIP file and click **Install Now**
6. Click **Activate Plugin**

### Method 2: Manual Installation via FTP

1. Extract the plugin ZIP file
2. Upload the `picture-search` directory to `/wp-content/plugins/` via FTP
3. Log in to your WordPress admin panel
4. Navigate to **Plugins**
5. Find "PictureSearch for FooGallery" and click **Activate**

### Method 3: Command Line (WP-CLI)

```bash
wp plugin install /path/to/picture-search.zip
wp plugin activate picture-search
```

## Usage

Once activated, the plugin works automatically with WordPress's default search functionality. 

### How It Works

1. **User Performs Search**: A visitor uses the WordPress search bar or search form
2. **Search Extends to FooGallery**: The plugin automatically extends the search to include FooGallery galleries
3. **Search Image Metadata**: Results include matches in:
   - Gallery titles and descriptions
   - Image captions
   - Image titles
   - Image descriptions
   - Image alt text
4. **Display Results**: Gallery and image results appear in the standard WordPress search results

Gallery results link to a published page or post containing the gallery. If an
image matches, the link opens that image in the gallery's configured lightbox,
including its configured caption. If a gallery is embedded in multiple
published pages or posts, the one with the lowest post ID is used.

### Search Query Examples

The following searches will return results from FooGallery:

- Searching "Noch kann PKP-Intercity" will find the image in "Alltag in Polen (April 2026)" gallery
- Searching "Alltag in Polen" will find the gallery with all its images
- Searching any image description or caption text will locate that image in its gallery

### Optional: Custom Search Shortcode

Include the search form shortcode in your templates or pages:

```
[gallery_search]
```

This displays a dedicated search form for galleries. The legacy
`[foogallery_search]` shortcode remains supported.

## How the Plugin Works

### Database Query Logic

The plugin modifies WordPress search queries to:

1. **Include FooGallery Post Types**: Adds `foogallery` and `foogallery_album` to the search query's post types
2. **Search Image Metadata**: Queries the `postmeta` table for FooGallery attachment metadata:
   - `foogallery_attachment_*_caption`
   - `foogallery_attachment_*_title`
   - `foogallery_attachment_*_description`
   - `foogallery_attachment_*_alt`

### Database Schema

FooGallery stores image information as post metadata using the pattern:
```
foogallery_attachment_{image_id}_{field_name}
```

Where field names include:
- `caption`: Image caption text
- `title`: Image title
- `description`: Image description
- `alt`: Alt text for accessibility

## Configuration

The plugin requires no configuration. Once activated, it integrates automatically with:

- WordPress default search form (`[wp_searchform]`)
- Theme search functionality
- Search page template
- WP REST API search endpoints

## Troubleshooting

### No FooGallery results appearing

1. **Verify FooGallery is installed**: Go to **Plugins** and confirm FooGallery is active
2. **Check gallery publish status**: Ensure galleries are marked as "Publish" (not Draft)
3. **Clear WordPress cache**: If using a caching plugin, clear the cache
4. **Verify image metadata**: Check that images have captions or descriptions

### Search performance issues

If search is slow:

1. **Check database size**: Large databases with many images may require optimization
2. **Enable database indexes**: Ensure postmeta indexes are properly configured
3. **Consider search filters**: Use WordPress plugins to filter search results

### Gallery not showing in search

1. Navigate to the gallery in WordPress admin
2. Verify the gallery status is "Publish"
3. Check the gallery URL is accessible publicly
4. Ensure images have metadata (caption, description, etc.)

## Plugin Hooks & Filters

Developers can extend the plugin using these hooks:

### Filters

```php
// Modify search post types
apply_filters( 'foogallery_search_post_types', $post_types );

// Modify search term before query
apply_filters( 'foogallery_search_term', $search_term );
```

### Actions

```php
// Before FooPictureSearch for FooGallery is performed
do_action( 'foogallery_search_before_query', $search_term );

// After FooGallery results are retrieved
do_action( 'foogallery_search_after_query', $results );
```

## Code Examples

### Get PictureSearch for FooGallery Results Programmatically

```php
$picture_search = Picture_Search::get_instance();
$results = $picture_search->get_picture_search_results( 'search term' );

foreach ( $results as $gallery ) {
    echo 'Gallery: ' . $gallery->post_title;
    $matching_images = $picture_search->get_matching_images(
        $gallery->ID,
        'search term'
    );
    foreach ( $matching_images as $image ) {
        echo 'Matching field: ' . $image->meta_key;
    }
}
```

## Development

### Code Standards

This plugin follows:
- WordPress Coding Standards
- PHP PSR-2 naming conventions
- WordPress Security best practices (sanitization, escaping, nonces)

### File Structure

```
picture-search/
├── picture-search.php             # Main plugin file
├── includes/
│   └── class-picture-search.php   # Main search class
├── assets/
│   └── js/
│       └── picture-search.js      # JavaScript
├── LICENSE                         # GPL v2 License
├── README.md                       # This file
└── languages/                      # Translation files
```

## License

This plugin is licensed under the GNU General Public License v2 or later. See the LICENSE file for details.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## Support & Contribution

### Reporting Issues

If you find a bug, please report it with:
- WordPress version
- PHP version
- FooGallery version
- Steps to reproduce
- Expected vs actual behavior

### Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Test your changes
4. Submit a pull request with a clear description

## Changelog

### Version 2.0
- Complete rewrite for better WordPress integration
- Improved search query logic
- Better code documentation
- GPL v2 license header
- Enhanced security with proper escaping and sanitization
- Support for FooGallery image metadata search
- Added text domain for translations

### Version 1.3
- Initial stable release
- Basic FooGallery integration
- WordPress search extension

## Credits

**Author:** Christian Schneider  
**Website:** 

## References

- [FooGallery Plugin](https://www.foogallery.com)
- [WordPress Search Documentation](https://developer.wordpress.org/plugins/users/working-with-search/)
- [WordPress Security Handbook](https://developer.wordpress.org/plugins/security/)
