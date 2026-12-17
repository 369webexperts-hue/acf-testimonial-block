<?php
/**
 * Render template for the Testimonials block.
 *
 * Variables provided by ACF:
 *
 * @var array  $block      The block settings and attributes.
 * @var string $content    The block inner HTML (empty for this block).
 * @var bool   $is_preview True while rendering in the block editor.
 * @var int    $post_id    The ID of the post this block is on.
 *
 * @package ACF_Testimonial_Block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$testimonials = get_field( 'testimonials' );
$heading      = get_field( 'heading' );
$layout       = get_field( 'layout' ) === 'grid' ? 'grid' : 'slider';
$columns      = in_array( (string) get_field( 'columns' ), array( '2', '3' ), true ) ? (string) get_field( 'columns' ) : '3';
$autoplay     = (bool) get_field( 'autoplay' );
$delay        = max( 3, (int) get_field( 'autoplay_delay' ) ) * 1000;

// Empty state: helpful in the editor, invisible on the front end.
if ( empty( $testimonials ) ) {
	if ( $is_preview ) {
		echo '<p class="atb-empty">' . esc_html__( 'Add your first testimonial in the block settings sidebar.', 'acf-testimonial-block' ) . '</p>';
	}
	return;
}

// Wrapper attributes: anchor, custom class name and alignment from the editor.
$block_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'atb-' . $block['id'];
$classes  = array( 'atb', 'atb--' . $layout );

if ( 'grid' === $layout ) {
	$classes[] = 'atb--cols-' . $columns;
}
if ( ! empty( $block['className'] ) ) {
	$classes[] = $block['className'];
}
if ( ! empty( $block['align'] ) ) {
	$classes[] = 'align' . $block['align'];
}

$heading_id = $block_id . '-heading';
$label_attr = $heading
	? sprintf( 'aria-labelledby="%s"', esc_attr( $heading_id ) )
	: sprintf( 'aria-label="%s"', esc_attr__( 'Testimonials', 'acf-testimonial-block' ) );

/**
 * Print one testimonial card.
 *
 * Kept as a closure so the template stays self-contained.
 */
$render_card = static function ( $row ) {
	$quote    = isset( $row['quote'] ) ? $row['quote'] : '';
	$name     = isset( $row['name'] ) ? $row['name'] : '';
	$business = isset( $row['business'] ) ? $row['business'] : '';
	$rating   = isset( $row['rating'] ) ? (int) $row['rating'] : 0;
	$photo_id = isset( $row['photo'] ) ? (int) $row['photo'] : 0;
	?>
	<figure class="atb-card">
		<?php atb_render_stars( $rating ); ?>

		<blockquote class="atb-card__quote">
			<?php echo wp_kses_post( wpautop( $quote ) ); ?>
		</blockquote>

		<figcaption class="atb-card__author">
			<?php if ( $photo_id ) : ?>
				<?php
				// Empty alt: the person's name is printed right next to the photo.
				echo wp_get_attachment_image(
					$photo_id,
					'thumbnail',
					false,
					array(
						'class'    => 'atb-card__photo',
						'alt'      => '',
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				);
				?>
			<?php elseif ( $name ) : ?>
				<span class="atb-card__initials" aria-hidden="true"><?php echo esc_html( atb_get_initials( $name ) ); ?></span>
			<?php endif; ?>

			<span class="atb-card__meta">
				<?php if ( $name ) : ?>
					<cite class="atb-card__name"><?php echo esc_html( $name ); ?></cite>
				<?php endif; ?>
				<?php if ( $business ) : ?>
					<span class="atb-card__business"><?php echo esc_html( $business ); ?></span>
				<?php endif; ?>
			</span>
		</figcaption>
	</figure>
	<?php
};

$total = count( $testimonials );
?>

<section id="<?php echo esc_attr( $block_id ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" <?php echo $label_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>

	<?php if ( $heading ) : ?>
		<h2 id="<?php echo esc_attr( $heading_id ); ?>" class="atb__heading"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>

	<?php if ( 'grid' === $layout ) : ?>

		<ul class="atb-grid" role="list">
			<?php foreach ( $testimonials as $row ) : ?>
				<li class="atb-grid__item"><?php $render_card( $row ); ?></li>
			<?php endforeach; ?>
		</ul>

	<?php else : ?>

		<div
			class="atb-carousel"
			role="region"
			aria-roledescription="<?php esc_attr_e( 'carousel', 'acf-testimonial-block' ); ?>"
			aria-label="<?php echo esc_attr( $heading ? $heading : __( 'Testimonials', 'acf-testimonial-block' ) ); ?>"
			data-atb-carousel
			<?php if ( $autoplay && ! $is_preview && $total > 1 ) : ?>
				data-autoplay="<?php echo esc_attr( $delay ); ?>"
			<?php endif; ?>
		>
			<div class="atb-carousel__track" aria-live="polite">
				<?php foreach ( $testimonials as $index => $row ) : ?>
					<div
						class="atb-carousel__slide"
						role="group"
						aria-roledescription="<?php esc_attr_e( 'slide', 'acf-testimonial-block' ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides. */ __( '%1$d of %2$d', 'acf-testimonial-block' ), $index + 1, $total ) ); ?>"
					>
						<?php $render_card( $row ); ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $total > 1 ) : ?>
				<!-- Controls stay hidden until view.js runs, so no-JS visitors get a plain swipeable list. -->
				<div class="atb-carousel__controls" hidden>
					<button type="button" class="atb-btn atb-btn--prev" data-atb-prev>
						<span class="atb-sr-only"><?php esc_html_e( 'Previous testimonial', 'acf-testimonial-block' ); ?></span>
						<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</button>

					<div class="atb-dots">
						<?php for ( $i = 0; $i < $total; $i++ ) : ?>
							<button type="button" class="atb-dot" data-atb-dot="<?php echo esc_attr( $i ); ?>">
								<span class="atb-sr-only"><?php echo esc_html( sprintf( /* translators: %d: testimonial number. */ __( 'Show testimonial %d', 'acf-testimonial-block' ), $i + 1 ) ); ?></span>
							</button>
						<?php endfor; ?>
					</div>

					<?php if ( $autoplay && ! $is_preview ) : ?>
						<button type="button" class="atb-btn atb-btn--pause" data-atb-pause
							data-label-pause="<?php esc_attr_e( 'Pause automatic slide show', 'acf-testimonial-block' ); ?>"
							data-label-play="<?php esc_attr_e( 'Start automatic slide show', 'acf-testimonial-block' ); ?>">
							<span class="atb-sr-only"><?php esc_html_e( 'Pause automatic slide show', 'acf-testimonial-block' ); ?></span>
							<svg class="atb-icon-pause" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M8 5v14M16 5v14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
							<svg class="atb-icon-play" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M7 5l12 7-12 7z" fill="currentColor"/></svg>
						</button>
					<?php endif; ?>

					<button type="button" class="atb-btn atb-btn--next" data-atb-next>
						<span class="atb-sr-only"><?php esc_html_e( 'Next testimonial', 'acf-testimonial-block' ); ?></span>
						<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>

	<?php endif; ?>

	<?php
	// Review schema (JSON-LD). Skipped in the editor so it only prints on the live page.
	if ( ! $is_preview && get_field( 'enable_schema' ) ) {
		$schema = atb_build_schema( $testimonials, get_field( 'schema_name' ), get_field( 'schema_type' ) );

		if ( $schema ) {
			printf(
				'<script type="application/ld+json">%s</script>',
				wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG )
			);
		}
	}
	?>
</section>
