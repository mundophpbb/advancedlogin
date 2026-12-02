/* Local QR Model 2 encoder: version 6, level L, byte mode, mask 0. */
(function (root) {
	'use strict';
	function multiply(a, b) {
		var result = 0;
		while (b) {
			if (b & 1) { result ^= a; }
			a = (a << 1) ^ ((a & 128) ? 285 : 0);
			b >>>= 1;
		}
		return result;
	}
	function parity(data) {
		var divisor = [1], power = 1, i, j, next, factor;
		for (i = 0; i < 18; i++) {
			next = new Array(divisor.length + 1).fill(0);
			for (j = 0; j < divisor.length; j++) {
				next[j] ^= divisor[j];
				next[j + 1] ^= multiply(divisor[j], power);
			}
			divisor = next;
			power = multiply(power, 2);
		}
		var work = data.concat(new Array(18).fill(0));
		for (i = 0; i < data.length; i++) {
			factor = work[i];
			for (j = 0; j < divisor.length; j++) { work[i + j] ^= multiply(divisor[j], factor); }
		}
		return work.slice(data.length);
	}
	function encode(text) {
		if (!/^[\x20-\x7e]{1,134}$/.test(text)) { throw new Error('Unsupported QR payload'); }
		var bits = [], i, j, r, c;
		function append(value, width) {
			for (var k = width - 1; k >= 0; k--) { bits.push((value >>> k) & 1); }
		}
		append(4, 4); append(text.length, 8);
		for (i = 0; i < text.length; i++) { append(text.charCodeAt(i), 8); }
		append(0, Math.min(4, 1088 - bits.length));
		while (bits.length % 8) { bits.push(0); }
		var data = [];
		for (i = 0; i < bits.length; i += 8) {
			var byte = 0;
			for (j = 0; j < 8; j++) { byte = (byte << 1) | bits[i + j]; }
			data.push(byte);
		}
		for (i = 0; data.length < 136; i++) { data.push(i % 2 ? 17 : 236); }
		var a = data.slice(0, 68), b = data.slice(68), pa = parity(a), pb = parity(b), words = [];
		for (i = 0; i < 68; i++) { words.push(a[i], b[i]); }
		for (i = 0; i < 18; i++) { words.push(pa[i], pb[i]); }
		var size = 41, matrix = [];
		for (i = 0; i < size; i++) { matrix.push(new Array(size).fill(null)); }
		function finder(y, x) {
			for (var dy = -1; dy <= 7; dy++) {
				for (var dx = -1; dx <= 7; dx++) {
					if (y + dy < 0 || y + dy >= size || x + dx < 0 || x + dx >= size) { continue; }
					matrix[y + dy][x + dx] = dy >= 0 && dy <= 6 && dx >= 0 && dx <= 6 && (dy === 0 || dy === 6 || dx === 0 || dx === 6 || (dy >= 2 && dy <= 4 && dx >= 2 && dx <= 4));
				}
			}
		}
		finder(0, 0); finder(0, 34); finder(34, 0);
		for (r = -2; r <= 2; r++) {
			for (c = -2; c <= 2; c++) { matrix[34 + r][34 + c] = Math.max(Math.abs(r), Math.abs(c)) !== 1; }
		}
		for (i = 8; i < 33; i++) { matrix[6][i] = matrix[i][6] = i % 2 === 0; }
		// Format bits for error correction L and mask 0 (BCH encoded).
		var format = 0x77c4;
		for (i = 0; i < 15; i++) {
			var dark = Boolean((format >>> i) & 1);
			matrix[i < 6 ? i : i < 8 ? i + 1 : size - 15 + i][8] = dark;
			matrix[8][i < 8 ? size - i - 1 : i === 8 ? 7 : 14 - i] = dark;
		}
		matrix[size - 8][8] = true;
		var index = 0, up = true;
		for (c = size - 1; c > 0; c -= 2) {
			if (c === 6) { c--; }
			for (i = 0; i < size; i++) {
				r = up ? size - 1 - i : i;
				for (j = 0; j < 2; j++) {
					var x = c - j;
					if (matrix[r][x] !== null) { continue; }
					var value = index < words.length * 8 ? (words[index >>> 3] >>> (7 - (index & 7))) & 1 : 0;
					matrix[r][x] = Boolean(value ^ ((r + x) % 2 === 0 ? 1 : 0));
					index++;
				}
			}
			up = !up;
		}
		return matrix;
	}
	if (typeof module === 'object' && module.exports) { module.exports = encode; return; }
	var holder = root.document.getElementById('al-totp-qr');
	if (!holder) { return; }
	var payload = holder.getAttribute('data-uri');
	holder.removeAttribute('data-uri');
	try {
		var matrix = encode(payload), canvas = root.document.createElement('canvas'), scale = 6, size = matrix.length;
		canvas.width = canvas.height = (size + 8) * scale;
		canvas.style.maxWidth = '100%'; canvas.style.height = 'auto';
		canvas.setAttribute('role', 'img'); canvas.setAttribute('aria-label', holder.getAttribute('data-label'));
		var ctx = canvas.getContext('2d');
		if (!ctx) { return; }
		ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
		ctx.fillStyle = '#000';
		matrix.forEach(function (row, y) { row.forEach(function (dark, x) { if (dark) { ctx.fillRect((x + 4) * scale, (y + 4) * scale, scale, scale); } }); });
		holder.appendChild(canvas); holder.hidden = false;
	} catch (error) { /* Manual enrollment remains available. */ }
}(typeof window !== 'undefined' ? window : null));
