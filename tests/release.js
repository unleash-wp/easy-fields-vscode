// Checks before a build. Usage: node tests/release.js [tag] [file for the release notes]
const fs = require( 'fs' );
const path = require( 'path' );

const root = path.dirname( __dirname );
const read = ( file ) => fs.readFileSync( path.join( root, file ), 'utf8' );
const [ tag, notesFile ] = process.argv.slice( 2 );
const { version, contributes } = JSON.parse( read( 'package.json' ) );
let failed = 0;
const fail = ( text ) => {
	console.log( 'FAIL ' + text );
	failed++;
};

// A prefix may appear once per language.
const seen = new Set();
for ( const { language, path: file } of contributes.snippets ) {
	for ( const [ name, { prefix } ] of Object.entries( JSON.parse( read( file ) ) ) ) {
		for ( const entry of [ prefix ].flat() ) {
			const key = language + ' ' + entry;
			if ( seen.has( key ) ) {
				fail( `duplicate prefix ${ entry } for ${ language } in ${ name }` );
			}
			seen.add( key );
		}
	}
}

// Only listed files reach the user.
const listed = contributes.snippets.map( ( entry ) => path.basename( entry.path ) );
for ( const file of fs.readdirSync( path.join( root, 'snippets' ) ) ) {
	if ( ! listed.includes( file ) ) {
		fail( `snippets/${ file } is not in package.json` );
	}
}

const section = read( 'CHANGELOG.md' ).split( /^## /m ).find( ( part ) => part.startsWith( `[${ version }]` ) );
const notes = section ? section.slice( section.indexOf( '\n' ) ).trim() : '';
if ( ! notes ) {
	fail( `CHANGELOG.md has no entry for ${ version }` );
}
if ( tag && tag !== 'v' + version ) {
	fail( `tag ${ tag } does not match version ${ version }` );
}
if ( tag && /^\[[^\]]+\].*unreleased/i.test( section || '' ) ) {
	fail( `CHANGELOG.md has no date for ${ version }` );
}
if ( notesFile && ! failed ) {
	fs.writeFileSync( notesFile, notes + '\n' );
}

console.log( `${ version }: ${ seen.size } prefixes, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
