/* Hà Trang Gems — chuyển động khi cuộn (không phụ thuộc thư viện) */
(function () {
	'use strict';
	var root = document.documentElement;
	root.classList.add('mng-js');
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var desktop = window.matchMedia('(min-width: 1001px)');
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
	var clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };

	/* Thanh tiến trình */
	var bar = document.createElement('div');
	bar.className = 'mng-progress';
	document.body.appendChild(bar);

	/* Hiện dần */
	var reveals = $$('.mng-reveal');
	if ('IntersectionObserver' in window && !reduce) {
		var io = new IntersectionObserver(function (es) {
			es.forEach(function (e) {
				if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); }
			});
		}, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
		reveals.forEach(function (el) { io.observe(el); });
	} else {
		reveals.forEach(function (el) { el.classList.add('is-visible'); });
	}

	/* Đếm số */
	$$('.mng-count').forEach(function (el) {
		var to = parseFloat(el.getAttribute('data-to')) || 0, done = false;
		var run = function () {
			if (done) return; done = true;
			var t0 = performance.now(), dur = 1600;
			(function tick(t) {
				var p = clamp((t - t0) / dur, 0, 1), e = 1 - Math.pow(1 - p, 3);
				el.textContent = Math.round(to * e).toLocaleString('vi-VN');
				if (p < 1) requestAnimationFrame(tick);
			})(t0);
		};
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es, o) { if (es[0].isIntersecting) { run(); o.disconnect(); } }, { threshold: 0.6 }).observe(el);
		} else { run(); }
	});

	/* Sân khấu toàn màn hình từ đầu trang (.mng-fstage) */
	var fstage = $('.mng-fstage');
	var fBg = fstage ? $('.mng-fstage__bg', fstage) : null;
	var fChapters = fstage ? $$('.mng-fstage__chapter', fstage) : [];
	var fBangles = fstage ? $$('.mng-fstage__bangle', fstage) : [];
	var fPips = fstage ? $$('.mng-fstage__pip-img', fstage) : [];
	var fDots = fstage ? $$('.mng-fstage__dot', fstage) : [];
	var fNowEl = fstage ? $('.mng-fstage__now', fstage) : null;
	var fNameEl = fstage ? $('.mng-fstage__active-name', fstage) : null;
	var fPipLabel = fstage ? $('.mng-fstage__pip-label', fstage) : null;
	var fTotalStr = fChapters.length < 10 ? '0' + fChapters.length : String(fChapters.length);
	var fActive = -1;

	function setFstageActive(i) {
		if (i === fActive || !fChapters[i]) return;
		fActive = i;
		fChapters.forEach(function (c, k) { c.classList.toggle('is-active', k === i); });
		fBangles.forEach(function (b, k) { b.classList.toggle('is-active', k === i); });
		fPips.forEach(function (p, k) { p.classList.toggle('is-active', k === i); });
		fDots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
		var numStr = (i + 1 < 10 ? '0' : '') + (i + 1);
		if (fNowEl) fNowEl.textContent = numStr;
		if (fPipLabel) fPipLabel.textContent = numStr + ' / ' + fTotalStr;
		if (fNameEl) fNameEl.textContent = fChapters[i].getAttribute('data-name') || '';
		var acc = fChapters[i].getAttribute('data-accent');
		if (acc) fstage.style.setProperty('--mng-accent', acc);
	}

	if (fstage && fDots.length) {
		fDots.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var idx = parseInt(btn.getAttribute('data-jump') || '0', 10);
				if (fChapters[idx]) {
					fChapters[idx].scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			});
		});
	}

	/* Câu chuyện sản phẩm cũ (.mng-story) - giữ tương thích nếu trang phụ còn dùng */
	var story = $('.mng-story');
	var chapters = story ? $$('.mng-chapter', story) : [];
	var imgs = story ? $$('.mng-story__img', story) : [];
	var dots = story ? $$('.mng-story__dots i', story) : [];
	var nowEl = story ? $('.mng-story__now', story) : null;
	var current = -1;
	function setActive(i) {
		if (i === current) return;
		current = i;
		chapters.forEach(function (c, k) { c.classList.toggle('is-active', k === i); });
		imgs.forEach(function (m, k) { m.classList.toggle('is-active', k === i); if (k !== i) m.style.removeProperty('--mng-zoom'); });
		dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
		if (nowEl) nowEl.textContent = (i + 1 < 10 ? '0' : '') + (i + 1);
		if (chapters[i]) story.style.setProperty('--mng-accent', chapters[i].getAttribute('data-accent'));
	}

	/* Dải ảnh ngang */
	var rail = $('.mng-rail');
	var track = rail ? $('.mng-rail__track', rail) : null;
	function sizeRail() {
		if (!rail || !track) return;
		if (!desktop.matches) { rail.style.height = ''; track.style.transform = ''; return; }
		var dist = Math.max(0, track.scrollWidth - window.innerWidth);
		rail.style.height = (dist + window.innerHeight * 1.1) + 'px';
	}

	/* Hero cũ */
	var heroBg = $('.mng-hero__bg');
	var hero = $('.mng-hero');

	var ticking = false;
	function frame() {
		ticking = false;
		var y = window.scrollY, vh = window.innerHeight;
		var max = root.scrollHeight - vh;
		bar.style.transform = 'scaleX(' + (max > 0 ? y / max : 0) + ')';
		document.body.classList.toggle('mng-scrolled', y > 40);

		if (!reduce && hero && heroBg && y < vh * 1.2) {
			heroBg.style.transform = 'translate3d(0,' + (y * 0.22) + 'px,0) scale(' + (1 + y * 0.00008) + ')';
		}

		/* Chuyển động sân khấu toàn màn hình (.mng-fstage) */
		if (fstage && fChapters.length && desktop.matches) {
			var mid = vh * 0.52;
			var stageRect = fstage.getBoundingClientRect();
			var stageProg = clamp(-stageRect.top / Math.max(1, stageRect.height - vh), 0, 1);

			if (!reduce && fBg) {
				fBg.style.transform = 'translate3d(0,' + (-stageProg * 28).toFixed(1) + 'px,0) scale(' + (1.03 + stageProg * 0.04).toFixed(4) + ')';
			}

			var centers = fChapters.map(function (c) {
				var r = c.getBoundingClientRect();
				return r.top + r.height * 0.5;
			});

			/* Tính chỉ số nổi liên tục pos (0 .. N-1) theo nhịp cuộn */
			var pos = 0;
			var introShift = 0;
			if (centers[0] >= mid) {
				pos = 0;
				/* Phản hồi ngay từ pixel đầu tiên khi rời Hero tiến tới Chương 01 */
				var distHero = Math.max(1, centers[0] - mid);
				introShift = clamp(y / (y + distHero), 0, 1);
			} else if (centers[centers.length - 1] <= mid) {
				pos = centers.length - 1;
			} else {
				for (var k = 0; k < centers.length - 1; k++) {
					if (centers[k] <= mid && centers[k + 1] >= mid) {
						var frac = (mid - centers[k]) / Math.max(1, centers[k + 1] - centers[k]);
						pos = k + clamp(frac, 0, 1);
						break;
					}
				}
			}

			var nearest = clamp(Math.round(pos), 0, fChapters.length - 1);
			setFstageActive(nearest);

			fBangles.forEach(function (el, k) {
				if (reduce) {
					el.style.opacity = k === nearest ? '1' : '0';
					el.style.transform = 'none';
					el.style.filter = 'none';
					return;
				}
				var delta = k - pos;
				if (centers[0] > mid && k === 0) {
					/* Vòng 01 ở đầu trang: chuyển động nhẹ ngay khi bắt đầu cuộn */
					var sc0 = 0.96 + introShift * 0.08;
					var ty0 = (1 - introShift) * 14;
					var rot0 = (1 - introShift) * 6;
					el.style.opacity = '1';
					el.style.zIndex = '20';
					el.style.filter = 'none';
					el.style.transform = 'translate3d(0,' + ty0.toFixed(1) + 'px,0) scale(' + sc0.toFixed(3) + ') rotate(' + rot0.toFixed(2) + 'deg)';
					return;
				}
				if (centers[0] > mid && k === 1) {
					/* Vòng 02 lấp ló mờ ảo phía sau ở đầu trang để tạo chiều sâu */
					el.style.opacity = (0.18 + introShift * 0.14).toFixed(3);
					el.style.zIndex = '10';
					el.style.filter = 'blur(2.5px)';
					el.style.transform = 'translate3d(' + (155 - introShift * 30).toFixed(1) + 'px,' + (120 - introShift * 20).toFixed(1) + 'px,0) scale(0.58) rotate(14deg)';
					return;
				}
				var absD = Math.abs(delta);
				if (absD > 1.35) {
					el.style.opacity = '0';
					el.style.zIndex = '1';
					return;
				}
				var tx = delta * 118;
				var ty = delta * 140;
				var sc = 1.05 - absD * 0.34;
				var rot = delta * 15;
				var op = clamp(1 - Math.pow(absD, 1.35) * 0.98, 0, 1);
				var blur = absD > 0.32 ? (absD - 0.32) * 3.2 : 0;
				el.style.opacity = op.toFixed(3);
				el.style.zIndex = String(Math.round(25 - absD * 10));
				el.style.filter = blur > 0.2 ? 'blur(' + blur.toFixed(1) + 'px)' : 'none';
				el.style.transform = 'translate3d(' + tx.toFixed(1) + 'px,' + ty.toFixed(1) + 'px,0) scale(' + sc.toFixed(3) + ') rotate(' + rot.toFixed(2) + 'deg)';
			});
		}

		if (story && desktop.matches) {
			var midOld = vh * 0.5, best = 0, bestD = Infinity;
			chapters.forEach(function (c, k) {
				var r = c.getBoundingClientRect();
				var d = Math.abs((r.top + r.height / 2) - midOld);
				if (d < bestD) { bestD = d; best = k; }
			});
			setActive(best);
			var rOld = chapters[best].getBoundingClientRect();
			var pOld = clamp(0.5 - (rOld.top + rOld.height / 2 - midOld) / vh, 0, 1);
			if (!reduce && imgs[best]) imgs[best].style.setProperty('--mng-zoom', (1.02 + pOld * 0.07).toFixed(3));
		}

		if (rail && track && desktop.matches) {
			var rr = rail.getBoundingClientRect();
			var dist = Math.max(0, track.scrollWidth - window.innerWidth);
			var prog = clamp(-rr.top / Math.max(1, rr.height - vh), 0, 1);
			track.style.transform = 'translate3d(' + (-dist * prog) + 'px,0,0)';
		}
	}
	function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }
	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', function () { sizeRail(); onScroll(); });
	window.addEventListener('load', function () {
		sizeRail(); frame();
		/* header đã đổi bố cục: để theme tính lại việc gộp menu */
		var refit = function () { window.dispatchEvent(new Event('resize')); };
		setTimeout(refit, 150); setTimeout(refit, 900);
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(refit); }
	});
	sizeRail(); frame();

	/* Nút "Quét VietQR đặt ngay": chọn sẵn sản phẩm trong form đặt hàng */
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('[data-pick-product]');
		if (!a) return;
		var sel = document.getElementById('mng_product_id');
		if (sel) {
			sel.value = a.getAttribute('data-pick-product');
			sel.dispatchEvent(new Event('change', { bubbles: true }));
		}
	});

	/* Sao chép */
	window.mngCopyText = function (txt, btn) {
		if (!navigator.clipboard) return;
		navigator.clipboard.writeText(txt).then(function () {
			var old = btn.textContent; btn.textContent = 'Đã chép';
			setTimeout(function () { btn.textContent = old; }, 1400);
		});
	};
})();

