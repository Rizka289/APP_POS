<?php defined('BASEPATH') OR exit('No direct script access allowed');
$pm = payment_methods(); ?>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="row g-2 align-items-end filter">
		<div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Status</label>
			<select name="status" class="form-select">
				<option value="">Semua</option>
				<option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Lunas</option>
				<option value="unpaid" <?= $status === 'unpaid' ? 'selected' : '' ?>>Belum bayar</option>
				<option value="void" <?= $status === 'void' ? 'selected' : '' ?>>Dibatalkan</option>
			</select></div>
		<?php if ( ! empty($cashiers)): ?>
		<div class="col-md-2"><label class="form-label small">Kasir</label>
			<select name="user_id" class="form-select"><option value="">Semua</option>
				<?php foreach ($cashiers as $c): ?><option value="<?= $c['id'] ?>" <?= $uid == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
			</select></div>
		<?php endif; ?>
		<div class="col-md-2"><label class="form-label small">Cari</label><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Invoice / pelanggan"></div>
		<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
	</form>
</div></div>

<div class="card">
	<?php
	$per = array(); $unpaid_n = 0; $unpaid_t = 0;
	foreach ($pm as $k => $l) $per[$k] = array('n' => 0, 't' => 0);
	foreach ($sales as $s) {
		if ($s['status'] === 'paid' && isset($per[$s['payment_method']])) { $per[$s['payment_method']]['n']++; $per[$s['payment_method']]['t'] += $s['total']; }
		if ($s['status'] === 'unpaid') { $unpaid_n++; $unpaid_t += $s['total']; }
	}
	$clr = array('cash' => 'success', 'qris' => 'primary', 'transfer' => 'info', 'debit' => 'secondary');
	?>
	<div class="card-header bg-white">
		<div class="row g-2 text-center">
			<?php foreach ($per as $k => $v): if ( ! $v['n'] && ! in_array($k, array('cash', 'qris'), TRUE)) continue; ?>
				<div class="col-6 col-md">
					<div class="border rounded p-2 h-100 border-<?= $clr[$k] ?>">
						<div class="small text-<?= $clr[$k] ?> fw-semibold"><?= e($pm[$k]) ?></div>
						<div class="fs-5 fw-bold"><?= rupiah($v['t']) ?></div>
						<div class="small text-muted"><?= $v['n'] ?> transaksi</div>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="col-6 col-md">
				<div class="border rounded p-2 h-100 bg-dark text-white">
					<div class="small fw-semibold">TOTAL LUNAS</div>
					<div class="fs-5 fw-bold"><?= rupiah($total) ?></div>
					<div class="small opacity-75"><?= count($sales) ?> transaksi (semua status)</div>
				</div>
			</div>
			<?php if ($unpaid_n): ?>
				<div class="col-6 col-md">
					<div class="border rounded p-2 h-100 border-warning">
						<div class="small text-warning fw-semibold">BELUM BAYAR</div>
						<div class="fs-5 fw-bold"><?= rupiah($unpaid_t) ?></div>
						<div class="small text-muted"><?= $unpaid_n ?> pesanan</div>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<div class="small text-muted mt-2">Rekap sesuai filter di atas. <b>Tunai</b> = uang yang seharusnya ada di laci kasir; <b>QRIS</b> = yang seharusnya masuk ke rekening/aplikasi QRIS. Transaksi void tidak dihitung.</div>
	</div>
	<div class="table-responsive"><table class="table table-hover table-sm mb-0">
		<thead class="table-light"><tr><th>Invoice</th><th>Tanggal</th><?php if ( ! $scope_store): ?><th>Toko</th><?php endif; ?><th>Kasir</th><th>Pelanggan</th><th>Metode</th><th class="money">Total</th><th>Status</th><th></th></tr></thead>
		<tbody>
		<?php if (empty($sales)): ?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada transaksi.</td></tr><?php endif; ?>
		<?php foreach ($sales as $s): ?>
			<tr>
				<td><a href="<?= site_url('sales/detail/' . $s['id']) ?>"><?= e($s['invoice_no']) ?></a></td>
				<td><?= tgl($s['sale_date'], TRUE) ?></td>
				<?php if ( ! $scope_store): ?><td><?= e($s['store_name']) ?></td><?php endif; ?>
				<td><?= e($s['cashier']) ?></td>
				<td><?= e($s['customer_name']) ?></td>
				<td><?= $s['status'] === 'unpaid' ? '-' : e($pm[$s['payment_method']]) ?></td>
				<td class="money"><?= rupiah($s['total']) ?></td>
				<td><?= $s['status'] === 'paid' ? '<span class="badge bg-success">Lunas</span>' : ($s['status'] === 'unpaid' ? '<span class="badge bg-warning text-dark">Belum bayar</span>' : '<span class="badge bg-danger">Void</span>') ?><?= ! empty($s['queue_no']) ? ' <span class="badge bg-light text-dark border">#' . (int) $s['queue_no'] . '</span>' : '' ?></td>
				<td class="text-end"><a target="_blank" href="<?= site_url('pos/receipt/' . $s['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Struk"><i class="bi bi-printer"></i></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
