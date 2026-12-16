<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="row g-2">
	<!-- ============ DAFTAR PRODUK ============ -->
	<div class="col-lg-7 col-xl-8">
		<div class="card h-100">
			<div class="card-body p-2">
				<div class="input-group mb-2">
					<span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
					<input id="search" class="form-control form-control-lg" placeholder="Scan barcode / ketik nama produk lalu Enter  (F2)" autocomplete="off" autofocus>
				</div>
				<div id="rekap" class="d-flex flex-wrap gap-1 align-items-center small mb-2 p-2 bg-light rounded border">
					<span class="text-muted">Memuat rekap hari ini...</span>
				</div>
				<div id="grid" class="product-grid"></div>
			</div>
		</div>
	</div>

	<!-- ============ KERANJANG ============ -->
	<div class="col-lg-5 col-xl-4">
		<div class="card h-100">
			<div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
				<span class="fw-semibold"><i class="bi bi-cart3"></i> Keranjang · <small class="text-muted"><?= e($store_name) ?></small></span>
				<button class="btn btn-sm btn-outline-danger" id="btnClear"><i class="bi bi-x-circle"></i> Kosongkan</button>
			</div>
			<div class="cart-list">
				<table class="table table-sm mb-0">
					<tbody id="cart"></tbody>
				</table>
				<div id="empty" class="text-center text-muted py-5"><i class="bi bi-cart-x fs-1"></i><br>Keranjang kosong</div>
			</div>
			<div class="card-footer bg-white">
				<div class="input-group mb-2">
					<span class="input-group-text"><i class="bi bi-person"></i></span>
					<input id="customer" class="form-control fw-semibold" maxlength="100" autocomplete="off"
						placeholder="<?= $antrian ? 'Atas nama (wajib) — mis. Budi / Mas baju merah' : 'Nama pelanggan (opsional)' ?>">
				</div>
				<div class="d-flex justify-content-between small"><span>Subtotal</span><span id="tSub">Rp 0</span></div>
				<div class="row g-1 my-1">
					<div class="col-7"><div class="input-group input-group-sm"><span class="input-group-text">Diskon Rp</span><input type="number" id="discount" class="form-control" value="0" min="0"></div></div>
					<div class="col-5"><div class="input-group input-group-sm"><span class="input-group-text">Pajak %</span><input type="number" id="tax" class="form-control" value="0" min="0" max="100"></div></div>
				</div>
				<div class="d-flex justify-content-between align-items-end">
					<span class="text-muted">TOTAL</span><span class="cart-total text-primary" id="tTotal">Rp 0</span>
				</div>
				<button class="btn btn-success btn-lg w-100 mt-2" id="btnPay" disabled><i class="bi bi-cash-stack"></i> BAYAR (F9)</button>
			</div>
		</div>
	</div>
</div>

