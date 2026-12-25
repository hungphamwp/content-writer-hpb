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

$aicw_tab       = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'hom-nay'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aicw_nav_items = array(
	'hom-nay' => 'Bài viết',
	'ket-qua' => 'Kết quả',
	'ket-noi' => 'Kết nối',
	'cai-dat' => 'Cài đặt',
);
$aicw_them      = array(
	'aicw-seo-plan'         => 'Kế hoạch SEO',
	'aicw-campaigns'        => __( 'Campaigns', 'ai-content-writer' ),
	'aicw-generate-content' => __( 'Generate Content', 'ai-content-writer' ),
	'ai-content-writer'     => __( 'Dashboard', 'ai-content-writer' ),
	'aicw-logs'             => __( 'Logs', 'ai-content-writer' ),
	'aicw-settings'         => 'Khoá API và ảnh',
	'aicw-help'             => __( 'Help', 'ai-content-writer' ),
);
$aicw_tro_ly    = 'aicw-tro-ly' === $aicw_current_page;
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
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=aicw-tro-ly&tab=' . $aicw_slug ) ); ?>" class="aicw-admin-header__menu-link <?php echo $aicw_tro_ly && $aicw_tab === $aicw_slug ? 'is-active' : ''; ?>"><?php echo esc_html( $aicw_label ); ?></a>
					</li>
				<?php endforeach; ?>
				<li class="aicw-admin-header__menu-item">
					<details class="aicw-them">
						<summary class="aicw-admin-header__menu-link <?php echo $aicw_tro_ly ? '' : 'is-active'; ?>"><?php echo esc_html( isset( $aicw_them[ $aicw_current_page ] ) ? $aicw_them[ $aicw_current_page ] : 'Nâng cao' ); ?></summary>
						<div>
							<?php foreach ( $aicw_them as $aicw_slug => $aicw_label ) : ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $aicw_slug ) ); ?>"<?php echo $aicw_current_page === $aicw_slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $aicw_label ); ?></a>
							<?php endforeach; ?>
						</div>
					</details>
				</li>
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
