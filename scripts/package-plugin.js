'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const { spawnSync } = require( 'child_process' );

const root = path.resolve( __dirname, '..' );
const dist = path.join( root, 'dist' );
const pluginSlug = 'ps-before-after-slider';
const staging = path.join( dist, pluginSlug );
const archive = path.join( dist, `${ pluginSlug }.zip` );

// A release ZIP must never be created from an empty or partially built directory.
const requiredFiles = [
	'build/block.json',
	'build/index.js',
	'build/index.asset.php',
	'build/index.css',
	'build/style-index.css',
	'build/view.js',
	'build/view.asset.php',
	'build/render.php',
	'src/validate.php',
	'ps-before-after-slider.php',
	'readme.txt',
	'LICENSE',
];

const missingFiles = requiredFiles.filter(
	( entry ) => ! fs.existsSync( path.join( root, entry ) )
);

if ( missingFiles.length ) {
	process.stderr.write(
		'Cannot create a release ZIP. Required files are missing:\n' +
			missingFiles.map( ( entry ) => `- ${ entry }` ).join( '\n' ) +
			'\nRun "npm run build" and restore the missing files before packaging.\n'
	);
	process.exit( 1 );
}

fs.rmSync( dist, { recursive: true, force: true } );
fs.mkdirSync( staging, { recursive: true } );

// The runtime package contains the compiled assets and readable source.
// Tests, node_modules, Git metadata, and development-only documentation are
// deliberately kept out of the WordPress installation ZIP.
[
	'ps-before-after-slider.php',
	'readme.txt',
	'LICENSE',
	'build',
	'languages',
].forEach( ( entry ) => {
	const source = path.join( root, entry );
	if ( fs.existsSync( source ) ) {
		fs.cpSync( source, path.join( staging, entry ), {
			recursive: true,
		} );
	}
} );

// Include the human-readable source. Keep test files in the development repo,
// not in the plugin installation package.
fs.cpSync( path.join( root, 'src' ), path.join( staging, 'src' ), {
	recursive: true,
	filter: ( source ) => ! /\.test\.(?:js|jsx|ts|tsx)$/.test( source ),
} );

const isWindows = process.platform === 'win32';
const command = isWindows ? 'powershell.exe' : 'zip';
const args = isWindows
	? [
			'-NoProfile',
			'-NonInteractive',
			'-Command',
			`$ErrorActionPreference = 'Stop'; Compress-Archive -Path '${ staging.replace( /'/g, "''" ) }' -DestinationPath '${ archive.replace( /'/g, "''" ) }' -CompressionLevel Optimal -Force`,
		]
	: [ '-qr', archive, pluginSlug ];

const result = spawnSync( command, args, {
	cwd: dist,
	stdio: 'inherit',
	windowsHide: true,
} );

if ( result.error ) {
	process.stderr.write(
		`Unable to create the plugin ZIP: ${ result.error.message }\n`
	);
	process.exit( 1 );
}

if ( result.status !== 0 ) {
	process.exit( result.status || 1 );
}

if ( ! fs.existsSync( archive ) || fs.statSync( archive ).size === 0 ) {
	process.stderr.write( 'The release ZIP was not created or is empty.\n' );
	process.exit( 1 );
}

const maxSizeBytes = 10 * 1024 * 1024;
if ( fs.statSync( archive ).size >= maxSizeBytes ) {
	process.stderr.write(
		'The release ZIP exceeds the WordPress.org 10 MB limit.\n'
	);
	process.exit( 1 );
}

fs.rmSync( staging, { recursive: true, force: true } );
process.stdout.write(
	`Created ${ archive } (${ fs.statSync( archive ).size } bytes)\n`
);
