<?php
/**
 * Fußzeile: Copyright, Impressum-Link (falls Seite mit Slug 'impressum'
 * existiert) und WordPress-Link, zentriert, klein, Tinte weich.
 *
 * Markup wie früher parts/footer.html.
 *
 * @package MSC_Diary
 */
?>
<footer class="msc-footer">
	<p class="msc-footer__line">© <?php echo esc_html( date_i18n( 'Y' ) ); ?> · MSC Diary</p>
	<?php $msc_impressum = msc_diary_impressum_link(); ?>
	<?php if ( '' !== $msc_impressum ) : ?>
		<p class="msc-footer__line"><?php echo $msc_impressum; // phpcs:ignore WordPress.Security.EscapeOutput -- im Helfer escaped. ?></p>
	<?php endif; ?>
	<p class="msc-footer__line">
		<?php
		printf(
			/* translators: %s: WordPress-Link. */
			esc_html__( 'Stolz präsentiert von %s', 'msc-diary' ),
			'<a href="' . esc_url( __( 'https://wordpress.org', 'msc-diary' ) ) . '" rel="nofollow">WordPress</a>'
		);
		?>
	</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
