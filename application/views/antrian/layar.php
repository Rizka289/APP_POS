<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Antrian - <?= e($store['name']) ?></title>
	<style>
		* { box-sizing: border-box; margin: 0; padding: 0; }
		body { font-family: 'Segoe UI', Arial, sans-serif; background: #111827; color: #fff; height: 100vh; display: flex; flex-direction: column; }
		header { padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; background: #1f2937; }
		header h1 { font-size: 1.8rem; }
		header .clock { font-size: 1.5rem; opacity: .8; }
		.wrap { flex: 1; display: grid; grid-template-columns: 1fr 1.4fr; gap: 1.5rem; padding: 1.5rem 2rem; min-height: 0; }
		.panel { border-radius: 1rem; padding: 1.2rem; display: flex; flex-direction: column; min-height: 0; }
		.panel h2 { font-size: 1.6rem; letter-spacing: .05em; margin-bottom: 1rem; }
		.prep { background: #374151; }
		.ready { background: #065f46; }
		.nums { display: flex; flex-wrap: wrap; gap: .8rem; align-content: flex-start; overflow: hidden; }
		.num { font-weight: 800; border-radius: .8rem; text-align: center; }
		.prep .num { font-size: 2.6rem; background: #4b5563; min-width: 6rem; padding: .4rem .8rem; }
		.ready .num { font-size: 5rem; background: #10b981; color: #022c22; min-width: 9rem; padding: .6rem 1rem; }
		.num small { display: block; font-size: 1rem; font-weight: 600; }
		.blink { animation: blink 1s ease 5; }
		@keyframes blink { 50% { background: #fde047; } }
		.empty { opacity: .5; font-size: 1.3rem; }
		footer { text-align: center; padding: .5rem; opacity: .5; font-size: .9rem; }
		@media (max-width: 800px) { .wrap { grid-template-columns: 1fr; } .ready .num { font-size: 3.5rem; } }
	</style>
</head>
<body>
	<header><h1><?= e($store['name']) ?></h1><div class="clock" id="clock"></div></header>
	<div class="wrap">
		<div class="panel prep"><h2>SEDANG DISIAPKAN</h2><div class="nums" id="prep"></div></div>
		<div class="panel ready"><h2>SILAKAN AMBIL ✓</h2><div class="nums" id="ready"></div></div>
	</div>
	<footer>Klik di mana saja sekali agar suara panggilan aktif · tekan F11 untuk layar penuh</footer>
<script>
(function () {
	var base = '<?= rtrim(site_url(), '/') ?>/', seen = null, audio = null;
	document.body.addEventListener('click', function () {
		if (!audio) try { audio = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {}
	});
	function ding() {
		if (!audio) return;
		[0, .25].forEach(function (t, i) {
			var o = audio.createOscillator(), g = audio.createGain();
			o.connect(g); g.connect(audio.destination); o.frequency.value = i ? 1046 : 784; g.gain.value = .25;
			o.start(audio.currentTime + t); o.stop(audio.currentTime + t + .22);
		});
	}
	function esc(s) { var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }
	function load() {
		fetch(base + 'antrian/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (!d.ok) return;
				var prep = d.rows.filter(function (r) { return r.status === 'menunggu' || r.status === 'dimasak'; });
				var ready = d.rows.filter(function (r) { return r.status === 'siap'; });
				var now = {}, fresh = false;
				ready.forEach(function (r) { now[r.id] = true; if (seen && !seen[r.id]) fresh = true; });
				document.getElementById('prep').innerHTML = prep.length
					? prep.map(function (r) { return '<div class="num">' + r.no + '</div>'; }).join('') : '<div class="empty">-</div>';
				document.getElementById('ready').innerHTML = ready.length
					? ready.map(function (r) { return '<div class="num' + (seen && !seen[r.id] ? ' blink' : '') + '">' + r.no + (r.name ? '<small>' + esc(r.name) + '</small>' : '') + '</div>'; }).join('')
					: '<div class="empty">Belum ada pesanan siap</div>';
				if (fresh) ding();
				seen = now;
			}).catch(function () {});
	}
	function clock() { var d = new Date(); document.getElementById('clock').textContent = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); }
	load(); clock();
	setInterval(load, 4000); setInterval(clock, 10000);
})();
</script>
</body>
</html>
