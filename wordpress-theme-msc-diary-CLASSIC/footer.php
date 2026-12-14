<?php
/**
 * Fußzeile: Copyright und WordPress-Link, zentriert, klein, Tinte weich.
 *
 * Markup wie früher parts/footer.html.
 *
 * @package MSC_Diary
 */
?>
<footer class="msc-footer">
	<p class="msc-footer__line">© <?php echo esc_html( date_i18n( 'Y' ) ); ?> · MSC Diary</p>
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
