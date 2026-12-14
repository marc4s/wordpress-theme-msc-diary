<?php
/**
 * Einzelansicht Beitrag: Datum, Titel, Kategorien, Beitragsbild (16:9, breit),
 * Inhalt, Schlagwörter, Beitrags-Navigation, Kommentare.
 *
 * Markup wie früher templates/single.html.
 *
 * @package MSC_Diary
 */

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--single">
	<article <?php post_class( 'msc-single' ); ?>>
		<header class="msc-narrow msc-single__head">
			<p class="msc-single__date"><?php echo esc_html( get_the_date() ); ?></p>
			<?php the_title( '<h1 class="msc-single__title">', '</h1>' ); ?>
			<?php msc_diary_terms_line( 'category', __( 'Kategorie: ', 'msc-diary' ) ); ?>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="msc-single__media">
				<?php the_post_thumbnail( 'full', array( 'class' => 'msc-single__img' ) ); ?>
			</div>
		<?php endif; ?>

		<div class="msc-narrow msc-content">
			<?php
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="msc-pagelinks" aria-label="' . esc_attr__( 'Seitenumbruch', 'msc-diary' ) . '">',
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<footer class="msc-narrow msc-single__tags">
			<?php msc_diary_terms_line( 'post_tag', __( 'Schlagwörter: ', 'msc-diary' ) ); ?>
		</footer>

		<hr class="msc-sep msc-sep--wide">

		<div class="msc-narrow">
			<?php msc_diary_post_navigation(); ?>
		</div>

		<hr class="msc-sep msc-sep--wide">

		<div class="msc-narrow">
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</article>
</main>
<?php
get_footer();
