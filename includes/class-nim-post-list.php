<?php
/**
 * Post list column with quick toggle for NoIndex Manager.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NIM_Post_List
 */
class NIM_Post_List {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_hooks' ) );
		add_action( 'bulk_edit_custom_box', array( $this, 'render_bulk_edit_field' ), 10, 2 );
		add_action( 'save_post', array( $this, 'save_bulk_edit' ) );
	}

	/**
	 * Register column hooks for each enabled post type.
	 */
	public function register_hooks() {
		$settings   = NIM_Settings::get_settings();
		$post_types = (array) $settings['post_types'];

		foreach ( $post_types as $post_type ) {
			add_filter( "manage_{$post_type}_posts_columns", array( $this, 'add_column' ) );
			add_action( "manage_{$post_type}_posts_custom_column", array( $this, 'render_column' ), 10, 2 );
			add_filter( "manage_edit-{$post_type}_sortable_columns", array( $this, 'make_column_sortable' ) );
		}
	}

	/**
	 * Add the Noindex column.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_column( $columns ) {
		// Insert before the date column for a natural position.
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$new['nim_noindex'] = sprintf(
					'<span class="dashicons dashicons-hidden nim-col-icon" title="%s" aria-label="%s"></span>',
					esc_attr__( 'Search Engine Visibility', 'noindex-manager' ),
					esc_attr__( 'Search Engine Visibility', 'noindex-manager' )
				);
			}
			$new[ $key ] = $label;
		}
		// If there was no date column, just append.
		if ( ! array_key_exists( 'nim_noindex', $new ) ) {
			$new['nim_noindex'] = sprintf(
				'<span class="dashicons dashicons-hidden nim-col-icon" title="%s" aria-label="%s"></span>',
				esc_attr__( 'Search Engine Visibility', 'noindex-manager' ),
				esc_attr__( 'Search Engine Visibility', 'noindex-manager' )
			);
		}
		return $new;
	}

	/**
	 * Render the column cell with a clickable toggle button.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_column( $column, $post_id ) {
		if ( 'nim_noindex' !== $column ) {
			return;
		}

		$is_noindexed = (bool) get_post_meta( $post_id, NIM_META_KEY, true );
		$can_edit     = current_user_can( 'edit_post', $post_id );

		if ( $can_edit ) {
			printf(
				'<button type="button"
					class="nim-toggle-btn %s"
					data-post-id="%d"
					data-noindexed="%s"
					title="%s"
					aria-label="%s"
					aria-pressed="%s">
					<span class="dashicons %s" aria-hidden="true"></span>
					<span class="nim-toggle-label">%s</span>
				</button>',
				$is_noindexed ? 'nim-toggle-btn--noindexed' : 'nim-toggle-btn--indexed',
				absint( $post_id ),
				$is_noindexed ? 'true' : 'false',
				$is_noindexed
					? esc_attr__( 'Click to make visible to search engines', 'noindex-manager' )
					: esc_attr__( 'Click to hide from search engines', 'noindex-manager' ),
				$is_noindexed
					? esc_attr__( 'Noindexed — click to toggle', 'noindex-manager' )
					: esc_attr__( 'Indexed — click to toggle', 'noindex-manager' ),
				$is_noindexed ? 'true' : 'false',
				$is_noindexed ? 'dashicons-hidden' : 'dashicons-visibility',
				$is_noindexed
					? esc_html__( 'Hidden', 'noindex-manager' )
					: esc_html__( 'Visible', 'noindex-manager' )
			);
		} else {
			// Read-only for users who can't edit.
			printf(
				'<span class="nim-readonly %s" title="%s">
					<span class="dashicons %s" aria-hidden="true"></span>
					<span class="nim-toggle-label">%s</span>
				</span>',
				$is_noindexed ? 'nim-readonly--noindexed' : 'nim-readonly--indexed',
				$is_noindexed
					? esc_attr__( 'Hidden from search engines', 'noindex-manager' )
					: esc_attr__( 'Visible to search engines', 'noindex-manager' ),
				$is_noindexed ? 'dashicons-hidden' : 'dashicons-visibility',
				$is_noindexed
					? esc_html__( 'Hidden', 'noindex-manager' )
					: esc_html__( 'Visible', 'noindex-manager' )
			);
		}
	}

	/**
	 * Make the column sortable.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function make_column_sortable( $columns ) {
		$columns['nim_noindex'] = NIM_META_KEY;
		return $columns;
	}

	/**
	 * Render the bulk edit field.
	 *
	 * @param string $column_name Column being rendered.
	 * @param string $post_type   Post type.
	 */
	public function render_bulk_edit_field( $column_name, $post_type ) {
		if ( 'nim_noindex' !== $column_name ) {
			return;
		}

		$settings   = NIM_Settings::get_settings();
		$post_types = (array) $settings['post_types'];

		if ( ! in_array( $post_type, $post_types, true ) ) {
			return;
		}

		wp_nonce_field( 'nim_bulk_edit', 'nim_bulk_nonce' );
		?>
		<fieldset class="inline-edit-col-right nim-bulk-field">
			<div class="inline-edit-col">
				<label>
					<span class="title"><?php esc_html_e( 'Search Engines', 'noindex-manager' ); ?></span>
					<select name="nim_bulk_noindex">
						<option value=""><?php esc_html_e( '— No change —', 'noindex-manager' ); ?></option>
						<option value="1"><?php esc_html_e( 'Hide (noindex)', 'noindex-manager' ); ?></option>
						<option value="0"><?php esc_html_e( 'Show (index)', 'noindex-manager' ); ?></option>
					</select>
				</label>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Save bulk edit values.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_bulk_edit( $post_id ) {
		if ( ! isset( $_POST['nim_bulk_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nim_bulk_nonce'] ) ), 'nim_bulk_edit' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['nim_bulk_noindex'] ) || '' === $_POST['nim_bulk_noindex'] ) {
			return;
		}

		$value = sanitize_text_field( wp_unslash( $_POST['nim_bulk_noindex'] ) );

		if ( '1' === $value ) {
			update_post_meta( $post_id, NIM_META_KEY, '1' );
		} elseif ( '0' === $value ) {
			delete_post_meta( $post_id, NIM_META_KEY );
		}
	}
}

new NIM_Post_List();
