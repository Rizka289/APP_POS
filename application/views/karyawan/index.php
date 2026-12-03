<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
	<div class="card-header bg-white d-flex justify-content-between align-items-center">
		<span class="fw-semibold">Karyawan — <?= e($scope_name) ?></span>
		<div>
			<a href="<?= site_url('gaji') ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-cash-stack"></i> Gaji</a>
			<a href="<?= site_url('karyawan/form') ?>" class="btn btn-sm btn-primary"><i class="bi bi-person-plus"></i> Tambah Karyawan</a>
		</div>
	</div>
	<div class="table-responsive"><table class="table table-hover table-sm mb-0">
		<thead class="table-light"><tr><th>Nama</th><?php if ( ! $scope_store): ?><th>Lapak</th><?php endif; ?><th class="money">Upah / Hari</th><th>Gajian</th><th>Mulai</th><th>Kontrak s/d</th><th>Status</th><th width="190"></th></tr></thead>
		<tbody>
		<?php if (empty($rows)): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada karyawan. Klik "Tambah Karyawan".</td></tr><?php endif; ?>
		<?php foreach ($rows as $r): ?>
			<tr class="<?= $r['is_active'] ? '' : 'text-muted' ?>">
				<td class="fw-semibold"><?= e($r['name']) ?><?php if ($r['phone']): ?><br><small class="text-muted"><?= e($r['phone']) ?></small><?php endif; ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($r['store_name']) ?></td><?php endif; ?>
				<td class="money"><?= rupiah($r['daily_wage']) ?></td>
				<td><?= $r['pay_day'] ? 'tgl ' . (int) $r['pay_day'] : '-' ?></td>
				<td><?= tgl($r['start_date']) ?></td>
				<td><?= tgl($r['contract_end']) ?></td>
				<td>
					<?php if ($r['is_active']): ?><span class="badge bg-success">Aktif</span>
					<?php else: ?><span class="badge bg-secondary">Berhenti <?= tgl($r['stop_date']) ?></span>
						<?php if ($r['replacement_name']): ?><br><small>diganti <?= e($r['replacement_name']) ?></small><?php endif; ?>
						<?php if ($r['stop_reason']): ?><br><small><?= e($r['stop_reason']) ?></small><?php endif; ?>
					<?php endif; ?>
				</td>
				<td class="text-end text-nowrap">
					<a href="<?= site_url('gaji/bayar/' . $r['id']) ?>" class="btn btn-sm btn-outline-success" title="Bayar gaji"><i class="bi bi-cash"></i></a>
					<a href="<?= site_url('karyawan/form/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
					<?php if ($r['is_active']): ?>
						<a href="<?= site_url('karyawan/ganti/' . $r['id']) ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-left-right"></i> Ganti</a>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
