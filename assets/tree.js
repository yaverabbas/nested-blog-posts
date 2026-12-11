( function () {
	var root = document.getElementById( 'wwhry-nbp-tree' );
	if ( ! root || ! window.wwhryNbpTree ) { return; }
	var cfg = window.wwhryNbpTree;
	var status = document.getElementById( 'wwhry-nbp-status' );
	var dragged = null;
	var timer = null;

	function rowOf( el ) { return el && el.closest ? el.closest( '.wwhry-row' ) : null; }
	function liOf( row ) { return row ? row.parentNode : null; }
	function clear() {
		root.querySelectorAll( '.over-child,.over-before,.over-after' ).forEach( function ( n ) {
			n.classList.remove( 'over-child', 'over-before', 'over-after' );
		} );
	}
	function zone( row, y ) {
		var r = row.getBoundingClientRect();
		var t = ( y - r.top ) / r.height;
		return t < 0.28 ? 'before' : ( t > 0.72 ? 'after' : 'child' );
	}

	root.addEventListener( 'dragstart', function ( e ) {
		var row = rowOf( e.target );
		if ( ! row ) { return; }
		dragged = liOf( row );
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData( 'text/plain', dragged.getAttribute( 'data-id' ) ); } catch ( err ) {}
	} );
	root.addEventListener( 'dragover', function ( e ) {
		var row = rowOf( e.target );
		if ( ! dragged || ! row ) { return; }
		var li = liOf( row );
		if ( li === dragged || dragged.contains( li ) ) { return; }
		e.preventDefault();
		clear();
		row.classList.add( 'over-' + zone( row, e.clientY ) );
	} );
	root.addEventListener( 'dragleave', function ( e ) {
		if ( ! root.contains( e.relatedTarget ) ) { clear(); }
	} );
	root.addEventListener( 'dragend', function () { clear(); dragged = null; } );
	root.addEventListener( 'drop', function ( e ) {
		var row = rowOf( e.target );
		if ( ! dragged || ! row ) { return; }
		var li = liOf( row );
		if ( li === dragged || dragged.contains( li ) ) { return; }
		e.preventDefault();
		var z = zone( row, e.clientY );
		clear();
		if ( z === 'child' ) {
			var ul = li.querySelector( ':scope > ul' );
			if ( ! ul ) { ul = document.createElement( 'ul' ); li.appendChild( ul ); }
			ul.appendChild( dragged );
		} else if ( z === 'before' ) {
			li.parentNode.insertBefore( dragged, li );
		} else {
			li.parentNode.insertBefore( dragged, li.nextSibling );
		}
		// Remove empty lists left behind.
		root.querySelectorAll( 'ul' ).forEach( function ( u ) { if ( ! u.children.length && u !== root.firstElementChild ) { u.remove(); } } );
		dragged = null;
		save();
	} );

	function collect() {
		var items = [];
		( function walk( ul, parent ) {
			var i = 0;
			Array.prototype.forEach.call( ul.children, function ( li ) {
				if ( li.tagName !== 'LI' ) { return; }
				var id = parseInt( li.getAttribute( 'data-id' ), 10 );
				items.push( { id: id, parent: parent, order: i++ } );
				var sub = li.querySelector( ':scope > ul' );
				if ( sub ) { walk( sub, id ); }
			} );
		} )( root.querySelector( 'ul' ), 0 );
		return items;
	}

	function say( t ) { if ( status ) { status.textContent = t; } }

	function save() {
		var body = new URLSearchParams();
		body.set( 'action', 'wwhry_nbp_save_tree' );
		body.set( 'nonce', cfg.nonce );
		body.set( 'items', JSON.stringify( collect() ) );
		say( cfg.saving );
		fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				say( j && j.success ? cfg.saved : cfg.failed );
				clearTimeout( timer );
				timer = setTimeout( function () { say( '' ); }, 2500 );
			} )
			.catch( function () { say( cfg.failed ); } );
	}
} )();
