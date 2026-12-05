<?php
if ( 'cli' === PHP_SAPI && ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ );
}
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.test/plugin/'; }
function register_activation_hook( $file, $callback ) {}
function add_action( $hook, $callback ) { $GLOBALS['actions'][ $hook ][] = $callback; }
function add_filter( $hook, $callback, ...$args ) { $GLOBALS['filters'][ $hook ] = $callback; }
function do_action( $hook ) {
	foreach ( $GLOBALS['actions'][ $hook ] ?? array() as $callback ) {
		call_user_func( $callback );
	}
}
function wp_cache_add_non_persistent_groups( $groups ) { $GLOBALS['non_persistent_groups'] = $groups; }
function wp_cache_get( $key, $group ) { return $GLOBALS['cache'][ $group ][ $key ] ?? false; }
function wp_cache_set( $key, $value, $group ) { $GLOBALS['cache'][ $group ][ $key ] = $value; }
function wp_generate_uuid4() { return 'version-' . ++$GLOBALS['cache_version']; }
function wp_cache_get_last_changed( $group ) {
	$version = wp_cache_get( 'last_changed', $group );
	if ( false === $version ) {
		$version = wp_generate_uuid4();
		wp_cache_set( 'last_changed', $version, $group );
	}
	return $version;
}
function get_post_meta( $id, $key, $single ) { return $GLOBALS['post_meta'][ $id ][ $key ] ?? ''; }
function is_search() { return true; }
function is_admin() { return false; }
function get_search_query() { return $GLOBALS['search']; }
function get_permalink( $id ) { return 'https://example.test/page-' . ( is_object( $id ) ? $id->ID : $id ) . '/'; }
function add_query_arg( $args, $url, $base_url = null ) {
	if ( $base_url !== null ) {
		$base_url .= strpos( $base_url, '?' ) === false ? '?' : '&';
		return $base_url . http_build_query( array( $args => $url ) );
	}
	return $url . '?' . http_build_query( $args );
}
function wp_unslash( $value ) { return stripslashes( $value ); }
// This standalone mock strips tags without loading WordPress.
// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
if ( ! function_exists( 'mb_strlen' ) ) {
	function mb_strlen( $value ) { return strlen( $value ); }
	function mb_substr( $value, $start, $length = null ) { return substr( $value, $start, $length ); }
}
// The exception carries the unmodified URL for assertions; it is not output.
// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
function wp_safe_redirect( $url ) { throw new RuntimeException( $url ); }
function maybe_unserialize( $value ) { return unserialize( $value ); }
function get_post( $id ) { return $GLOBALS['attachments'][ $id ] ?? null; }
function parse_blocks( $content ) { return $GLOBALS['blocks'][ $content ] ?? array(); }
function get_shortcode_regex( $tags ) { return '(\[?)(foogallery)([^\]]*)(\])()(\]?)'; }
function shortcode_parse_atts( $text ) {
	preg_match( '/id=["\']?(\d+)/', $text, $match );
	return isset( $match[1] ) ? array( 'id' => $match[1] ) : array();
}

class TestDB {
	public $posts = 'wp_posts';
	public $postmeta = 'wp_postmeta';
	public $pages = array();
	public $fallback = null;
	public $prepared_query;
	public $prepared_args;
	public $result_calls = 0;
	public function esc_like( $value ) { return addcslashes( $value, '_%\\' ); }
	public function prepare( $query, ...$args ) {
		$this->prepared_query = $query;
		$this->prepared_args = $args;
		return $query;
	}
	public function get_results( $query ) {
		++$this->result_calls;
		return $this->pages;
	}
	public function get_row( $query ) {
		return $this->fallback;
	}
}

class TestQuery {
	public function is_search() { return true; }
	public function is_main_query() { return true; }
	public function is_feed() { return false; }
	public function get( $key ) { return 'Needle'; }
}

