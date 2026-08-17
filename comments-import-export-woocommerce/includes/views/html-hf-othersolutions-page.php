<?php
/**
 * "Other Solutions" admin tab — sidebar categories + card grid layout.
 *
 * Ported from wt-woocommerce-related-products' "You May Also Need" template.
 * Class prefix renamed wt-crp-os-* → wt-ciew-os-* to keep both plugins collision-free.
 *
 * @package Comments_Import_Export_Woocommerce
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are template-scoped, not plugin globals.
defined( 'WPINC' ) || die;

$target_id        = 'othersolutions';
$wt_ciew_img_base = esc_url( HF_CMT_IM_EX_PATH_URL . 'images/other_solutions' );

$wt_ciew_categories = array(
	'ecommerce-promotions' => array(
		'label'      => __( 'E-commerce Promotions', 'comments-import-export-woocommerce' ),
		'subtitle'   => __( 'Create and run successful promotional campaigns with the best marketing tools for WooCommerce', 'comments-import-export-woocommerce' ),
		'icon'       => 'sidebar-ecommerce-promotions.svg',
		'hero'       => null,
		'plugins'    => array(
			array(
				'type'     => 'standard',
				'name'     => __( 'Smart Coupons for WooCommerce', 'comments-import-export-woocommerce' ),
				'icon'     => 'smart-coupons-plugin.png',
				'rating'   => '4.9',
				'features' => array(
					__( 'Advanced BOGO Coupons', 'comments-import-export-woocommerce' ),
					__( 'Offer store credits', 'comments-import-export-woocommerce' ),
					__( 'Create attractive gift cards', 'comments-import-export-woocommerce' ),
					__( 'Give away product coupons', 'comments-import-export-woocommerce' ),
					__( 'Coupons based on past purchases', 'comments-import-export-woocommerce' ),
					__( 'Restrict coupons by country', 'comments-import-export-woocommerce' ),
					__( 'Create and offer sign-up discount coupons', 'comments-import-export-woocommerce' ),
					__( 'Cart abandonment coupons', 'comments-import-export-woocommerce' ),
					__( 'Customizable countdown sales banner', 'comments-import-export-woocommerce' ),
					__( 'Bulk generate coupons', 'comments-import-export-woocommerce' ),
					__( 'Import and export coupons', 'comments-import-export-woocommerce' ),
					__( 'Coupon embeds', 'comments-import-export-woocommerce' ),
					__( 'Allow coupon combinations', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/smart-coupons-for-woocommerce/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=smart_coupons',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'URL Coupons for WooCommerce', 'comments-import-export-woocommerce' ),
				'icon'     => 'url-coupons-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Generate custom coupon URLs', 'comments-import-export-woocommerce' ),
					__( 'Set up a redirect page', 'comments-import-export-woocommerce' ),
					__( 'Automatically add products', 'comments-import-export-woocommerce' ),
					__( 'Create QR code coupons', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/url-coupons-for-woocommerce/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=URL_Coupons',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'WooCommerce Product Recommendations', 'comments-import-export-woocommerce' ),
				'icon'     => 'product-recommendation-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Automatically generate suggestions based on order history', 'comments-import-export-woocommerce' ),
					__( 'Display recommended products on the product pages', 'comments-import-export-woocommerce' ),
					__( 'Quick setup page to add & edit recommendations', 'comments-import-export-woocommerce' ),
					__( 'Multiple product recommendation layouts', 'comments-import-export-woocommerce' ),
					__( 'Set up discounts on the recommended product bundle', 'comments-import-export-woocommerce' ),
					__( 'Manually create a bought-together list', 'comments-import-export-woocommerce' ),
					__( 'Use upsells, cross-sells, & related products as frequently bought products', 'comments-import-export-woocommerce' ),
					__( 'Customize the title, button, and label texts', 'comments-import-export-woocommerce' ),
					__( 'Customize the display of the recommended products', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/woocommerce-product-recommendations/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Product_Recommendations',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'WooCommerce Coupon Generator', 'comments-import-export-woocommerce' ),
				'icon'     => 'coupon-generator-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Bulk generate WooCommerce coupons', 'comments-import-export-woocommerce' ),
					__( 'Bulk export WooCommerce coupons to CSV', 'comments-import-export-woocommerce' ),
					__( 'Add usage restrictions to coupons', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/woocommerce-coupon-generator/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Coupon_Generator',
			),
			array(
				'type'        => 'standard-with-image',
				'name'        => __( 'WooCommerce Gift Cards', 'comments-import-export-woocommerce' ),
				'icon'        => 'gift-card-plugin.png',
				'rating'      => 'stars',
				'features'    => array(
					__( 'Create unlimited gift cards', 'comments-import-export-woocommerce' ),
					__( 'Email gift cards to customers', 'comments-import-export-woocommerce' ),
					__( 'Provide refunds to store credit', 'comments-import-export-woocommerce' ),
					__( '20+ predefined gift card templates', 'comments-import-export-woocommerce' ),
					__( 'Category wise template listing', 'comments-import-export-woocommerce' ),
					__( 'Add custom templates for gift cards', 'comments-import-export-woocommerce' ),
					__( 'Generate gift cards based on order status', 'comments-import-export-woocommerce' ),
					__( 'Manage user credit balance', 'comments-import-export-woocommerce' ),
					__( 'Fixed and custom gift card amounts', 'comments-import-export-woocommerce' ),
					__( 'Add usage restrictions for gift cards', 'comments-import-export-woocommerce' ),
				),
				'url'         => 'https://www.webtoffee.com/product/woocommerce-gift-cards/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=WooCommerce_Gift_Cards',
				'image_src'   => 'woocommerce-giftcard-hero.svg',
				'card_class'  => 'wt-ciew-os-card--gift-cards',
				'plugin_file' => 'wt-woocommerce-gift-cards/wt-woocommerce-gift-cards.php',
			),
		),
		'standalone' => array(
			'name'        => __( 'ECommerce Marketing Automation App', 'comments-import-export-woocommerce' ),
			'icon'        => 'ema-app-plugin.png',
			'desc'        => __( 'Create signup forms, popups, and automated email campaigns with pre-built workflow templates to capture leads, recover abandoned carts, and grow sales.', 'comments-import-export-woocommerce' ),
			'screenshot'  => 'ema-screenshot.svg',
			'url'         => 'https://www.webtoffee.com/product/ecommerce-marketing-automation/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=EMA',
			'plugin_file' => 'ecommerce-marketing-automation/ecommerce-marketing-automation.php',
		),
		'bundle'     => array(
			'tag_emoji'    => '📣',
			'tag_color'    => 'yellow',
			'tag'          => __( 'Promotion Bundle', 'comments-import-export-woocommerce' ),
			'title'        => __( 'WooCommerce Promotion Bundle', 'comments-import-export-woocommerce' ),
			'url'          => 'https://www.webtoffee.com/woocommerce-promotions/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Promotion_Bundle',
			'desc'         => __( 'Make powerful promotional campaigns with our WooCommerce promotion bundle. Create coupon promotions, set up gift cards, and implement popular product recommendation strategies.', 'comments-import-export-woocommerce' ),
			'pills'        => array(
				__( 'Smart Coupons', 'comments-import-export-woocommerce' ),
				__( 'Product recommendation', 'comments-import-export-woocommerce' ),
				__( 'Gift cards', 'comments-import-export-woocommerce' ),
			),
			'price_orig'   => '$277',
			'price_sale'   => '$194',
			'savings'      => __( 'Save up to 30% off', 'comments-import-export-woocommerce' ),
			'illustration' => 'woocommerce-promotion-bundle-hero.svg',
		),
	),
	'privacy-compliance'   => array(
		'label'      => __( 'Privacy Compliance', 'comments-import-export-woocommerce' ),
		'subtitle'   => __( 'Ensure compliance with major cookie laws, including, GDPR, CCPA, LGPD, CNIL, and more', 'comments-import-export-woocommerce' ),
		'icon'       => 'sidebar-privacy-compliance.svg',
		'hero'       => array(
			'name'        => __( 'GDPR Cookie Consent Plugin (CCPA Ready)', 'comments-import-export-woocommerce' ),
			'icon'        => 'gdpr-plugin.png',
			'rating'      => 'stars',
			'image'       => 'cookie-consent.svg',
			'desc'        => __( 'This Google-certified CMP lets you create a customizable cookie banner, manage user consent, and ensure global privacy compliance with automatic script blocking.', 'comments-import-export-woocommerce' ),
			'features'    => array(),
			'url'         => 'https://www.webtoffee.com/product/gdpr-cookie-consent/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=GDPR',
			'plugin_file' => 'webtoffee-cookie-consent/webtoffee-cookie-consent.php',
		),
		'plugins'    => array(
			array(
				'type'        => 'standard-with-image',
				'name'        => __( 'EU Order Withdrawal Button Plugin for WooCommerce', 'comments-import-export-woocommerce' ),
				'icon'        => 'eu-withdrawal-plugin-icon.svg',
				'rating'      => 'stars',
				'features'    => array(
					__( 'Add "Request Withdrawal" button to WooCommerce', 'comments-import-export-woocommerce' ),
					__( 'Supports guest withdrawal option', 'comments-import-export-woocommerce' ),
					__( 'Two-step confirmation to prevent errors', 'comments-import-export-woocommerce' ),
					__( 'Full or partial order withdrawal support', 'comments-import-export-woocommerce' ),
					__( 'Dedicated admin dashboard for all requests', 'comments-import-export-woocommerce' ),
					__( 'Send email confirmation to customers', 'comments-import-export-woocommerce' ),
				),
				'url'         => 'https://www.webtoffee.com/product/eu-withdrawal-button/?utm_source=other_solution_page&utm_medium=free_plugin&utm_campaign=EU_Withdarawal_Button',
				'image_src'   => 'eu-withdrawal-hero.svg',
				'card_class'  => 'wt-ciew-os-card--full-width',
				'plugin_file' => 'wt-eu-withdrawal-button/wt-eu-withdrawal-button.php',
			),
		),
		'standalone' => null,
		'bundle'     => null,
	),
	'data-import-export'   => array(
		'label'      => __( 'Data Import & Export', 'comments-import-export-woocommerce' ),
		'subtitle'   => __( 'The best-in-class import, export, and migration solutions for your WooCommerce data', 'comments-import-export-woocommerce' ),
		'icon'       => 'sidebar-data-import-export.svg',
		'hero'       => null,

		// Product Feed & Sync Manager is intentionally omitted here — this is the free
		// version of that product; we don't cross-sell ourselves on our own page.
		'plugins'    => array(
			array(
				'type'        => 'standard',
				'name'        => __( 'Product Import Export Plugin', 'comments-import-export-woocommerce' ),
				'icon'        => 'product-ie-plugin.png',
				'rating'      => '4.9',
				'features'    => array(
					__( 'Supports Excel, XML, CSV, and TSV file formats', 'comments-import-export-woocommerce' ),
					__( 'Schedule automated import and export', 'comments-import-export-woocommerce' ),
					__( 'Support for multiple product types', 'comments-import-export-woocommerce' ),
					__( 'Export product images in a separate zip file', 'comments-import-export-woocommerce' ),
					__( 'Import from URL, Google Sheets, FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Export to FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Advanced filters and customizations for import and export', 'comments-import-export-woocommerce' ),
					__( 'Add and update data while importing', 'comments-import-export-woocommerce' ),
					__( 'Maintains action history and debug logs', 'comments-import-export-woocommerce' ),
					__( 'Compatible with major 3rd-party plugins', 'comments-import-export-woocommerce' ),
				),
				'url'         => 'https://www.webtoffee.com/product/product-import-export-woocommerce/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Product_Import_Export',
				'plugin_file' => 'product-import-export-for-woo/product-import-export-for-woo.php',
			),
			array(
				'type'        => 'standard',
				'name'        => __( 'Order, Coupon, Subscription Export Import', 'comments-import-export-woocommerce' ),
				'icon'        => 'order-ie-plugin.png',
				'rating'      => '4.6',
				'features'    => array(
					__( 'Supports Excel, XML, CSV, and TSV file formats', 'comments-import-export-woocommerce' ),
					__( 'Schedule automated import & export', 'comments-import-export-woocommerce' ),
					__( 'Email customers on order status change', 'comments-import-export-woocommerce' ),
					__( 'Create users on order import', 'comments-import-export-woocommerce' ),
					__( 'Filter export by products, order status, email, date, etc', 'comments-import-export-woocommerce' ),
					__( 'Import from URL, Google Sheets, FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Export to FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Advanced filters and customizations for import & export', 'comments-import-export-woocommerce' ),
					__( 'Add & update data while importing', 'comments-import-export-woocommerce' ),
					__( 'Maintains action history and debug logs', 'comments-import-export-woocommerce' ),
					__( 'Compatible with major 3rd-party plugins', 'comments-import-export-woocommerce' ),
				),
				'url'         => 'https://www.webtoffee.com/product/order-import-export-plugin-for-woocommerce/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Order_Import_Export',
				'plugin_file' => 'order-import-export-for-woocommerce/order-import-export-for-woocommerce.php',
			),
			array(
				'type'        => 'standard',
				'name'        => __( 'User Import Export Plugin', 'comments-import-export-woocommerce' ),
				'icon'        => 'user-ie-plugin.png',
				'rating'      => '5.0',
				'features'    => array(
					__( 'Supports Excel, XML, CSV, and TSV file formats', 'comments-import-export-woocommerce' ),
					__( 'Schedule automated import and export', 'comments-import-export-woocommerce' ),
					__( 'Customize and send emails to new users on import', 'comments-import-export-woocommerce' ),
					__( 'Retain user passwords on import/export', 'comments-import-export-woocommerce' ),
					__( 'Export and import custom fields and third-party plugin fields', 'comments-import-export-woocommerce' ),
					__( 'Filter by user role, email, date, etc', 'comments-import-export-woocommerce' ),
					__( 'Import from URL, Google Sheets, FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Export to FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Advanced filters and customizations for import & export', 'comments-import-export-woocommerce' ),
					__( 'Add & update data while importing', 'comments-import-export-woocommerce' ),
					__( 'Maintains action history and debug logs', 'comments-import-export-woocommerce' ),
					__( 'Compatible with major 3rd-party plugins', 'comments-import-export-woocommerce' ),
				),
				'url'         => 'https://www.webtoffee.com/product/wordpress-users-woocommerce-customers-import-export/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=User_Import_Export',
				'plugin_file' => 'users-customers-import-export-for-wp-woocommerce/users-customers-import-export-for-wp-woocommerce.php',
			),
			array(
				'type'       => 'standard-with-image',
				'name'       => __( 'Import Export Suite for WooCommerce', 'comments-import-export-woocommerce' ),
				'icon'       => 'ie-suite-plugin.png',
				'rating'     => 'stars',
				'features'   => array(
					__( 'Import/export Products, Orders, Subscriptions, Coupons, Customers, WordPress Users, Categories & Tags, Reviews', 'comments-import-export-woocommerce' ),
					__( 'Supports Excel, XML, CSV, and TSV file formats', 'comments-import-export-woocommerce' ),
					__( 'Schedule automated import & export', 'comments-import-export-woocommerce' ),
					__( 'Import from URL, Google Sheets, FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Export to FTP/SFTP', 'comments-import-export-woocommerce' ),
					__( 'Import & export custom fields and values', 'comments-import-export-woocommerce' ),
					__( 'Advanced filters and customizations for import & export', 'comments-import-export-woocommerce' ),
					__( 'Add and update data while importing', 'comments-import-export-woocommerce' ),
					__( 'Maintains action history and debug logs', 'comments-import-export-woocommerce' ),
					__( 'Compatible with major 3rd-party plugins', 'comments-import-export-woocommerce' ),
				),
				'url'        => 'https://www.webtoffee.com/product/woocommerce-import-export-suite/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Import_Export_Suite',
				'image_src'  => 'data-io-illustration.svg',
				'card_class' => 'wt-ciew-os-card--ie-suite',
			),
		),
		'standalone' => null,
		'bundle'     => null,
	),
	'accounting-invoicing' => array(
		'label'      => __( 'Accounting & Invoicing', 'comments-import-export-woocommerce' ),
		'subtitle'   => __( 'Automatically generate professional WooCommerce invoices and documents for all your orders', 'comments-import-export-woocommerce' ),
		'icon'       => 'sidebar-accounting-invoicing.svg',
		'hero'       => array(
			'name'        => __( 'PDF Invoices, Packing Slips, & Credit Notes', 'comments-import-export-woocommerce' ),
			'icon'        => 'pdf-invoices-plugin.png',
			'rating'      => 'stars',
			'pdf_cluster' => true,
			'desc'        => __( 'Automatically generate, customize, and manage professional WooCommerce PDF invoices, packing slips, and credit notes with advanced automation and tax compliance features.', 'comments-import-export-woocommerce' ),
			'features'    => array(),
			'url'         => 'https://www.webtoffee.com/product/woocommerce-pdf-invoices-packing-slips/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=PDF_invoice',
		),
		'plugins'    => array(
			array(
				'type'     => 'standard',
				'name'     => __( 'Shipping Labels, Dispatch Labels, & Delivery Notes', 'comments-import-export-woocommerce' ),
				'icon'     => 'shipping-labels-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Create delivery notes, shipping & dispatch labels', 'comments-import-export-woocommerce' ),
					__( 'Enable customers to print the documents from order emails', 'comments-import-export-woocommerce' ),
					__( 'Customize shipping label size', 'comments-import-export-woocommerce' ),
					__( 'Add multiple shipping labels on one page', 'comments-import-export-woocommerce' ),
					__( 'Show product variation data', 'comments-import-export-woocommerce' ),
					__( 'Add extra product & order data fields', 'comments-import-export-woocommerce' ),
					__( 'Pre-built layouts & customizable templates', 'comments-import-export-woocommerce' ),
					__( 'Group products by \'Category\'', 'comments-import-export-woocommerce' ),
					__( 'Sort products based on Name or SKU', 'comments-import-export-woocommerce' ),
					__( 'Multilingual support', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/woocommerce-shipping-labels-delivery-notes/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Shipping_Label',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'WooCommerce Picklists plugin', 'comments-import-export-woocommerce' ),
				'icon'     => 'picklists-plugin.png',
				'rating'   => '4.0',
				'features' => array(
					__( 'Bulk print picklists from the admin order page', 'comments-import-export-woocommerce' ),
					__( 'Automatically email picklists based on order status', 'comments-import-export-woocommerce' ),
					__( 'Create or customize picklist templates', 'comments-import-export-woocommerce' ),
					__( 'Show product variation data', 'comments-import-export-woocommerce' ),
					__( 'Group products in picklist by order/category', 'comments-import-export-woocommerce' ),
					__( 'Add product meta fields & attributes', 'comments-import-export-woocommerce' ),
					__( 'Exclude virtual products from picklists', 'comments-import-export-woocommerce' ),
					__( 'Multilingual support', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/woocommerce-picklist/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Picklist',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'Customizer for WooCommerce PDF Invoices', 'comments-import-export-woocommerce' ),
				'icon'     => 'pdf-customizer-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Drag-and-drop easy customization', 'comments-import-export-woocommerce' ),
					__( 'Advanced visual and code editor', 'comments-import-export-woocommerce' ),
					__( 'Easy invoice layout customization', 'comments-import-export-woocommerce' ),
					__( 'Customize individual elements using block editors', 'comments-import-export-woocommerce' ),
					__( 'View live preview of customization', 'comments-import-export-woocommerce' ),
					__( 'Change color, text, background, border & more', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/customizer-for-woocommerce-pdf-invoice/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=PDF_Customizer',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'WooCommerce Address Labels plugin', 'comments-import-export-woocommerce' ),
				'icon'     => 'address-labels-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Generate \'Shipping Address\', \'Billing Address\', \'From Address\', and \'Return Address\' labels', 'comments-import-export-woocommerce' ),
					__( 'Customize label sizes', 'comments-import-export-woocommerce' ),
					__( 'Bulk print address labels', 'comments-import-export-woocommerce' ),
					__( 'Offers built-in label templates', 'comments-import-export-woocommerce' ),
					__( 'Change address label layout', 'comments-import-export-woocommerce' ),
					__( 'Multilingual support', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/woocommerce-address-label/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Address_Label',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'Proforma Invoice', 'comments-import-export-woocommerce' ),
				'icon'     => 'proforma-invoice-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Create proforma invoices automatically', 'comments-import-export-woocommerce' ),
					__( 'Pre-built proforma invoice layouts', 'comments-import-export-woocommerce' ),
					__( 'Easy invoice layout customization', 'comments-import-export-woocommerce' ),
					__( 'Attach proforma invoice PDF to order emails', 'comments-import-export-woocommerce' ),
					__( 'Allow customers to print invoices', 'comments-import-export-woocommerce' ),
					__( 'Set custom proforma invoice number', 'comments-import-export-woocommerce' ),
					__( 'Add additional product & order data fields', 'comments-import-export-woocommerce' ),
					__( 'Attach special notes with proforma invoices', 'comments-import-export-woocommerce' ),
					__( 'Attach transport & sales terms', 'comments-import-export-woocommerce' ),
					__( 'Multilingual support', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/woocommerce-proforma-invoice/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Proforma_Invoice',
			),
			array(
				'type'     => 'standard',
				'name'     => __( 'QR Code Add-on for WooCommerce PDF Invoices', 'comments-import-export-woocommerce' ),
				'icon'     => 'qr-code-plugin.png',
				'rating'   => '5.0',
				'features' => array(
					__( 'Assign QR codes to all generated invoices', 'comments-import-export-woocommerce' ),
					__( 'Create QR code that reads order or invoice number', 'comments-import-export-woocommerce' ),
					__( 'Add custom data to invoices', 'comments-import-export-woocommerce' ),
					__( 'Compatible with WooCommerce PDF Invoice, Packing Slip & Credit Note (Premium)', 'comments-import-export-woocommerce' ),
					__( 'Compatible with WooCommerce PDF Invoices, Packing Slips, Delivery Notes, and Shipping Labels (Free)', 'comments-import-export-woocommerce' ),
				),
				'url'      => 'https://www.webtoffee.com/product/qr-code-addon-for-woocommerce-pdf-invoices/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=QR_Code',
			),
			array(
				'type'        => 'standard',
				'name'        => __( 'WooCommerce Request a Quote', 'comments-import-export-woocommerce' ),
				'icon'        => 'request-quote-plugin.png',
				'rating'      => '5.0',
				'features'    => array(
					__( 'Add quote button to the product & shop pages', 'comments-import-export-woocommerce' ),
					__( 'Enable quotation request for selected products', 'comments-import-export-woocommerce' ),
					__( 'Automatically send quotes to users', 'comments-import-export-woocommerce' ),
					__( 'Disable guest users from asking for quote', 'comments-import-export-woocommerce' ),
					__( 'Hide prices and \'add to cart\' button', 'comments-import-export-woocommerce' ),
					__( 'Automatic email alerts for admin & users', 'comments-import-export-woocommerce' ),
					__( 'Easy button and form customization', 'comments-import-export-woocommerce' ),
					__( 'Set quote expiry period', 'comments-import-export-woocommerce' ),
					__( 'Limit spams with reCAPTCHA', 'comments-import-export-woocommerce' ),
				),
				'url'         => 'https://www.webtoffee.com/product/woocommerce-request-a-quote/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Request_Quote',
				'plugin_file' => 'wt-woo-request-quote/wt-woo-request-quote.php',
			),
			array(
				'type'       => 'standard-with-image',
				'name'       => __( 'Sequential Order Numbers', 'comments-import-export-woocommerce' ),
				'icon'       => 'sequential-orders-plugin.png',
				'rating'     => 'stars',
				'features'   => array(
					__( 'Auto reset sequence per month/year etc', 'comments-import-export-woocommerce' ),
					__( 'Add a custom suffix for order numbers', 'comments-import-export-woocommerce' ),
					__( 'Date suffix in order numbers', 'comments-import-export-woocommerce' ),
					__( 'Custom sequence for free orders', 'comments-import-export-woocommerce' ),
					__( 'Increment sequence in custom series', 'comments-import-export-woocommerce' ),
					__( 'More order number templates', 'comments-import-export-woocommerce' ),
				),
				'url'        => 'https://www.webtoffee.com/product/woocommerce-sequential-order-numbers/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Sequential_Order_Numbers',
				'image_src'  => 'seq-orders-illustration.png',
				'card_class' => 'wt-ciew-os-card--seq-orders',
			),
		),
		'standalone' => null,
		'bundle'     => array(
			'tag_emoji'    => '📄',
			'tag_color'    => 'green',
			'tag'          => __( 'Invoice Bundle', 'comments-import-export-woocommerce' ),
			'title'        => __( 'All in one Invoice bundle', 'comments-import-export-woocommerce' ),
			'url'          => 'https://www.webtoffee.com/pdf-invoices-packing-slips-suite-woocommerce/?utm_source=other_solution_page&utm_medium=free_plugin_comment_import_export&utm_campaign=Invoice_bundle',
			'desc'         => __( 'A complete suite of invoices and shipping documents bundle to create and print PDF invoices, packing slips, shipping and delivery documents in WooCommerce.', 'comments-import-export-woocommerce' ),
			'pills'        => array(
				__( 'Invoice', 'comments-import-export-woocommerce' ),
				__( 'Packing Slip', 'comments-import-export-woocommerce' ),
				__( 'Address Labels', 'comments-import-export-woocommerce' ),
				__( 'Dispatch Labels', 'comments-import-export-woocommerce' ),
				__( 'Shipping Labels', 'comments-import-export-woocommerce' ),
				__( 'Delivery Notes', 'comments-import-export-woocommerce' ),
				__( 'Picklists', 'comments-import-export-woocommerce' ),
				__( 'Proforma Invoice', 'comments-import-export-woocommerce' ),
			),
			'price_orig'   => '$279',
			'price_sale'   => '$179',
			'savings'      => __( 'Save up to 30% off', 'comments-import-export-woocommerce' ),
			'illustration' => 'invoice-bundle.png',
		),
	),
);

/*
 * This is the Product Feed plugin — Data Import & Export is the most relevant
 * category for our audience, so it leads the sidebar. Any category listed here
 * but missing from the array is silently skipped; any category present in the
 * array but not listed here is appended at the end.
 */
