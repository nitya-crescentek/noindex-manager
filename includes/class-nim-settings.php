<?php
/**
 * Settings page for NoIndex Manager.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NIM_Settings
 */
class NIM_Settings {

	/**
	 * Option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'noindex_manager_settings';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_nim_quick_toggle', array( $this, 'handle_quick_toggle' ) );
	}

	/**
	 * Register the settings menu under Settings.
	 */
	public function register_menu() {
		add_options_page(
			__( 'NoIndex Manager', 'noindex-manager' ),
			__( 'NoIndex Manager', 'noindex-manager' ),
			'manage_options',
			'noindex-manager',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public function register_settings() {
		register_setting(
			'noindex_manager_group',
			self::OPTION_KEY,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);

		// --- Post Types Section ---
		add_settings_section(
			'nim_section_post_types',
			__( 'Post Types', 'noindex-manager' ),
			array( $this, 'render_section_post_types' ),
			'noindex-manager'
		);

		add_settings_field(
			'nim_post_types',
			__( 'Enable NoIndex control on', 'noindex-manager' ),
			array( $this, 'render_field_post_types' ),
			'noindex-manager',
			'nim_section_post_types'
		);

		// --- Robots Directive Section ---
		add_settings_section(
			'nim_section_robots',
			__( 'Default Robots Directive', 'noindex-manager' ),
			array( $this, 'render_section_robots' ),
			'noindex-manager'
		);

		add_settings_field(
			'nim_robots_default',
			__( 'When "Hide from search engines" is checked', 'noindex-manager' ),
			array( $this, 'render_field_robots_default' ),
			'noindex-manager',
			'nim_section_robots'
		);

		// --- Taxonomy Section ---
		add_settings_section(
			'nim_section_taxonomy',
			__( 'Taxonomy NoIndex', 'noindex-manager' ),
			array( $this, 'render_section_taxonomy' ),
			'noindex-manager'
		);

		add_settings_field(
			'nim_taxonomy_control',
			__( 'Enable taxonomy-level control', 'noindex-manager' ),
			array( $this, 'render_field_taxonomy_control' ),
			'noindex-manager',
			'nim_section_taxonomy'
		);

		add_settings_field(
			'nim_taxonomies',
			__( 'Taxonomies to control', 'noindex-manager' ),
			array( $this, 'render_field_taxonomies' ),
			'noindex-manager',
			'nim_section_taxonomy'
		);

		// --- Misc Section ---
		add_settings_section(
			'nim_section_misc',
			__( 'Miscellaneous', 'noindex-manager' ),
			'__return_false',
			'noindex-manager'
		);

		add_settings_field(
			'nim_auto_noindex_private',
			__( 'Auto-noindex password-protected posts', 'noindex-manager' ),
			array( $this, 'render_field_auto_noindex_private' ),
			'noindex-manager',
			'nim_section_misc'
		);
	}

	// -------------------------------------------------------------------------
	// Section descriptions
	// -------------------------------------------------------------------------

	/** Render post types section description. */
	public function render_section_post_types() {
		echo '<p>' . esc_html__( 'Choose which post types show the "Hide from search engines" checkbox in the editor.', 'noindex-manager' ) . '</p>';
	}

	/** Render robots section description. */
	public function render_section_robots() {
		echo '<p>' . esc_html__( 'Choose what the robots meta tag should say when a post is marked as noindexed.', 'noindex-manager' ) . '</p>';
	}

	/** Render taxonomy section description. */
	public function render_section_taxonomy() {
		echo '<p>' . esc_html__( 'When enabled, a "Noindex this term" checkbox will appear on term edit screens. All posts in that term will be noindexed.', 'noindex-manager' ) . '</p>';
	}

	// -------------------------------------------------------------------------
	// Field renderers
	// -------------------------------------------------------------------------

	/** Render post types checkboxes. */
	public function render_field_post_types() {
		$settings   = self::get_settings();
		$enabled    = (array) $settings['post_types'];
		$post_types = get_post_types( array( 'public' => true ), 'objects' );

		foreach ( $post_types as $pt ) {
			$checked = in_array( $pt->name, $enabled, true );
			printf(
				'<label style="display:block;margin-bottom:6px"><input type="checkbox" name="%s[post_types][]" value="%s" %s> %s <code>(%s)</code></label>',
				esc_attr( self::OPTION_KEY ),
				esc_attr( $pt->name ),
				checked( $checked, true, false ),
				esc_html( $pt->labels->singular_name ),
				esc_html( $pt->name )
			);
		}
	}

	/** Render robots default radio buttons. */
	public function render_field_robots_default() {
		$settings = self::get_settings();
		$current  = $settings['robots_default'];
		$options  = array(
			'noindex'          => __( '<code>noindex</code> — Hide from search engines, but still follow links', 'noindex-manager' ),
			'noindex,nofollow' => __( '<code>noindex, nofollow</code> — Hide from search engines and do not follow links', 'noindex-manager' ),
		);

		foreach ( $options as $value => $label ) {
			printf(
				'<label style="display:block;margin-bottom:8px"><input type="radio" name="%s[robots_default]" value="%s" %s> %s</label>',
				esc_attr( self::OPTION_KEY ),
				esc_attr( $value ),
				checked( $current, $value, false ),
				wp_kses( $label, array( 'code' => array() ) )
			);
		}
	}

	/** Render taxonomy control toggle. */
	public function render_field_taxonomy_control() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%s[taxonomy_control]" value="1" %s> %s</label>',
			esc_attr( self::OPTION_KEY ),
			checked( ! empty( $settings['taxonomy_control'] ), true, false ),
			esc_html__( 'Show "Noindex this term" checkbox on taxonomy term screens', 'noindex-manager' )
		);
	}

