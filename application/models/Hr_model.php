<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Karyawan, Gaji Harian & Sewa Lapak
 * ---------------------------------------------------------------
 * Gaji harian : gaji = hari kerja x upah harian + lembur + bonus - potongan.
 *               Hari kerja default dihitung otomatis dari tanggal (prorata),
 *               bisa dikoreksi bila ada hari libur / tidak masuk.
 * Ganti karyawan : karyawan lama diberi tanggal berhenti, pengganti mulai besoknya.
 *               Masing-masing dibayar sesuai hari kerjanya sendiri.
 * Pembayaran gaji -> jurnal "Gaji Karyawan" (tanggal = akhir periode kerja, supaya
 *               masuk laba rugi bulan saat bekerja, walau dibayar awal bulan berikutnya).
 * Pembayaran sewa -> jurnal "Sewa Tempat" (tanggal = tgl 1 bulan sewa).
 */
class Hr_model extends CI_Model
{
	private $ready = NULL;

	public function is_ready()
	{
		if ($this->ready === NULL) {
			$this->ready = $this->db->table_exists('employees') && $this->db->table_exists('payrolls')
				&& $this->db->table_exists('rent_payments') && $this->db->field_exists('rent_amount', 'stores');
		}
		return $this->ready;
	}

	public static function days_between($from, $to)
	{
		if ( ! $from || ! $to || $to < $from) return 0;
		return (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
	}

	// ================= KARYAWAN =================

	public function employees($store_id = 0, $active = NULL)
	{
		$this->db->select('e.*, s.name AS store_name, r.name AS replacement_name')
			->from('employees e')->join('stores s', 's.id = e.store_id')
			->join('employees r', 'r.id = e.replaced_by', 'left');
		if ($store_id) $this->db->where('e.store_id', (int) $store_id);
		if ($active !== NULL) $this->db->where('e.is_active', $active ? 1 : 0);
		return $this->db->order_by('e.is_active DESC, s.name, e.name')->get()->result_array();
	}

	public function employee($id)
	{
		return $this->db->get_where('employees', array('id' => (int) $id))->row_array();
	}

	/** Karyawan aktif dengan nama sama di toko lain (cegah terdaftar dobel) */
	public function same_name_elsewhere($name, $store_id, $except_id = 0)
	{
		$this->db->select('e.id, s.name AS store_name')->from('employees e')->join('stores s', 's.id = e.store_id')
			->where('e.is_active', 1)->where('LOWER(TRIM(e.name))', strtolower(trim($name)))->where('e.store_id !=', (int) $store_id);
		if ($except_id) $this->db->where('e.id !=', (int) $except_id);
		return $this->db->get()->row_array();
	}

	public function save_employee($data, $id = NULL)
	{
		foreach (array('contract_end', 'pay_day', 'phone', 'note') as $k) {
			if (array_key_exists($k, $data) && $data[$k] === '') $data[$k] = NULL;
		}
		if ($id) {
			$this->db->where('id', (int) $id)->update('employees', $data);
			return (int) $id;
		}
		$this->db->insert('employees', $data);
		return (int) $this->db->insert_id();
	}

	/** Hapus karyawan. Hanya bila belum pernah digaji (riwayat gaji & Buku Kas tetap utuh). */
	public function delete_employee($id)
	{
		$e = $this->employee($id);
		if ( ! $e) return array(FALSE, 'Karyawan tidak ditemukan.');
		$paid = $this->db->where('employee_id', (int) $id)->count_all_results('payrolls');
		if ($paid) {
			return array(FALSE, $e['name'] . ' sudah punya ' . $paid . ' riwayat gaji, jadi tidak bisa dihapus. '
				. 'Gunakan tombol Ganti → "Berhentikan saja" supaya riwayatnya tetap tercatat.');
		}
		$this->db->trans_start();
		$this->db->where('replaced_by', (int) $id)->update('employees', array('replaced_by' => NULL));
		$this->db->delete('employees', array('id' => (int) $id));
		$this->db->trans_complete();
		return $this->db->trans_status()
			? array(TRUE, 'Karyawan ' . $e['name'] . ' dihapus.')
			: array(FALSE, 'Gagal menghapus karyawan.');
	}

	/** Hentikan karyawan (resign / habis kontrak) */
	public function stop_employee($id, $stop_date, $reason, $replaced_by = NULL)
	{
		$this->db->where('id', (int) $id)->update('employees', array(
			'is_active' => 0, 'stop_date' => $stop_date, 'stop_reason' => $reason, 'replaced_by' => $replaced_by,
		));
	}

	/**
	 * Ganti karyawan sebelum kontrak habis.
	 * Lama: berhenti di $last_day. Baru: mulai $last_day + 1, melanjutkan sisa kontrak (bila ada).
	 */
	public function replace_employee($old_id, $last_day, $reason, $new)
	{
		$old = $this->employee($old_id);
		if ( ! $old || ! $old['is_active']) return array(FALSE, 'Karyawan tidak aktif / tidak ditemukan.');
		if ($last_day < $old['start_date']) return array(FALSE, 'Tanggal terakhir kerja tidak boleh sebelum tanggal mulai kerja.');
		$start = date('Y-m-d', strtotime($last_day . ' +1 day'));

		$this->db->trans_start();
		$new_id = $this->save_employee(array(
			'store_id'     => $old['store_id'],
			'name'         => $new['name'],
			'phone'        => $new['phone'],
			'daily_wage'   => $new['daily_wage'],
			'pay_day'      => $old['pay_day'],
			'start_date'   => $start,
			'contract_end' => $new['contract_end'] !== '' ? $new['contract_end'] : $old['contract_end'],
			'note'         => 'Pengganti ' . $old['name'],
			'is_active'    => 1,
		));
		$this->stop_employee($old['id'], $last_day, $reason, $new_id);
		$this->db->trans_complete();
		if ( ! $this->db->trans_status()) return array(FALSE, 'Gagal menyimpan penggantian.');
		return array(TRUE, $old['name'] . ' diganti ' . $new['name'] . ' mulai ' . tgl($start) . '. '
			. 'Gaji ' . $old['name'] . ' yang belum dibayar tetap bisa dilunasi di menu Gaji Karyawan.', $new_id);
	}

	// ================= GAJI =================

	public function last_paid_to($employee_id)
	{
		$r = $this->db->select('MAX(period_to) AS d', FALSE)->where('employee_id', (int) $employee_id)->get('payrolls')->row();
		return $r ? $r->d : NULL;
	}

	/**
	 * Gaji yang belum dibayar per karyawan (aktif + yang sudah berhenti tapi belum lunas)
	 * from = hari setelah gaji terakhir (atau tanggal mulai), to = kemarin / tanggal berhenti.
	 */
	public function unpaid($store_id = 0, $until = NULL)
	{
		$until = $until ?: date('Y-m-d');
		$out = array();
		foreach ($this->employees($store_id) as $e) {
			$last = $this->last_paid_to($e['id']);
			$from = $last ? date('Y-m-d', strtotime($last . ' +1 day')) : $e['start_date'];
			$to   = $e['stop_date'] ? min($e['stop_date'], $until) : $until;
			$days = self::days_between($from, $to);
			if ($days <= 0) continue;
			// tanggal gajian berikutnya (bila diatur): tgl pay_day setelah awal periode
			$due = NULL;
			if ($e['pay_day']) {
				$m = date('Y-m-01', strtotime($from . ' +1 month'));
				$due = date('Y-m-', strtotime($m)) . str_pad(min((int) $e['pay_day'], (int) date('t', strtotime($m))), 2, '0', STR_PAD_LEFT);
			}
			if ( ! $e['is_active']) $due = $e['stop_date'];
			$e['from'] = $from; $e['to'] = $to; $e['days'] = $days;
			$e['estimate'] = $days * (float) $e['daily_wage'];
			$e['due'] = $due;
			$e['overdue'] = $due && $due < date('Y-m-d');
			$out[] = $e;
		}
		return $out;
	}

	public function pay_salary($emp, $d, $user_id)
	{
		$days  = round(max(0, (float) $d['days']), 2);
		$wage  = max(0, (float) $d['daily_wage']);
		$base  = round($days * $wage, 2);
		$ot    = max(0, (float) $d['overtime']);
		$bonus = max(0, (float) $d['bonus']);
		$ded   = max(0, (float) $d['deduction']);
		$total = $base + $ot + $bonus - $ded;
		if ($d['period_to'] < $d['period_from']) return array(FALSE, 'Periode tidak valid.');
		// pengaman salah ketik (mis. tahun 2027): maksimal 31 hari ke depan
		$limit = date('Y-m-d', strtotime('+31 days'));
		if ($d['paid_date'] > $limit || $d['period_to'] > $limit) {
			return array(FALSE, 'Tanggal ' . tgl(max($d['paid_date'], $d['period_to'])) . ' terlalu jauh ke depan (maks. 31 hari). Cek tahun / bulannya.');
		}
		// bayar di muka: tanggal bayar di masa depan, atau periode kerja melewati tanggal bayar
		// (mis. karyawan berhenti lebih awal & langsung dilunasi). Harus dicentang dengan sengaja.
		$advance = $d['paid_date'] > date('Y-m-d') || $d['period_to'] > $d['paid_date'];
		if ($advance && empty($d['advance'])) {
			return array(FALSE, 'Periode kerja s/d ' . tgl($d['period_to']) . ' / tanggal bayar ' . tgl($d['paid_date'])
				. ' melewati hari ini. Kalau memang dibayar di muka (mis. karyawan berhenti lebih awal dan dilunasi sekarang), '
				. 'centang "Bayar di muka" lalu simpan lagi.');
		}
		if ($d['period_from'] < $emp['start_date']) {
			return array(FALSE, 'Periode mulai sebelum tanggal mulai kerja ' . $emp['name'] . ' (' . tgl($emp['start_date']) . ').');
		}
		if ($emp['stop_date'] && $d['period_to'] > $emp['stop_date']) {
			return array(FALSE, $emp['name'] . ' berhenti per ' . tgl($emp['stop_date']) . ', periode tidak boleh melewati tanggal itu.');
		}
		if ($total <= 0) return array(FALSE, 'Total gaji harus lebih dari 0.');
		$last = $this->last_paid_to($emp['id']);
		if ($last && $d['period_from'] <= $last) {
			return array(FALSE, 'Periode bertumpuk dengan gaji yang sudah dibayar (s/d ' . tgl($last) . ').');
		}

		$this->db->trans_start();
		$this->db->insert('payrolls', array(
			'store_id' => $emp['store_id'], 'employee_id' => $emp['id'],
			'period_from' => $d['period_from'], 'period_to' => $d['period_to'],
			'days' => $days, 'daily_wage' => $wage, 'base_amount' => $base,
			'overtime' => $ot, 'bonus' => $bonus, 'deduction' => $ded, 'total' => $total,
			'paid_date' => $d['paid_date'], 'payment_method' => $d['payment_method'],
			'note' => $d['note'] !== '' ? $d['note'] : NULL, 'user_id' => (int) $user_id,
		));
		$pid = (int) $this->db->insert_id();
		$extra = array();
		if ($ot > 0) $extra[] = 'lembur ' . rupiah($ot);
		if ($bonus > 0) $extra[] = 'bonus ' . rupiah($bonus);
		if ($ded > 0) $extra[] = 'potongan ' . rupiah($ded);
		$this->db->insert('journals', array(
			'store_id' => $emp['store_id'], 'user_id' => (int) $user_id,
			'trx_date' => $d['period_to'] > $d['paid_date'] ? $d['paid_date'] : $d['period_to'], 'type' => 'out', 'category' => 'Gaji Karyawan',
			'description' => 'Gaji ' . $emp['name'] . ' ' . tgl($d['period_from']) . '-' . tgl($d['period_to'])
				. ' (' . (float) $days . ' hari' . ($extra ? ', ' . implode(', ', $extra) : '') . '), dibayar ' . tgl($d['paid_date'])
				. ($advance ? ' [di muka]' : ''),
			'amount' => $total, 'ref_type' => 'payroll', 'ref_id' => $pid,
		));
		$this->db->trans_complete();
		if ( ! $this->db->trans_status()) return array(FALSE, 'Gagal menyimpan gaji.');
		return array(TRUE, 'Gaji ' . $emp['name'] . ' ' . rupiah($total) . ' tercatat & masuk Buku Kas.');
	}

	public function payrolls($store_id, $from, $to, $employee_id = 0)
	{
		$this->db->select('p.*, e.name AS employee_name, s.name AS store_name')
			->from('payrolls p')->join('employees e', 'e.id = p.employee_id')->join('stores s', 's.id = p.store_id')
			->where('p.paid_date >=', $from)->where('p.paid_date <=', $to);
		if ($store_id) $this->db->where('p.store_id', (int) $store_id);
		if ($employee_id) $this->db->where('p.employee_id', (int) $employee_id);
		return $this->db->order_by('p.paid_date DESC, p.id DESC')->get()->result_array();
	}

	public function payroll($id)
	{
		return $this->db->get_where('payrolls', array('id' => (int) $id))->row_array();
	}

	/** Hapus pembayaran gaji (hanya yang terakhir per karyawan, supaya periode tetap berurutan) */
	public function delete_payroll($id)
	{
		$p = $this->payroll($id);
		if ( ! $p) return array(FALSE, 'Data tidak ditemukan.');
		if ($p['period_to'] !== $this->last_paid_to($p['employee_id'])) {
			return array(FALSE, 'Hanya gaji periode terakhir yang bisa dihapus.');
		}
		$this->db->trans_start();
		$this->db->delete('journals', array('ref_type' => 'payroll', 'ref_id' => $p['id']));
		$this->db->delete('payrolls', array('id' => $p['id']));
		$this->db->trans_complete();
		return array(TRUE, 'Pembayaran gaji dihapus (Buku Kas ikut terhapus).');
	}

	// ================= SEWA LAPAK =================

	/** Status sewa tiap toko untuk bulan $month (Y-m-01) */
	public function rent_status($store_id, $month)
	{
		$this->db->where('rent_amount >', 0);
		if ($store_id) $this->db->where('id', (int) $store_id);
		$stores = $this->db->order_by('name')->get('stores')->result_array();
		$out = array();
		foreach ($stores as $s) {
			$pay = $this->db->get_where('rent_payments', array('store_id' => $s['id'], 'period' => $month))->row_array();
			$due = NULL;
			if ($s['rent_due_day']) {
				$due = date('Y-m-', strtotime($month)) . str_pad(min((int) $s['rent_due_day'], (int) date('t', strtotime($month))), 2, '0', STR_PAD_LEFT);
			}
			$s['period'] = $month;
			$s['payment'] = $pay;
			$s['due'] = $due;
			$s['days_left'] = $due ? self::days_between(date('Y-m-d'), $due) - 1 : NULL;
			if ($due && $due < date('Y-m-d')) $s['days_left'] = -(self::days_between($due, date('Y-m-d')) - 1);
			$out[] = $s;
		}
		return $out;
	}

	public function pay_rent($store, $period, $d, $user_id)
	{
		if ($this->db->get_where('rent_payments', array('store_id' => $store['id'], 'period' => $period))->num_rows()) {
			return array(FALSE, 'Sewa ' . $store['name'] . ' bulan ini sudah dibayar.');
		}
		$amount = (float) $d['amount'];
		if ($amount <= 0) return array(FALSE, 'Nominal sewa harus lebih dari 0.');
		$this->db->trans_start();
		$this->db->insert('rent_payments', array(
			'store_id' => $store['id'], 'period' => $period, 'amount' => $amount,
			'paid_date' => $d['paid_date'], 'payment_method' => $d['payment_method'],
			'note' => $d['note'] !== '' ? $d['note'] : NULL, 'user_id' => (int) $user_id,
		));
		$rid = (int) $this->db->insert_id();
		$this->db->insert('journals', array(
			'store_id' => $store['id'], 'user_id' => (int) $user_id,
			'trx_date' => $period, 'type' => 'out', 'category' => 'Sewa Tempat',
			'description' => 'Sewa lapak ' . date('m/Y', strtotime($period)) . ', dibayar ' . tgl($d['paid_date'])
				. ($d['note'] !== '' ? ' (' . $d['note'] . ')' : ''),
			'amount' => $amount, 'ref_type' => 'rent', 'ref_id' => $rid,
		));
		$this->db->trans_complete();
		if ( ! $this->db->trans_status()) return array(FALSE, 'Gagal menyimpan pembayaran sewa.');
		return array(TRUE, 'Sewa ' . $store['name'] . ' ' . date('m/Y', strtotime($period)) . ' ' . rupiah($amount) . ' tercatat.');
	}

	public function rent_history($store_id, $limit = 24)
	{
		$this->db->select('r.*, s.name AS store_name')->from('rent_payments r')->join('stores s', 's.id = r.store_id');
		if ($store_id) $this->db->where('r.store_id', (int) $store_id);
		return $this->db->order_by('r.period DESC, s.name')->limit($limit)->get()->result_array();
	}

	public function rent_payment($id)
	{
		return $this->db->get_where('rent_payments', array('id' => (int) $id))->row_array();
	}

	public function delete_rent($id)
	{
		$this->db->trans_start();
		$this->db->delete('journals', array('ref_type' => 'rent', 'ref_id' => (int) $id));
		$this->db->delete('rent_payments', array('id' => (int) $id));
		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/** Pengingat untuk dashboard: gaji lewat tanggal gajian & sewa jatuh tempo <= 3 hari / terlambat */
	public function reminders($store_id)
	{
		if ( ! $this->is_ready()) return array();
		$out = array();
		foreach ($this->rent_status($store_id, date('Y-m-01')) as $r) {
			if ($r['payment'] || $r['due'] === NULL || $r['days_left'] > 3) continue;
			$out[] = array('type' => 'Sewa lapak', 'who' => $r['name'], 'amount' => (float) $r['rent_amount'], 'due' => $r['due'],
				'late' => $r['days_left'] < 0, 'url' => 'sewa');
		}
		foreach ($this->unpaid($store_id, date('Y-m-d', strtotime('-1 day'))) as $e) {
			if ( ! $e['due'] || self::days_between(date('Y-m-d'), $e['due']) - 1 > 3) continue;
			$out[] = array('type' => 'Gaji', 'who' => $e['name'] . ' (' . $e['store_name'] . ')', 'amount' => $e['estimate'],
				'due' => $e['due'], 'late' => $e['overdue'], 'url' => 'gaji');
		}
		return $out;
	}
}
