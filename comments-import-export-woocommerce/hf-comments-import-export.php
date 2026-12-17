<?php

/**
 * Plugin Name: Comments Import & Export
 * Plugin URI: https://wordpress.org/plugins/comments-import-export-woocommerce/
 * Description: Import and Export WordPress Comments From and To your Website.
 * Author: WebToffee
 * Author URI: https://www.webtoffee.com/
 * Version: 2.5.6
 * Requires at least: 4.6
 * Requires PHP: 7.0
 * Text Domain: comments-import-export-woocommerce
 * Domain Path: /lang
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

if (!defined('WPINC')) {
   return;
}
if (!defined('HW_CMT_IMP_EXP_ID')) {

    define("HW_CMT_IMP_EXP_ID", "hw_cmt_imp_exp");
}

if (!defined('HW_CMT_CSV_IM_EX')) {

    define("HW_CMT_CSV_IM_EX", "hw_cmt_csv_im_ex");
}

if (!defined('WBTE_CMT_IMP_EXP_VERSION')) {

    define("WBTE_CMT_IMP_EXP_VERSION", '2.5.6');
}

define('HF_CMT_IM_EX_PATH_URL',  plugin_dir_url(__FILE__));

add_action('plugins_loaded', 'hf_cmt_impexpcsv_load_textdomain');
if (!function_exists('hf_cmt_impexpcsv_load_textdomain')) {
    function hf_cmt_impexpcsv_load_textdomain() {
        load_plugin_textdomain(
            'comments-import-export-woocommerce',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages/'
        );
    }
}

require_once(ABSPATH."wp-admin/includes/plugin.php");
// Change the Pack IF BASIC  mention switch('BASIC') ELSE mention switch('PREMIUM')

    register_deactivation_hook(__FILE__, 'eh_deactivate_work');
    // Enter your plugin unique option name below update_option function
    function eh_deactivate_work()
    {
        update_option('cmt_ex_im_option', '');
    }
    
    if (!class_exists('HW_Product_Comments_Import_Export_CSV')) :

            /**
             * Main CSV Import class
             */
        class HW_Product_Comments_Import_Export_CSV {

            public $cron;
            public $cron_import;

                /**
                 * Constructor
                 */
                public function __construct() {
                    define('HW_CMT_ImpExpCsv_FILE', __FILE__);
                    if (is_admin()) {
                        add_action('admin_notices', array($this, 'hw_product_comments_ie_admin_notice'), 15);
                    }

                    add_filter('woocommerce_screen_ids', array($this, 'woocommerce_screen_ids'));
                    add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'hw_plugin_action_links'));
                    add_action('init', array($this, 'catch_export_request'), 20);
                    add_action('init', array($this, 'catch_save_settings'), 20);
                    add_action('admin_init', array($this, 'register_importers'));
                    
                    add_filter('admin_footer_text', array($this, 'WT_admin_footer_text'), 100);
                    add_action('wp_ajax_wcie_wt_review_plugin', array($this, "review_plugin"));
                    
                    // Add filter for BFCM banner screens
                    add_filter('wt_bfcm_banner_screens', array($this, 'wt_bfcm_banner_screens'));

                    include_once( 'includes/class-hf_cmt_impexpcsv-system-status-tools.php' );
                    include_once( 'includes/class-hf_cmt_impexpcsv-admin-screen.php' );
                    include_once( 'includes/importer/class-hf_cmt_impexpcsv-importer.php' );
                    require_once( 'includes/class-hf_cmt_impexpcsv-cron.php' );
                    
                    $this->cron = new HW_Cmt_ImpExpCsv_Cron();
                    register_activation_hook(__FILE__, array($this->cron, 'hw_new_scheduled_cmt_export'));
                    register_deactivation_hook(__FILE__, array($this->cron, 'clear_hw_scheduled_cmt_export'));


                    if (defined('DOING_AJAX')) {
                        include_once( 'includes/class-hf_cmt_impexpcsv-ajax-handler.php' );
                    }

                    require_once( 'includes/class-hf_cmt_impexpcsv-import-cron.php' );
                    $this->cron_import = new HW_Cmt_ImpExpCsv_ImportCron();
                    register_activation_hook(__FILE__, array($this->cron_import, 'hw_new_scheduled_cmt_import'));
                    register_deactivation_hook(__FILE__, array($this->cron_import, 'clear_hw_scheduled_cmt_import'));
                    
                    // uninstall feedback catch
                    include_once 'includes/class-wf-cmt_impexp-plugin-uninstall-feedback.php';
                    
                    // review request
                    include_once 'includes/class-wt-cmt_impexp-plugin-review-request.php';
                    
                    // BFCM 2025 Banner
                    include_once 'includes/banner/class-wt-bfcm-twenty-twenty-five.php';
                    
                    // Smart Coupons Analytics Banner
                    include_once 'includes/banner/class-wbte-smart-coupons-analytics-banner.php';
                }

                public function hw_plugin_action_links($links) {                    
                    $plugin_links = array(
                        '<a href="' . admin_url('admin.php?page=hw_cmt_csv_im_ex') . '">' . __('Import Export', 'comments-import-export-woocommerce') . '</a>',
                        '<a href="https://www.webtoffee.com/setting-up-wordpress-woocommerce-comments-import-export-plugin" target="_blank">' . __('Documentation', 'comments-import-export-woocommerce') . '</a>',
                        '<a href="https://wordpress.org/support/plugin/comments-import-export-woocommerce/" target="_blank">' . __('Support', 'comments-import-export-woocommerce') . '</a>',
                        '<a href="https://www.webtoffee.com/plugins/" target="_blank"  style="color:#3db634;">' . __('Premium Plugins', 'comments-import-export-woocommerce') . '</a>',
                        '<a target="_blank" style="color:#f909ff;" href="https://wordpress.org/support/plugin/comments-import-export-woocommerce/reviews#new-post">' . __('Review', 'comments-import-export-woocommerce') . '</a>',
                        );
                      if (array_key_exists('deactivate', $links)) {
                    $links['deactivate'] = str_replace('<a', '<a class="cmt-deactivate-link"', $links['deactivate']);
                }
                    return array_merge($plugin_links, $links);
                }

                function hw_product_comments_ie_admin_notice() {

                    // The FTP export and the Settings save redirect with "hw_product_comment_ie_msg". This
                    // read "hw_product_Comment_ie_msg" (capital C), so the FTP export result never showed.
                    // The old spelling is still read in case anything else links with it.
                    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display of a message code.
                    if (isset($_GET['hw_product_comment_ie_msg'])) {
                        $ie_msg = sanitize_text_field(wp_unslash($_GET['hw_product_comment_ie_msg']));
                    } elseif (isset($_GET['hw_product_Comment_ie_msg'])) {
                        $ie_msg = sanitize_text_field(wp_unslash($_GET['hw_product_Comment_ie_msg']));
                    } else {
                        $ie_msg = '';
                    }
                    // phpcs:enable WordPress.Security.NonceVerification.Recommended
                    if (empty($ie_msg)) {
                        return;
                    }

                    switch ($ie_msg) {
                        case "1":
                        echo '<div class="notice notice-success"><p>' . esc_html__('Successfully uploaded via FTP.', 'comments-import-export-woocommerce') . '</p></div>';
                        break;
                        case "2":
                        echo '<div class="notice notice-error"><p>' . esc_html__('Error while uploading via FTP.', 'comments-import-export-woocommerce') . '</p></div>';
                        break;
                        case "3":
                        echo '<div class="notice notice-error"><p>' . esc_html__('Please choose the file in CSV format either using Method 1 or Method 2.', 'comments-import-export-woocommerce') . '</p></div>';
                        break;
                        case "4":
                        echo '<div class="notice notice-error"><p>' . esc_html__('Settings saved, but the FTP server address or port is not valid, so FTP export and scheduled import will fail. Enter only the host name or IP address, without ftp:// or a port number, and a port from 1 to 65535.', 'comments-import-export-woocommerce') . '</p></div>';
                        break;
                    }
                }

                /**
                 * Add screen ID
                 */
                public function woocommerce_screen_ids($ids) {
                    $ids[] = 'admin'; // For import screen
                    return $ids;
                }

                /**
                 * Catches an export request and exports the data. This class is only loaded in admin.
                 */
                public function catch_export_request() {
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification not needed.
                    $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : ''; // @codingStandardsIgnoreLine.
                    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // @codingStandardsIgnoreLine.
                    
                    if (!empty($action) && !empty($page) && $page == 'hw_cmt_csv_im_ex') {
                        switch ($action) {
                            case "export" :
                            $user_ok = self::hf_user_permission();
                            if ($user_ok) {
                                include_once( 'includes/exporter/class-hf_cmt_impexpcsv-exporter.php' );
                                HW_Cmt_ImpExpCsv_Exporter::do_export();
                            } else {
                                self::safe_admin_redirect(wp_login_url());
                                exit;
                            }
                            break;
                        }
                    }
                }

                public function catch_save_settings() {
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification not needed.
                    $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : ''; // @codingStandardsIgnoreLine.
                    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // @codingStandardsIgnoreLine.
                    if (!empty($action) && !empty($page) && $page == 'hw_cmt_csv_im_ex') {
                        switch ($action) {
                            case "settings" :
                            include_once( 'includes/settings/class-hf_cmt_impexpcsv-settings.php' );
                            HW_Cmt_ImpExpCsv_Settings::save_settings();
                            break;
                        }
                    }
                }

                /**
                 * Register importers for use
                 */
                public function register_importers() {
                    register_importer('product_comments_csv', 'WooCommerce Product Comments (CSV)', __('Import <strong>product Comments</strong> to your store via a csv file.', 'comments-import-export-woocommerce'), 'HW_Cmt_ImpExpCsv_Importer::product_importer');
                    register_importer('product_comments_csv_cron', 'WooCommerce Product Comments (CSV)', __('Cron Import <strong>product Comments</strong> to your store via a csv file.', 'comments-import-export-woocommerce'), 'WF_Cmt_ImpExpCsv_ImportCron::product_importer');
                }

                public static function hf_user_permission() {
                    $cap = apply_filters( 'hf_user_permission_capability', 'moderate_comments' );
                    return current_user_can( $cap );
                }

                /**
                 * Whether a value can be used as an FTP/SFTP server address.
                 *
                 * Accepts an IPv4 or IPv6 address, or a host name such as ftp.example.com or localhost.
                 * FILTER_VALIDATE_DOMAIN on its own only checks label lengths, so text such as
                 * "bad host!!" or "ftp://ftp.example.com" passed and the user got a connection error
                 * instead of being told the address was wrong.
                 *
                 * @param mixed $host Address as entered.
                 * @return bool
                 */
                public static function is_valid_ftp_host( $host ) {
                    $host = is_string( $host ) ? trim( $host ) : '';
                    if ( '' === $host ) {
                        return false;
                    }
                    if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
                        return true;
                    }
                    // Underscores are not allowed in DNS host names, but local names such as Docker service
                    // names (ftp_server) use them and do resolve. Allow them inside a name so a server that
                    // connected before still does.
                    if ( false === filter_var( str_replace( '_', '-', $host ), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ) {
                        return false;
                    }
                    // A name whose last part is only digits is a mistyped IPv4 address (192.168.1.300, 10.0.0).
                    $labels = explode( '.', rtrim( $host, '.' ) );
                    return ! preg_match( '/^[0-9]+$/', (string) end( $labels ) );
                }

                /**
                 * Checks an FTP/SFTP server address and port before any connection is made.
                 *
                 * @param mixed $host Server address.
                 * @param mixed $port Port as entered or saved; 0 or empty means the default.
                 * @return string Empty when both can be used, otherwise a message for the user.
                 */
                public static function get_ftp_address_error( $host, $port = 21 ) {
                    if ( ! self::is_valid_ftp_host( $host ) ) {
                        return __( 'Invalid FTP server address. Enter only the host name or IP address, without ftp:// or a port number.', 'comments-import-export-woocommerce' );
                    }
                    if ( ! self::is_valid_ftp_port( $port ) ) {
                        return __( 'Invalid FTP port. Enter a number from 1 to 65535.', 'comments-import-export-woocommerce' );
                    }
                    return '';
                }

                /**
                 * Whether a port can be used: blank or 0 (the default port) or a whole number up to 65535.
                 *
                 * Checks the value as entered. The old check ran absint() first, which turned "-5" into
                 * port 5 and "21abc" into port 21, so a mistyped port was used instead of reported.
                 *
                 * @param mixed $port Port as entered or saved.
                 * @return bool
                 */
                public static function is_valid_ftp_port( $port ) {
                    if ( is_int( $port ) ) {
                        return $port >= 0 && $port <= 65535;
                    }
                    $port = ( is_string( $port ) || null === $port ) ? trim( (string) $port ) : 'invalid';
                    return '' === $port || ( ctype_digit( $port ) && (int) $port <= 65535 );
                }

                /**
                 * wp_safe_redirect() to a page on this site's admin host.
                 *
                 * wp_safe_redirect() only allows the host of home_url(). When the admin is on another
                 * host (site_url() and home_url() differ, as on many headless sites), a redirect to our
                 * own admin page fell back to the Dashboard and the notice it carried was lost. The admin
                 * host is allowed for this one redirect; any other host is still refused.
                 *
                 * @param string $url URL to redirect to.
                 * @return bool Whether the redirect was sent.
                 */
                public static function safe_admin_redirect( $url ) {
                    $admin      = wp_parse_url( admin_url() );
                    $admin_host = isset( $admin['host'] ) ? $admin['host'] : '';
                    $allow      = function ( $hosts ) use ( $admin_host ) {
                        if ( '' !== $admin_host ) {
                            $hosts[] = $admin_host;
                        }
                        return $hosts;
                    };
                    add_filter( 'allowed_redirect_hosts', $allow );
                    try {
                        return wp_safe_redirect( $url );
                    } finally {
                        // Also when a wp_redirect filter throws, so the extra host never outlives this call.
                        remove_filter( 'allowed_redirect_hosts', $allow );
                    }
                }
                
                public function WT_admin_footer_text($footer_text) {
                    if (!self::hf_user_permission()) {
                        return $footer_text;
                    }

                    $screen = get_current_screen();
                    $allowed_screen_ids = array('comments_page_hw_cmt_csv_im_ex');
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification not needed.
                    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // @codingStandardsIgnoreLine.
                    $import = isset($_GET['import']) ? sanitize_text_field(wp_unslash($_GET['import'])) : ''; // @codingStandardsIgnoreLine.
                    
                    if (in_array($screen->id, $allowed_screen_ids) || ($page == 'hw_cmt_csv_im_ex')|| ($import == 'product_comments_csv')) {
                        
                        if (!get_option('wcie_wt_plugin_reviewed')) {
                            
                            // Translators: %1$s is the link to the plugin review page with 5 stars symbol.
                            $review_text = __( 'If you like the plugin please leave us a %1$s review.', 'comments-import-export-woocommerce' );

                            $stars_link = sprintf(
                                '<a href="https://wordpress.org/support/plugin/comments-import-export-woocommerce/reviews#new-post" target="_blank" class="wt-review-link" data-rated="%s">%s</a>',
                                esc_attr__( 'Thanks :)', 'comments-import-export-woocommerce' ),
                                str_repeat( '&#9733;', 5 )
                            );

                            $footer_text = wp_kses_post( sprintf( $review_text, $stars_link ) );
                        } else {
                            $footer_text = __('Thank you for your review.', 'comments-import-export-woocommerce');
                        }
                    }

                    return '<i>' . $footer_text . '</i>';
                }

                public function review_plugin() {
                    if (!self::hf_user_permission()) {
                        wp_die(-1);
                    }
                    update_option('wcie_wt_plugin_reviewed', 1);
                    wp_die();
                }

                /**
                 * Set screens to show BFCM promotional banner
                 *
                 * @since 2.4.7
                 * @param array $screens Array of screen IDs
                 * @return array Modified array of screen IDs
                 */
                public function wt_bfcm_banner_screens( $screens ) {
                    $screens[] = 'comments_page_hw_cmt_csv_im_ex';
                    return $screens;
                }

                /**
                 * To Check if the current date is on or between the start and end date of black friday and cyber monday banner.
                 * @since 2.4.7
                 */
                public static function is_bfcm_season() {
                    $start_date   = new DateTime( '17-NOV-2025, 12:00 AM', new DateTimeZone( 'Asia/Kolkata' ) ); // Start date.
                    $current_date = new DateTime( 'now', new DateTimeZone( 'Asia/Kolkata' ) ); // Current date.
                    $end_date     = new DateTime( '04-DEC-2025, 11:59 PM', new DateTimeZone( 'Asia/Kolkata' ) ); // End date.

                    // Check if the date is on or between the start and end date of black friday and cyber monday banner for 2025.
                    if ( $current_date < $start_date || $current_date > $end_date ) {
                        return false;
                    }
                    return true;
                }

    }

            endif;

            new HW_Product_Comments_Import_Export_CSV();

/*
 *  Displays update information for a plugin. 
 */
function wt_comments_import_export_woocommerce_update_message( $data, $response )
{
    if(isset( $data['upgrade_notice']))
    {
        printf(
        '<div class="update-message wt-update-message">%s</div>',
           wp_kses_post($data['upgrade_notice'])
        );
    }
}
add_action( 'in_plugin_update_message-comments-import-export-woocommerce/hf-comments-import-export.php', 'wt_comments_import_export_woocommerce_update_message', 10, 2 );
