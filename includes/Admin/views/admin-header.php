<?php
/**
 * Content Writer HPB Admin Header
 *
 * @package AIContentWriter/Admin
 * @since 2.0.4
 * @var string $icon_url URL of the plugin icon.
 * @var bool $is_premium Whether the plugin is in premium mode.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$aicw_current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation state.

$aicw_nav_items = array(
	'aicw-tro-ly'       => 'Trợ lý',
	'ai-content-writer' => __( 'Dashboard', 'ai-content-writer' ),
	'aicw-campaigns'    => __( 'Campaigns', 'ai-content-writer' ),
	'aicw-seo-plan'     => 'Kế hoạch SEO',
	'aicw-settings'     => __( 'Settings', 'ai-content-writer' ),
	'aicw-help'         => __( 'Help', 'ai-content-writer' ),
);
?>
<div class="aicw-admin-header">
	<?php
	/**
	 * Action to add content before the page heading.
	 *
	 * @since 2.0.4
	 */
	do_action( 'aicw_before_admin_header' );
	?>
	<div class="aicw-admin-header__inner">
		<div class="aicw-admin-header__info">
			<?php if ( $icon_url ) : ?>
			<div class="aicw-admin-header__logo">
				<img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php esc_attr_e( 'Content Writer HPB', 'ai-content-writer' ); ?>" />
			</div>
			<?php endif; ?>
			<div class="aicw-admin-header__heading">
				<h1 class="aicw-admin-header__title">
					<?php esc_html_e( 'Content Writer HPB', 'ai-content-writer' ); ?>
					<span class="aicw-admin-header__version"><?php echo esc_html( 'v' . AICW_VERSION ); ?></span>
				</h1>
				<p class="aicw-admin-header__subtitle">
					<?php esc_html_e( 'Automatic content generator & auto poster.', 'ai-content-writer' ); ?>
				</p>
			</div>
		</div>

		<nav class="aicw-admin-header__menu" aria-label="<?php esc_attr_e( 'Content Writer HPB', 'ai-content-writer' ); ?>">
			<ul class="aicw-admin-header__menu-items">
				<?php foreach ( $aicw_nav_items as $aicw_slug => $aicw_label ) : ?>
					<li class="aicw-admin-header__menu-item">
						<a
							href="<?php echo esc_url( admin_url( 'admin.php?page=' . $aicw_slug ) ); ?>"
							class="aicw-admin-header__menu-link <?php echo $aicw_current_page === $aicw_slug ? 'is-active' : ''; ?>"
						>
							<?php echo esc_html( $aicw_label ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="aicw-admin-header__actions">
			<a class="aicw-admin-header__support" href="https://hmarketing.vn/lien-he/" target="_blank" rel="noopener noreferrer">
				<?php echo wp_kses( aicw_get_icon( 'help' ), aicw_get_svg_allowed_html() ); ?>
				<span><?php esc_html_e( 'Hỗ trợ HPB Media', 'ai-content-writer' ); ?></span>
			</a>
		</div>
	</div>
	<?php
	/**
	 * Action to add content after the page heading.
	 *
	 * @since 2.0.4
	 */
	do_action( 'aicw_after_admin_header' );
	?>
</div>
