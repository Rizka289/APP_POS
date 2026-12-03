<?php defined('BASEPATH') OR exit('No direct script access allowed');
$bln = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$nm  = function ($d) use ($bln) { $t = strtotime($d); return $bln[(int) date('n', $t)] . ' ' . date('Y', $t); };
?>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="row g-2 align-items-end filter">
		<div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
		<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Tampilkan</button></div>
		<div class="col-md-auto">
			<div class="btn-group btn-group-sm">
				<a class="btn btn-outline-secondary" href="?from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-t') ?>">Bulan ini</a>
				<a class="btn btn-outline-secondary" href="?from=<?= date('Y-m-01', strtotime('first day of last month')) ?>&to=<?= date('Y-m-t', strtotime('last day of last month')) ?>">Bulan lalu</a>
			</div>
		</div>
		<div class="col-md-auto ms-auto"><a href="<?= site_url('bahan/form') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Catat Belanja Bahan</a></div>
	</form>
</div></div>

<?php if (empty($members)): ?>
	<div class="alert alert-warning">
		Belum ada toko yang ikut pembagian bahan gabungan. Buka <a href="<?= site_url('stores') ?>">Data Toko</a>,
		edit tiap lapak takoyaki lalu centang <b>"Ikut pembagian bahan gabungan"</b>. Selama belum ada, biaya bahan tidak dibebankan ke toko mana pun.
	</div>
<?php endif; ?>

<div class="row g-3">
	<div class="col-lg-5">
		<div class="card mb-3">
			<div class="card-header bg-white fw-semibold"><i class="bi bi-pie-chart"></i> Pembagian Bahan ke Lapak</div>
			<table class="table table-sm mb-0">
				<thead class="table-light"><tr><th>Lapak</th><th class="money">Omzet</th><th class="text-end">%</th><th class="money">Bagian Bahan</th></tr></thead>
				<tbody>
				<?php foreach ($alloc['stores'] as $s): ?>
					<tr>
						<td class="fw-semibold"><?= e($s['name']) ?></td>
						<td class="money"><?= rupiah($s['omzet']) ?></td>
						<td class="text-end"><?= number_format($s['pct'] * 100, 1, ',', '.') ?>%</td>
						<td class="money text-danger fw-semibold"><?= rupiah($s['bahan']) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot class="fw-bold table-light"><tr><td>TOTAL</td><td class="money"><?= rupiah($alloc['total_omzet']) ?></td><td class="text-end">100%</td><td class="money"><?= rupiah($alloc['total_bahan']) ?></td></tr></tfoot>
			</table>
			<div class="card-body small text-muted border-top">
				Bagian bahan = total bahan bulan itu × (omzet lapak ÷ omzet semua lapak). Dihitung per bulan, jadi kalau rentangnya
				lebih dari 1 bulan, tiap bulan dibagi dengan persentasenya sendiri. Bulan tanpa penjualan sama sekali dibagi rata.
				Angka ini otomatis masuk ke <b>Laba Rugi</b> dan mengurangi <b>Saldo Kas</b> tiap lapak.
			</div>
		</div>

		<?php if (count($alloc['months']) > 1): ?>
		<div class="card">
			<div class="card-header bg-white fw-semibold">Rincian per Bulan</div>
			<div class="table-responsive"><table class="table table-sm mb-0">
				<thead class="table-light"><tr><th>Bulan</th><th class="money">Bahan</th>
					<?php foreach ($alloc['stores'] as $s): ?><th class="money"><?= e($s['name']) ?></th><?php endforeach; ?></tr></thead>
				<tbody>
				<?php foreach ($alloc['months'] as $m): ?>
					<tr><td><?= $nm($m['label']) ?></td><td class="money"><?= rupiah($m['bahan']) ?></td>
					<?php foreach ($alloc['stores'] as $sid => $s): ?>
						<td class="money"><?= rupiah($m['alloc'][$sid]) ?><br><small class="text-muted"><?= $m['omzet'] > 0 ? number_format($m['omzet_store'][$sid] / $m['omzet'] * 100, 1, ',', '.') . '%' : 'rata' ?></small></td>
					<?php endforeach; ?></tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</div>
		<?php endif; ?>
	</div>

	<div class="col-lg-7">
		<div class="card">
			<div class="card-header bg-white d-flex justify-content-between">
				<span class="fw-semibold"><i class="bi bi-basket"></i> Daftar Belanja Bahan</span>
				<span class="small"><?= count($items) ?> catatan · Total <b><?= rupiah($alloc['total_bahan']) ?></b></span>
			</div>
			<div class="table-responsive"><table class="table table-sm table-hover mb-0">
				<thead class="table-light"><tr><th>Tanggal</th><th>Nama Bahan</th><th class="text-end">Qty</th><th class="money">Harga</th><th class="money">Total</th><th>Ket.</th><th></th></tr></thead>
				<tbody>
				<?php if (empty($items)): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada belanja bahan pada periode ini.</td></tr><?php endif; ?>
				<?php foreach ($items as $it): ?>
					<tr>
						<td class="text-nowrap"><?= tgl($it['trx_date']) ?></td>
						<td><?= e($it['name']) ?></td>
						<td class="text-end"><?= $it['qty'] !== NULL ? (float) $it['qty'] : '' ?></td>
						<td class="money"><?= $it['unit_price'] !== NULL ? rupiah($it['unit_price']) : '' ?></td>
						<td class="money fw-semibold"><?= rupiah($it['amount']) ?></td>
						<td class="small"><?= e($it['note']) ?></td>
						<td class="text-end text-nowrap">
							<a href="<?= site_url('bahan/form/' . $it['id']) ?>" class="btn btn-sm btn-outline-primary py-0"><i class="bi bi-pencil"></i></a>
							<?= form_open('bahan/delete/' . $it['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus catatan bahan ini?')) ?>
								<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</div>
	</div>
</div>
