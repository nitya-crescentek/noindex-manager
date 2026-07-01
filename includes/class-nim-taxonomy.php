<?php
/**
 * Taxonomy-level noindex control for NoIndex Manager.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NIM_Taxonomy
 */
class NIM_Taxonomy {

	/**
	 * Meta key for term noindex.
	 */
	const TERM_META_KEY = '_noindex_manager_term';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_hooks' ) );
	}

	/**
	 * Register hooks for configured taxonomies.
	 */
	public function register_hooks() {
		$settings = NIM_Settings::get_settings();

		if ( empty( $settings['taxonomy_control'] ) ) {
			return;
		}

		$taxonomies = (array) $settings['taxonomies'];

		foreach ( $taxonomies as $taxonomy ) {
			// Add field to "Add Term" form.
			add_action( "{$taxonomy}_add_form_fields", array( $this, 'render_add_form_field' ) );
			// Add field to "Edit Term" form.
			add_action( "{$taxonomy}_edit_form_fields", array( $this, 'render_edit_form_field' ) );
			// Save on term create.
			add_action( "created_{$taxonomy}", array( $this, 'save_term_meta' ) );
			// Save on term update.
			add_action( "edited_{$taxonomy}", array( $this, 'save_term_meta' ) );
			// Column in term list table.
			add_filter( "manage_edit-{$taxonomy}_columns", array( $this, 'add_term_column' ) );
			add_filter( "manage_{$taxonomy}_custom_column", array( $this, 'render_term_column' ), 10, 3 );
		}
	}

	/**
	 * Render the noindex field on the Add Term form.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public function render_add_form_field( $taxonomy ) {
		wp_nonce_field( 'nim_save_term_meta', 'nim_term_nonce' );
		?>
		<div class="form-field nim-term-field">
			<label for="nim_term_noindex">
				<?php esc_html_e( 'Search Engine Visibility', 'noindex-manager' ); ?>
			</label>
			<input type="checkbox" id="nim_term_noindex" name="nim_term_noindex" value="1">
			<p><?php esc_html_e( 'Check to hide all posts in this term from search engines (adds noindex meta tag to all posts in this term).', 'noindex-manager' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render the noindex field on the Edit Term form.
	 *
	 * @param WP_Term $term Term object.
	 */
	public function render_edit_form_field( $term ) {
		wp_nonce_field( 'nim_save_term_meta', 'nim_term_nonce' );
		$is_noindexed = (bool) get_term_meta( $term->term_id, self::TERM_META_KEY, true );
		?>
		<tr class="form-field nim-term-field-row">
			<th scope="row">
				<label for="nim_term_noindex">
					<?php esc_html_e( 'Search Engine Visibility', 'noindex-manager' ); ?>
				</label>
			</th>
			<td>
				<label>
					<input
						type="checkbox"
						id="nim_term_noindex"
						name="nim_term_noindex"
						value="1"
						<?php checked( $is_noindexed ); ?>
					>
					<?php esc_html_e( 'Hide posts in this term from search engines', 'noindex-manager' ); ?>
				</label>
				<p class="description">
					<?php esc_html_e( 'When enabled, all posts assigned to this term will receive a noindex meta tag in their <head>.', 'noindex-manager' ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save term meta.
	 *
	 * @param int $term_id Term ID.
	 */
	public function save_term_meta( $term_id ) {
		if ( ! isset( $_POST['nim_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nim_term_nonce'] ) ), 'nim_save_term_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		if ( ! empty( $_POST['nim_term_noindex'] ) && '1' === $_POST['nim_term_noindex'] ) {
			update_term_meta( $term_id, self::TERM_META_KEY, '1' );
		} else {
			delete_term_meta( $term_id, self::TERM_META_KEY );
		}
	}

	/**
	 * Add column to term list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_term_column( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'posts' === $key ) {
				$new['nim_noindex'] = sprintf(
					'<span class="dashicons dashicons-hidden nim-col-icon" title="%s"></span>',
					esc_attr__( 'Search Engine Visibility', 'noindex-manager' )
				);
			}
			$new[ $key ] = $label;
		}
		if ( ! array_key_exists( 'nim_noindex', $new ) ) {
			$new['nim_noindex'] = sprintf(
				'<span class="dashicons dashicons-hidden nim-col-icon" title="%s"></span>',
				esc_attr__( 'Search Engine Visibility', 'noindex-manager' )
			);
		}
		return $new;
	}

	/**
	 * Render term column cell.
	 *
	 * @param string $content     Existing content.
	 * @param string $column_name Column name.
	 * @param int    $term_id     Term ID.
	 * @return string
	 */
	public function render_term_column( $content, $column_name, $term_id ) {
		if ( 'nim_noindex' !== $column_name ) {
			return $content;
		}

		$is_noindexed = (bool) get_term_meta( $term_id, self::TERM_META_KEY, true );

		if ( $is_noindexed ) {
			return sprintf(
				'<span class="nim-term-status nim-term-status--noindexed" title="%s"><span class="dashicons dashicons-hidden" aria-hidden="true"></span></span>',
				esc_attr__( 'Posts in this term are hidden from search engines', 'noindex-manager' )
			);
		}

		return sprintf(
			'<span class="nim-term-status nim-term-status--indexed" title="%s"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></span>',
			esc_attr__( 'Posts in this term are visible to search engines', 'noindex-manager' )
		);
	}

	/**
	 * Check if a post should be noindexed because of one of its terms.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function post_has_noindexed_term( $post_id ) {
		$settings   = NIM_Settings::get_settings();

		if ( empty( $settings['taxonomy_control'] ) ) {
			return false;
		}

		$taxonomies = (array) $settings['taxonomies'];

		if ( empty( $taxonomies ) ) {
			return false;
		}

		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_the_terms( $post_id, $taxonomy );
			if ( ! $terms || is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				if ( get_term_meta( $term->term_id, self::TERM_META_KEY, true ) ) {
					return true;
				}
			}
		}

		return false;
	}
}

new NIM_Taxonomy();
