<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?= form_open('purchases/create') ?>
<div class="card mb-3">
	<div class="card-header bg-white small">Toko: <b><?= e($store_name) ?></b></div>
	<div class="card-body row g-3">
		<div class="col-md-3"><label class="form-label">Tanggal</label><input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
		<div class="col-md-4"><label class="form-label">Supplier</label><input name="supplier" class="form-control"></div>
		<div class="col-md-5"><label class="form-label">Catatan</label><input name="note" class="form-control"></div>
		<div class="col-12">
			<div class="form-check form-check-inline"><input type="checkbox" class="form-check-input" name="paid_from_cash" value="1" id="pc" checked><label class="form-check-label" for="pc">Dibayar dari kas toko (catat di Buku Kas)</label></div>
			<div class="form-check form-check-inline"><input type="checkbox" class="form-check-input" name="update_cost" value="1" id="uc" checked><label class="form-check-label" for="uc">Perbarui harga modal produk</label></div>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-header bg-white d-flex gap-2 align-items-center">
		<select id="pick" class="form-select" style="max-width:420px">
			<option value="">+ Pilih produk untuk ditambahkan...</option>
			<?php foreach ($products as $p): ?>
				<option value="<?= $p['id'] ?>" data-name="<?= e($p['name']) ?>" data-cost="<?= (float) $p['cost_price'] ?>" data-stock="<?= (int) $p['stock'] ?>">
					<?= e($p['name']) ?> <?= $p['barcode'] ? '(' . e($p['barcode']) . ')' : '' ?> — stok <?= (int) $p['stock'] ?>
				</option>
			<?php endforeach; ?>
		</select>
		<a href="<?= site_url('products/form') ?>" class="btn btn-sm btn-link">Produk baru?</a>
	</div>
	<table class="table mb-0">
		<thead class="table-light"><tr><th>Produk</th><th width="120">Qty</th><th width="180">Harga Beli / Unit</th><th class="money" width="160">Subtotal</th><th width="50"></th></tr></thead>
		<tbody id="rows"></tbody>
		<tfoot><tr class="fw-bold"><td colspan="3" class="text-end">TOTAL</td><td class="money" id="grand">Rp 0</td><td></td></tr></tfoot>
	</table>
	<div class="card-footer bg-white">
		<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Pembelian</button>
		<a href="<?= site_url('purchases') ?>" class="btn btn-light">Batal</a>
	</div>
</div>
</form>

<?php ob_start(); ?>
<script>
(function () {
	var rows = document.getElementById('rows');
	function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
	function calc() {
		var g = 0;
		rows.querySelectorAll('tr').forEach(function (tr) {
			var s = (+tr.querySelector('[name="qty[]"]').value || 0) * (+tr.querySelector('[name="cost_price[]"]').value || 0);
			tr.querySelector('.sub').textContent = rp(s); g += s;
		});
		document.getElementById('grand').textContent = rp(g);
	}
	document.getElementById('pick').addEventListener('change', function () {
		var o = this.options[this.selectedIndex]; if (!o.value) return;
		if (rows.querySelector('tr[data-id="' + o.value + '"]')) { this.value = ''; return; }
		var tr = document.createElement('tr'); tr.dataset.id = o.value;
		tr.innerHTML = '<td>' + esc(o.dataset.name) + '<br><small class="text-muted">stok sekarang ' + o.dataset.stock + '</small>' +
			'<input type="hidden" name="product_id[]" value="' + o.value + '"></td>' +
			'<td><input type="number" name="qty[]" class="form-control" value="1" min="1" required></td>' +
			'<td><input type="number" step="any" name="cost_price[]" class="form-control" value="' + o.dataset.cost + '" min="0" required></td>' +
			'<td class="money sub"></td><td><button type="button" class="btn btn-sm text-danger del"><i class="bi bi-x-lg"></i></button></td>';
		rows.appendChild(tr); this.value = ''; calc();
	});
	rows.addEventListener('input', calc);
	rows.addEventListener('click', function (e) { if (e.target.closest('.del')) { e.target.closest('tr').remove(); calc(); } });
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
