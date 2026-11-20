/** bn_BD + ar translations for coordinate validation/preview and Asr help. */
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const T = {
	'Between -90 and 90. North is positive.': [ '-৯০ থেকে ৯০ এর মধ্যে। উত্তর ধনাত্মক।', 'بين -90 و 90. الشمال موجب.' ],
	'Between -180 and 180. East is positive.': [ '-১৮০ থেকে ১৮০ এর মধ্যে। পূর্ব ধনাত্মক।', 'بين -180 و 180. الشرق موجب.' ],
	'Enter a valid latitude (-90 to 90) and longitude (-180 to 180).': [ 'সঠিক ল্যাটিটিউড (-৯০ থেকে ৯০) ও লংগিটিউড (-১৮০ থেকে ১৮০) দিন।', 'أدخل خط عرض صحيحًا (من -90 إلى 90) وخط طول صحيحًا (من -180 إلى 180).' ],
	'Checking today\'s times for these coordinates...': [ 'এই কোঅর্ডিনেটে আজকের সময় দেখা হচ্ছে...', 'جارٍ التحقق من أوقات اليوم لهذه الإحداثيات...' ],
	'Today at these coordinates:': [ 'এই কোঅর্ডিনেটে আজকের সময়:', 'اليوم عند هذه الإحداثيات:' ],
	'Could not calculate times for these coordinates.': [ 'এই কোঅর্ডিনেটের জন্য সময় হিসাব করা যায়নি।', 'تعذّر حساب الأوقات لهذه الإحداثيات.' ],
	'Hanafi: Asr starts when an object\'s shadow is twice its length, so Asr is later. Standard (Shafi\'i, Maliki, Hanbali): shadow equals its length.': [ 'হানাফি: কোনো বস্তুর ছায়া তার দৈর্ঘ্যের দ্বিগুণ হলে আসর শুরু হয়, তাই আসর দেরিতে হয়। স্ট্যান্ডার্ড (শাফিঈ, মালিকী, হাম্বলী): ছায়া দৈর্ঘ্যের সমান হলে।', 'الحنفي: يبدأ العصر عندما يصير ظل الشيء ضعف طوله، لذا يكون العصر متأخرًا. القياسي (الشافعي والمالكي والحنبلي): عندما يساوي الظل الطول.' ]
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
