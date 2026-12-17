/**
 * Flattens native CSS nesting in built stylesheets.
 *
 * Swiper 12 ships its CSS with native nesting. Browsers without nesting
 * support (Chrome/Edge < 112, Safari < 16.5, Firefox < 117) drop those rules,
 * which breaks carousel layouts. Run after the production build.
 *
 * Usage: node scripts/flatten-css.js <file.css> [...]
 */
const fs = require( 'fs' );
const postcss = require( 'postcss' );
const nesting = require( 'postcss-nesting' );

const files = process.argv.slice( 2 );

( async () => {
	for ( const file of files ) {
		const css = fs.readFileSync( file, 'utf8' );
		const result = await postcss( [ nesting() ] ).process( css, {
			from: file,
			to: file,
		} );
		fs.writeFileSync( file, result.css );
		console.log( `flattened ${ file }` );
	}
} )().catch( ( error ) => {
	console.error( error );
	process.exit( 1 );
} );
