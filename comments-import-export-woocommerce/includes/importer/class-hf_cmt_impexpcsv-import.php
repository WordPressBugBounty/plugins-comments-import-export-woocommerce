<?php



/**
 * WordPress Importer class for managing the import process of a CSV file
 *
 * @package WordPress
 * @subpackage Importer
 */
if (!class_exists('WP_Importer'))
    return;

$posti_id = '';


class HW_Cmt_ImpExpCsv_Import extends WP_Importer
{

    var $id;
    var $file_url;
    var $delimiter;
    var $profile;
    var $merge_empty_cells;

    var $processed_posts = array();
    var $post_orphans = array();

    var $parent_data = '';
    // Results
    var $import_results = array();
    var $new_id = array();
    var $clean_before_import = 0;

    /**
     * Constructor
     */
    public function __construct()
    {
        if (function_exists('WC')) {
            if ( version_compare( WC()->version, '2.7.0', '<' ) ) {
                $this->log = new WC_Logger();
            } else {
                $this->log = wc_get_logger();
            }
        }
        $this->import_page = 'product_comments_csv';
        $this->file_url_import_enabled = apply_filters('product_comments_csv_product_file_url_import_enabled', true);
    }

    public function hf_log_data_change($content = 'csv-import', $data = '')
    {
        if ( version_compare( WC()->version, '2.7.0', '<' ) ) {
            $this->log->add($content, $data);
        } else {
            $context = array('source' => $content);
            $this->log->log("debug", $data, $context);
        }
    }

    public function hf_cmt_im_ex_StartSession()
    {
        if (!session_id()) {
            session_start();
        }
    }

