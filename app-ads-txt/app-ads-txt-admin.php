<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class adtm__settings {
    function __construct() {
        // stuff to do when the plugin is loaded
        function adtm__styles() {
            wp_register_style(
                'adtm__admin-styles',
                plugin_dir_url( __FILE__ ) . 'assets/adtm-styles-admin.css',
                array(),
                filemtime( plugin_dir_path( __FILE__ ) . 'assets/adtm-styles-admin.css' )
            );
            wp_enqueue_style( 'adtm__admin-styles' );
            // Both scripts use jQuery when they load; they run in the footer, after the settings form.
            wp_register_script(
                'adtm__repeater',
                plugin_dir_url( __FILE__ ) . 'vendor/form-repeater/isia-form-repeater.js',
                array( 'jquery' ),
                filemtime( plugin_dir_path( __FILE__ ) . 'vendor/form-repeater/isia-form-repeater.js' ),
                true
            );
            wp_register_script(
                'adtm__admin-script',
                plugin_dir_url( __FILE__ ) . 'assets/adtm-script-admin.js',
                array( 'jquery', 'adtm__repeater' ),
                filemtime( plugin_dir_path( __FILE__ ) . 'assets/adtm-script-admin.js' ),
                true
            );
            wp_enqueue_script( 'adtm__repeater' );
            wp_enqueue_script( 'adtm__admin-script' );
        }

        add_action( 'admin_enqueue_scripts', 'adtm__styles' );
        add_action( 'admin_menu', array(&$this, 'adtm__admin_menu') );
        add_action( 'admin_post_adtm_evidence_run', array(&$this, 'adtm__evidence_run') );
        add_action( 'admin_post_adtm_evidence_export', array(&$this, 'adtm__evidence_export') );
    }

    function adtm__admin_menu() {
        add_options_page(
            'Ads.txt & App-Ads.txt Manager Settings',
            'Ads.txt & App-Ads.txt',
            'manage_options',
            'adtm',
            array(&$this, 'adtm__settings_page')
        );
    }

    function adtm__evidence_run() {
        if ( function_exists( 'current_user_can' ) && !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sorry, not allowed...', 'app-ads-txt' ) );
        }

        check_admin_referer( 'adtm_evidence_run' );

        global $adtm;

        Pagup\AppAdsTxt\Evidence\App_Ads_Evidence_Store::run(
            $adtm->adtm__options(),
            home_url( '/' ),
            $this->adtm__plugin_version(),
            ABSPATH
        );

        wp_safe_redirect( admin_url( 'options-general.php?page=adtm&tab=adtm-settings' ) );
        exit;
    }

    function adtm__evidence_export() {
        if ( function_exists( 'current_user_can' ) && !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sorry, not allowed...', 'app-ads-txt' ) );
        }

        check_admin_referer( 'adtm_evidence_export' );

        $payload = Pagup\AppAdsTxt\Evidence\App_Ads_Evidence_Store::get_latest();

        if ( ! $payload ) {
            global $adtm;
            $payload = Pagup\AppAdsTxt\Evidence\App_Ads_Evidence_Store::run(
                $adtm->adtm__options(),
                home_url( '/' ),
                $this->adtm__plugin_version(),
                ABSPATH
            );
        }

        $json = Pagup\AppAdsTxt\Evidence\App_Ads_Evidence_Export::encode( $payload );
        $filename = 'pagup-app-ads-evidence-' . gmdate( 'Ymd-His' ) . '.json';

        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON is encoded and sent with application/json headers.
        echo $json;
        exit;
    }

    function adtm__plugin_version() {
        if ( ! function_exists( 'get_plugin_data' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugin_data = get_plugin_data( dirname( __FILE__ ) . '/app-ads-txt.php', false, false );

        return isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : '';
    }

    /**
     * Sanitizes the records of the settings form: sanitize_text_field() on every value, at any depth.
     */
    function adtm__sanitize_array( $array ) {
        foreach ( (array) $array as $k => $v ) {
            if ( is_array( $v ) ) {
                $array[$k] = $this->adtm__sanitize_array( $v );
            } else {
                $array[$k] = sanitize_text_field( $v );
            }
        }
        return $array;
    }

    /**
     * Sanitizes a multiline field where sanitize_textarea_field() is missing (WordPress 4.1 to 4.6).
     *
     * The steps are those of sanitize_textarea_field() since WordPress 4.7: invalid UTF-8 removed, tags
     * stripped, outer whitespace trimmed, percent-encoded octets removed. Line breaks are kept.
     */
    function adtm__sanitize_textarea_fallback( $str ) {
        if ( is_object( $str ) || is_array( $str ) ) {
            return '';
        }
        $filtered = wp_check_invalid_utf8( (string) $str );
        if ( false !== strpos( $filtered, '<' ) ) {
            $filtered = wp_pre_kses_less_than( $filtered );
            // This will strip extra whitespace for us.
            $filtered = wp_strip_all_tags( $filtered, false );
            // Use HTML entities in a special case to make sure that later newline stripping stages cannot lead to a functional tag.
            $filtered = str_replace( "<\n", "&lt;\n", $filtered );
        }
        $filtered = trim( $filtered );
        // Remove percent-encoded characters.
        $found = false;
        while ( preg_match( '/%[a-f0-9]{2}/i', $filtered, $match ) ) {
            $filtered = str_replace( $match[0], '', $filtered );
            $found = true;
        }
        if ( $found ) {
            // Strip out the whitespace that may now exist after removing percent-encoded characters.
            $filtered = trim( preg_replace( '/ +/', ' ', $filtered ) );
        }
        return $filtered;
    }

    // Settings function
    function adtm__settings_page() {
        global $adtm;
        $adtm__options = $adtm->adtm__options();
        //var_dump($adtm__options);
        // Safe Values
        $adtm__safe = array(
            "remove_settings",
            "adtm-settings",
            "adtm-faq",
            "adtm-recs"
        );
        //Set active class for navigation tabs
        $active_tab = '';
        if ( isset( $_GET['tab'] ) ) {
            $active_tab = sanitize_key( $_GET['tab'] );
        }
        $active_tab = ( isset( $_GET['tab'] ) && in_array( $active_tab, $adtm__safe ) ? $active_tab : 'adtm-settings' );
        // purchase notification
        $purchase_url = "options-general.php?page=adtm-pricing";
        $get_pro = sprintf(
            wp_kses(
                /* translators: %s: address of the page where the Pro version is purchased. */
                __( '<a href="%s">Get Pro version</a> to enable', 'app-ads-txt' ),
                array(
                    'a' => array(
                        'href'   => array(),
                        'target' => array(),
                    ),
                )
            ),
            esc_url( $purchase_url )
        );
        if ( isset( $_POST['update'] ) ) {
            // check if user is authorised
            if ( function_exists( 'current_user_can' ) && !current_user_can( 'manage_options' ) ) {
                die( 'Sorry, not allowed...' );
            }
            check_admin_referer( 'adtm__settings' );
            // Before the first save the option does not exist: start from an empty set of settings.
            if ( ! is_array( $adtm__options ) ) {
                $adtm__options = array();
            }
            // Every value is unslashed once, then sanitized. Records go through adtm__sanitize_array(), which applies
            // sanitize_text_field() to each field. The multiline rules keep their line breaks: sanitize_textarea_field()
            // where it exists (WordPress 4.7 and later), otherwise the same steps in adtm__sanitize_textarea_fallback().
            $adtm__options['app-ads'] = ( isset( $_POST['ads_field_id'] ) && !empty( $_POST['ads_field_id'] ) ? $this->adtm__sanitize_array( wp_unslash( $_POST['ads_field_id'] ) ) : "" ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized by adtm__sanitize_array().
            $adtm__options['app-ads-custom'] = ( isset( $_POST['app-ads-custom'] ) && !empty( $_POST['app-ads-custom'] ) ? ( function_exists( 'sanitize_textarea_field' ) ? sanitize_textarea_field( wp_unslash( $_POST['app-ads-custom'] ) ) : $this->adtm__sanitize_textarea_fallback( wp_unslash( $_POST['app-ads-custom'] ) ) ) : "" ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- adtm__sanitize_textarea_fallback() runs the steps of sanitize_textarea_field() before WordPress 4.7.
            // remove settings on plugin deactivation
            $adtm__options['remove_settings'] = ( isset( $_POST['remove_settings'] ) && in_array( wp_unslash( $_POST['remove_settings'] ), $adtm__safe ) ? sanitize_text_field( wp_unslash( $_POST['remove_settings'] ) ) : false );
            // Ads.txt Settings
            $adtm__options['ads-txt'] = ( isset( $_POST['ads_txt_field_id'] ) && !empty( $_POST['ads_txt_field_id'] ) ? $this->adtm__sanitize_array( wp_unslash( $_POST['ads_txt_field_id'] ) ) : "" ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized by adtm__sanitize_array().
            $adtm__options['ads-txt-custom'] = ( isset( $_POST['ads-txt-custom'] ) && !empty( $_POST['ads-txt-custom'] ) ? ( function_exists( 'sanitize_textarea_field' ) ? sanitize_textarea_field( wp_unslash( $_POST['ads-txt-custom'] ) ) : $this->adtm__sanitize_textarea_fallback( wp_unslash( $_POST['ads-txt-custom'] ) ) ) : "" ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- adtm__sanitize_textarea_fallback() runs the steps of sanitize_textarea_field() before WordPress 4.7.
            update_option( 'app-ads-txt', $adtm__options );
            // update options
            echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Settings saved.', 'app-ads-txt' ) . '</strong></p></div>';
        }
        ?>

    <div class="wrap adtm-containter">

        <h2><span class="dashicons dashicons-media-text" style="margin-top: 6px; font-size: 24px;"></span> Ads.txt & App-Ads.txt Manager <?php 
        echo esc_html__( 'Settings', 'app-ads-txt' );
        ?></h2>

    <h2 class="nav-tab-wrapper">

        <a href="<?php 
        echo esc_url( '?page=adtm&tab=adtm-settings' );
        ?>" 
        class="nav-tab <?php 
        echo ( $active_tab == 'adtm-settings' ? 'nav-tab-active' : '' );
        ?>"><?php echo esc_html__( 'Settings', 'app-ads-txt' ); ?></a>
        
        <a href="<?php 
        echo esc_url( '?page=adtm&tab=adtm-faq' );
        ?>" 
        class="nav-tab <?php 
        echo ( $active_tab == 'adtm-faq' ? 'nav-tab-active' : '' );
        ?>"><?php echo esc_html__( 'FAQ', 'app-ads-txt' ); ?></a>
        
        <a href="<?php 
        echo esc_url( '?page=adtm&tab=adtm-recs' );
        ?>" 
        class="nav-tab <?php 
        echo ( $active_tab == 'adtm-recs' ? 'nav-tab-active' : '' );
        ?>"><?php echo esc_html__( 'Recommendations', 'app-ads-txt' ); ?></a>

    </h2>

    <?php 
        if ( $active_tab == 'adtm-settings' ) {
            ?>

    <!-- Start Settings -->
    <div class="adtm-row">
        
        <!-- Start Main Settings Column -->
        <div class="adtm-column col-9">

            <div class="adtm-main">

                <form method="post">
                    
                    <?php 
            if ( function_exists( 'wp_nonce_field' ) ) {
                wp_nonce_field( 'adtm__settings' );
            }
            ?>

        <div class="adtm-tabs">

            <ul class="tabs">
                <li class="tab-link current" data-tab="tab-1"><?php echo esc_html__( 'Ads.txt Settings', 'app-ads-txt' ); ?></li>
                <li class="tab-link" data-tab="tab-2"><?php echo esc_html__( 'App-Ads.txt Settings', 'app-ads-txt' ); ?></li>
            </ul>

            <!-- START App-Ads.txt TAB -->
            <div id="tab-1" class="tab-content current">     
                
                <?php 
            include_once dirname( __FILE__ ) . '/admin-ui-inc/ads-txt-inc.php';
            ?>

            </div>
            <!-- END App-Ads.txt Tab -->

            <!-- START Ads.txt TAB -->
            <div id="tab-2" class="tab-content">

                <?php 
            include_once dirname( __FILE__ ) . '/admin-ui-inc/app-ads-txt-inc.php';
            ?>

            </div>
            <!-- END Ads.txt TAB -->

        </div><!-- container --> 
                
        <div class="adtm-alert adtm-warning">
            <span class="closebtn">&times;</span>
            <?php 
            echo esc_html__( 'Warning: make sure to clear your cache after saving changes.', 'app-ads-txt' );
            ?>
        </div>

        <hr>

        <div class="adtm-row">

            <div class="adtm-column col-3">
                
                <span class="adtm-label">
                    <?php 
            echo esc_html__( 'Delete Settings', 'app-ads-txt' );
            ?></span>
                </div>

            <div class="adtm-column col-9">
                
                <label class="adtm-switch">

                    <input type="checkbox" id="remove_settings" name="remove_settings" value="remove_settings" <?php 
            if ( isset( $adtm__options['remove_settings'] ) && !empty( $adtm__options['remove_settings'] ) ) {
                echo 'checked="checked"';
            }
            ?> />

                    <span class="adtm-slider adtm-round"></span>

                </label>
                &nbsp;
                <span><?php 
            echo esc_html__( 'Checking this box will remove ALL settings (app-ads.txt & ads.txt) when you deactivate plugin.', 'app-ads-txt' );
            ?></span>
                
            </div>

        </div>
       
        <p class="submit"><input type="submit" name="update" class="button-primary" value="<?php 
            echo esc_html__( 'Save Changes', 'app-ads-txt' );
            ?>" /></p>

        </form>

        <?php include dirname( __FILE__ ) . '/admin-ui-inc/evidence-panel.php'; ?>

                                    
        <div class="adtm-note" style="margin-top: 5px;">

            <p><?php 
            echo esc_html__( 'Note: app-ads.txt & ads.txt Manager creates virtual app-ads.txt & ads.txt files. Please make sure that your permalinks are enabled and there is no physical app-ads.txt & ads.txt file on your server. If you\'re using any kind of cache then make sure to clear it after Saving Changes. Please read FAQ for more details.', 'app-ads-txt' );
            ?></p>
            <p><?php 
            echo esc_html__( 'If app-ads.txt is still not working. Please try to save Settings >', 'app-ads-txt' );
            ?> <a href="options-permalink.php"><?php 
            echo esc_html__( 'Permalinks', 'app-ads-txt' );
            ?></a>
            &nbsp; <?php 
            echo sprintf(
                wp_kses(
                    /* translators: %s: address of the screenshot of the Permalinks settings. */
                    __( '(Check <a href="%s" target="_blank">Screenshot</a>)', 'app-ads-txt' ),
                    array(
                        'a' => array(
                            'href'   => array(),
                            'target' => array(),
                        ),
                    )
                ),
                esc_url( plugin_dir_url( __FILE__ ) . '/assets/imgs/permalinks.png' )
            );
            ?></p>

        </div>

        <div class="adtm-alert adtm-success">
            <span class="closebtn">&times;</span>
            <?php 
            echo esc_html__( 'Make sure search engines can crawl your .txt files. Optimize your robots.txt with', 'app-ads-txt' );
            ?> <a href="https://wordpress.org/plugins/better-robots-txt/">Better Robots.txt</a>
        </div>
        
        <br />
        
        <div class="adtm-row">
            <label><?php echo esc_html__( 'Common app-ads.txt snippet:', 'app-ads-txt' ); ?></label>
            <div class="adtm-tooltip">
                <span class="dashicons dashicons-editor-help"></span>
                <span class="adtm-tooltiptext">
                    <?php 
            echo esc_html__( 'Just a sample for copy-paste purpose. Make sure to change itaccordingaly inside custom rules box.', 'app-ads-txt' );
            ?>
                </span>
            </div>
            <textarea rows="4" class="adtm-area" id="adtm-snippet" disabled>
#Google Adsense
google.com, pub-PUBID, DIRECT, uFt9u99PqH2rBF7R2vGdjCVdBgu

#Bing Ads
bing.com, pubID, DIRECT, TkP7rKhxx8GRJq3hDkvNWbakuP6

#Outbrain
outbrain.com, pubID, DIRECT
            </textarea>
        </div>
                
        <?php 
            include dirname( __FILE__ ) . '/inc/seo-recommendations.php';
            ?>
    
    </div> <!-- End adtm-main -->
    
</div> <!-- End main settings adtm-column col-8 -->

    <?php 
            // Sidebar
            include dirname( __FILE__ ) . '/inc/sidebar.php';
        }
        if ( $active_tab == 'adtm-ads-txt' ) {
            include dirname( __FILE__ ) . '/ads-txt-admin.php';
        }
        if ( $active_tab == 'adtm-faq' ) {
            include dirname( __FILE__ ) . '/inc/faq.php';
        }
        if ( $active_tab == 'adtm-recs' ) {
            include dirname( __FILE__ ) . '/inc/recommendations.php';
        }
        ?>

</div>

    <?php 
    }

}

// End Settings class
$adtm__settings = new adtm__settings();
