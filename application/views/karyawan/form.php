<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k, $def = '') use ($row) { $x = $row ? $row[$k] : $def; if ($k === 'daily_wage' && $x !== '') $x = (float) $x; return e(set_value($k, $x)); }; ?>
<div class="card" style="max-width:700px">
	<div class="card-header bg-white small">Lapak: <b><?= e($store_name) ?></b></div>
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-md-7"><label class="form-label">Nama *</label><input name="name" class="form-control" value="<?= $v('name') ?>" required></div>
				<div class="col-md-5"><label class="form-label">No. HP</label><input name="phone" class="form-control" value="<?= $v('phone') ?>"></div>
				<div class="col-md-5"><label class="form-label">Upah per hari (Rp) *</label><input type="number" step="any" min="0" name="daily_wage" class="form-control" value="<?= $v('daily_wage') ?>" required></div>
				<div class="col-md-3"><label class="form-label">Tgl gajian</label><input type="number" min="1" max="31" name="pay_day" class="form-control" value="<?= $v('pay_day') ?>" placeholder="mis. 1"></div>
				<div class="col-md-4"><label class="form-label">Mulai kerja *</label><input type="date" name="start_date" class="form-control" value="<?= $v('start_date', date('Y-m-d')) ?>" required></div>
				<div class="col-md-4"><label class="form-label">Kontrak sampai</label><input type="date" name="contract_end" class="form-control" value="<?= $v('contract_end') ?>"></div>
				<div class="col-md-8"><label class="form-label">Catatan</label><input name="note" class="form-control" value="<?= $v('note') ?>"></div>
			</div>
			<div class="alert alert-light border small mt-3 mb-0">
				<b>Tgl gajian</b>: tanggal gaji dibayar tiap bulan (mis. 1 = gaji kerja bulan lalu dibayar tgl 1). Dipakai untuk pengingat di Dashboard.
				Gaji dihitung <b>hari kerja × upah harian</b> + lembur/bonus − potongan.
			</div>
			<div class="form-check mt-2"><input type="checkbox" class="form-check-input" name="confirm_dup" value="1" id="cd">
				<label class="form-check-label small text-muted" for="cd">Tetap simpan walau ada nama sama di lapak lain</label></div>
			<hr>
			<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
			<a href="<?= site_url('karyawan') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
