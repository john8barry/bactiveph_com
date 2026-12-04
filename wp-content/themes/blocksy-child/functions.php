<?php
/**
 * Blocksy Child Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Blocksy Child
 */

/**
 * Enqueue scripts and styles.
 */
function blocksy_child_enqueue_styles() {
	// Enqueue parent style
	wp_enqueue_style(
		'blocksy-parent-style',
		get_template_directory_uri() . '/style.css'
	);
	
	// Enqueue child custom CSS
	wp_enqueue_style(
		'blocksy-child-custom',
		get_stylesheet_directory_uri() . '/assets/css/custom.css',
		array('blocksy-parent-style'),
		filemtime(get_stylesheet_directory() . '/assets/css/custom.css')
	);

	// Enqueue fonts
	wp_enqueue_style(
		'bactive-inter-font',
		get_stylesheet_directory_uri() . '/assets/css/inter-fonts.css'
	);
	wp_enqueue_style(
		'bactive-fraunces-font',
		get_stylesheet_directory_uri() . '/assets/css/fraunces-fonts.css'
	);

	// Enqueue child custom JS
	wp_enqueue_script(
		'blocksy-child-custom-js',
		get_stylesheet_directory_uri() . '/assets/js/custom.js',
		array(),
		filemtime(get_stylesheet_directory() . '/assets/js/custom.js'),
		true
	);

	if ( is_product() ) {
		wp_enqueue_script(
			'bactive-size-guide',
			get_stylesheet_directory_uri() . '/assets/js/size-guide.js',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/js/size-guide.js' ),
			true
		);
	}

	if ( is_product() || is_page( 'size-guide' ) ) {
		wp_enqueue_style(
			'bactive-size-guide',
			get_stylesheet_directory_uri() . '/assets/css/size-guide.css',
			array( 'blocksy-child-custom' ),
			filemtime( get_stylesheet_directory() . '/assets/css/size-guide.css' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'blocksy_child_enqueue_styles' );

/** Load the logo-aligned display face after the existing theme styles. */
function bactive_enqueue_brand_typography() {
    $relative = '/assets/css/brand-typography.css';
    $path = get_stylesheet_directory() . $relative;
    if ( ! is_readable( $path ) ) {
        return;
    }
    wp_enqueue_style(
        'bactive-brand-typography',
        get_stylesheet_directory_uri() . $relative,
        array( 'blocksy-child-custom', 'bactive-inter-font' ),
        filemtime( $path )
    );
}
add_action( 'wp_enqueue_scripts', 'bactive_enqueue_brand_typography', 30 );


/**
 * Phase 4: Custom Product Tabs
 */
add_filter( 'woocommerce_product_tabs', 'bactive_custom_product_tabs', 98 );
function bactive_custom_product_tabs( $tabs ) {
	// Rename Description Tab
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title'] = __( 'Description', 'bactive' );
	}

	// Add Features & Fit Tab
	$tabs['features_fit'] = array(
		'title' 	=> __( 'Features & Fit', 'bactive' ),
		'priority' 	=> 20,
		'callback' 	=> 'bactive_features_fit_tab_content'
	);

	// Add Shipping & Returns Tab
	$tabs['shipping_returns'] = array(
		'title' 	=> __( 'Shipping & Returns', 'bactive' ),
		'priority' 	=> 30,
		'callback' 	=> 'bactive_shipping_returns_tab_content'
	);

	// Add Fabric & Care Tab
	$tabs['fabric_care'] = array(
		'title' 	=> __( 'Fabric & Care', 'bactive' ),
		'priority' 	=> 40,
		'callback' 	=> 'bactive_fabric_care_tab_content'
	);

	// Remove standard Reviews/Additional Info for now to keep it clean (optional based on preference, keeping reviews is fine, removing additional info)
	unset( $tabs['additional_information'] );

	return $tabs;
}

function bactive_features_fit_tab_content() {
	global $post;
	echo '<h2>Features & Fit</h2>';
	echo apply_filters( 'the_excerpt', $post->post_excerpt );
}

function bactive_complimentary_shipping_minimum() {
	return 5000;
}

function bactive_is_domestic_shipping_destination() {
	$woocommerce = function_exists( 'WC' ) ? WC() : null;
	$country = '';

	if ( $woocommerce && $woocommerce->customer ) {
		$country = $woocommerce->customer->get_shipping_country();
		if ( ! $country ) {
			$country = $woocommerce->customer->get_billing_country();
		}
	}

	if ( ! $country && function_exists( 'wc_get_base_location' ) ) {
		$base_location = wc_get_base_location();
		$country = isset( $base_location['country'] ) ? $base_location['country'] : '';
	}

	return 'PH' === strtoupper( (string) $country );
}

function bactive_complimentary_shipping_cart_total( $cart ) {
	$total = $cart->get_displayed_subtotal() - $cart->get_discount_total();
	if ( $cart->display_prices_including_tax() ) {
		$total -= $cart->get_discount_tax();
	}

	return round( $total, wc_get_price_decimals() );
}

add_filter( 'woocommerce_package_rates', 'bactive_restrict_complimentary_shipping_rates', 100, 2 );
function bactive_restrict_complimentary_shipping_rates( $rates, $package ) {
	$country = strtoupper( (string) ( $package['destination']['country'] ?? '' ) );
	if ( 'PH' === $country ) {
		return $rates;
	}

	foreach ( $rates as $rate_id => $rate ) {
		$method_id = method_exists( $rate, 'get_method_id' ) ? $rate->get_method_id() : ( $rate->method_id ?? '' );
		if ( 'free_shipping' === $method_id ) {
			unset( $rates[ $rate_id ] );
		}
	}

	return $rates;
}

function bactive_shipping_returns_tab_content() {
	echo '<h2>Shipping & Returns</h2>';
	echo '<p><strong>Shipping</strong><br>We ship nationwide across the Philippines via J&T Express and LBC Express. Complimentary shipping is available on Philippine orders of ₱5,000 or more. It does not apply to international destinations.</p>';
	echo '<p><strong>Returns & Exchanges</strong><br>We want you in the right size. If your fit isn\'t perfect, we accept size exchanges within 7 days of delivery for unworn items with tags attached and original packaging.</p>';
}

function bactive_fabric_care_tab_content() {
	echo '<h2>Fabric & Care</h2>';
	echo '<p><strong>CourtSoft™</strong><br>Our signature four-way-stretch knit: buttery-soft, squat-proof, sweat-wicking and built to hold its shape.</p>';
	echo '<p><strong>BreezeKnit™</strong><br>Lightweight and breathable for hot-court days. It moves air, moves sweat, and keeps you cool.</p>';
	echo '<p><strong>Care basics</strong><br>Gentle hand wash only. Wash in cold water with like colours, then hang to dry. Do not machine wash, tumble dry, use fabric softener, bleach, or iron.</p>';
}

/**
 * Phase 4: Size Guide Modal Link
 */
add_action( 'woocommerce_single_product_summary', 'bactive_size_guide_link', 25 );
function bactive_size_guide_link() {
	$url = home_url( '/size-guide/' );
	$chart = bactive_get_product_size_chart();
	$url .= $chart ? '?chart=' . $chart . '#' . $chart . '-size-chart' : '#sizing-help';
	echo '<a href="' . esc_url( $url ) . '" class="bactive-size-guide-link" aria-haspopup="dialog" aria-controls="bactive-size-modal">Size Guide</a>';
}

/**
 * Owner-supplied originals and their exact product identities.
 * Measurements and labels are transcribed as supplied, without size conversions.
 */
function bactive_get_size_charts() {
	static $charts = array(
		'court-skort' => array(
			'product_slugs' => array( 'the-court-skort' ),
			'name' => 'Court Skort',
			'image' => 'court-skort-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Court Skort size chart with arrows showing waist, inner hip, skirt length and inner shorts length.',
			'description' => 'Court Skort measurements in centimeters (cm). Sizes, in order: 4, 6, 8, 10, 12, 14. Length: 35, 36, 37, 38, 39, 40. Waist: 64, 68, 72, 76, 80, 84. Inner Hip: 72, 76, 80, 84, 88, 92. Inner Leg Opening: 40, 42, 44, 46, 48, 50. Inner Length: 8.5, 8.8, 9.1, 9.4, 9.7, 10.0. How to measure: Length: Measure from the top of the waistband to the hem. Waist: Measure around the narrowest part of your waist. Inner Hip: Measure around the fullest part of your hips (below the waistband). Inner Leg Opening: Measure across the leg opening of the built-in shorts. Inner Length: Measure the length of the inner shorts (from crotch to hem). Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'strappy-bra' => array(
			'product_slugs' => array( 'the-strappy-bra' ),
			'name' => 'Strappy Bra',
			'image' => 'strappy-bra-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Strappy Bra size chart with arrows showing upper bust, under bust and waist, plus the criss cross straps.',
			'description' => 'Strappy Bra measurements in centimeters (cm). Each size lists Upper Bust, Under Bust and Waist, in that order. S: 84, 69, 63. M: 91, 76, 79. L: 93, 81, 84. XL: 103, 89, 95. How to measure: Upper Bust: Measure around the fullest part of your bust, keeping the tape level. Under Bust: Measure around the ribcage directly under your bust, keeping the tape level. Waist: Measure around the narrowest part of your waist. Design details: Scoop neckline, criss cross straps and supportive wide band. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'bubble-dress' => array(
			'product_slugs' => array( 'bubble-dress' ),
			'name' => 'Bubble Dress',
			'image' => 'bubble-dress-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Bubble Dress size chart with arrows showing coat length, bust, waist, hip and the inner shorts leg opening.',
			'description' => 'Bubble Dress measurements in centimeters (cm). Each size lists Coat Length, Bust, Waist, Hip and Slack Bottom, in that order. S: 74, 68, 56, 80, 41. M: 76, 72, 60, 84, 43. L: 78, 76, 64, 88, 45. XL: 80, 80, 68, 92, 47. XXL: 84, 84, 72, 98, 49. How to measure: Coat Length: Total length from top of shoulder to bottom hem of outer skirt. Bust: Measure around the fullest part of your bust. Waist: Measure around the narrowest part of your waist. Hip: Measure around the fullest part of your hips. Slack Bottom: This is the flat half-width of the leg opening of the built-in inner shorts. Double to get full thigh opening circumference. This dimension tells how loose/tight the inner shorts fit around your thighs. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'match-dress' => array(
			'product_slugs' => array( 'the-match-dress' ),
			'name' => 'Match Dress',
			'image' => 'match-dress-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Match Dress size chart with arrows showing coat length, bust, waist and hip, plus the back cutout and striped waist band.',
			'description' => 'Match Dress measurements in centimeters (cm). Each size lists Coat Length, Bust, Waist and Hip, in that order. S: 77, 74, 60, 84. M: 79, 78, 64, 88. L: 81, 82, 68, 92. XL: 83, 86, 72, 96. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Waist: Measure around the narrowest part of your waist. Hip: Measure around the fullest part of your hips. Coat Length: Total length from top of shoulder to bottom hem of outer skirt. Design details: Clean front design, back cutout detail and signature waist band. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'serve-dress' => array(
			'product_slugs' => array( 'the-serve-dress' ),
			'name' => 'Serve Dress',
			'image' => 'serve-dress-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Serve Dress size chart with arrows showing bust, shoulder-to-hem length and hem circumference on a pleated racerback dress.',
			'description' => 'Serve Dress measurements in centimeters (cm). Sizes, in order: 4, 6, 8, 10, 12. Length: 71, 73, 75, 77, 79. Bust: 72, 76, 80, 84, 88. Hem Circumference: 70, 74, 78, 82, 86. Measurement guide: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the top of the shoulder to the hem. Hem Circumference: Measure around the bottom hem opening of the dress. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'elite-dress' => array(
			'product_slugs' => array( 'the-eyelet-dress' ),
			'name' => 'Elite Dress',
			'image' => 'elite-dress-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Elite Dress size chart with arrows showing bust, waist, hip, coat length and the built-in shorts leg opening on a blue lace dress.',
			'description' => 'Elite Dress measurements in centimeters (cm). Each size lists Bust, Waist, Hip, Coat Length and Slack Bottom, in that order. S: 78–84, 62–68, 86–92, 78, 24. M: 84–90, 68–74, 92–98, 79, 25. L: 90–96, 74–80, 98–104, 80, 26. XL: 96–102, 80–86, 104–110, 81, 27. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Waist: Measure around the narrowest part of your waist. Hip: Measure around the fullest part of your hips. Coat Length: Total length from top of shoulder to bottom hem of outer skirt. Slack Bottom: This is the flat half-width of the leg opening of the built-in inner shorts. Double to get full thigh opening circumference. This dimension tells how loose/tight the inner shorts fit around your thighs. Measurements may vary slightly (±1–2 cm) due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'courtline-dress' => array(
			'product_slugs' => array( 'the-ace-dress' ),
			'name' => 'Courtline Dress',
			'image' => 'courtline-dress-illustrated-20260919.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Courtline Dress size chart with waist, hip, pants length and thigh measurements, plus bust measuring arrows and a back cutout.',
			'description' => 'Courtline Dress measurements in centimeters (cm). Each size lists Waist, Hip, Pants Length and Thigh, in that order. S: 63, 90, 86, 70.5. M: 67, 94, 88, 72.5. L: 71, 98, 90, 74.5. XL: 75, 102, 92, 76.5. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Waist: Measure around the narrowest part of your waist. Hip: Measure around the fullest part of your hips. Pants Length: Total length from top of shoulder to bottom hem of outer skirt. Thigh: Measure around the fullest part of your thigh. Design details: Clean front design, back cutout detail and signature waist band. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'mens-polo-tee' => array(
			'product_slugs' => array( 'every-active-polo' ),
			'name' => 'Men’s Polo',
			'image' => 'mens-polo-tee-illustrated-20261002.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Men’s Polo / Tee size chart with arrows showing bust, shoulder width, sleeve length and cuff measurements.',
			'description' => 'Men’s Polo / Tee measurements in centimeters (cm). Each size lists Bust, Shoulder Width, Sleeve Length and Cuff, in that order. S: 98, 43, 20.5, 34. M: 102, 44.5, 23, 35.3. L: 106, 46, 23.5, 36.6. XL: 110, 47.5, 25, 37.9. XXL: 114, 49, 26.5, 39.2. How to measure: Shoulder Width: Measure from one shoulder seam to the other. Bust: Measure around the fullest part of your chest. Sleeve Length: Measure from the shoulder seam to the end of the sleeve. Cuff: Measure around the sleeve opening. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit. Design details: Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
		),
		'mens-tee' => array(
			'product_slugs' => array( 'everyday-active-tee' ),
			'name' => 'Men’s T-Shirt',
			'image' => 'mens-tee-illustrated-20261107.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Men’s T-Shirt size chart with front and back views showing length, bust, hem width and sleeve length.',
			'description' => 'Men’s T-Shirt measurements in centimeters (cm). Each size lists Length, Bust, Hem Width and Sleeve Length, in that order. S: 68, 96, 96, 22.5. M: 70, 102, 102, 23.5. L: 72, 108, 108, 24.5. XL: 74, 114, 114, 25.5. XXL: 76, 120, 120, 26.5. How to measure: Length: Measure from the highest point of the shoulder to the bottom hem. Bust: Measure around the fullest part of your chest. Hem Width: Measure around the bottom hem of the shirt. Sleeve Length: Measure from the shoulder seam to the end of the sleeve. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit. Design details: Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
		),
		'mens-shorts' => array(
			'product_slugs' => array( 'essential-workout-shorts' ),
			'name' => 'Essential Workout Shorts',
			'image' => 'mens-shorts-illustrated-20261107.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Men’s Shorts size chart with front and back views showing length, waist, hip and leg opening.',
			'description' => 'Men’s Shorts measurements in centimeters (cm). Each size lists Length, Waist, Hip and Leg Opening, in that order. S: 42.5, 72, 100, 61.2. M: 43.5, 76, 104, 63.2. L: 44.5, 80, 108, 65.2. XL: 45.5, 84, 112, 67.2. XXL: 46.5, 88, 116, 69.2. How to measure: Waist: Measure around the narrowest part of your waist (usually where you bend side to side). Hip: Measure around the fullest part of your hips. Length: Measure from the top of the waistband to the bottom hem. Leg Opening: Measure across the leg opening (one side, laid flat). Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit. Design details: Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
		),
		'go-anywhere-shorts' => array(
			'product_slugs' => array( 'go-anywhere-performance-shorts' ),
			'name' => 'Go-Anywhere Performance Shorts',
			'image' => 'go-anywhere-shorts-illustrated-20261107.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Men’s Shorts size chart with front and back views showing length, waist, hip and leg opening.',
			'description' => 'Men’s Shorts measurements in centimeters (cm). Each size lists Length, Waist, Hip and Leg Opening, in that order. S: 46, 72, 100, 58. M: 47, 76, 104, 60. L: 48, 80, 108, 62. XL: 49, 84, 112, 64. XXL: 50, 88, 116, 66. How to measure: Waist: Measure around the narrowest part of your waist (usually where you bend side to side). Hip: Measure around the fullest part of your hips. Length: Measure from the top of the waistband to the bottom hem. Leg Opening: Measure across the leg opening (one side, laid flat). Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit. Design details: Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
		),
		'banded-waist-zip-polo' => array(
			'product_slugs' => array( 'banded-waist-zip-polo' ),
			'name' => 'Banded Waist Zip Polo',
			'image' => 'banded-waist-zip-polo-illustrated-20261107.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'Banded Waist Zip Polo size chart showing where to measure the polo.',
			'description' => 'Banded Waist Zip Polo measurements in centimeters (cm). Each size lists Length, Neck Width and Bust, in that order. S: 48.5, 18, 88. M: 50, 18, 92. L: 51.5, 19, 96. XL: 53, 19, 102. 2XL: 54.5, 20, 108. 3XL: 56, 20, 114. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Neck Width: Measure across the neckline from seam to seam. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'clubhouse-zip-polo' => array(
			'product_slugs' => array( 'clubhouse-zip-polo' ),
			'name' => 'The Clubhouse Zip Polo',
			'image' => 'clubhouse-zip-polo-illustrated-20261107.jpg',
			'width' => 853,
			'height' => 1280,
			'alt' => 'The Clubhouse Zip Polo size chart showing where to measure the polo.',
			'description' => 'The Clubhouse Zip Polo measurements in centimeters (cm). Each size lists Length, Bust, Waist, Sleeve Length and Shoulder Width, in that order. S: 54, 86, 72, 23.4, 38. M: 56, 90, 76, 24, 39. L: 58, 94, 80, 24.6, 40. XL: 60, 100, 84, 25.2, 41.5. 2XL: 61, 106, 88, 25.8, 43. 3XL: 62, 112, 92, 26.4, 44.5. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder Width: Measure across the back from shoulder seam to shoulder seam. Sleeve Length: Measure from the shoulder seam down to the end of the sleeve. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'clubline-polo' => array(
			'product_slugs' => array( 'the-clubline-polo' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Clubline Polo',
			'image' => 'clubline-polo-illustrated-20261116.jpg',
			'alt' => 'Clubline Polo size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'Clubline Polo measurements in centimeters (cm). Each size lists Length, Shoulder Width, Bust and Waist, in that order. S: 58, 35, 82, 74. M: 60, 36, 86, 78. L: 62, 37, 90, 82. XL: 64, 38.5, 96, 88. 2XL: 65, 40, 108, 94. 3XL: 66, 41.5, 108, 100. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder Width: Measure across the back from shoulder seam to shoulder seam. Sleeve Length: Measure from the shoulder seam down to the end of the sleeve. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'gym-essential-tank' => array(
			'product_slugs' => array( 'the-gym-essential-tank' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Gym Essential Tank',
			'image' => 'gym-essential-tank-illustrated-20261116.jpg',
			'alt' => 'Gym Essential Tank size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'Gym Essential Tank measurements in centimeters (cm). Each size lists Length, Bust and Hem, in that order. S/6: 56.5, 81, 86. M/8: 58, 85, 90. L/10: 59.5, 89, 94. XL/12: 61, 93, 98. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Hem: Measure around the bottom opening of the top. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'coreflex-sports-bra' => array(
			'product_slugs' => array( 'the-coreflex-sports-bra' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'CoreFlex Sports Bra',
			'image' => 'coreflex-sports-bra-illustrated-20261116.jpg',
			'alt' => 'CoreFlex Sports Bra size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'CoreFlex Sports Bra measurements in centimeters (cm). Each size lists Length, Bust and Hem Circumference, in that order. 4: 34.5, 71, 61. 6: 35.5, 75, 65. 8: 36.5, 79, 69. 10: 37.5, 83, 73. 12: 38.5, 87, 77. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Hem: Measure around the bottom opening of the top. Length: Measure from the highest point of the shoulder down to the hem. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'warm-up-jacket' => array(
			'product_slugs' => array( 'the-warm-up-jacket' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Warm-Up Jacket',
			'image' => 'warm-up-jacket-illustrated-20261116.jpg',
			'alt' => 'Warm-Up Jacket size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'Warm-Up Jacket measurements in centimeters (cm). Each size lists Bust, Length, Shoulder and Sleeve Length, in that order. S: 37, 54.5, 32.5, 61. M: 39, 56, 34.5, 62. L: 41, 57.5, 36.5, 63. XL: 43, 59, 38.5, 64. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder: Measure across the widest part of the shoulders. Sleeve Length: Measure from the shoulder seam down to the end of the sleeve. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'all-size-pleated-skort' => array(
			'product_slugs' => array( 'all-size-pleated-skort' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'All-Size Pleated Skort',
			'image' => 'all-size-pleated-skort-illustrated-20261116.jpg',
			'alt' => 'All-Size Pleated Skort size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'All-Size Pleated Skort measurements in centimeters (cm). Each size lists Length, Waist, Inner Hip, Inner Leg Opening and Inner Length, in that order. L: 37, 72, 80, 44, 9.1. XL: 38, 76, 84, 46, 9.4. 2XL: 39, 80, 88, 48, 9.7. 3XL: 40, 84, 92, 50, 10.0. How to measure: Length: Measure from the top of the waistband to the hem. Waist: Measure around the narrowest part of your waist. Inner Hip: Measure around the fullest part of your hips (below the waistband). Inner Leg Opening: Measure across the leg opening of the built-in shorts. Inner Length: Measure the length of the inner shorts (from crotch to hem). Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'match-polo' => array(
			'product_slugs' => array( 'the-match-polo' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Match Polo',
			'image' => 'match-polo-illustrated-20261116.jpg',
			'alt' => 'Match Polo size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'Match Polo measurements in centimeters (cm). Each size lists Bust, Shoulder and Length, in that order. S: 82, 36, 48. M: 86, 37.5, 49.5. L: 90, 39, 51. XL: 94, 40.5, 52.5. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Shoulder: Measure across the back from shoulder seam to shoulder seam. Length: Measure from the highest point of the shoulder down to the hem. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'everyday-tee' => array(
			'product_slugs' => array( 'the-everyday-tee' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Everyday Tee',
			'image' => 'everyday-tee-illustrated-20261116.jpg',
			'alt' => 'Everyday Tee size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'Everyday Tee measurements in centimeters (cm). Each size lists Length, Bust and Shoulder, in that order. S: 55, 74, 32.5. M: 56, 78, 33.7. L: 57, 82, 34.9. XL: 58, 86, 36.1. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder: Measure across the back from shoulder seam to shoulder seam. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'swing-skort' => array(
			'product_slugs' => array( 'the-swing-skort' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Swing Skort',
			'image' => 'swing-skort-illustrated-20261116.jpg',
			'alt' => 'Swing Skort size chart with labeled measurements and illustrated measuring instructions.',
			'description' => 'Swing Skort measurements in centimeters (cm). Each size lists Length, Waist, Inner Hip, Inner Leg Opening and Inner Length, in that order. S: 35, 64, 72, 40, 8.5. M: 36, 68, 76, 42, 8.8. L: 37, 72, 80, 44, 9.1. XL: 38, 76, 84, 46, 9.4. 2XL: 39, 80, 88, 48, 9.7. How to measure: Length: Measure from the top of the waistband to the hem. Waist: Measure around the narrowest part of your waist. Inner Hip: Measure around the fullest part of your hips (below the waistband). Inner Leg Opening: Measure across the leg opening of the built-in shorts. Inner Length: Measure the length of the inner shorts (from crotch to hem). Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
			'note' => 'This chart uses letter sizes. The size selector uses numbers.',
		),
		'flow-skort' => array(
			'product_slugs' => array( 'the-flow-skort' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Flow Skort',
			'image' => 'flow-skort-illustrated-20261203.jpg',
			'alt' => 'Flow Skort size chart with illustrated measuring instructions.',
			'description' => 'Flow Skort measurements in centimeters (cm). Each size lists Length, Waist and Hip, in that order. S: 33, 62, 72. M: 34, 66, 78. L: 35, 70, 84. XL: 36, 74, 90. How to measure: Length: Measure from the top of the waistband to the hem. Waist: Measure around the narrowest part of your waist. Hip: Measure around the fullest part of your hips. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'mesh-flow-skort' => array(
			'product_slugs' => array( 'the-mesh-flow-skort' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Mesh Flow Skort',
			'image' => 'mesh-flow-skort-illustrated-20261203.jpg',
			'alt' => 'Mesh Flow Skort size chart with illustrated measuring instructions.',
			'description' => 'Mesh Flow Skort measurements in centimeters (cm). Each size lists Waist, Hip and Length, in that order. S: 63, 73, 30.5. M: 68, 78, 31.5. L: 73, 83, 32.5. XL: 78, 88, 33.5. How to measure: Waist: Measure around the narrowest part of your waist. Hip: Measure around the fullest part of your hips. Length: Measure from the top of the waistband to the hem. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'mesh-overlay-biker-skort' => array(
			'product_slugs' => array( 'the-mesh-overlay-biker-skort' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Mesh Overlay Biker Skort',
			'image' => 'mesh-overlay-biker-skort-illustrated-20261203.jpg',
			'alt' => 'Mesh Overlay Biker Skort size chart with illustrated measuring instructions.',
			'description' => 'Mesh Overlay Biker Skort measurements in centimeters (cm). Each size lists Waist, Length and Hip, in that order. S: 56, 29, 66. M: 60, 30, 70. L: 64, 31, 74. XL: 68, 32, 78. How to measure: Waist: Measure around the narrowest part of your waist. Length: Measure from the top of the waistband to the hem. Hip: Measure around the fullest part of your hips. Please allow 1–2 cm difference due to manual measurement. If you are between sizes, we recommend sizing up for a more comfortable fit.',
		),
		'cross-back-bra' => array(
			'product_slugs' => array( 'the-cross-back-bra' ),
			'width' => 853,
			'height' => 1280,
			'name' => 'Cross-back Bra',
			'image' => 'cross-back-bra-illustrated-20261203.jpg',
			'alt' => 'Cross-back Bra size chart with illustrated measuring instructions.',
			'description' => 'Cross-back Bra measurements in inches (in). Each size lists Length, Bust and Under Bust, in that order. S: 27, 34.5, 31.5. M: 28, 36.5, 33.5. L: 29, 38.5, 35.5. XL: 30, 40.5, 36.5. How to measure: Bust: Measure around the fullest part of your bust, keeping the tape level. Under Bust: Measure around the bottom opening of the bra. Length: Measure from the highest point of the shoulder down to the hem. Please allow 1–2 cm difference due to fabric stretch and manufacturing. If you are between sizes, we recommend sizing up for a more comfortable fit.',
			'note' => 'This chart lists shoulder-to-hem lengths of 27–30 inches. Please confirm the length with B Active before ordering.',
		),
	);
	return $charts;
}

/**
 * Approved charts belong to exact products, never categories or variations.
 */
function bactive_get_product_size_chart() {
	if ( ! is_product() ) {
		return '';
	}
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	foreach ( bactive_get_size_charts() as $chart => $guide ) {
		if ( in_array( $slug, $guide['product_slugs'], true ) ) {
			return $chart;
		}
	}
	return '';
}

/**
 * Render the canonical size-guide content for both the page and product dialog.
 */
function bactive_get_size_guide_content( $heading_id = '', $chart = '' ) {
	$heading_attribute = $heading_id ? ' id="' . esc_attr( $heading_id ) . '"' : '';
	$charts = bactive_get_size_charts();
	$guide = is_string( $chart ) && isset( $charts[ $chart ] ) ? $charts[ $chart ] : null;

	ob_start();
	?>
	<div class="bactive-size-guide-content">
		<?php if ( $guide ) :
			$image_url = get_stylesheet_directory_uri() . '/assets/images/size-guides/' . $guide['image'];
			$description_id = $chart . '-measurements-description';
		?>
		<h2<?php echo $heading_attribute; ?> class="bactive-size-chart-anchor"><?php echo esc_html( $guide['name'] . ' size chart' ); ?></h2>
		<?php if ( ! empty( $guide['note'] ) ) : ?>
		<p><?php echo esc_html( $guide['note'] ); ?> <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact us to confirm your size.</a></p>
		<?php endif; ?>
		<figure class="bactive-size-illustration">
			<a href="<?php echo esc_url( $image_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( 'Open the ' . $guide['name'] . ' illustrated size guide full size in a new tab' ); ?>" aria-describedby="<?php echo esc_attr( $description_id ); ?>">
				<img src="<?php echo esc_url( $image_url ); ?>" width="<?php echo esc_attr( $guide['width'] ); ?>" height="<?php echo esc_attr( $guide['height'] ); ?>" loading="lazy" alt="<?php echo esc_attr( $guide['alt'] ); ?>">
			</a>
			<figcaption>Tap or click the illustration to open it full size in a new tab.</figcaption>
		</figure>
		<!-- Referenced text alternative, not a second visible chart. -->
		<div id="<?php echo esc_attr( $description_id ); ?>" hidden><?php echo esc_html( $guide['description'] ); ?></div>
		<?php else : ?>
		<h2<?php echo $heading_attribute; ?>>Size guidance</h2>
		<p>Size charts vary by style. <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact us for help choosing your size</a>.</p>
		<?php endif; ?>
	</div>
	<?php

	return ob_get_clean();
}

add_filter( 'the_content', 'bactive_size_guide_page_content' );
function bactive_size_guide_page_content( $content ) {
	if ( is_admin() || ! is_page( 'size-guide' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	// Only exact, scalar chart keys may select a product guide. Never reflect input.
	$chart = isset( $_GET['chart'] ) && is_string( $_GET['chart'] ) ? $_GET['chart'] : '';
	$charts = bactive_get_size_charts();
	if ( isset( $charts[ $chart ] ) ) {
		return bactive_get_size_guide_content( $chart . '-size-chart', $chart );
	}

	ob_start();
	?>
	<section class="bactive-size-guide-content">
		<h2>Choose your product</h2>
		<ul>
			<?php foreach ( $charts as $key => $guide ) : ?>
			<li id="<?php echo esc_attr( $key . '-size-chart' ); ?>" class="bactive-size-chart-anchor"><a href="<?php echo esc_url( home_url( '/size-guide/?chart=' . $key . '#' . $key . '-size-chart' ) ); ?>"><?php echo esc_html( $guide['name'] . ' visual size chart' ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<section id="sizing-help" class="bactive-size-guide-content"><h2>Other styles</h2><p>Size charts vary by style. For other skorts, dresses, tops and styles, <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">contact us for the right size guide</a>.</p></section>
	<?php
	return ob_get_clean();
}

/**
 * Phase 4: Size Guide Modal HTML (Output in footer)
 */
add_action( 'wp_footer', 'bactive_size_guide_modal' );
function bactive_size_guide_modal() {
	if ( ! is_product() ) return;
	?>
	<dialog id="bactive-size-modal" class="bactive-modal" aria-labelledby="bactive-size-modal-title">
		<div class="bactive-modal-inner">
			<button type="button" class="bactive-modal-close" aria-label="Close size guide">&times;</button>
			<?php echo bactive_get_size_guide_content( 'bactive-size-modal-title', bactive_get_product_size_chart() ); ?>
		</div>
	</dialog>
	<?php
}

/**
 * Phase 4: Sticky Add-to-Cart HTML
 */
add_action( 'woocommerce_after_single_product', 'bactive_sticky_add_to_cart' );
function bactive_sticky_add_to_cart() {
	global $product;
	if ( ! $product || ! $product->is_purchasable() ) return;
	?>
	<div id="bactive-sticky-cart" class="bactive-sticky-cart hidden">
		<div class="sticky-cart-inner">
			<div class="sticky-cart-info">
				<strong class="sticky-cart-title"><?php echo esc_html( $product->get_name() ); ?></strong>
				<span class="sticky-cart-price"><?php echo $product->get_price_html(); ?></span>
			</div>
			<div class="sticky-cart-action">
				<button class="button alt" id="sticky-cart-button">Add to Cart</button>
			</div>
		</div>
	</div>
	<?php
}

// BEGIN PHASE 6 SNIPPETS
// Minimal Address Fields
add_filter( 'woocommerce_checkout_fields' , 'bactive_custom_override_checkout_fields' );
function bactive_custom_override_checkout_fields( $fields ) {
    unset($fields['billing']['billing_company']);
    unset($fields['billing']['billing_address_2']);
    return $fields;
}

// COD Fee
add_action( 'woocommerce_cart_calculate_fees', 'bactive_add_cod_fee', 20, 1 );
function bactive_add_cod_fee( $cart ) {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
    $chosen_gateway = WC()->session->get( 'chosen_payment_method' );
    if ( 'cod' === $chosen_gateway && $cart->get_cart_contents_total() <= 2500 ) {
        $fee = 50;
        $cart->add_fee( 'COD Fee', $fee, false, '' );
    }
}
// Force checkout update on payment method change to apply fee
add_action( 'wp_footer', 'bactive_checkout_update_script' );
function bactive_checkout_update_script() {
    if ( is_checkout() && ! is_wc_endpoint_url() ) {
        echo '<script type="text/javascript">
            jQuery(document).ready(function($){
                $(document.body).on("change", "input[name=\"payment_method\"]", function() {
                    $("body").trigger("update_checkout");
                });
            });
        </script>';
    }
}

// Hide COD over 2500
add_filter( 'woocommerce_available_payment_gateways', 'bactive_hide_cod_over_cap' );
function bactive_hide_cod_over_cap( $available_gateways ) {
    if ( is_admin() ) return $available_gateways;
    if ( isset( $available_gateways['cod'] ) && WC()->cart ) {
        if ( WC()->cart->get_cart_contents_total() > 2500 ) {
            unset( $available_gateways['cod'] );
        }
    }
    return $available_gateways;
}

// Reassurance Row
add_action( 'woocommerce_review_order_after_submit', 'bactive_checkout_reassurance', 10 );
function bactive_checkout_reassurance() {
    echo '<div style="text-align:center; font-size:13px; margin-top:20px; color:#2B2A28;">Secure checkout &middot; Cash on Delivery available &middot; 7-day size-exchange guarantee</div>';
}

// Slide-out Cart Drawer Text
add_action( 'woocommerce_widget_shopping_cart_before_buttons', 'bactive_cart_drawer_text', 10 );
function bactive_cart_drawer_text() {
    echo '<div style="text-align:center; font-style:italic; margin-bottom:15px; color:#5E6E54;">Thank you for choosing quality.</div>';
}

// Rename Checkout Button
add_filter( 'woocommerce_order_button_text', 'bactive_custom_button_text' );
function bactive_custom_button_text() {
    return 'Checkout securely';
}

// Complimentary Shipping Progress Bar
add_action( 'woocommerce_widget_shopping_cart_before_buttons', 'bactive_free_shipping_progress_bar', 5 );
function bactive_free_shipping_progress_bar() {
    $woocommerce = function_exists( 'WC' ) ? WC() : null;
    if ( ! $woocommerce || ! $woocommerce->cart || $woocommerce->cart->is_empty() || ! bactive_is_domestic_shipping_destination() ) return;

    $free_shipping_threshold = bactive_complimentary_shipping_minimum();
    $cart_subtotal = bactive_complimentary_shipping_cart_total( $woocommerce->cart );
    
    if ( $cart_subtotal < $free_shipping_threshold ) {
        $amount_left = $free_shipping_threshold - $cart_subtotal;
        echo '<div style="background:#FAF8F4; border:1px solid #E5E5E5; padding:10px; text-align:center; margin-bottom:15px; font-size:13px; color:#2B2A28;">You are just <strong>₱' . number_format($amount_left, 2) . '</strong> away from complimentary shipping!</div>';
    } else {
        echo '<div style="background:#5E6E54; color:#FAF8F4; padding:10px; text-align:center; margin-bottom:15px; font-size:13px;">You have unlocked <strong>complimentary shipping!</strong></div>';
    }
}
// END PHASE 6 SNIPPETS

// Storefront punctuation policy and generated WooCommerce ranges.
require_once __DIR__ . '/inc/storefront-punctuation.php';

// Keep operational SKUs out of customer-facing output.
require_once __DIR__ . '/inc/public-sku-privacy.php';

// Catalogue presentation is controlled by reviewed releases or automatic defaults.
require_once __DIR__ . '/inc/catalogue-settings.php';
require_once __DIR__ . '/inc/catalogue-photo-policy.php';
require_once __DIR__ . '/inc/catalog-visuals.php';
require_once __DIR__ . '/inc/collection-visuals.php';
if ( is_admin() && bactive_catalogue_feature( 'editor' ) ) {
    require_once __DIR__ . '/inc/catalogue-editor.php';
}
