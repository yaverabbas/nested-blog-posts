<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extra features: admin list order, parent column and filter, breadcrumbs, child post lists.
 *
 * @since 1.1.0
 */
final class WWHRY_NBP_Features {

	/**
	 * Option: show the admin Posts list as a tree (WordPress default for hierarchical types).
	 */
	const OPTION_ADMIN_TREE = 'wwhry_nbp_admin_tree';

	/**
	 * Option: print BreadcrumbList structured data on nested posts.
	 */
	const OPTION_SCHEMA = 'wwhry_nbp_breadcrumb_schema';

	/**
	 * Option: 301 redirect old short URLs (/child/) to the nested URL (/parent/child/).
	 */
	const OPTION_REDIRECT = 'wwhry_nbp_redirect_short';

	/**
	 * Init hooks.
	 *
	 * @since 1.1.0
	 */
	public static function init() {
		add_filter( 'request', array( __CLASS__, 'admin_list_order' ), 20 );

		if ( is_admin() ) {
			add_filter( 'manage_post_posts_columns', array( __CLASS__, 'add_parent_column' ) );
			add_action( 'manage_post_posts_custom_column', array( __CLASS__, 'render_parent_column' ), 10, 2 );
			add_action( 'restrict_manage_posts', array( __CLASS__, 'render_level_filter' ), 10, 1 );
			add_action( 'pre_get_posts', array( __CLASS__, 'apply_level_filter' ) );
			add_filter( 'bulk_actions-edit-post', array( __CLASS__, 'add_bulk_action' ) );
			add_filter( 'handle_bulk_actions-edit-post', array( __CLASS__, 'handle_bulk_action' ), 10, 3 );
			add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );
		}

		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect_short_url' ), 1 );

