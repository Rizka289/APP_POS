<?php defined('BASEPATH') OR exit('No direct script access allowed');
$bln = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$nm  = function ($d) use ($bln) { $t = strtotime($d); return $bln[(int) date('n', $t)] . ' ' . date('Y', $t); };
$q   = function ($g) use ($from, $to) { return '?group=' . $g . '&from=' . $from . '&to=' . $to; };
$cur = NULL; foreach ($groups as $g) if ((int) $g['id'] === $gid) $cur = $g;
?>
<!-- tab kelompok usaha -->
<ul class="nav nav-tabs mb-3">
	<li class="nav-item"><a class="nav-link <?= $gid ? '' : 'active' ?>" href="<?= $q(0) ?>">Semua Kelompok</a></li>
	<?php foreach ($groups as $g): ?>
		<li class="nav-item"><a class="nav-link <?= $gid === (int) $g['id'] ? 'active' : '' ?>" href="<?= $q($g['id']) ?>">
			<?= e($g['name']) ?> <span class="badge bg-secondary"><?= (int) $g['total_stores'] ?> toko</span></a></li>
	<?php endforeach; ?>
	<li class="nav-item ms-auto"><a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#grpModal"><i class="bi bi-diagram-3"></i> Kelola Kelompok Usaha</a></li>
</ul>

<div class="card mb-3"><div class="card-body">
	<form method="get" class="row g-2 align-items-end filter">
		<input type="hidden" name="group" value="<?= $gid ?>">
		<div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
		<div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
		<div class="col-md-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Tampilkan</button></div>
		<div class="col-md-auto">
			<div class="btn-group btn-group-sm">
				<a class="btn btn-outline-secondary" href="?group=<?= $gid ?>&from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-t') ?>">Bulan ini</a>
				<a class="btn btn-outline-secondary" href="?group=<?= $gid ?>&from=<?= date('Y-m-01', strtotime('first day of last month')) ?>&to=<?= date('Y-m-t', strtotime('last day of last month')) ?>">Bulan lalu</a>
			</div>
		</div>
		<div class="col-md-auto ms-auto"><a href="<?= site_url('bahan/form' . ($gid ? '?group=' . $gid : '')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Catat Belanja Bahan<?= $cur ? ' ' . e($cur['name']) : '' ?></a></div>
	</form>
</div></div>

<?php if (empty($groups)): ?>
	<div class="alert alert-warning">Belum ada kelompok usaha. Klik <b>Kelola Kelompok Usaha</b> lalu buat, mis. "Takoyaki" dan "Penyetan".</div>
<?php elseif (empty($members)): ?>
	<div class="alert alert-warning">
		<?= $cur ? 'Kelompok <b>' . e($cur['name']) . '</b> belum punya toko.' : 'Belum ada toko yang masuk kelompok usaha.' ?>
		Buka <a href="<?= site_url('stores') ?>">Data Toko</a> → Edit → pilih <b>"Kelompok bahan gabungan"</b>. Selama belum ada toko, bahan kelompok ini tidak dibebankan ke toko mana pun.
	</div>
<?php endif; ?>

