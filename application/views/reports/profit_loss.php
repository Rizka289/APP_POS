<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('reports/_filter'); ?>
<div class="card" style="max-width:720px">
	<div class="card-body">
		<h5 class="text-center mb-0">LAPORAN LABA RUGI</h5>
		<div class="text-center text-muted small mb-3"><?= e($scope_name) ?> · <?= tgl($from) ?> s/d <?= tgl($to) ?></div>
		<table class="table table-sm">
			<tr class="table-light fw-bold"><td colspan="2">PENDAPATAN</td></tr>
			<tr><td class="ps-4">Penjualan (setelah diskon)</td><td class="money"><?= rupiah($pl['revenue']) ?></td></tr>
			<tr><td class="ps-4 text-muted small">Diskon diberikan</td><td class="money text-muted small">(<?= rupiah($pl['discount']) ?>)</td></tr>
			<tr><td class="ps-4">Harga Pokok Penjualan (HPP)</td><td class="money text-danger">(<?= rupiah($pl['hpp']) ?>)</td></tr>
			<tr class="fw-bold"><td>LABA KOTOR</td><td class="money"><?= rupiah($pl['gross']) ?></td></tr>

			<tr class="table-light fw-bold"><td colspan="2">PENDAPATAN LAIN</td></tr>
			<?php if (empty($pl['other_in'])): ?><tr><td class="ps-4 text-muted" colspan="2">-</td></tr><?php endif; ?>
			<?php foreach ($pl['other_in'] as $r): ?>
				<tr><td class="ps-4"><?= e($r['category']) ?></td><td class="money"><?= rupiah($r['amount']) ?></td></tr>
			<?php endforeach; ?>
			<tr class="fw-semibold"><td>Total Pendapatan Lain</td><td class="money"><?= rupiah($pl['total_other_in']) ?></td></tr>

			<?php if ( ! empty($pl['bahan_gabungan'])): ?>
			<tr class="table-light fw-bold"><td colspan="2">BAHAN GABUNGAN</td></tr>
			<tr><td class="ps-4">Bagian bahan gabungan<?= $scope_store ? ' (' . number_format($pl['bahan_pct'] * 100, 1, ',', '.') . '% dari omzet lapak peserta)' : ' (semua lapak)' ?>
				<?php if (is_role('superadmin')): ?> <a href="<?= site_url('bahan?from=' . $from . '&to=' . $to) ?>" class="small d-print-none">rincian</a><?php endif; ?></td>
				<td class="money text-danger">(<?= rupiah($pl['bahan_gabungan']) ?>)</td></tr>
			<?php endif; ?>

			<tr class="table-light fw-bold"><td colspan="2">BEBAN OPERASIONAL</td></tr>
			<?php if (empty($pl['expenses'])): ?><tr><td class="ps-4 text-muted" colspan="2">-</td></tr><?php endif; ?>
			<?php foreach ($pl['expenses'] as $r): ?>
				<tr><td class="ps-4"><?= e($r['category']) ?></td><td class="money text-danger">(<?= rupiah($r['amount']) ?>)</td></tr>
			<?php endforeach; ?>
			<tr class="fw-semibold"><td>Total Beban</td><td class="money text-danger">(<?= rupiah($pl['total_expense']) ?>)</td></tr>

			<tr class="fw-bold fs-5 <?= $pl['net'] < 0 ? 'table-danger' : 'table-success' ?>">
				<td><?= $pl['net'] < 0 ? 'RUGI BERSIH' : 'LABA BERSIH' ?></td><td class="money"><?= rupiah($pl['net']) ?></td>
			</tr>
		</table>
		<?php if ($pl['tax'] > 0): ?><p class="small text-muted">Pajak yang dipungut dari pelanggan: <?= rupiah($pl['tax']) ?> (tidak dihitung sebagai pendapatan).</p><?php endif; ?>
		<p class="small text-muted mb-0">Catatan: Modal, Prive, Pembelian Stok dan Pembatalan Penjualan tidak dihitung di laba rugi (pembelian stok sudah tercermin lewat HPP). Lapak yang ikut bahan gabungan boleh mengisi harga modal produk 0, karena biaya bahannya diambil dari bagian bahan gabungan.</p>
	</div>
</div>