		add_shortcode( 'nested_breadcrumbs', array( __CLASS__, 'shortcode_breadcrumbs' ) );
		add_shortcode( 'nested_child_posts', array( __CLASS__, 'shortcode_child_posts' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_breadcrumb_schema' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/**
	 * Register the Child Posts block (server rendered, no build step).
	 *
	 * @since 1.1.0
	 */
	public static function register_block() {
		register_block_type(
			WWHRY_NBP_DIR . 'blocks/child-posts',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Render the Child Posts block.
	 *
	 * @since 1.1.0
	 * @param array         $attrs   Block attributes.
	 * @param string        $content Content.
	 * @param WP_Block|null $block   Block.
	 * @return string
	 */
	public static function render_block( $attrs, $content = '', $block = null ) {
		$id = isset( $attrs['postId'] ) ? (int) $attrs['postId'] : 0;
		if ( ! $id && $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
			$id = (int) $block->context['postId'];
		}
		return self::shortcode_child_posts(
			array(
				'id'    => $id,
				'order' => isset( $attrs['order'] ) ? $attrs['order'] : 'date',
				'depth' => isset( $attrs['depth'] ) ? (int) $attrs['depth'] : 1,
				'title' => isset( $attrs['title'] ) ? $attrs['title'] : '',
			)
		);
	}

	/**
	 * Keep the admin Posts list in normal WordPress order (newest first, paged)
	 * unless the site owner turned on the tree view.
	 *
	 * Hierarchical post types are listed by menu order and title, all on one page.
	 * That hides new posts and is slow on large blogs.
	 *
	 * @since 1.1.0
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function admin_list_order( $vars ) {
		if ( ! is_admin() || 1 === (int) get_option( self::OPTION_ADMIN_TREE, 0 ) ) {
			return $vars;
		}

		global $pagenow;
		if ( 'edit.php' !== $pagenow ) {
			return $vars;
		}

		$type = isset( $vars['post_type'] ) ? $vars['post_type'] : 'post';
		if ( 'post' !== $type || ! isset( $vars['orderby'] ) || 'menu_order title' !== $vars['orderby'] ) {
			return $vars;
		}

		$per_page = (int) get_user_option( 'edit_post_per_page' );
		if ( $per_page < 1 ) {
			$per_page = 20;
		}
		/** This filter is documented in wp-admin/includes/post.php */
		$per_page = (int) apply_filters( 'edit_posts_per_page', $per_page, 'post' );

		$vars['orderby']        = 'date';
		$vars['order']          = 'DESC';
		$vars['posts_per_page'] = $per_page;
		unset( $vars['posts_per_archive_page'], $vars['fields'] );

		return $vars;
	}

	/**
	 * Add "Make top-level" to the bulk actions on the Posts list.
	 *
	 * @since 1.1.0
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function add_bulk_action( $actions ) {
		$actions['wwhry_nbp_top'] = __( 'Remove parent (make top-level)', 'nested-blog-posts' );
		return $actions;
	}

	/**
	 * Handle the bulk action.
	 *
	 * @since 1.1.0
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Post IDs.
	 * @return string
	 */
	public static function handle_bulk_action( $redirect, $action, $ids ) {
		if ( 'wwhry_nbp_top' !== $action ) {
			return $redirect;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id && current_user_can( 'edit_post', $id ) && wp_update_post( array( 'ID' => $id, 'post_parent' => 0 ) ) ) {
				$done++;
			}
		}
		return add_query_arg( 'wwhry_nbp_done', $done, $redirect );
	}

	/**
	 * Notice after the bulk action.
	 *
	 * @since 1.1.0
	 */
	public static function bulk_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( ! isset( $_GET['wwhry_nbp_done'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$n = absint( wp_unslash( $_GET['wwhry_nbp_done'] ) );
		/* translators: %d: number of posts. */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d post is now top-level.', '%d posts are now top-level.', $n, 'nested-blog-posts' ), $n ) ) . '</p></div>';
	}

	/**
	 * Redirect an old short URL (/child/) to the nested URL, when enabled.
	 *
	 * @since 1.1.0
	 */
	public static function maybe_redirect_short_url() {
		if ( 1 !== (int) get_option( self::OPTION_REDIRECT, 0 ) || ! is_singular( 'post' ) || is_preview() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! $post->post_parent ) {
			return;
		}
		$target = get_permalink( $post );
		if ( ! $target ) {
			return;
		}
		// Compare paths relative to the site root, so sites in a sub folder work too.
		$home     = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$want     = trim( (string) wp_parse_url( $target, PHP_URL_PATH ), '/' );
		$req_path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
		if ( '' !== $home ) {
			$want     = ( 0 === strpos( $want, $home . '/' ) ) ? substr( $want, strlen( $home ) + 1 ) : $want;
			$req_path = ( 0 === strpos( $req_path, $home . '/' ) ) ? substr( $req_path, strlen( $home ) + 1 ) : $req_path;
		}
		if ( '' === $req_path || $req_path === $want || false !== strpos( $req_path, '/' ) ) {
			return;
		}
		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * Add a Parent column to the Posts list.
	 *
	 * @since 1.1.0
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_parent_column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['wwhry_nbp_parent'] = __( 'Parent', 'nested-blog-posts' );
			}
		}
		if ( ! isset( $out['wwhry_nbp_parent'] ) ) {
			$out['wwhry_nbp_parent'] = __( 'Parent', 'nested-blog-posts' );
		}
		return $out;
	}

	/**
	 * Render the Parent column.
	 *
	 * @since 1.1.0
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function render_parent_column( $column, $post_id ) {
		if ( 'wwhry_nbp_parent' !== $column ) {
			return;
		}
		$parent_id = (int) wp_get_post_parent_id( $post_id );
		if ( ! $parent_id ) {
			echo '<span class="description">' . esc_html__( 'None', 'nested-blog-posts' ) . '</span>';
			return;
		}
		$url = add_query_arg(
			array(
				'post_type'        => 'post',
				'wwhry_nbp_parent' => $parent_id,
			),
			admin_url( 'edit.php' )
		);
		printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( get_the_title( $parent_id ) ) );
	}

	/**
	 * Dropdown above the Posts list: all, top-level only, child posts only.
	 *
	 * @since 1.1.0
	 * @param string $post_type Current post type.
	 */
	public static function render_level_filter( $post_type ) {
		if ( 'post' !== $post_type ) {
			return;
		}
		$current = self::get_level();
		$choices = array(
			''      => __( 'All levels', 'nested-blog-posts' ),
			'top'   => __( 'Top-level posts', 'nested-blog-posts' ),
			'child' => __( 'Child posts', 'nested-blog-posts' ),
		);
		echo '<label class="screen-reader-text" for="wwhry-nbp-level">' . esc_html__( 'Filter by level', 'nested-blog-posts' ) . '</label>';
		echo '<select name="wwhry_nbp_level" id="wwhry-nbp-level">';
		foreach ( $choices as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
		$parent = self::get_parent_filter();
		if ( $parent ) {
			printf( '<input type="hidden" name="wwhry_nbp_parent" value="%d" />', (int) $parent );
		}
	}

	/**
	 * Apply the level and parent filters to the admin Posts list.
	 *
	 * @since 1.1.0
	 * @param WP_Query $query Query.
	 */
	public static function apply_level_filter( $query ) {
		global $pagenow;
		if ( ! $query->is_main_query() || 'edit.php' !== $pagenow ) {
			return;
		}
		$type = $query->get( 'post_type' );
		if ( $type && 'post' !== $type ) {
			return;
		}

		$parent = self::get_parent_filter();
		if ( $parent ) {
			$query->set( 'post_parent', $parent );
			return;
		}

		$level = self::get_level();
		if ( 'top' === $level ) {
			$query->set( 'post_parent', 0 );
		} elseif ( 'child' === $level ) {
			$query->set( 'post_parent__not_in', array( 0 ) );
		}
	}

	/**
	 * Read the level filter from the request.
	 *
	 * @return string
	 */
	private static function get_level() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		$level = isset( $_GET['wwhry_nbp_level'] ) ? sanitize_key( wp_unslash( $_GET['wwhry_nbp_level'] ) ) : '';
		return in_array( $level, array( 'top', 'child' ), true ) ? $level : '';
	}

	/**
	 * Read the parent filter from the request.
	 *
	 * @return int
	 */
	private static function get_parent_filter() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		return isset( $_GET['wwhry_nbp_parent'] ) ? absint( wp_unslash( $_GET['wwhry_nbp_parent'] ) ) : 0;
	}

	/**
	 * Ancestor posts of a post, top first.
	 *
	 * @since 1.1.0
	 * @param WP_Post $post Post.
	 * @return WP_Post[]
	 */
	public static function ancestors( $post ) {
		$out = array();
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $id ) {
			$p = get_post( $id );
			if ( $p && 'post' === $p->post_type && 'publish' === $p->post_status ) {
				$out[] = $p;
			}
		}
		return $out;
	}