class FooGallery {}
function fail_test( $message ) {
	// CLI test failures must be written to stderr without a WordPress filesystem.
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}
$GLOBALS['cache_version'] = 0;
require dirname( __DIR__ ) . '/picture-search.php';
$wpdb = new TestDB();
$plugin = Gallery_Search_Plugin::get_instance();
$plugin->init();
if ( ! isset( $GLOBALS['filters']['post_type_link'] ) ) {
	fail_test( 'Missing custom post type permalink filter' );
}
$gallery = (object) array( 'ID' => 2025, 'post_name' => 'example', 'post_type' => 'foogallery' );
$GLOBALS['attachments'] = array(
	1991 => (object) array( 'post_name' => 'first', 'post_title' => 'First', 'post_content' => 'Description', 'post_excerpt' => 'Caption', 'guid' => 'https://example.test/ak_750nL.jpg' ),
	1992 => (object) array( 'post_name' => 'second', 'post_title' => 'Second', 'post_content' => '', 'post_excerpt' => '', 'guid' => 'https://example.test/second.jpg' ),
);
$GLOBALS['blocks'] = array(
	'wrong' => array( array( 'blockName' => 'fooplugins/foogallery', 'attrs' => array( 'id' => 20250 ), 'innerBlocks' => array() ) ),
	'nested' => array( array( 'blockName' => 'core/group', 'attrs' => array(), 'innerBlocks' => array(
		array( 'blockName' => 'fooplugins/foogallery', 'attrs' => array( 'id' => 2025 ), 'innerBlocks' => array() ),
	) ) ),
);
$wpdb->pages = array(
	(object) array( 'ID' => 5, 'post_content' => 'wrong' ),
	(object) array( 'ID' => 117, 'post_content' => 'nested' ),
);

$results = Gallery_Search::get_instance()->get_matching_images( 2025, '50%_off' );
if ( $results !== $wpdb->pages || substr_count( $wpdb->prepared_query, 'LIKE %s' ) !== 5 || $wpdb->prepared_args !== array(
	2025,
	'foogallery_attachment_%_caption',
	'foogallery_attachment_%_title',
	'foogallery_attachment_%_description',
	'foogallery_attachment_%_alt',
	'%50\\%\\_off%',
) ) {
	fail_test( 'Image metadata LIKE patterns were not prepared correctly' );
}

if ( $GLOBALS['non_persistent_groups'] !== array( 'gallery-search-query' )
	|| Gallery_Search::get_instance()->get_matching_images( 2025, '50%_off' ) !== $results
	|| $wpdb->result_calls !== 1 ) {
	fail_test( 'Image search did not use the request cache' );
}

$wpdb->pages = array();
if ( Gallery_Search::get_instance()->get_gallery_search_results( 'nothing' ) !== array()
	|| Gallery_Search::get_instance()->get_gallery_search_results( 'nothing' ) !== array()
	|| $wpdb->result_calls !== 2 ) {
	fail_test( 'Empty PictureSearch for FooGallery results were not cached' );
}
do_action( 'updated_post_meta' );
Gallery_Search::get_instance()->get_gallery_search_results( 'nothing' );
do_action( 'added_post_meta' );
Gallery_Search::get_instance()->get_matching_images( 2025, '50%_off' );
do_action( 'deleted_post_meta' );
Gallery_Search::get_instance()->get_matching_images( 2025, '50%_off' );
wp_cache_set( 'last_changed', wp_generate_uuid4(), 'posts' );
Gallery_Search::get_instance()->get_matching_images( 2025, '50%_off' );
if ( $wpdb->result_calls !== 6 ) {
	fail_test( 'Search cache was not invalidated after post or metadata changes' );
}

$wpdb->pages = null;
Gallery_Search::get_instance()->get_matching_images( 2026, '50%_off' );
Gallery_Search::get_instance()->get_matching_images( 2026, '50%_off' );
if ( $wpdb->result_calls !== 8 ) {
	fail_test( 'Different galleries or failed queries were cached incorrectly' );
}

$GLOBALS['post_meta'][2025]['_foogallery_attachments'] = array( 9 => 'first', 10 => 'second' );
if ( Gallery_Search::get_instance()->get_gallery_attachments( 2025 ) !== array( 9, 10 )
	|| Gallery_Search::get_instance()->get_gallery_attachments( 999 ) !== array() ) {
	fail_test( 'Gallery attachment metadata was not read correctly' );
}

$wpdb->pages = array(
	(object) array( 'ID' => 5, 'post_content' => 'wrong' ),
	(object) array( 'ID' => 117, 'post_content' => 'nested' ),
);

