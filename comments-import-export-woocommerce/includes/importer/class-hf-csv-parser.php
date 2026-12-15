<?php

/**
 * CSV Importer class for managing parsing of CSV files.
 */
class HW_CSV_Parser
{

	var $row;
	var $post_type;
	var $reserved_fields;		// Fields we map/handle (not custom fields)
	var $post_defaults;			// Default post data
	var $postmeta_defaults;		// default post meta
	var $postmeta_allowed;		// post meta validation
	var $allowed_product_types;	// Allowed product types
	/**
	 * Constructor
	 */
	public function __construct($post_type = 'product')
	{
		$this->post_type         = $post_type;
		$this->reserved_fields   = include('data/data-hf-reserved-fields.php');
		$this->post_defaults     = include('data/data-hf-post-defaults.php');
	}
	/**
	 * Format data from the csv file
	 * @param  string $data
	 * @param  string $enc
	 * @return string
	 */
	public function format_data_from_csv($data, $enc)
	{
		return self::unescape_formula(self::to_utf8($data));
	}

	/**
	 * Undo the exporter's spreadsheet formula escaping.
	 *
	 * HW_Cmt_ImpExpCsv_Exporter::escape_data() writes a ' in front of values that start with
	 * =, +, -, @, a tab or a carriage return, so spreadsheet apps show them as text instead of
	 * running them as formulas. Remove that quote so an export and re-import stores the original
	 * value: "+1 great" used to come back as "'+1 great".
	 *
	 * Only one ' directly followed by one of those characters is removed. The CSV cannot tell
	 * that quote apart from one that was part of the value, so a value that really starts with
	 * "'+", "'@" and so on loses its quote. Keep the list in step with escape_data().
	 *
	 * @param string $data Value from the CSV.
	 * @return string
	 */
	public static function unescape_formula($data)
	{
		$data = (string) $data;
		if (isset($data[1]) && "'" === $data[0] && in_array($data[1], array('=', '+', '-', '@', "\t", "\r"), true)) {
			return substr($data, 1);
		}
		return $data;
	}

	/**
	 * Convert one CSV value to UTF-8.
	 *
	 * The encoding is checked per value: the old code detected the encoding of the file
	 * path string (always ASCII), so Latin-1 / Windows-1252 files were never converted.
	 * Windows-1252 is used because it is what Excel writes for "CSV" on Windows, and it is a
	 * superset of the printable ISO-8859-1 range.
	 *
	 * @param string $data Raw CSV value.
	 * @return string
	 */
	public static function to_utf8($data)
	{
		$data = (string) $data;
		if ('' === $data || mb_check_encoding($data, 'UTF-8')) {
			return $data;
		}
		return mb_convert_encoding($data, 'UTF-8', 'Windows-1252');
	}

	/**
	 * Remove a UTF-8 byte order mark from the first header cell.
	 *
	 * Excel's "CSV UTF-8" format starts the file with a BOM, which otherwise becomes part of
	 * the first column name (usually comment_ID) and stops it from being auto-mapped.
	 *
	 * @param array|false $header Header row from fgetcsv().
	 * @return array|false
	 */
	public static function strip_bom($header)
	{
		if (is_array($header) && isset($header[0]) && is_string($header[0]) && 0 === strpos($header[0], "\xEF\xBB\xBF")) {
			$header[0] = substr($header[0], 3);
		}
		return $header;
	}

	/**
	 * Validate a comment_ID value from the CSV.
	 *
	 * Whole numbers written as decimals or in exponent form ("12.0", "1e3") are accepted.
	 *
	 * @param mixed $value Raw value.
	 * @return int Positive integer ID, or 0 when the value is empty, not a whole positive number,
	 *             or larger than PHP_INT_MAX.
	 */
	public static function sanitize_comment_id($value)
	{
		$value = trim((string) $value);
		if ('' === $value || !is_numeric($value)) {
			return 0;
		}
		$number = $value + 0;
		if (!is_int($number) && floor((float) $number) !== (float) $number) {
			return 0;
		}
		if ($number <= 0) {
			return 0;
		}
		// A value past PHP_INT_MAX arrives as a float. (float) PHP_INT_MAX rounds up to 2^63,
		// so the check must be ">=": with ">", 2^63 got through and the (int) cast below
		// wrapped it to a negative ID. Ints skip the check, as PHP_INT_MAX itself would fail it.
		if (is_float($number) && $number >= (float) PHP_INT_MAX) {
			return 0;
		}
		return (int) $number;
	}

