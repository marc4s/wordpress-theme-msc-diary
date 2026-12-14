<?php
/**
 * Suchergebnisse: Titel, Suchfeld, Kachel-Raster.
 *
 * Markup wie früher templates/search.html.
 *
 * @package MSC_Diary
 */

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--list">
	<h1 class="msc-archivehead__title">
		<?php
		printf(
			/* translators: %s: Suchbegriff. */
			esc_html__( 'Suchergebnisse für: %s', 'msc-diary' ),
			'<span>' . esc_html( get_search_query() ) . '</span>'
		);
		?>
	</h1>
	<p class="msc-search"><?php get_search_form(); ?></p>
	<?php if ( have_posts() ) : ?>
		<div class="msc-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				msc_diary_loop_card();
			endwhile;
			?>
		</div>
		<?php
		the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => __( '&larr; Zurück', 'msc-diary' ),
				'next_text' => __( 'Weiter &rarr;', 'msc-diary' ),
			)
		);
		?>
	<?php else : ?>
		<p class="msc-none"><?php esc_html_e( 'Keine Einträge gefunden. Versuche es mit einem anderen Suchbegriff.', 'msc-diary' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
