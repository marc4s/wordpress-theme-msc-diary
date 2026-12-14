<?php
/**
 * Fallback-Template: Beiträge-Kacheln im 2-Spalten-Raster + Pagination.
 *
 * Markup wie früher templates/index.html (post-template Grid, 2 Spalten).
 *
 * @package MSC_Diary
 */

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--list">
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
		<p class="msc-none"><?php esc_html_e( 'Bis hierhin gibt es noch keine Einträge.', 'msc-diary' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