    public function hf_cmt_im_ex_myEndSession()
    {
        session_destroy();
    }
    /**
     * Registered callback function for the WordPress Importer
     *
     * Manages the three separate stages of the CSV import process
     */
    public function dispatch()
    {
        global $wpdb;

        if (function_exists('WC')) {
            global $woocommerce;
        }

        // Nonce validations.
        $step = isset( $_GET['step'] ) ? absint( wp_unslash( $_GET['step'] ) ) : 0;
        switch ($step) {
            case 1:
                check_admin_referer('import-upload');
                break;

            case 2:
                check_admin_referer('import-options');
                break;

            case 3:
            case 4:
                // Strict nonce and permission check
                check_admin_referer( HW_CMT_IMP_EXP_ID, 'wt_nonce' );
                if ( ! current_user_can( 'import' ) ) {
                    wp_die(
                        esc_html__( 'Access Denied', 'comments-import-export-woocommerce' ),
                        esc_html__( 'Error', 'comments-import-export-woocommerce' ),
                        array( 'response' => 403 )
                    );
                }
                break;
        }


        add_action('init', array($this, 'hf_cmt_im_ex_StartSession'), 1);

        // Delimiter (default: comma)
        if ( isset( $_POST['delimiter'] ) ) {
            $delimiter = sanitize_text_field( wp_unslash( $_POST['delimiter'] ) );
        } elseif ( isset( $_GET['delimiter'] ) ) {
            $delimiter = sanitize_text_field( wp_unslash( $_GET['delimiter'] ) );
        } else {
            $delimiter = ',';
        }

        // Ensure it's a single character
        $this->delimiter = substr( $delimiter, 0, 1 );

        // Profile (default: empty string)
        if ( isset( $_POST['profile'] ) ) {
            $this->profile = sanitize_text_field( wp_unslash( $_POST['profile'] ) );
        } elseif ( isset( $_GET['profile'] ) ) {
            $this->profile = sanitize_text_field( wp_unslash( $_GET['profile'] ) );
        } else {
            $this->profile = '';
        }

        if (!$this->delimiter)
            $this->delimiter = ',';

        if (!empty($_POST['clean_before_import']) || !empty($_GET['clean_before_import'])) {
            $this->clean_before_import = 1;
        } else {
            $this->clean_before_import = 0;
        }

        $step = empty($_GET['step']) ? 0 : absint($_GET['step']);
        switch ($step) {
            case 0:
                $this->header();
                $this->greet();
                break;
            case 1:
                $this->header();

                if (!empty($_GET['file_url']))
                    $this->file_url = isset( $_GET['file_url'] ) ? sanitize_text_field( wp_unslash( $_GET['file_url'] ) ) : '';

                if (!empty($_GET['file_id']))
                    $this->id = isset( $_GET['file_id'] ) ? absint( wp_unslash( $_GET['file_id'] ) ) : 0;

                if ( ! empty( $_GET['clearmapping'] ) || $this->handle_upload() ) {
                    $this->import_options();
                }
                exit;
                break;
            case 2:
                $this->header();

                $this->id = isset( $_POST['import_id'] ) ? absint( wp_unslash( $_POST['import_id'] ) ) : 0;

                if ($this->file_url_import_enabled)
                    $this->file_url = isset( $_POST['import_url'] ) ? sanitize_text_field( wp_unslash( $_POST['import_url'] ) ) : '';
                if ($this->id){
                    $file = get_attached_file( $this->id );
                } else if ( $this->file_url_import_enabled ) {
                    // Build absolute path.
                    $target = ABSPATH . ltrim( $this->file_url, '/\\' );
                    
                    // Resolve symlinks and normalize path.
                    $real   = realpath( $target );

                    if ( false === $real ) {
                        wp_die( esc_html__( 'Invalid file path.', 'comments-import-export-woocommerce' ) );
                    }

                    // Ensure file is inside ABSPATH (prevents ../../ traversal)
                    if ( strpos( $real, realpath( ABSPATH ) ) !== 0 ) {
                        wp_die( esc_html__( 'Access denied.', 'comments-import-export-woocommerce' ), '', array( 'response' => 403 ) );
                    }

                    $file = $real;
                }

                $file = str_replace("\\", "/", $file);

                if ($file) {
                    ?>
                    <table id="import-progress" class="widefat_importer widefat">
                        <thead>
                            <tr>
                                <th class="status">&nbsp;</th>
                                <th class="row"><?php esc_html_e('Row', 'comments-import-export-woocommerce'); ?></th>
                                <th><?php esc_html_e('ID', 'comments-import-export-woocommerce'); ?></th>
                                <th><?php esc_html_e('Comment Link', 'comments-import-export-woocommerce'); ?></th>
                                <th class="reason"><?php esc_html_e('Status Msg', 'comments-import-export-woocommerce'); ?></th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="importer-loading">
                                <td colspan="5"></td>
                            </tr>
                        </tfoot>
                        <tbody></tbody>
                    </table>
                    <script type="text/javascript">
                        jQuery(document).ready(function($) {

                            if (!window.console) {
                                window.console = function() {};
                            }

                            //                        var processed_terms = [];
                            var processed_posts = [];
                            var post_orphans = [];
                            //                                                var attachments = [];
                            //                                        var upsell_skus = [];
                            //                        var crosssell_skus = [];
                            var i = 1;
                            var done_count = 0;

                            // Show a failure in the progress table as plain text (never as HTML).
                            function import_error_row(message) {
                                var $row = $('<tr class="error"><td class="status" colspan="5"></td></tr>');
                                $row.find('td').text(message);
                                $('#import-progress tbody').append($row);
                                i++;
                            }

                            // Plain text of a server response; DOMParser documents are inert, so
                            // nothing in the response runs or loads.
                            function response_text(raw) {
                                if (!raw) {
                                    return '';
                                }
                                var text = String(raw);
                                try {
                                    text = new DOMParser().parseFromString(text, 'text/html').body.textContent || '';
                                } catch (e) {}
                                return text.trim().substring(0, 300);
                            }

                            function import_rows(start_pos, end_pos) {
                                // mapping and eval_field are written as JavaScript literals, not inside a
                                // quoted string: a column header or evaluation value containing ' or "
                                // used to break this script, so the import never started.
                                var data = {
                                    action: 'product_comments_csv_import_request',
                                    file: '<?php echo esc_js($file); ?>',
                                    mapping: JSON.stringify(<?php echo wp_json_encode( ( ! empty($_POST['map_from']) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['map_from'] ) ) : array() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>),
                                    profile: '<?php echo esc_js($this->profile); ?>',
                                    eval_field: <?php echo wp_json_encode( ( ! empty($_POST['eval_field']) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['eval_field'] ) ) : array() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>,
                                    delimiter: '<?php echo esc_js($this->delimiter); ?>',
                                    clean_before_import: '<?php echo esc_js($this->clean_before_import); ?>',
                                    start_pos: start_pos,
                                    end_pos: end_pos,
                                    wt_nonce: '<?php echo esc_js(wp_create_nonce(HW_CMT_IMP_EXP_ID)) ?>'
                                };

                                <?php

                                $url = add_query_arg(
                                    [
                                        'import_page' => sanitize_key($this->import_page),
                                        'step'        => 3,
                                        'merge'       => ! empty($_GET['merge']) ? 1 : 0,
                                    ],
                                    admin_url('admin-ajax.php')
                                );

                                ?>

                                return $.ajax({
                                    url: '<?php echo esc_url_raw($url); ?>',
                                    data: data,
                                    type: 'POST',
                                    success: function(response) {
                                        if (response) {

                                            var parsed = false;
                                            try {
                                                var payload = String(response);
                                                // Get the valid JSON only from the returned string
                                                if (payload.indexOf("<!--WC_START-->") >= 0)
                                                    payload = payload.split("<!--WC_START-->")[1]; // Strip off before after WC_START
                                                if (payload.indexOf("<!--WC_END-->") >= 0)
                                                    payload = payload.split("<!--WC_END-->")[0]; // Strip off anything after WC_END

                                                // Parse
                                                var results = JSON.parse(payload);
                                                parsed = true;
                                                if (results.error) {

                                                    import_error_row(results.error);
                                                } else if (results.import_results && results.import_results.length > 0) {

                                                    //                                    $.each(results.processed_terms, function(index, value) {
                                                    //                                    processed_terms.push(value);
                                                    //                                    });
                                                    $.each(results.processed_posts, function(index, value) {
                                                        processed_posts.push(value);
                                                    });
                                                    $.each(results.post_orphans, function(index, value) {
                                                        post_orphans.push(value);
                                                    });
                                                    //                                    $.each(results.attachments, function(index, value) {
                                                    //                                    attachments.push(value);
                                                    //                                    });
                                                    //                                    upsell_skus = jQuery.extend({}, upsell_skus, results.upsell_skus);
                                                    //                                    crosssell_skus = jQuery.extend({}, crosssell_skus, results.crosssell_skus);
                                                    $(results.import_results).each(function(index, row) {

                                                        $('#import-progress tbody').append('<tr id="row-' + i + '" class="' + row['status'] + '"><td><mark class="result" title="' + row['status'] + '">' + row['post_id'] + '</mark></td><td class="row">' + i + '</td><td>' + row['post_id'] + '</td><td> <a href="' + row['comment_link'] + '" target="_blank">Comment :' + row['post_id'] + '</a>  </td><td class="reason">' + row['reason'] + '</td></tr>');
                                                        i++;
                                                    });
                                                }

                                            } catch (err) {}

                                            if (!parsed) {
                                                // Used to be swallowed silently, and the import still ended
                                                // with "Import complete".
                                                import_error_row('<?php echo esc_js( __( 'These rows could not be imported. Server response:', 'comments-import-export-woocommerce' ) ); ?> ' + response_text(response));
                                            }

                                        } else {
                                            import_error_row('<?php echo esc_js( __( 'AJAX Error', 'comments-import-export-woocommerce' ) ); ?>');
                                        }

                                        var w = $(window);
                                        var row = $("#row-" + (i - 1));
                                        if (row.length) {
                                            w.scrollTop(row.offset().top - (w.height() / 2));
                                        }

                                        done_count++;
                                        $('body').trigger('product_comments_csv_import_request_complete');
                                    },
                                    error: function(xhr, textStatus) {
                                        // A failed request (HTTP error, timeout) used to leave the import
                                        // spinning forever. Report it and carry on with the next rows.
                                        var detail = response_text(xhr && xhr.responseText) || textStatus || '';
                                        import_error_row('<?php echo esc_js( __( 'These rows could not be imported. Request failed:', 'comments-import-export-woocommerce' ) ); ?> ' + (xhr && xhr.status ? xhr.status + ' ' : '') + detail);
                                        done_count++;
                                        $('body').trigger('product_comments_csv_import_request_complete');
                                    }
                                });
                            }

                            var rows = [];
                            <?php
                            $limit = apply_filters('product_comments_csv_import_limit_per_request', 10);
                            $enc = mb_detect_encoding($file, 'UTF-8, ISO-8859-1', true);
                            if ($enc)
                                setlocale(LC_ALL, 'en_US.' . $enc);
                            // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_ini_set
                            @ini_set('auto_detect_line_endings', true); // @codingStandardsIgnoreLine.

                            $count = 0;
                            $previous_position = 0;
                            $position = 0;
                            $import_count = 0;

                            // Get CSV positions
                            if ( file_exists( $file ) && is_readable( $file ) ) {

                                // PHPCS ignore reason: Direct read is intentional for CSV parsing.
                                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
                                $handle = @fopen( $file, 'r' );  // @codingStandardsIgnoreLine.

                                if ( false !== $handle ) {

                                    // Consume the header row so it is not counted as a data row.
                                    // Otherwise a header-only CSV would yield a bogus chunk and
                                    // finish with a misleading "Import complete." message.
                                    $header_row = fgetcsv( $handle, 0, $this->delimiter, '"', '"' );

                                    if ( false !== $header_row ) {
                                        $previous_position = ftell( $handle );
                                        $position          = $previous_position;

                                        while (($postmeta = fgetcsv($handle, 0, $this->delimiter, '"', '"')) !== FALSE) {
                                            $count++;

                                            if ($count >= $limit) {
                                                $previous_position = $position;
                                                $position = ftell($handle);
                                                $count = 0;
                                                $import_count++;

                                                // Import rows between $previous_position $position
                                                ?>rows.push([<?php echo esc_js($previous_position); ?>, <?php echo esc_js($position); ?>]);
                                                <?php
                                            }
                                        }

                                        // Remainder
                                        if ($count > 0) {
                                            ?>
                                            rows.push([<?php echo esc_js($position); ?>, '']);
                                            <?php
                                            $import_count++;
                                        }
                                    }

                                    // PHPCS ignore reason: Direct read is intentional for CSV parsing.
                                    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
                                    @fclose( $handle );  // @codingStandardsIgnoreLine.
                                }
                            }
                        ?>

                        if (rows.length === 0) {
                            $('#import-progress tbody').append('<tr class="error"><td class="status" colspan="5">' + '<?php echo esc_js( __( 'No data rows found in the CSV file to import.', 'comments-import-export-woocommerce' ) ); ?>' + '</td></tr>');
                            $('.importer-loading').hide();
                        } else {
                            var data = rows.shift();
                            var regen_count = 0;
                            import_rows(data[0], data[1]);
                            $('body').on('product_comments_csv_import_request_complete', function() {
                                if (done_count == <?php echo esc_js($import_count); ?>) {

                                    import_done();

                                } else {
                                    // Call next request
                                    data = rows.shift();
                                    import_rows(data[0], data[1]);
                                }
                            });
                        }


                        function import_done() {
                            var data = {
                                action: 'product_comments_csv_import_request',
                                file: '<?php echo esc_js($file); ?>',
                                //                                processed_terms: processed_terms,
                                processed_posts: processed_posts,
                                post_orphans: post_orphans,
                                //                                upsell_skus: upsell_skus,
                                //                                crosssell_skus: crosssell_skus
                                wt_nonce: '<?php echo esc_js(wp_create_nonce(HW_CMT_IMP_EXP_ID)) ?>'
                            };

                            <?php 
                            
                            $raw_final_url = add_query_arg(
                                [
                                    'import_page' => sanitize_key( $this->import_page ),
                                    'step'        => 4,
                                    'merge'       => ! empty( $_GET['merge'] ) ? 1 : 0,
                                ],
                                admin_url( 'admin-ajax.php' )
                            );
                            ?>

                            $.ajax({
                                url: '<?php echo esc_url_raw( $raw_final_url ); ?>',
                                data: data,
                                type: 'POST',
                                success: function(response) {
                                    $('#import-progress tbody').append('<tr class="complete"><td colspan="5">' + response + '</td></tr>');
                                    $('.importer-loading').hide();
                                },
                                error: function(xhr, textStatus) {
                                    var detail = response_text(xhr && xhr.responseText) || textStatus || '';
                                    import_error_row('<?php echo esc_js( __( 'The import could not be finalised:', 'comments-import-export-woocommerce' ) ); ?> ' + (xhr && xhr.status ? xhr.status + ' ' : '') + detail);
                                    $('.importer-loading').hide();
                                }
                            });
                        }
                        });
                    </script>
                    <?php
                } else {
                    echo '<p class="error">' . esc_html__('Error finding uploaded file!', 'comments-import-export-woocommerce') . '</p>';
                }
                break;
            case 3:

                // Sanitize and validate file path
                $file = ! empty( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';
                if (filter_var($file, FILTER_VALIDATE_URL) || !self::is_valid_file_path($file)) {
                    wp_die(esc_html__('Invalid file path', 'comments-import-export-woocommerce'));
                }

                // Sanitize mapping and other inputs
                $raw_mapping = ! empty($_POST['mapping']) ? sanitize_text_field(wp_unslash($_POST['mapping'])) : '';
                $mapping = json_decode($raw_mapping, true);
                $mapping = is_array($mapping) ? array_map('sanitize_text_field', $mapping) : array();
                $profile = isset( $_POST['profile'] ) ? sanitize_text_field( wp_unslash( $_POST['profile'] ) ) : '';
                $eval_field = ! empty( $_POST['eval_field'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['eval_field'] ) ) : array();
                $start_pos = isset( $_POST['start_pos'] ) ? absint( wp_unslash( $_POST['start_pos'] ) ) : 0;
                $end_pos = isset( $_POST['end_pos'] ) ? absint( wp_unslash( $_POST['end_pos'] ) ) : '';

                add_filter('http_request_timeout', array($this, 'bump_request_timeout'));

                if (function_exists('gc_enable'))
                    gc_enable();

                // @codingStandardsIgnoreStart
                @set_time_limit(0);
                @ob_flush(); //phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
                @flush(); //phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
                // @codingStandardsIgnoreEnd
                $wpdb->hide_errors();

                $position = $this->import_start($file, $mapping, $start_pos, $end_pos, $eval_field);
                $this->import();
                $this->import_end();

                $results = array();
                $results['import_results'] = $this->import_results;
                //                $results['processed_terms'] = $this->processed_terms;
                $results['processed_posts'] = $this->processed_posts;
                $results['post_orphans'] = $this->post_orphans;
                //                $results['attachments'] = $this->attachments;
                //                $results['upsell_skus'] = $this->upsell_skus;
                //                $results['crosssell_skus'] = $this->crosssell_skus;
                // die($results);
                echo "<!--WC_START-->";
                echo wp_json_encode($results);
                echo "<!--WC_END-->";
                exit;
                break;
            case 4:
                // Sanitize processed posts and post orphans
                $this->processed_posts = isset( $_POST['processed_posts'] ) ?
                    array_map( 'absint', wp_unslash( (array) $_POST['processed_posts'] ) ) :
                    array();
                $this->post_orphans = isset( $_POST['post_orphans'] ) ?
                    array_map( 'absint', wp_unslash( (array) $_POST['post_orphans'] ) ) :
                    array();

                // Sanitize file path
                $file = isset( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';

                echo esc_html__('Step 1...', 'comments-import-export-woocommerce') . ' ';

                //                wp_defer_term_counting(true);
                wp_defer_comment_counting(true);

                echo esc_html__('Step 2...', 'comments-import-export-woocommerce') . ' ';

                echo esc_html__('Step 3...', 'comments-import-export-woocommerce') . ' '; // Easter egg
                // reset transients for products
                //                if(function_exists('WC'))
                //                {
                //                if (function_exists('wc_delete_product_transients')) {
                //                    wc_delete_product_transients();
                //                } else {
                //                    $woocommerce->clear_product_transients();
                //                }
                //                }
                //                delete_transient('wc_attribute_taxonomies');
                //
                //                $wpdb->query("DELETE FROM `$wpdb->options` WHERE `option_name` LIKE ('_transient_wc_product_type_%')");

                echo esc_html__('Finalizing...', 'comments-import-export-woocommerce') . ' ';

                // SUCCESS
                echo esc_html__('Finished. Import complete.', 'comments-import-export-woocommerce');

				// $file comes from the request: only delete a .csv/.txt that sits in a folder the importer reads from.
				if ( in_array( pathinfo( $file, PATHINFO_EXTENSION ), array( 'txt', 'csv' ), true ) && self::is_valid_file_path( $file ) ) {
					wp_delete_file( $file );
				}
                $this->import_end();
                delete_option('wt_post_comment_alter_id');
                exit;
                break;
        }

        $this->footer();
    }

    /**
     * format_data_from_csv
     */
    public function format_data_from_csv($data, $enc)
    {
        // Same as the parser, so the mapping preview shows the value that will be imported.
        return HW_CSV_Parser::unescape_formula(HW_CSV_Parser::to_utf8($data));
    }

    /**
     * Display pre-import options
     */
    public function import_options()
    {
        $j = 0;

        if ($this->id)
            $file = get_attached_file($this->id);
        else if ($this->file_url_import_enabled)
            $file = ABSPATH . $this->file_url;
        else
            return;

        // Set locale
        $enc = mb_detect_encoding($file, 'UTF-8, ISO-8859-1', true);
        if ($enc){
            setlocale(LC_ALL, 'en_US.' . $enc);
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_ini_set
        @ini_set('auto_detect_line_endings', true); // @codingStandardsIgnoreLine.
        delete_option('wt_post_comment_alter_id');
        // Get headers
        if ( file_exists( $file ) && is_readable( $file ) ) {
            // PHPCS ignore reason: Direct read is intentional for CSV parsing.
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
            $handle = @fopen( $file, 'r' );  // @codingStandardsIgnoreLine.
            if ( false !== $handle ) {

                $row = $raw_headers = array();

                $header = HW_CSV_Parser::strip_bom( fgetcsv($handle, 0, $this->delimiter, '"', '"') );

                if ( is_array( $header ) ) {
                    // Always populate mapping options from the header row so mapping works
                    // even when the CSV has no data rows.
                    foreach ( $header as $key => $heading ) {
                        if ( ! $heading ) {
                            continue;
                        }
                        $s_heading = strtolower( $heading );
                        $row[ $s_heading ] = '';
                        $raw_headers[ $s_heading ] = $heading;
                    }

                    // If a sample data row exists, overlay its values for preview.
                    $postmeta = fgetcsv( $handle, 0, $this->delimiter, '"', '"' );
                    if ( false !== $postmeta ) {
                        foreach ( $header as $key => $heading ) {
                            if ( ! $heading ) {
                                continue;
                            }
                            $s_heading = strtolower( $heading );
                            if ( isset( $postmeta[ $key ] ) ) {
                                $row[ $s_heading ] = $this->format_data_from_csv( $postmeta[ $key ], $enc );
                            }
                        }
                    }
                }
                // PHPCS ignore reason: Direct read is intentional for CSV parsing.
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
                @fclose( $handle );  // @codingStandardsIgnoreLine.
            }
        }

        $mapping_from_db = get_option('hw_prod_comment_csv_imp_exp_mapping');

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ($this->profile !== '' && !empty($_GET['clearmapping'])) { // @codingStandardsIgnoreLine.
            unset($mapping_from_db[$this->profile]);
            update_option('hw_prod_comment_csv_imp_exp_mapping', $mapping_from_db);
            $this->profile = '';
        }
        if ($this->profile !== '')
            $mapping_from_db = $mapping_from_db[$this->profile];

        $saved_mapping = null;
        $saved_evaluation = null;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $merge = (!empty($_GET['merge']) ? 1 : 0); // @codingStandardsIgnoreLine.

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ($mapping_from_db && is_array($mapping_from_db) && $this->profile !== '' && count($mapping_from_db) == 2 && empty($_GET['clearmapping'])) { // @codingStandardsIgnoreLine.
            	
            $reset_action = wp_nonce_url( 'admin.php?clearmapping=1&profile=' . $this->profile . '&import=' . $this->import_page . '&step=1&merge=' . $merge . '&file_url=' . $this->file_url . '&delimiter=' . $this->delimiter . '&merge_empty_cells=' . $this->merge_empty_cells . '&file_id=' . $this->id, 'import-upload' );
            printf(
				/* translators: 1: mapping file name, 2: reset link URL */
				esc_html__( 'Columns are pre-selected using the Mapping file: %1$s. %2$s this mapping file.', 'comments-import-export-woocommerce' ),
				'<b style="color:gray">' . esc_html( $this->profile ) . '</b>',
				'<a href="' . esc_url( $reset_action ) . '">' . esc_html__( 'Delete', 'comments-import-export-woocommerce' ) . '</a>'
			);
            $saved_mapping = $mapping_from_db[0];
            $saved_evaluation = $mapping_from_db[1];	
        }

        include('views/html-hf-import-options.php');
    }


    
    /**
     * The main controller for the actual import stage.
     */
    public function import()
    {
        global $wpdb;

        if (function_exists('WC')) {
            global $woocommerce;
        }


        if ($this->clean_before_import == 1) {

            $deletequery = "TRUNCATE TABLE {$wpdb->prefix}comments";
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
            if (! $wpdb->query( $deletequery ) ) { // @codingStandardsIgnoreLine.
                $this->add_import_result('failed', esc_html__('Didn`t able to clean the previous comments', 'comments-import-export-woocommerce'), esc_html__('Didn`t able to clean the previous comments', 'comments-import-export-woocommerce'), '-', '');
                return;
            }
        }



        wp_suspend_cache_invalidation(true);

        if (function_exists('WC')) {
            $this->hf_log_data_change('csv-import', '---');
            $this->hf_log_data_change('csv-import', esc_html__('Processing product comments.', 'comments-import-export-woocommerce'));
        } else {
            // $this->log = new WP_Logger();
        }
        foreach ($this->parsed_data as $key => &$item) {

            $product = $this->parser->parse_product_comment($item, 0);
            if (!is_wp_error($product))
                $this->process_product_comments($product);
            else
                $this->add_import_result('failed', $product->get_error_message(), 'Not parsed', json_encode($item), '-');

            unset($item, $product);
        }
        if (function_exists('WC')) {
            $this->hf_log_data_change('csv-import', esc_html__('Finished processing product comments.', 'comments-import-export-woocommerce'));
        } else {
            // $this->log = new WP_Logger();
        }
        wp_suspend_cache_invalidation(false);
    }

    public function wp_hf_let_to_num($size)
    {
        $l = substr($size, -1);
        $ret = substr($size, 0, -1);
        switch (strtoupper($l)) {
            case 'P':
                $ret *= 1024;
            case 'T':
                $ret *= 1024;
            case 'G':
                $ret *= 1024;
            case 'M':
                $ret *= 1024;
            case 'K':
                $ret *= 1024;
        }
        return $ret;
    }

    /**
     * Parses the CSV file and prepares us for the task of processing parsed data
     *
     * @param string $file Path to the CSV file for importing
     */
    public function import_start($file, $mapping, $start_pos, $end_pos, $eval_field)
    {
        if (function_exists('WC')) {

            if ( version_compare( WC()->version, '2.7.0', '<' ) ) {
                $memory = size_format(woocommerce_let_to_num(ini_get('memory_limit')));
                $wp_memory = size_format(woocommerce_let_to_num(WP_MEMORY_LIMIT));
            } else {
                $memory = size_format(wc_let_to_num(ini_get('memory_limit')));
                $wp_memory = size_format(wc_let_to_num(WP_MEMORY_LIMIT));
            }
            $this->hf_log_data_change('csv-import', '---[ New Import ] PHP Memory: ' . $memory . ', WP Memory: ' . $wp_memory);
            $this->hf_log_data_change('csv-import', esc_html__('Parsing product comments CSV.', 'comments-import-export-woocommerce'));
        } else {
            $memory = size_format($this->wp_hf_let_to_num(ini_get('memory_limit')));
            $wp_memory = size_format($this->wp_hf_let_to_num(WP_MEMORY_LIMIT));
        }

        $this->parser = new HW_CSV_Parser('product');

        list($this->parsed_data, $this->raw_headers, $position) = $this->parser->parse_data($file, $this->delimiter, $mapping, $start_pos, $end_pos, $eval_field);

        if (function_exists('WC')) {
            $this->hf_log_data_change('csv-import', esc_html__('Finished parsing product comments CSV.', 'comments-import-export-woocommerce'));
        }

        unset($import_data);

        //        wp_defer_term_counting(true);
        wp_defer_comment_counting(true);

        return $position;
    }

    /**
     * Performs post-import cleanup of files and the cache
     */
    public function import_end()
    {

        //        foreach (get_taxonomies() as $tax) {
        //            delete_option("{$tax}_children");
        //            _get_term_hierarchy($tax);
        //        }

        //        wp_defer_term_counting(false);
        wp_defer_comment_counting(false);

        do_action('import_end');
    }
    public function product_id_not_exists($id, $cmd_type)
    {
        global $wpdb;
        $args = apply_filters('hf_cmt_imp_post_exist_qry_args', array()); // Added a filter if anyone want to restrict import comments for post which has comment_status is closed.
        $args_allowed_columns = array(
            'post_status',
            'post_author',
            'post_date',
            'post_name',
            'post_parent',
        );


        $query = "SELECT ID FROM $wpdb->posts WHERE ID = %d AND post_type IN ('post', 'product')";
        $placeholder_arr = array( $id );
        
        $query = apply_filters( 'wt_cmt_imp_post_exists_query', $query, $placeholder_arr );
        if (is_array($args) && !empty($args)) {
            foreach ($args as $key => $value) {
                if ( ! in_array( $key, $args_allowed_columns, true ) ) {
                    continue;
                }
                $query .= " AND $key=%s";
                $placeholder_arr[] = $value;
            }
        }
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $posts_that_exist = $wpdb->get_col( call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $query ), $placeholder_arr ) ) ); // @codingStandardsIgnoreLine.
        return ( ! $posts_that_exist );
    }
    /**
     * Handles the CSV upload and initial parsing of the file to prepare for
     * displaying author import options
     *
     * @return bool False if error uploading or invalid file, true otherwise
     */
    public function handle_upload()
    {
        if ($this->handle_ftp()) {
            return true;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
        if ( empty( $_POST['file_url'] ) ) { // @codingStandardsIgnoreLine.
            
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
            if ( empty( $_FILES['import']["name"] ) ) { // @codingStandardsIgnoreLine.
                ?>
                <script type="text/javascript">
                    window.location.href = '<?php echo esc_url( admin_url( 'edit-comments.php?page=hw_cmt_csv_im_ex' ) ); ?>';
                </script>
                <?php
            }

            // wp_import_handle_upload() appends ".txt" to the filename before saving, so we must
            // validate the ORIGINAL uploaded filename here (before that mutation) to enforce a .csv-only rule.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
            $original_name = isset( $_FILES['import']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['import']['name'] ) ) : ''; // @codingStandardsIgnoreLine.
            $original_ext  = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
            if ( 'csv' !== $original_ext ) {
                echo '<p><strong>' . esc_html__( 'Sorry, there has been an error.', 'comments-import-export-woocommerce' ) . '</strong><br />';
                echo esc_html__( 'Invalid file type. Please upload a valid CSV file.', 'comments-import-export-woocommerce' );
                echo '&nbsp;<a href="' . esc_url( wp_get_referer() ) . '">' . esc_html__( 'Back', 'comments-import-export-woocommerce' ) . ' </a>';
                echo '</p>';
                return false;
            }

            $file = wp_import_handle_upload();

            if ( isset( $file['error'] ) ) {
                echo '<p><strong>' . esc_html__('Sorry, there has been an error.', 'comments-import-export-woocommerce') . '</strong><br />';
                echo wp_kses_post( $file['error'] );
                echo '&nbsp;<a href="'. esc_url( wp_get_referer() ) . '">'.esc_html__('Back', 'comments-import-export-woocommerce').' </a>';
                echo '</p>';
                return false;
            }

            $this->id = (int) $file['id'];
            return true;
        } else {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
            $sanitized_file_url = sanitize_text_field( wp_unslash( $_POST['file_url'] ) ); // @codingStandardsIgnoreLine.
            $full_path = realpath( ABSPATH . $sanitized_file_url );

            if ( $full_path !== false && strpos( $full_path, ABSPATH ) === 0 && file_exists( $full_path ) ) {
                $this->file_url = esc_attr( $sanitized_file_url );
                return true;
            } else {
                echo '<p><strong>' . esc_html__('Sorry, there has been an error.', 'comments-import-export-woocommerce') . '</strong></p>';
                return false;
            }
        }

        return false;
    }

