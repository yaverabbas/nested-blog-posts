<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post tree (drag and drop), hierarchy tools, sibling and prev/next links, tree shortcode.
 *
 * @since 1.1.0
 */
final class WWHRY_NBP_Tools {

	const CAP = 'edit_others_posts';

	/**
	 * Init hooks.
	 *
	 * @since 1.1.0
	 */
	public static function init() {
		add_shortcode( 'nested_siblings', array( __CLASS__, 'shortcode_siblings' ) );
		add_shortcode( 'nested_prev_next', array( __CLASS__, 'shortcode_prev_next' ) );
		add_shortcode( 'nested_tree', array( __CLASS__, 'shortcode_tree' ) );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'add_menus' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			add_action( 'wp_ajax_wwhry_nbp_save_tree', array( __CLASS__, 'ajax_save_tree' ) );
			add_action( 'admin_post_wwhry_nbp_export', array( __CLASS__, 'handle_export' ) );
			add_action( 'admin_post_wwhry_nbp_import', array( __CLASS__, 'handle_import' ) );
			add_action( 'admin_post_wwhry_nbp_rebuild', array( __CLASS__, 'handle_rebuild' ) );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Front end: siblings, previous and next, tree
	 * ------------------------------------------------------------------ */

	/**
	 * [nested_siblings title="Also in this series" limit="20"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_siblings( $atts ) {
		$atts = shortcode_atts(
			array(
				'title' => '',
				'limit' => 20,
			),
			$atts,
			'nested_siblings'
		);
		$post = get_post();
		if ( ! $post || 'post' !== $post->post_type ) {
			return '';
		}
		$list = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post_parent'         => (int) $post->post_parent,
				'post__not_in'        => array( $post->ID ),
				'orderby'             => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'numberposts'         => max( 1, min( 100, absint( $atts['limit'] ) ) ),
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		if ( empty( $list ) ) {
			return '';
		}
		$html = '<div class="wwhry-nbp-siblings">';
		if ( $atts['title'] ) {
			$html .= '<p class="wwhry-nbp-siblings-title"><strong>' . esc_html( $atts['title'] ) . '</strong></p>';
		}
		$html .= '<ul>';
		foreach ( $list as $p ) {
			$html .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
		}
		return $html . '</ul></div>';
	}

	/**
	 * [nested_prev_next] Previous and next post under the same parent, in tree order.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_prev_next( $atts ) {
		unset( $atts );
		$post = get_post();
		if ( ! $post || 'post' !== $post->post_type || ! $post->post_parent ) {
			return '';
		}
		$ids = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post_parent'         => (int) $post->post_parent,
				'orderby'             => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
				),
				'fields'              => 'ids',
				'numberposts'         => 500,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$pos = array_search( $post->ID, $ids, true );
		if ( false === $pos ) {
			return '';
		}
		$prev = $pos > 0 ? $ids[ $pos - 1 ] : 0;
		$next = isset( $ids[ $pos + 1 ] ) ? $ids[ $pos + 1 ] : 0;
		if ( ! $prev && ! $next ) {
			return '';
		}
		$html = '<nav class="wwhry-nbp-prevnext" aria-label="' . esc_attr__( 'Previous and next in series', 'nested-blog-posts' ) . '" style="display:flex;justify-content:space-between;gap:1em;">';
		$html .= $prev ? '<a rel="prev" href="' . esc_url( get_permalink( $prev ) ) . '">&larr; ' . esc_html( get_the_title( $prev ) ) . '</a>' : '<span></span>';
		$html .= $next ? '<a rel="next" href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( get_the_title( $next ) ) . ' &rarr;</a>' : '<span></span>';
		return $html . '</nav>';
	}

	/**
	 * [nested_tree root="0" depth="3" title=""] Whole tree below a post (0 = all top-level posts).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_tree( $atts ) {
		$atts = shortcode_atts(
			array(
				'root'  => 0,
				'depth' => 3,
				'title' => '',
			),
			$atts,
			'nested_tree'
		);
		$depth = max( 1, min( 6, absint( $atts['depth'] ) ) );
		$list  = WWHRY_NBP_Features::child_list( absint( $atts['root'] ), 'menu_order', $depth );
		if ( '' === $list ) {
			return '';
		}
		$head = $atts['title'] ? '<p class="wwhry-nbp-tree-title"><strong>' . esc_html( $atts['title'] ) . '</strong></p>' : '';
		return '<div class="wwhry-nbp-tree">' . $head . $list . '</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Admin pages
	 * ------------------------------------------------------------------ */

	/**
	 * Add submenus under Posts.
	 */
	public static function add_menus() {
		add_posts_page( __( 'Post tree', 'nested-blog-posts' ), __( 'Post tree', 'nested-blog-posts' ), self::CAP, 'wwhry-nbp-tree', array( __CLASS__, 'render_tree_page' ) );
		add_posts_page( __( 'Hierarchy tools', 'nested-blog-posts' ), __( 'Hierarchy tools', 'nested-blog-posts' ), 'manage_options', 'wwhry-nbp-tools', array( __CLASS__, 'render_tools_page' ) );
	}

	/**
	 * Load the tree script on the tree page only.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function enqueue( $hook ) {
		if ( 'posts_page_wwhry-nbp-tree' !== $hook ) {
			return;
		}
		wp_enqueue_script( 'wwhry-nbp-tree', WWHRY_NBP_URL . 'assets/tree.js', array(), WWHRY_NBP_VERSION, true );
		wp_localize_script(
			'wwhry-nbp-tree',
			'wwhryNbpTree',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wwhry_nbp_tree' ),
				'saving'  => __( 'Saving...', 'nested-blog-posts' ),
				'saved'   => __( 'Saved', 'nested-blog-posts' ),
				'failed'  => __( 'Could not save. Reload and try again.', 'nested-blog-posts' ),
			)
		);
		wp_register_style( 'wwhry-nbp-tree', false, array(), WWHRY_NBP_VERSION );
		wp_enqueue_style( 'wwhry-nbp-tree' );
		wp_add_inline_style(
			'wwhry-nbp-tree',
			'#wwhry-nbp-tree,#wwhry-nbp-tree ul{list-style:none;margin:0;padding-left:0}#wwhry-nbp-tree ul{padding-left:28px}' .
			'#wwhry-nbp-tree li{margin:0}.wwhry-row{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #c3c4c7;border-radius:3px;padding:7px 10px;margin:4px 0;cursor:grab}' .
			'.wwhry-row .grip{color:#8c8f94;letter-spacing:-2px}.wwhry-row .st{margin-left:auto;color:#646970;font-size:12px}' .
			'.wwhry-row.over-child{outline:2px solid #2271b1;background:#f0f6fc}.wwhry-row.over-before{box-shadow:0 -3px 0 #2271b1}.wwhry-row.over-after{box-shadow:0 3px 0 #2271b1}' .
			'#wwhry-nbp-status{margin-left:12px;color:#646970}'
		);
	}

	/**
	 * All editable posts grouped by parent id.
	 *
	 * @return array
	 */
	private static function posts_by_parent() {
		$posts = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'numberposts'         => 2000,
				'orderby'             => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'suppress_filters'    => true,
			)
		);
		$by = array();
		foreach ( $posts as $p ) {
			$by[ (int) $p->post_parent ][] = $p;
		}
		return $by;
	}

	/**
	 * Print one level of the tree.
	 *
	 * @param array $by     Posts by parent.
	 * @param int   $parent Parent id.
	 * @param int   $guard  Depth guard.
	 */
	private static function print_level( $by, $parent, $guard = 0 ) {
		if ( empty( $by[ $parent ] ) || $guard > 20 ) {
			return;
		}
		echo '<ul>';
		foreach ( $by[ $parent ] as $p ) {
			$edit = get_edit_post_link( $p->ID );
			echo '<li data-id="' . (int) $p->ID . '"><div class="wwhry-row" draggable="true"><span class="grip" aria-hidden="true">&#8942;&#8942;</span>';
			echo '<a href="' . esc_url( (string) $edit ) . '">' . esc_html( get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'nested-blog-posts' ) ) . '</a>';
			echo '<span class="st">' . esc_html( get_post_status_object( $p->post_status )->label ) . '</span></div>';
			self::print_level( $by, (int) $p->ID, $guard + 1 );
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Tree page.
	 */
	public static function render_tree_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$by = self::posts_by_parent();
		echo '<div class="wrap"><h1>' . esc_html__( 'Post tree', 'nested-blog-posts' ) . '<span id="wwhry-nbp-status" role="status" aria-live="polite"></span></h1>';
		echo '<p>' . esc_html__( 'Drag a post onto another post to make it a child. Drop on the top or bottom edge of a post to place it before or after. Changes save by themselves. Changing a parent changes the post URL.', 'nested-blog-posts' ) . '</p>';
		echo '<div id="wwhry-nbp-tree">';
		if ( empty( $by[0] ) ) {
			echo '<p>' . esc_html__( 'No posts yet.', 'nested-blog-posts' ) . '</p>';
		} else {
			self::print_level( $by, 0 );
		}
		echo '</div></div>';
	}

	/**
	 * Save the tree sent by the page: a flat list of { id, parent, order }.
	 */
	public static function ajax_save_tree() {
		check_ajax_referer( 'wwhry_nbp_tree', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and every value cast to int below.
		$raw  = isset( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : null;
		if ( ! is_array( $raw ) || count( $raw ) > 2000 ) {
			wp_send_json_error( 'bad data', 400 );
		}
		$parent_of = array();
		$order_of  = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['id'], $row['parent'], $row['order'] ) ) {
				wp_send_json_error( 'bad row', 400 );
			}
			$parent_of[ (int) $row['id'] ] = (int) $row['parent'];
			$order_of[ (int) $row['id'] ]  = (int) $row['order'];
		}
		// Reject cycles and parents outside the list.
		foreach ( $parent_of as $id => $parent ) {
			$seen = array( $id => true );
			$cur  = $parent;
			while ( $cur ) {
				if ( isset( $seen[ $cur ] ) || ! isset( $parent_of[ $cur ] ) ) {
					wp_send_json_error( 'invalid tree', 400 );
				}
				$seen[ $cur ] = true;
				$cur          = $parent_of[ $cur ];
			}
		}
		$changed = 0;
		foreach ( $parent_of as $id => $parent ) {
			$post = get_post( $id );
			if ( ! $post || 'post' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( (int) $post->post_parent !== $parent || (int) $post->menu_order !== $order_of[ $id ] ) {
				$res = wp_update_post(
					array(
						'ID'          => $id,
						'post_parent' => $parent,
						'menu_order'  => $order_of[ $id ],
					),
					true
				);
				if ( ! is_wp_error( $res ) ) {
					$changed++;
				}
			}
		}
		wp_send_json_success( array( 'changed' => $changed ) );
	}

	/* ------------------------------------------------------------------ *
	 * Hierarchy tools: check, rebuild permalinks, export, import
	 * ------------------------------------------------------------------ */

	/**
	 * Full slug path of a post, or '' on a broken chain.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	private static function path_of( $post ) {
		$parts = array( $post->post_name );
		$pid   = (int) $post->post_parent;
		$n     = 0;
		while ( $pid && $n < 100 ) {
			$p = get_post( $pid );
			if ( ! $p || 'post' !== $p->post_type ) {
				return '';
			}
			array_unshift( $parts, $p->post_name );
			$pid = (int) $p->post_parent;
			$n++;
		}
		return implode( '/', $parts );
	}

	/**
	 * Find problems in the hierarchy.
	 *
	 * @return string[] Messages.
	 */
	private static function check_hierarchy() {
		$posts = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'numberposts'      => 5000,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		$issues = array();
		$paths  = array();
		foreach ( $posts as $p ) {
			$title = get_the_title( $p ) ? get_the_title( $p ) : '#' . $p->ID;
			if ( (int) $p->post_parent && ( ! get_post( $p->post_parent ) || 'trash' === get_post_status( $p->post_parent ) ) ) {
				/* translators: %s: post title. */
				$issues[] = sprintf( __( '"%s" has a parent that is missing or in the trash.', 'nested-blog-posts' ), $title );
				continue;
			}
			$path = self::path_of( $p );
			if ( '' === $path ) {
				/* translators: %s: post title. */
				$issues[] = sprintf( __( '"%s" has a broken parent chain.', 'nested-blog-posts' ), $title );
				continue;
			}
			if ( 'publish' === $p->post_status ) {
				if ( isset( $paths[ $path ] ) ) {
					/* translators: %s: URL path. */
					$issues[] = sprintf( __( 'Two published posts share the URL path /%s/.', 'nested-blog-posts' ), $path );
				}
				$paths[ $path ] = true;
				$page           = get_page_by_path( $path, OBJECT, 'page' );
				if ( $page && 'publish' === $page->post_status ) {
					/* translators: %s: URL path. */
					$issues[] = sprintf( __( 'A published Page also uses /%s/. The Page wins.', 'nested-blog-posts' ), $path );
				}
			}
		}
		return $issues;
	}

	/**
	 * Tools page.
	 */
	public static function render_tools_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		$notice = isset( $_GET['wwhry_nbp_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['wwhry_nbp_msg'] ) ) : '';
		// phpcs:enable
		echo '<div class="wrap"><h1>' . esc_html__( 'Hierarchy tools', 'nested-blog-posts' ) . '</h1>';
		if ( $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
		}

		echo '<h2>' . esc_html__( 'Check and rebuild permalinks', 'nested-blog-posts' ) . '</h2>';
		$issues = self::check_hierarchy();
		if ( empty( $issues ) ) {
			echo '<p>' . esc_html__( 'No problems found in your post hierarchy.', 'nested-blog-posts' ) . '</p>';
		} else {
			echo '<ul style="list-style:disc;padding-left:20px">';
			foreach ( $issues as $i ) {
				echo '<li>' . esc_html( $i ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="wwhry_nbp_rebuild" />';
		wp_nonce_field( 'wwhry_nbp_rebuild' );
		submit_button( __( 'Rebuild permalinks', 'nested-blog-posts' ), 'secondary', 'submit', false );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Export hierarchy', 'nested-blog-posts' ) . '</h2>';
		echo '<p>' . esc_html__( 'Download a small file with every parent and child link, so you can restore it on another site or after a clean up.', 'nested-blog-posts' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="wwhry_nbp_export" />';
		wp_nonce_field( 'wwhry_nbp_export' );
		submit_button( __( 'Download hierarchy file', 'nested-blog-posts' ), 'secondary', 'submit', false );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Import hierarchy', 'nested-blog-posts' ) . '</h2>';
		echo '<p>' . esc_html__( 'Paste the contents of a hierarchy file. Posts are matched by their slug. Posts that are not found are skipped.', 'nested-blog-posts' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="wwhry_nbp_import" />';
		wp_nonce_field( 'wwhry_nbp_import' );
		echo '<p><label class="screen-reader-text" for="wwhry-nbp-json">' . esc_html__( 'Hierarchy file contents', 'nested-blog-posts' ) . '</label><textarea id="wwhry-nbp-json" name="json" rows="8" class="large-text code"></textarea></p>';
		submit_button( __( 'Import hierarchy', 'nested-blog-posts' ), 'primary', 'submit', false );
		echo '</form></div>';
	}

	/**
	 * Redirect back to the tools page with a message.
	 *
	 * @param string $msg Message.
	 */
	private static function back( $msg ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwhry-nbp-tools', 'wwhry_nbp_msg' => rawurlencode( $msg ) ), admin_url( 'edit.php' ) ) );
		exit;
	}

	/**
	 * Rebuild permalinks.
	 */
	public static function handle_rebuild() {
		check_admin_referer( 'wwhry_nbp_rebuild' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'nested-blog-posts' ), 403 );
		}
		flush_rewrite_rules( false );
		self::back( __( 'Permalinks rebuilt.', 'nested-blog-posts' ) );
	}

	/**
	 * Export the hierarchy as JSON.
	 */
	public static function handle_export() {
		check_admin_referer( 'wwhry_nbp_export' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'nested-blog-posts' ), 403 );
		}
		$posts = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'numberposts'      => 5000,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		$items = array();
		foreach ( $posts as $p ) {
			$parent  = $p->post_parent ? get_post( $p->post_parent ) : null;
			$items[] = array(
				'slug'       => $p->post_name,
				'path'       => self::path_of( $p ),
				'parent'     => $parent ? $parent->post_name : '',
				'menu_order' => (int) $p->menu_order,
			);
		}
		$out = array(
			'plugin'  => 'nested-blog-posts',
			'version' => WWHRY_NBP_VERSION,
			'items'   => $items,
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="nested-blog-posts-hierarchy.json"' );
		echo wp_json_encode( $out, JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}

	/**
	 * Import a hierarchy JSON.
	 */
	public static function handle_import() {
		check_admin_referer( 'wwhry_nbp_import' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'nested-blog-posts' ), 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and each value sanitized below.
		$data = isset( $_POST['json'] ) ? json_decode( wp_unslash( $_POST['json'] ), true ) : null;
		if ( ! is_array( $data ) || empty( $data['items'] ) || ! is_array( $data['items'] ) || count( $data['items'] ) > 5000 ) {
			self::back( __( 'That is not a valid hierarchy file.', 'nested-blog-posts' ) );
		}
		$ids = array();
		foreach ( $data['items'] as $row ) {
			if ( ! is_array( $row ) || empty( $row['slug'] ) ) {
				continue;
			}
			$slug = sanitize_title( $row['slug'] );
			$q    = get_posts(
				array(
					'name'             => $slug,
					'post_type'        => 'post',
					'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'numberposts'      => 1,
					'no_found_rows'    => true,
					'suppress_filters' => true,
				)
			);
			if ( $q ) {
				$ids[ $slug ] = (int) $q[0]->ID;
			}
		}
		$parents = array();
		$order   = array();
		foreach ( $data['items'] as $row ) {
			if ( ! is_array( $row ) || empty( $row['slug'] ) ) {
				continue;
			}
			$slug = sanitize_title( $row['slug'] );
			if ( ! isset( $ids[ $slug ] ) ) {
				continue;
			}
			$ps = ! empty( $row['parent'] ) ? sanitize_title( $row['parent'] ) : '';
			if ( $ps && ! isset( $ids[ $ps ] ) ) {
				$pq = get_posts(
					array(
						'name'             => $ps,
						'post_type'        => 'post',
						'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						'numberposts'      => 1,
						'no_found_rows'    => true,
						'suppress_filters' => true,
					)
				);
				if ( $pq ) {
					$ids[ $ps ] = (int) $pq[0]->ID;
				}
			}
			$parents[ $ids[ $slug ] ] = ( $ps && isset( $ids[ $ps ] ) ) ? $ids[ $ps ] : 0;
			$order[ $ids[ $slug ] ]   = isset( $row['menu_order'] ) ? (int) $row['menu_order'] : 0;
		}
		// Drop any link that would make a cycle.
		foreach ( $parents as $id => $pid ) {
			$seen = array( $id => true );
			$cur  = $pid;
			while ( $cur ) {
				if ( isset( $seen[ $cur ] ) ) {
					$parents[ $id ] = 0;
					break;
				}
				$seen[ $cur ] = true;
				$cur          = isset( $parents[ $cur ] ) ? $parents[ $cur ] : 0;
			}
		}
		$changed = 0;
		foreach ( $parents as $id => $pid ) {
			$post = get_post( $id );
			if ( $post && ( (int) $post->post_parent !== $pid || (int) $post->menu_order !== $order[ $id ] ) ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_parent' => $pid,
						'menu_order'  => $order[ $id ],
					)
				);
				$changed++;
			}
		}
		flush_rewrite_rules( false );
		/* translators: %d: number of posts. */
		self::back( sprintf( _n( 'Hierarchy imported. %d post updated.', 'Hierarchy imported. %d posts updated.', $changed, 'nested-blog-posts' ), $changed ) );
	}
}
