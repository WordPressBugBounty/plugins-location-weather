/**
 * Copies the Swiper bundle from node_modules into assets/ for the front end.
 *
 * Blocks rendered on the front end, and the page builder integrations, load
 * Swiper through the `splw-swiper-scripts` / `splw-swiper-styles` handles,
 * which point at assets/js/swiper(.min).js and assets/css/swiper(.min).css.
 * Run after updating the swiper package: npm run vendor:swiper
 *
 * The CSS is flattened (native nesting removed) for older browsers, and the
 * source map comment is dropped because the map file is not shipped.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const postcss = require( 'postcss' );
const nesting = require( 'postcss-nesting' );

const root = path.resolve( __dirname, '..' );
const swiperDir = path.join( root, 'node_modules', 'swiper' );
const { version } = require( path.join( swiperDir, 'package.json' ) );

const files = [
	[ 'swiper-bundle.js', 'assets/js/swiper.js' ],
	[ 'swiper-bundle.min.js', 'assets/js/swiper.min.js' ],
	[ 'swiper-bundle.css', 'assets/css/swiper.css' ],
	[ 'swiper-bundle.min.css', 'assets/css/swiper.min.css' ],
];

( async () => {
	for ( const [ from, to ] of files ) {
		let content = fs.readFileSync( path.join( swiperDir, from ), 'utf8' );
		content = content.replace( /\n?\/\/# sourceMappingURL=\S+\s*$/, '\n' );
		content = content.replace( /\n?\/\*# sourceMappingURL=\S+ \*\/\s*$/, '\n' );
		if ( to.endsWith( '.css' ) ) {
			content = (
				await postcss( [ nesting() ] ).process( content, {
					from: to,
					to,
				} )
			).css;
		}
		fs.writeFileSync( path.join( root, to ), content );
		console.log( `swiper ${ version }: ${ from } -> ${ to }` );
	}
} )().catch( ( error ) => {
	console.error( error );
	process.exit( 1 );
} );