	/**
	 * Whether a comment with this ID exists in any status (approved, pending, spam or trash).
	 *
	 * @param int $id Comment ID.
	 * @return bool
	 */
	public function comment_id_exists($id)
	{
		global $wpdb;
		$id = absint($id);
		if (!$id) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->get_var($wpdb->prepare("SELECT comment_ID FROM {$wpdb->comments} WHERE comment_ID = %d", $id));
	}

	/**
	 * Parse the data
	 * @param  string  $file      [description]
	 * @param  string  $delimiter [description]
	 * @param  array  $mapping   [description]
	 * @param  integer $start_pos [description]
	 * @param  integer  $end_pos   [description]
	 * @return array
	 */
	public function parse_data($file, $delimiter, $mapping, $start_pos = 0, $end_pos = null, $eval_field = array())
	{
		// Set locale
		$enc = mb_detect_encoding($file, 'UTF-8, ISO-8859-1', true);
		if ($enc)
			setlocale(LC_ALL, 'en_US.' . $enc);
		// phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_ini_set
		@ini_set('auto_detect_line_endings', true); // @codingStandardsIgnoreLine.

		$parsed_data = array();
		$raw_headers = array();

		// Put all CSV data into an associative array
		// PHPCS ignore reason: Direct read is intentional for CSV parsing.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
		if (($handle = fopen($file, "r")) !== FALSE) { // @codingStandardsIgnoreLine.

			$header   = self::strip_bom(fgetcsv($handle, 0, $delimiter, '"', '"'));
			if ($start_pos != 0)
				fseek($handle, $start_pos);

			while (($postmeta = fgetcsv($handle, 0, $delimiter, '"', '"')) !== FALSE) {
				$row = array();
				foreach ($header as $key => $heading) {
					$s_heading = $heading;

					// Check if this heading is being mapped to a different field
					if (isset($mapping[$s_heading])) {
						if ($mapping[$s_heading] == 'import_as_meta') {

							$s_heading = 'meta:' . $s_heading;
						} elseif ($mapping[$s_heading] == 'import_as_images') {

							$s_heading = 'images';
						} else {
							$s_heading = esc_attr($mapping[$s_heading]);
						}
					}
					if (isset($mapping)) {
						foreach ($mapping as $mkey => $mvalue) {
							if (trim($mvalue) === trim($heading)) {
								$s_heading =  $mkey;
							}
						}
					}

					if ($s_heading == '')
						continue;

					// Add the heading to the parsed data
					$row[$s_heading] = (isset($postmeta[$key])) ? $this->format_data_from_csv($postmeta[$key], $enc) : '';

					if (isset($eval_field[$s_heading]) and isset($row[$s_heading])) {
						$row[$s_heading] = $this->evaluate_field($row[$s_heading], $eval_field[$s_heading]);
					}
					// Raw Headers stores the actual column name in the CSV
					$raw_headers[$s_heading] = $heading;
				}
				$parsed_data[] = $row;

				unset($postmeta, $row);

				$position = ftell($handle);

				if ($end_pos && $position >= $end_pos)
					break;
			}
			// PHPCS ignore reason: Direct read is intentional for CSV parsing.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
			fclose($handle); // @codingStandardsIgnoreLine.
		}
		return array($parsed_data, $raw_headers, $position);
	}

