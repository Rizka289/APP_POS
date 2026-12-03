<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="row g-2 align-items-end filter">
		<div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
		<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
		<div class="col-md-auto ms-auto"><a href="<?= site_url('purchases/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Input Pembelian</a></div>
	</form>
</div></div>
<div class="card">
	<div class="card-header bg-white small">Total pembelian periode ini: <b><?= rupiah($total) ?></b></div>
	<div class="table-responsive"><table class="table table-hover table-sm mb-0">
		<thead class="table-light"><tr><th>No. Ref</th><th>Tanggal</th><?php if ( ! $scope_store): ?><th>Toko</th><?php endif; ?><th>Supplier</th><th>Petugas</th><th class="money">Total</th></tr></thead>
		<tbody>
		<?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada pembelian.</td></tr><?php endif; ?>
		<?php foreach ($rows as $r): ?>
			<tr>
				<td><a href="<?= site_url('purchases/detail/' . $r['id']) ?>"><?= e($r['ref_no']) ?></a></td>
				<td><?= tgl($r['purchase_date']) ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($r['store_name']) ?></td><?php endif; ?>
				<td><?= e($r['supplier']) ?></td>
				<td><?= e($r['user_name']) ?></td>
				<td class="money"><?= rupiah($r['total']) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
