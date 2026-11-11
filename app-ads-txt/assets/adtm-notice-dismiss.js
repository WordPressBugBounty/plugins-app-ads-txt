/**
 * Records the dismissal of the rating notice.
 *
 * Printed only next to the notice, for users who manage options. The request
 * carries the action and the nonce, nothing else: the server decides what is
 * stored and for how long.
 */
( function () {
    'use strict';

    var settings = window.adtmNoticeDismiss;
    var notice = document.getElementById( 'adtm-rating-notice' );
    var sent = false;

    if ( ! settings || ! notice ) {
        return;
    }

    // WordPress adds the dismiss button after page load, so listen on the notice.
    notice.addEventListener( 'click', function ( event ) {
        var node = event.target;
        var request;

        while ( node && node !== notice && ! /(^|\s)notice-dismiss(\s|$)/.test( node.className || '' ) ) {
            node = node.parentNode;
        }

        if ( sent || ! node || node === notice ) {
            return;
        }

        sent = true;
        request = new XMLHttpRequest();
        request.open( 'POST', settings.ajaxUrl, true );
        request.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8' );
        request.send( 'action=adtm_dismiss_notice&nonce=' + encodeURIComponent( settings.nonce ) );
    } );
}() );