	private function evaluate_field($value, $evaluation_field)
	{
		$processed_value = $value;
		if (!empty($evaluation_field)) {
			$operator = substr($evaluation_field, 0, 1);
			if (in_array($operator, array('=', '+', '-', '*', '/', '&'))) {
				$eval_val = substr($evaluation_field, 1);
				switch ($operator) {
					case '=':
						$processed_value = trim($eval_val);
						break;
					case '+':
					case '-':
					case '*':
					case '/':
						// Arithmetic runs on numbers only; anything else is kept unchanged. "+" called
						// hw_currency_formatter(), which does not exist, so it always ended the batch
						// with a fatal error. On PHP 8, "-", "*" and "/" did the same for a value that
						// is not a number, and "/" for division by zero.
						if (!is_numeric($value) || !is_numeric($eval_val) || ('/' === $operator && 0.0 === (float) $eval_val)) {
							break;
						}
						if ('+' === $operator) {
							$processed_value = $value + $eval_val;
						} elseif ('-' === $operator) {
							$processed_value = $value - $eval_val;
						} elseif ('*' === $operator) {
							$processed_value = $value * $eval_val;
						} else {
							$processed_value = $value / $eval_val;
						}
						break;
					case '&':
						if (strpos($eval_val, '[VAL]') !== false) {
							$processed_value = str_replace('[VAL]', $value, $eval_val);
						} else {
							$processed_value = $value . $eval_val;
						}
						break;
				}
			}
		}
		return $processed_value;
	}