<!-- ============ MODAL PEMBAYARAN ============ -->
<div class="modal fade" id="payModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
	<div class="modal-header"><h5 class="modal-title">Pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
	<div class="modal-body">
		<div class="text-center mb-3"><div class="text-muted">Total Belanja</div><div class="display-6 fw-bold text-primary" id="mTotal"></div></div>
		<?php if ($antrian): ?>
		<div class="btn-group w-100 mb-3" role="group">
			<input type="radio" class="btn-check" name="when" id="w_now" value="now" checked>
			<label class="btn btn-outline-success" for="w_now"><i class="bi bi-cash-coin"></i> Bayar sekarang</label>
			<input type="radio" class="btn-check" name="when" id="w_later" value="later">
			<label class="btn btn-outline-warning" for="w_later"><i class="bi bi-hourglass-split"></i> Bayar nanti (saat ambil)</label>
		</div>
		<?php endif; ?>
		<div class="mb-3" id="methodBox">
			<label class="form-label">Metode Bayar</label>
			<div class="btn-group w-100" role="group">
				<?php $i = 0; foreach (payment_methods() as $k => $lbl): ?>
					<input type="radio" class="btn-check" name="method" id="m_<?= $k ?>" value="<?= $k ?>" <?= $i++ === 0 ? 'checked' : '' ?>>
					<label class="btn btn-outline-primary" for="m_<?= $k ?>"><?= $lbl ?></label>
				<?php endforeach; ?>
			</div>
		</div>
		<div id="cashBox">
			<label class="form-label">Uang Diterima</label>
			<input type="number" id="paid" class="form-control form-control-lg text-end" min="0">
			<div class="d-flex flex-wrap gap-1 mt-2" id="quick"></div>
			<div class="d-flex justify-content-between mt-3 fs-5"><span>Kembalian</span><b id="mChange">Rp 0</b></div>
		</div>
		<div class="row g-2 mt-2">
			<div class="col-12"><div class="small text-muted">Atas nama: <b class="text-dark fs-6" id="mName">-</b></div></div>
			<div class="col-12"><input id="note" class="form-control form-control-sm" placeholder="Catatan pesanan (opsional, mis. saus dipisah)"></div>
		</div>
		<div class="d-flex align-items-center gap-3 mt-2">
			<div class="form-check mb-0"><input type="checkbox" class="form-check-input" id="autoPrint" checked><label class="form-check-label" for="autoPrint">Cetak struk otomatis</label></div>
			<div class="d-flex align-items-center gap-1 small ms-auto">Kertas
				<select id="paper" class="form-select form-select-sm" style="width:auto">
					<option value="58">58 mm (kecil)</option><option value="80">80 mm</option>
				</select>
			</div>
		</div>
	</div>
	<div class="modal-footer">
		<button class="btn btn-success btn-lg w-100" id="btnSave"><i class="bi bi-check2-circle"></i> Simpan Transaksi (Enter)</button>
	</div>
</div></div></div>

<?php if ($antrian): ?>
<div class="modal fade" id="queueModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content text-center">
	<div class="modal-body py-4">
		<div class="text-muted">Nomor Antrian</div>
		<div class="fw-bold text-primary" style="font-size:5rem;line-height:1" id="qNo"></div>
		<div class="text-muted small mt-2">Atas nama</div>
		<div id="qName" class="fw-bold fs-4"></div>
		<div id="qPay" class="mt-2"></div>
	</div>
	<div class="modal-footer justify-content-center">
		<a href="<?= site_url('antrian') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-list-ol"></i> Lihat Antrian</a>
		<button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Pesanan Berikutnya (Esc)</button>
	</div>
</div></div></div>
<?php endif; ?>

