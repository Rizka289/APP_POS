<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card mb-3">
	<div class="card-header bg-white d-flex justify-content-between align-items-center">
		<span class="fw-semibold"><i class="bi bi-hourglass-split"></i> Gaji Belum Dibayar <small class="text-muted fw-normal">(dihitung s/d kemarin)</small></span>
		<a href="<?= site_url('karyawan') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-people"></i> Data Karyawan</a>
	</div>
	<div class="table-responsive"><table class="table table-sm table-hover mb-0">
		<thead class="table-light"><tr><th>Karyawan</th><?php if ( ! $scope_store): ?><th>Lapak</th><?php endif; ?><th>Periode belum dibayar</th><th class="text-end">Hari</th><th class="money">Upah/hari</th><th class="money">Perkiraan</th><th>Tgl Gajian</th><th></th></tr></thead>
		<tbody>
		<?php if (empty($unpaid)): ?><tr><td colspan="8" class="text-center text-muted py-3">Semua gaji sudah dibayar.</td></tr><?php endif; ?>
		<?php foreach ($unpaid as $u): ?>
			<tr class="<?= $u['overdue'] ? 'table-danger' : '' ?>">
				<td class="fw-semibold"><?= e($u['name']) ?><?php if ( ! $u['is_active']): ?> <span class="badge bg-secondary">berhenti <?= tgl($u['stop_date']) ?></span><?php endif; ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($u['store_name']) ?></td><?php endif; ?>
				<td><?= tgl($u['from']) ?> – <?= tgl($u['to']) ?></td>
				<td class="text-end"><?= $u['days'] ?></td>
				<td class="money"><?= rupiah($u['daily_wage']) ?></td>
				<td class="money fw-semibold"><?= rupiah($u['estimate']) ?></td>
				<td><?= $u['due'] ? tgl($u['due']) . ($u['overdue'] ? ' <span class="badge bg-danger">terlambat</span>' : '') : '-' ?></td>
				<td class="text-end"><a href="<?= site_url('gaji/bayar/' . $u['id']) ?>" class="btn btn-sm btn-success"><i class="bi bi-cash"></i> Bayar</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>

<div class="card">
	<div class="card-header bg-white">
		<form method="get" class="row g-2 align-items-end filter">
			<div class="col-auto fw-semibold me-2"><i class="bi bi-clock-history"></i> Riwayat Gaji Dibayar</div>
			<div class="col-auto"><input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm"></div>
			<div class="col-auto"><input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm"></div>
			<div class="col-auto"><button class="btn btn-sm btn-secondary">Tampilkan</button></div>
			<div class="col-auto ms-auto small">Total: <b><?= rupiah($total) ?></b></div>
		</form>
	</div>
	<div class="table-responsive"><table class="table table-sm table-hover mb-0">
		<thead class="table-light"><tr><th>Dibayar</th><th>Karyawan</th><?php if ( ! $scope_store): ?><th>Lapak</th><?php endif; ?><th>Periode kerja</th><th class="text-end">Hari</th><th class="money">Upah</th><th class="money">Lembur</th><th class="money">Bonus</th><th class="money">Potongan</th><th class="money">Total</th><th></th></tr></thead>
		<tbody>
		<?php if (empty($hist)): ?><tr><td colspan="11" class="text-center text-muted py-3">Belum ada pembayaran gaji pada periode ini.</td></tr><?php endif; ?>
		<?php foreach ($hist as $h): ?>
			<tr>
				<td><?= tgl($h['paid_date']) ?></td>
				<td class="fw-semibold"><?= e($h['employee_name']) ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($h['store_name']) ?></td><?php endif; ?>
				<td class="small"><?= tgl($h['period_from']) ?> – <?= tgl($h['period_to']) ?></td>
				<td class="text-end"><?= (float) $h['days'] ?></td>
				<td class="money"><?= rupiah($h['base_amount']) ?></td>
				<td class="money"><?= $h['overtime'] > 0 ? rupiah($h['overtime']) : '' ?></td>
				<td class="money"><?= $h['bonus'] > 0 ? rupiah($h['bonus']) : '' ?></td>
				<td class="money text-danger"><?= $h['deduction'] > 0 ? '-' . rupiah($h['deduction']) : '' ?></td>
				<td class="money fw-bold"><?= rupiah($h['total']) ?></td>
				<td class="text-end">
					<?= form_open('gaji/hapus/' . $h['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus pembayaran gaji ini? Catatan di Buku Kas ikut terhapus.')) ?>
						<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
