( function () {
	'use strict';
	var C = window.hpbTroLy;
	var goc = document.querySelector( '.tl' );
	if ( ! C || ! goc ) {
		return;
	}
	var LAU = { viet: 1, tim_chu_de: 1, lam_moi: 1, bao_cao: 1, doc_web: 1 };
	var thanh = document.createElement( 'div' );
	thanh.className = 'tl-thanh';
	thanh.setAttribute( 'role', 'status' );
	document.body.appendChild( thanh );
	var hen;

	function bao( chu, kieu ) {
		clearTimeout( hen );
		thanh.textContent = chu;
		thanh.className = 'tl-thanh hien ' + ( kieu || '' );
		if ( kieu !== 'cho' ) {
			hen = setTimeout( function () {
				thanh.className = 'tl-thanh';
			}, kieu === 'loi' ? 9000 : 4000 );
		}
	}

	function gui( viec, d ) {
		var f = new FormData();
		f.append( 'action', 'hpb_tl' );
		f.append( 'nonce', C.nonce );
		f.append( 'viec', viec );
		Object.keys( d || {} ).forEach( function ( k ) {
			f.append( 'd[' + k + ']', d[ k ] );
		} );
		return fetch( C.ajax, { method: 'POST', credentials: 'same-origin', body: f } ).then( function ( r ) {
			return r.text().then( function ( t ) {
				try {
					return JSON.parse( t );
				} catch ( e ) {
					throw new Error( 'ngat' );
				}
			} );
		} );
	}

	// Máy chủ có thể cắt kết nối dài trong khi việc vẫn chạy: hỏi lại tới khi xong rồi tải trang.
	function doiXong( tu ) {
		setTimeout( function () {
			gui( 'tinh_hinh' ).then( function ( j ) {
				if ( j.success && ! j.data.ban ) {
					location.reload();
				} else if ( Date.now() - tu < 600000 ) {
					doiXong( tu );
				} else {
					bao( 'Chờ quá lâu. Tải lại trang để xem kết quả.', 'loi' );
				}
			} ).catch( function () {
				doiXong( tu );
			} );
		}, 5000 );
	}

	function chay( viec, d, nut ) {
		var tu = Date.now(), dem;
		if ( nut ) {
			nut.disabled = true;
		}
		bao( LAU[ viec ] ? 'Trợ lý đang làm...' : 'Đang xử lý...', 'cho' );
		if ( LAU[ viec ] ) {
			dem = setInterval( function () {
				bao( 'Trợ lý đang làm... ' + Math.round( ( Date.now() - tu ) / 1000 ) + ' giây. Bạn có thể rời trang, việc vẫn chạy.', 'cho' );
			}, 1000 );
		}
		return gui( viec, d ).then( function ( j ) {
			clearInterval( dem );
			if ( nut ) {
				nut.disabled = false;
			}
			var kq = j.data || {};
			bao( kq.chu || ( j.success ? 'Xong.' : 'Có lỗi, thử lại.' ), j.success ? 'tot' : 'loi' );
			if ( j.success && kq.dien ) {
				Object.keys( kq.dien ).forEach( function ( k ) {
					var o = document.getElementById( 'tl-' + k );
					if ( o && kq.dien[ k ] ) {
						o.value = kq.dien[ k ];
					}
				} );
			}
			if ( j.success && kq.khoa ) {
				hienKhoa( kq.khoa );
			}
			if ( j.success && ( kq.toi || kq.nap ) ) {
				setTimeout( function () {
					if ( kq.toi ) {
						location.href = kq.toi;
					} else {
						location.reload();
					}
				}, 700 );
			}
		} ).catch( function () {
			clearInterval( dem );
			if ( LAU[ viec ] && viec !== 'doc_web' ) {
				bao( 'Việc đang chạy nền, trang sẽ tự cập nhật khi xong.', 'cho' );
				doiXong( tu );
			} else {
				if ( nut ) {
					nut.disabled = false;
				}
				bao( 'Mất kết nối tới máy chủ, thử lại.', 'loi' );
			}
		} );
	}

	function hienKhoa( khoa ) {
		var o = document.getElementById( 'tl-khoa-moi' );
		var url = o.dataset.url;
		document.getElementById( 'tl-ma-1' ).textContent = 'claude mcp add --transport http content-writer-hpb "' + url + '" --header "Authorization: Bearer ' + khoa + '"';
		document.getElementById( 'tl-ma-2' ).textContent = JSON.stringify( { mcpServers: { 'content-writer-hpb': { url: url, headers: { Authorization: 'Bearer ' + khoa } } } }, null, 2 );
		o.hidden = false;
	}

	function gom( form ) {
		var d = {};
		new FormData( form ).forEach( function ( v, k ) {
			d[ k ] = v;
		} );
		return d;
	}

	goc.addEventListener( 'click', function ( e ) {
		var chep = e.target.closest( '[data-chep]' );
		if ( chep ) {
			var ma = document.getElementById( chep.dataset.chep );
			var chon = function () {
				var r = document.createRange();
				r.selectNodeContents( ma );
				getSelection().removeAllRanges();
				getSelection().addRange( r );
				bao( 'Đã chọn sẵn, bấm Ctrl+C hoặc Cmd+C để chép.' );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( ma.textContent ).then( function () {
					bao( 'Đã chép.', 'tot' );
				}, chon );
			} else {
				chon();
			}
			return;
		}
		var nut = e.target.closest( 'button[data-viec]' );
		if ( ! nut ) {
			return;
		}
		e.preventDefault();
		var d = nut.dataset.id ? { id: nut.dataset.id } : {};
		if ( nut.dataset.chac && ! window.confirm( nut.dataset.chac ) ) {
			return;
		}
		if ( nut.dataset.hoi ) {
			var gopY = window.prompt( nut.dataset.hoi, '' );
			if ( gopY === null ) {
				return;
			}
			d.gop_y = gopY;
		}
		if ( nut.dataset.viec === 'khoa_ai' ) {
			d = { ben: document.getElementById( 'tl-ben' ).value, khoa: document.getElementById( 'tl-khoa' ).value };
		}
		if ( nut.dataset.viec === 'mcp_tao' ) {
			d = { quyen: document.getElementById( 'tl-quyen' ).value };
		}
		chay( nut.dataset.viec, d, nut );
	} );

	goc.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( 'form[data-viec]' );
		if ( form ) {
			e.preventDefault();
			chay( form.dataset.viec, gom( form ), form.querySelector( 'button:not([type=button])' ) );
		}
	} );
}() );
