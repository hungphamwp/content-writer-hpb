<?php
/**
 * Settings.
 *
 * @since 1.0.0
 * @package AIContentWriter\Admin
 *
 * @var array $settings_tabs The settings tabs.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : array_key_first( $settings_tabs ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Current tab for display only.

?>
<div class="wrap aicw-wrap aicw-settings">
	<div class="aicw__header">
		<h1 class="wp-heading-inline">
			<?php esc_html_e( 'Settings', 'ai-content-writer' ); ?>
		</h1>
	</div>
	<hr class="wp-header-end">
	<nav class="nav-tab-wrapper aicw-navbar">
		<?php foreach ( $settings_tabs as $tab_id => $settings_tab ) : ?>
			<a href="?page=aicw-settings&tab=<?php echo esc_attr( $tab_id ); ?>" class="nav-tab <?php echo $current_tab === $tab_id ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $settings_tab ?? ucfirst( $tab_id ) ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
	<div class="aicw__body">
		<div class="aicw__content" style="width: 100%;">
			<form id="aicw-settings-form" method="post" action="<?php echo esc_html( admin_url( 'admin-post.php' ) ); ?>">

				<?php
				/*
				 * Add settings fields common to all tabs.
				 * This action can be used to add settings fields that are not specific to any tab.
				 *
				 * @since 1.0.0
				 */
				do_action( 'aicw_settings' );

				/*
				 * Add settings fields for the current tab.
				 * This action can be used to add settings fields specific to the current tab.
				 *
				 * @since 1.0.0
				 */
				do_action( 'aicw_' . $current_tab . '_settings' );
				?>

				<input type="hidden" name="action" value="aicw_save_<?php echo esc_attr( $current_tab ); ?>_settings">
				<?php wp_nonce_field( 'aicw_save_' . $current_tab . '_settings' ); ?>
				<div class="field-group">
					<div class="field-submit-btn">
						<button class="button button-primary"><?php esc_html_e( 'Save Changes', 'ai-content-writer' ); ?></button>
					</div>
				</div>
			</form>

			<?php
			/*
			 * After the settings form.
			 * This action can be used to add content after the settings form, such as additional information, links, etc.
			 *
			 * @since 2.2.2
			 */
			do_action( 'aicw_after_settings_form' );

			/*
			 * After the settings form.
			 * This action can be used to add content after the settings form, such as additional information, links, etc./
			 *
			 * @since 2.2.2
			 */
			do_action( 'aicw_after_settings_form_' . $current_tab );
			?>

		</div>

		<!-- Sidebar -->
		<div class="aicw__aside">
			<div class="aicw-sidebar">
				<div class="aicw-sidebar__header">
					<h2><?php esc_html_e( 'Need a hand?', 'ai-content-writer' ); ?></h2>
				</div>
				<div class="aicw-sidebar__body">
					<p class="mt-0"><?php esc_html_e( 'Have a question or run into an issue? Our team is happy to help you get set up.', 'ai-content-writer' ); ?></p>
					<div class="aicw-sidebar__links">
						<a href="https://hmarketing.vn/lien-he/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Liên hệ HPB Media', 'ai-content-writer' ); ?> <?php echo wp_kses( aicw_get_icon( 'arrow-right' ), aicw_get_svg_allowed_html() ); ?></a>
					</div>
				</div>
			</div>
			<?php
			/**
			 * Action hook to add content to the settings sidebar.
			 *
			 * @since 1.0.0
			 */
			do_action( 'aicw_settings_sidebar' );
			?>
		</div>
	</div>
</div>
<?php
