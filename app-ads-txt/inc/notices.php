<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tells whether the rating notice is currently dismissed.
 *
 * The record is the site transient "adtm-rating": either "forever" or the
 * timestamp until which the notice stays hidden. The name and both values are
 * those of the dismissal library the plugin bundled before, so a notice
 * dismissed with an earlier version stays dismissed.
 */
function adtm_notice_rate_is_dismissed()
{
    $record = get_site_transient( 'adtm-rating' );
    if ( 'forever' === $record ) {
        return true;
    }
    return is_scalar( $record ) && absint( $record ) >= time();
}

/**
 * AJAX handler: an administrator hides the rating notice for 30 days, the duration the plugin has always applied.
 *
 * The stored name, value and duration are fixed here. Nothing sent with the
 * request can change them.
 */
function adtm_dismiss_notice()
{
    check_ajax_referer( 'adtm-dismiss-notice', 'nonce' );
    if ( !current_user_can( 'manage_options' ) ) {
        // Also sent explicitly, so the status does not depend on how wp_die() handles AJAX.
        status_header( 403 );
        wp_die( -1, 403 );
    }
    $days = 30;
    set_site_transient( 'adtm-rating', strtotime( $days . ' days' ), $days * DAY_IN_SECONDS );
    wp_die();
}

function adtm_notice_rate()
{
    if ( !current_user_can( 'manage_options' ) || adtm_notice_rate_is_dismissed() ) {
        return;
    }
    // Loaded in the footer, and only on a page that really prints the notice.
    wp_enqueue_script(
        'adtm-notice-dismiss',
        plugins_url( 'assets/adtm-notice-dismiss.js', dirname( __FILE__ ) ),
        array(),
        filemtime( dirname( dirname( __FILE__ ) ) . '/assets/adtm-notice-dismiss.js' ),
        true
    );
    wp_localize_script( 'adtm-notice-dismiss', 'adtmNoticeDismiss', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'adtm-dismiss-notice' ),
    ) );
    ?>
    
            <div id="adtm-rating-notice" class="notice adtm-notice notice-success is-dismissible">
                <p class="adtm-p"><?php 
    $rating_url = "https://wordpress.org/support/plugin/app-ads-txt/reviews/?rate=5#new-post";
    $show_support = sprintf( wp_kses(
        /* translators: %s: address of the review form of the plugin on WordPress.org. */
        __( 'Show support for App-ads.txt & Ads.txt Manager with a 5-star rating » <a href="%s" target="_blank">Click here</a>', 'app-ads-txt' ), array(
        'a' => array(
        'href'   => array(),
        'target' => array(),
    ),
    ) ), esc_url( $rating_url ) );
    echo wp_kses( $show_support, array(
        'a' => array(
        'href'   => array(),
        'target' => array(),
    ),
    ) );
    ?></p>
            </div>
    <?php 
}

add_action( 'wp_ajax_adtm_dismiss_notice', 'adtm_dismiss_notice' );
//add_action( 'admin_notices', 'adtm_notice_subscribe' );
add_action( 'admin_notices', 'adtm_notice_rate' );
// end free only