    public function product_comment_exists( $id ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $posts_that_exist = $wpdb->get_col( $wpdb->prepare("SELECT comment_ID FROM {$wpdb->comments} WHERE comment_ID = %d AND comment_approved != 'trash' ", $id) ); // @codingStandardsIgnoreLine.

        return (is_array( $posts_that_exist ) && ! empty( $posts_that_exist ) );
    }

    /**
     * Status (comment_approved) of an existing comment, in any status including trash.
     *
     * @param int $id Comment ID.
     * @return string|null Null when no comment has this ID.
     */
    public function get_existing_comment_status( $id ) {
        global $wpdb;
        $id = absint( $id );
        if ( ! $id ) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return $wpdb->get_var( $wpdb->prepare( "SELECT comment_approved FROM {$wpdb->comments} WHERE comment_ID = %d", $id ) );
    }

    /**
     * Comment type to save from the comment_type column.
     *
     * Types defined by WordPress, WooCommerce and woodiscuz are kept, so pingbacks, trackbacks,
     * product reviews and notes keep their type across an export and re-import. Every type
     * except woodiscuz used to be saved as "comment", which also turned private notes into
     * comments.
     *
     * @param mixed $type Value of the comment_type column.
     * @return string The type, or '' when the value is blank or not one of these types.
     */
    public static function get_import_comment_type( $type ) {
        $type = sanitize_key( (string) $type );
        return in_array( $type, array( 'comment', 'pingback', 'trackback', 'review', 'note', 'woodiscuz' ), true ) ? $type : '';
    }

