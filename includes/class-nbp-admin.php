<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings for Nested Blog Posts.
 *
 * @since 1.0.0
 */
final class WWHRY_NBP_Admin {

	/**
	 * Init admin hooks.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_settings_styles' ) );
	}

	/**
	 * Enqueue styles only on the plugin settings page (no raw <style> tags).
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix Current admin page hook.
	 */
	public static function enqueue_settings_styles( $hook_suffix ) {
		if ( $hook_suffix !== 'settings_page_nested-blog-posts' ) {
			return;
		}
		$handle = 'wwhry-nbp-admin-settings';
		wp_register_style( $handle, false, array(), WWHRY_NBP_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, '.wwhry-nbp-tips-list{list-style:disc;padding-left:20px;}' );
	}

	/**
	 * Add settings page.
	 *
	 * @since 1.0.0
	 */
	public static function add_menu() {
		add_options_page(
			__( 'Nested Blog Posts', 'nested-blog-posts' ),
			__( 'Nested Blog Posts', 'nested-blog-posts' ),
			'manage_options',
			'nested-blog-posts',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register settings using Settings API.
	 *
	 * @since 1.0.0
	 */
	public static function register_settings() {
		register_setting(
			'wwhry_nbp_settings',
			WWHRY_NBP_Plugin::OPTION_ENABLED,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_enabled' ),
				'default'           => 1,
			)
		);

		register_setting(
			'wwhry_nbp_settings',
			WWHRY_NBP_Features::OPTION_ADMIN_TREE,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => 0,
			)
		);

		register_setting(
			'wwhry_nbp_settings',
			WWHRY_NBP_Features::OPTION_SCHEMA,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => 0,
			)
		);

