<?php

define( 'ABSPATH', __DIR__ );
require_once dirname( __DIR__ ) . '/src/validate.php';

$failures = array();

$cases = array(
	array( null, 0, 100, 50, 50 ),
	array( '', 0, 100, 50, 50 ),
	array( 'invalid', 0, 100, 50, 50 ),
	array( NAN, 0, 100, 50, 50 ),
	array( INF, 0, 100, 50, 50 ),
	array( -20, 0, 100, 50, 0 ),
	array( 120, 0, 100, 50, 100 ),
	array( -20, 24, 96, 44, 24 ),
	array( 120, 24, 96, 44, 96 ),
	array( -20, 1, 12, 3, 1 ),
	array( 120, 1, 12, 3, 12 ),
);

foreach ( $cases as $case ) {
	$actual = playfulsparkle_before_after_slider_clamp_number( $case[0], $case[1], $case[2], $case[3] );
	if ( (float) $actual !== (float) $case[4] ) {
		$failures[] = sprintf(
			'Expected %s, received %s',
			(string) $case[4],
			(string) $actual
		);
	}
}

if ( $failures ) {
	fwrite( STDERR, implode( PHP_EOL, $failures ) . PHP_EOL );
	exit( 1 );
}

echo "PHP validation tests passed: " . count( $cases ) . " cases\n";
