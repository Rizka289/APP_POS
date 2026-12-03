<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="row g-2 align-items-end filter">
		<div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
		<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Tampilkan</button></div>
		<div class="col-md-auto">
			<div class="btn-group btn-group-sm">
				<a class="btn btn-outline-secondary" href="?from=<?= date('Y-m-d') ?>&to=<?= date('Y-m-d') ?>">Hari ini</a>
				<a class="btn btn-outline-secondary" href="?from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-d') ?>">Bulan ini</a>
				<a class="btn btn-outline-secondary" href="?from=<?= date('Y-m-01', strtotime('first day of last month')) ?>&to=<?= date('Y-m-t', strtotime('last day of last month')) ?>">Bulan lalu</a>
				<a class="btn btn-outline-secondary" href="?from=<?= date('Y-01-01') ?>&to=<?= date('Y-m-d') ?>">Tahun ini</a>
			</div>
		</div>
		<div class="col-md-auto ms-auto">
			<?php if ( ! empty($csv)): ?><a href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i> Export CSV</a><?php endif; ?>
			<button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>
		</div>
	</form>
	<div class="small text-muted mt-2">Toko: <b><?= e($scope_name) ?></b> · Periode <?= tgl($from) ?> s/d <?= tgl($to) ?></div>
</div></div>
