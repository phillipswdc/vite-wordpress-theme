<?php
/**
 * The footer template.
 *
 * @package vite-wordpress-theme
 */
?>
	<footer id="colophon" class="site-footer">
		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav class="footer-navigation" aria-label="<?php esc_attr_e( 'Footer Menu', 'vite-wordpress-theme' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'menu_class'     => 'footer-menu',
					)
				);
				?>
			</nav>
		<?php endif; ?>

		<p class="site-info">
			&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>
		</p>
	</footer>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
