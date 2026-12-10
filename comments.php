<?php
/**
 * Kommentarliste + Kommentarformular der Einzelansicht.
 *
 * Markup wie früher templates/single.html (wp:comments): Titel mit Anzahl,
 * je Kommentar Autor/Datum/Inhalt/Antwort-/Bearbeiten-Link, darunter das
 * Formular. Threaded Antworten laufen über wp_list_comments(max_depth).
 *
 * @package MSC_Diary
 */

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="msc-comments">

	<?php if ( have_comments() ) : ?>
		<h2 class="msc-comments__title">
			<?php
			printf(
				/* translators: %s: Anzahl Kommentare. */
				esc_html( _n( '%s Kommentar', '%s Kommentare', get_comments_number(), 'msc-diary' ) ),
				esc_html( number_format_i18n( get_comments_number() ) )
			);
			?>
		</h2>

		<ol class="msc-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'avatar_size' => 0,
					'short_ping'  => true,
					'callback'    => 'msc_diary_comment_callback',
				)
			);
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => __( '&larr;', 'msc-diary' ),
				'next_text' => __( '&rarr;', 'msc-diary' ),
			)
		);
		?>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'         => __( 'Antworten', 'msc-diary' ),
			'title_reply_before'  => '<h3 id="reply-title" class="msc-comments__reply-title">',
			'title_reply_after'   => '</h3>',
			'class_submit'        => 'msc-comments__submit wp-element-button',
			'comment_notes_after' => '',
		)
	);
	?>
</section>
