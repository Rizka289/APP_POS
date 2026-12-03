<?php defined('BASEPATH') OR exit('No direct script access allowed');
$can = is_role(array('superadmin', 'admin')); ?>
<div class="card mb-3">
	<div class="card-body">
		<form method="get" class="row g-2 align-items-end filter">
			<div class="col-md-4"><input name="q" class="form-control" placeholder="Cari nama / barcode..." value="<?= e($q) ?>"></div>
			<div class="col-md-3">
				<select name="category" class="form-select">
					<option value="">Semua kategori</option>
					<?php foreach ($categories as $c): ?>
						<option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $scope_store ? '' : ' (' . e($c['store_name']) . ')' ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2 form-check ms-2 pb-2">
				<input type="checkbox" name="low" value="1" class="form-check-input" id="low" <?= $low ? 'checked' : '' ?>>
				<label class="form-check-label" for="low">Stok menipis</label>
			</div>
			<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-search"></i> Filter</button></div>
			<?php if ($can): ?>
			<div class="col-md-auto ms-auto"><a href="<?= site_url('products/form') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Produk</a></div>
			<?php endif; ?>
		</form>
	</div>
</div>

<div class="card">
	<div class="card-header bg-white small text-muted">
		<?= count($products) ?> produk · Nilai persediaan (harga modal): <b><?= rupiah($stock_value) ?></b>
	</div>
	<div class="table-responsive"><table class="table table-hover table-sm mb-0">
		<thead class="table-light"><tr>
			<th>Barcode</th><th>Nama Produk</th><th>Kategori</th><?php if ( ! $scope_store): ?><th>Toko</th><?php endif; ?>
			<?php if ($can): ?><th class="money">Modal</th><?php endif; ?><th class="money">Harga Jual</th><th class="text-end">Stok</th><th>Status</th><?php if ($can): ?><th width="150"></th><?php endif; ?>
		</tr></thead>
		<tbody>
		<?php if (empty($products)): ?><tr><td colspan="10" class="text-center text-muted py-4">Tidak ada produk.</td></tr><?php endif; ?>
		<?php foreach ($products as $p): ?>
			<tr class="<?= $p['is_active'] ? '' : 'text-muted' ?>">
				<td><code><?= e($p['barcode']) ?></code></td>
				<td class="fw-semibold"><?= e($p['name']) ?></td>
				<td><?= e($p['category_name']) ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($p['store_name']) ?></td><?php endif; ?>
				<?php if ($can): ?><td class="money"><?= rupiah($p['cost_price']) ?></td><?php endif; ?>
				<td class="money"><?= rupiah($p['sell_price']) ?></td>
				<td class="text-end">
					<span class="badge bg-<?= $p['stock'] <= 0 ? 'danger' : ($p['stock'] <= $p['min_stock'] ? 'warning text-dark' : 'success') ?>"><?= (int) $p['stock'] ?></span>
					<small class="text-muted"><?= e($p['unit']) ?></small>
				</td>
				<td><?= $p['is_active'] ? 'Aktif' : 'Nonaktif' ?></td>
				<?php if ($can): ?>
				<td class="text-end text-nowrap">
					<button class="btn btn-sm btn-outline-secondary" title="Stok opname" data-bs-toggle="modal" data-bs-target="#adj"
						data-id="<?= $p['id'] ?>" data-name="<?= e($p['name']) ?>" data-stock="<?= (int) $p['stock'] ?>"><i class="bi bi-box"></i></button>
					<a href="<?= site_url('products/form/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
					<?= form_open('products/delete/' . $p['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus produk ini?')) ?>
						<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
					</form>
				</td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>

<?php if ($can): ?>
<div class="modal fade" id="adj" tabindex="-1"><div class="modal-dialog modal-sm"><div class="modal-content">
	<?= form_open('products/adjust/0', array('id' => 'adjForm')) ?>
	<div class="modal-header"><h5 class="modal-title">Stok Opname</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
	<div class="modal-body">
		<p class="mb-2 fw-semibold" id="adjName"></p>
		<label class="form-label">Stok fisik sebenarnya</label>
		<input type="number" name="stock" id="adjStock" class="form-control" min="0" required>
	</div>
	<div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
	</form>
</div></div></div>
<?php ob_start(); ?>
<script>
document.getElementById('adj').addEventListener('show.bs.modal', function (e) {
	var b = e.relatedTarget;
	document.getElementById('adjForm').action = APP.base.replace(/\/$/, '') + '/products/adjust/' + b.dataset.id;
	document.getElementById('adjName').textContent = b.dataset.name;
	document.getElementById('adjStock').value = b.dataset.stock;
});
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); endif; ?>
