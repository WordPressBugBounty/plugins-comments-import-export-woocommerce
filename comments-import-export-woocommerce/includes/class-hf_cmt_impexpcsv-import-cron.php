<?php
if (!defined('ABSPATH'))
    exit; // Exit if accessed directly

class HW_Cmt_ImpExpCsv_ImportCron {

    public $settings;
    public $file_url;
    public $error_message;

    public $imports_enabled;
    public $settings_ftp_import;

    public function __construct() {
        add_filter('cron_schedules', array($this, 'hw_auto_import_schedule'));
        add_action('init', array($this, 'hw_new_scheduled_cmt_import'));
        add_action('hw_cmt_csv_im_ex_auto_import_products', array($this, 'hw_scheduled_import_products'));
        $this->settings = get_option('woocommerce_' . HW_CMT_IMP_EXP_ID . '_settings', null);
        $this->settings_ftp_import = get_option('hw_shipment_tracking_importer_ftp', null);
        $this->imports_enabled = FALSE;
        if (isset($this->settings) && isset($this->settings['auto_import']) && $this->settings['auto_import'] === 'Enabled' && isset($this->settings['enable_ftp_ie']) && $this->settings['enable_ftp_ie'] == TRUE )
            $this->imports_enabled = TRUE;
        
    }

    public function hw_auto_import_schedule($schedules) {
        if ($this->imports_enabled) {
            $import_interval = $this->settings['auto_import_interval'];
            if ($import_interval) {
                $schedules['import_interval'] = array(
                    'interval' => (int) $import_interval * 60,
                    // translators: %d is the interval
                    'display' => sprintf(__('Every %d minutes', 'comments-import-export-woocommerce'), (int) $import_interval)
                );
            }
        }
        return $schedules;
    }

    public function hw_new_scheduled_cmt_import() {
        if ($this->imports_enabled) { 
            if ( ! wp_next_scheduled('hw_cmt_csv_im_ex_auto_import_products') ) {
                $start_time = $this->settings['auto_import_start_time'];
                $current_time = current_time('timestamp');
                if ($start_time) {
                    if ($current_time > strtotime('today ' . $start_time, $current_time)) {
                        $start_timestamp = strtotime('tomorrow ' . $start_time, $current_time) - ( get_option('gmt_offset') * HOUR_IN_SECONDS );
                    } else {
                        $start_timestamp = strtotime('today ' . $start_time, $current_time) - ( get_option('gmt_offset') * HOUR_IN_SECONDS );
                    }
                } else {
                    $import_interval = $this->settings['auto_import_interval'];
                    $start_timestamp = strtotime("now +{$import_interval} minutes");
                }
                wp_schedule_event($start_timestamp, 'import_interval', 'hw_cmt_csv_im_ex_auto_import_products');
            }
        }
    }

    public static function load_wp_importer() {
        // Load Importer API
        require_once ABSPATH . 'wp-admin/includes/import.php';

        if (!class_exists('WP_Importer')) {
            $class_wp_importer = ABSPATH . 'wp-admin/includes/class-wp-importer.php';
            if (file_exists($class_wp_importer)) {
                require $class_wp_importer;
            }
        }
    }

    public function hw_scheduled_import_products() {

		// Another importer may have defined it earlier in this cron run.
		if ( ! defined( 'WP_LOAD_IMPORTERS' ) ) {
			define( 'WP_LOAD_IMPORTERS', true );
		}
        HW_Cmt_ImpExpCsv_ImportCron::product_importer();
      
        if($this->handle_ftp_for_autoimport()){
            if($this->settings['auto_import_merge']){ $_GET['merge'] = 1; } else { $_GET['merge'] = 0; }    
          

			// Use the mapping file chosen in Settings.
			list( $mapping, $eval_field ) = $this->get_auto_import_profile();

			// Start from an empty parent-ID map, as the manual import does. A map left over
			// from an earlier import attached replies to unrelated comments.
			delete_option( 'wt_post_comment_alter_id' );
			$GLOBALS['HW_CSV_Comments_Import']->import_start( $this->file_url, $mapping, 0, null, $eval_field );
            $GLOBALS['HW_CSV_Comments_Import']->import();
            $GLOBALS['HW_CSV_Comments_Import']->import_end();
			delete_option( 'wt_post_comment_alter_id' );

			// The downloaded copy is only needed for this run.
			wp_delete_file( $this->file_url );
			// Return rather than die: other events due in this WP-Cron run still have to run.
			return;
		}

		/* translators: %s: reason the file could not be fetched. */
		$this->log_import_error( sprintf( __( 'Fetching file failed. Reason: %s', 'comments-import-export-woocommerce' ), $this->error_message ) );
	}

	/**
	 * Writes a scheduled-import error to the importer's log.
	 *
	 * The importer only has a logger when WooCommerce is active. Without it the message goes
	 * to the PHP error log, as the manual FTP import does.
	 *
	 * @param string $message Error message. Tags are removed.
	 */
	private function log_import_error( $message ) {
		$message  = trim( wp_strip_all_tags( $message ) );
		$importer = isset( $GLOBALS['HW_CSV_Comments_Import'] ) ? $GLOBALS['HW_CSV_Comments_Import'] : null;
		$logger   = ( is_object( $importer ) && isset( $importer->log ) && is_object( $importer->log ) ) ? $importer->log : null;

		if ( $logger && method_exists( $logger, 'log' ) ) {
			$logger->log( 'error', $message, array( 'source' => 'csv-import' ) );
		} elseif ( $logger && method_exists( $logger, 'add' ) ) {
			$logger->add( 'csv-import', $message );
		} else {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- No WooCommerce logger without WooCommerce.
			error_log( 'Comments Import Export scheduled import: ' . $message );
		}
	}

