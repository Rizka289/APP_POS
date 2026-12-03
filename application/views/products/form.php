<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k, $def = '') use ($row) { return e(set_value($k, $row ? $row[$k] : $def)); };
?>
<div class="card" style="max-width:760px">
	<div class="card-header bg-white small">Toko: <b><?= e($store_name) ?></b></div>
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-md-8"><label class="form-label">Nama Produk *</label><input name="name" class="form-control" value="<?= $v('name') ?>" required></div>
				<div class="col-md-4"><label class="form-label">Barcode / SKU</label><input name="barcode" class="form-control" value="<?= $v('barcode') ?>"></div>
				<div class="col-md-5"><label class="form-label">Kategori</label>
					<select name="category_id" class="form-select">
						<option value="">— tanpa kategori —</option>
						<?php $cc = set_value('category_id', $row ? $row['category_id'] : ''); foreach ($categories as $c): ?>
							<option value="<?= $c['id'] ?>" <?= $cc == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-3"><label class="form-label">Satuan *</label><input name="unit" class="form-control" value="<?= $v('unit', 'pcs') ?>" required></div>
				<div class="col-md-4"><label class="form-label">Stok Minimum</label><input type="number" name="min_stock" class="form-control" value="<?= $v('min_stock', 0) ?>"></div>
				<div class="col-md-4"><label class="form-label">Harga Modal (HPP) *</label><input type="number" step="any" name="cost_price" class="form-control" value="<?= $v('cost_price', 0) ?>" required></div>
				<div class="col-md-4"><label class="form-label">Harga Jual *</label><input type="number" step="any" name="sell_price" class="form-control" value="<?= $v('sell_price', 0) ?>" required></div>
				<div class="col-md-4">
					<?php if ( ! $row): ?>
						<label class="form-label">Stok Awal</label><input type="number" name="stock" class="form-control" value="<?= e(set_value('stock', 0)) ?>" min="0">
					<?php else: ?>
						<label class="form-label">Stok Saat Ini</label><input class="form-control" value="<?= (int) $row['stock'] ?>" disabled>
						<small class="text-muted">Ubah lewat Pembelian atau Stok Opname.</small>
					<?php endif; ?>
				</div>
				<div class="col-12 form-check ms-2">
					<input type="checkbox" class="form-check-input" name="is_active" value="1" id="act" <?= ( ! $row || $row['is_active']) ? 'checked' : '' ?>>
					<label class="form-check-label" for="act">Produk aktif (tampil di kasir)</label>
				</div>
			</div>
			<hr>
			<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
			<a href="<?= site_url('products') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
