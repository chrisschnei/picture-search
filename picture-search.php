<?php
/**
 * Plugin Name: PictureSearch for FooGallery
 * Plugin URI:
 * Description: Integrates FooGallery galleries into the WordPress default search. Search for images by name and description.
 * Version: 2.0.4
 * Author: Christian Schneider
 * Author URI: 
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: picture-search
 * Domain Path: /languages
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along
 * with this program; if not, write to the Free Software Foundation, Inc.,
 * 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PICTURE_SEARCH_VERSION', '2.0.4' );
define( 'PICTURE_SEARCH_PATH', plugin_dir_path( __FILE__ ) );
define( 'PICTURE_SEARCH_URL', plugin_dir_url( __FILE__ ) );

class Picture_Search_Plugin {
	private static $instance = null;

	public static function get_instance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
		register_activation_hook( __FILE__, array( $this, 'check_foogallery_dependency' ) );
	}

	public function check_foogallery_dependency() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( array_keys( get_plugins() ) as $plugin_file ) {
			if ( strpos( $plugin_file, 'foogallery/' ) === 0 ) {
				return;
			}
		}

		wp_die(
			esc_html__( 'PictureSearch for FooGallery requires FooGallery to be installed before it can be activated.', 'picture-search' ),
			'',
			array( 'back_link' => true )
		);
	}

	public function init() {
		if ( class_exists( 'FooGallery' ) ) {
			$this->includes();
			$this->hooks();
		} else {
			add_action( 'admin_notices', array( $this, 'missing_foogallery_notice' ) );
		}
	}

	private function includes() {
		require_once PICTURE_SEARCH_PATH . 'includes/class-picture-search.php';
	}

	private function hooks() {
		add_action( 'init', array( $this, 'register_search_shortcode' ) );
		add_action( 'template_redirect', array( $this, 'handle_gallery_redirect' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_filter( 'pre_get_posts', array( $this, 'search_foogallery_galleries' ) );
		add_filter( 'posts_where', array( $this, 'search_foogallery_content' ), 10, 2 );
		add_filter( 'the_posts', array( $this, 'filter_empty_search_results' ), 10, 2 );
		add_filter( 'post_class', array( $this, 'remove_gallery_search_classes' ) );
		add_filter( 'post_link', array( $this, 'modify_gallery_search_link' ), 10, 2 );
		add_filter( 'post_type_link', array( $this, 'modify_gallery_search_link' ), 10, 2 );
	}

	public function register_search_shortcode() {
		add_shortcode( 'picture_search', array( Picture_Search::get_instance(), 'render_search_form' ) );
		add_shortcode( 'gallery_search', array( Picture_Search::get_instance(), 'render_search_form' ) );
		add_shortcode( 'foogallery_search', array( Picture_Search::get_instance(), 'render_search_form' ) );
	}

	public function handle_gallery_redirect() {
		// Public, read-only redirect links; a nonce is not applicable.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['foogallery'] ) ) {
			$gallery_slug = sanitize_text_field( wp_unslash( $_GET['foogallery'] ) );
			$gallery = $this->get_gallery_by_slug( $gallery_slug );

			if ( $gallery ) {
				// Get the page that contains this gallery
				$page_with_gallery = $this->get_page_with_gallery( $gallery->ID );
				
				if ( $page_with_gallery ) {
					$redirect_url = get_permalink( $page_with_gallery );
					
					// Add image index parameter if provided
					if ( isset( $_GET['image'] ) && is_string( $_GET['image'] ) ) {
						$image_index = sanitize_text_field( wp_unslash( $_GET['image'] ) );
						// Reject values changed by sanitization rather than accepting a modified index.
						if ( $_GET['image'] === $image_index && ctype_digit( $image_index ) ) {
							$redirect_url = add_query_arg( 'foogallery-image', $image_index, $redirect_url );
							$redirect_url = add_query_arg( 'foogallery-id', $gallery->ID, $redirect_url );
						}
					}
					
					wp_safe_redirect( $redirect_url );
					exit;
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	private function get_gallery_by_slug( $slug ) {
		global $wpdb;

		return $this->cached_query(
			'gallery-slug',
			$slug,
			static function () use ( $wpdb, $slug ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached by cached_query().
				return $wpdb->get_row(
					$wpdb->prepare(
						"SELECT ID, post_name FROM {$wpdb->posts}
						WHERE post_type = 'foogallery'
						AND post_status = 'publish'
						AND post_name = %s
						LIMIT 1",
						$slug
					)
				);
			}
		);
	}

	private function cached_query( $type, $args, $callback ) {
		$key    = $type . ':' . md5( serialize( array(
			$args,
			wp_cache_get_last_changed( 'picture-search-query' ),
		) ) );
		$cached = wp_cache_get( $key, 'picture-search-query' );
		if ( is_array( $cached ) && array_key_exists( 'value', $cached ) ) {
			return $cached['value'];
		}

		$value = $callback();
		wp_cache_set( $key, array( 'value' => $value ), 'picture-search-query' );
		return $value;
	}

	private function get_page_with_gallery( $gallery_id ) {
		global $wpdb;

		$pages = $this->cached_query(
			'gallery-pages',
			$gallery_id,
			static function () use ( $wpdb, $gallery_id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached by cached_query().
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT p.ID, p.post_content FROM {$wpdb->posts} p
						WHERE p.post_type IN ('page', 'post')
						AND p.post_status = 'publish'
						AND p.post_content LIKE %s
						AND p.post_content LIKE %s
						ORDER BY p.ID ASC",
						'%' . $wpdb->esc_like( 'foogallery' ) . '%',
						'%' . $wpdb->esc_like( (string) $gallery_id ) . '%'
					)
				);
			}
		);

		foreach ( $pages as $page ) {
			if ( $this->blocks_contain_gallery( parse_blocks( $page->post_content ), $gallery_id ) ) {
				return $page;
			}
			if ( preg_match_all( '/' . get_shortcode_regex( array( 'foogallery' ) ) . '/s', $page->post_content, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $match ) {
					if ( $match[1] === '[' && $match[6] === ']' ) {
						continue;
					}
					$attributes = shortcode_parse_atts( $match[3] );
					if ( isset( $attributes['id'] ) && (string) $attributes['id'] === (string) $gallery_id ) {
						return $page;
					}
				}
			}
		}

		return $this->cached_query(
			'gallery-page-meta',
			$gallery_id,
			static function () use ( $wpdb, $gallery_id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached by cached_query().
				return $wpdb->get_row(
					$wpdb->prepare(
						"SELECT DISTINCT p.ID FROM {$wpdb->posts} p
						INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
						WHERE p.post_type IN ('page', 'post')
						AND p.post_status = 'publish'
						AND pm.meta_key = '_foogallery'
						AND pm.meta_value = %s
						ORDER BY p.ID ASC
						LIMIT 1",
						$gallery_id
					)
				);
			}
		);
	}

	private function blocks_contain_gallery( $blocks, $gallery_id ) {
		foreach ( $blocks as $block ) {
			if ( $block['blockName'] === 'fooplugins/foogallery'
				&& isset( $block['attrs']['id'] )
				&& (string) $block['attrs']['id'] === (string) $gallery_id ) {
				return true;
			}
			if ( ! empty( $block['innerBlocks'] ) && $this->blocks_contain_gallery( $block['innerBlocks'], $gallery_id ) ) {
				return true;
			}
		}
		return false;
	}

	public function enqueue_scripts() {
		wp_enqueue_script( 'picture-search', PICTURE_SEARCH_URL . 'assets/js/picture-search.js', array( 'jquery' ), PICTURE_SEARCH_VERSION, true );
		$strings = array(
			/* translators: %s: gallery ID. */
			'galleryNotInitialized' => __( 'FooGallery did not initialize for gallery: %s', 'picture-search' ),
			/* translators: %s: gallery ID. */
			'galleryNotFound'       => __( 'Gallery not found with ID: %s', 'picture-search' ),
			'noImagesFound'         => __( 'No images found in gallery', 'picture-search' ),
			/* translators: %s: image index. */
			'imageNotFound'         => __( 'Image not found at index: %s', 'picture-search' ),
		);
		wp_localize_script( 'picture-search', 'PictureSearchL10n', $strings );
		wp_localize_script( 'picture-search', 'GallerySearchL10n', $strings );
		wp_localize_script( 'picture-search', 'FooGallerySearchL10n', $strings );
		wp_enqueue_style( 'picture-search', PICTURE_SEARCH_URL . 'assets/css/picture-search.css', array(), PICTURE_SEARCH_VERSION );
	}

	public function modify_gallery_search_link( $permalink, $post ) {
		if ( is_search() && $post->post_type === 'foogallery' ) {
			$search_query = get_search_query();
			if ( ! empty( $search_query ) ) {
				$page = $this->get_page_with_gallery( $post->ID );
				if ( $page ) {
					$permalink = get_permalink( $page->ID );
					$matching_image_index = $this->get_matching_image_index( $post->ID, $search_query );
					if ( $matching_image_index !== false ) {
						$permalink = add_query_arg(
							array(
								'foogallery-id'    => $post->ID,
								'foogallery-image' => $matching_image_index,
							),
							$permalink
						);
					}
				}
			}
		}
		return $permalink;
	}

	private function get_matching_image_index( $gallery_id, $search_query ) {
		$match = $this->get_matching_image( $gallery_id, $search_query );
		return $match ? $match['index'] : false;
	}

	private function get_matching_image( $gallery_id, $search_query ) {
		if ( empty( $gallery_id ) || empty( $search_query ) ) {
			return false;
		}

		$attachment_data = get_post_meta( $gallery_id, 'foogallery_attachments', true );
		if ( ! is_array( $attachment_data ) ) {
			return false;
		}

		// Check each attachment to see if it matches the search
		$attachment_ids = array_values( $attachment_data );
		foreach ( $attachment_ids as $index => $attachment_id ) {
			$attachment = get_post( $attachment_id );
			if ( ! $attachment ) {
				continue;
			}

			// Check if search term matches in attachment data
			if (
				stripos( $attachment->post_name, $search_query ) !== false ||
				stripos( $attachment->post_title, $search_query ) !== false ||
				stripos( $attachment->post_content, $search_query ) !== false ||
				stripos( $attachment->post_excerpt, $search_query ) !== false ||
				stripos( $attachment->guid, $search_query ) !== false
			) {
				return array(
					'index'      => $index,
					'attachment' => $attachment,
				);
			}
		}

		return false;
	}

	public function search_foogallery_galleries( $query ) {
		if ( $query->is_search() && ! is_admin() && ! $query->is_feed() ) {
			$search_query = get_search_query();
			if ( ! empty( $search_query ) ) {
				// Include FooGallery post types in search
				$post_types = $query->get( 'post_type' );
				if ( empty( $post_types ) || $post_types === 'post' ) {
					$post_types = array( 'post', 'page', 'foogallery', 'foogallery_album' );
				} else {
					if ( is_array( $post_types ) ) {
						$post_types[] = 'foogallery';
						$post_types[] = 'foogallery_album';
					} else {
						$post_types = array( $post_types, 'foogallery', 'foogallery_album' );
					}
				}
				$post_types = array_unique( $post_types );
				$query->set( 'post_type', $post_types );
			}
		}
		return $query;
	}

	public function search_foogallery_content( $where, $query ) {
		global $wpdb;

		if ( $query->is_search() && ! is_admin() && ! $query->is_feed() ) {
			$search_query = $query->get( 's' );

			if ( ! empty( $search_query ) ) {
				$search_term = '%' . $wpdb->esc_like( $search_query ) . '%';

				// Search strategy:
				// 1. Find galleries by title/content
				// 2. Find attachment posts matching the search term (in content, title, excerpt, name, guid)
				// 3. Use serialized meta value matching to find galleries containing those attachments
				
				// Get IDs of matching attachments
				$matching_attachments = $this->cached_query(
					'matching-attachments',
					$search_term,
					static function () use ( $wpdb, $search_term ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached by cached_query().
						return $wpdb->get_col(
							$wpdb->prepare(
								"SELECT ID FROM {$wpdb->posts}
								 WHERE post_type = 'attachment'
								 AND post_status = 'inherit'
								 AND (
									post_content LIKE %s
									OR post_title LIKE %s
									OR post_excerpt LIKE %s
									OR post_name LIKE %s
									OR guid LIKE %s
								 )",
								$search_term,
								$search_term,
								$search_term,
								$search_term,
								$search_term
							)
						);
					}
				);

				// Build the search clause
				$gallery_conditions = $wpdb->prepare(
					"{$wpdb->posts}.post_title LIKE %s
					OR {$wpdb->posts}.post_content LIKE %s",
					$search_term,
					$search_term
				);
				
				// Add conditions for each matching attachment ID
				if ( ! empty( $matching_attachments ) ) {
					$attachment_or_conditions = array();
					foreach ( $matching_attachments as $attachment_id ) {
						$attachment_or_conditions[] = $wpdb->prepare(
							"pm.meta_value LIKE %s",
							'%' . $wpdb->esc_like( 's:' . strlen( $attachment_id ) . ':"' . $attachment_id . '"' ) . '%'
						);
					}
					
					$gallery_conditions .= " OR EXISTS (
						SELECT 1 FROM {$wpdb->postmeta} pm
						WHERE pm.post_id = {$wpdb->posts}.ID
						AND pm.meta_key = 'foogallery_attachments'
						AND (" . implode( ' OR ', $attachment_or_conditions ) . ")
					)";
				}
				
				$picture_search = " OR (
					{$wpdb->posts}.post_type IN ( 'foogallery', 'foogallery_album' )
					AND {$wpdb->posts}.post_status = 'publish'
					AND (" . $gallery_conditions . ")
				)";

				$where .= $picture_search;

				$search_cache_key = 'picture_search_' . md5( $search_query );
				set_transient( $search_cache_key, $matching_attachments, 10 );
			}
		}

		return $where;
	}

	/**
	 * Remove search results that would render an empty entry: galleries without
	 * a page to link to, and posts lacking a title or content.
	 */
	public function filter_empty_search_results( $posts, $query ) {
		if ( ! $query->is_search() || ! $query->is_main_query() || is_admin() || $query->is_feed() ) {
			return $posts;
		}

		$filled = static function ( $value ) {
			return '' !== trim( wp_strip_all_tags( (string) $value ) );
		};

		$results = array();
		foreach ( $posts as $post ) {
			if ( in_array( $post->post_type, array( 'foogallery', 'foogallery_album' ), true ) ) {
				$page = 'foogallery' === $post->post_type ? $this->get_page_with_gallery( $post->ID ) : null;
				$page = $page ? get_post( $page->ID ) : null;
				if ( ! $page ) {
					continue;
				}
				if ( ! $filled( $post->post_title ) ) {
					$post->post_title = $page->post_title;
				}
				$match = 'foogallery' === $post->post_type ? $this->get_matching_image( $post->ID, $query->get( 's' ) ) : false;
				if ( $match ) {
					$attachment = $match['attachment'];
					$caption    = '';
					$desc = get_post_meta( $attachment->ID, '_foogallery_caption_desc', true );
					$texts = array( $desc, $attachment->post_content, $attachment->post_excerpt );
					foreach ( $texts as $text ) {
						if ( $filled( $text ) && false !== stripos( $text, $query->get( 's' ) ) ) {
							$caption = $text;
							break;
						}
					}
					if ( '' === $caption ) {
						foreach ( $texts as $text ) {
							if ( $filled( $text ) ) {
								$caption = $text;
								break;
							}
						}
					}
					$caption = trim( wp_strip_all_tags( (string) $caption ) );
					if ( mb_strlen( $caption ) > 100 ) {
						$caption = rtrim( mb_substr( $caption, 0, 97 ) ) . '...';
					}
					$title = get_post_meta( $attachment->ID, '_foogallery_caption_title', true );
					if ( ! $filled( $title ) ) {
						$title = $attachment->post_title;
					}
					if ( $filled( $title ) ) {
						$post->post_title = $title;
					}
					if ( $filled( $caption ) ) {
						$post->post_excerpt = $caption;
						$post->post_content = $caption;
					}
				}
				if ( ! $filled( $post->post_excerpt ) && ! $filled( $post->post_content ) ) {
					$post->post_excerpt = $page->post_excerpt;
					$post->post_content = $page->post_content;
				}
			}

			if ( $filled( $post->post_title ) && ( $filled( $post->post_content ) || $filled( $post->post_excerpt ) ) ) {
				$results[] = $post;
			}
		}

		return $results;
	}

	/**
	 * Drop the gallery post type classes from search result entries.
	 */
	public function remove_gallery_search_classes( $classes ) {
		if ( is_search() && ! is_admin() ) {
			$classes = array_values( array_diff( $classes, array( 'foogallery', 'type-foogallery' ) ) );
		}
		return $classes;
	}

	public function missing_foogallery_notice() {
		?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'PictureSearch for FooGallery requires the FooGallery plugin to be installed and activated.', 'picture-search' ); ?></p>
		</div>
		<?php
	}
}

class_alias( 'Picture_Search_Plugin', 'Gallery_Search_Plugin' );
class_alias( 'Picture_Search_Plugin', 'FooGallery_Search_Plugin' );
Picture_Search_Plugin::get_instance();