	/** Render taxonomies checkboxes. */
	public function render_field_taxonomies() {
		$settings   = self::get_settings();
		$enabled    = (array) $settings['taxonomies'];
		$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );

		foreach ( $taxonomies as $tax ) {
			$checked = in_array( $tax->name, $enabled, true );
			printf(
				'<label style="display:block;margin-bottom:6px"><input type="checkbox" name="%s[taxonomies][]" value="%s" %s> %s <code>(%s)</code></label>',
				esc_attr( self::OPTION_KEY ),
				esc_attr( $tax->name ),
				checked( $checked, true, false ),
				esc_html( $tax->labels->singular_name ),
				esc_html( $tax->name )
			);
		}
		echo '<p class="description">' . esc_html__( 'Posts belonging to a noindexed term will also receive the robots meta tag.', 'noindex-manager' ) . '</p>';
	}

	/** Render auto-noindex private posts field. */
	public function render_field_auto_noindex_private() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%s[auto_noindex_private]" value="1" %s> %s</label>',
			esc_attr( self::OPTION_KEY ),
			checked( ! empty( $settings['auto_noindex_private'] ), true, false ),
			esc_html__( 'Automatically noindex password-protected posts (recommended)', 'noindex-manager' )
		);
	}

	// -------------------------------------------------------------------------
	// Sanitization
	// -------------------------------------------------------------------------

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $input Raw input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$clean = array();

		$clean['post_types'] = isset( $input['post_types'] ) && is_array( $input['post_types'] )
			? array_map( 'sanitize_key', $input['post_types'] )
			: array();

		$allowed_robots          = array( 'noindex', 'noindex,nofollow' );
		$clean['robots_default'] = isset( $input['robots_default'] ) && in_array( $input['robots_default'], $allowed_robots, true )
			? $input['robots_default']
			: 'noindex';

		$clean['taxonomy_control'] = ! empty( $input['taxonomy_control'] );

		$clean['taxonomies'] = isset( $input['taxonomies'] ) && is_array( $input['taxonomies'] )
			? array_map( 'sanitize_key', $input['taxonomies'] )
			: array();

		$clean['auto_noindex_private'] = ! empty( $input['auto_noindex_private'] );

		return $clean;
	}

	// -------------------------------------------------------------------------
	// Page render
	// -------------------------------------------------------------------------

	/** Render the settings page. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap nim-settings-wrap">
			<h1 class="nim-settings-title">
				<span class="dashicons dashicons-hidden" aria-hidden="true"></span>
				<?php esc_html_e( 'NoIndex Manager', 'noindex-manager' ); ?>
			</h1>

			<?php settings_errors( self::OPTION_KEY ); ?>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'noindex_manager_group' );
				do_settings_sections( 'noindex-manager' );
				submit_button( __( 'Save Settings', 'noindex-manager' ) );
				?>
			</form>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Assets
	// -------------------------------------------------------------------------

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		$allowed_hooks = array(
			'settings_page_noindex-manager',
			'post.php',
			'post-new.php',
			'edit.php',
		);

		if ( ! in_array( $hook, $allowed_hooks, true ) ) {
			return;
		}

		wp_enqueue_style(
			'noindex-manager-admin',
			NIM_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			NIM_VERSION
		);

		wp_enqueue_script(
			'noindex-manager-admin',
			NIM_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			NIM_VERSION,
			true
		);

		wp_localize_script(
			'noindex-manager-admin',
			'nimData',
			array(
				'nonce'     => wp_create_nonce( 'nim_quick_toggle' ),
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'i18n'      => array(
					'noindexed'    => __( 'Noindexed', 'noindex-manager' ),
					'indexed'      => __( 'Indexed', 'noindex-manager' ),
					'toggleError'  => __( 'Could not update. Please try again.', 'noindex-manager' ),
				),
			)
		);
	}

	// -------------------------------------------------------------------------
	// AJAX
	// -------------------------------------------------------------------------

	/**
	 * Handle quick toggle AJAX request from post list.
	 */
	public function handle_quick_toggle() {
		check_ajax_referer( 'nim_quick_toggle', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'noindex-manager' ) ), 403 );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post.', 'noindex-manager' ) ), 400 );
		}

		$current = get_post_meta( $post_id, NIM_META_KEY, true );
		$new     = $current ? '' : '1';
		update_post_meta( $post_id, NIM_META_KEY, $new );

		wp_send_json_success( array( 'noindexed' => (bool) $new ) );
	}

	// -------------------------------------------------------------------------
	// Static helpers
	// -------------------------------------------------------------------------

	/**
	 * Get plugin settings with defaults merged in.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'post_types'           => array( 'page' ),
			'robots_default'       => 'noindex',
			'taxonomy_control'     => true,
			'taxonomies'           => array(),
			'auto_noindex_private' => false,
		);
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( $saved, $defaults );
	}
}

new NIM_Settings();