$wt_ciew_category_order = array(
	'data-import-export',
	'ecommerce-promotions',
	'privacy-compliance',
	'accounting-invoicing',
);
$wt_ciew_categories     = array_replace( array_fill_keys( $wt_ciew_category_order, null ), $wt_ciew_categories );
$wt_ciew_categories     = array_filter(
	$wt_ciew_categories,
	static function ( $wt_ciew_c ) {
		return null !== $wt_ciew_c;
	}
);

/*
 * Hide categories whose entire content is empty — i.e. no hero, no bundle, no
 * visible standalone (either missing or its plugin is active), and every plugin
 * card in the grid has its plugin_file set AND that plugin is active. Both the
 * sidebar link AND the panel body are skipped for such categories.
 */
if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$wt_ciew_categories = array_filter(
	$wt_ciew_categories,
	static function ( $wt_ciew_c ) {
		if ( ! empty( $wt_ciew_c['hero'] ) ) {
			$wt_ciew_hf = isset( $wt_ciew_c['hero']['plugin_file'] ) ? $wt_ciew_c['hero']['plugin_file'] : '';
			if ( '' === $wt_ciew_hf || ! is_plugin_active( $wt_ciew_hf ) ) {
				return true;
			}
		}
		if ( ! empty( $wt_ciew_c['bundle'] ) ) {
			return true;
		}
		if ( ! empty( $wt_ciew_c['standalone'] ) ) {
			$wt_ciew_sf = isset( $wt_ciew_c['standalone']['plugin_file'] ) ? $wt_ciew_c['standalone']['plugin_file'] : '';
			if ( '' === $wt_ciew_sf || ! is_plugin_active( $wt_ciew_sf ) ) {
				return true;
			}
		}
		if ( ! empty( $wt_ciew_c['plugins'] ) ) {
			foreach ( $wt_ciew_c['plugins'] as $wt_ciew_p ) {
				if ( empty( $wt_ciew_p['plugin_file'] ) || ! is_plugin_active( $wt_ciew_p['plugin_file'] ) ) {
					return true;
				}
			}
		}
		return false;
	}
);
?>
<?php if ( empty( $wt_ciew_categories ) ) : ?>
	<div class="wt-ciew-os-tab-content" data-id="<?php echo esc_attr( $target_id ); ?>">
		<div class="wt-ciew-os-page">
			<div class="wt-ciew-os-header">
				<h1 class="wt-ciew-os-page-title"><?php esc_html_e( 'You\'re all set!', 'comments-import-export-woocommerce' ); ?></h1>
				<p class="wt-ciew-os-page-subtitle"><?php esc_html_e( 'All recommended plugins are already active on your store.', 'comments-import-export-woocommerce' ); ?></p>
			</div>
		</div>
	</div>
	<?php return; ?>
