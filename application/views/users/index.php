<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
	<div class="card-header bg-white d-flex justify-content-between align-items-center">
		<span class="fw-semibold">Daftar User — <?= e($scope_name) ?></span>
		<a href="<?= site_url('users/form') ?>" class="btn btn-sm btn-primary"><i class="bi bi-person-plus"></i> Tambah User</a>
	</div>
	<div class="table-responsive"><table class="table table-hover mb-0">
		<thead class="table-light"><tr><th>Nama</th><th>Username</th><th>Role</th><th>Toko</th><th>Login Terakhir</th><th>Status</th><th width="120"></th></tr></thead>
		<tbody>
		<?php foreach ($users as $u):
			if ( ! is_role('superadmin') && $u['role'] === 'superadmin') continue; ?>
			<tr>
				<td class="fw-semibold"><?= e($u['name']) ?></td>
				<td><?= e($u['username']) ?></td>
				<td><?= role_label($u['role']) ?></td>
				<td><?= $u['store_name'] ? e($u['store_name']) : '<span class="text-muted">Semua toko</span>' ?></td>
				<td class="small"><?= tgl($u['last_login'], TRUE) ?></td>
				<td><?= $u['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
				<td class="text-end">
					<a href="<?= site_url('users/form/' . $u['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
					<?php if ((int) $u['id'] !== (int) $user['id']): ?>
					<?= form_open('users/delete/' . $u['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus user ini?')) ?>
						<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
					</form>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
