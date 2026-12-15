/* global jQuery, firsencodeVocative */
jQuery( function ( $ ) {
	'use strict';

	const table = $( '#fc-vocative-table' );

	function status( row, text, isError ) {
		row.find( '.fc-status' ).text( text ).css( 'color', isError ? '#b32d2e' : '#00a32a' );
	}

	function fail( row, xhr ) {
		const message = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
		status( row, message || firsencodeVocative.error, true );
	}

	table.on( 'click', '.fc-save', function () {
		const row = $( this ).closest( 'tr' );
		const isNew = 0 === Number( row.data( 'id' ) );

		$.post( firsencodeVocative.ajaxUrl, {
			action: 'firsencode_vocative_save',
			nonce: firsencodeVocative.nonce,
			id: row.data( 'id' ),
			name_nom: row.find( '.fc-nom' ).val(),
			name_voc: row.find( '.fc-voc' ).val(),
			gender: row.find( '.fc-gender' ).val(),
		} )
			.done( function ( response ) {
				if ( isNew ) {
					window.location.reload();
					return;
				}
				row.find( '.fc-nom' ).val( response.data.name_nom );
				row.find( '.fc-voc' ).val( response.data.name_voc );
				status( row, firsencodeVocative.saved, false );
			} )
			.fail( function ( xhr ) {
				fail( row, xhr );
			} );
	} );

	table.on( 'click', '.fc-delete', function () {
		const row = $( this ).closest( 'tr' );

		if ( ! window.confirm( firsencodeVocative.confirmDelete ) ) {
			return;
		}

		$.post( firsencodeVocative.ajaxUrl, { action: 'firsencode_vocative_delete', nonce: firsencodeVocative.nonce, id: row.data( 'id' ) } )
			.done( function () {
				row.remove();
			} )
			.fail( function ( xhr ) {
				fail( row, xhr );
			} );
	} );

	table.on( 'click', '.fc-generate', function () {
		const row = $( this ).closest( 'tr' );

		$.post( firsencodeVocative.ajaxUrl, { action: 'firsencode_vocative_generate', nonce: firsencodeVocative.nonce, name: row.find( '.fc-nom' ).val() } )
			.done( function ( response ) {
				row.find( '.fc-voc' ).val( response.data.vocative );
				status( row, '', false );
			} )
			.fail( function ( xhr ) {
				fail( row, xhr );
			} );
	} );
} );
