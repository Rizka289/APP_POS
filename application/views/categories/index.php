<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="row g-3">
	<div class="col-lg-4">
		<div class="card">
			<div class="card-header bg-white fw-semibold"><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></div>
			<div class="card-body">
				<?php if ( ! $edit && ! $scope_store): ?>
					<div class="alert alert-warning small mb-0">Pilih toko pada pemilih toko di atas untuk menambah kategori.</div>
				<?php else: ?>
				<?= form_open('categories/save') ?>
					<input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : '' ?>">
					<label class="form-label">Nama Kategori</label>
					<input name="name" class="form-control mb-3" value="<?= e($edit ? $edit['name'] : '') ?>" required>
					<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
					<?php if ($edit): ?><a href="<?= site_url('categories') ?>" class="btn btn-light">Batal</a><?php endif; ?>
				</form>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<div class="col-lg-8">
		<div class="card">
			<table class="table table-hover mb-0">
				<thead class="table-light"><tr><th>Kategori</th><?php if ( ! $scope_store): ?><th>Toko</th><?php endif; ?><th class="text-end">Jumlah Produk</th><th width="110"></th></tr></thead>
				<tbody>
				<?php foreach ($categories as $c): ?>
					<tr>
						<td><?= e($c['name']) ?></td>
						<?php if ( ! $scope_store): ?><td><?= e($c['store_name']) ?></td><?php endif; ?>
						<td class="text-end"><?= (int) $c['total_products'] ?></td>
						<td class="text-end">
							<a href="<?= site_url('categories?edit=' . $c['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
							<?= form_open('categories/delete/' . $c['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus kategori? Produk di dalamnya menjadi tanpa kategori.')) ?>
								<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
