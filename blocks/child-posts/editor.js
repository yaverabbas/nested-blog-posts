( function ( blocks, element, blockEditor, components, serverSideRender, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'nested-blog-posts/child-posts', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = blockEditor.useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Child posts', 'nested-blog-posts' ) },
						el( components.TextControl, {
							label: __( 'Heading (optional)', 'nested-blog-posts' ),
							value: a.title,
							onChange: function ( v ) { props.setAttributes( { title: v } ); }
						} ),
						el( components.SelectControl, {
							label: __( 'Order', 'nested-blog-posts' ),
							value: a.order,
							options: [
								{ label: __( 'Newest first', 'nested-blog-posts' ), value: 'date' },
								{ label: __( 'Title A to Z', 'nested-blog-posts' ), value: 'title' },
								{ label: __( 'Menu order', 'nested-blog-posts' ), value: 'menu_order' }
							],
							onChange: function ( v ) { props.setAttributes( { order: v } ); }
						} ),
						el( components.RangeControl, {
							label: __( 'Levels to show', 'nested-blog-posts' ),
							value: a.depth,
							min: 1,
							max: 5,
							onChange: function ( v ) { props.setAttributes( { depth: v || 1 } ); }
						} ),
						el( components.TextControl, {
							label: __( 'Parent post ID (0 = this post)', 'nested-blog-posts' ),
							type: 'number',
							value: a.postId,
							onChange: function ( v ) { props.setAttributes( { postId: parseInt( v, 10 ) || 0 } ); }
						} )
					)
				),
				el( serverSideRender, {
					block: 'nested-blog-posts/child-posts',
					attributes: a,
					EmptyResponsePlaceholder: function () {
						return el( 'p', null, __( 'No published child posts yet. This list shows once a post has children.', 'nested-blog-posts' ) );
					}
				} )
			);
		},
		save: function () { return null; }
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.i18n
);
