/**
 * MSC Diary – gemeinsamer REST-Helfer für das Frontend.
 *
 * Stellt window.mscDiaryRequest bereit: GET-Anfragen an den Namespace
 * msc-diary/v1, ohne externe Bibliotheken. Die Basis-URL kommt aus dem
 * lokalisierten Objekt window.mscDiary (Handle msc-diary-rest).
 *
 * @package MSC_Diary
 */

( function () {
	'use strict';

	var config = window.mscDiary || {};
	var root = ( typeof config.root === 'string' && config.root !== '' )
		? config.root.replace( /\/+$/, '' )
		: '/wp-json/msc-diary/v1';

	/**
	 * GET-Anfrage an einen Route des MSC-Diary-Namespace.
	 *
	 * @param {string} route  Route ohne Namespace, z. B. '/kalenderblatt'.
	 * @param {Object} params Query-Parameter (Werte werden kodiert).
	 * @return {Promise<Object>} Geparste JSON-Antwort.
	 */
	window.mscDiaryRequest = function ( route, params ) {
		var url = root + ( route.charAt( 0 ) === '/' ? route : '/' + route );
		var query = [];
		var key;

		for ( key in params ) {
			if ( Object.prototype.hasOwnProperty.call( params, key ) && params[ key ] !== undefined && params[ key ] !== null ) {
				query.push( encodeURIComponent( key ) + '=' + encodeURIComponent( String( params[ key ] ) ) );
			}
		}
		if ( query.length ) {
			url += '?' + query.join( '&' );
		}

		var headers = { Accept: 'application/json' };
		if ( config.nonce ) {
			headers[ 'X-WP-Nonce' ] = config.nonce;
		}

		return fetch( url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: headers,
		} ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'MSC Diary REST: HTTP ' + response.status );
			}
			return response.json();
		} );
	};
} )();