		register_setting(
			'wwhry_nbp_settings',
			WWHRY_NBP_Features::OPTION_REDIRECT,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => 0,
			)
		);

		add_settings_section(
			'wwhry_nbp_main',
			__( 'Settings', 'nested-blog-posts' ),
			array( __CLASS__, 'render_section_intro' ),
			'nested-blog-posts'
		);

		add_settings_field(
			'wwhry_nbp_enabled',
			__( 'Enable hierarchical posts for blog posts', 'nested-blog-posts' ),
			array( __CLASS__, 'render_enabled_field' ),
			'nested-blog-posts',
			'wwhry_nbp_main'
		);

		add_settings_field(
			'wwhry_nbp_admin_tree',
			__( 'Admin Posts list', 'nested-blog-posts' ),
			array( __CLASS__, 'render_checkbox_field' ),
			'nested-blog-posts',
			'wwhry_nbp_main',
			array(
				'option' => WWHRY_NBP_Features::OPTION_ADMIN_TREE,
				'label'  => __( 'Show posts as a parent and child tree', 'nested-blog-posts' ),
				'help'   => __( 'Off (recommended): newest posts first, like normal WordPress. On: tree order by menu order and title, all posts on one page.', 'nested-blog-posts' ),
			)
		);

		add_settings_field(
			'wwhry_nbp_redirect_short',
			__( 'Old short URLs', 'nested-blog-posts' ),
			array( __CLASS__, 'render_checkbox_field' ),
			'nested-blog-posts',
			'wwhry_nbp_main',
			array(
				'option' => WWHRY_NBP_Features::OPTION_REDIRECT,
				'label'  => __( 'Redirect /child/ to /parent/child/ (301)', 'nested-blog-posts' ),
				'help'   => __( 'Keeps old links and search rankings working after you give a post a parent.', 'nested-blog-posts' ),
			)
		);

		add_settings_field(
			'wwhry_nbp_breadcrumb_schema',
			__( 'Breadcrumb structured data', 'nested-blog-posts' ),
			array( __CLASS__, 'render_checkbox_field' ),
			'nested-blog-posts',
			'wwhry_nbp_main',
			array(
				'option' => WWHRY_NBP_Features::OPTION_SCHEMA,
				'label'  => __( 'Add BreadcrumbList schema to child posts', 'nested-blog-posts' ),
				'help'   => __( 'Leave off if your SEO plugin already outputs breadcrumb schema.', 'nested-blog-posts' ),
			)
		);
	}

	/**
	 * Sanitize checkbox and mark rewrites for flush if changed.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function sanitize_enabled( $value ) {
		$new = empty( $value ) ? 0 : 1;
		$old = (int) get_option( WWHRY_NBP_Plugin::OPTION_ENABLED, 1 );

		if ( $new !== $old ) {
			update_option( WWHRY_NBP_Plugin::OPTION_NEEDS_FLUSH, 1, false );
		}

		return $new;
	}

	/**
	 * Sanitize a 0/1 checkbox.
	 *
	 * @since 1.1.0
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function sanitize_checkbox( $value ) {
		return empty( $value ) ? 0 : 1;
	}

	/**
	 * Render a checkbox field.
	 *
	 * @since 1.1.0
	 * @param array $args Field args.
	 */
	public static function render_checkbox_field( $args ) {
		$value = (int) get_option( $args['option'], 0 );
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $args['option'] ); ?>" value="1" <?php checked( 1, $value ); ?> />
			<?php echo esc_html( $args['label'] ); ?>
		</label>
		<p class="description"><?php echo esc_html( $args['help'] ); ?></p>
		<?php
	}

	/**
	 * Section intro.
	 *
	 * @since 1.0.0
	 */
	public static function render_section_intro() {
		echo '<p>' . esc_html__( 'Enable or disable parent/child hierarchy and nested permalinks for standard blog posts (Post post type).', 'nested-blog-posts' ) . '</p>';
	}

	/**
	 * Render enabled checkbox.
	 *
	 * @since 1.0.0
	 */
	public static function render_enabled_field() {
		$enabled = (int) get_option( WWHRY_NBP_Plugin::OPTION_ENABLED, 1 );
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( WWHRY_NBP_Plugin::OPTION_ENABLED ); ?>" value="1" <?php checked( 1, $enabled ); ?> />
			<?php echo esc_html__( 'Enabled', 'nested-blog-posts' ); ?>
		</label>
		<p class="description">
			<?php echo esc_html__( 'When enabled, Posts can be assigned Parents (like Pages) and will use nested URLs like /parent/child/.', 'nested-blog-posts' ); ?>
		</p>
		<?php
	}

	/**
	 * Render settings page.
	 *
	 * @since 1.0.0
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Nested Blog Posts', 'nested-blog-posts' ); ?></h1>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'wwhry_nbp_settings' );
				do_settings_sections( 'nested-blog-posts' );
				submit_button();
				?>
			</form>

			<hr />

			<h2><?php echo esc_html__( 'How to use', 'nested-blog-posts' ); ?></h2>
			<ol>
				<li><?php echo esc_html__( 'Install and activate the plugin.', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'Go to Settings → Nested Blog Posts and make sure it is Enabled.', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'Create a Parent Post (a normal blog post).', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'Create a Child Post and, in the editor sidebar, set Parent to your parent post.', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'For deeper nesting, set a post’s Parent to the previous child (creates /parent/child/grandchild/).', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'After enabling/disabling the feature, WordPress will refresh rewrite rules automatically.', 'nested-blog-posts' ); ?></li>
			</ol>

			<h2><?php echo esc_html__( 'Shortcodes', 'nested-blog-posts' ); ?></h2>
			<ul class="wwhry-nbp-tips-list">
				<li><code>[nested_breadcrumbs]</code> <?php echo esc_html__( 'Shows Home, the parent posts and the current post as links.', 'nested-blog-posts' ); ?></li>
				<li><code>[nested_child_posts]</code> <?php echo esc_html__( 'Lists the child posts of the current post. Options: order="date|title|menu_order", depth="1-5", title="In this series", id="123".', 'nested-blog-posts' ); ?></li>
			</ul>

			<h3><?php echo esc_html__( 'Newbie tips', 'nested-blog-posts' ); ?></h3>
			<ul class="wwhry-nbp-tips-list">
				<li><?php echo esc_html__( 'If you do not see the Parent dropdown, refresh the editor and make sure the feature is Enabled.', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'Avoid using the same slugs as Pages (e.g., /about/) to prevent URL conflicts.', 'nested-blog-posts' ); ?></li>
				<li><?php echo esc_html__( 'If you change the Parent of a post, its URL will change too. Consider redirects for SEO.', 'nested-blog-posts' ); ?></li>
			</ul>
		</div>
		<?php
	}
}
