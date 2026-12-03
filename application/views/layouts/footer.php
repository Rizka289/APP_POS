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
	window.rp = function (n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); };
</script>
<?php if (isset($scripts)) echo $scripts; ?>
</body>
</html>
