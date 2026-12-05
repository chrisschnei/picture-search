<?php
/**
 * PictureSearch for FooGallery Class
 *
 * @package Picture_Search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Picture_Search {
	private static $instance = null;

	public static function get_instance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		wp_cache_add_non_persistent_groups( array( 'picture-search-query' ) );
		add_action( 'added_post_meta', array( $this, 'invalidate_metadata_cache' ) );
		add_action( 'updated_post_meta', array( $this, 'invalidate_metadata_cache' ) );
		add_action( 'deleted_post_meta', array( $this, 'invalidate_metadata_cache' ) );
	}

	public function invalidate_metadata_cache() {
		wp_cache_set( 'last_changed', wp_generate_uuid4(), 'picture-search-query' );
	}

	private function get_search_cache_key( $type, $args ) {
		return $type . ':' . md5( serialize( array(
			$args,
			wp_cache_get_last_changed( 'posts' ),
			wp_cache_get_last_changed( 'picture-search-query' ),
		) ) );
	}

	/**
	 * Render the search form shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_search_form( $atts ) {
		ob_start();
		// Read-only public search request; a nonce is not applicable.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search_query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		?>
		<form class="picture-search-form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<div class="picture-search-wrapper">
				<input 
					type="text" 
					name="s" 
					class="picture-search-input" 
					placeholder="<?php esc_attr_e( 'Search pictures...', 'picture-search' ); ?>"
					value="<?php echo esc_attr( $search_query ); ?>"
				/>
				<button type="submit" class="picture-search-button">
					<?php esc_html_e( 'Search', 'picture-search' ); ?>
				</button>
			</div>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get search results for FooGallery galleries.
	 *
	 * @param string $search_term The search term.
	 * @return array Array of gallery IDs with matching images.
	 */
	public function get_picture_search_results( $search_term ) {
		global $wpdb;

		if ( empty( $search_term ) ) {
			return array();
		}

		$search_term = sanitize_text_field( $search_term );
		$search_like = '%' . $wpdb->esc_like( $search_term ) . '%';

		$cache_key = $this->get_search_cache_key( 'galleries', array( $search_term ) );
		$results = wp_cache_get( $cache_key, 'picture-search-query' );
		if ( false !== $results ) {
			return $results;
		}

		// Searching post and meta values with LIKE has no WordPress API equivalent; the result is cached.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID, p.post_title, p.post_name
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
				WHERE p.post_type = 'foogallery'
				AND p.post_status = 'publish'
				AND (
					p.post_title LIKE %s
					OR p.post_content LIKE %s
					OR pm.meta_value LIKE %s
				)
				ORDER BY p.post_title ASC",
				$search_like,
				$search_like,
				$search_like
			)
		);

		if ( is_array( $results ) ) {
			wp_cache_set( $cache_key, $results, 'picture-search-query' );
		}
		return is_array( $results ) ? $results : array();
	}

	public function get_gallery_search_results( $search_term ) {
		return $this->get_picture_search_results( $search_term );
	}

	public function get_foogallery_search_results( $search_term ) {
		return $this->get_picture_search_results( $search_term );
	}

	/**
	 * Get images matching search term in a specific gallery.
	 *
	 * @param int    $gallery_id The gallery post ID.
	 * @param string $search_term The search term.
	 * @return array Array of matching image data.
	 */
	public function get_matching_images( $gallery_id, $search_term ) {
		global $wpdb;

		if ( empty( $gallery_id ) || empty( $search_term ) ) {
			return array();
		}

		$search_term = sanitize_text_field( $search_term );
		$search_like = '%' . $wpdb->esc_like( $search_term ) . '%';

		$cache_key = $this->get_search_cache_key( 'images', array( (int) $gallery_id, $search_term ) );
		$results = wp_cache_get( $cache_key, 'picture-search-query' );
		if ( false !== $results ) {
			return $results;
		}

		// Matching meta keys and values with LIKE has no WordPress API equivalent; the result is cached.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_key, pm.meta_value
				FROM {$wpdb->postmeta} pm
				WHERE pm.post_id = %d
				AND (
					pm.meta_key LIKE %s
					OR pm.meta_key LIKE %s
					OR pm.meta_key LIKE %s
					OR pm.meta_key LIKE %s
				)
				AND pm.meta_value LIKE %s",
				$gallery_id,
				'foogallery_attachment_%_caption',
				'foogallery_attachment_%_title',
				'foogallery_attachment_%_description',
				'foogallery_attachment_%_alt',
				$search_like
			)
		);

		if ( is_array( $results ) ) {
			wp_cache_set( $cache_key, $results, 'picture-search-query' );
		}
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Extract image index from metadata key.
	 *
	 * @param string $meta_key The meta key.
	 * @return int|false Image index or false if not found.
	 */
	public function extract_image_index( $meta_key ) {
		if ( preg_match( '/foogallery_attachment_(\d+)_/', $meta_key, $matches ) ) {
			return (int) $matches[1];
		}
		return false;
	}

	/**
	 * Get gallery attachment IDs in order.
	 *
	 * @param int $gallery_id The gallery post ID.
	 * @return array Array of attachment IDs.
	 */
	public function get_gallery_attachments( $gallery_id ) {
		$attachment_data = get_post_meta( $gallery_id, '_foogallery_attachments', true );

		return is_array( $attachment_data ) ? array_keys( $attachment_data ) : array();
	}
}

class_alias( 'Picture_Search', 'Gallery_Search' );
class_alias( 'Picture_Search', 'FooGallery_Search' );

