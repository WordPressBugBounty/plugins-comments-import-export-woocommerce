<?php

if (!defined('ABSPATH')) {
    exit;
}

class HW_Cmt_ImpExpCsv_Exporter
{

    /**
     * WordPress Comments Exporter Tool
     */
    public static function do_export($cmt_ids = array())
    {

        global $wpdb;

        if (isset($_GET['_wpnonce'])) {
            $_nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce']));
        } elseif (isset($_POST['_wpnonce'])) {
            $_nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce']));
        } else {
            $_nonce = '';
        }

        $do_action = isset($_REQUEST['action']) ? sanitize_text_field(wp_unslash($_REQUEST['action'])) : '';

        if ('download_to_cmtiew_csv_hf' === $do_action) {
            if (!check_admin_referer('bulk-comments')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'comments-import-export-woocommerce'));
            }
        } else {
            if ( ! wp_doing_cron() && ! wp_verify_nonce($_nonce, 'comments-import-export-woocommerce') ) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'comments-import-export-woocommerce'));
            }
        }
        if (!function_exists('get_current_screen')) {
            require_once(ABSPATH . 'wp-admin/includes/screen.php');
        }
        if (!empty($cmt_ids)) {
            $selected_cmt_ids = implode(', ', $cmt_ids);
        } else {
            $selected_cmt_ids = '';
        }

        $export_limit = !empty($_POST['limit']) ? intval(wp_unslash($_POST['limit'])) : 999999999;
        $limit = 100;
        $delimiter = !empty($_POST['delimiter']) ? sanitize_text_field(wp_unslash($_POST['delimiter'])) : ','; // WPCS: CSRF ok, input var ok.
        $articles = !empty($_POST['articles']) ? array_map('absint', wp_unslash($_POST['articles'])) : array();
        $products = !empty($_POST['products']) ? array_map('absint', wp_unslash($_POST['products'])) : array();
        if ($limit > $export_limit)
            $limit = $export_limit;

        if (isset($_POST['woo_enable']) && absint($_POST['woo_enable']) !== 0) {
            $woo_set = '1';
            $product_enable = 'product';
            $cmd_type = 'woodiscuz';
        } else {
            $product_enable = 'Post';
            $woo_set = '0';
            $cmd_type = null;
        }
        $cmt_date_from = !empty($_POST['cmt_date_from']) ? sanitize_text_field(wp_unslash($_POST['cmt_date_from'])) : gmdate('Y-m-d 00:00', 0);
        $cmt_date_to = !empty($_POST['cmt_date_to']) ? sanitize_text_field(wp_unslash($_POST['cmt_date_to'])) : gmdate('Y-m-d 23:59', current_time('timestamp'));
        $csv_columns = include('data/data-hf-post-columns.php');
        $user_columns_name = !empty($_POST['columns_name']) ? array_map('sanitize_text_field', wp_unslash($_POST['columns_name'])) : $csv_columns;
        $export_columns = !empty($_POST['columns']) ? array_map('sanitize_text_field', wp_unslash($_POST['columns'])) : '';
        if ($limit > $export_limit)
            $limit = $export_limit;
        $settings = get_option('woocommerce_' . HW_CMT_IMP_EXP_ID . '_settings', null);
        $ftp_server = isset($settings['ftp_server']) ? $settings['ftp_server'] : '';
        $ftp_user = isset($settings['ftp_user']) ? $settings['ftp_user'] : '';
        $ftp_password = isset($settings['ftp_password']) ? $settings['ftp_password'] : '';
        $use_ftps = isset($settings['use_ftps']) ? $settings['use_ftps'] : '';
        $ftp_port = isset($settings['ftp_port']) ? $settings['ftp_port'] : '';
        $enable_ftp_ie = isset($settings['enable_ftp_ie']) ? $settings['enable_ftp_ie'] : '';
        $use_pasv = isset($settings['use_pasv']) ? $settings['use_pasv'] : '';

        $wpdb->hide_errors();
        // @codingStandardsIgnoreStart
        @set_time_limit(0);
        if (function_exists('apache_setenv')){
            // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
            @apache_setenv('no-gzip', 1);
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_ini_set
        @ini_set('zlib.output_compression', 0);
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
        @ob_end_clean();
        // @codingStandardsIgnoreEnd

        // Build the comment query args first so we can guard against an empty
        // result set before opening the output stream / sending HTTP headers.
        $args = array(
            'status' => 'all',
            'post_type' => $product_enable,
            'orderby' => 'comment_ID',
            'order' => 'ASC',
            'type' => $cmd_type,
            'number' => $export_limit,
            'suppress_filters' => false,
            'date_query' => array(
                array(
                    'before' => $cmt_date_to,
                    'after' => $cmt_date_from,
                    'inclusive' => true,
                ),
            ),
        );

        if (!empty($selected_cmt_ids)) {
            $args['comment__in'] = $selected_cmt_ids;
        }

        if ($woo_set != '0') {
            if (!empty($products) && is_array($products)) {
                $args = array(
                    'post__in' => implode(',', $products),
                    'orderby' => 'comment_ID',
                    'order' => 'ASC',
                    'post_type' => $product_enable,
                    'type' => $cmd_type,
                    'number' => $export_limit,
                    'suppress_filters' => false,
                    'date_query' => array(
                        array(
                            'before' => $cmt_date_to,
                            'after' => $cmt_date_from,
                            'inclusive' => true,
                        ),
                    ),
                );
            }
        } else {
            if (!empty($articles) && is_array($articles)) {
                $args = array(
                    'post__in' => implode(',', $articles),
                    'orderby' => 'comment_ID',
                    'order' => 'ASC',
                    'post_type' => $product_enable,
                    'type' => $cmd_type,
                    'number' => $export_limit,
                    'suppress_filters' => false,
                    'date_query' => array(
                        array(
                            'before' => $cmt_date_to,
                            'after' => $cmt_date_from,
                            'inclusive' => true,
                        ),
                    ),
                );
            }
        }

        // Defense-in-depth: non-moderators may only export comments on their own posts.
        // This guard runs even if a filter re-opens the capability gate, and is skipped
        // for cron runs (which execute without a user context).
        if ( ! wp_doing_cron() && ! current_user_can( 'moderate_comments' ) ) {
            $user_post_ids = get_posts(
                array(
                    'author'         => get_current_user_id(),
                    'post_status'    => 'any',
                    'posts_per_page' => -1,
                    'fields'         => 'ids',
                )
            );
            if ( empty( $user_post_ids ) ) {
                wp_die(
                    esc_html__( 'You do not have sufficient permissions to access this page.', 'comments-import-export-woocommerce' ),
                    '',
                    array( 'response' => 403 )
                );
            }
            if ( isset( $args['post__in'] ) && ! empty( $args['post__in'] ) ) {
                $requested     = is_array( $args['post__in'] ) ? $args['post__in'] : explode( ',', $args['post__in'] );
                $user_post_ids = array_intersect( array_map( 'intval', $requested ), $user_post_ids );
            }
            $args['post__in'] = $user_post_ids;
            $args['status']   = 'approve';
        }

        $args = apply_filters('product_Comments_csv_product_export_args', $args);

        global $wpdb;
        $comments_query = new WP_Comment_Query;
        $comments       = $comments_query->query($args);

        // Guard: nothing to export. Abort before headers are sent so the user
        // isn't handed a header-only CSV (which then fails on re-import).
        if ( empty( $comments ) ) {
            if ( wp_doing_cron() ) {
                return;
            }

            wp_die(
                esc_html__( 'No comments were found matching the selected criteria. Nothing has been exported.', 'comments-import-export-woocommerce' ),
                esc_html__( 'Nothing to export', 'comments-import-export-woocommerce' ),
                array(
                    'back_link' => true,
                    'response'  => 200,
                )
            );
        }

		if ( $enable_ftp_ie ) {
			// Stop before building the CSV when the address saved in Settings cannot be used.
			$address_error = HW_Product_Comments_Import_Export_CSV::get_ftp_address_error( $ftp_server, $ftp_port );
			if ( '' !== $address_error ) {
				if ( wp_doing_cron() ) {
					self::log_cron_error( $address_error );
					return;
				}
				wp_die( esc_html( $address_error ), '', array( 'back_link' => true ) );
			}

			// Build the CSV in a temporary stream, not in a file under uploads: the export holds
			// commenter emails and IPs, and a file there stayed publicly downloadable after the
			// upload. php://temp spills to PHP's own temp file past 2 MB and removes it on close.
			$remote_file_name = ! empty( $settings['export_ftp_file_name'] ) ? sanitize_file_name( $settings['export_ftp_file_name'] ) : 'WP_comments-export-' . current_time( 'Y_m_d_H_i_s' ) . '.csv';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- In-memory stream, not a file.
			$fp = fopen( 'php://temp', 'w+' );
		} elseif ( wp_doing_cron() ) {
			// The scheduled export only uploads over FTP/SFTP. Do not print the CSV, with its
			// emails and IPs, into the cron response, or exit and stop the other cron events.
			return;
		} else {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename=WP-comments-export-' . gmdate('Y_m_d_H_i_s', current_time('timestamp')) . '.csv');
            header('Pragma: no-cache');
            header('Expires: 0');
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
            $fp = fopen('php://output', 'w'); // @codingStandardsIgnoreLine.
        }

        // Headers
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $all_meta_keys = $wpdb->get_col("SELECT DISTINCT pm.meta_key FROM {$wpdb->commentmeta} AS pm LEFT JOIN {$wpdb->comments} AS p ON p.comment_ID = pm.comment_id WHERE p.comment_approved IN ( '0','1') "); // @codingStandardsIgnoreLine.
        $found_coupon_meta = array();
        // Some of the values may not be usable (e.g. arrays of arrays) but the worse
        // that can happen is we get an empty column.
        foreach ($all_meta_keys as $meta) {
            if (!$meta)
                continue;
            if (!in_array($meta, array_keys($csv_columns)) && substr((string) $meta, 0, 1) == '_')
                continue;
            if (in_array($meta, array_keys($csv_columns)))
                continue;
            $found_coupon_meta[] = $meta;
        }

        $found_coupon_meta = array_diff($found_coupon_meta, array_keys($csv_columns));

        // Variable to hold the CSV data we're exporting
        $row = array();

        // The header row and every data row must use the same column rules, otherwise the
        // columns shift. An empty $export_columns (bulk "Download as CSV", the row "Download
        // to CSV" link and scheduled exports) means "every column".
        $export_comment_meta = ( ! $export_columns || in_array( 'comment_meta', $export_columns, true ) );
        // comment_meta already exports every meta key, so the legacy "meta" block would only
        // add duplicate meta:* columns whose (blank) values overwrite the real ones on re-import.
        $export_legacy_meta = ! $export_comment_meta && $export_columns && in_array( 'meta', $export_columns, true );

        // Export header rows
        foreach ($csv_columns as $column => $value) {

            if ($export_columns && !in_array($column, $export_columns)) {
                continue;
            }

            if ('comment_meta' === $column) { // Export comment meta header.
                foreach ($all_meta_keys as $comment_meta) {
                    $row[] = 'meta:' . self::format_data($comment_meta);
                }
                continue;
            }

            $header_name = isset($user_columns_name[$column]) ? $user_columns_name[$column] : $column;
            $temp_head = esc_attr($header_name);
            if (strpos($temp_head, 'yoast') === false) {
                $temp_head = ltrim($temp_head, '_');
            }
            $row[] = $temp_head;
        }

        if ($export_legacy_meta) {
            foreach ($found_coupon_meta as $product_meta) {
                $row[] = 'meta:' . self::format_data($product_meta);
            }
        }
        $row = apply_filters('wt_comments_csv_export_columns', $row);
        $row = array_map('HW_Cmt_ImpExpCsv_Exporter::wrap_column', $row);

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_write_fwrite
        fwrite($fp, implode($delimiter, $row) . "\n"); // @codingStandardsIgnoreLine.
        unset($row);

        foreach ($comments as $comment) {
            $row = array();

            $comment_ID = $comment->comment_ID;
            $obj = new HW_Cmt_ImpExpCsv_Exporter();
            $meta_data = $obj->get_meta_status($comment_ID, $woo_set);

            if ($meta_data) {
                $comment->meta = new stdClass;
                $comment->meta->verified = get_comment_meta($comment_ID, 'rating', true);

                if ('0' !== $woo_set && is_array($meta_data)) {
                    // Meta data
                    foreach ($meta_data as $meta => $value) {
                        if (!$meta) {
                            continue;
                        }
                        if (!in_array($meta, array_keys($csv_columns)) && substr($meta, 0, 1) == '_') {
                            continue;
                        }


                        $meta_value = maybe_unserialize(maybe_unserialize($value));

                        if (is_array($meta_value)) {
                            $meta_value = wp_json_encode($meta_value);
                        }

                        $comment->meta->$meta = self::format_export_meta($meta_value, $meta);
                    }
                }
                foreach ($csv_columns as $column => $value) {


                    if (!$export_columns || in_array($column, $export_columns)) {
                        if ($column === 'comment_alter_id') {
                            $row[] = self::format_data($comment_ID);
                            continue;
                        }
                        if ($column === 'comment_post_title') {
                            $post_title = '';
                            if (isset($comment->comment_post_ID) && $comment->comment_post_ID) {
                                $post_title = get_the_title($comment->comment_post_ID) ? get_the_title($comment->comment_post_ID) : '';
                            }
                            $row[] = self::format_data($post_title);
                            continue;
                        }
                        if ($column === 'comment_post_name') {
                            $post_name = '';
                            if (isset($comment->comment_post_ID) && $comment->comment_post_ID) {
                                $post_name =  get_post_field('post_name', $comment->comment_post_ID) ? get_post_field('post_name', $comment->comment_post_ID) : '';
                            }
                            $row[] = self::format_data($post_name);
                            continue;
                        }

                        // Export commentmeta data
                        if ('comment_meta' == $column) {
                            foreach ($all_meta_keys as $commt_meta) {
                                $comment_meta_value = get_comment_meta($comment_ID, $commt_meta, true);
                                if (isset($comment_meta_value)) {
                                    if (is_array($comment_meta_value)) {
                                        $comment_meta_value = wp_json_encode($comment_meta_value);
                                    }
                                    $row[] = self::format_data($comment_meta_value);
                                } else {
                                    $row[] = '';
                                }
                            }
                            continue;
                        }

                        if (isset($comment->meta->$column)) {
                            $row[] = self::format_data($comment->meta->$column);
                        } elseif (isset($comment->$column) && !is_array($comments[0]->$column)) {
                            if ($column === 'post_title') {
                                $row[] = sanitize_text_field($comment->$column);
                            } else {
                                // format_data() -> escape_data() already prefixes formula triggers (=, +, -, @, tab, CR) with a single quote.
                                $row[] = self::format_data($comment->$column);
                            }
                        } else {
                            $row[] = '';
                        }
                    }
                }

                if ($export_legacy_meta) {
                    foreach ($found_coupon_meta as $product_meta) {
                        if (isset($comment->meta->$product_meta)) {
                            $row[] = self::format_data($comment->meta->$product_meta);
                        } else {
                            $row[] = '';
                        }
                    }
                }
                $row = apply_filters('wt_comments_export_csv_data', $row);
                $row = array_map('HW_Cmt_ImpExpCsv_Exporter::wrap_column', $row);

                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_write_fwrite
                fwrite($fp, implode($delimiter, $row) . "\n"); // @codingStandardsIgnoreLine.
                unset($row);
            }
        }
		if ( $enable_ftp_ie ) {
			$remote_path = isset( $settings['export_ftp_path'] ) ? (string) $settings['export_ftp_path'] : '';
			$remote_file = ( '/' !== substr( $remote_path, -1 ) ) ? $remote_path . '/' . $remote_file_name : $remote_path . $remote_file_name;
			$ftp_port    = absint( $ftp_port ) ? absint( $ftp_port ) : 21;
			$upload_ok   = false;
			rewind( $fp );

			if ( 22 === $ftp_port ) {
				include_once plugin_dir_path( __FILE__ ) . '../vendor/sftp-modules/sftp.php';
				$sftp_export = new class_wf_sftp_import_export();
				if ( $sftp_export->connect( $ftp_server, $ftp_user, $ftp_password, $ftp_port ) ) {
					$upload_ok = $sftp_export->put_contents( $remote_file, stream_get_contents( $fp ) );
				}
			} else {
				// FTPS never falls back to plain FTP, which would send the password in cleartext.
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed connect is reported below.
				$ftp_conn = $use_ftps ? @ftp_ssl_connect( $ftp_server, $ftp_port ) : @ftp_connect( $ftp_server, $ftp_port );
				if ( ! $ftp_conn ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.
					fclose( $fp );
					/* translators: %s: FTP server host name or IP address. */
					$connect_error = sprintf( __( 'Could not connect to %s', 'comments-import-export-woocommerce' ), $ftp_server );
					if ( wp_doing_cron() ) {
						// wp_die() would end the cron run and stop the other events due in it.
						self::log_cron_error( $connect_error );
						return;
					}
					wp_die( esc_html( $connect_error ) );
				}
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed login is reported through the result message.
				if ( @ftp_login( $ftp_conn, $ftp_user, $ftp_password ) ) {
					if ( $use_pasv ) {
						ftp_pasv( $ftp_conn, true );
					}
					// Binary mode sends the CSV byte for byte. ASCII mode rewrote the line breaks inside quoted fields.
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed upload is reported through the result message.
					$upload_ok = @ftp_fput( $ftp_conn, $remote_file, $fp, FTP_BINARY );
				}
				ftp_close( $ftp_conn );
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.
			fclose( $fp );
			if ( wp_doing_cron() ) {
				// No one sees a redirect in cron, and exit would stop the other events due in this run.
				if ( ! $upload_ok ) {
					/* translators: %s: remote file path. */
					self::log_cron_error( sprintf( __( 'Could not upload %s to the FTP/SFTP server.', 'comments-import-export-woocommerce' ), $remote_file ) );
				}
				return;
			}
			HW_Product_Comments_Import_Export_CSV::safe_admin_redirect( admin_url( '/admin.php?page=hw_cmt_csv_im_ex&hw_product_comment_ie_msg=' . ( $upload_ok ? 1 : 2 ) ) );
			exit;
		}

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_write_fclose
        fclose($fp); // @codingStandardsIgnoreLine.
        exit;
    }

	/**
	 * Writes a scheduled-export error to the WooCommerce log, or to the PHP error log without WooCommerce.
	 *
	 * @param string $message Error message.
	 */
	private static function log_cron_error( $message ) {
		$message = trim( wp_strip_all_tags( $message ) );
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( 'error', $message, array( 'source' => 'csv-export' ) );
			return;
		}
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- No WooCommerce logger without WooCommerce.
		error_log( 'Comments Import Export scheduled export: ' . $message );
	}

    /**
     * Format the data if required
     * @param  string $meta_value
     * @param  string $meta name of meta key
     * @return string
     */
    public static function format_export_meta($meta_value, $meta)
    {
        switch ($meta) {
            case '_sale_price_dates_from':
            case '_sale_price_dates_to':
                return $meta_value ? gmdate('Y-m-d', $meta_value) : '';
                break;
            case '_upsell_ids':
            case '_crosssell_ids':
                $decoded = json_decode($meta_value, true);
                return is_array($decoded) ? implode('|', array_filter($decoded)) : '';
                break;
            default:
                return $meta_value;
                break;
        }
    }

    /**
     * Prepare a single value for the CSV without changing its content.
     *
     * Values are written exactly as stored. Earlier versions ran urldecode() here, which turned
     * "+" into a space and decoded "%xx" sequences (e.g. "1+1=2 a%20b" became "1 1=2 a b").
     *
     * @param mixed $data Value to export.
     * @return string
     */
    public static function format_data($data)
    {
        if (is_array($data) || is_object($data)) {
            // Casting an object to string is a fatal error; arrays would become "Array".
            $data = wp_json_encode($data);
        }
        $data = (string) $data;
        if ('' !== $data && !mb_check_encoding($data, 'UTF-8')) {
            // Same conversion utf8_encode() did, without the PHP 8.2+ deprecation notice.
            $data = mb_convert_encoding($data, 'UTF-8', 'ISO-8859-1');
        }
        return self::escape_data($data);
    }

    /**
     * Escape a string to be used in a CSV context
     *
     * Malicious input can inject formulas into CSV files, opening up the possibility
     * for phishing attacks and disclosure of sensitive information.
     *
     * Additionally, Excel exposes the ability to launch arbitrary commands through
     * the DDE protocol.
     *
     * @see http://www.contextis.com/resources/blog/comma-separated-vulnerabilities/
     * @see https://patchstack.com/database/vulnerability/comments-import-export-woocommerce/wordpress-comments-import-export-plugin-2-0-4-csv-injection-vulnerability
     *
     * A leading tab or carriage return is escaped too, as OWASP advises. The importer removes
     * the quote again (HW_CSV_Parser::unescape_formula()): keep both lists in step.
     *
     * @param string $data CSV field to escape.
     * @return string
     */
    public static function escape_data($data)
    {
        $active_content_triggers = array('=', '+', '-', '@', "\t", "\r");

        if (in_array(mb_substr($data, 0, 1), $active_content_triggers, true)) {
            $data = "'" . $data;
        }

        return $data;
    }




    /**
     * Wrap a column in quotes for the CSV
     * @param  string data to wrap
     * @return string wrapped data
     */
    public static function wrap_column($data)
    {
        return '"' . str_replace('"', '""', $data) . '"';
    }

    public static function get_meta_status($id, $woo_set)
    {
        if ($woo_set != '0') {
            // global $wpdb;
            //  $query = "SELECT comment_type FROM $wpdb->comments WHERE comment_ID=".$id;
            // $result = $wpdb->get_var($query);
            // if($result === 'woodiscuz')
            // {
            $new_comment_type = get_comment_type($comment_id = $id);
            if ($new_comment_type == 'woodiscuz') {
                return true;
            }
            //  }
            return false;
        } else {
            if (count(get_comment_meta($id)) != 0) {
                return true;
            } else {
                return true;
            }
        }
    }
}
