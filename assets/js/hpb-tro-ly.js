( function () {
	'use strict';
	var C = window.hpbTroLy;
	var goc = document.querySelector( '.tl' );
	if ( ! C || ! goc ) {
		return;
	}
	var LAU = { ho_so: 1, tim_chu_de: 1, lam_moi: 1, bao_cao: 1, doc_web: 1 };
	var TEN = { ho_so: 'AI đang nghĩ chủ đề cho bạn', tim_chu_de: 'AI đang nghĩ chủ đề', lam_moi: 'AI đang tìm bài cũ cần làm mới', bao_cao: 'Đang lập báo cáo', doc_web: 'AI đang đọc web' };
	var thanh = document.createElement( 'div' );
	thanh.className = 'tl-thanh';
	thanh.setAttribute( 'role', 'status' );
	document.body.appendChild( thanh );
	// Popover nằm trên cả hộp thoại đang mở.
	if ( thanh.showPopover ) {
		thanh.popover = 'manual';
	}
	var hen;

	function bao( chu, kieu ) {
		clearTimeout( hen );
		thanh.textContent = chu;
		if ( thanh.showPopover ) {
			if ( thanh.matches( ':popover-open' ) ) {
				thanh.hidePopover();
			}
			thanh.showPopover();
		}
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

	// Lời báo giữ lại qua lần tải trang, kèm nút xem bài vừa đăng.
	function nho( chu, link ) {
		sessionStorage.setItem( 'hpbtl', JSON.stringify( { chu: chu, link: link || '' } ) );
	}
	try {
		var cu = JSON.parse( sessionStorage.getItem( 'hpbtl' ) || 'null' );
		sessionStorage.removeItem( 'hpbtl' );
		if ( cu ) {
			bao( cu.chu, 'tot' );
			if ( cu.link ) {
				var a = document.createElement( 'a' );
				a.href = cu.link;
				a.target = '_blank';
				a.rel = 'noopener';
				a.textContent = 'Xem bài trên web';
				thanh.appendChild( a );
				clearTimeout( hen );
				hen = setTimeout( function () {
					thanh.className = 'tl-thanh';
				}, 12000 );
			}
		}
	} catch ( e ) {}

	function veTrang( them ) {
		var u = new URL( location.href );
		[ 'viet', 'mo', 'buoc' ].forEach( function ( k ) {
			u.searchParams.delete( k );
		} );
		if ( them ) {
			u.searchParams.set( 'mo', them );
		}
		u.hash = '';
		if ( u.href === location.href ) {
			location.reload();
		} else {
			location.href = u.href;
		}
	}

	// Viết 1 bài: hiện đúng bước máy chủ đang làm, kể cả khi kết nối dài bị cắt.
	function viet( id, ten, daChay ) {
		var khung = document.getElementById( 'tl-viet' );
		var tu = Date.now(), xong = false, o;
		document.querySelectorAll( 'dialog[open]' ).forEach( function ( d ) {
			d.close();
		} );
		khung.querySelector( '.tl-hoi' ).hidden = true;
		o = khung.querySelector( '.tl-chay' );
		o.hidden = false;
		if ( ten ) {
			document.getElementById( 'tl-ten-bai' ).textContent = ten;
		}
		window.scrollTo( { top: 0, behavior: 'smooth' } );
		buoc( 1 );
		var dem = setInterval( function () {
			document.getElementById( 'tl-giay' ).textContent = 'Đã chạy ' + Math.round( ( Date.now() - tu ) / 1000 ) + ' giây';
		}, 1000 );
		function buoc( n ) {
			o.querySelectorAll( 'li' ).forEach( function ( l, i ) {
				l.className = i + 1 < n ? 'xong' : ( i + 1 === n ? 'nay' : '' );
			} );
		}
		function hong( chu ) {
			if ( xong ) {
				return;
			}
			xong = true;
			clearInterval( dem );
			khung.querySelector( '.tl-hoi' ).hidden = false;
			o.hidden = true;
			bao( chu || 'Chưa viết được, thử lại nhé.', 'loi' );
		}
		function duoc( link ) {
			if ( xong ) {
				return;
			}
			xong = true;
			clearInterval( dem );
			buoc( 5 );
			nho( link ? 'Bài đạt điểm nên đã được đăng.' : 'Viết xong. Đọc lại rồi bấm Đăng bài.', link );
			veTrang( link ? '' : id );
		}
		function hoi() {
			if ( xong ) {
				return;
			}
			gui( 'tinh_hinh', { id: id } ).then( function ( j ) {
				var d = j.data || {};
				if ( xong ) {
					return;
				}
				if ( d.tt === 'cho_duyet' || d.tt === 'xong' ) {
					duoc( d.link );
				} else if ( ! d.ban && Date.now() - tu > 8000 ) {
					hong( d.loi );
				} else {
					if ( d.tt === 'dang_lam' ) {
						buoc( d.buoc || 1 );
					}
					setTimeout( hoi, 2500 );
				}
			} ).catch( function () {
				setTimeout( hoi, 5000 );
			} );
		}
		setTimeout( hoi, 2000 );
		if ( ! daChay ) {
			gui( 'viet', { id: id } ).then( function ( j ) {
				if ( ! j.success ) {
					hong( j.data && j.data.chu );
				}
			} ).catch( function () {} );
		}
	}

	function chay( viec, d, nut ) {
		var tu = Date.now(), dem;
		if ( nut ) {
			nut.disabled = true;
		}
		bao( LAU[ viec ] ? TEN[ viec ] + '...' : 'Đang xử lý...', 'cho' );
		if ( LAU[ viec ] ) {
			dem = setInterval( function () {
				bao( TEN[ viec ] + '... ' + Math.round( ( Date.now() - tu ) / 1000 ) + ' giây', 'cho' );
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
				nho( kq.chu, kq.link );
				if ( kq.toi ) {
					location.href = kq.toi;
				} else {
					veTrang( kq.mo );
				}
			}
			return j;
		} ).catch( function () {
			clearInterval( dem );
			if ( LAU[ viec ] && viec !== 'doc_web' ) {
				bao( 'Việc vẫn đang chạy. Khoảng 1 phút nữa tải lại trang nhé.', 'cho' );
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

	function lai( form, gopY ) {
		var id = form.dataset.laiId;
		gui( 'viet_lai', { id: id, gop_y: gopY } ).then( function ( j ) {
			if ( j.success ) {
				viet( id, 'AI đang viết lại' + ( gopY ? ': ' + gopY.toLowerCase() : '' ) );
			} else {
				bao( j.data.chu, 'loi' );
			}
		} );
	}

	function chonAnh( nut ) {
		var hop = nut.closest( 'dialog' );
		var k = window.wp.media( { title: 'Chọn ảnh cho bài', button: { text: 'Dùng ảnh này' }, library: { type: 'image' }, multiple: false } );
		// Hộp thoại gốc nằm trên mọi lớp khác nên phải đóng tạm khi mở thư viện ảnh.
		hop.close();
		k.on( 'open', function () {
			k.content.mode( 'browse' );
		} );
		k.on( 'select', function () {
			chay( 'dat_anh', { id: nut.dataset.anh, anh: k.state().get( 'selection' ).first().id } );
		} );
		k.on( 'close', function () {
			if ( ! k.state().get( 'selection' ).length ) {
				hop.showModal();
			}
		} );
		k.open();
	}

	goc.addEventListener( 'input', function ( e ) {
		var hop = e.target.isContentEditable && e.target.closest( 'dialog' );
		if ( hop && ! hop.dataset.sua ) {
			hop.dataset.sua = 1;
			hop.querySelector( '.tl-sua' ).hidden = false;
			hop.querySelector( '.tl-thuong' ).hidden = true;
			hop.querySelector( '.tl-lai' ).hidden = true;
			hop.querySelector( '.tl-anh .tl-nut' ).hidden = true;
		}
	} );
	goc.addEventListener( 'cancel', function ( e ) {
		if ( e.target.dataset.sua ) {
			e.preventDefault();
			bao( 'Bạn đang sửa dở. Bấm Lưu hoặc Huỷ sửa.' );
		}
	}, true );

	goc.addEventListener( 'click', function ( e ) {
		var n = e.target.closest( 'button' );
		var hop = e.target.closest( 'dialog' );
		if ( e.target.closest( '.tl-chu-bai a' ) ) {
			e.preventDefault();
		}
		if ( hop && ( e.target === hop || ( n && n.hasAttribute( 'data-dong' ) ) ) ) {
			if ( ! hop.dataset.sua || window.confirm( 'Bỏ các chỗ vừa sửa?' ) ) {
				if ( hop.dataset.sua ) {
					veTrang();
				}
				hop.close();
			}
			return;
		}
		if ( n && n.dataset.mo ) {
			document.getElementById( 'tl-bai-' + n.dataset.mo ).showModal();
			return;
		}
		if ( n && n.dataset.viet ) {
			viet( n.dataset.viet, n.closest( '.tl-goi-y' ) ? n.textContent : '' );
			return;
		}
		if ( n && n.hasAttribute( 'data-lai' ) ) {
			var fl = hop.querySelector( '.tl-lai' );
			fl.hidden = ! fl.hidden;
			return;
		}
		if ( n && n.hasAttribute( 'data-gop' ) ) {
			lai( n.closest( 'form' ), n.textContent );
			return;
		}
		if ( n && n.hasAttribute( 'data-huy' ) ) {
			veTrang( hop.id.replace( 'tl-bai-', '' ) );
			return;
		}
		if ( n && n.dataset.luu ) {
			chay( 'luu_sua', { id: n.dataset.luu, tieu_de: hop.querySelector( 'h1' ).textContent, noi_dung: hop.querySelector( '.tl-chu-bai' ).innerHTML }, n );
			return;
		}
		if ( n && n.dataset.anh ) {
			chonAnh( n );
			return;
		}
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
		if ( nut.dataset.viec === 'mcp_tao' ) {
			d = { quyen: document.getElementById( 'tl-quyen' ).value };
		}
		chay( nut.dataset.viec, d, nut );
	} );

	goc.addEventListener( 'submit', function ( e ) {
		if ( e.target.id === 'tl-o-viet' ) {
			e.preventDefault();
			var chu = e.target.chu.value;
			gui( 'viet_moi', { chu: chu } ).then( function ( j ) {
				if ( j.success ) {
					viet( j.data.id, chu );
				} else {
					bao( j.data.chu, 'loi' );
				}
			} );
			return;
		}
		if ( e.target.classList.contains( 'tl-lai' ) ) {
			e.preventDefault();
			lai( e.target, e.target.gop_y.value );
			return;
		}
		var form = e.target.closest( 'form[data-viec]' );
		if ( form ) {
			e.preventDefault();
			chay( form.dataset.viec, gom( form ), form.querySelector( 'button:not([type=button])' ) );
		}
	} );

	/* Khi mở trang */
	var oKhoa = document.getElementById( 'tl-khoa' );
	if ( oKhoa ) {
		var guiKhoa = function () {
			if ( oKhoa.value.trim().length > 20 ) {
				chay( 'khoa_ai', { khoa: oKhoa.value } );
			}
		};
		oKhoa.addEventListener( 'paste', function () {
			setTimeout( guiKhoa, 50 );
		} );
		oKhoa.addEventListener( 'change', guiKhoa );
	}
	var tuDoc = goc.querySelector( '[data-tu-doc]' );
	if ( tuDoc ) {
		var hopDoc = document.getElementById( 'tl-doc' );
		hopDoc.hidden = false;
		tuDoc.classList.add( 'mo' );
		chay( 'doc_web', {} ).then( function () {
			hopDoc.hidden = true;
			tuDoc.classList.remove( 'mo' );
		} );
	}
	var q = new URLSearchParams( location.search );
	var khungViet = document.getElementById( 'tl-viet' );
	if ( khungViet && q.get( 'viet' ) ) {
		history.replaceState( null, '', location.href.replace( /&viet=\d+/, '' ) );
		viet( q.get( 'viet' ) );
	} else if ( khungViet && khungViet.dataset.dang > 0 ) {
		viet( khungViet.dataset.dang, '', true );
	} else if ( q.get( 'mo' ) && document.getElementById( 'tl-bai-' + q.get( 'mo' ) ) ) {
		history.replaceState( null, '', location.href.replace( /&mo=\d+/, '' ) );
		document.getElementById( 'tl-bai-' + q.get( 'mo' ) ).showModal();
	}
	var muc = location.hash && goc.querySelector( 'details' + location.hash );
	if ( muc ) {
		muc.open = true;
	}
	if ( goc.querySelector( '[data-cho-tg]' ) ) {
		setInterval( function () {
			gui( 'tinh_hinh' ).then( function ( j ) {
				if ( j.data.tg ) {
					nho( 'Đã nối Telegram.' );
					veTrang();
				}
			} ).catch( function () {} );
		}, 4000 );
	}
}() );