function check_link( $expected, $actual ) {
	if ( $expected !== $actual ) {
		fail_test( "Expected $expected, got $actual" );
	}
}

$GLOBALS['post_meta'][2025]['foogallery_attachments'] = array( '1991', '1992' );
$GLOBALS['search'] = 'ak_750nL.jpg';
check_link( 'https://example.test/page-117/?foogallery-id=2025&foogallery-image=0', $plugin->modify_gallery_search_link( 'original', $gallery ) );
$GLOBALS['search'] = 'Second';
check_link( 'https://example.test/page-117/?foogallery-id=2025&foogallery-image=1', $plugin->modify_gallery_search_link( 'original', $gallery ) );
$GLOBALS['search'] = 'gallery title';
check_link( 'https://example.test/page-117/', $plugin->modify_gallery_search_link( 'original', $gallery ) );
do_action( 'updated_post_meta' );
$wpdb->pages = array( (object) array( 'ID' => 42, 'post_content' => '[foogallery id="2025"]' ) );
check_link( 'https://example.test/page-42/', $plugin->modify_gallery_search_link( 'original', $gallery ) );
do_action( 'updated_post_meta' );
$wpdb->pages = array( (object) array( 'ID' => 42, 'post_content' => '[[foogallery id="2025"]]' ) );
check_link( 'original', $plugin->modify_gallery_search_link( 'original', $gallery ) );
do_action( 'updated_post_meta' );
$wpdb->fallback = (object) array( 'ID' => 8 );
check_link( 'https://example.test/page-8/', $plugin->modify_gallery_search_link( 'original', $gallery ) );
check_link( 'original', $plugin->modify_gallery_search_link( 'original', (object) array( 'post_type' => 'post' ) ) );

do_action( 'updated_post_meta' );
$GLOBALS['post_meta'][2025]['foogallery_attachments'] = array( '1991' );
$GLOBALS['post_meta'][1991]['_foogallery_caption_desc'] = '';
$GLOBALS['post_meta'][1991]['_foogallery_caption_title'] = '';
$GLOBALS['attachments'][1991]->ID = 1991;
$GLOBALS['attachments'][1991]->post_content = '';
$GLOBALS['attachments'][1991]->post_excerpt = 'Needle ' . str_repeat( 'x', 150 );
$GLOBALS['attachments'][117] = (object) array(
	'ID'           => 117,
	'post_title'   => 'Gallery page',
	'post_excerpt' => '',
	'post_content' => '',
);
$wpdb->pages = array( (object) array( 'ID' => 117, 'post_content' => 'nested' ) );
$caption_post = (object) array(
	'ID'           => 2025,
	'post_type'    => 'foogallery',
	'post_title'   => '',
	'post_excerpt' => '',
	'post_content' => '',
);
$caption_results = $plugin->filter_empty_search_results( array( $caption_post ), new TestQuery() );
if ( count( $caption_results ) !== 1 || mb_strlen( $caption_results[0]->post_excerpt ) !== 100 || substr( $caption_results[0]->post_excerpt, -3 ) !== '...' ) {
	fail_test( 'Search result captions must be limited to 100 characters including the ellipsis' );
}

do_action( 'updated_post_meta' );
$wpdb->fallback = $gallery;
$wpdb->pages = array( (object) array( 'ID' => 42, 'post_content' => '[foogallery id="2025"]' ) );
foreach ( array(
	array( '1', 'https://example.test/page-42/?foogallery-image=1&foogallery-id=2025' ),
	array( '0', 'https://example.test/page-42/?foogallery-image=0&foogallery-id=2025' ),
	array( ' 1 ', 'https://example.test/page-42/' ),
	array( '<b>1</b>', 'https://example.test/page-42/' ),
	array( '\\1', 'https://example.test/page-42/' ),
	array( array( '1' ), 'https://example.test/page-42/' ),
	array( null, 'https://example.test/page-42/' ),
) as $case ) {
	$_GET = array( 'foogallery' => 'example' );
	if ( null !== $case[0] ) {
		$_GET['image'] = $case[0];
	}
	try {
		$plugin->handle_gallery_redirect();
		fail_test( 'Expected a safe redirect' );
	} catch ( RuntimeException $redirect ) {
		check_link( $case[1], $redirect->getMessage() );
	}
}
echo "Search link tests passed\n";
