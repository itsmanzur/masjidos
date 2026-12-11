/**
 * Fails when the version numbers disagree or the changelog entry is missing.
 *
 * Usage: node _future/tools/check-release.js
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );

const root = path.resolve( __dirname, '..', '..' );
const main = fs.readFileSync( path.join( root, 'masjidos.php' ), 'utf8' );
const readme = fs.readFileSync( path.join( root, 'readme.txt' ), 'utf8' ).replace( /\r\n/g, '\n' );

const header = ( main.match( /^\s*\*\s*Version:\s*(\S+)/m ) || [] )[ 1 ];
const constant = ( main.match( /define\(\s*'ITMMS_VERSION'\s*,\s*'([^']+)'/ ) || [] )[ 1 ];
const stable = ( readme.match( /^Stable tag:\s*(\S+)/m ) || [] )[ 1 ];

const errors = [];
if ( ! header || header !== constant || header !== stable ) {
	errors.push( `Version mismatch: header=${ header }, ITMMS_VERSION=${ constant }, Stable tag=${ stable }` );
}
const changelog = readme.split( '== Changelog ==' )[ 1 ] || '';
if ( ! changelog.includes( `= ${ header } =` ) ) {
	errors.push( `readme.txt has no changelog entry for ${ header }` );
}

if ( errors.length ) {
	console.error( errors.join( '\n' ) );
	process.exit( 1 );
}
console.log( `Release metadata OK: ${ header }` );
