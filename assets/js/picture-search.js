/**
 * PictureSearch for FooGallery JavaScript
 *
 * @package Picture_Search
 */

( function() {
	'use strict';

	// Initialize on document ready
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initGallerySearch );
	} else {
		initGallerySearch();
	}

	/**
	 * Initialize FooPictureSearch for FooGallery functionality
	 */
	function initGallerySearch() {
		const searchForms = document.querySelectorAll( '.picture-search-form' );

		searchForms.forEach( function( form ) {
			attachFormHandlers( form );
		} );

		// Handle auto-opening gallery images
		handleGalleryAutoOpen();
	}

	/**
	 * Handle automatic opening of gallery images from search results
	 */
	function handleGalleryAutoOpen() {
		const urlParams = new URLSearchParams( window.location.search );
		const galleryId = urlParams.get( 'foogallery-id' );
		const imageIndex = urlParams.get( 'foogallery-image' );

		if ( ! /^\d+$/.test( galleryId || '' ) || ! /^\d+$/.test( imageIndex || '' ) ) {
			return;
		}

		let attempts = 0;
		const maxAttempts = 50;
		const checkInterval = setInterval( function() {
			attempts++;

			const gallery = document.getElementById( 'foogallery-gallery-' + galleryId );
			const instance = gallery && typeof FooGallery !== 'undefined' && typeof FooGallery.get === 'function' && FooGallery.get( '#' + gallery.id );
			if ( instance && instance.initialized ) {
				clearInterval( checkInterval );
				openGalleryImage( galleryId, imageIndex );
			} else if ( attempts >= maxAttempts ) {
				clearInterval( checkInterval );
				console.warn( ( window.PictureSearchL10n || window.GallerySearchL10n ).galleryNotInitialized, galleryId );
			}
		}, 100 );
	}

	/**
	 * Open a specific image in a gallery lightbox
	 *
	 * @param {string} galleryId  The gallery ID
	 * @param {string} imageIndex The image index to open
	 */
	function openGalleryImage( galleryId, imageIndex ) {
		const gallery = document.getElementById( 'foogallery-gallery-' + galleryId );

		if ( ! gallery ) {
			console.warn( ( window.PictureSearchL10n || window.GallerySearchL10n ).galleryNotFound, galleryId );
			return;
		}

		// Get all images in the gallery
		const images = gallery.querySelectorAll( '.fg-item a.foogallery-thumb' );

		if ( images.length === 0 ) {
			console.warn( ( window.PictureSearchL10n || window.GallerySearchL10n ).noImagesFound );
			return;
		}

		// Try to find the image element by index
		const imageElement = images[ Number( imageIndex ) ];

		if ( ! imageElement ) {
			console.warn( ( window.PictureSearchL10n || window.GallerySearchL10n ).imageNotFound, imageIndex );
			return;
		}

		imageElement.click();
	}

	/**
	 * Attach event handlers to search form
	 *
	 * @param {HTMLElement} form The search form element
	 */
	function attachFormHandlers( form ) {
		const input = form.querySelector( '.picture-search-input' );

		if ( ! input ) {
			return;
		}

		// Add focus class
		input.addEventListener( 'focus', function() {
			form.classList.add( 'active' );
		} );

		// Remove focus class
		input.addEventListener( 'blur', function() {
			form.classList.remove( 'active' );
		} );

		// Handle form submission
		form.addEventListener( 'submit', function( e ) {
			const searchTerm = input.value.trim();

			if ( searchTerm.length === 0 ) {
				e.preventDefault();
				input.focus();
				return false;
			}
		} );

		// Add enter key handler
		input.addEventListener( 'keypress', function( e ) {
			if ( e.key === 'Enter' || e.keyCode === 13 ) {
				const searchTerm = input.value.trim();
				if ( searchTerm.length > 0 ) {
					form.submit();
				}
			}
		} );
	}

	// Expose to window for custom implementations
	window.PictureSearch = {
		init: initGallerySearch,
		attachFormHandlers: attachFormHandlers,
		openGalleryImage: openGalleryImage
	};
	window.GallerySearch = window.PictureSearch;
	window.FooGallerySearch = window.PictureSearch;
} )();