    public function clear_hw_scheduled_cmt_import() {
        wp_clear_scheduled_hook('hw_cmt_csv_im_ex_auto_import_products');
    }
    
    
    
    private function handle_ftp_for_autoimport() {

        $enable_ftp_ie = $this->settings['enable_ftp_ie'];
        
		if ( ! $enable_ftp_ie ) {
			$this->error_message = 'FTP is turned off in Settings.';
			return false;
		}
       
        $ftp_server = $this->settings['ftp_server'];
        $ftp_user = $this->settings['ftp_user'];
        $ftp_password = $this->settings['ftp_password'];
        $ftp_port = $this->settings['ftp_port'];
        $use_ftps = $this->settings['use_ftps'];
        $ftp_server_path = $this->settings['ftp_server_path'];
        $use_pasv = $this->settings['use_pasv'];


		// Download to a random-named file in the system temp folder. The old fixed
		// plugins/comments-import-export-woocommerce/temp-import.csv stayed publicly
		// downloadable. hw_scheduled_import_products() deletes the file after the import.
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$local_file  = wp_tempnam( 'wt-cmt-auto-import.csv' );
		$server_file = $ftp_server_path;
		// Check the saved port before absint(), which turned "-5" into port 5.
		$this->error_message = HW_Product_Comments_Import_Export_CSV::get_ftp_address_error( $ftp_server, $ftp_port );
		$ftp_port            = absint( $ftp_port ) ? absint( $ftp_port ) : 21;
		$success             = false;

		if ( '' !== $this->error_message ) {
			// Address saved in Settings is not usable: do not try to connect.
			$this->error_message .= "\n";
		} elseif ( 22 === $ftp_port ) {
			// Port 22 means SFTP, as in the manual import and the export. The old check for the
			// SFTP class was always true, so FTP and FTPS servers were sent an SSH handshake.
			include_once plugin_dir_path( __FILE__ ) . 'vendor/sftp-modules/sftp.php';
			$sftp_import = new class_wf_sftp_import_export();
			if ( empty( $server_file ) ) {
				$this->error_message = "Please Complete fill the sFTP Details. \n";
			} elseif ( ! $sftp_import->connect( $ftp_server, $ftp_user, $ftp_password, $ftp_port ) ) {
				$this->error_message = "Not able to connect to the server please check <b>sFTP Server Host / IP</b> and <b>Port number</b>. \n";
			} else {
				$file_contents = $sftp_import->get_contents( $server_file );
				if ( ! empty( $file_contents ) ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temp file outside WP_Filesystem's scope.
					$success = false !== file_put_contents( $local_file, $file_contents );
				} else {
					$sftp_errors         = $sftp_import->getErrors();
					$this->error_message = is_array( $sftp_errors ) ? implode( ',', $sftp_errors ) : '';
				}
			}
		} else {
			// FTPS never falls back to plain FTP, which would send the password in cleartext.
			$ftp_conn = $use_ftps ? ftp_ssl_connect( $ftp_server, $ftp_port ) : ftp_connect( $ftp_server, $ftp_port );
			if ( false === $ftp_conn ) {
				$this->error_message = "There is connection problem\n";
			} elseif ( ! ftp_login( $ftp_conn, $ftp_user, $ftp_password ) ) {
				$this->error_message = "Not able to login \n";
			} else {
				if ( $use_pasv ) {
					ftp_pasv( $ftp_conn, true );
				}
				$success = ftp_get( $ftp_conn, $local_file, $server_file, FTP_BINARY );
			}
			if ( false !== $ftp_conn ) {
				ftp_close( $ftp_conn );
			}
		}

		if ( ! $success ) {
			wp_delete_file( $local_file );
			if ( '' === $this->error_message ) {
				$this->error_message = "There was a problem\n";
			}
			// hw_scheduled_import_products() logs the reason. Dying here also stopped the other cron events.
			return false;
		}

		$this->file_url = $local_file;
		return true;
	}

	/**
	 * Mapping file chosen for scheduled imports in Settings.
	 *
	 * @return array Column mapping and evaluation fields, both empty when no mapping file is chosen or found.
	 */
	private function get_auto_import_profile() {
		$profile = isset( $this->settings['auto_import_profile'] ) ? (string) $this->settings['auto_import_profile'] : '';
		if ( '' === $profile ) {
			return array( array(), array() );
		}

		// The manual import reads mapping files from the first option. The Settings dropdown lists the second.
		foreach ( array( 'hw_prod_comment_csv_imp_exp_mapping', 'hw_prod_cmt_csv_imp_exp_mapping' ) as $option_name ) {
			$saved = get_option( $option_name );
			if ( is_array( $saved ) && isset( $saved[ $profile ] ) && is_array( $saved[ $profile ] ) && isset( $saved[ $profile ][0], $saved[ $profile ][1] ) ) {
				return array( (array) $saved[ $profile ][0], (array) $saved[ $profile ][1] );
			}
		}

		return array( array(), array() );
	}

    public static function product_importer() {
           
		if ( ! defined( 'WP_LOAD_IMPORTERS' ) ) {
			return;
		}

		self::load_wp_importer();

		// includes
		require_once 'importer/class-hf_cmt_impexpcsv-import.php';
		require_once 'importer/class-hf-csv-parser.php';
                
        $class_wc_logger = ABSPATH . 'wp-includes/pluggable.php';
                
		$GLOBALS['HW_CSV_Comments_Import'] = new HW_Cmt_ImpExpCsv_Import();
        $GLOBALS['HW_CSV_Comments_Import']->import_page = 'comments_csv_cron';
        $GLOBALS['HW_CSV_Comments_Import']->delimiter = ','; // need to give option in settingn , if some queries are coming
	}

    

}