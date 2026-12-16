<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card" style="max-width:720px">
	<div class="card-header bg-white">
		<b><?= e($emp['name']) ?></b> · <?= e($store_name) ?> · upah <?= rupiah($emp['daily_wage']) ?>/hari
		<?php if ($last): ?><br><small class="text-muted">Gaji terakhir dibayar sampai <?= tgl($last) ?></small><?php endif; ?>
		<?php if ( ! $emp['is_active']): ?><br><span class="badge bg-secondary">Berhenti <?= tgl($emp['stop_date']) ?> — ini gaji terakhirnya</span><?php endif; ?>
	</div>
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-md-4"><label class="form-label">Periode kerja dari</label><input type="date" name="period_from" id="pf" class="form-control" value="<?= e(set_value('period_from', $from)) ?>" required></div>
				<div class="col-md-4"><label class="form-label">sampai</label><input type="date" name="period_to" id="pt" class="form-control" value="<?= e(set_value('period_to', $to)) ?>" required></div>
				<div class="col-md-4"><label class="form-label">Tanggal dibayar</label><input type="date" name="paid_date" class="form-control" value="<?= e(set_value('paid_date', date('Y-m-d'))) ?>" required></div>

				<div class="col-md-4"><label class="form-label">Hari kerja</label>
					<input type="number" step="0.5" min="0" name="days" id="days" class="form-control" value="<?= e(set_value('days', Hr_model::days_between($from, $to))) ?>" required>
					<small class="text-muted">Otomatis dari tanggal; kurangi bila ada hari tidak masuk.</small></div>
				<div class="col-md-4"><label class="form-label">Upah per hari</label><input type="number" step="any" min="0" name="daily_wage" id="wage" class="form-control" value="<?= e(set_value('daily_wage', (float) $emp['daily_wage'])) ?>" required></div>
				<div class="col-md-4"><label class="form-label">Upah pokok</label><input class="form-control" id="base" disabled></div>

				<div class="col-md-4"><label class="form-label">Lembur (Rp)</label><input type="number" step="any" min="0" name="overtime" class="form-control calc" value="<?= e(set_value('overtime', 0)) ?>"></div>
				<div class="col-md-4"><label class="form-label">Bonus (Rp)</label><input type="number" step="any" min="0" name="bonus" class="form-control calc" value="<?= e(set_value('bonus', 0)) ?>"></div>
				<div class="col-md-4"><label class="form-label">Potongan / kasbon (Rp)</label><input type="number" step="any" min="0" name="deduction" class="form-control calc" value="<?= e(set_value('deduction', 0)) ?>"></div>

				<div class="col-md-4"><label class="form-label">Metode</label>
					<select name="payment_method" class="form-select"><?php foreach (payment_methods() as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
				<div class="col-md-8"><label class="form-label">Catatan</label><input name="note" class="form-control" value="<?= e(set_value('note')) ?>" placeholder="mis. lembur tgl 1 & 23 tidak ambil libur"></div>
			</div>
			<div class="form-check mt-3 p-2 ps-5 border rounded border-warning" id="advBox" style="display:none">
				<input type="checkbox" class="form-check-input" name="advance" value="1" id="adv" <?= set_value('advance') ? 'checked' : '' ?>>
				<label class="form-check-label" for="adv"><b>Bayar di muka</b> — periode kerja / tanggal bayar melewati hari ini
					<small class="text-muted d-block">Mis. karyawan berhenti lebih awal sebelum kontrak habis dan langsung dilunasi sekarang,
						atau gaji dibayarkan lebih dulu. Catatan Buku Kas memakai tanggal dibayar.</small></label>
			</div>
			<div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light rounded">
				<span class="fs-5">TOTAL GAJI</span><span class="fs-3 fw-bold text-success" id="tot">Rp 0</span>
			</div>
			<div class="small text-muted mt-2">Gaji otomatis tercatat di <b>Buku Kas</b> (kategori Gaji Karyawan) dengan tanggal akhir periode kerja,
				sehingga masuk laba rugi bulan saat karyawan bekerja walau dibayar di awal bulan berikutnya.</div>
			<hr>
			<button class="btn btn-success"><i class="bi bi-cash"></i> Simpan Pembayaran Gaji</button>
			<a href="<?= site_url('gaji') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
<?php ob_start(); ?>
<script>
(function () {
	var $ = function (id) { return document.getElementById(id); };
	function num(n) { return parseFloat(document.querySelector('[name=' + n + ']').value) || 0; }
	function calc() {
		var base = num('days') * num('daily_wage');
		$('base').value = rp(base);
		$('tot').textContent = rp(base + num('overtime') + num('bonus') - num('deduction'));
	}
	function days() {
		var a = $('pf').value, b = $('pt').value; if (!a || !b) return;
		$('days').value = Math.max(0, Math.round((new Date(b) - new Date(a)) / 86400000) + 1); calc();
	}
	var TODAY = '<?= date('Y-m-d') ?>';
	function adv() {
		var paid = document.querySelector('[name=paid_date]').value, to = $('pt').value;
		var need = (paid > TODAY) || (to > paid);
		$('advBox').style.display = need ? '' : 'none';
		if (!need) $('adv').checked = false;
	}
	$('pf').addEventListener('change', days); $('pt').addEventListener('change', days);
	$('pt').addEventListener('change', adv); document.querySelector('[name=paid_date]').addEventListener('change', adv);
	adv();
	$('days').form.addEventListener('submit', function (e) {
		var b = this.querySelector('button.btn-success');
		if (b.disabled) { e.preventDefault(); return; }
		b.disabled = true; b.innerHTML = 'Menyimpan...';
	});
	document.querySelectorAll('input').forEach(function (i) { i.addEventListener('input', calc); });
	calc();
})();
</script>
<?php $this->load->vars(array('scripts' => ob_get_clean())); ?>