<div class="row g-3">
	<div class="col-lg-5">
		<div class="card mb-3">
			<div class="card-header bg-white fw-semibold"><i class="bi bi-pie-chart"></i> Pembagian Bahan ke Toko<?= $cur ? ' — ' . e($cur['name']) : '' ?></div>
			<table class="table table-sm mb-0">
				<thead class="table-light"><tr><th>Toko</th><?php if ( ! $gid): ?><th>Kelompok</th><?php endif; ?><th class="money">Omzet</th><th class="text-end">%</th><th class="money">Bagian Bahan</th></tr></thead>
				<tbody>
				<?php foreach ($alloc['stores'] as $s): ?>
					<tr>
						<td class="fw-semibold"><?= e($s['name']) ?></td>
						<?php if ( ! $gid): ?><td><span class="badge bg-light text-dark border"><?= e($s['group']) ?></span></td><?php endif; ?>
						<td class="money"><?= rupiah($s['omzet']) ?></td>
						<td class="text-end"><?= number_format($s['pct'] * 100, 1, ',', '.') ?>%</td>
						<td class="money text-danger fw-semibold"><?= rupiah($s['bahan']) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot class="fw-bold table-light"><tr><td<?= $gid ? '' : ' colspan="2"' ?>>TOTAL</td><td class="money"><?= rupiah($alloc['total_omzet']) ?></td><td></td><td class="money"><?= rupiah($alloc['total_bahan']) ?></td></tr></tfoot>
			</table>
			<div class="card-body small text-muted border-top">
				Persentase dihitung <b>di dalam kelompoknya sendiri</b>: bahan Takoyaki hanya dibagi ke toko Takoyaki,
				bahan Penyetan hanya ke toko Penyetan. Kelompok dengan 1 toko → 100% ke toko itu.
				Dihitung per bulan; bulan tanpa penjualan dibagi rata. Masuk otomatis ke <b>Laba Rugi</b>, <b>Buku Kas</b> &amp; <b>Saldo Kas</b>.
			</div>
		</div>

		<?php if ($gid && count($alloc['months']) > 1): ?>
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
				<span class="small"><?= count($items) ?> catatan · Total <b><?= rupiah(array_sum(array_column($items, 'amount'))) ?></b></span>
			</div>
			<div class="table-responsive"><table class="table table-sm table-hover mb-0">
				<thead class="table-light"><tr><th>Tanggal</th><?php if ( ! $gid): ?><th>Kelompok</th><?php endif; ?><th>Nama Bahan</th><th class="text-end">Qty</th><th class="money">Harga</th><th class="money">Total</th><th></th></tr></thead>
				<tbody>
				<?php if (empty($items)): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada belanja bahan pada periode ini.</td></tr><?php endif; ?>
				<?php foreach ($items as $it): ?>
					<tr>
						<td class="text-nowrap"><?= tgl($it['trx_date']) ?></td>
						<?php if ( ! $gid): ?><td><span class="badge bg-light text-dark border"><?= e($it['group_name']) ?></span></td><?php endif; ?>
						<td><?= e($it['name']) ?><?php if ($it['note']): ?><br><small class="text-muted"><?= e($it['note']) ?></small><?php endif; ?></td>
						<td class="text-end"><?= $it['qty'] !== NULL ? (float) $it['qty'] : '' ?></td>
						<td class="money"><?= $it['unit_price'] !== NULL ? rupiah($it['unit_price']) : '' ?></td>
						<td class="money fw-semibold"><?= rupiah($it['amount']) ?></td>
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

<!-- Kelola kelompok usaha -->
<div class="modal fade" id="grpModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
	<div class="modal-header"><h5 class="modal-title"><i class="bi bi-diagram-3"></i> Kelompok Usaha</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
	<div class="modal-body">
		<p class="small text-muted">Satu kelompok = satu jenis usaha yang belanja bahannya digabung (mis. <b>Takoyaki</b>, <b>Penyetan</b>).
			Toko dimasukkan ke kelompok lewat <b>Data Toko → Edit</b>.</p>
		<?php foreach ($groups as $g): ?>
			<div class="d-flex gap-1 mb-2 align-items-center">
				<?= form_open('bahan/group_save', array('class' => 'd-flex gap-1 flex-grow-1')) ?>
					<input type="hidden" name="id" value="<?= $g['id'] ?>">
					<input name="name" class="form-control form-control-sm" value="<?= e($g['name']) ?>" required>
					<button class="btn btn-sm btn-outline-primary" title="Simpan nama"><i class="bi bi-check2"></i></button>
				</form>
				<span class="small text-muted text-nowrap"><?= (int) $g['total_stores'] ?> toko · <?= (int) $g['total_items'] ?> catatan</span>
				<?= form_open('bahan/group_delete/' . $g['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus kelompok ini?')) ?>
					<button class="btn btn-sm btn-outline-danger" <?= ($g['total_stores'] || $g['total_items']) ? 'disabled title="Masih dipakai"' : '' ?>><i class="bi bi-trash"></i></button>
				</form>
			</div>
		<?php endforeach; ?>
		<hr>
		<?= form_open('bahan/group_save', array('class' => 'd-flex gap-1')) ?>
			<input name="name" class="form-control" placeholder="Nama kelompok baru, mis. Penyetan" required>
			<button class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Tambah</button>
		</form>
	</div>
</div></div></div>
