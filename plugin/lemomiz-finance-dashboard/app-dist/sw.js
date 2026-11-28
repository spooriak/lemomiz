/* App shell service worker. Scope: /lemomiz-app/. Never caches the panel, admin-ajax or sign-in. */
const CACHE = 'lmz-app-v1';

self.addEventListener( 'install', () => self.skipWaiting() );
self.addEventListener( 'activate', ( e ) => {
	e.waitUntil( caches.keys().then( ( keys ) => Promise.all( keys.filter( ( k ) => k !== CACHE ).map( ( k ) => caches.delete( k ) ) ) ).then( () => self.clients.claim() ) );
} );

self.addEventListener( 'fetch', ( e ) => {
	const req = e.request;
	if ( req.method !== 'GET' ) {
		return;
	}
	const url = new URL( req.url );
	if ( url.origin !== self.location.origin ) {
		return;
	}
	// The app page itself: network first, the last copy when offline.
	if ( req.mode === 'navigate' && url.pathname.startsWith( new URL( self.registration.scope ).pathname ) ) {
		e.respondWith( fetch( req ).then( ( res ) => {
			const copy = res.clone();
			caches.open( CACHE ).then( ( c ) => c.put( req, copy ) );
			return res;
		} ).catch( () => caches.match( req ) ) );
		return;
	}
	// Built app files, icons and fonts of the plugin: cache first.
	if ( /\/lemomiz-finance-dashboard\/(app-dist|assets\/fonts)\//.test( url.pathname ) ) {
		e.respondWith( caches.match( req ).then( ( hit ) => hit || fetch( req ).then( ( res ) => {
			const copy = res.clone();
			caches.open( CACHE ).then( ( c ) => c.put( req, copy ) );
			return res;
		} ) ) );
	}
} );