    /**
     * Whether a row gives a value for a column: the column is in the CSV and the cell is not blank.
     *
     * "0" counts as a value. On merge, a blank cell keeps the stored value.
     *
     * @param array  $post   Parsed row.
     * @param string $column Column name.
     * @return bool
     */
    private static function csv_has_value( $post, $column ) {
        return isset( $post[ $column ] ) && '' !== (string) $post[ $column ];
    }

    /**
     * Parse a date from the CSV without shifting it between time zones.
     *
     * The wall-clock time written in the CSV is kept as is; only the format is normalised.
     * (Since 2.4.6, comment_date was passed through get_date_from_gmt(), which moved it by the
     * site's UTC offset on every import.)
     *
     * A value that names its own time zone (2026-12-11T07:39:37Z, ...+05:30, ... UTC) is
     * converted to the column's zone instead: keeping its clock time would shift it by the
     * difference, which is the bug described above.
     *
     * @param mixed  $value Raw CSV value.
     * @param string $zone  'local' for comment_date (site time zone) or 'gmt' for comment_date_gmt.
     * @return string|false|null 'Y-m-d H:i:s'; null when empty; false when it cannot be parsed.
     */
    public static function parse_csv_date( $value, $zone = 'local' ) {
        $value = trim( (string) $value );
        if ( '' === $value ) {
            return null;
        }
        $date   = date_create( $value, new DateTimeZone( 'UTC' ) );
        $errors = DateTime::getLastErrors(); // false on PHP 8.2+ when there is nothing to report.
        // Invalid: unparseable text (false); impossible dates such as 2026-02-30, which parse
        // with a warning and would roll over to 2 March; zero dates such as
        // "0000-00-00 00:00:00", which parse to a negative timestamp (-0001-11-30).
        if ( false === $date || ( $errors && ( $errors['warning_count'] || $errors['error_count'] ) ) || $date->getTimestamp() <= 0 ) {
            return false;
        }
        $parsed = date_parse( $value );
        if ( isset( $parsed['zone_type'] ) ) {
            $utc = $date->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
            return 'gmt' === $zone ? $utc : get_date_from_gmt( $utc );
        }
        return $date->format( 'Y-m-d H:i:s' );
    }

