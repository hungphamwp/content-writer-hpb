( function () {
	'use strict';
	var C = window.hpbTroLy;
	var goc = document.querySelector( '.tl' );
	if ( ! C || ! goc ) {
		return;
	}
	var LAU = { tim_chu_de: 1, lam_moi: 1, bao_cao: 1, doc_web: 1 };
	var TEN = { tim_chu_de: 'AI đang nghĩ chủ đề', lam_moi: 'AI đang tìm bài cũ cần làm mới', bao_cao: 'Đang lập báo cáo', doc_web: 'AI đang đọc web' };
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
		document.getElementById( 'tl-lam' ).hidden = true;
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
			if ( viec === 'yc_dung' ) {
				bao( 'Đã dừng.', 'tot' );
				veTrang();
				return j;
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

	/* ---------- 1 ô làm hết ---------- */
	function hien( gi ) {
		var k = document.getElementById( 'tl-viet' );
		k.querySelector( '.tl-hoi' ).hidden = gi !== 'hoi';
		document.getElementById( 'tl-lam' ).hidden = gi !== 'lam';
		var m = document.getElementById( 'tl-mo-khoa' );
		if ( m ) {
			m.hidden = gi !== 'khoa';
		}
		window.scrollTo( { top: 0, behavior: 'smooth' } );
	}
	function gian() {
		var o = document.getElementById( 'tl-yc' ).chu;
		o.style.height = 'auto';
		o.style.height = Math.min( 320, o.scrollHeight + 4 ) + 'px';
	}
	function laKhoa( s ) {
		return /^(AIza|AQ\.|sk-)[\w.\-]{15,}$/.test( s.trim() );
	}
	function noi( viec, khoa ) {
		if ( khoa.trim().length < 15 || noi.ban ) {
			return;
		}
		noi.ban = true;
		bao( 'Đang kiểm khoá...', 'cho' );
		gui( viec, viec === 'khoa_ai' ? { khoa: khoa } : {} ).then( function ( j ) {
			noi.ban = false;
			if ( ! j.success ) {
				bao( j.data.chu, 'loi' );
				return;
			}
			C.co = true;
			bao( 'Đã nối AI.', 'tot' );
			if ( document.getElementById( 'tl-yc' ).chu.value.trim().length > 3 ) {
				nhan();
			} else {
				hien( 'hoi' );
			}
		} ).catch( function () {
			noi.ban = false;
			bao( 'Mất kết nối tới máy chủ, thử lại.', 'loi' );
		} );
	}
	function nhan() {
		var f = document.getElementById( 'tl-yc' );
		var chu = f.chu.value.trim();
		// Dán nhầm khoá AI vào ô chính thì nhận luôn, không gửi khoá đi như 1 yêu cầu.
		if ( laKhoa( chu ) ) {
			f.chu.value = '';
			localStorage.removeItem( 'hpbtl_yc' );
			noi( 'khoa_ai', chu );
			return;
		}
		if ( chu.length < 4 ) {
			f.chu.focus();
			bao( 'Gõ điều bạn muốn hoặc dán 1 link vào ô nhé.' );
			return;
		}
		if ( ! C.co ) {
			hien( 'khoa' );
			return;
		}
		var nut = f.querySelector( '.tl-nut' );
		nut.disabled = true;
		gui( 'yc_nhan', { chu: chu, che_do: f.che_do.value } ).then( function ( j ) {
			nut.disabled = false;
			if ( ! j.success ) {
				bao( j.data.chu, 'loi' );
				return;
			}
			f.chu.value = '';
			localStorage.removeItem( 'hpbtl_yc' );
			ve( j.data.yc );
			theo();
		} ).catch( function () {
			nut.disabled = false;
			bao( 'Mất kết nối tới máy chủ, thử lại.', 'loi' );
		} );
	}
	function the( ten, lop, chu ) {
		var e = document.createElement( ten );
		if ( lop ) {
			e.className = lop;
		}
		if ( chu ) {
			e.textContent = chu;
		}
		return e;
	}
	function nutNho( chu, viec, id, lop ) {
		var b = the( 'button', 'tl-nut ' + ( lop || '' ), chu );
		b.dataset.viec = viec;
		if ( id ) {
			b.dataset.id = id;
		}
		return b;
	}
	var BUOC = [ '', 'Đang viết', 'Đang kiểm', 'Đang sửa chỗ chưa đạt', 'Đang tìm ảnh và làm SEO' ];
	function ve( y ) {
		var o = document.getElementById( 'tl-lam' );
		var dang = y.tt === 'dang';
		var len = y.bai.filter( function ( b ) {
			return b.tt === 'xong';
		} ).length;
		var cho = y.bai.filter( function ( b ) {
			return b.tt === 'cho_duyet';
		} ).length;
		var ten = dang ? 'Máy đang làm, bạn cứ để đó' : ( y.tt === 'hen' ? 'Mai máy làm tiếp' : ( y.tt === 'loi' ? 'Chưa làm được' : ( len ? 'Xong, ' + len + ' bài đã lên web' : ( cho ? 'Xong, ' + cho + ' bài chờ bạn xem' : 'Đã dừng' ) ) ) );
		o.textContent = '';
		o.appendChild( the( 'h1', '', ten ) );
		o.appendChild( the( 'p', 'tl-phu', dang && y.hieu ? y.hieu : 'Yêu cầu của bạn: ' + y.chu ) );
		if ( y.loi ) {
			o.appendChild( the( 'p', 'tl-bao canh', y.loi ) );
		}
		if ( dang && ! y.bai.length ) {
			var c = the( 'div', 'tl-doc' );
			c.appendChild( the( 'span', 'tl-xoay' ) );
			c.appendChild( the( 'b', '', y.khau === 'doc' ? 'Đang đọc web và link của bạn' : 'Đang chọn bài nên viết' ) );
			o.appendChild( c );
		}
		var ul = the( 'ul', 'tl-kq' );
		y.bai.forEach( function ( b ) {
			var li = the( 'li', b.tt );
			var a = the( 'span', 'tl-kq-anh' );
			if ( b.anh ) {
				var im = the( 'img' );
				im.src = b.anh;
				im.alt = '';
				a.appendChild( im );
			} else if ( b.tt === 'dang_lam' ) {
				a.appendChild( the( 'span', 'tl-xoay' ) );
			}
			li.appendChild( a );
			var g = the( 'div' );
			g.appendChild( the( 'b', '', b.tieu_de ) );
			g.appendChild( the( 'span', '', { xong: 'Đã đăng', cho_duyet: b.can ? 'Chờ bạn xem: ' + b.can : 'Viết xong, chờ bạn xem', dang_lam: BUOC[ y.buoc ] || 'Đang viết', cho: dang ? 'Chờ tới lượt' : 'Chưa viết', sau: 'Để dành viết sau', loi: 'Chưa viết được: ' + b.loi, go: 'Đã gỡ khỏi web' }[ b.tt ] || '' ) );
			li.appendChild( g );
			var n = the( 'div', 'tl-nuts' );
			if ( b.link ) {
				var x = the( 'a', 'tl-nut', 'Xem bài' );
				x.href = b.link;
				x.target = '_blank';
				n.appendChild( x );
				if ( ! dang ) {
					var s = the( 'a', 'tl-nut nhat', 'Sửa' );
					s.href = b.sua;
					n.appendChild( s );
					var h = nutNho( 'Gỡ xuống', 'go_bai', b.id, 'nhat' );
					h.dataset.chac = 'Gỡ bài này khỏi web? Bài vẫn còn trong bản nháp.';
					n.appendChild( h );
				}
			} else if ( b.tt === 'cho_duyet' && document.getElementById( 'tl-bai-' + b.id ) ) {
				var d = the( 'button', 'tl-nut chinh', 'Đọc và đăng' );
				d.dataset.mo = b.id;
				n.appendChild( d );
			} else if ( b.tt === 'loi' && ! dang ) {
				var l = the( 'button', 'tl-nut', 'Thử lại' );
				l.dataset.viet = b.id;
				n.appendChild( l );
			}
			li.appendChild( n );
			ul.appendChild( li );
		} );
		if ( y.bai.length ) {
			o.appendChild( ul );
		}
		if ( y.tuan ) {
			o.appendChild( the( 'p', 'tl-bao tot', 'Từ nay mỗi tuần tự có ' + y.tuan + ' bài, ' + ( y.che_do === 'tu_dong' ? 'đạt điểm thì tự đăng.' : 'viết xong chờ bạn xem.' ) + ' Tắt ở khung Tự động viết.' ) );
		}
		var f = the( 'div', 'tl-nuts tl-lam-duoi' );
		if ( dang || y.tt === 'hen' ) {
			f.appendChild( the( 'span', 'tl-phu', dang ? 'Mỗi bài khoảng 1 đến 3 phút. Đóng trang này máy vẫn làm tiếp.' : '' ) );
			f.appendChild( nutNho( 'Dừng lại', 'yc_dung', 0, 'nhat' ) );
		} else {
			var m = the( 'button', 'tl-nut chinh to', y.tt === 'loi' ? 'Sửa yêu cầu' : 'Yêu cầu mới' );
			m.addEventListener( 'click', function () {
				localStorage.setItem( 'hpbtl_an', y.ma );
				if ( y.tt === 'loi' && y.chu.length < 200 ) {
					document.getElementById( 'tl-yc' ).chu.value = y.chu;
				}
				hien( 'hoi' );
				gian();
				document.getElementById( 'tl-yc' ).chu.focus();
			} );
			f.appendChild( m );
			if ( y.tt !== 'loi' ) {
				var hs = the( 'a', '', 'Sửa thông tin AI đang biết về bạn' );
				hs.href = C.ho_so;
				f.appendChild( hs );
			}
		}
		o.appendChild( f );
		if ( o.hidden ) {
			hien( 'lam' );
		}
	}
	// Trang đang mở thì tự thúc từng khâu, không phụ thuộc cron của hosting.
	function theo() {
		var truoc = '', dung = false;
		function thuc() {
			if ( dung ) {
				return;
			}
			gui( 'yc_chay' ).catch( function () {} ).then( function () {
				setTimeout( thuc, 1500 );
			} );
		}
		function hoi() {
			gui( 'yc_xem' ).then( function ( j ) {
				var y = j.data.yc;
				if ( ! y ) {
					return;
				}
				var nay = JSON.stringify( [ y.tt, y.khau, y.hieu, y.buoc, y.bai ] );
				if ( nay !== truoc ) {
					truoc = nay;
					ve( y );
				}
				if ( y.tt === 'dang' ) {
					setTimeout( hoi, 2500 );
				} else if ( ! dung ) {
					dung = true;
					// Tải lại để các khung bên dưới có bài mới.
					if ( y.bai.length ) {
						veTrang();
					}
				}
			} ).catch( function () {
				setTimeout( hoi, 5000 );
			} );
		}
		thuc();
		hoi();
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
		if ( n && n.hasAttribute( 'data-dien' ) ) {
			var oy = document.getElementById( 'tl-yc' );
			oy.chu.value = n.textContent;
			localStorage.setItem( 'hpbtl_yc', n.textContent );
			gian();
			oy.chu.focus();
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
		if ( e.target.id === 'tl-yc' ) {
			e.preventDefault();
			nhan();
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
	var oYc = document.getElementById( 'tl-yc' );
	if ( oYc ) {
		oYc.chu.value = localStorage.getItem( 'hpbtl_yc' ) || '';
		oYc.chu.addEventListener( 'input', function () {
			localStorage.setItem( 'hpbtl_yc', oYc.chu.value );
			gian();
		} );
		oYc.chu.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && ( e.metaKey || e.ctrlKey ) ) {
				e.preventDefault();
				nhan();
			}
		} );
		gian();
		if ( C.yc && ( C.yc.tt === 'dang' || C.yc.tt === 'hen' || ( C.yc.giay < 86400 && localStorage.getItem( 'hpbtl_an' ) !== C.yc.ma ) ) ) {
			ve( C.yc );
			if ( C.yc.tt === 'dang' ) {
				theo();
			}
		}
	}
	var oKhoa = document.getElementById( 'tl-khoa' );
	if ( oKhoa ) {
		oKhoa.addEventListener( 'paste', function () {
			setTimeout( function () {
				noi( 'khoa_ai', oKhoa.value );
			}, 50 );
		} );
		oKhoa.addEventListener( 'change', function () {
			noi( 'khoa_ai', oKhoa.value );
		} );
		var dan = document.getElementById( 'tl-dan' );
		dan.hidden = ! ( navigator.clipboard && navigator.clipboard.readText );
		dan.addEventListener( 'click', function () {
			navigator.clipboard.readText().then( function ( k ) {
				oKhoa.value = k.trim();
				if ( laKhoa( oKhoa.value ) ) {
					noi( 'khoa_ai', oKhoa.value );
				} else {
					oKhoa.value = '';
					bao( 'Chưa thấy khoá nào vừa chép. Bấm biểu tượng chép ở trang Google rồi thử lại.', 'loi' );
				}
			}, function () {
				oKhoa.focus();
				bao( 'Trình duyệt không cho dán tự động. Bấm vào ô rồi dán.', 'loi' );
			} );
		} );
		var san = document.getElementById( 'tl-khoa-san' );
		if ( san ) {
			san.addEventListener( 'click', function () {
				noi( 'khoa_san', 'dung-khoa-dang-co-tren-web' );
			} );
		}
		document.getElementById( 'tl-ve-o' ).addEventListener( 'click', function () {
			hien( 'hoi' );
		} );
	}
	var q = new URLSearchParams( location.search );
	var khungViet = document.getElementById( 'tl-viet' );
	if ( khungViet && khungViet.dataset.dang > 0 ) {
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
