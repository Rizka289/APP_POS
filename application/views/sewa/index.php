<?php defined('BASEPATH') OR exit('No direct script access allowed');
$bln = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$label = $bln[(int) date('n', strtotime($month))] . ' ' . date('Y', strtotime($month));
$prev = date('Y-m', strtotime($month . ' -1 month')); $next = date('Y-m', strtotime($month . ' +1 month'));
$pm = payment_methods(); ?>
<div class="row g-3">
	<div class="col-lg-8">
		<div class="card mb-3">
			<div class="card-header bg-white d-flex justify-content-between align-items-center">
				<span class="fw-semibold"><i class="bi bi-shop"></i> Sewa Lapak — <?= $label ?></span>
				<div class="btn-group btn-group-sm">
					<a class="btn btn-outline-secondary" href="?bulan=<?= $prev ?>"><i class="bi bi-chevron-left"></i></a>
					<a class="btn btn-outline-secondary" href="?bulan=<?= date('Y-m') ?>">Bulan ini</a>
					<a class="btn btn-outline-secondary" href="?bulan=<?= $next ?>"><i class="bi bi-chevron-right"></i></a>
				</div>
			</div>
			<table class="table table-sm align-middle mb-0">
				<thead class="table-light"><tr><th>Lapak</th><th class="money">Sewa / bulan</th><th>Jatuh tempo</th><th>Status</th><th></th></tr></thead>
				<tbody>
				<?php if (empty($status)): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada lapak dengan nominal sewa. Atur di panel kanan.</td></tr><?php endif; ?>
				<?php foreach ($status as $s): $p = $s['payment']; ?>
					<tr>
						<td class="fw-semibold"><?= e($s['name']) ?><?php if ($s['rent_note']): ?><br><small class="text-muted"><?= e($s['rent_note']) ?></small><?php endif; ?></td>
						<td class="money"><?= rupiah($s['rent_amount']) ?></td>
						<td><?= $s['due'] ? tgl($s['due']) : '<span class="text-muted">-</span>' ?></td>
						<td>
							<?php if ($p): ?><span class="badge bg-success">Lunas <?= tgl($p['paid_date']) ?></span>
							<?php elseif ($s['due'] && $s['days_left'] < 0): ?><span class="badge bg-danger">TERLAMBAT <?= -$s['days_left'] ?> hari</span>
							<?php elseif ($s['due'] && $s['days_left'] === 0): ?><span class="badge bg-danger">Jatuh tempo hari ini</span>
							<?php elseif ($s['due'] && $s['days_left'] <= 3): ?><span class="badge bg-warning text-dark">Segera (<?= $s['days_left'] ?> hari lagi)</span>
							<?php else: ?><span class="badge bg-secondary">Belum dibayar</span><?php endif; ?>
						</td>
						<td class="text-end">
							<?php if ( ! $p): ?>
							<button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#payRent"
								data-id="<?= $s['id'] ?>" data-name="<?= e($s['name']) ?>" data-amount="<?= (float) $s['rent_amount'] ?>"><i class="bi bi-cash"></i> Bayar</button>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="card">
			<div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history"></i> Riwayat Pembayaran Sewa</div>
			<div class="table-responsive"><table class="table table-sm table-hover mb-0">
				<thead class="table-light"><tr><th>Bulan</th><th>Lapak</th><th class="money">Nominal</th><th>Dibayar</th><th>Metode</th><th>Catatan</th><th></th></tr></thead>
				<tbody>
				<?php if (empty($history)): ?><tr><td colspan="7" class="text-center text-muted py-3">Belum ada.</td></tr><?php endif; ?>
				<?php foreach ($history as $h): ?>
					<tr>
						<td><?= $bln[(int) date('n', strtotime($h['period']))] . ' ' . date('Y', strtotime($h['period'])) ?></td>
						<td><?= e($h['store_name']) ?></td>
						<td class="money"><?= rupiah($h['amount']) ?></td>
						<td><?= tgl($h['paid_date']) ?></td>
						<td><?= e(isset($pm[$h['payment_method']]) ? $pm[$h['payment_method']] : $h['payment_method']) ?></td>
						<td class="small"><?= e($h['note']) ?></td>
						<td class="text-end">
							<?= form_open('sewa/hapus/' . $h['id'], array('class' => 'd-inline', 'data-confirm' => 'Hapus pembayaran sewa ini? Catatan Buku Kas ikut terhapus.')) ?>
								<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</div>
	</div>

	<div class="col-lg-4">
		<div class="card">
			<div class="card-header bg-white fw-semibold"><i class="bi bi-gear"></i> Atur Sewa per Lapak</div>
			<div class="card-body">
				<?php foreach ($stores as $st): ?>
					<?= form_open('sewa/atur/' . $st['id'], array('class' => 'border rounded p-2 mb-2')) ?>
						<div class="fw-semibold mb-1"><?= e($st['name']) ?></div>
						<div class="row g-1">
							<div class="col-7"><input type="number" step="any" min="0" name="rent_amount" class="form-control form-control-sm" value="<?= (float) $st['rent_amount'] ?>" placeholder="Sewa/bulan"></div>
							<div class="col-5"><input type="number" min="1" max="31" name="rent_due_day" class="form-control form-control-sm" value="<?= e($st['rent_due_day']) ?>" placeholder="Tgl tempo"></div>
							<div class="col-12"><input name="rent_note" class="form-control form-control-sm" value="<?= e($st['rent_note']) ?>" placeholder="Catatan (pemilik, no. kontrak)"></div>
						</div>
						<button class="btn btn-sm btn-outline-primary mt-1 w-100">Simpan</button>
					</form>
				<?php endforeach; ?>
				<small class="text-muted">Isi nominal 0 bila lapak tidak bayar sewa (mis. di rumah sendiri).</small>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="payRent" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
	<?= form_open('sewa/bayar/0', array('id' => 'fRent')) ?>
	<div class="modal-header"><h5 class="modal-title">Bayar Sewa <span id="rName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
	<div class="modal-body row g-2">
		<input type="hidden" name="period" value="<?= e($month) ?>">
		<div class="col-12 small text-muted">Untuk bulan <b><?= $label ?></b></div>
		<div class="col-6"><label class="form-label">Nominal</label><input type="number" step="any" min="0" name="amount" id="rAmt" class="form-control" required></div>
		<div class="col-6"><label class="form-label">Tanggal bayar</label><input type="date" name="paid_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
		<div class="col-6"><label class="form-label">Metode</label><select name="payment_method" class="form-select"><?php foreach ($pm as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
		<div class="col-6"><label class="form-label">Catatan</label><input name="note" class="form-control"></div>
	</div>
	<div class="modal-footer"><button class="btn btn-success w-100"><i class="bi bi-check2"></i> Simpan Pembayaran</button></div>
	</form>
</div></div></div>
<?php ob_start(); ?>
<script>
document.getElementById('payRent').addEventListener('show.bs.modal', function (e) {
	var b = e.relatedTarget;
	document.getElementById('fRent').action = APP.base + 'sewa/bayar/' + b.dataset.id;
	document.getElementById('rName').textContent = b.dataset.name;
	document.getElementById('rAmt').value = b.dataset.amount;
});
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
