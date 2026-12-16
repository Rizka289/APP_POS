<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
		</main>
	</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
	// konfirmasi untuk tombol hapus / aksi berbahaya
	document.addEventListener('submit', function (e) {
		var msg = e.target.getAttribute('data-confirm');
		if (msg && !confirm(msg)) e.preventDefault();
	});
	// format angka rupiah
	// Baca balasan AJAX: JSON normal, atau beri pesan jelas bila sesi/token keamanan kedaluwarsa / server error
	window.readJson = function (r) {
		return r.text().then(function (t) {
			try { return JSON.parse(t); } catch (e) {
				var err = new Error(r.status === 403 || r.status === 401 || /not allowed|login/i.test(t) ? 'expired' : 'server');
				err.detail = t.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300);
				throw err;
			}
		});
	};
	window.ajaxError = function (err, beforeReload) {
		if (err && err.message === 'expired') {
			alert('Halaman ini sudah terbuka terlalu lama (mis. laptop sempat tidur), token keamanan kedaluwarsa.\n\nHalaman akan dimuat ulang otomatis. Data yang sedang diisi tetap tersimpan.');
			if (beforeReload) beforeReload();
			location.reload();
		} else if (err && err.message === 'server') {
			alert('Server mengirim error:\n\n' + (err.detail || '(kosong)') + '\n\nKirim screenshot pesan ini ke admin.');
		} else {
			alert('Tidak bisa terhubung ke server. Cek internet / XAMPP, lalu coba lagi.');
		}
	};
	window.rp = function (n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); };
	// cetak struk tanpa membuka jendela baru (popup yang tertutup di belakang bisa membuat halaman macet)
	window.printReceipt = function (url) {
		// HP / tablet: buka struk di tab baru (print dari iframe di Chrome HP bisa mencetak seluruh halaman kasir)
		if (/Android|iPhone|iPad|Mobile/i.test(navigator.userAgent)) {
			window.open(url + (url.indexOf('?') < 0 ? '?' : '&') + 'print=1', '_blank');
			return;
		}
		var old = document.getElementById('printFrame');
		if (old) old.parentNode.removeChild(old);
		var f = document.createElement('iframe');
		f.id = 'printFrame';
		f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
		f.src = url + (url.indexOf('?') < 0 ? '?' : '&') + 'print=1&frame=1';
		document.body.appendChild(f);
	};
</script>
<?php if (isset($scripts)) echo $scripts; ?>
</body>
</html>
