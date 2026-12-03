/*
 * Turns product images into a light MP4 in the shop owner's browser. It needs no AI, no credits
 * and no ffmpeg on the server, so it works on any host. Every frame is a pure function of time,
 * which lets the same drawing code serve the live previews and the frame-by-frame encoder.
 */
(function (root) {
	'use strict';

	var QUALITY = {
		ultra: { long: 480, fps: 12, kbps: 260 },
		light: { long: 640, fps: 15, kbps: 450 }
	};
	var SHAPES = { square: 1, portrait: 0.8, landscape: 16 / 9, vertical: 9 / 16 };
	// High, Main, then Baseline at level 3.1, which every current phone plays.
	var CODECS = ['avc1.64001F', 'avc1.4D401F', 'avc1.42001F'];
	var KEYFRAME_SECONDS = 2;
	var RETRIES = 2;
	var FONTS = {
		sans: '"Helvetica Neue",Helvetica,Arial,sans-serif',
		serif: 'Georgia,"Times New Roman",serif'
	};
	var TAU = Math.PI * 2;

	function clamp(v, a, b) { return Math.max(a === undefined ? 0 : a, Math.min(b === undefined ? 1 : b, v)); }
	function lerp(a, b, q) { return a + (b - a) * q; }
	function easeOut(q) { return 1 - Math.pow(1 - q, 3); }
	function easeInOut(q) { return q < 0.5 ? 4 * q * q * q : 1 - Math.pow(-2 * q + 2, 3) / 2; }
	function backOut(q) { var c = 1.7; return 1 + (c + 1) * Math.pow(q - 1, 3) + c * Math.pow(q - 1, 2); }
	function appear(t, start, len) { return easeOut(clamp((t - start) / len)); }

	function roundRect(c, x, y, w, h, r) {
		r = Math.min(r, w / 2, h / 2);
		c.beginPath();
		c.moveTo(x + r, y);
		c.arcTo(x + w, y, x + w, y + h, r);
		c.arcTo(x + w, y + h, x, y + h, r);
		c.arcTo(x, y + h, x, y, r);
		c.arcTo(x, y, x + w, y, r);
		c.closePath();
	}

	function font(c, kind, size, weight) {
		c.font = (weight || 700) + ' ' + Math.round(size) + 'px ' + (FONTS[kind] || FONTS.sans);
	}

	function wrapLines(c, text, maxWidth, maxLines) {
		var words = String(text || '').split(/\s+/).filter(Boolean), lines = [], line = '';
		words.forEach(function (word) {
			var next = line ? line + ' ' + word : word;
			if (c.measureText(next).width <= maxWidth || !line) {
				line = next;
			} else {
				lines.push(line);
				line = word;
			}
		});
		if (line) { lines.push(line); }
		if (lines.length > maxLines) {
			lines = lines.slice(0, maxLines);
			var last = lines[maxLines - 1];
			while (last.length > 1 && c.measureText(last + '…').width > maxWidth) { last = last.slice(0, -1); }
			lines[maxLines - 1] = last.replace(/\s+$/, '') + '…';
		} else if (lines.length && c.measureText(lines[lines.length - 1]).width > maxWidth) {
			var only = lines[lines.length - 1];
			while (only.length > 1 && c.measureText(only + '…').width > maxWidth) { only = only.slice(0, -1); }
			lines[lines.length - 1] = only + '…';
		}
		return lines;
	}

	function fillBg(c, W, H, bg) {
		var colors = bg && bg.length ? bg : ['#ffffff'];
		if (colors.length > 1) {
			var g = c.createLinearGradient(0, 0, W, H);
			colors.forEach(function (color, i) { g.addColorStop(i / (colors.length - 1), color); });
			c.fillStyle = g;
		} else {
			c.fillStyle = colors[0];
		}
		c.fillRect(0, 0, W, H);
	}

	// Blur by shrinking and stretching: canvas filters are missing in Safari, and a smooth
	// background also costs almost nothing to encode.
	var blurCache = new WeakMap();
	function fillBlur(c, W, H, pic, dim) {
		var small = blurCache.get(pic);
		if (!small) {
			small = document.createElement('canvas');
			small.width = 28;
			small.height = 28;
			var sc = small.getContext('2d');
			sc.imageSmoothingQuality = 'high';
			sc.drawImage(pic, 0, 0, 28, 28);
			blurCache.set(pic, small);
		}
		c.imageSmoothingQuality = 'high';
		c.drawImage(small, 0, 0, W, H);
		c.fillStyle = 'rgba(0,0,0,' + (dim === undefined ? 0.22 : dim) + ')';
		c.fillRect(0, 0, W, H);
	}

	function motion(kind, p, i) {
		var e = easeInOut(p), m = { s: 1, x: 0, y: 0 };
		if ('mix' === kind) { kind = ['zoomIn', 'panLR', 'zoomOut', 'panDU'][i % 4]; }
		switch (kind) {
			case 'zoomIn': m.s = 1 + 0.14 * e; break;
			case 'zoomOut': m.s = 1.14 - 0.14 * e; break;
			case 'panLR': m.s = 1.18; m.x = lerp(-0.07, 0.07, e); break;
			case 'panDU': m.s = 1.18; m.y = lerp(0.07, -0.07, e); break;
			case 'drift': m.s = 1.12 + 0.04 * e; m.x = lerp(-0.04, 0.04, e); m.y = lerp(0.03, -0.03, e); break;
			case 'breathe': m.s = 1.03 + 0.04 * Math.sin(p * Math.PI); break;
			case 'pop': m.s = 0.8 + 0.2 * backOut(clamp(p / 0.25)) + 0.03 * p; break;
		}
		return m;
	}

	// A lone image gets close-ups on later slides, so a one-photo product still has several shots.
	function closeUp(m, i, count) {
		if (count > 1 || !i) { return m; }
		m.s *= 1.28;
		m.x += [0, -0.08, 0.08, 0][i % 4];
		m.y += [0, -0.06, 0.07, 0.05][i % 4];
		return m;
	}

	function drawPic(c, pic, box, mode, m, multiply) {
		var scale = 'cover' === mode ? Math.max(box.w / pic.width, box.h / pic.height) : Math.min(box.w / pic.width, box.h / pic.height);
		var w = pic.width * scale, h = pic.height * scale;
		c.save();
		c.translate(box.x + box.w / 2 + m.x * box.w, box.y + box.h / 2 + m.y * box.h);
		c.scale(m.s, m.s);
		if (multiply) { c.globalCompositeOperation = 'multiply'; }
		c.imageSmoothingQuality = 'high';
		c.drawImage(pic, -w / 2, -h / 2, w, h);
		c.restore();
	}

	var LAYOUTS = {
		cover: function (c, W, H, pic, m) {
			drawPic(c, pic, { x: 0, y: 0, w: W, h: H }, 'cover', m);
		},
		contain: function (c, W, H, pic, m, tpl) {
			var pad = Math.min(W, H) * 0.08;
			drawPic(c, pic, { x: pad, y: pad, w: W - pad * 2, h: H - pad * 2 }, 'contain', m, tpl.blend);
		},
		card: function (c, W, H, pic, m, tpl) {
			var u = Math.min(W, H), pad = u * 0.1, box = { x: pad, y: pad, w: W - pad * 2, h: H - pad * 2 };
			c.save();
			c.shadowColor = 'rgba(0,0,0,.28)';
			c.shadowBlur = u * 0.05;
			c.shadowOffsetY = u * 0.015;
			c.fillStyle = tpl.card || '#ffffff';
			roundRect(c, box.x, box.y, box.w, box.h, u * 0.035);
			c.fill();
			c.restore();
			c.save();
			roundRect(c, box.x, box.y, box.w, box.h, u * 0.035);
			c.clip();
			var inner = u * 0.04;
			m.s = Math.min(m.s, 1.08);
			drawPic(c, pic, { x: box.x + inner, y: box.y + inner, w: box.w - inner * 2, h: box.h - inner * 2 }, 'contain', m, true);
			c.restore();
		}
	};

	// Layouts that float the product leave room below it, so the text never covers it.
	var FULL_BLEED = { cover: 1 };
	var TEXT_ROOM = { lower: 0.25, caption: 0.25, pill: 0.13, burst: 0.13 };
	function textRoom(H, u, tpl, opts) {
		if (FULL_BLEED[tpl.layout] || (!opts.name && !opts.price)) { return H; }
		return H - (TEXT_ROOM[tpl.text] || 0) * u;
	}

	function paintSlide(c, W, H, i, p, tpl, data, opts) {
		var count = data.pics.length, pic = data.pics[i % count];
		if ('blur' === tpl.bg) { fillBlur(c, W, H, pic); } else { fillBg(c, W, H, tpl.bg); }
		var m = closeUp(motion(tpl.motion, p, i), i, count);
		(LAYOUTS[tpl.layout] || LAYOUTS.cover)(c, W, textRoom(H, Math.min(W, H), tpl, opts), pic, m, tpl, i, data);
	}

	var TRANSITIONS = {
		cut: function (c, W, H, a, b, q) { c.drawImage(q < 0.5 ? a : b, 0, 0); },
		fade: function (c, W, H, a, b, q) {
			c.drawImage(a, 0, 0);
			c.globalAlpha = q;
			c.drawImage(b, 0, 0);
			c.globalAlpha = 1;
		},
		slideL: function (c, W, H, a, b, q) { var e = easeInOut(q); c.drawImage(a, -W * e, 0); c.drawImage(b, W * (1 - e), 0); },
		flash: function (c, W, H, a, b, q) { flashTo(c, W, H, a, b, q, '#ffffff'); }
	};

	function flashTo(c, W, H, a, b, q, color) {
		c.drawImage(q < 0.5 ? a : b, 0, 0);
		c.globalAlpha = q < 0.5 ? q * 2 : 2 - q * 2;
		c.fillStyle = color;
		c.fillRect(0, 0, W, H);
		c.globalAlpha = 1;
	}

	var FX = {
		shine: function (c, W, H, t, dur) {
			var q = ((t / dur) * 2) % 1, x = lerp(-W * 0.5, W * 1.5, q), g = c.createLinearGradient(x - W * 0.2, 0, x + W * 0.2, H * 0.4);
			g.addColorStop(0, 'rgba(255,255,255,0)');
			g.addColorStop(0.5, 'rgba(255,255,255,.28)');
			g.addColorStop(1, 'rgba(255,255,255,0)');
			c.fillStyle = g;
			c.fillRect(0, 0, W, H);
		}
	};

	function nameLines(c, data, opts, maxWidth, lines) {
		return opts.name && data.name ? wrapLines(c, data.name, maxWidth, lines) : [];
	}
	function priceOf(data, opts) { return opts.price && data.price ? data.price : ''; }

	function drawPrice(c, data, opts, x, y, size, color, align, kind) {
		var price = priceOf(data, opts);
		if (!price) { return 0; }
		c.textAlign = align;
		c.textBaseline = 'alphabetic';
		font(c, kind || 'sans', size, 800);
		c.fillStyle = color;
		c.fillText(price, x, y);
		var width = c.measureText(price).width;
		if (data.on_sale && data.regular) {
			var side = 'right' === align ? x - width - size * 0.4 : ('center' === align ? x - width / 2 - size * 0.4 : x + width + size * 0.4);
			var sideAlign = 'center' === align || 'right' === align ? 'right' : 'left';
			font(c, kind || 'sans', size * 0.62, 500);
			c.globalAlpha = 0.7;
			c.textAlign = sideAlign;
			c.fillText(data.regular, side, y);
			var w2 = c.measureText(data.regular).width, sx = 'right' === sideAlign ? side - w2 : side;
			c.fillRect(sx, y - size * 0.2, w2, Math.max(1, size * 0.05));
			c.globalAlpha = 1;
		}
		return width;
	}

	function fg(tpl, fallback) { return tpl.ink || fallback; }

	var TEXTS = {
		none: function () {},
		lower: function (c, W, H, t, dur, tpl, data, opts) {
			var lines, u = Math.min(W, H), q = appear(t, 0.25, 0.5), pad = u * 0.045, nameSize = u * 0.05;
			font(c, tpl.font, nameSize);
			lines = nameLines(c, data, opts, W - pad * 2, 2);
			var price = priceOf(data, opts);
			if (!lines.length && !price) { return; }
			var h = pad * 1.5 + lines.length * nameSize * 1.2 + (price ? u * 0.07 : 0), y = H - h * q;
			c.fillStyle = tpl.bar || 'rgba(0,0,0,.72)';
			c.fillRect(0, y, W, h + 2);
			c.fillStyle = tpl.accent || '#ffd23f';
			c.fillRect(0, y, W, Math.max(2, u * 0.008));
			c.textAlign = 'left';
			c.textBaseline = 'alphabetic';
			font(c, tpl.font, nameSize);
			c.fillStyle = fg(tpl, '#ffffff');
			lines.forEach(function (line, k) { c.fillText(line, pad, y + pad * 0.9 + nameSize * 0.9 + k * nameSize * 1.2); });
			drawPrice(c, data, opts, pad, y + h - pad * 0.55, u * 0.058, tpl.accent || '#ffd23f', 'left', tpl.font);
		},
		caption: function (c, W, H, t, dur, tpl, data, opts) {
			var u = Math.min(W, H), q = appear(t, 0.35, 0.7), size = u * 0.052, base = H - u * 0.07;
			font(c, tpl.font || 'serif', size, 500);
			var lines = nameLines(c, data, opts, W - u * 0.16, 2), price = priceOf(data, opts);
			if (!lines.length && !price) { return; }
			if (tpl.scrim !== false) {
				var g = c.createLinearGradient(0, H * 0.58, 0, H);
				g.addColorStop(0, 'rgba(0,0,0,0)');
				g.addColorStop(1, 'rgba(0,0,0,.62)');
				c.fillStyle = g;
				c.globalAlpha = q;
				c.fillRect(0, H * 0.58, W, H * 0.42);
			}
			c.globalAlpha = q;
			c.textAlign = 'center';
			c.textBaseline = 'alphabetic';
			var color = fg(tpl, '#ffffff'), y = base - (price ? u * 0.075 : 0) - (lines.length - 1) * size * 1.2 + (1 - q) * u * 0.03;
			c.fillStyle = color;
			font(c, tpl.font || 'serif', size, 500);
			lines.forEach(function (line, k) { c.fillText(line, W / 2, y + k * size * 1.2); });
			if (price) {
				c.fillStyle = tpl.accent || color;
				c.fillRect(W / 2 - u * 0.05, base - u * 0.052, u * 0.1, Math.max(1, u * 0.003));
				drawPrice(c, data, opts, W / 2, base + u * 0.012, u * 0.046, tpl.accent || color, 'center', tpl.font || 'serif');
			}
			c.globalAlpha = 1;
		},
		pill: function (c, W, H, t, dur, tpl, data, opts) {
			var u = Math.min(W, H), q = appear(t, 0.3, 0.4), size = u * 0.042, pad = u * 0.03, h = size * 1.9;
			font(c, tpl.font, size, 700);
			var line = nameLines(c, data, opts, W - u * 0.2, 1)[0];
			if (line) {
				var w = c.measureText(line).width + pad * 2, y = H - u * 0.05 - h;
				c.globalAlpha = q;
				c.fillStyle = tpl.bar || 'rgba(255,255,255,.94)';
				roundRect(c, u * 0.05, y, w, h, h / 2);
				c.fill();
				c.fillStyle = fg(tpl, '#111111');
				c.textAlign = 'left';
				c.textBaseline = 'middle';
				c.fillText(line, u * 0.05 + pad, y + h / 2 + u * 0.002);
				c.globalAlpha = 1;
			}
			var price = priceOf(data, opts);
			if (price) {
				var pq = appear(t, 0.6, 0.4);
				font(c, tpl.font, size * 1.12, 800);
				var pw = c.measureText(price).width + pad * 2;
				c.globalAlpha = pq;
				c.fillStyle = tpl.accent || '#111111';
				roundRect(c, W - pw - u * 0.05, u * 0.05, pw, h * 1.08, h / 2);
				c.fill();
				c.fillStyle = tpl.onAccent || '#ffffff';
				c.textAlign = 'center';
				c.textBaseline = 'middle';
				c.fillText(price, W - pw / 2 - u * 0.05, u * 0.05 + h * 0.54 + u * 0.002);
				c.globalAlpha = 1;
			}
		},
		burst: function (c, W, H, t, dur, tpl, data, opts) {
			TEXTS.pill(c, W, H, t, dur, tpl, data, { name: opts.name, price: false });
			var price = priceOf(data, opts);
			if (!price) { return; }
			var u = Math.min(W, H), q = backOut(clamp((t - 0.35) / 0.4)), pulse = 1 + 0.035 * Math.sin(t * 5), r = u * 0.17 * q * pulse;
			if (r <= 0) { return; }
			var cx = W - u * 0.2, cy = u * 0.2;
			c.save();
			c.translate(cx, cy);
			c.rotate(-0.12 + t * 0.05);
			c.fillStyle = tpl.accent || '#e11d2e';
			c.beginPath();
			for (var k = 0; k < 28; k++) {
				var a = k / 28 * TAU, rr = k % 2 ? r : r * 1.16;
				c[k ? 'lineTo' : 'moveTo'](Math.cos(a) * rr, Math.sin(a) * rr);
			}
			c.closePath();
			c.fill();
			c.fillStyle = tpl.onAccent || '#ffffff';
			c.textAlign = 'center';
			c.textBaseline = 'middle';
			var size = u * 0.075;
			font(c, tpl.font, size, 800);
			while (c.measureText(price).width > r * 1.75 && size > 8) { size -= 1; font(c, tpl.font, size, 800); }
			c.fillText(price, 0, 0);
			c.restore();
		}
	};

	function drawSale(c, W, H, t, tpl, data, opts) {
		if (!opts.badge || !data.on_sale || 'burst' === tpl.text || !data.sale_pct) { return; }
		var u = Math.min(W, H), q = backOut(clamp((t - 0.5) / 0.4));
		if (q <= 0) { return; }
		var r = u * 0.082 * q, cx = u * 0.05 + u * 0.082, cy = u * 0.14;
		c.fillStyle = tpl.saleBg || '#e11d2e';
		c.beginPath();
		c.arc(cx, cy, r, 0, TAU);
		c.fill();
		c.fillStyle = '#ffffff';
		c.textAlign = 'center';
		c.textBaseline = 'middle';
		font(c, 'sans', u * 0.052 * q, 800);
		c.fillText('-' + data.sale_pct + '%', cx, cy + u * 0.002);
	}

	var OUTRO_SECONDS = 1.15;
	function drawOutro(c, W, H, t, dur, tpl, data, opts) {
		if (!tpl.outro || !opts.outro) { return; }
		var start = dur - OUTRO_SECONDS, q = appear(t, start, 0.3);
		if (q <= 0) { return; }
		var u = Math.min(W, H), size = u * 0.07;
		c.globalAlpha = q;
		fillBg(c, W, H, tpl.outroBg || ['#111111']);
		font(c, tpl.font, size, 800);
		var lines = nameLines(c, data, opts, W - u * 0.16, 2), color = tpl.outroInk || '#ffffff', y = H / 2 - u * 0.12 - (lines.length - 1) * size * 0.6;
		c.fillStyle = color;
		c.textAlign = 'center';
		c.textBaseline = 'middle';
		lines.forEach(function (line, k) { c.fillText(line, W / 2, y + k * size * 1.2); });
		drawPrice(c, data, opts, W / 2, H / 2 + u * 0.03, u * 0.075, tpl.accent || color, 'center', tpl.font);
		if (data.cta) {
			font(c, tpl.font, u * 0.05, 800);
			var w = c.measureText(data.cta).width + u * 0.1, h = u * 0.105;
			c.fillStyle = tpl.accent || '#ffd23f';
			roundRect(c, (W - w) / 2, H / 2 + u * 0.09, w, h, h / 2);
			c.fill();
			c.fillStyle = tpl.onAccent || '#111111';
			c.textAlign = 'center';
			c.textBaseline = 'middle';
			c.fillText(data.cta, W / 2, H / 2 + u * 0.09 + h / 2 + u * 0.002);
		}
		c.globalAlpha = 1;
	}

	function buffers(W, H) {
		var make = function () {
			var cv = document.createElement('canvas');
			cv.width = W;
			cv.height = H;
			return cv;
		};
		return { a: make(), b: make() };
	}

	function slideCount(tpl, dur) { return Math.max(1, Math.round(dur / (tpl.slide || 2.2))); }

	/*
	 * Draw one moment of a template.
	 */
	function draw(c, W, H, t, dur, tpl, data, opts, buf) {
		var usable = dur - (tpl.outro && opts.outro ? OUTRO_SECONDS * 0.6 : 0);
		var n = slideCount(tpl, usable), len = usable / n, tr = Math.min(tpl.tr || 0.55, len * 0.4);
		var i = Math.min(n - 1, Math.floor(t / len));
		var local = function (k) { return clamp((t - (k * len - tr)) / (len + tr)); };
		c.setTransform(1, 0, 0, 1, 0, 0);
		c.globalAlpha = 1;
		c.globalCompositeOperation = 'source-over';
		var q = i < n - 1 ? (t - ((i + 1) * len - tr)) / tr : -1;
		if (q >= 0) {
			var ca = buf.a.getContext('2d'), cb = buf.b.getContext('2d');
			paintSlide(ca, W, H, i, local(i), tpl, data, opts);
			paintSlide(cb, W, H, i + 1, local(i + 1), tpl, data, opts);
			(TRANSITIONS[tpl.trans] || TRANSITIONS.fade)(c, W, H, buf.a, buf.b, clamp(q), tpl);
		} else {
			paintSlide(c, W, H, i, local(i), tpl, data, opts);
		}
		if (tpl.fx && FX[tpl.fx]) { FX[tpl.fx](c, W, H, t, dur, tpl); }
		(TEXTS[tpl.text] || TEXTS.none)(c, W, H, t, dur, tpl, data, opts);
		drawSale(c, W, H, t, tpl, data, opts);
		drawOutro(c, W, H, t, dur, tpl, data, opts);
	}

	function dimensions(quality, shape) {
		var q = QUALITY[quality] || QUALITY.light, ratio = SHAPES[shape] || 1, W, H;
		if (ratio >= 1) { W = q.long; H = q.long / ratio; } else { H = q.long; W = q.long * ratio; }
		return { W: Math.round(W / 2) * 2, H: Math.round(H / 2) * 2 };
	}

	function normalize(opts) {
		var o = opts || {};
		return {
			duration: Number(o.duration) || 5,
			quality: QUALITY[o.quality] ? o.quality : 'light',
			shape: SHAPES[o.shape] ? o.shape : 'square',
			name: o.name !== false,
			price: o.price !== false,
			badge: o.badge !== false,
			outro: o.outro !== false
		};
	}

	function pickCodec(config) {
		if (!root.VideoEncoder) { return Promise.resolve(null); }
		var tryNext = function (k) {
			if (k >= CODECS.length) { return Promise.resolve(null); }
			var candidate = Object.assign({}, config, { codec: CODECS[k] });
			return root.VideoEncoder.isConfigSupported(candidate).then(function (res) {
				return res && res.supported ? candidate : tryNext(k + 1);
			}, function () { return tryNext(k + 1); });
		};
		return tryNext(0);
	}

	function supported() {
		return pickCodec({ width: 640, height: 640, bitrate: 450000, framerate: 15 }).then(function (c) { return !!c && !!root.Mp4Muxer; });
	}

	// A MessageChannel keeps running in a background tab, where setTimeout slows to once a second.
	function breathe() {
		return new Promise(function (resolve) {
			var ch = new MessageChannel();
			ch.port1.onmessage = function () { ch.port1.close(); resolve(); };
			ch.port2.postMessage(0);
		});
	}

	function encodeFrames(spec, onProgress) {
		var config = {
			width: spec.W,
			height: spec.H,
			bitrate: spec.kbps * 1000,
			framerate: spec.fps,
			latencyMode: 'quality',
			bitrateMode: 'variable',
			avc: { format: 'avc' }
		};
		return pickCodec(config).then(function (chosen) {
			if (!chosen) { throw new Error('unsupported'); }
			var failure = null;
			var muxer = new root.Mp4Muxer.Muxer({
				target: new root.Mp4Muxer.ArrayBufferTarget(),
				video: { codec: 'avc', width: spec.W, height: spec.H, frameRate: spec.fps },
				fastStart: 'in-memory',
				firstTimestampBehavior: 'offset'
			});
			var encoder = new root.VideoEncoder({
				output: function (chunk, meta) { muxer.addVideoChunk(chunk, meta); },
				error: function (e) { failure = e; }
			});
			encoder.configure(chosen);
			var canvas = document.createElement('canvas');
			canvas.width = spec.W;
			canvas.height = spec.H;
			var ctx = canvas.getContext('2d', { alpha: false });
			var usPerFrame = Math.round(1000000 / spec.fps);
			var i = 0;
			var step = function () {
				if (failure) { throw failure; }
				if (i >= spec.frames) { return null; }
				return Promise.resolve(spec.drawFrame(ctx, i)).then(function () {
					var frame = new root.VideoFrame(canvas, { timestamp: i * usPerFrame, duration: usPerFrame });
					encoder.encode(frame, { keyFrame: 0 === i % Math.max(1, spec.fps * KEYFRAME_SECONDS) });
					frame.close();
					i++;
					if (onProgress) { onProgress(i / spec.frames); }
					return drain();
				}).then(step);
			};
			// setTimeout slows to once a second in a background tab, and not every browser has the
			// encoder's dequeue event, so this yields through a MessageChannel until it has room.
			var drain = function () {
				return breathe().then(function () {
					return encoder.encodeQueueSize > 3 ? drain() : null;
				});
			};
			return Promise.resolve().then(step).then(function () {
				return encoder.flush();
			}).then(function () {
				encoder.close();
				muxer.finalize();
				if (failure) { throw failure; }
				return new Blob([muxer.target.buffer], { type: 'video/mp4' });
			}, function (e) {
				// Free the hardware encoder before passing the error on.
				try { if ('closed' !== encoder.state) { encoder.close(); } } catch (ignore) { /* already closed */ }
				throw e;
			});
		});
	}

	// Re-encode for less when a busy template overshoots its budget. The budget is the point.
	function encodeWithinBudget(spec, seconds, onProgress) {
		var budget = spec.kbps * 125 * seconds * 1.25;
		var attempt = function (k, kbps) {
			return encodeFrames(Object.assign({}, spec, { kbps: kbps }), onProgress).then(function (blob) {
				if (blob.size <= budget || k >= RETRIES) {
					return { blob: blob, kbps: kbps };
				}
				return attempt(k + 1, Math.round(kbps * 0.68));
			});
		};
		return attempt(0, spec.kbps);
	}

	function loadPics(sources) {
		return Promise.all(sources.map(function (src) {
			return fetch(src).then(function (r) { return r.blob(); }).then(function (b) { return root.createImageBitmap(b); }).catch(function () { return null; });
		})).then(function (pics) { return pics.filter(Boolean); });
	}

	/*
	 * Decode what the server sent for a product, once, before drawing it.
	 */
	function prepare(product) {
		var data = Object.assign({}, product);
		return loadPics(product.images || []).then(function (pics) {
			if (!pics.length) { throw new Error('no-images'); }
			data.pics = pics;
			return data;
		});
	}

	function render(tpl, data, options, onProgress) {
		var o = normalize(options), size = dimensions(o.quality, o.shape), q = QUALITY[o.quality];
		var buf = buffers(size.W, size.H), frames = Math.round(o.duration * q.fps);
		return encodeWithinBudget({
			W: size.W,
			H: size.H,
			fps: q.fps,
			kbps: q.kbps,
			frames: frames,
			drawFrame: function (ctx, i) { draw(ctx, size.W, size.H, i / q.fps, o.duration, tpl, data, o, buf); }
		}, o.duration, onProgress).then(function (res) {
			return { blob: res.blob, size: res.blob.size, width: size.W, height: size.H, fps: q.fps, duration: o.duration, kbps: res.kbps };
		});
	}

	// A moment for a still preview: the text is in and no transition is under way.
	function stillTime(tpl, o) {
		var usable = o.duration - (tpl.outro && o.outro ? OUTRO_SECONDS * 0.6 : 0), len = usable / slideCount(tpl, usable);
		return Math.min(len - Math.min(tpl.tr || 0.55, len * 0.4) - 0.05, 1);
	}

	/*
	 * Draw a template on a preview canvas. Previews are small, so they stay cheap.
	 */
	function frame(canvas, tpl, data, options, t) {
		var o = normalize(options), ratio = SHAPES[o.shape] || 1, W = canvas.width, H = Math.round(W / ratio);
		if (canvas.height !== H) { canvas.height = H; }
		if (!canvas._aipvgBuf || canvas._aipvgBuf.a.width !== W || canvas._aipvgBuf.a.height !== H) { canvas._aipvgBuf = buffers(W, H); }
		draw(canvas.getContext('2d'), W, H, t === undefined ? stillTime(tpl, o) : t, o.duration, tpl, data, o, canvas._aipvgBuf);
	}

	function animate(canvas, tpl, data, options) {
		var o = normalize(options), started = performance.now(), raf = 0, stopped = false;
		var tick = function (now) {
			if (stopped) { return; }
			// The first timestamp can fall just before `started`.
			frame(canvas, tpl, data, o, (Math.max(0, now - started) / 1000) % o.duration);
			raf = root.requestAnimationFrame(tick);
		};
		raf = root.requestAnimationFrame(tick);
		return function () {
			stopped = true;
			root.cancelAnimationFrame(raf);
		};
	}

	/*
	 * Re-encode a finished video (one from an AI service) small, on hosts without ffmpeg.
	 */
	function lighten(url, quality, onProgress) {
		var q = QUALITY[quality] || QUALITY.light, video = document.createElement('video'), objectUrl = '';
		video.muted = true;
		video.playsInline = true;
		video.preload = 'auto';
		return fetch(url, { credentials: 'same-origin' }).then(function (r) {
			if (!r.ok) { throw new Error('fetch ' + r.status); }
			return r.blob();
		}).then(function (blob) {
			objectUrl = URL.createObjectURL(blob);
			return new Promise(function (resolve, reject) {
				video.onloadeddata = resolve;
				video.onerror = function () { reject(new Error('decode')); };
				video.src = objectUrl;
			});
		}).then(function () {
			var ratio = video.videoWidth / video.videoHeight, W, H;
			if (ratio >= 1) { W = Math.min(q.long, video.videoWidth); H = W / ratio; } else { H = Math.min(q.long, video.videoHeight); W = H * ratio; }
			W = Math.round(W / 2) * 2;
			H = Math.round(H / 2) * 2;
			var seconds = video.duration;
			// A stream without a known length would never finish encoding.
			if (!isFinite(seconds) || seconds <= 0 || !video.videoWidth || !video.videoHeight) { throw new Error('decode'); }
			var frames = Math.max(1, Math.round(seconds * q.fps));
			var seek = function (at) {
				return new Promise(function (resolve, reject) {
					video.onseeked = resolve;
					video.onerror = function () { reject(new Error('decode')); };
					video.currentTime = at;
				});
			};
			return encodeWithinBudget({
				W: W,
				H: H,
				fps: q.fps,
				kbps: q.kbps,
				frames: frames,
				drawFrame: function (ctx, i) {
					return seek(Math.min(seconds - 0.001, i / q.fps)).then(function () { ctx.drawImage(video, 0, 0, W, H); });
				}
			}, seconds, onProgress).then(function (res) {
				return { blob: res.blob, size: res.blob.size, width: W, height: H, fps: q.fps, duration: seconds };
			});
		}).then(function (res) {
			if (objectUrl) { URL.revokeObjectURL(objectUrl); }
			return res;
		}, function (e) {
			if (objectUrl) { URL.revokeObjectURL(objectUrl); }
			throw e;
		});
	}

	root.AIPVGMicro = {
		QUALITY: QUALITY,
		SHAPES: SHAPES,
		supported: supported,
		breathe: breathe,
		prepare: prepare,
		render: render,
		frame: frame,
		animate: animate,
		lighten: lighten,
		dimensions: dimensions
	};
}(window));
