<?php
/**
 * Fika: one "Seasonal looks" drop-down in the WP admin top bar (owner, 4 Dec 2026).
 * The switches the seasonal snippets add to the top bar (Halloween look fika-hw, Christmas look fika-xm, Black Friday
 * deal fika-bf) are moved under one menu; hover or tap it and click a switch, exactly as before. Each switch stays
 * in its own snippet and works the same; this only moves them. The menu's title says which are on. A switch whose
 * snippet is off (or that hides itself, like Halloween after its end date) simply is not in the list.
 * Shown only to staff who can see the switches. Installed with the Code Snippets plugin.
 * Source: wordpress/snippets/fika-seasons-menu.php
 */

add_action( 'admin_bar_menu', function ( $bar ) {
	$items = array(
		'fika-hw' => array( 'fika_hw_on', 'Halloween' ),
		'fika-xm' => array( 'fika_xm_on', 'Christmas' ),
		'fika-bf' => array( 'fika_bf_on', 'Black Friday' ),
	);
	$found = array();
	foreach ( $items as $id => $it ) {
		$node = $bar->get_node( $id );
		if ( $node && empty( $node->parent ) ) {
			$found[ $id ] = $node;
		}
	}
	if ( ! $found ) {
		return;
	}
	$on = array();
	foreach ( $found as $id => $node ) {
		if ( get_option( $items[ $id ][0] ) ) {
			$on[] = $items[ $id ][1];
		}
	}
	$bar->add_node( array(
		'id'    => 'fika-seasons',
		'title' => '&#10024; Seasonal looks: ' . ( $on ? esc_html( implode( ', ', $on ) ) . ' ON' : 'all off' ),
		'href'  => false,
	) );
	foreach ( $found as $id => $node ) {
		$bar->remove_node( $id );
		$bar->add_node( array(
			'id'     => $id,
			'parent' => 'fika-seasons',
			'title'  => $node->title,
			'href'   => $node->href,
			'meta'   => (array) $node->meta,
		) );
	}
}, 200 );
