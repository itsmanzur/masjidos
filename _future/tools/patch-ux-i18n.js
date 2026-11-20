/** bn_BD + ar translations for toasts, inline confirm, unsaved warning, location banner. */
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const T = {
	'Dismiss': [ 'বন্ধ করুন', 'إغلاق' ],
	'Click again to confirm': [ 'নিশ্চিত করতে আবার ক্লিক করুন', 'انقر مرة أخرى للتأكيد' ],
	'Unsaved changes': [ 'অসংরক্ষিত পরিবর্তন', 'تغييرات غير محفوظة' ],
	'You have unsaved settings. Click again to leave without saving.': [ 'আপনার সেটিংস সংরক্ষিত হয়নি। সংরক্ষণ না করে চলে যেতে আবার ক্লিক করুন।', 'لديك إعدادات غير محفوظة. انقر مرة أخرى للمغادرة دون حفظ.' ],
	'Location not set.': [ 'লোকেশন সেট করা হয়নি।', 'لم يتم تحديد الموقع.' ],
	'Prayer times are currently calculated for %s (default). Set your masjid location so the times are correct.': [ 'নামাজের সময় এখন %s (ডিফল্ট) অনুযায়ী হিসাব হচ্ছে। সময় সঠিক হতে আপনার মসজিদের লোকেশন সেট করুন।', 'تُحسب أوقات الصلاة حاليًا لمدينة %s (افتراضي). حدّد موقع مسجدك لتكون الأوقات صحيحة.' ],
	'Set Location': [ 'লোকেশন সেট করুন', 'تحديد الموقع' ],
	'Keep this location': [ 'এই লোকেশনই রাখুন', 'الإبقاء على هذا الموقع' ]
};
[ [ 'bn_BD-translations.json', 0 ], [ 'ar-translations.json', 1 ] ].forEach( ( [ f, i ] ) => {
	const p = path.join( __dirname, f );
	const raw = fs.readFileSync( p, 'utf8' );
	const d = JSON.parse( raw );
	for ( const k in T ) { d[ k ] = T[ k ][ i ]; }
	const eol = raw.includes( '\r\n' ) ? '\r\n' : '\n';
	fs.writeFileSync( p, JSON.stringify( d, null, '\t' ).replace( /\n/g, eol ) + eol );
} );
console.log( 'ok' );
