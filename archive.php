<?php
/**
 * Archiv (Kategorie/Schlagwort/Datum): Archivtitel, Beschreibung,
 * Kachel-Raster + Pagination.
 *
 * Markup wie früher templates/archive.html.
 *
 * @package MSC_Diary
 */

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--list">
	<header class="msc-archivehead">
		<?php the_archive_title( '<h1 class="msc-archivehead__title">', '</h1>' ); ?>
		<?php the_archive_description( '<div class="msc-archivehead__desc">', '</div>' ); ?>
	</header>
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
		<p class="msc-none"><?php esc_html_e( 'In diesem Bereich gibt es noch keine Einträge.', 'msc-diary' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
