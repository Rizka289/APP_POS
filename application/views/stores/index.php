<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
	<div class="card-header bg-white d-flex justify-content-between align-items-center">
		<span class="fw-semibold">Daftar Toko / Cabang</span>
		<a href="<?= site_url('stores/form') ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Tambah Toko</a>
	</div>
	<div class="table-responsive"><table class="table table-hover mb-0">
		<thead class="table-light"><tr><th>Kode</th><th>Nama</th><th>Alamat</th><th>Telepon</th><th>Kelompok Bahan</th><th>Status</th><th width="150"></th></tr></thead>
		<tbody>
		<?php foreach ($stores as $s): ?>
			<tr>
				<td><span class="badge bg-dark"><?= e($s['code']) ?></span></td>
				<td class="fw-semibold"><?= e($s['name']) ?></td>
				<td><?= e($s['address']) ?></td>
				<td><?= e($s['phone']) ?></td>
				<td><?= ! empty($s['material_group_id']) && isset($gmap[$s['material_group_id']]) ? '<span class="badge bg-warning text-dark">' . e($gmap[$s['material_group_id']]) . '</span>' : '<span class="text-muted small">-</span>' ?></td>
				<td><?= $s['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
				<td class="text-end">
					<a href="<?= site_url('stores/form/' . $s['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
					<?= form_open('stores/delete/' . $s['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus toko ini?')) ?>
						<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
