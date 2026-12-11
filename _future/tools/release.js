/**
 * Prepare a release: bump versions, rebuild translations, build the ZIP.
 * Does not commit, tag, push or deploy.
 *
 * 1. Add the "= x.y.z =" changelog entry to readme.txt.
 * 2. node _future/tools/release.js x.y.z
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { execFileSync } = require( 'node:child_process' );

const root = path.resolve( __dirname, '..', '..' );
const version = process.argv[ 2 ];

if ( ! /^\d+\.\d+\.\d+$/.test( version || '' ) ) {
	console.error( 'Usage: node _future/tools/release.js x.y.z' );
	process.exit( 1 );
}

const readme = fs.readFileSync( path.join( root, 'readme.txt' ), 'utf8' ).replace( /\r\n/g, '\n' );
if ( ! ( readme.split( '== Changelog ==' )[ 1 ] || '' ).includes( `= ${ version } =` ) ) {
	console.error( `Add the "= ${ version } =" changelog entry to readme.txt first.` );
	process.exit( 1 );
}

function replace( file, pattern, value ) {
	const target = path.join( root, file );
	const source = fs.readFileSync( target, 'utf8' );
	if ( ! pattern.test( source ) ) {
		console.error( `Version line not found in ${ file }: ${ pattern }` );
		process.exit( 1 );
	}
	fs.writeFileSync( target, source.replace( pattern, `$1${ value }` ) );
}

replace( 'masjidos.php', /^(\s*\*\s*Version:\s*)\d+\.\d+\.\d+/m, version );
replace( 'masjidos.php', /(define\(\s*'ITMMS_VERSION'\s*,\s*')\d+\.\d+\.\d+/, version );
replace( 'readme.txt', /^(Stable tag:\s*)\d+\.\d+\.\d+/m, version );

for ( const script of [ 'check-release.js', 'build-pot.js', 'build-bn-pack.js', 'build-ar-pack.js', 'build-zip.js' ] ) {
	execFileSync( process.execPath, [ path.join( __dirname, script ) ], { cwd: root, stdio: 'inherit' } );
}

console.log( `\nNext: review the diff, commit, then:\n  git tag v${ version }\n  git push origin HEAD v${ version }` );