<?php endif; ?>
<?php
$wt_ciew_first_category = array_key_first( $wt_ciew_categories );
$wt_ciew_first_cat      = $wt_ciew_categories[ $wt_ciew_first_category ];
?>
<div class="wt-ciew-os-tab-content" data-id="<?php echo esc_attr( $target_id ); ?>">
	<div class="wt-ciew-os-page">

		<div class="wt-ciew-os-header">
			<h1 class="wt-ciew-os-page-title" id="wt-ciew-os-cat-title"><?php echo esc_html( $wt_ciew_first_cat['label'] ); ?></h1>
			<p class="wt-ciew-os-page-subtitle" id="wt-ciew-os-cat-subtitle"><?php echo esc_html( $wt_ciew_first_cat['subtitle'] ); ?></p>
		</div>

		<div class="wt-ciew-os-layout">

			<?php /* ---- Sidebar ---- */ ?>
			<div class="wt-ciew-os-sidebar">
				<ul class="wt-ciew-os-sidebar-nav">
					<?php foreach ( $wt_ciew_categories as $wt_ciew_cat_id => $wt_ciew_cat ) : ?>
						<li>
							<a href="#"
								class="wt-ciew-os-cat-link<?php echo ( $wt_ciew_cat_id === $wt_ciew_first_category ) ? ' active' : ''; ?>"
								data-category="<?php echo esc_attr( $wt_ciew_cat_id ); ?>">
								<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
								<img class="wt-ciew-os-cat-icon"
									src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_cat['icon'] ); ?>"
									alt="<?php echo esc_attr( $wt_ciew_cat['label'] ); ?>">
								<?php echo esc_html( $wt_ciew_cat['label'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>

				<div class="wt-ciew-os-trust-badges">
					<div class="wt-ciew-os-trust-badge">
						<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
						<img src="<?php echo esc_url( $wt_ciew_img_base . '/thirty-day-guarantee.png' ); ?>"
							alt="<?php esc_attr_e( '30 Day Money Back Guarantee', 'comments-import-export-woocommerce' ); ?>">
						<span><?php esc_html_e( '30 Day No Risk Money Back Guarantee', 'comments-import-export-woocommerce' ); ?></span>
					</div>
					<div class="wt-ciew-os-trust-badge">
						<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
						<img src="<?php echo esc_url( $wt_ciew_img_base . '/satisfaction-badge.png' ); ?>"
							alt="<?php esc_attr_e( '99% Satisfaction Rating', 'comments-import-export-woocommerce' ); ?>">
						<span><?php esc_html_e( 'Fast Support with 99% Satisfaction Rating', 'comments-import-export-woocommerce' ); ?></span>
					</div>
				</div>
			</div>

			<?php /* ---- Main content ---- */ ?>
			<div class="wt-ciew-os-main">

				<?php foreach ( $wt_ciew_categories as $wt_ciew_cat_id => $wt_ciew_cat ) : ?>
					<div id="wt-ciew-os-panel-<?php echo esc_attr( $wt_ciew_cat_id ); ?>"
						class="wt-ciew-os-category-panel<?php echo ( $wt_ciew_cat_id === $wt_ciew_first_category ) ? ' active' : ''; ?>"
						data-title="<?php echo esc_attr( $wt_ciew_cat['label'] ); ?>"
						data-subtitle="<?php echo esc_attr( $wt_ciew_cat['subtitle'] ); ?>">

						<?php /* -- Hero card -- */ ?>
						<?php
						if ( ! empty( $wt_ciew_cat['hero'] ) ) :
							$wt_ciew_hero              = $wt_ciew_cat['hero'];
							$wt_ciew_hero_plugin_file  = isset( $wt_ciew_hero['plugin_file'] ) ? $wt_ciew_hero['plugin_file'] : '';
							$wt_ciew_hero_is_active    = $wt_ciew_hero_plugin_file && is_plugin_active( $wt_ciew_hero_plugin_file );
							$wt_ciew_hero_is_installed = $wt_ciew_hero_plugin_file && file_exists( WP_PLUGIN_DIR . '/' . $wt_ciew_hero_plugin_file );

							if ( ! $wt_ciew_hero_is_active ) :
								?>
							<div class="wt-ciew-os-hero-card">
								<div class="wt-ciew-os-hero-left">
									<div class="wt-ciew-os-hero-title-row">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img class="wt-ciew-os-hero-icon"
											src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_hero['icon'] ); ?>"
											alt="<?php echo esc_attr( $wt_ciew_hero['name'] ); ?>">
										<div class="wt-ciew-os-hero-title-block">
											<h3 class="wt-ciew-os-hero-name"><?php echo esc_html( $wt_ciew_hero['name'] ); ?></h3>
											<div class="wt-ciew-os-hero-stars" aria-label="<?php esc_attr_e( '5 out of 5 stars', 'comments-import-export-woocommerce' ); ?>">
												<?php for ( $i = 0; $i < 5; $i++ ) : ?>
													<span class="wt-ciew-os-star">&#9733;</span>
												<?php endfor; ?>
											</div>
										</div>
									</div>
									<div class="wt-ciew-os-hero-divider"></div>
									<p class="wt-ciew-os-hero-desc"><?php echo esc_html( $wt_ciew_hero['desc'] ); ?></p>
									<?php if ( $wt_ciew_hero_is_installed && current_user_can( 'activate_plugins' ) ) : ?>
										<?php
										$wt_ciew_hero_activate_url = wp_nonce_url(
											self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $wt_ciew_hero_plugin_file ) ),
											'activate-plugin_' . $wt_ciew_hero_plugin_file
										);
										?>
										<a href="<?php echo esc_url( $wt_ciew_hero_activate_url ); ?>"
											class="wt-ciew-os-btn-premium wt-ciew-os-btn-premium--block">
											<?php esc_html_e( 'Activate', 'comments-import-export-woocommerce' ); ?>
										</a>
									<?php else : ?>
										<a href="<?php echo esc_url( $wt_ciew_hero['url'] ); ?>"
											target="_blank"
											rel="noopener noreferrer"
											class="wt-ciew-os-btn-premium wt-ciew-os-btn-premium--block">
											<span class="dashicons dashicons-star-filled"></span>
											<?php esc_html_e( 'Get premium', 'comments-import-export-woocommerce' ); ?>
										</a>
									<?php endif; ?>
								</div>
								<?php if ( ! empty( $wt_ciew_hero['pdf_cluster'] ) ) : ?>
									<div class="wt-ciew-os-hero-right wt-ciew-os-hero-right--pdf-cluster">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img class="wt-ciew-os-pdf wt-ciew-os-pdf--left"
											src="<?php echo esc_url( $wt_ciew_img_base . '/pdf-invoice-left.svg' ); ?>"
											alt="">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img class="wt-ciew-os-pdf wt-ciew-os-pdf--center"
											src="<?php echo esc_url( $wt_ciew_img_base . '/pdf-invoice-center.svg' ); ?>"
											alt="">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img class="wt-ciew-os-pdf wt-ciew-os-pdf--right"
											src="<?php echo esc_url( $wt_ciew_img_base . '/pdf-invoice-right.svg' ); ?>"
											alt="">
									</div>
								<?php elseif ( ! empty( $wt_ciew_hero['image'] ) ) : ?>
									<div class="wt-ciew-os-hero-right">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_hero['image'] ); ?>"
											alt="<?php echo esc_attr( $wt_ciew_hero['name'] ); ?>">
									</div>
								<?php endif; ?>
							</div>
								<?php
							endif;
						endif;
						?>

						<?php /* -- Plugin card grid -- */ ?>
						<?php if ( ! empty( $wt_ciew_cat['plugins'] ) ) : ?>
							<?php
							// Filter out plugins that are already active — the card is only useful when the plugin is missing or inactive.
							// is_plugin_active() is guaranteed available here — required at the top of the file.
							$wt_ciew_visible_plugins = array_values(
								array_filter(
									$wt_ciew_cat['plugins'],
									static function ( $wt_ciew_p ) {
										if ( empty( $wt_ciew_p['plugin_file'] ) ) {
											return true;
										}
										return ! is_plugin_active( $wt_ciew_p['plugin_file'] );
									}
								)
							);
							$wt_ciew_chunks          = array_chunk( $wt_ciew_visible_plugins, 3 );
							foreach ( $wt_ciew_chunks as $wt_ciew_row ) :
								?>
								<div class="wt-ciew-os-card-grid">
									<?php foreach ( $wt_ciew_row as $wt_ciew_plugin ) : ?>

										<?php if ( 'image' === $wt_ciew_plugin['type'] ) : ?>

											<div class="wt-ciew-os-card-image">
												<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
												<img src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_plugin['src'] ); ?>"
													alt="">
											</div>

											<?php
										else :
											$wt_ciew_with_image = ( 'standard-with-image' === $wt_ciew_plugin['type'] && ! empty( $wt_ciew_plugin['image_src'] ) );
											$wt_ciew_card_class = 'wt-ciew-os-card';
											if ( $wt_ciew_with_image ) {
												$wt_ciew_card_class .= ' wt-ciew-os-card--with-image';
											}
											if ( ! empty( $wt_ciew_plugin['card_class'] ) ) {
												$wt_ciew_card_class .= ' ' . sanitize_html_class( $wt_ciew_plugin['card_class'] );
											}
											?>

											<div class="<?php echo esc_attr( $wt_ciew_card_class ); ?>">
												<div class="wt-ciew-os-card-body">
													<?php if ( $wt_ciew_with_image ) : ?>
														<div class="wt-ciew-os-card-header wt-ciew-os-card-header--stacked">
															<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
															<img class="wt-ciew-os-card-icon"
																src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_plugin['icon'] ); ?>"
																alt="<?php echo esc_attr( $wt_ciew_plugin['name'] ); ?>">
															<div class="wt-ciew-os-card-title-block">
																<span class="wt-ciew-os-card-name"><?php echo esc_html( $wt_ciew_plugin['name'] ); ?></span>
																<?php if ( 'stars' === $wt_ciew_plugin['rating'] ) : ?>
																	<span class="wt-ciew-os-card-rating wt-ciew-os-card-rating--stars" aria-label="<?php esc_attr_e( '5 out of 5 stars', 'comments-import-export-woocommerce' ); ?>">
																		<?php for ( $i = 0; $i < 5; $i++ ) : ?>
																			<span class="wt-ciew-os-star">&#9733;</span>
																		<?php endfor; ?>
																	</span>
																<?php else : ?>
																	<span class="wt-ciew-os-card-rating">
																		<?php echo esc_html( $wt_ciew_plugin['rating'] ); ?>
																		<span class="wt-ciew-os-star">&#9733;</span>
																	</span>
																<?php endif; ?>
															</div>
														</div>
													<?php else : ?>
														<div class="wt-ciew-os-card-header">
															<div class="wt-ciew-os-card-icon-name">
																<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
																<img class="wt-ciew-os-card-icon"
																	src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_plugin['icon'] ); ?>"
																	alt="<?php echo esc_attr( $wt_ciew_plugin['name'] ); ?>">
																<span class="wt-ciew-os-card-name"><?php echo esc_html( $wt_ciew_plugin['name'] ); ?></span>
															</div>
															<?php if ( 'stars' === $wt_ciew_plugin['rating'] ) : ?>
																<span class="wt-ciew-os-card-rating wt-ciew-os-card-rating--stars">
																	<span class="wt-ciew-os-star">&#9733;</span>
																	<span class="wt-ciew-os-star">&#9733;</span>
																	<span class="wt-ciew-os-star">&#9733;</span>
																	<span class="wt-ciew-os-star">&#9733;</span>
																	<span class="wt-ciew-os-star">&#9733;</span>
																</span>
															<?php else : ?>
																<span class="wt-ciew-os-card-rating">
																	<?php echo esc_html( $wt_ciew_plugin['rating'] ); ?>
																	<span class="wt-ciew-os-star">&#9733;</span>
																</span>
															<?php endif; ?>
														</div>
													<?php endif; ?>
													<ul class="wt-ciew-os-card-features<?php echo ( count( $wt_ciew_plugin['features'] ) > 3 ) ? ' wt-ciew-os-card-features--collapsible' : ''; ?>">
														<?php foreach ( $wt_ciew_plugin['features'] as $wt_ciew_feature ) : ?>
															<li>
																<span class="dashicons dashicons-yes-alt"></span>
																<?php echo esc_html( $wt_ciew_feature ); ?>
															</li>
														<?php endforeach; ?>
													</ul>
													<?php if ( count( $wt_ciew_plugin['features'] ) > 3 ) : ?>
														<div class="wt-ciew-os-show-more-less">
															<a href="#" class="wt-ciew-os-show-more"><?php esc_html_e( 'Show More', 'comments-import-export-woocommerce' ); ?></a>
															<a href="#" class="wt-ciew-os-show-less"><?php esc_html_e( 'Show Less', 'comments-import-export-woocommerce' ); ?></a>
														</div>
													<?php endif; ?>
													<?php
													$wt_ciew_plugin_file      = ! empty( $wt_ciew_plugin['plugin_file'] ) ? $wt_ciew_plugin['plugin_file'] : '';
													$wt_ciew_plugin_installed = $wt_ciew_plugin_file && file_exists( WP_PLUGIN_DIR . '/' . $wt_ciew_plugin_file );
													if ( $wt_ciew_plugin_installed && current_user_can( 'activate_plugins' ) ) :
														$wt_ciew_activate_url = wp_nonce_url(
															self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $wt_ciew_plugin_file ) ),
															'activate-plugin_' . $wt_ciew_plugin_file
														);
														?>
														<a href="<?php echo esc_url( $wt_ciew_activate_url ); ?>"
															class="wt-ciew-os-btn-premium">
															<?php esc_html_e( 'Activate', 'comments-import-export-woocommerce' ); ?>
														</a>
													<?php else : ?>
														<a href="<?php echo esc_url( $wt_ciew_plugin['url'] ); ?>"
															target="_blank"
															rel="noopener noreferrer"
															class="wt-ciew-os-btn-premium">
															<span class="dashicons dashicons-star-filled"></span>
															<?php esc_html_e( 'Get premium', 'comments-import-export-woocommerce' ); ?>
														</a>
													<?php endif; ?>
												</div>
												<?php if ( $wt_ciew_with_image ) : ?>
													<div class="wt-ciew-os-card-image-side">
														<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
														<img src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_plugin['image_src'] ); ?>"
															alt="">
													</div>
												<?php endif; ?>
											</div>

										<?php endif; ?>

									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>

						<?php /* -- Bundle section (renders BEFORE the standalone, per Figma order) -- */ ?>
						<?php
						if ( ! empty( $wt_ciew_cat['bundle'] ) ) :
							$wt_ciew_bundle    = $wt_ciew_cat['bundle'];
							$wt_ciew_tag_color = ! empty( $wt_ciew_bundle['tag_color'] ) ? $wt_ciew_bundle['tag_color'] : 'green';
							?>
							<div class="wt-ciew-os-bundle">
								<div class="wt-ciew-os-bundle-content">
									<span class="wt-ciew-os-bundle-tag wt-ciew-os-bundle-tag--<?php echo esc_attr( $wt_ciew_tag_color ); ?>">
										<?php if ( ! empty( $wt_ciew_bundle['tag_emoji'] ) ) : ?>
											<span class="wt-ciew-os-bundle-tag-emoji"><?php echo esc_html( $wt_ciew_bundle['tag_emoji'] ); ?></span>
										<?php endif; ?>
										<?php echo esc_html( $wt_ciew_bundle['tag'] ); ?>
									</span>
									<div class="wt-ciew-os-bundle-title">
										<a href="<?php echo esc_url( $wt_ciew_bundle['url'] ); ?>"
											target="_blank"
											rel="noopener noreferrer">
											<?php echo esc_html( $wt_ciew_bundle['title'] ); ?>
										</a>
										<span class="dashicons dashicons-external"></span>
									</div>
									<p class="wt-ciew-os-bundle-desc"><?php echo esc_html( $wt_ciew_bundle['desc'] ); ?></p>
									<div class="wt-ciew-os-bundle-pills">
										<?php foreach ( $wt_ciew_bundle['pills'] as $wt_ciew_pill ) : ?>
											<span class="wt-ciew-os-bundle-pill">
												<span class="dashicons dashicons-yes-alt"></span>
												<?php echo esc_html( $wt_ciew_pill ); ?>
											</span>
										<?php endforeach; ?>
									</div>
									<p class="wt-ciew-os-bundle-pricing">
										<?php
										printf(
											wp_kses(
												/* translators: 1: strikethrough original price, 2: bold sale price, 3: green savings text */
												__( 'Total: <s>%1$s</s> <strong>%2$s</strong> <span class="wt-ciew-os-savings">(%3$s)</span>', 'comments-import-export-woocommerce' ),
												array(
													's'    => array(),
													'strong' => array(),
													'span' => array( 'class' => array() ),
												)
											),
											esc_html( $wt_ciew_bundle['price_orig'] ),
											esc_html( $wt_ciew_bundle['price_sale'] ),
											esc_html( $wt_ciew_bundle['savings'] )
										);
										?>
									</p>
									<a href="<?php echo esc_url( $wt_ciew_bundle['url'] ); ?>"
										target="_blank"
										rel="noopener noreferrer"
										class="wt-ciew-os-btn-bundle">
										<?php esc_html_e( 'View Bundle', 'comments-import-export-woocommerce' ); ?>
										<span class="dashicons dashicons-external"></span>
									</a>
								</div>
								<?php if ( ! empty( $wt_ciew_bundle['illustration'] ) ) : ?>
									<div class="wt-ciew-os-bundle-illustration">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_bundle['illustration'] ); ?>"
											alt="<?php echo esc_attr( $wt_ciew_bundle['title'] ); ?>">
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php /* -- Standalone card (e.g. EMA App) — renders AFTER the bundle, per Figma order -- */ ?>
						<?php
						if ( ! empty( $wt_ciew_cat['standalone'] ) ) :
							$wt_ciew_solo = $wt_ciew_cat['standalone'];

							/*
							 * Tri-state install/active check:
							 *   active         → hide banner
							 *   installed only → show "Activate" button (nonce-protected activate URL)
							 *   not installed  → show default "Try Now" button
							 *
							 * is_plugin_active() is guaranteed available here — required at the top of the file.
							 */
							$wt_ciew_solo_plugin_file  = isset( $wt_ciew_solo['plugin_file'] ) ? $wt_ciew_solo['plugin_file'] : '';
							$wt_ciew_solo_is_active    = $wt_ciew_solo_plugin_file && is_plugin_active( $wt_ciew_solo_plugin_file );
							$wt_ciew_solo_is_installed = $wt_ciew_solo_plugin_file && file_exists( WP_PLUGIN_DIR . '/' . $wt_ciew_solo_plugin_file );

							if ( ! $wt_ciew_solo_is_active ) :
								?>
							<div class="wt-ciew-os-standalone">
								<div class="wt-ciew-os-standalone-content">
									<div class="wt-ciew-os-standalone-header">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img class="wt-ciew-os-standalone-icon"
											src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_solo['icon'] ); ?>"
											alt="<?php echo esc_attr( $wt_ciew_solo['name'] ); ?>">
										<h3 class="wt-ciew-os-standalone-name"><?php echo esc_html( $wt_ciew_solo['name'] ); ?></h3>
									</div>
									<p class="wt-ciew-os-standalone-desc"><?php echo esc_html( $wt_ciew_solo['desc'] ); ?></p>
									<?php if ( $wt_ciew_solo_is_installed && current_user_can( 'activate_plugins' ) ) : ?>
										<?php
										$wt_ciew_solo_activate_url = wp_nonce_url(
											self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $wt_ciew_solo_plugin_file ) ),
											'activate-plugin_' . $wt_ciew_solo_plugin_file
										);
										?>
										<a href="<?php echo esc_url( $wt_ciew_solo_activate_url ); ?>"
											class="wt-ciew-os-btn-premium wt-ciew-os-btn-premium--block">
											<?php esc_html_e( 'Activate', 'comments-import-export-woocommerce' ); ?>
										</a>
									<?php else : ?>
										<a href="<?php echo esc_url( $wt_ciew_solo['url'] ); ?>"
											target="_blank"
											rel="noopener noreferrer"
											class="wt-ciew-os-btn-premium wt-ciew-os-btn-premium--block">
											<?php esc_html_e( 'Try Now', 'comments-import-export-woocommerce' ); ?>
										</a>
									<?php endif; ?>
								</div>
								<?php if ( ! empty( $wt_ciew_solo['screenshot'] ) ) : ?>
									<div class="wt-ciew-os-standalone-screenshot">
										<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>
										<img src="<?php echo esc_url( $wt_ciew_img_base . '/' . $wt_ciew_solo['screenshot'] ); ?>"
											alt="<?php echo esc_attr( $wt_ciew_solo['name'] ); ?>">
									</div>
								<?php endif; ?>
							</div>
								<?php
							endif;
						endif;
						?>

					</div>
				<?php endforeach; ?>

			</div>
		</div>
	</div>
</div>