<?php ob_start(); ?>
<script>
(function () {
	var ANTRIAN = <?= $antrian ? 'true' : 'false' ?>;
	var products = <?= json_encode($products) ?>;
	var cart = {};          // { id: {id, name, price, qty, stock, unit} }
	var $ = function (id) { return document.getElementById(id); };
	var payModal;

	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

	// ---------- grid produk ----------
	function renderGrid(list) {
		if (!list.length) { $('grid').innerHTML = '<div class="text-muted p-3">Produk tidak ditemukan.</div>'; return; }
		$('grid').innerHTML = list.map(function (p) {
			var out = p.stock <= 0;
			return '<div class="product-tile' + (out ? ' out' : '') + '" data-id="' + p.id + '">' +
				'<div class="name">' + esc(p.name) + '</div>' +
				'<div class="text-primary fw-bold">' + rp(p.sell_price) + '</div>' +
				'<div class="small text-muted">Stok: ' + p.stock + ' ' + esc(p.unit) + '</div></div>';
		}).join('');
	}
	$('grid').addEventListener('click', function (e) {
		var t = e.target.closest('.product-tile'); if (!t) return;
		var p = products.find(function (x) { return x.id == t.dataset.id; });
		if (p) addToCart(p);
	});

	function search(q, enter) {
		fetch(APP.base + 'pos/search?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (r) { return r.json(); })
			.then(function (list) {
				products = list;
				// scan barcode -> langsung masuk keranjang
				if (enter) {
					var exact = list.filter(function (p) { return p.barcode && p.barcode === q; });
					if (exact.length === 1 || list.length === 1) {
						addToCart(exact[0] || list[0]);
						$('search').value = '';
						return search('', false);
					}
				}
				renderGrid(list);
			});
	}
	var timer;
	$('search').addEventListener('input', function () {
		clearTimeout(timer); var q = this.value.trim();
		timer = setTimeout(function () { search(q, false); }, 250);
	});
	$('search').addEventListener('keydown', function (e) {
		if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); search(this.value.trim(), true); }
	});

	// ---------- keranjang ----------
	function addToCart(p) {
		var it = cart[p.id];
		var cur = it ? it.qty : 0;
		if (cur + 1 > p.stock) { alert('Stok ' + p.name + ' tidak cukup (sisa ' + p.stock + ').'); return; }
		if (it) it.qty++; else cart[p.id] = { id: p.id, name: p.name, price: +p.sell_price, qty: 1, stock: +p.stock, unit: p.unit };
		renderCart();
	}
	// draft keranjang disimpan di browser (hilang otomatis setelah transaksi tersimpan)
	var DRAFT = 'pos_draft_' + <?= (int) $scope_store ?>;
	function saveDraft() {
		try {
			if (!Object.keys(cart).length) { sessionStorage.removeItem(DRAFT); return; }
			sessionStorage.setItem(DRAFT, JSON.stringify({ cart: cart, customer: $('customer').value, note: $('note').value,
				discount: $('discount').value, tax: $('tax').value }));
		} catch (e) {}
	}
	function loadDraft() {
		try {
			var d = JSON.parse(sessionStorage.getItem(DRAFT) || 'null');
			if (!d) return;
			cart = d.cart || {}; $('customer').value = d.customer || ''; $('note').value = d.note || '';
			$('discount').value = d.discount || 0; $('tax').value = d.tax || 0;
		} catch (e) {}
	}
	function renderCart() {
		saveDraft();
		var ids = Object.keys(cart);
		$('empty').style.display = ids.length ? 'none' : '';
		$('cart').innerHTML = ids.map(function (id) {
			var it = cart[id];
			return '<tr data-id="' + id + '">' +
				'<td><div class="fw-semibold small">' + esc(it.name) + '</div><small class="text-muted">' + rp(it.price) + '</small></td>' +
				'<td style="width:120px"><div class="input-group input-group-sm">' +
					'<button class="btn btn-outline-secondary" data-act="dec">-</button>' +
					'<input class="form-control text-center px-1" data-act="qty" value="' + it.qty + '">' +
					'<button class="btn btn-outline-secondary" data-act="inc">+</button></div></td>' +
				'<td class="money small fw-semibold">' + rp(it.price * it.qty) + '</td>' +
				'<td><button class="btn btn-sm text-danger" data-act="del"><i class="bi bi-trash"></i></button></td></tr>';
		}).join('');
		calc();
	}
	$('cart').addEventListener('click', function (e) {
		var b = e.target.closest('[data-act]'); if (!b) return;
		var id = b.closest('tr').dataset.id, it = cart[id];
		if (b.dataset.act === 'inc') { if (it.qty < it.stock) it.qty++; else alert('Stok tidak cukup.'); }
		if (b.dataset.act === 'dec') { it.qty--; if (it.qty <= 0) delete cart[id]; }
		if (b.dataset.act === 'del') delete cart[id];
		if (b.dataset.act !== 'qty') renderCart();
	});
	$('cart').addEventListener('change', function (e) {
		if (e.target.dataset.act !== 'qty') return;
		var id = e.target.closest('tr').dataset.id, q = parseInt(e.target.value, 10) || 0;
		if (q > cart[id].stock) { alert('Stok tidak cukup (sisa ' + cart[id].stock + ').'); q = cart[id].stock; }
		if (q <= 0) delete cart[id]; else cart[id].qty = q;
		renderCart();
	});
	$('btnClear').onclick = function () { if (Object.keys(cart).length && confirm('Kosongkan keranjang?')) { cart = {}; renderCart(); } };

	function totals() {
		var sub = 0; Object.keys(cart).forEach(function (id) { sub += cart[id].price * cart[id].qty; });
		var disc = Math.min(Math.max(+$('discount').value || 0, 0), sub);
		var tax = Math.round((sub - disc) * (Math.min(Math.max(+$('tax').value || 0, 0), 100)) / 100);
		return { sub: sub, disc: disc, tax: tax, total: sub - disc + tax };
	}
	function calc() {
		var t = totals();
		$('tSub').textContent = rp(t.sub);
		$('tTotal').textContent = rp(t.total);
		$('btnPay').disabled = !Object.keys(cart).length;
	}
	$('discount').addEventListener('input', calc);
	$('tax').addEventListener('input', calc);

	// ---------- pembayaran ----------
	function method() { return document.querySelector('input[name=method]:checked').value; }
	function later() { var w = document.querySelector('input[name=when]:checked'); return !!(w && w.value === 'later'); }
	function openPay() {
		if (!Object.keys(cart).length) return;
		var nm = $('customer').value.trim();
		if (ANTRIAN && !nm) {
			alert('Isi dulu nama pemesan (atas nama), supaya pesanan mudah dicari saat diambil.');
			$('customer').focus();
			return;
		}
		$('mName').textContent = nm || '-';
		var t = totals();
		$('mTotal').textContent = rp(t.total);
		$('paid').value = '';
		var opts = [t.total], steps = [5000, 10000, 20000, 50000, 100000];
		steps.forEach(function (s) { var v = Math.ceil(t.total / s) * s; if (opts.indexOf(v) < 0) opts.push(v); });
		$('quick').innerHTML = opts.slice(0, 5).map(function (v, i) {
			return '<button type="button" class="btn btn-sm btn-outline-secondary" data-v="' + v + '">' + (i === 0 ? 'Uang Pas' : rp(v)) + '</button>';
		}).join('');
		changeCalc(); toggleCash();
		payModal.show();
		setTimeout(function () { $('paid').focus(); }, 300);
	}
	function changeCalc() {
		var c = (+$('paid').value || 0) - totals().total;
		$('mChange').textContent = rp(Math.max(c, 0));
		$('mChange').className = c < 0 ? 'text-danger' : 'text-success';
	}
	function toggleCash() {
		$('methodBox').style.display = later() ? 'none' : '';
		$('cashBox').style.display = (!later() && method() === 'cash') ? '' : 'none';
		$('btnSave').innerHTML = later()
			? '<i class="bi bi-hourglass-split"></i> Simpan Pesanan, Bayar Nanti (Enter)'
			: '<i class="bi bi-check2-circle"></i> Simpan Transaksi (Enter)';
	}
	document.querySelectorAll('input[name=when]').forEach(function (r) { r.addEventListener('change', function () { toggleCash(); if (!later()) $('paid').focus(); }); });
	$('quick').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { $('paid').value = b.dataset.v; changeCalc(); } });
	$('paid').addEventListener('input', changeCalc);
	$('paid').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); save(); } });
	document.querySelectorAll('input[name=method]').forEach(function (r) { r.addEventListener('change', toggleCash); });
	$('btnPay').onclick = openPay;
	$('customer').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); openPay(); } });
	$('payModal').addEventListener('keydown', function (e) {
		if (e.key === 'Enter' && later() && e.target.tagName !== 'BUTTON') { e.preventDefault(); save(); }
	});
	$('btnSave').onclick = save;

	var saving = false;
	function save() {
		if (saving) return;
		var t = totals();
		if (!later() && method() === 'cash' && (+$('paid').value || 0) < t.total) { alert('Uang diterima kurang dari total.'); return; }
		saving = true; $('btnSave').disabled = true;

		var fd = new FormData();
		fd.append(APP.csrfName, APP.csrfHash);
		fd.append('items', JSON.stringify(Object.keys(cart).map(function (id) { return { product_id: +id, qty: cart[id].qty }; })));
		fd.append('discount', t.disc);
		fd.append('tax_percent', +$('tax').value || 0);
		fd.append('payment_method', method());
		fd.append('paid', method() === 'cash' ? (+$('paid').value || 0) : t.total);
		fd.append('customer_name', $('customer').value.trim());
		fd.append('note', $('note').value);
		fd.append('pay_later', later() ? 1 : 0);

		fetch(APP.base + 'pos/checkout', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(readJson)
			.then(function (res) {
				if (!res.ok) { alert(res.message); return; }
				payModal.hide();
				if ($('autoPrint').checked) printReceipt(res.receipt_url);
				if (ANTRIAN && res.queue_no) {
					$('qNo').textContent = res.queue_no;
					$('qName').textContent = $('customer').value;
					$('qPay').innerHTML = res.unpaid
						? '<span class="badge bg-warning text-dark fs-6">BELUM BAYAR · ' + rp(t.total) + '</span>'
						: '<span class="badge bg-success fs-6">LUNAS</span>';
					new bootstrap.Modal($('queueModal')).show();
				}
				var w = document.getElementById('w_now'); if (w) w.checked = true;
				cart = {}; $('discount').value = 0; $('customer').value = ''; $('note').value = '';
				renderCart(); search('', false); loadRekap();
				$('search').focus();
			})
			.catch(function (err) { ajaxError(err, saveDraft); })
			.finally(function () { saving = false; $('btnSave').disabled = false; });
	}

	// ---------- shortcut ----------
	document.addEventListener('keydown', function (e) {
		if (e.key === 'F2') { e.preventDefault(); $('search').focus(); $('search').select(); }
		if (e.key === 'F9') { e.preventDefault(); openPay(); }
	});

	// ukuran kertas struk disimpan di browser ini (dipakai halaman struk)
	try { $('paper').value = localStorage.getItem('pos_paper') || '58'; } catch (e) {}
	$('paper').addEventListener('change', function () { try { localStorage.setItem('pos_paper', this.value); } catch (e) {} });

	payModal = new bootstrap.Modal($('payModal'));
	// ---------- rekap hari ini per metode bayar ----------
	var COLOR = { cash: 'success', qris: 'primary', transfer: 'info', debit: 'secondary' };
	function loadRekap() {
		fetch(APP.base + 'pos/rekap', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(readJson)
			.then(function (d) {
				if (!d.ok) return;
				var h = '<b class="me-1"><i class="bi bi-calendar-check"></i> Hari ini' + (d.mine ? ' (transaksi saya)' : '') + ':</b>';
				Object.keys(d.methods).forEach(function (k) {
					var m = d.methods[k];
					if (!m.trx && k !== 'cash' && k !== 'qris') return; // transfer/debit tampil bila ada
					h += '<span class="badge text-bg-' + COLOR[k] + ' fs-6 fw-semibold">' + m.label + ' ' + rp(m.total) +
						' <small class="fw-normal">(' + m.trx + ')</small></span>';
				});
				h += '<span class="badge text-bg-dark fs-6">Total ' + rp(d.total) + ' <small class="fw-normal">(' + d.trx + ')</small></span>';
				if (d.unpaid.trx) h += '<span class="badge text-bg-warning fs-6">Belum bayar ' + rp(d.unpaid.total) + ' <small class="fw-normal">(' + d.unpaid.trx + ')</small></span>';
				h += '<span class="text-muted ms-auto">' + d.time + '</span>';
				$('rekap').innerHTML = h;
			}).catch(function () {});
	}
	loadRekap();
	setInterval(loadRekap, 60000);

	loadDraft();
	['customer', 'note', 'discount', 'tax'].forEach(function (id) { $(id).addEventListener('input', saveDraft); });
	renderGrid(products); renderCart();
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
