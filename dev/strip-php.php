<?php
// Rewrites a PHP file without comments and with collapsed whitespace. The plugin header block is kept.
$file = $argv[1];
$src  = file_get_contents( $file );
$toks = token_get_all( $src );
$keep_ws = false;
foreach ( $toks as $t ) {
	if ( is_array( $t ) && T_START_HEREDOC === $t[0] ) {
		$keep_ws = true;
	}
}
$out = '';
foreach ( $toks as $t ) {
	if ( ! is_array( $t ) ) {
		$out .= $t;
		continue;
	}
	list( $id, $text ) = $t;
	if ( T_DOC_COMMENT === $id || T_COMMENT === $id ) {
		if ( false !== strpos( $text, 'Plugin Name:' ) ) {
			$out .= $text . "\n";
		} else {
			$out .= ( "\n" === substr( $text, -1 ) ) ? "\n" : ' ';
		}
		continue;
	}
	if ( T_WHITESPACE === $id && ! $keep_ws ) {
		$out .= false !== strpos( $text, "\n" ) && preg_match( '/\n\s*$/', $out ) ? '' : ' ';
		continue;
	}
	$out .= $text;
}
file_put_contents( $file, $out );