	/**
	 * Breadcrumb items for a post: home, ancestors, the post.
	 *
	 * @since 1.1.0
	 * @param WP_Post $post Post.
	 * @return array List of array( 'name' => string, 'url' => string ).
	 */
	public static function breadcrumb_items( $post ) {
		$items = array(
			array(
				'name' => __( 'Home', 'nested-blog-posts' ),
				'url'  => home_url( '/' ),
			),
		);
		foreach ( self::ancestors( $post ) as $p ) {
			$items[] = array(
				'name' => get_the_title( $p ),
				'url'  => get_permalink( $p ),
			);
		}
		$items[] = array(
			'name' => get_the_title( $post ),
			'url'  => get_permalink( $post ),
		);
		/**
		 * Filter breadcrumb items.
		 *
		 * @since 1.1.0
		 * @param array   $items Items.
		 * @param WP_Post $post  Post.
		 */
		return apply_filters( 'wwhry_nbp_breadcrumb_items', $items, $post );
	}

	/**
	 * [nested_breadcrumbs separator="/"]
	 *
	 * @since 1.1.0
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_breadcrumbs( $atts ) {
		$atts = shortcode_atts( array( 'separator' => '/' ), $atts, 'nested_breadcrumbs' );
		$post = get_post();
		if ( ! $post || 'post' !== $post->post_type ) {
			return '';
		}
		$items = self::breadcrumb_items( $post );
		$last  = count( $items ) - 1;
		$parts = array();
		foreach ( $items as $i => $item ) {
			$parts[] = ( $i === $last )
				? '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>'
				: '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
		}
		$sep = ' <span class="wwhry-nbp-sep" aria-hidden="true">' . esc_html( $atts['separator'] ) . '</span> ';
		return '<nav class="wwhry-nbp-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'nested-blog-posts' ) . '">' . implode( $sep, $parts ) . '</nav>';
	}

	/**
	 * [nested_child_posts order="date" depth="1" title="In this series"]
	 *
	 * Lists the published child posts of the current post (or of id="123").
	 *
	 * @since 1.1.0
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_child_posts( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'order' => 'date',
				'depth' => 1,
				'title' => '',
			),
			$atts,
			'nested_child_posts'
		);
		$parent_id = $atts['id'] ? absint( $atts['id'] ) : get_the_ID();
		if ( ! $parent_id ) {
			return '';
		}
		$orderby = in_array( $atts['order'], array( 'date', 'title', 'menu_order' ), true ) ? $atts['order'] : 'date';
		$depth   = max( 1, min( 5, absint( $atts['depth'] ) ) );
		$list    = self::child_list( $parent_id, $orderby, $depth );
		if ( '' === $list ) {
			return '';
		}
		$head = $atts['title'] ? '<p class="wwhry-nbp-children-title"><strong>' . esc_html( $atts['title'] ) . '</strong></p>' : '';
		return '<div class="wwhry-nbp-children">' . $head . $list . '</div>';
	}

	/**
	 * Build a nested list of child posts.
	 *
	 * @param int    $parent_id Parent ID.
	 * @param string $orderby   Order.
	 * @param int    $depth     Levels left.
	 * @return string
	 */
	public static function child_list( $parent_id, $orderby, $depth ) {
		$children = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post_parent'         => $parent_id,
				'orderby'             => $orderby,
				'order'               => 'date' === $orderby ? 'DESC' : 'ASC',
				'suppress_filters'    => false,
				'numberposts'         => 100,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		if ( empty( $children ) ) {
			return '';
		}
		$html = '<ul>';
		foreach ( $children as $child ) {
			$html .= '<li><a href="' . esc_url( get_permalink( $child ) ) . '">' . esc_html( get_the_title( $child ) ) . '</a>';
			if ( $depth > 1 ) {
				$html .= self::child_list( $child->ID, $orderby, $depth - 1 );
			}
			$html .= '</li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Print BreadcrumbList structured data on nested single posts (opt-in).
	 *
	 * @since 1.1.0
	 */
	public static function print_breadcrumb_schema() {
		if ( 1 !== (int) get_option( self::OPTION_SCHEMA, 0 ) || ! is_singular( 'post' ) ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! $post->post_parent ) {
			return;
		}
		$list = array();
		foreach ( self::breadcrumb_items( $post ) as $i => $item ) {
			$list[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => wp_strip_all_tags( $item['name'] ),
				'item'     => $item['url'],
			);
		}
		$data = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $list,
		);
		wp_print_inline_script_tag( wp_json_encode( $data ), array( 'type' => 'application/ld+json' ) );
	}
}
