const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );

const script = fs.readFileSync( __dirname + '/../assets/js/picture-search.js', 'utf8' );

function run( query, readyAfter = 0, translations = {} ) {
	let clicks = [];
	let interval;
	let ticks = 0;
	let warnings = [];
	const gallery = {
		id: 'foogallery-gallery-2025',
		querySelectorAll: () => [ 0, 1 ].map( index => ( { click: () => clicks.push( index ) } ) )
	};
	const context = {
		URLSearchParams,
		window: {
			location: { search: query },
			GallerySearchL10n: Object.assign( {
				galleryNotInitialized: 'FooGallery did not initialize for gallery: %s',
				galleryNotFound: 'Gallery not found with ID: %s',
				noImagesFound: 'No images found in gallery',
				imageNotFound: 'Image not found at index: %s'
			}, translations )
		},
		document: {
			readyState: 'complete',
			querySelectorAll: () => [],
			getElementById: id => id === gallery.id ? gallery : null
		},
		FooGallery: { get: () => ( { initialized: ticks >= readyAfter } ) },
		setInterval: callback => { interval = callback; return 1; },
		clearInterval: () => { interval = null; },
		console: { warn: ( message, value ) => warnings.push( message.replace( '%s', value ) ) }
	};
	vm.runInNewContext( script, context );
	assert.equal( context.window.FooGallerySearch, context.window.GallerySearch );
	while ( interval && ticks < 51 ) {
		ticks++;
		interval();
	}
	return { clicks, ticks, warnings };
}

assert.deepEqual( run( '?foogallery-id=2025&foogallery-image=0' ).clicks, [ 0 ] );
const delayed = run( '?foogallery-id=2025&foogallery-image=1', 3 );
assert.deepEqual( delayed.clicks, [ 1 ] );
assert.equal( delayed.ticks, 3 );
assert.deepEqual( run( '?foogallery-id=2025&foogallery-image=abc' ).clicks, [] );
assert.match( run( '?foogallery-id=2025&foogallery-image=9' ).warnings[0], /index: 9/ );
assert.equal( run( '?foogallery-id=2025&foogallery-image=9', 0, { imageNotFound: 'Bild mit diesem Index nicht gefunden: %s' } ).warnings[0], 'Bild mit diesem Index nicht gefunden: 9' );
assert.match( run( '?foogallery-id=2025&foogallery-image=0', 100 ).warnings[0], /did not initialize/ );
console.log( 'Lightbox tests passed' );
