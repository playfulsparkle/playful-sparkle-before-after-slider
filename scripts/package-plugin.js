'use strict';

const fs = require( 'node:fs' );
const path = require( 'node:path' );
const AdmZip = require( 'adm-zip' );

const root = path.resolve( __dirname, '..' );
const dist = path.join( root, 'dist' );
const pluginSlug = 'playful-sparkle-before-after-slider';
const staging = path.join( dist, pluginSlug );
const archive = path.join( dist, `${ pluginSlug }.zip` );
const maxSizeBytes = 10 * 1024 * 1024;

const requiredFiles = [
	'build/block.json',
	'build/index.js',
	'build/index.asset.php',
	'build/index.css',
	'build/style-index.css',
	'build/view.js',
	'build/view.asset.php',
	'build/render.php',
	'src/block.json',
	'src/render.php',
	'src/validate.php',
	`${ pluginSlug }.php`,
	'readme.txt',
	'LICENSE',
];

function fail( message ) {
	process.stderr.write( `${ message }\n` );
	process.exit( 1 );
}

const missingFiles = requiredFiles.filter(
	( entry ) => ! fs.existsSync( path.join( root, entry ) )
);

if ( missingFiles.length ) {
	fail(
		'Cannot create a release ZIP. Required files are missing:\n' +
			missingFiles.map( ( entry ) => `- ${ entry }` ).join( '\n' ) +
			'\nRun "npm run build" and restore the missing files before packaging.'
	);
}

const pluginHeader = fs.readFileSync(
	path.join( root, `${ pluginSlug }.php` ),
	'utf8'
);
const sourceMetadata = JSON.parse(
	fs.readFileSync( path.join( root, 'src/block.json' ), 'utf8' )
);
const buildMetadata = JSON.parse(
	fs.readFileSync( path.join( root, 'build/block.json' ), 'utf8' )
);
const readme = fs.readFileSync( path.join( root, 'readme.txt' ), 'utf8' );
const textDomainMatch = pluginHeader.match(
	/^\s*\*\s*Text Domain:\s*(\S+)\s*$/m
);
const versionMatch = pluginHeader.match( /^\s*\*\s*Version:\s*([^\s]+)\s*$/m );
const stableTagMatch = readme.match( /^Stable tag:\s*(\S+)\s*$/m );

if (
	! textDomainMatch ||
	textDomainMatch[ 1 ] !== pluginSlug ||
	sourceMetadata.textdomain !== pluginSlug ||
	buildMetadata.textdomain !== pluginSlug
) {
	fail(
		'Cannot package the plugin. The plugin header and source/build block text domains must match the plugin slug.'
	);
}

if (
	! versionMatch ||
	! stableTagMatch ||
	versionMatch[ 1 ] !== stableTagMatch[ 1 ]
) {
	fail(
		'Cannot package the plugin. The plugin version and readme Stable tag must match.'
	);
}

function copyPluginFiles() {
	fs.rmSync( dist, { recursive: true, force: true } );
	fs.mkdirSync( staging, { recursive: true } );

	[
		`${ pluginSlug }.php`,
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

	fs.cpSync( path.join( root, 'src' ), path.join( staging, 'src' ), {
		recursive: true,
		filter: ( source ) => ! /\.test\.(?:js|jsx|ts|tsx)$/.test( source ),
	} );
}

function createZip() {
	const zip = new AdmZip();
	zip.addLocalFolder( staging, pluginSlug );
	zip.writeZip( archive );

	if ( ! fs.existsSync( archive ) || fs.statSync( archive ).size === 0 ) {
		throw new Error( 'The release ZIP was not created or is empty.' );
	}

	const archiveSize = fs.statSync( archive ).size;
	if ( archiveSize >= maxSizeBytes ) {
		throw new Error(
			'The release ZIP exceeds the WordPress.org 10 MB limit.'
		);
	}

	return archiveSize;
}

try {
	copyPluginFiles();
	const archiveSize = createZip();
	process.stdout.write( `Created ${ archive } (${ archiveSize } bytes)\n` );
} catch ( error ) {
	fs.rmSync( archive, { force: true } );
	process.stderr.write(
		`Unable to create the plugin ZIP: ${ error.message }\n`
	);
	process.exitCode = 1;
} finally {
	fs.rmSync( staging, { recursive: true, force: true } );
}