    /**
     * Work out comment_date and comment_date_gmt for a row.
     *
     * When only one of the two is given, the other is derived from it with the site's time
     * zone, so the pair stays consistent.
     *
     * @param array $post Parsed row.
     * @return array { 0: local date or null, 1: GMT date or null, 2: invalid raw values keyed by column }
     */
    private function resolve_comment_dates( $post ) {
        $invalid = array();
        $local   = self::parse_csv_date( isset( $post['comment_date'] ) ? $post['comment_date'] : '', 'local' );
        $gmt     = self::parse_csv_date( isset( $post['comment_date_gmt'] ) ? $post['comment_date_gmt'] : '', 'gmt' );
        if ( false === $local ) {
            $invalid['comment_date'] = $post['comment_date'];
            $local                   = null;
        }
        if ( false === $gmt ) {
            $invalid['comment_date_gmt'] = $post['comment_date_gmt'];
            $gmt                         = null;
        }
        if ( null !== $local && null === $gmt ) {
            $gmt = get_gmt_from_date( $local );
        } elseif ( null === $local && null !== $gmt ) {
            $local = get_date_from_gmt( $gmt );
        }
        return array( $local, $gmt, $invalid );
    }

    /**
     * Build the per-row notes shown next to the import status for invalid dates.
     *
     * @param array  $invalid Invalid raw values keyed by column.
     * @param string $outcome What happened instead when neither date column could be used.
     * @param bool   $derived Whether the other date column was usable, so the invalid one was
     *                        worked out from it. The note said "the current date was used" then,
     *                        which was not what happened.
     * @return array Escaped notes.
     */
    private function invalid_date_notes( $invalid, $outcome, $derived = false ) {
        $notes = array();
        foreach ( $invalid as $column => $raw ) {
            $column_outcome = $outcome;
            if ( $derived ) {
                // translators: %s is the other date column (comment_date or comment_date_gmt).
                $column_outcome = sprintf( __( 'worked out from %s instead.', 'comments-import-export-woocommerce' ), 'comment_date' === $column ? 'comment_date_gmt' : 'comment_date' );
            }
            // translators: 1: column name, 2: value from the CSV, 3: what was done instead.
            $notes[] = esc_html( sprintf( __( 'Invalid %1$s "%2$s": %3$s', 'comments-import-export-woocommerce' ), $column, $raw, $column_outcome ) );
        }
        return $notes;
    }

