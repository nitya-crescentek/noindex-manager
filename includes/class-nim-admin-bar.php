<?php
/**
 * Admin bar badge for NoIndex Manager.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NIM_Admin_Bar
 */
class NIM_Admin_Bar {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 999 );
		add_action( 'wp_head', array( $this, 'output_inline_styles' ), 99 );
		add_action( 'admin_head', array( $this, 'output_inline_styles' ), 99 );
	}

	/**
	 * Add the noindex badge to the admin bar on singular front-end pages.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public function add_admin_bar_node( $wp_admin_bar ) {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		// Only show on singular front-end pages.
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$post_id = get_the_ID();

		if ( ! $post_id ) {
			return;
		}

		$settings       = NIM_Settings::get_settings();
		$is_noindexed   = (bool) get_post_meta( $post_id, NIM_META_KEY, true );
		$tax_noindexed  = NIM_Taxonomy::post_has_noindexed_term( $post_id );
		$pass_protected = ! empty( $settings['auto_noindex_private'] ) && ! empty( get_post()->post_password );

		$effective_noindex = $is_noindexed || $tax_noindexed || $pass_protected;

		if ( ! $effective_noindex ) {
			return;
		}

		// Build tooltip.
		$reasons = array();
		if ( $is_noindexed ) {
			$reasons[] = __( 'Manually noindexed', 'noindex-manager' );
		}
		if ( $tax_noindexed ) {
			$reasons[] = __( 'Noindexed via taxonomy term', 'noindex-manager' );
		}
		if ( $pass_protected ) {
			$reasons[] = __( 'Password protected (auto-noindexed)', 'noindex-manager' );
		}

		$edit_url = current_user_can( 'edit_post', $post_id )
			? get_edit_post_link( $post_id )
			: null;

		$title = sprintf(
			'<span class="nim-ab-badge">%s %s</span>',
			'<span class="dashicons dashicons-hidden" aria-hidden="true" style="font-size:16px;line-height:26px;vertical-align:middle;margin-right:4px"></span>',
			esc_html__( 'Noindexed', 'noindex-manager' )
		);

		$wp_admin_bar->add_node(
			array(
				'id'     => 'nim-noindex-badge',
				'title'  => $title,
				'href'   => $edit_url,
				'meta'   => array(
					'class' => 'nim-ab-node',
					'title' => implode( ' · ', $reasons ),
				),
			)
		);

		// Sub-node: reason breakdown.
		foreach ( $reasons as $i => $reason ) {
			$wp_admin_bar->add_node(
				array(
					'id'     => 'nim-noindex-reason-' . $i,
					'parent' => 'nim-noindex-badge',
					'title'  => '↳ ' . esc_html( $reason ),
					'href'   => false,
				)
			);
		}

		// Sub-node: quick link to settings.
		$wp_admin_bar->add_node(
			array(
				'id'     => 'nim-noindex-settings',
				'parent' => 'nim-noindex-badge',
				'title'  => esc_html__( 'NoIndex Manager Settings', 'noindex-manager' ),
				'href'   => admin_url( 'options-general.php?page=noindex-manager' ),
			)
		);
	}

	/**
	 * Output minimal inline styles for the admin bar badge.
	 */
	public function output_inline_styles() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		?>
		<style>
			#wpadminbar #wp-admin-bar-nim-noindex-badge > .ab-item {
				background: #d63638 !important;
				color: #fff !important;
			}
			#wpadminbar #wp-admin-bar-nim-noindex-badge > .ab-item:hover {
				background: #b32d2e !important;
			}
			#wpadminbar .nim-ab-badge {
				display: flex;
				align-items: center;
				font-weight: 600;
			}
		</style>
		<?php
	}
}

new NIM_Admin_Bar();
