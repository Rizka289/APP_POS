<?php defined('BASEPATH') OR exit('No direct script access allowed');
$bal = $opening; ?>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="row g-2 align-items-end filter">
		<div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Jenis</label>
			<select name="type" class="form-select"><option value="">Semua</option>
				<option value="in" <?= $type === 'in' ? 'selected' : '' ?>>Pemasukan</option>
				<option value="out" <?= $type === 'out' ? 'selected' : '' ?>>Pengeluaran</option></select></div>
		<div class="col-md-2"><label class="form-label small">Kategori</label>
			<select name="category" class="form-select"><option value="">Semua</option>
				<?php foreach ($cats as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
		<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
		<div class="col-md-auto ms-auto">
			<a href="<?= site_url('journals/form?type=in') ?>" class="btn btn-success"><i class="bi bi-plus-circle"></i> Pemasukan</a>
			<a href="<?= site_url('journals/form?type=out') ?>" class="btn btn-danger"><i class="bi bi-dash-circle"></i> Pengeluaran</a>
		</div>
	</form>
</div></div>

<div class="row g-3 mb-3">
	<?php if ($opening !== NULL): ?>
	<div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted">Saldo Awal</div><div class="fs-5 fw-bold"><?= rupiah($opening) ?></div></div></div></div>
	<?php endif; ?>
	<div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted">Total Pemasukan</div><div class="fs-5 fw-bold text-success"><?= rupiah($t_in) ?></div></div></div></div>
	<div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted">Total Pengeluaran</div><div class="fs-5 fw-bold text-danger"><?= rupiah($t_out) ?></div></div></div></div>
	<?php if ($opening !== NULL): ?>
	<div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted">Saldo Akhir</div><div class="fs-5 fw-bold text-primary"><?= rupiah($opening + $t_in - $t_out) ?></div></div></div></div>
	<?php endif; ?>
</div>

<div class="card">
	<div class="table-responsive"><table class="table table-hover table-sm mb-0">
		<thead class="table-light"><tr><th>Tanggal</th><?php if ( ! $scope_store): ?><th>Toko</th><?php endif; ?><th>Kategori</th><th>Keterangan</th><th class="money">Masuk</th><th class="money">Keluar</th><?php if ($opening !== NULL): ?><th class="money">Saldo</th><?php endif; ?><th>Oleh</th><th></th></tr></thead>
		<tbody>
		<?php if (empty($rows)): ?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada catatan pada periode ini.</td></tr><?php endif; ?>
		<?php foreach ($rows as $r): ?>
			<?php if ($bal !== NULL) $bal += $r['type'] === 'in' ? $r['amount'] : -$r['amount']; ?>
			<tr>
				<td><?= tgl($r['trx_date']) ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($r['store_name']) ?></td><?php endif; ?>
				<td><span class="badge bg-<?= $r['type'] === 'in' ? 'success' : 'danger' ?> bg-opacity-75"><?= e($r['category']) ?></span></td>
				<td class="small">
					<?php if ($r['ref_type'] === 'sale' || $r['ref_type'] === 'void'): ?>
						<a href="<?= site_url('sales/detail/' . $r['ref_id']) ?>"><?= e($r['description']) ?></a>
					<?php elseif ($r['ref_type'] === 'shared'): ?>
						<?php if (is_role('superadmin')): ?><a href="<?= site_url('bahan?from=' . date('Y-m-01', strtotime($r['trx_date'])) . '&to=' . date('Y-m-t', strtotime($r['trx_date']))) ?>"><?= e($r['description']) ?></a>
						<?php else: ?><?= e($r['description']) ?><?php endif; ?>
					<?php elseif ($r['ref_type'] === 'payroll'): ?>
						<a href="<?= site_url('gaji') ?>"><?= e($r['description']) ?></a>
					<?php elseif ($r['ref_type'] === 'rent'): ?>
						<a href="<?= site_url('sewa') ?>"><?= e($r['description']) ?></a>
					<?php elseif ($r['ref_type'] === 'purchase'): ?>
						<a href="<?= site_url('purchases/detail/' . $r['ref_id']) ?>"><?= e($r['description']) ?></a>
					<?php else: ?><?= e($r['description']) ?><?php endif; ?>
				</td>
				<td class="money text-success"><?= $r['type'] === 'in' ? rupiah($r['amount']) : '' ?></td>
				<td class="money text-danger"><?= $r['type'] === 'out' ? rupiah($r['amount']) : '' ?></td>
				<?php if ($opening !== NULL): ?><td class="money fw-semibold"><?= rupiah($r['saldo']) ?></td><?php endif; ?>
				<td class="small"><?= e($r['user_name']) ?></td>
				<td class="text-end text-nowrap">
					<?php if ( ! $r['ref_type']): ?>
						<a href="<?= site_url('journals/form/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary py-0"><i class="bi bi-pencil"></i></a>
						<?= form_open('journals/delete/' . $r['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus catatan ini?')) ?>
							<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
						</form>
					<?php else: ?><i class="bi bi-lock text-muted" title="Jurnal otomatis"></i><?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
