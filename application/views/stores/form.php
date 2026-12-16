<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k, $def = '') use ($store) { return e(set_value($k, $store ? $store[$k] : $def)); };
?>
<div class="card" style="max-width:640px">
	<div class="card-body">
		<?= form_open(current_url()) ?>
			<div class="row g-3">
				<div class="col-4"><label class="form-label">Kode Toko *</label><input name="code" class="form-control text-uppercase" value="<?= $v('code') ?>" required></div>
				<div class="col-8"><label class="form-label">Nama Toko *</label><input name="name" class="form-control" value="<?= $v('name') ?>" required></div>
				<div class="col-12"><label class="form-label">Alamat</label><input name="address" class="form-control" value="<?= $v('address') ?>"></div>
				<div class="col-6"><label class="form-label">Telepon</label><input name="phone" class="form-control" value="<?= $v('phone') ?>"></div>
				<div class="col-12"><label class="form-label">Catatan kaki struk</label><input name="receipt_footer" class="form-control" value="<?= $v('receipt_footer', 'Terima kasih atas kunjungan Anda') ?>"></div>
				<?php if ( ! empty($groups_ready)): $cg = $store ? (int) $store['material_group_id'] : 0; ?>
				<div class="col-md-6"><label class="form-label fw-semibold">Kelompok bahan gabungan</label>
					<select name="material_group_id" class="form-select">
						<option value="0">— Tidak ikut (bahan dicatat sendiri) —</option>
						<?php foreach ($groups as $g): ?><option value="<?= $g['id'] ?>" <?= $cg === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?>
					</select></div>
				<div class="col-md-6"><label class="form-label">atau buat kelompok baru</label>
					<input name="new_group" class="form-control" placeholder="mis. Penyetan"></div>
				<div class="col-12"><small class="text-muted">Toko dengan jenis usaha yang sama (mis. semua lapak Takoyaki) dimasukkan ke kelompok yang sama.
					Belanja bahan kelompok itu dibagi ke toko-tokonya sesuai % penjualan. Usaha yang baru 1 cabang boleh dibuatkan kelompok sendiri (100% ke toko itu).</small></div>
				<?php elseif ($this->db->field_exists('ikut_bahan_gabungan', 'stores')): ?>
				<div class="col-12"><div class="alert alert-warning small mb-0">Jalankan <b>database/update_kelompok_usaha.sql</b> untuk mengatur kelompok bahan gabungan.</div></div>
				<?php endif; ?>
				<?php if ($this->db->field_exists('pakai_antrian', 'stores')): ?>
				<div class="col-12 form-check ms-2">
					<input type="checkbox" class="form-check-input" name="pakai_antrian" value="1" id="pqa" <?= ($store && ! empty($store['pakai_antrian'])) ? 'checked' : '' ?>>
					<label class="form-check-label" for="pqa"><b>Pakai nomor antrian</b>
						<small class="text-muted d-block">Setiap pesanan dapat nomor antrian harian, ada menu Antrian (menunggu → dimasak → siap → selesai) dan pilihan "Bayar nanti". Cocok untuk lapak takoyaki.</small></label>
				</div>
				<?php endif; ?>
				<div class="col-12 form-check ms-2">
					<input type="checkbox" class="form-check-input" name="is_active" value="1" id="act" <?= ( ! $store || $store['is_active']) ? 'checked' : '' ?>>
					<label class="form-check-label" for="act">Toko aktif</label>
				</div>
			</div>
			<hr>
			<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
			<a href="<?= site_url('stores') ?>" class="btn btn-light">Batal</a>
		</form>
	</div>
</div>
