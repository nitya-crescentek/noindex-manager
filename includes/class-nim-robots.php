<?php
/**
 * Frontend robots meta tag output for NoIndex Manager.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NIM_Robots
 */
class NIM_Robots {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Priority 1 to run before most SEO plugins (which typically hook at 1–5).
		add_action( 'wp_head', array( $this, 'output_robots_meta' ), 1 );
	}

	/**
	 * Output the robots meta tag if this post/page should be noindexed.
	 */
	public function output_robots_meta() {
		if ( ! is_singular() ) {
			return;
		}

		$post_id  = get_the_ID();
		$settings = NIM_Settings::get_settings();

		if ( ! $post_id ) {
			return;
		}

		$should_noindex = $this->should_noindex( $post_id, $settings );

		if ( ! $should_noindex ) {
			return;
		}

		$directive = sanitize_text_field( $settings['robots_default'] );
		$allowed   = array( 'noindex', 'noindex,nofollow' );

		if ( ! in_array( $directive, $allowed, true ) ) {
			$directive = 'noindex';
		}

		printf(
			"\n<meta name=\"robots\" content=\"%s\">\n",
			esc_attr( $directive )
		);
	}

	/**
	 * Determine if a post should be noindexed, checking all conditions.
	 *
	 * @param int   $post_id  Post ID.
	 * @param array $settings Plugin settings.
	 * @return bool
	 */
	private function should_noindex( $post_id, $settings ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return false;
		}

		// 1. Check per-post meta.
		if ( get_post_meta( $post_id, NIM_META_KEY, true ) ) {
			return true;
		}

		// 2. Check if the post type is even managed.
		$post_types = (array) $settings['post_types'];
		if ( ! in_array( $post->post_type, $post_types, true ) ) {
			// Post type not managed — only apply if a taxonomy rule fires.
			return NIM_Taxonomy::post_has_noindexed_term( $post_id );
		}

		// 3. Auto-noindex password-protected posts.
		if ( ! empty( $settings['auto_noindex_private'] ) && ! empty( $post->post_password ) ) {
			return true;
		}

		// 4. Check taxonomy-level noindex.
		if ( NIM_Taxonomy::post_has_noindexed_term( $post_id ) ) {
			return true;
		}

		return false;
	}
}

new NIM_Robots();