	/**
	 * Parse product comment
	 * @param  array  $item
	 * @param  integer $merge_empty_cells
	 * @return array
	 */
	public function parse_product_comment($item, $merge_empty_cells = 0)
	{
		global $HW_CSV_Comments_Import, $wpdb;
		$this->row++;

		$terms_array = $postmeta = $product = array();
		$attributes = $default_attributes = $gpf_data = null;

		if (!isset($item['comment_post_ID']) || $item['comment_post_ID'] == '') {
			if (isset($item['comment_post_title']) && $item['comment_post_title'] != '') {
				$comment_post = null;
				$query = new WP_Query( array(
					'post_type'      => 'post',
					// WP_Query runs stripslashes() on the title, so a title with a backslash never matched.
					'title'          => wp_slash( $item['comment_post_title'] ),
					'posts_per_page' => 1,
					'post_status'    => 'any',
				) );

				if ( $query->have_posts() ) {
					$comment_post = $query->posts[0]; // first matched post object
				}

				wp_reset_postdata();

				$pid = ! empty( $comment_post ) ? $comment_post->ID : '';
				$item['comment_post_ID'] = $pid;
			} elseif (isset($item['comment_post_name']) && $item['comment_post_name'] != '') {
				$comment_post = get_page_by_path($item['comment_post_name'], OBJECT, 'post');
				$pid = $comment_post ? $comment_post->ID : '';
				$item['comment_post_ID'] = $pid;
			}
		}

		// Merging
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification already done in the dispatch() method.
		$merging = (! empty($_GET['merge']) ); // @codingStandardsIgnoreLine.
		$post_id = (! empty($item['comment_ID'])) ? $item['comment_ID'] : 0;
		$post_id = (! empty($item['post_id'])) ? $item['post_id'] : $post_id;
		if ($merging) {

			$product['merging'] = true;

			if (function_exists('WC')) {
				// translators: %s is the row number
				$HW_CSV_Comments_Import->log->add('csv-import', sprintf(__('> Row %s - preparing for merge.', 'comments-import-export-woocommerce'), $this->row));
			}
			// Required fields
			if (! $post_id) {
				if (function_exists('WC')) {
					// translators: %s is the row number
					$HW_CSV_Comments_Import->log->add('csv-import', __('> > Cannot merge without id. Importing instead.', 'comments-import-export-woocommerce'));
				}
				$merging = false;
			} elseif (! $this->comment_id_exists(self::sanitize_comment_id($post_id))) {
				// Nothing to merge into: import the row as a new comment instead of failing it.
				// The required-field checks below then apply, as for any new comment.
				if (function_exists('WC')) {
					// translators: %s is the comment id.
					$HW_CSV_Comments_Import->log->add('csv-import', sprintf(__('> > Cannot find comment with ID %s. Importing instead.', 'comments-import-export-woocommerce'), esc_html($post_id))); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- plugin's existing global.
				}
				$merging = false;
			} else {
				$product['merging'] = true;
			}
		}

		if (! $merging) {

			$product['merging'] = false;
			if (function_exists('WC')) {
				// translators: %s is the row number
				$HW_CSV_Comments_Import->log->add('csv-import', sprintf(__('> Row %s - preparing for import.', 'comments-import-export-woocommerce'), $this->row));
			}
			// Required fields
			if (!isset($item['comment_content']) || $item['comment_content'] === '') {
				if (function_exists('WC')) {
					$HW_CSV_Comments_Import->log->add('csv-import', __('> > Skipped. No comment content set for new product comments.', 'comments-import-export-woocommerce'));
				}
				return new WP_Error('parse-error', __('No comment content set for new product comments.', 'comments-import-export-woocommerce'));
			}
			if (!isset($item['comment_post_ID']) || $item['comment_post_ID'] === '') {
				if (function_exists('WC')) {
					$HW_CSV_Comments_Import->log->add('csv-import', __('> > Skipped. No post(product) id found, for which new comment is to be imported', 'comments-import-export-woocommerce'));
				}
				return new WP_Error('parse-error', __('No post(product) id found, for which new comment is to be imported.', 'comments-import-export-woocommerce'));
			}
		}

		$product['post_id'] = $post_id;
		// Get post fields
		foreach ($this->post_defaults as $column => $default) {
			if (isset($item[$column])) $product[$column] = $item[$column];
		}
		if (! $merging) {
			// Merge post meta with defaults
			$product  = wp_parse_args($product, $this->post_defaults);
			$postmeta = wp_parse_args($postmeta, $this->postmeta_defaults);
		}

		// Put set core product postmeta into product array
		foreach ($postmeta as $key => $value) {
			$product['postmeta'][] = array('key' 	=> esc_attr($key), 'value' => $value);
		}

		/**
		 * Handle other columns
		 */
		foreach ($item as $key => $value) {

			if (empty($item['post_parent']) && ! $merge_empty_cells && $value == "")
				continue;


			/**
			 * Handle meta: columns - import as custom fields
			 */
			elseif (strstr($key, 'meta:')) {

				// Get meta key name
				$meta_key = (isset($HW_CSV_Comments_Import->raw_headers[$key])) ? $HW_CSV_Comments_Import->raw_headers[$key] : $key;
				// The exporter escapes the key in "meta:<key>" headers too, so "-key" was saved as "'-key".
				$meta_key = self::unescape_formula(trim(str_replace('meta:', '', $meta_key)));

				if ($meta_key !== 'wcpb_bundle_products') {
					// Decode JSON
					$json = json_decode($value, true);

					if (is_array($json) || is_object($json))
						$value = (array) $json;
				}
				// Add to postmeta array
				$product['postmeta'][] = array(
					'key' 	=> esc_attr($meta_key),
					'value' => $value
				);
			}
		}

		// Remove empty attribues
		if (!empty($attributes))
			foreach ($attributes as $key => $value) {
				if (! isset($value['name'])) unset($attributes[$key]);
			}


		// isset(), not empty(): a comment whose whole text is "0" was saved with no text.
		$product['comment_content'] = isset($item['comment_content']) ? (string) $item['comment_content'] : '';
		unset($item, $terms_array, $postmeta, $attributes, $gpf_data, $images);

		if (! $merging && '' !== trim((string) $product['comment_ID'])) {
			$requested_id = self::sanitize_comment_id($product['comment_ID']);
			if (! $requested_id) {
				if ('0' !== trim((string) $product['comment_ID']) && function_exists('WC')) {
					// translators: %s is the comment id from the CSV.
					$HW_CSV_Comments_Import->log->add('csv-import', sprintf(__('> > Ignoring invalid comment_ID "%s"; a new ID will be assigned.', 'comments-import-export-woocommerce'), esc_html($product['comment_ID']))); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- plugin's existing global.
				}
				$product['comment_ID'] = '';
			} else {
				// Keep the ID as given. The importer skips the row when the ID is already taken,
				// and only reserves a free ID after the target post has been validated, so a
				// skipped row no longer leaves an empty placeholder comment behind.
				$product['comment_ID'] = $requested_id;
			}
		}
		return $product;
	}
	public function wt_create_comment_with_given_id($product)
	{
		global $wpdb;
		$id = $product['comment_ID'];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$posts_that_exist = $wpdb->get_var($wpdb->prepare("SELECT comment_ID FROM $wpdb->comments WHERE comment_ID = %d ", $id));
		$return = '';
		if (!$posts_that_exist) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$inserted_id = $wpdb->insert($wpdb->comments, array('comment_ID' =>  $id, 'comment_type' => 'comment'));
			if ($inserted_id) {
				$return = $id;
			}
		}
		return $return;
	}
}
