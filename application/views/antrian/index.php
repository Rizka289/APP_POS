<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
	.q-col { background: #eef1f5; border-radius: .5rem; padding: .5rem; min-height: 60vh; }
	.q-col h6 { font-weight: 700; padding: .25rem .25rem .5rem; margin: 0; display: flex; justify-content: space-between; }
	.q-card { background: #fff; border-radius: .5rem; padding: .6rem .7rem; margin-bottom: .5rem; border-left: 5px solid #adb5bd; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
	.q-card.menunggu { border-left-color: #6c757d; }
	.q-card.dimasak { border-left-color: #fd7e14; }
	.q-card.siap { border-left-color: #198754; }
	.q-card .no { font-size: 2rem; font-weight: 800; line-height: 1; }
	.q-card .items { font-size: .9rem; margin: .35rem 0; }
	.q-card.late .mins { color: #dc3545; font-weight: 700; }
	.q-new { animation: qflash 1.2s ease 2; }
	@keyframes qflash { 50% { background: #fff3cd; } }
</style>

<div class="d-flex flex-wrap gap-2 align-items-center mb-2">
	<div class="me-auto">
		<b><?= e($store['name']) ?></b> · <?= tgl(date('Y-m-d')) ?>
		<span class="text-muted small ms-2">diperbarui otomatis <span id="lastUp">-</span></span>
	</div>
	<div class="input-group input-group-sm" style="max-width:260px">
		<span class="input-group-text"><i class="bi bi-search"></i></span>
		<input id="find" class="form-control" placeholder="Cari nama / nomor pesanan..." autocomplete="off">
	</div>
	<div class="form-check form-switch mb-0">
		<input class="form-check-input" type="checkbox" id="sound" checked>
		<label class="form-check-label small" for="sound">Bunyi pesanan baru</label>
	</div>
	<a href="<?= site_url('pos') ?>" class="btn btn-sm btn-success"><i class="bi bi-cart3"></i> Kasir</a>
	<a href="<?= site_url('antrian/layar') ?>" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-tv"></i> Layar Pelanggan</a>
</div>

<div class="row g-2">
	<div class="col-md-4"><div class="q-col"><h6><span><i class="bi bi-hourglass"></i> MENUNGGU</span><span class="badge bg-secondary" id="c_menunggu">0</span></h6><div id="l_menunggu"></div></div></div>
	<div class="col-md-4"><div class="q-col"><h6><span><i class="bi bi-fire"></i> SEDANG DIMASAK</span><span class="badge bg-warning text-dark" id="c_dimasak">0</span></h6><div id="l_dimasak"></div></div></div>
	<div class="col-md-4"><div class="q-col"><h6><span><i class="bi bi-bell"></i> SIAP DIAMBIL</span><span class="badge bg-success" id="c_siap">0</span></h6><div id="l_siap"></div></div></div>
</div>

<div class="card mt-3">
	<div class="card-header bg-white small fw-semibold"><i class="bi bi-check2-all"></i> Sudah diserahkan (15 terakhir hari ini)</div>
	<div class="card-body py-2 small" id="l_selesai">-</div>
</div>

<!-- Modal pelunasan -->
<div class="modal fade" id="payQ" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
	<div class="modal-header"><h5 class="modal-title">Pembayaran Antrian <span id="pNo"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
	<div class="modal-body">
		<div class="text-center mb-3"><div class="text-muted">Total</div><div class="display-6 fw-bold text-primary" id="pTotal"></div></div>
		<div class="btn-group w-100 mb-3" role="group">
			<?php $i = 0; foreach (payment_methods() as $k => $lbl): ?>
				<input type="radio" class="btn-check" name="pm" id="pm_<?= $k ?>" value="<?= $k ?>" <?= $i++ === 0 ? 'checked' : '' ?>>
				<label class="btn btn-outline-primary" for="pm_<?= $k ?>"><?= $lbl ?></label>
			<?php endforeach; ?>
		</div>
		<div id="pCash">
			<label class="form-label">Uang Diterima</label>
			<input type="number" id="pPaid" class="form-control form-control-lg text-end" min="0">
			<div class="d-flex flex-wrap gap-1 mt-2" id="pQuick"></div>
			<div class="d-flex justify-content-between mt-3 fs-5"><span>Kembalian</span><b id="pChange">Rp 0</b></div>
		</div>
		<div class="form-check mt-3"><input type="checkbox" class="form-check-input" id="pFinish"><label class="form-check-label" for="pFinish">Langsung tandai <b>Selesai</b> (pesanan diserahkan)</label></div>
		<div class="form-check"><input type="checkbox" class="form-check-input" id="pPrint"><label class="form-check-label" for="pPrint">Cetak struk lunas</label></div>
	</div>
	<div class="modal-footer"><button class="btn btn-success btn-lg w-100" id="pSave"><i class="bi bi-check2-circle"></i> Simpan Pembayaran (Enter)</button></div>
</div></div></div>

<?php ob_start(); ?>
<script>
(function () {
	var $ = function (id) { return document.getElementById(id); };
	var rows = [], known = null, payModal = new bootstrap.Modal($('payQ')), cur = null, busy = false;
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

	function beep() {
		if (!$('sound').checked) return;
		try {
			var c = new (window.AudioContext || window.webkitAudioContext)(), o = c.createOscillator(), g = c.createGain();
			o.connect(g); g.connect(c.destination); o.frequency.value = 880; g.gain.value = .15;
			o.start(); setTimeout(function () { o.frequency.value = 1320; }, 150); setTimeout(function () { o.stop(); c.close(); }, 320);
		} catch (e) {}
	}

	var BTN = {
		menunggu: [['dimasak', 'warning', 'bi-fire', 'Mulai Masak'], ['siap', 'outline-success', 'bi-bell', 'Siap']],
		dimasak:  [['siap', 'success', 'bi-bell', 'Siap Diambil'], ['menunggu', 'outline-secondary', 'bi-arrow-left', '']],
		siap:     [['selesai', 'primary', 'bi-check2-all', 'Selesai / Diambil'], ['dimasak', 'outline-secondary', 'bi-arrow-left', '']]
	};

	function card(r, fresh) {
		var late = r.status !== 'siap' && r.minutes >= 15;
		var btns = (BTN[r.status] || []).map(function (b) {
			if (b[0] === 'selesai' && r.unpaid) {
				return '<button class="btn btn-sm btn-success" data-pay="' + r.id + '" data-finish="1"><i class="bi bi-cash-coin"></i> Bayar & Serahkan</button>';
			}
			return '<button class="btn btn-sm btn-' + b[1] + '" data-id="' + r.id + '" data-to="' + b[0] + '" title="' + (b[3] || 'Kembalikan') + '"><i class="bi ' + b[2] + '"></i> ' + b[3] + '</button>';
		});
		if (r.unpaid && r.status !== 'siap') btns.push('<button class="btn btn-sm btn-outline-success" data-pay="' + r.id + '"><i class="bi bi-cash-coin"></i> Bayar</button>');
		return '<div class="q-card ' + r.status + (late ? ' late' : '') + (fresh ? ' q-new' : '') + '">' +
			'<div class="d-flex justify-content-between align-items-start"><div class="no">' + r.no + '</div>' +
			'<div class="text-end small">' + (r.unpaid ? '<span class="badge bg-warning text-dark">BELUM BAYAR ' + rp(r.total) + '</span>' : '<span class="badge bg-success">Lunas</span>') +
			'<div class="text-muted mt-1">' + r.time + ' · <span class="mins">' + r.minutes + ' mnt</span></div></div></div>' +
			'<div class="fw-bold fs-5 text-primary"><i class="bi bi-person"></i> ' + (r.name ? esc(r.name) : '<span class="text-muted fs-6 fw-normal">tanpa nama</span>') + '</div>' +
			'<div class="items">' + r.items.map(function (i) { return '<div>' + i.q + ' × ' + esc(i.n) + '</div>'; }).join('') + '</div>' +
			(r.note ? '<div class="small text-danger mb-1"><i class="bi bi-chat-left-text"></i> ' + esc(r.note) + '</div>' : '') +
			'<div class="d-flex flex-wrap gap-1">' + btns.join('') + '</div></div>';
	}

	function match(r) {
		var q = $('find').value.trim().toLowerCase();
		return !q || String(r.no) === q || (r.name || '').toLowerCase().indexOf(q) >= 0;
	}
	function render() {
		var ids = {}, newOrder = false;
		['menunggu', 'dimasak', 'siap'].forEach(function (st) {
			var list = rows.filter(function (r) { return r.status === st && match(r); });
			$('c_' + st).textContent = list.length;
			$('l_' + st).innerHTML = list.length ? list.map(function (r) {
				var fresh = known && !known[r.id];
				if (fresh) newOrder = true;
				return card(r, fresh);
			}).join('') : '<div class="text-muted small p-2">Kosong</div>';
		});
		var done = rows.filter(function (r) { return r.status === 'selesai' && match(r); });
		$('l_selesai').innerHTML = done.length ? done.map(function (r) {
			return '<span class="badge bg-light text-dark border me-1 mb-1">#' + r.no + (r.name ? ' ' + esc(r.name) : '') + '</span>';
		}).join('') : '-';
		rows.forEach(function (r) { ids[r.id] = true; });
		if (newOrder) beep();
		known = ids;
	}

	function load() {
		fetch(APP.base + 'antrian/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (r) { return r.json(); })
			.then(function (d) { if (d.ok) { rows = d.rows; render(); $('lastUp').textContent = d.now; } })
			.catch(function () { $('lastUp').textContent = 'gagal terhubung, mencoba lagi...'; });
	}

	function post(url, data) {
		var fd = new FormData();
		fd.append(APP.csrfName, APP.csrfHash);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(APP.base + url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); });
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-to]');
		if (b) {
			b.disabled = true;
			post('antrian/status/' + b.dataset.id + '/' + b.dataset.to).then(function (res) { if (!res.ok) alert(res.message); load(); });
			return;
		}
		var p = e.target.closest('[data-pay]');
		if (p) openPay(+p.dataset.pay, !!p.dataset.finish);
	});

	// ---------- pelunasan ----------
	function pm() { return document.querySelector('input[name=pm]:checked').value; }
	function openPay(id, finish) {
		cur = rows.filter(function (r) { return r.id === id; })[0];
		if (!cur) return;
		$('pNo').textContent = '#' + cur.no + (cur.name ? ' (' + cur.name + ')' : '');
		$('pTotal').textContent = rp(cur.total);
		$('pPaid').value = '';
		$('pFinish').checked = finish || cur.status === 'siap';
		var opts = [cur.total];
		[5000, 10000, 20000, 50000, 100000].forEach(function (s) { var v = Math.ceil(cur.total / s) * s; if (opts.indexOf(v) < 0) opts.push(v); });
		$('pQuick').innerHTML = opts.slice(0, 5).map(function (v, i) { return '<button type="button" class="btn btn-sm btn-outline-secondary" data-v="' + v + '">' + (i ? rp(v) : 'Uang Pas') + '</button>'; }).join('');
		chg(); cashBox(); payModal.show();
		setTimeout(function () { $('pPaid').focus(); }, 300);
	}
	function chg() { var c = (+$('pPaid').value || 0) - (cur ? cur.total : 0); $('pChange').textContent = rp(Math.max(c, 0)); $('pChange').className = c < 0 ? 'text-danger' : 'text-success'; }
	function cashBox() { $('pCash').style.display = pm() === 'cash' ? '' : 'none'; }
	$('pQuick').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { $('pPaid').value = b.dataset.v; chg(); } });
	$('pPaid').addEventListener('input', chg);
	$('pPaid').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); savePay(); } });
	document.querySelectorAll('input[name=pm]').forEach(function (r) { r.addEventListener('change', cashBox); });
	$('pSave').onclick = savePay;

	function savePay() {
		if (busy || !cur) return;
		if (pm() === 'cash' && (+$('pPaid').value || 0) < cur.total) { alert('Uang diterima kurang dari total.'); return; }
		busy = true; $('pSave').disabled = true;
		post('antrian/bayar/' + cur.id, { payment_method: pm(), paid: pm() === 'cash' ? (+$('pPaid').value || 0) : cur.total, finish: $('pFinish').checked ? 1 : 0 })
			.then(function (res) {
				if (!res.ok) { alert(res.message); return; }
				payModal.hide();
				if ($('pPrint').checked) window.open(res.receipt_url + '?print=1', 'struk', 'width=380,height=600');
				load();
			})
			.catch(function () { alert('Gagal terhubung ke server.'); })
			.finally(function () { busy = false; $('pSave').disabled = false; });
	}

	$('find').addEventListener('input', render);
	load();
	setInterval(load, 5000);
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
