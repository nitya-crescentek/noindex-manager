<?php
/**
 * Meta box for per-post noindex control.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NIM_Meta_Box
 */
class NIM_Meta_Box {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_meta' ), 10, 2 );
		// Block editor sidebar support via REST API.
		add_action( 'init', array( $this, 'register_post_meta' ) );
	}

	/**
	 * Register post meta for block editor REST API exposure.
	 */
	public function register_post_meta() {
		$settings   = NIM_Settings::get_settings();
		$post_types = (array) $settings['post_types'];

		foreach ( $post_types as $post_type ) {
			register_post_meta(
				$post_type,
				NIM_META_KEY,
				array(
					'show_in_rest'  => true,
					'single'        => true,
					'type'          => 'string',
					'auth_callback' => function() {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}

	/**
	 * Add meta box to all enabled post types.
	 */
	public function register_meta_boxes() {
		$settings   = NIM_Settings::get_settings();
		$post_types = (array) $settings['post_types'];

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'nim_noindex_box',
				__( 'Search Engine Visibility', 'noindex-manager' ),
				array( $this, 'render_meta_box' ),
				$post_type,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render the meta box HTML.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'nim_save_meta_' . $post->ID, 'nim_nonce' );

		$is_noindexed = (bool) get_post_meta( $post->ID, NIM_META_KEY, true );
		$settings     = NIM_Settings::get_settings();
		$directive    = $settings['robots_default'];
		?>
		<div class="nim-meta-box">
			<label class="nim-checkbox-label">
				<input
					type="checkbox"
					id="nim_noindex_checkbox"
					name="<?php echo esc_attr( NIM_META_KEY ); ?>"
					value="1"
					<?php checked( $is_noindexed ); ?>
				>
				<span class="nim-checkbox-text">
					<?php esc_html_e( 'Hide from search engines', 'noindex-manager' ); ?>
				</span>
			</label>

			<p class="nim-meta-description">
				<?php
				printf(
					/* translators: %s: robots directive, e.g. noindex or noindex, nofollow */
					esc_html__( 'When checked, adds a %s robots meta tag to this post.', 'noindex-manager' ),
					'<code>' . esc_html( $directive ) . '</code>'
				);
				?>
			</p>

			<?php if ( $is_noindexed ) : ?>
			<div class="nim-status nim-status--noindexed">
				<span class="dashicons dashicons-hidden" aria-hidden="true"></span>
				<?php esc_html_e( 'Hidden from search engines', 'noindex-manager' ); ?>
			</div>
			<?php else : ?>
			<div class="nim-status nim-status--indexed">
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				<?php esc_html_e( 'Visible to search engines', 'noindex-manager' ); ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the meta box value.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_meta( $post_id, $post ) {
		// Bail on autosave, revisions, AJAX.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['nim_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nim_nonce'] ) ), 'nim_save_meta_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$settings   = NIM_Settings::get_settings();
		$post_types = (array) $settings['post_types'];

		if ( ! in_array( $post->post_type, $post_types, true ) ) {
			return;
		}

		if ( isset( $_POST[ NIM_META_KEY ] ) && '1' === $_POST[ NIM_META_KEY ] ) {
			update_post_meta( $post_id, NIM_META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, NIM_META_KEY );
		}
	}
}

new NIM_Meta_Box();
