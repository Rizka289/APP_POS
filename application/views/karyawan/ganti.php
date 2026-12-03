<?php defined('BASEPATH') OR exit('No direct script access allowed');
$u = $unpaid ? $unpaid[0] : NULL; ?>
<div class="row g-3">
	<div class="col-lg-7">
		<div class="card">
			<div class="card-body">
				<?= form_open(current_url(), array('id' => 'fGanti')) ?>
				<div class="btn-group w-100 mb-3" role="group">
					<input type="radio" class="btn-check" name="mode" id="m_rep" value="replace" checked>
					<label class="btn btn-outline-primary" for="m_rep"><i class="bi bi-arrow-left-right"></i> Ganti dengan karyawan baru</label>
					<input type="radio" class="btn-check" name="mode" id="m_stop" value="stop">
					<label class="btn btn-outline-danger" for="m_stop"><i class="bi bi-person-x"></i> Berhentikan saja</label>
				</div>

				<h6 class="fw-bold">Karyawan lama: <?= e($old['name']) ?></h6>
				<div class="row g-3 mb-3">
					<div class="col-md-5"><label class="form-label">Hari terakhir kerja *</label>
						<input type="date" name="last_day" id="lastDay" class="form-control" value="<?= e(set_value('last_day', date('Y-m-d'))) ?>" required></div>
					<div class="col-md-7"><label class="form-label">Alasan *</label>
						<input name="reason" class="form-control" value="<?= e(set_value('reason')) ?>" placeholder="mis. resign sebelum kontrak habis" required></div>
				</div>

				<div id="newBox">
					<h6 class="fw-bold">Karyawan pengganti <small class="text-muted fw-normal">(mulai kerja sehari setelah hari terakhir)</small></h6>
					<div class="row g-3">
						<div class="col-md-7"><label class="form-label">Nama *</label><input name="name" id="nName" class="form-control" value="<?= e(set_value('name')) ?>"></div>
						<div class="col-md-5"><label class="form-label">No. HP</label><input name="phone" class="form-control" value="<?= e(set_value('phone')) ?>"></div>
						<div class="col-md-5"><label class="form-label">Upah per hari *</label><input type="number" step="any" min="0" name="daily_wage" class="form-control" value="<?= e(set_value('daily_wage', (float) $old['daily_wage'])) ?>"></div>
						<div class="col-md-7"><label class="form-label">Kontrak sampai</label><input type="date" name="contract_end" class="form-control" value="<?= e(set_value('contract_end', $old['contract_end'])) ?>">
							<small class="text-muted">Default melanjutkan sisa kontrak karyawan lama.</small></div>
						<input type="hidden" name="pay_day" value="<?= e($old['pay_day']) ?>">
						<input type="hidden" name="note" value="">
					</div>
				</div>
				<hr>
				<button class="btn btn-danger" id="bGo"><i class="bi bi-check2"></i> Simpan Penggantian</button>
				<a href="<?= site_url('karyawan') ?>" class="btn btn-light">Batal</a>
				</form>
			</div>
		</div>
	</div>
	<div class="col-lg-5">
		<div class="card">
			<div class="card-header bg-white fw-semibold">Gaji yang belum dibayar</div>
			<div class="card-body small">
				<?php if ($u): ?>
					<p class="mb-1"><?= e($old['name']) ?> belum digaji sejak <b><?= tgl($u['from']) ?></b>.</p>
					<p class="mb-1">Upah per hari: <b><?= rupiah($old['daily_wage']) ?></b></p>
					<p class="mb-2">Hari kerja (prorata) sampai hari terakhir: <b id="estDays">-</b> hari ≈ <b id="estAmt">-</b></p>
				<?php else: ?>
					<p>Gaji <?= e($old['name']) ?> sudah dibayar sampai hari ini.</p>
				<?php endif; ?>
				<div class="alert alert-light border mb-0">
					<b>Cara kerja:</b> karyawan lama berhenti di "hari terakhir kerja", pengganti mulai besoknya.
					Setelah disimpan, buka menu <b>Gaji Karyawan</b>: sisa gaji karyawan lama muncul dengan jumlah hari
					sesuai yang benar-benar ia kerjakan (prorata). Koreksi jumlah hari bila ada hari tidak masuk.
					Gaji karyawan baru dihitung terpisah mulai hari pertamanya.
				</div>
			</div>
		</div>
	</div>
</div>
<?php ob_start(); ?>
<script>
(function () {
	var box = document.getElementById('newBox'), name = document.getElementById('nName');
	function mode() { var r = document.querySelector('input[name=mode]:checked').value === 'replace'; box.style.display = r ? '' : 'none'; name.required = r;
		document.getElementById('bGo').innerHTML = r ? '<i class="bi bi-check2"></i> Simpan Penggantian' : '<i class="bi bi-person-x"></i> Berhentikan'; }
	document.querySelectorAll('input[name=mode]').forEach(function (x) { x.addEventListener('change', mode); }); mode();
	<?php if ($u): ?>
	var from = '<?= $u['from'] ?>', wage = <?= (float) $old['daily_wage'] ?>;
	function est() {
		var to = document.getElementById('lastDay').value; if (!to) return;
		var d = Math.max(0, Math.round((new Date(to) - new Date(from)) / 86400000) + 1);
		document.getElementById('estDays').textContent = d; document.getElementById('estAmt').textContent = rp(d * wage);
	}
	document.getElementById('lastDay').addEventListener('input', est); est();
	<?php endif; ?>
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
