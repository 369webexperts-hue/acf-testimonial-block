<?php
/**
 * Plugin Name:       ACF Testimonial Block
 * Plugin URI:        https://github.com/your-username/acf-testimonial-block
 * Description:       An accessible, lightweight testimonial slider and grid block built with ACF PRO. Vanilla JS, no jQuery, with optional Review schema (JSON-LD).
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Requires Plugins:  advanced-custom-fields-pro
 * Author:            Jorge Jacome
 * Author URI:        https://www.369webexperts.com/
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       acf-testimonial-block
 *
 * @package ACF_Testimonial_Block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Stop direct access.
}

define( 'ATB_VERSION', '1.0.0' );
define( 'ATB_PATH', plugin_dir_path( __FILE__ ) );
define( 'ATB_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register the block from block.json.
 *
 * ACF PRO reads the "acf" key in block.json and handles rendering
 * through blocks/testimonials/render.php.
 */
function atb_register_blocks() {
	if ( ! function_exists( 'acf_register_block_type' ) ) {
		return; // ACF PRO is not active. A notice is shown in the admin.
	}

	register_block_type( ATB_PATH . 'blocks/testimonials' );
}
add_action( 'init', 'atb_register_blocks' );

/**
 * Load the field group from the plugin's own acf-json folder,
 * so the fields work right after activation with no manual setup.
 *
 * @param array $paths Existing ACF JSON load paths.
 * @return array
 */
function atb_acf_json_load_point( $paths ) {
	$paths[] = ATB_PATH . 'acf-json';
	return $paths;
}
add_filter( 'acf/settings/load_json', 'atb_acf_json_load_point' );

/**
 * Show a friendly admin notice if ACF PRO is missing.
 * The repeater field this block uses is an ACF PRO feature.
 */
function atb_missing_acf_notice() {
	if ( function_exists( 'acf_register_block_type' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html__( 'ACF Testimonial Block needs Advanced Custom Fields PRO (6.0 or newer) to be installed and active.', 'acf-testimonial-block' )
	);
}
add_action( 'admin_notices', 'atb_missing_acf_notice' );

/**
 * Helper: get initials from a name, used when a testimonial has no photo.
 *
 * @param string $name Full name.
 * @return string Up to two uppercase initials.
 */
function atb_get_initials( $name ) {
	$parts    = preg_split( '/\s+/', trim( (string) $name ) );
	$initials = '';

	foreach ( array_slice( array_filter( $parts ), 0, 2 ) as $part ) {
		$initials .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
	}

	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $initials ) : strtoupper( $initials );
}

/**
 * Helper: print the star rating markup.
 *
 * Stars are decorative (aria-hidden). Screen readers hear the
 * visually hidden text instead, e.g. "Rated 5 out of 5".
 *
 * @param int $rating Rating from 1 to 5.
 */
function atb_render_stars( $rating ) {
	$rating = max( 0, min( 5, (int) $rating ) );

	if ( ! $rating ) {
		return;
	}

	$star = '<svg viewBox="0 0 20 20" width="18" height="18" focusable="false"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.5 7.7l5.9-.9z"/></svg>';

	echo '<div class="atb-rating">';
	echo '<span class="atb-rating__stars" aria-hidden="true">';
	for ( $i = 1; $i <= 5; $i++ ) {
		printf( '<span class="atb-star%s">%s</span>', $i <= $rating ? ' is-filled' : '', $star ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}
	echo '</span>';
	printf(
		'<span class="atb-sr-only">%s</span>',
		/* translators: %d: star rating from 1 to 5. */
		esc_html( sprintf( __( 'Rated %d out of 5', 'acf-testimonial-block' ), $rating ) )
	);
	echo '</div>';
}

/**
 * Helper: build Review + AggregateRating JSON-LD for a set of testimonials.
 *
 * @param array  $testimonials Rows from the repeater field.
 * @param string $item_name    Name of the business being reviewed.
 * @param string $item_type    Schema.org type, e.g. LocalBusiness.
 * @return array|null Schema array, or null if there is nothing to output.
 */
function atb_build_schema( $testimonials, $item_name, $item_type ) {
	$allowed_types = array( 'LocalBusiness', 'Organization', 'Product', 'Service' );
	$item_type     = in_array( $item_type, $allowed_types, true ) ? $item_type : 'LocalBusiness';
	$reviews       = array();
	$ratings       = array();

	foreach ( $testimonials as $row ) {
		if ( empty( $row['quote'] ) || empty( $row['name'] ) ) {
			continue;
		}

		$review = array(
			'@type'      => 'Review',
			'author'     => array(
				'@type' => 'Person',
				'name'  => wp_strip_all_tags( $row['name'] ),
			),
			'reviewBody' => wp_strip_all_tags( $row['quote'] ),
		);

		$rating = isset( $row['rating'] ) ? (int) $row['rating'] : 0;
		if ( $rating >= 1 && $rating <= 5 ) {
			$review['reviewRating'] = array(
				'@type'       => 'Rating',
				'ratingValue' => $rating,
				'bestRating'  => 5,
				'worstRating' => 1,
			);
			$ratings[] = $rating;
		}

		$reviews[] = $review;
	}

	if ( empty( $reviews ) ) {
		return null;
	}

	$schema = array(
		'@context' => 'https://schema.org',
		'@type'    => $item_type,
		'name'     => $item_name ? $item_name : get_bloginfo( 'name' ),
		'review'   => $reviews,
	);

	if ( 'LocalBusiness' === $item_type || 'Organization' === $item_type ) {
		$schema['url'] = home_url( '/' );
	}

	if ( $ratings ) {
		$schema['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => round( array_sum( $ratings ) / count( $ratings ), 1 ),
			'reviewCount' => count( $ratings ),
			'bestRating'  => 5,
			'worstRating' => 1,
		);
	}

	/**
	 * Filter the testimonial schema before it is printed.
	 *
	 * @param array $schema       The schema array.
	 * @param array $testimonials The raw repeater rows.
	 */
	return apply_filters( 'atb_testimonial_schema', $schema, $testimonials );
}
