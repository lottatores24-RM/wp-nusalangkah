/**
 * Nusa Langkah: interaksi ringan tanpa jQuery.
 * - Menu mobile (aksesibel: aria-expanded, Esc untuk menutup)
 * - Header berubah saat di-scroll
 * - Filter arsip otomatis terkirim saat pilihan diubah
 * - Validasi form di sisi klien + cegah kirim ganda
 * - Bar "Pesan" di ponsel pada halaman detail paket
 * - Animasi muncul saat elemen terlihat (IntersectionObserver)
 */
( () => {
	'use strict';

	document.documentElement.classList.add( 'js' );

	/* Menu mobile */
	const toggle = document.querySelector( '[data-nav-toggle]' );
	const nav = document.querySelector( '[data-nav]' );
	if ( toggle && nav ) {
		const setOpen = ( open ) => {
			nav.classList.toggle( 'is-open', open );
			toggle.setAttribute( 'aria-expanded', String( open ) );
		};
		toggle.addEventListener( 'click', () => setOpen( ! nav.classList.contains( 'is-open' ) ) );
		document.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && nav.classList.contains( 'is-open' ) ) {
				setOpen( false );
				toggle.focus();
			}
		} );
		nav.addEventListener( 'click', ( e ) => {
			if ( e.target.closest( 'a' ) ) {
				setOpen( false );
			}
		} );
	}

	/* Header saat scroll + bar pesan mobile */
	const header = document.querySelector( '[data-header]' );
	const mobileBook = document.querySelector( '[data-mobile-book]' );
	let ticking = false;
	const onScroll = () => {
		const y = window.scrollY;
		header?.classList.toggle( 'is-scrolled', y > 24 );
		mobileBook?.classList.toggle( 'is-visible', y > 420 );
		ticking = false;
	};
	window.addEventListener( 'scroll', () => {
		if ( ! ticking ) {
			window.requestAnimationFrame( onScroll );
			ticking = true;
		}
	}, { passive: true } );
	onScroll();

	/* Filter arsip: kirim otomatis, abaikan parameter kosong agar URL rapi */
	document.querySelectorAll( '[data-autosubmit]' ).forEach( ( form ) => {
		form.addEventListener( 'change', () => form.requestSubmit() );
	} );
	document.querySelectorAll( '.filter-bar, .trip-search' ).forEach( ( form ) => {
		form.addEventListener( 'submit', () => {
			form.querySelectorAll( 'select' ).forEach( ( s ) => {
				if ( ! s.value || ( 'urut' === s.name && 'terbaru' === s.value ) ) {
					s.disabled = true;
				}
			} );
		} );
	} );

	/* Form penawaran */
	document.querySelectorAll( '[data-inquiry]' ).forEach( ( form ) => {
		const messages = {
			valueMissing: 'Kolom ini wajib diisi.',
			typeMismatch: 'Format belum sesuai.',
			patternMismatch: 'Gunakan nomor WhatsApp Indonesia, contoh 0812xxxxxxx.',
			tooShort: 'Isian terlalu pendek.',
			rangeUnderflow: 'Nilai terlalu kecil.',
			rangeOverflow: 'Nilai terlalu besar.',
		};
		const showError = ( field ) => {
			const wrap = field.closest( '.field' );
			if ( ! wrap ) {
				return;
			}
			wrap.querySelector( '.field-error.js-err' )?.remove();
			field.removeAttribute( 'aria-invalid' );
			if ( field.validity.valid ) {
				return;
			}
			const key = Object.keys( messages ).find( ( k ) => field.validity[ k ] );
			const err = document.createElement( 'span' );
			err.className = 'field-error js-err';
			err.id = 'js-err-' + field.name;
			err.textContent = messages[ key ] || field.validationMessage;
			field.setAttribute( 'aria-invalid', 'true' );
			field.setAttribute( 'aria-describedby', err.id );
			wrap.appendChild( err );
		};
		form.querySelectorAll( 'input, select, textarea' ).forEach( ( f ) => {
			f.addEventListener( 'blur', () => f.value && showError( f ) );
		} );
		form.addEventListener( 'submit', ( e ) => {
			const fields = [ ...form.querySelectorAll( '.field input, .field select, .field textarea' ) ];
			fields.forEach( showError );
			const firstInvalid = fields.find( ( f ) => ! f.validity.valid );
			if ( firstInvalid ) {
				e.preventDefault();
				firstInvalid.focus();
				return;
			}
			const btn = form.querySelector( '[data-submit]' );
			if ( btn ) {
				btn.disabled = true;
				btn.textContent = 'Mengirim…';
			}
		} );
	} );

	/* Animasi muncul */
	const targets = document.querySelectorAll( '.section-head, .card-paket, .card-post, .feature, .testi, .dest-card, .faq details' );
	if ( 'IntersectionObserver' in window && targets.length ) {
		const io = new IntersectionObserver( ( entries ) => {
			entries.forEach( ( entry ) => {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-in' );
					io.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '0px 0px -8% 0px' } );
		targets.forEach( ( el, i ) => {
			el.classList.add( 'reveal' );
			el.style.transitionDelay = ( i % 3 ) * 80 + 'ms';
			io.observe( el );
		} );
	}
} )();
