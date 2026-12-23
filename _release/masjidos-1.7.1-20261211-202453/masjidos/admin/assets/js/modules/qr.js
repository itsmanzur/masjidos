/**
 * MasjidOS Admin - Minimal Offline QR Code SVG Generator (EC-L, Byte mode, V1-V6).
 * Zero external network calls; safe for WordPress.org privacy compliance.
 */
( function () {
	'use strict';

	window.itmms = window.itmms || {};

	// GF(256) log / exp tables for primitive polynomial 0x11d (285).
	var EXP = new Array( 512 );
	var LOG = new Array( 256 );
	( function initGf() {
		var x = 1;
		for ( var i = 0; i < 255; i++ ) {
			EXP[ i ] = x;
			LOG[ x ] = i;
			x <<= 1;
			if ( x & 0x100 ) {
				x ^= 0x11d;
			}
		}
		for ( var j = 255; j < 512; j++ ) {
			EXP[ j ] = EXP[ j - 255 ];
		}
	}() );

	function gfMul( a, b ) {
		if ( a === 0 || b === 0 ) {
			return 0;
		}
		return EXP[ LOG[ a ] + LOG[ b ] ];
	}

	function rsGenerator( ecCount ) {
		var poly = [ 1 ];
		for ( var i = 0; i < ecCount; i++ ) {
			var next = new Array( poly.length + 1 ).fill( 0 );
			var factor = EXP[ i ];
			for ( var j = 0; j < poly.length; j++ ) {
				next[ j ] ^= poly[ j ];
				next[ j + 1 ] ^= gfMul( poly[ j ], factor );
			}
			poly = next;
		}
		return poly;
	}

	function rsEncode( data, ecCount ) {
		var gen = rsGenerator( ecCount );
		var res = data.slice().concat( new Array( ecCount ).fill( 0 ) );
		for ( var i = 0; i < data.length; i++ ) {
			var coef = res[ i ];
			if ( coef !== 0 ) {
				for ( var j = 0; j < gen.length; j++ ) {
					res[ i + j ] ^= gfMul( gen[ j ], coef );
				}
			}
		}
		return res.slice( data.length );
	}

	// Version specs for EC Level L: [ version, totalDataCodewords, ecPerBlock, blocks, alignCenters ]
	var SPECS = [
		[ 1, 19, 7, 1, [] ],
		[ 2, 34, 10, 1, [ 6, 18 ] ],
		[ 3, 55, 15, 1, [ 6, 22 ] ],
		[ 4, 80, 20, 1, [ 6, 26 ] ],
		[ 5, 108, 26, 1, [ 6, 30 ] ],
		[ 6, 136, 18, 2, [ 6, 34 ] ]
	];

	function encodeBytes( text ) {
		var bytes = [];
		if ( typeof TextEncoder !== 'undefined' ) {
			bytes = Array.from( new TextEncoder().encode( text ) );
		} else {
			for ( var i = 0; i < text.length; i++ ) {
				bytes.push( text.charCodeAt( i ) & 0xff );
			}
		}

		var spec = null;
		for ( var s = 0; s < SPECS.length; s++ ) {
			// Mode (4 bits) + Count (8 bits) = 12 bits + 8*N <= totalDataCodewords*8 - 4
			if ( 12 + bytes.length * 8 <= SPECS[ s ][ 1 ] * 8 ) {
				spec = SPECS[ s ];
				break;
			}
		}
		if ( ! spec ) {
			return null;
		}

		var bits = [];
		function pushBits( val, len ) {
			for ( var b = len - 1; b >= 0; b-- ) {
				bits.push( ( val >> b ) & 1 );
			}
		}

		pushBits( 4, 4 ); // Byte mode
		pushBits( bytes.length, 8 );
		for ( var k = 0; k < bytes.length; k++ ) {
			pushBits( bytes[ k ], 8 );
		}

		var totalBits = spec[ 1 ] * 8;
		var term = Math.min( 4, totalBits - bits.length );
		pushBits( 0, term );
		while ( bits.length % 8 !== 0 ) {
			bits.push( 0 );
		}

		var codewords = [];
		for ( var c = 0; c < bits.length; c += 8 ) {
			var byteVal = 0;
			for ( var b2 = 0; b2 < 8; b2++ ) {
				byteVal = ( byteVal << 1 ) | bits[ c + b2 ];
			}
			codewords.push( byteVal );
		}

		var padBytes = [ 0xec, 0x11 ];
		var p = 0;
		while ( codewords.length < spec[ 1 ] ) {
			codewords.push( padBytes[ p % 2 ] );
			p++;
		}

		var blocks = spec[ 3 ];
		var ecPerBlock = spec[ 2 ];
		var blockLen = Math.floor( spec[ 1 ] / blocks );
		var dataBlocks = [];
		var ecBlocks = [];
		for ( var blk = 0; blk < blocks; blk++ ) {
			var slice = codewords.slice( blk * blockLen, ( blk + 1 ) * blockLen );
			dataBlocks.push( slice );
			ecBlocks.push( rsEncode( slice, ecPerBlock ) );
		}

		var interleaved = [];
		for ( var di = 0; di < blockLen; di++ ) {
			for ( var db = 0; db < blocks; db++ ) {
				interleaved.push( dataBlocks[ db ][ di ] );
			}
		}
		for ( var ei = 0; ei < ecPerBlock; ei++ ) {
			for ( var eb = 0; eb < blocks; eb++ ) {
				interleaved.push( ecBlocks[ eb ][ ei ] );
			}
		}

		return { spec: spec, codewords: interleaved };
	}

	function buildMatrix( encoded ) {
		var version = encoded.spec[ 0 ];
		var alignCenters = encoded.spec[ 4 ];
		var size = version * 4 + 17;
		var grid = [];
		var reserved = [];
		for ( var r = 0; r < size; r++ ) {
			grid.push( new Array( size ).fill( 0 ) );
			reserved.push( new Array( size ).fill( false ) );
		}

		function setModule( row, col, val, isFunc ) {
			if ( row < 0 || row >= size || col < 0 || col >= size ) {
				return;
			}
			grid[ row ][ col ] = val ? 1 : 0;
			if ( isFunc ) {
				reserved[ row ][ col ] = true;
			}
		}

		function addFinder( top, left ) {
			for ( var dr = -1; dr <= 7; dr++ ) {
				for ( var dc = -1; dc <= 7; dc++ ) {
					var val = false;
					if ( dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6 ) {
						val = dr === 0 || dr === 6 || dc === 0 || dc === 6 || ( dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4 );
					}
					setModule( top + dr, left + dc, val, true );
				}
			}
		}

		addFinder( 0, 0 );
		addFinder( 0, size - 7 );
		addFinder( size - 7, 0 );

		// Timing patterns
		for ( var i = 8; i < size - 8; i++ ) {
			setModule( 6, i, i % 2 === 0, true );
			setModule( i, 6, i % 2 === 0, true );
		}

		// Alignment patterns
		for ( var a1 = 0; a1 < alignCenters.length; a1++ ) {
			for ( var a2 = 0; a2 < alignCenters.length; a2++ ) {
				var ar = alignCenters[ a1 ];
				var ac = alignCenters[ a2 ];
				if ( reserved[ ar ][ ac ] ) {
					continue;
				}
				for ( var dr2 = -2; dr2 <= 2; dr2++ ) {
					for ( var dc2 = -2; dc2 <= 2; dc2++ ) {
						var on = Math.abs( dr2 ) === 2 || Math.abs( dc2 ) === 2 || ( dr2 === 0 && dc2 === 0 );
						setModule( ar + dr2, ac + dc2, on, true );
					}
				}
			}
		}

		// Dark module & reserve format info areas
		setModule( size - 8, 8, true, true );
		for ( var fi = 0; fi < 9; fi++ ) {
			if ( fi !== 6 ) {
				reserved[ 8 ][ fi ] = true;
				reserved[ fi ][ 8 ] = true;
			}
		}
		for ( var fi2 = 0; fi2 < 8; fi2++ ) {
			reserved[ 8 ][ size - 1 - fi2 ] = true;
			reserved[ size - 1 - fi2 ][ 8 ] = true;
		}

		// Place data bits (Mask 0: (row + col) % 2 === 0)
		var bitStream = [];
		for ( var cw = 0; cw < encoded.codewords.length; cw++ ) {
			for ( var b = 7; b >= 0; b-- ) {
				bitStream.push( ( encoded.codewords[ cw ] >> b ) & 1 );
			}
		}

		var bitIdx = 0;
		var dir = -1;
		var col = size - 1;
		while ( col > 0 ) {
			if ( col === 6 ) {
				col--;
			}
			for ( var step = 0; step < size; step++ ) {
				var row = dir === -1 ? size - 1 - step : step;
				for ( var offset = 0; offset < 2; offset++ ) {
					var c = col - offset;
					if ( ! reserved[ row ][ c ] ) {
						var bit = bitIdx < bitStream.length ? bitStream[ bitIdx++ ] : 0;
						if ( ( row + c ) % 2 === 0 ) {
							bit ^= 1;
						}
						grid[ row ][ c ] = bit;
					}
				}
			}
			dir *= -1;
			col -= 2;
		}

		// Format info for EC Level L (01) + Mask 0 (000) = 01000 -> 15-bit BCH + 0x5412 mask = 0x77c4 (111011111000100)
		var fmt = 0x77c4;
		for ( var f = 0; f < 15; f++ ) {
			var bitVal = ( fmt >> f ) & 1;
			if ( f < 6 ) {
				grid[ f ][ 8 ] = bitVal;
			} else if ( f < 8 ) {
				grid[ f + 1 ][ 8 ] = bitVal;
			} else {
				grid[ size - 15 + f ][ 8 ] = bitVal;
			}

			if ( f < 8 ) {
				grid[ 8 ][ size - 1 - f ] = bitVal;
			} else if ( f < 9 ) {
				grid[ 8 ][ 15 - f ] = bitVal;
			} else {
				grid[ 8 ][ 14 - f ] = bitVal;
			}
		}

		return grid;
	}

	window.itmms.qrSvg = function ( text, px ) {
		var encoded = encodeBytes( String( text || '' ) );
		if ( ! encoded ) {
			return '';
		}
		var grid = buildMatrix( encoded );
		var n = grid.length;
		var quiet = 2;
		var total = n + quiet * 2;
		var size = px || 112;
		var rects = [];
		for ( var r = 0; r < n; r++ ) {
			for ( var c = 0; c < n; c++ ) {
				if ( grid[ r ][ c ] ) {
					rects.push( '<rect x="' + ( c + quiet ) + '" y="' + ( r + quiet ) + '" width="1" height="1"/>' );
				}
			}
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + total + ' ' + total + '" width="' + size + '" height="' + size + '" shape-rendering="crispEdges" role="img" aria-label="QR Code">' +
			'<rect width="' + total + '" height="' + total + '" fill="#ffffff"/>' +
			'<g fill="#111827">' + rects.join( '' ) + '</g>' +
		'</svg>';
	};
}() );
