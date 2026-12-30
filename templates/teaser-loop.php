<?php
/**
 * pknife_posts template: small thumbnail and title.
 *
 * @var array    $atts  Shortcode attributes.
 * @var WP_Query $posts Posts to list.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="<?php echo esc_attr( trim( 'pknife-entries pknife-entries-teaser-loop ' . $atts['class'] ) ); ?>">
	<?php if ( ! $posts->have_posts() ) : ?>
		<p class="pknife-entries-not-found"><?php esc_html_e( 'No entries found.', 'pocket-knife' ); ?></p>
	<?php endif; ?>
	<?php
	while ( $posts->have_posts() ) :
		$posts->the_post();
		?>
		<div id="pknife-entry-<?php the_ID(); ?>" class="<?php echo esc_attr( trim( 'pknife-entry ' . $atts['class_single'] ) ); ?>">
			<?php if ( has_post_thumbnail() ) : ?>
				<a class="pknife-entry-thumbnail" href="<?php the_permalink(); ?>"><?php the_post_thumbnail(); ?></a>
			<?php endif; ?>
			<h2 class="pknife-entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		</div>
	<?php endwhile; ?>
</div>