/* Công cụ tìm ni vòng */
(function () {
	var range = document.getElementById('mng-hand');
	if (!range) return;
	var val = document.getElementById('mng-hand-val'), out = document.getElementById('mng-ni-val'), pick = document.getElementById('mng-ni-pick');
	function ni(w) { return w < 6.7 ? 52 : w < 7.2 ? 54 : w < 7.7 ? 56 : 58; }
	function update() { var w = parseFloat(range.value); val.textContent = w.toFixed(1); out.textContent = ni(w) + 'mm'; }
	range.addEventListener('input', update); update();
	pick.addEventListener('click', function () {
		var sel = document.getElementById('mng_ni_size');
		if (sel) { sel.value = ni(parseFloat(range.value)) + 'mm'; sel.dispatchEvent(new Event('change', { bubbles: true })); }
	});
})();

/* Đánh giá nội dung */
(function () {
	var box = document.querySelector('.mng-rate');
	if (!box || !window.MNG_AJAX) return;
	var id = box.getAttribute('data-post'), key = 'mng_rated_' + id;
	var sum = box.querySelector('.mng-rate__sum');
	if (localStorage.getItem(key)) { box.classList.add('is-done'); }
	box.querySelectorAll('button').forEach(function (b) {
		b.addEventListener('click', function () {
			if (localStorage.getItem(key)) return;
			var v = b.getAttribute('data-v'), fd = new FormData();
			fd.append('action', 'mng_rate_content'); fd.append('nonce', MNG_AJAX.nonce); fd.append('post', id); fd.append('v', v);
			fetch(MNG_AJAX.url, { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (d) {
				if (!d.success) return;
				localStorage.setItem(key, v); box.classList.add('is-done');
				sum.textContent = 'Cảm ơn bạn! ' + d.data.pct + '% người đọc thấy hữu ích (' + (d.data.yes + d.data.no) + ' lượt).';
				if (typeof gtag === 'function') gtag('event', 'content_rating', { value: v === 'yes' ? 1 : 0, content_id: id });
			});
		});
	});
})();

/* Remarketing: sự kiện gtag + khối "Bạn vừa xem" */
(function () {
	var g = function (n, p) { if (typeof gtag === 'function') gtag('event', n, p); };
	if (window.jQuery) {
		jQuery(document.body).on('added_to_cart', function (e, f, h, btn) {
			var el = btn && btn[0] ? btn[0] : null;
			g('add_to_cart', { currency: 'VND', items: [{ item_id: el ? (el.getAttribute('data-product_sku') || el.getAttribute('data-product_id')) : '' }] });
		});
	}
	if (document.body.classList.contains('woocommerce-checkout') && !document.body.classList.contains('woocommerce-order-received')) g('begin_checkout', { currency: 'VND' });
	if (document.body.classList.contains('woocommerce-cart')) g('view_cart', { currency: 'VND' });

	var KEY = 'mng_recent', list = [];
	try { list = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (x) { list = []; }
	var t = document.querySelector('h1.product_title');
	if (t && document.body.classList.contains('single-product')) {
		var og = document.querySelector('meta[property="og:image"]'), pr = document.querySelector('.summary .price');
		var item = { u: location.pathname + location.search, t: t.textContent.trim(), i: og ? og.content : '', p: pr ? pr.textContent.replace(/\s+/g, ' ').trim() : '' };
		list = list.filter(function (x) { return x.u !== item.u; }); list.unshift(item); list = list.slice(0, 6);
		try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (x) {}
	}
	var show = list.filter(function (x) { return x.u !== location.pathname + location.search; }).slice(0, 4);
	var anchor = document.querySelector('.mng-footer, footer#footer, #footer');
	if (show.length && anchor && !document.body.classList.contains('woocommerce-checkout')) {
		var s = document.createElement('section'); s.className = 'mng-recent';
		s.innerHTML = '<div class="mng-recent__in"><h3>Bạn vừa xem</h3><div class="mng-recent__grid">' + show.map(function (x) {
			return '<a href="' + x.u + '">' + (x.i ? '<img src="' + x.i + '" alt="' + x.t.replace(/\(.*\)/, '').replace(/"/g, '').trim() + '" loading="lazy">' : '') + '<span>' + x.t.replace(/\(.*\)/, '') + '</span><em>' + x.p + '</em></a>';
		}).join('') + '</div></div>';
		anchor.parentNode.insertBefore(s, anchor);
	}
})();