    public function get_last_comment_id()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $get_id = $wpdb->get_row("SHOW TABLE STATUS LIKE '" . $wpdb->prefix . "comments'");
        $last_id = $get_id->Auto_increment;
        return $last_id;
    }

    /**
     * Create new posts based on import information
     */
    public function process_product_comments($post)
    {

        $processing_product_id = absint($post['comment_ID']);
        $merging = !empty($post['merging']);
        $comment_txt = (isset($post['comment_content']) && '' !== (string) $post['comment_content']) ? esc_html($post['comment_content']) : 'Empty';
        $row_notes = array();

        // Type given in the CSV, or '' when it is missing, blank or not one we keep.
        $csv_cmd_type = self::get_import_comment_type(isset($post['comment_type']) ? $post['comment_type'] : '');
        $cmd_type     = ('' !== $csv_cmd_type) ? $csv_cmd_type : 'comment';
        if (in_array($cmd_type, array('woodiscuz', 'review'), true)) {
            $product_post = __('The product doesn\'t exist.', 'comments-import-export-woocommerce');
        } else {
            $product_post = __('The post doesn\'t exist.', 'comments-import-export-woocommerce');
        }

        $processing_product_title = (!empty($post['post_title']) ? $post['post_title'] : '');


        if (!empty($processing_product_id) && isset($this->processed_posts[$processing_product_id])) {
            $this->add_import_result('skipped', __('Product comment already processed', 'comments-import-export-woocommerce'), $processing_product_id, $comment_txt);
            if (function_exists('WC')) {
                $this->hf_log_data_change('csv-import', __('> Post ID already processed. Skipping.', 'comments-import-export-woocommerce'), true);
            }
            unset($post);
            return;
        }

        if (!empty($post['post_status']) && $post['post_status'] == 'auto-draft') {
            $this->add_import_result('skipped', __('Skipping auto-draft', 'comments-import-export-woocommerce'), $processing_product_id, $comment_txt);
            if (function_exists('WC')) {
                $this->hf_log_data_change('csv-import', __('> Skipping auto-draft.', 'comments-import-export-woocommerce'), true);
            }
            unset($post);
            return;
        }
        // Is the comment ID already taken? Any status counts, trash and spam included: an import
        // without Merge must neither overwrite an existing comment nor duplicate it under a new ID.
        $existing_status     = $this->get_existing_comment_status($processing_product_id);
        $is_post_exist_in_db = (null !== $existing_status);
        if (!$merging) {

            if ($is_post_exist_in_db) {

                $exists_msg = ('trash' === $existing_status)
                    ? __('This Comment ID Already Exists (in Trash)', 'comments-import-export-woocommerce')
                    : __('This Comment ID Already Exists', 'comments-import-export-woocommerce');
                $this->add_import_result('skipped', $exists_msg, $processing_product_id, $comment_txt);
                if (function_exists('WC')) {
                    // translators: %s is the product title
                    $this->hf_log_data_change( 'csv-import', sprintf( __('> &#8220;%s&#8221; This Comment ID Already Exists', 'comments-import-export-woocommerce'), esc_html($processing_product_title)), true );
                }
                unset($post);
                return;
            }
        }


        if (!empty($post['comment_post_ID'])) {

            $is_product__id_not_exist = $this->product_id_not_exists($post['comment_post_ID'], $cmd_type);
            if ($is_product__id_not_exist) {
                $usr_msg = $product_post;
                $this->add_import_result('skipped', $usr_msg, $processing_product_id, $comment_txt);
                if (function_exists('WC')) {
                    // translators: %s is the product title
                    $this->hf_log_data_change( 'csv-import', sprintf(__('> &#8220;%s&#8221; ', 'comments-import-export-woocommerce') . $usr_msg, esc_html($processing_product_title)), true );
                }
                unset($post);
                return;
            }
        }

        if ($merging && !empty($is_post_exist_in_db)) {

            // Only merge fields which are set. "Set" means the column is in the CSV and the cell is
            // not blank: "0" is a value (pending, no parent, guest user), and empty() used to drop it.
            $postdata = array();
            $post_id = $processing_product_id;
            if (function_exists('WC')) {
                // translators: %s is the product id
                $this->hf_log_data_change('csv-import', sprintf(__('> Merging post ID %s.', 'comments-import-export-woocommerce'), $post_id), true);
            }
            if (!empty($post['comment_post_ID'])) {
                $postdata['comment_post_ID'] = $post['comment_post_ID'];
            }

            if (self::csv_has_value($post, 'comment_author')) {
                $postdata['comment_author'] = $post['comment_author'];
            }
            list( $csv_date, $csv_date_gmt, $invalid_dates ) = $this->resolve_comment_dates( $post );
            if ( $invalid_dates ) {
                $row_notes = array_merge( $row_notes, $this->invalid_date_notes( $invalid_dates, __( 'the existing date was kept.', 'comments-import-export-woocommerce' ), null !== $csv_date ) );
            }
            if ( null !== $csv_date ) {
                $postdata['comment_date']     = $csv_date;
                $postdata['comment_date_gmt'] = $csv_date_gmt;
            } else {
                // No usable date in the CSV: keep the stored one, but heal legacy rows previously
                // imported without a date (stored as 0000-00-00, NULL, or any unparseable value).
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $existing_dates = $wpdb->get_row( $wpdb->prepare( "SELECT comment_date, comment_date_gmt FROM {$wpdb->comments} WHERE comment_ID = %d", $post_id ) );
                if ( ! $existing_dates || empty( $existing_dates->comment_date ) || strtotime( $existing_dates->comment_date ) <= 0 ) {
                    $postdata['comment_date'] = current_time( 'mysql' );
                }
                if ( ! $existing_dates || empty( $existing_dates->comment_date_gmt ) || strtotime( $existing_dates->comment_date_gmt ) <= 0 ) {
                    $postdata['comment_date_gmt'] = current_time( 'mysql', 1 );
                }
            }
            if (self::csv_has_value($post, 'comment_author_email')) {
                $postdata['comment_author_email'] = $post['comment_author_email'];
            }
            if (self::csv_has_value($post, 'comment_author_url')) {
                $postdata['comment_author_url'] = $post['comment_author_url'];
            }
            if (self::csv_has_value($post, 'comment_author_IP')) {
                $postdata['comment_author_IP'] = $post['comment_author_IP'];
            }
            if (self::csv_has_value($post, 'comment_content')) {
                $postdata['comment_content'] = $post['comment_content'];
            }
            if (self::csv_has_value($post, 'comment_approved')) {
                $postdata['comment_approved'] = $post['comment_approved'];
            }
            // Change the type only when the CSV gives one we keep. It used to be set on every
            // merge, so a file without the column turned pingbacks and woodiscuz into "comment".
            if ('' !== $csv_cmd_type) {
                $postdata['comment_type'] = $csv_cmd_type;
            }
            if (self::csv_has_value($post, 'comment_parent')) {
                $postdata['comment_parent'] = $post['comment_parent'];
            }
            if (self::csv_has_value($post, 'user_id')) {
                $postdata['user_id'] = $post['user_id'];
            }
            if (!empty($postdata)) {
                global $wpdb;
                $existing_comment = get_comment( $post_id );
                $previous_post_id = $existing_comment ? (int) $existing_comment->comment_post_ID : 0;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $result = $wpdb->update($wpdb->comments, $postdata, array('comment_ID' => $post_id));
                // The raw update bypasses WordPress, so refresh the cache and the post comment
                // counts (the comment may have moved post or changed status).
                clean_comment_cache( $post_id );
                if ( $previous_post_id ) {
                    wp_update_comment_count( $previous_post_id );
                }
                if ( ! empty( $postdata['comment_post_ID'] ) && (int) $postdata['comment_post_ID'] !== $previous_post_id ) {
                    wp_update_comment_count( (int) $postdata['comment_post_ID'] );
                }
            }
            if (!empty($post['postmeta']) && is_array($post['postmeta'])) { //update data in commentmeta table
                foreach ($post['postmeta'] as $meta) {
                    // update_comment_meta() unslashes its input; CSV values were never slashed, so
                    // without wp_slash() every backslash was removed ("C:\temp" became "C:temp").
                    update_comment_meta($post_id, wp_slash($meta['key']), wp_slash($meta['value']));
                }
                unset($post['postmeta']);
            }
        } else {
            $merging = FALSE;

            //check child data
            // Insert product
            if (function_exists('WC')) {
                // translators: %s is the product id
                $this->hf_log_data_change('csv-import', sprintf(__('> Inserting %s', 'comments-import-export-woocommerce'), esc_html($processing_product_id)), true);
            }
            /* if ($post['comment_parent'] === '0') {
                $this->parent_data = $post['comment_parent'];
                $_SESSION['new_id'][$post['comment_alter_id']] = $this->get_last_comment_id();
            } else {
				if(!empty($_SESSION['new_id'][$post['comment_parent']]))
				{
						$this->parent_data = $_SESSION['new_id'][$post['comment_parent']];
				}
				else
				{
					$this->parent_data = $post['comment_parent'];
				}
                $_SESSION['new_id'][$post['comment_alter_id']] = $this->get_last_comment_id();
            }*/

            // Resolve the parent. comment_parent refers to the parent's original ID (its
            // comment_alter_id in an exported file); if that parent was imported under a new ID
            // in this run, point the reply at the new ID.
            // absint() matters: on PHP 8, '' != 0 is true, so an empty comment_parent used to
            // match the '' key and chain every row into a reply to the previous one.
            $comment_parent = absint($post['comment_parent']);
            $comment_parent_session = get_option('wt_post_comment_alter_id');
            // Older versions stored a serialize()d string; never rebuild objects from it.
            $comment_parent_session = is_string($comment_parent_session) ? @unserialize($comment_parent_session, array('allowed_classes' => false)) : $comment_parent_session; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged
            if (!is_array($comment_parent_session)) {
                $comment_parent_session = array();
            }
            if (!isset($comment_parent_session['wt_comment_basic']) || !is_array($comment_parent_session['wt_comment_basic'])) {
                $comment_parent_session['wt_comment_basic'] = array();
            }
            if ($comment_parent > 0 && array_key_exists($comment_parent, $comment_parent_session['wt_comment_basic'])) {
                $comment_parent = (int) $comment_parent_session['wt_comment_basic'][$comment_parent];
            }

            list( $csv_date, $csv_date_gmt, $invalid_dates ) = $this->resolve_comment_dates( $post );
            if ( $invalid_dates ) {
                $row_notes = array_merge( $row_notes, $this->invalid_date_notes( $invalid_dates, __( 'the current date was used.', 'comments-import-export-woocommerce' ), null !== $csv_date ) );
            }

            $postdata = array(
                'comment_ID' => $processing_product_id,
                'comment_post_ID' => $post['comment_post_ID'],
                'comment_date' => null !== $csv_date ? $csv_date : current_time( 'mysql' ),
                'comment_date_gmt' => null !== $csv_date_gmt ? $csv_date_gmt : current_time( 'mysql', 1 ),
                'comment_author' => $post['comment_author'],
                'comment_author_email' => $post['comment_author_email'],
                'comment_author_url' => $post['comment_author_url'],
                'comment_author_IP' => $post['comment_author_IP'],
                'comment_content' => ('' !== (string) $post['comment_content']) ? $post['comment_content'] : sanitize_title(isset($post['comment_title']) ? $post['comment_title'] : ''),
                'comment_approved' => ($post['comment_approved']) ? $post['comment_approved'] : 0,
                'comment_type' => $cmd_type,
                'comment_parent' => $comment_parent,
                'user_id' => $post['user_id'],
            );

            // Keep the CSV's comment_ID when it is free. The ID is reserved only now, after the
            // row has passed every check, so skipped rows no longer leave an empty placeholder.
            $reserved_id = 0;
            if ($processing_product_id) {
                if (!isset($this->parser)) {
                    $this->parser = new HW_CSV_Parser('product');
                }
                $reserved_id = absint($this->parser->wt_create_comment_with_given_id(array('comment_ID' => $processing_product_id)));
                if (!$reserved_id) {
                    // translators: %s is the comment id from the CSV.
                    $row_notes[] = esc_html(sprintf(__('Comment ID %s could not be kept; a new ID was assigned.', 'comments-import-export-woocommerce'), $processing_product_id));
                }
            }

            if ($reserved_id) {
                global $wpdb;
                $postdata['comment_ID'] = $reserved_id;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $updated = $wpdb->update($wpdb->comments, $postdata, array('comment_ID' => $reserved_id));
                if (false === $updated) {
                    // Remove the empty placeholder instead of leaving a blank comment behind.
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $wpdb->delete($wpdb->comments, array('comment_ID' => $reserved_id));
                    $post_id = false;
                } else {
                    $post_id = $reserved_id;
                    // The raw update bypasses wp_insert_comment(): refresh the cache and queue the
                    // post's comment count (deferred until import_end()).
                    clean_comment_cache($post_id);
                    wp_update_comment_count((int) $postdata['comment_post_ID']);
                }
            } else {
                unset($postdata['comment_ID']);
                // wp_insert_comment() unslashes its input, which removed every backslash from
                // the CSV values. The $wpdb->update() path above saves them unchanged.
                $post_id = wp_insert_comment(wp_slash($postdata));
            }

            // Remember original ID => new ID so replies later in the file find their parent.
            $parent_map_key = absint($post['comment_alter_id']);
            if (!$parent_map_key) {
                $parent_map_key = $processing_product_id;
            }
            if ($parent_map_key && $post_id && !is_wp_error($post_id)) {
                $comment_parent_session['wt_comment_basic'][$parent_map_key] = (int) $post_id;
                update_option('wt_post_comment_alter_id', $comment_parent_session, false);
            }
            unset($comment_parent_session);

            if (is_wp_error($post_id) || $post_id == false) {

                $this->add_import_result('failed', __('Failed to import product comment', 'comments-import-export-woocommerce'), $processing_product_id);
                if (function_exists('WC')) {
                    // translators: %s is the product title
                    $this->hf_log_data_change('csv-import', sprintf(__('Failed to import product comment &#8220;%s&#8221;', 'comments-import-export-woocommerce'), esc_html($processing_product_title)));
                }
                unset($post);
                return;
            }
            if (function_exists('WC')) {
                // translators: %s is the product id.
                $this->hf_log_data_change('csv-import', sprintf(__('> Inserted - post ID is %s.', 'comments-import-export-woocommerce'), $post_id));
            }

            // Meta is only written once the comment exists, never against a failed (0) ID.
            if ('woodiscuz' === $cmd_type) {
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SlowDBQuery
                $wpdb->insert($wpdb->commentmeta, array('comment_ID' => $post_id, 'meta_key' => 'verified', 'meta_value' => '1')); // @codingStandardsIgnoreLine.
            }
            if (!empty($post['postmeta']) && is_array($post['postmeta'])) { // Insert comment meta into the wp_commentmeta table.
                foreach ($post['postmeta'] as $meta) {
                    // add_comment_meta() unslashes its input: slash first so backslashes are kept.
                    add_comment_meta($post_id, wp_slash($meta['key']), wp_slash($meta['value']));
                }
                unset($post['postmeta']);
            }
        }
        unset($postdata);
        // map pre-import ID to local ID
        if (empty($processing_product_id)) {
            $processing_product_id = (int) $post_id;
        }
        $this->processed_posts[intval($processing_product_id)] = (int) $post_id;

        $notes_suffix = $row_notes ? ' — ' . implode('; ', $row_notes) : '';
        if ($merging) {
            $this->add_import_result('merged', 'Merge successful' . $notes_suffix, $post_id, $comment_txt);
            if (function_exists('WC')) {
                // translators: %s is the product id
                $this->hf_log_data_change('csv-import', sprintf(__('> Finished merging post ID %s.', 'comments-import-export-woocommerce'), $post_id));
            }
        } else {
            $this->add_import_result('imported', 'Import successful' . $notes_suffix, $post_id, $comment_txt);
            if (function_exists('WC')) {
                // translators: %s is the product id
                $this->hf_log_data_change('csv-import', sprintf(__('> Finished importing post ID %s.', 'comments-import-export-woocommerce'), $post_id));
            }
        }
        unset($post);
    }

    /**
     * Log a row's import status
     */
    protected function add_import_result($status, $reason, $post_id = '', $cmd_title = '')
    {
        $this->import_results[] = array(
            'post_id' => $post_id,
            'status' => $status,
            'reason' => $reason,
            'comment_link' => get_comment_link($Comment = $post_id),
            'cmd_title' => $cmd_title,
        );
    }

    /**
     * Attempt to download a remote file attachment
     */
    public function fetch_remote_file($url, $post)
    {
        // Validate URL
        $url = filter_var($url, FILTER_VALIDATE_URL);
        if (!$url) {
            return new WP_Error('import_file_error', 'Invalid URL');
        }

        // Additional URL security checks
        $allowed_hosts = apply_filters('hw_import_allowed_hosts', array(
            wp_parse_url(home_url(), PHP_URL_HOST)
        ));
        $url_host = wp_parse_url($url, PHP_URL_HOST);

        if (!in_array($url_host, $allowed_hosts)) {
            return new WP_Error('import_file_error', 'Remote file host not allowed');
        }

        // extract the file name and extension from the url
        $file_name = basename(current(explode('?', $url)));
        $wp_filetype = wp_check_filetype($file_name, null);
        $parsed_url = wp_parse_url($url);

        // Check parsed URL
        if (!$parsed_url || !is_array($parsed_url))
            return new WP_Error('import_file_error', 'Invalid URL');

        // Ensure url is valid
        $url = str_replace(" ", '%20', $url);

        // Get the file
        $response = wp_remote_get($url, array(
            'timeout' => 10
        ));

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200)
            return new WP_Error('import_file_error', 'Error getting remote image');

        // Ensure we have a file name and type
        if (!$wp_filetype['type']) {

            $headers = wp_remote_retrieve_headers($response);

            if (isset($headers['content-disposition']) && strstr($headers['content-disposition'], 'filename=')) {

                $disposition = end(explode('filename=', $headers['content-disposition']));
                $disposition = sanitize_file_name($disposition);
                $file_name = $disposition;
            } elseif (isset($headers['content-type']) && strstr($headers['content-type'], 'image/')) {

                $file_name = 'image.' . str_replace('image/', '', $headers['content-type']);
            }

            unset($headers);
        }

        // Upload the file
        $upload = wp_upload_bits($file_name, null, wp_remote_retrieve_body($response));

        if ($upload['error'])
            return new WP_Error('upload_dir_error', $upload['error']);

        // Get filesize
        $filesize = filesize($upload['file']);

        if (0 == $filesize) {
            wp_delete_file($upload['file']);
            unset($upload);
            return new WP_Error('import_file_error', __('Zero size file downloaded', 'comments-import-export-woocommerce'));
        }

        unset($response);

        return $upload;
    }

    /**
     * Decide what the maximum file size for downloaded attachments is.
     * Default is 0 (unlimited), can be filtered via import_attachment_size_limit
     *
     * @return int Maximum attachment file size to import
     */
    public function max_attachment_size()
    {
        return apply_filters('import_attachment_size_limit', 0);
    }

    private function handle_ftp()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
        $enable_ftp_ie = !empty($_POST['enable_ftp_ie']); // @codingStandardsIgnoreLine.

        $settings_in_db = get_option('hw_shipment_tracking_importer_ftp', []);
        if (!is_array($settings_in_db)) {
            $settings_in_db = [];
        }

        // Update the setting early if FTP is disabled
        if (!$enable_ftp_ie) {
            $settings_in_db['enable_ftp_ie'] = false;
            update_option('hw_shipment_tracking_importer_ftp', $settings_in_db);
            return false;
        }

        // Sanitize and validate user input

        // @codingStandardsIgnoreStart
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
        $ftp_server = !empty($_POST['ftp_server']) ? sanitize_text_field(wp_unslash(rtrim($_POST['ftp_server'], "-"))) : '';
        $ftp_server_path = !empty($_POST['ftp_server_path']) ? sanitize_text_field(wp_unslash($_POST['ftp_server_path'])) : '';
        $ftp_user = !empty($_POST['ftp_user']) ? sanitize_text_field(wp_unslash($_POST['ftp_user'])) : '';
        // Blank or 0 means the default port. The port is checked as typed below: absint() alone
        // turned "-5" into port 5 and "abc" into the default, and connected to that.
        $ftp_port_input = isset($_POST['ftp_port']) ? trim(sanitize_text_field(wp_unslash($_POST['ftp_port']))) : '';
        $ftp_port       = absint($ftp_port_input);
        if (0 === $ftp_port) {
            $ftp_port = 21;
        }
        // The password field is intentionally rendered blank in the form to avoid echoing the stored value.
        // Mirror the Settings page: preserve the saved password when the field is blank, or wipe it if
        // the user ticked "Clear saved password".
        $existing_ftp_password = isset($settings_in_db['ftp_password']) ? $settings_in_db['ftp_password'] : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification already done in the dispatch() method.
        $clear_ftp_password    = !empty($_POST['clear_ftp_password']);
		// Keep the password as typed. sanitize_text_field() removed %xx sequences and tags and trimmed
		// spaces, so passwords such as "pa%41ss" or "a<b" failed to log in. It is only sent to the
		// FTP/SFTP server and never output. Invalid UTF-8, which the option could not store, counts as blank.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- See above; nonce checked in dispatch().
		$ftp_password = ( isset( $_POST['ftp_password'] ) && is_string( $_POST['ftp_password'] ) ) ? wp_check_invalid_utf8( wp_unslash( $_POST['ftp_password'] ) ) : '';
        if ($clear_ftp_password) {
            $ftp_password = '';
        } elseif ('' === trim($ftp_password)) {
			// Blank, or only spaces as before: keep the saved password.
            $ftp_password = $existing_ftp_password;
        }
        $use_ftps = !empty($_POST['use_ftps']);
        $use_pasv = !empty($_POST['use_pasv']);
        // @codingStandardsIgnoreEnd

        // Save FTP settings
        $settings = [
            'ftp_server' => $ftp_server,
            'ftp_user' => $ftp_user,
            'ftp_password' => $ftp_password,
            // Saved as typed when it is not a valid port, so the form shows the typo with the error.
            'ftp_port' => HW_Product_Comments_Import_Export_CSV::is_valid_ftp_port($ftp_port_input) ? $ftp_port : $ftp_port_input,
            'use_ftps' => $use_ftps,
            'use_pasv' => $use_pasv,
            'enable_ftp_ie' => $enable_ftp_ie,
            'ftp_server_path' => $ftp_server_path,
        ];
        update_option('hw_shipment_tracking_importer_ftp', $settings);

		$local_file  = '';
        $server_file = $ftp_server_path;
        $success = false;

        try {
            if (empty($ftp_server) || empty($ftp_user) || empty($ftp_password)) {
                throw new Exception('FTP/SFTP credentials are incomplete');
            }

			// Check the address for FTP, FTPS and SFTP alike, before a temp file is created or a
			// connection is tried. The details are already saved above, so the form shows the typo.
			$address_error = HW_Product_Comments_Import_Export_CSV::get_ftp_address_error( $ftp_server, $ftp_port_input );
			if ( '' !== $address_error ) {
				throw new Exception( $address_error );
			}

            if (empty($server_file)) {
                throw new Exception('Please provide the remote file path.');
            }

			$local_file = $this->get_ftp_import_temp_file();

            if ($ftp_port == 22) {
                include_once(plugin_dir_path(__FILE__) . '../vendor/sftp-modules/sftp.php');

                // Assume SFTP connection
                if (!class_exists('class_wf_sftp_import_export')) {
                    throw new Exception('SFTP module not found. Please install the SFTP add-on.');
                }

                $sftp_import = new class_wf_sftp_import_export();

                if (!$sftp_import->connect($ftp_server, $ftp_user, $ftp_password, $ftp_port)) {
                    throw new Exception('Unable to connect to the SFTP server. Please verify the Host/IP and Port number.');
                }

                $file_contents = $sftp_import->get_contents($server_file);

                if (empty($file_contents)) {
                    $errors = $sftp_import->getErrors();
                    $error_message = !empty($errors) ? implode(', ', $errors) : 'Failed to download the file from the SFTP server. Please check the file path or permissions.';
                    throw new Exception($error_message);
                }

				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temp file read by the import steps.
				$success = false !== file_put_contents( ABSPATH . $local_file, $file_contents );
            } else {
                // Assume FTP or FTPS connection
                // var_dump($ftp_server);exit;
                //                 var_dump(function_exists('ftp_connect'));       // should be true
                // var_dump(function_exists('ftp_ssl_connect')); exit;
                try {
                    // Confirm functions
                    if (!function_exists('ftp_connect')) {
                        throw new Exception('FTP functionality is not available. Please enable the PHP FTP extension.');
                    }

                    // Set a connection timeout manually
                    $ftp_timeout = 10; // seconds

					if ( $use_ftps ) {
						// Never retry over plain FTP when FTPS fails: that sent the password in cleartext.
						// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed connect is reported below.
						$ftp_conn = @ftp_ssl_connect( $ftp_server, $ftp_port, $ftp_timeout );
						if ( ! $ftp_conn ) {
							throw new Exception( sprintf( 'Could not open a secure FTPS connection to %s on port %d. The connection was not retried over plain FTP.', $ftp_server, $ftp_port ) );
						}
					} else {
						// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed connect is reported below.
						$ftp_conn = @ftp_connect( $ftp_server, $ftp_port, $ftp_timeout );
					}

                    if (!$ftp_conn) {
                        throw new Exception('Could not connect to the FTP/FTPS server. Please verify the server address, port, and server status.');
                    }

                    // Login attempt
                    // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
                    if (!@ftp_login($ftp_conn, $ftp_user, $ftp_password)) { // @codingStandardsIgnoreLine.
                        ftp_close($ftp_conn);
						// PHP refuses to send the password when the server rejects TLS, so with FTPS this can also mean no TLS support.
						throw new Exception( $use_ftps ? 'FTPS login failed. Please check your username and password, and that the server supports FTPS (explicit TLS).' : 'FTP login failed. Please check your username and password.' );
                    }

                    // Passive mode if needed
                    if ($use_pasv) {
                        ftp_pasv($ftp_conn, true);
                    }

                    // File download attempt
                    // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
                    if (!@ftp_get($ftp_conn, ABSPATH . $local_file, $server_file, FTP_BINARY)) { // @codingStandardsIgnoreLine.
                        ftp_close($ftp_conn);
                        throw new Exception('Failed to download the file from the FTP/FTPS server. Check file path and permissions.');
                    }

                    ftp_close($ftp_conn);
                    $success = true;
                } catch (Exception $e) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log('FTP error: ' . $e->getMessage()); // @codingStandardsIgnoreLine.
					// Remove a partial download.
					if ( '' !== $local_file ) {
						wp_delete_file( ABSPATH . $local_file );
					}
                    wp_die(esc_html($e->getMessage()));
                }

            }

            if ($success) {
                $this->file_url = $local_file;
                return true;
            } else {
                throw new Exception('Unknown error occurred during FTP/SFTP transfer.');
            }
        } catch (Exception $e) {
			if ( '' !== $local_file ) {
				wp_delete_file( ABSPATH . $local_file );
			}
            wp_die(esc_html($e->getMessage()));
        }
    }

	/**
	 * Path, relative to ABSPATH, for the file an FTP/SFTP import downloads.
	 *
	 * The later import steps only accept files under ABSPATH and the uploads folder (see
	 * is_valid_file_path()), so the file cannot go to the system temp folder. It goes to a
	 * folder in this month's uploads that the web server is told to deny, under a random
	 * name. Step 4 of dispatch() deletes it when the import finishes; copies left by
	 * unfinished imports are deleted after a day (see delete_stale_ftp_import_files()).
	 *
	 * @throws Exception When the folder cannot be created or is outside ABSPATH.
	 * @return string
	 */
	private function get_ftp_import_temp_file() {
		$upload_dir = wp_upload_dir();
		$dir        = trailingslashit( $upload_dir['path'] ) . 'wt-cmt-ftp-import';
		if ( ! wp_mkdir_p( $dir ) ) {
			throw new Exception( 'Could not create a temporary folder in the uploads directory.' );
		}

		// Apache reads .htaccess; index.php stops directory listings on other servers.
		$guard_files = array(
			'index.php' => "<?php\n// Silence is golden.\n",
			'.htaccess' => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
		);
		foreach ( $guard_files as $guard_name => $guard_contents ) {
			if ( ! file_exists( $dir . '/' . $guard_name ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small static guard file.
				file_put_contents( $dir . '/' . $guard_name, $guard_contents );
			}
		}

		$this->delete_stale_ftp_import_files( $upload_dir['basedir'] );

		$file = wp_normalize_path( $dir . '/import-' . wp_generate_password( 32, false ) . '.csv' );
		$root = wp_normalize_path( ABSPATH );
		if ( 0 !== strpos( $file, $root ) ) {
			throw new Exception( 'FTP/SFTP import needs the uploads folder to be inside the WordPress folder.' );
		}

		return substr( $file, strlen( $root ) );
	}

	/**
	 * Deletes FTP/SFTP import downloads older than a day.
	 *
	 * Step 4 deletes the file only when an import finishes, so an import left at the mapping
	 * step kept its copy of the CSV, and the .htaccess guard does nothing on nginx. Runs each
	 * time a new download is started. Earlier months' folders are checked too, since the
	 * folder follows the upload month.
	 *
	 * @param string $uploads_basedir Uploads base folder.
	 */
	private function delete_stale_ftp_import_files( $uploads_basedir ) {
		$base  = trailingslashit( $uploads_basedir );
		$files = array_merge(
			(array) glob( $base . 'wt-cmt-ftp-import/import-*.csv' ),
			(array) glob( $base . '*/*/wt-cmt-ftp-import/import-*.csv' )
		);
		$cutoff = time() - DAY_IN_SECONDS;

		foreach ( $files as $file ) {
			// Only names that get_ftp_import_temp_file() makes.
			if ( ! is_string( $file ) || ! preg_match( '/^import-[A-Za-z0-9]{32}\.csv$/', basename( $file ) ) || ! is_file( $file ) ) {
				continue;
			}
			$modified = filemtime( $file );
			if ( false !== $modified && $modified < $cutoff ) {
				wp_delete_file( $file );
			}
		}
	}

    // Display import page title
    public function header()
    {
        echo '<div class="wrap"><div class="icon32" id="icon-woocommerce-importer"><br></div>';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification not needed.
        echo '<h2>' . (empty($_GET['merge']) ? esc_html__('Import', 'comments-import-export-woocommerce') : esc_html__('Merge WordPress Comments', 'comments-import-export-woocommerce')) . '</h2>'; // @codingStandardsIgnoreLine.
    }

    // Close div.wrap
    public function footer()
    {
        echo '</div>';
        add_action('wp_logout', array($this, 'hf_cmt_im_ex_myEndSession'));
        add_action('wp_login', array($this, 'hf_cmt_im_ex_myEndSession'));
    }

    /**
     * Display introductory text and file upload form
     */
    public function greet()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verification not needed.
        $action = 'admin.php?import=product_comments_csv&step=1&merge=' . (!empty($_GET['merge']) ? 1 : 0); // @codingStandardsIgnoreLine.
        $bytes = apply_filters('import_upload_size_limit', wp_max_upload_size());
        $size = size_format($bytes);
        $upload_dir = wp_upload_dir();

        // The Import page has always used its own option store (hw_shipment_tracking_importer_ftp),
        // separate from the Settings page (woocommerce_HW_CMT_IMP_EXP_ID_settings).
        // Fall back to the settings-page store so users who configured FTP there see it prefilled here too.
        $ftp_settings = get_option('hw_shipment_tracking_importer_ftp');
        if (!is_array($ftp_settings)) {
            $ftp_settings = array();
        }
        $settings_page_ftp = get_option('woocommerce_' . HW_CMT_IMP_EXP_ID . '_settings');
        if (is_array($settings_page_ftp)) {
            // Only connection details are pre-filled. Not copied:
            // - enable_ftp_ie: whether this import uses FTP is chosen on this page. Copying it
            //   ticked "Enable FTP import" on every visit for sites with FTP on in Settings, and
            //   FTP is handled before the uploaded file, so local uploads were ignored.
            // - ftp_password: handle_ftp() only reads this page's own saved password, so showing
            //   "Leave blank to keep the existing password" for the Settings one made the
            //   import fail with "credentials are incomplete".
            $ftp_fields = array('ftp_server', 'ftp_user', 'ftp_port', 'use_ftps', 'use_pasv', 'ftp_server_path');
            foreach ($ftp_fields as $field) {
                // Fill only fields this page has never saved, so values the user changed here
                // (including unticked checkboxes, stored as false) are kept.
                if (!array_key_exists($field, $ftp_settings) && isset($settings_page_ftp[$field])) {
                    $ftp_settings[$field] = $settings_page_ftp[$field];
                }
            }
        }
        include('views/html-hf-import-greeting.php');
    }

    /**
     * Added to http_request_timeout filter to force timeout at 60 seconds during import
     * @return int 60
     */
    public function bump_request_timeout($val)
    {
        return 60;
    }
    public static function is_valid_file_path($file_url)
    {
        $real_file_path = realpath($file_url);

        if (! $real_file_path) {
            return false;
        }

        $content_dir         = realpath(WP_CONTENT_DIR); // Get the real path of WP_CONTENT_DIR.
        $upload_dir         = wp_upload_dir();
        // Any folder under uploads, not only the current month's: an upload made on the last
        // day of a month is processed in the next month's request otherwise fails with
        // "Invalid file path".
        $uploads_base_dir   = realpath($upload_dir['basedir']);
        $plugin_upload_dir     = $content_dir . '/plugins/comments-import-export-woocommerce'; // Plugin directory for FTP upload.

        return (strpos($real_file_path, $content_dir) === 0) &&
            (($uploads_base_dir && strpos($real_file_path, $uploads_base_dir . DIRECTORY_SEPARATOR) === 0) ||
                (strpos($real_file_path, $plugin_upload_dir . DIRECTORY_SEPARATOR) === 0)
            );
    }

    // Add a more robust sanitization helper method in the class
    public static function sanitize_csv_input($input, $type = 'text')
    {
        if (is_array($input)) {
            return array_map(function ($item) use ($type) {
                return self::sanitize_csv_input($item, $type);
            }, $input);
        }

        switch ($type) {
            case 'int':
                return absint($input);
            case 'float':
                return floatval($input);
            case 'email':
                return sanitize_email($input);
            case 'url':
                return esc_url_raw($input);
            case 'filename':
                return sanitize_file_name($input);
            default:
                return sanitize_text_field($input);
        }
    }
}
