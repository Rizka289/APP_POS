<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Report_model extends CI_Model
{
	/** Kategori jurnal yang BUKAN pendapatan/beban (tidak masuk laba rugi) */
	const NON_PL_IN  = array('Penjualan', 'Modal', 'Piutang Diterima');
	const NON_PL_OUT = array('Pembelian Stok', 'Pembatalan Penjualan', 'Prive / Tarik Modal');

	private function store_filter($alias, $store_id)
	{
		if ($store_id) $this->db->where($alias . '.store_id', (int) $store_id);
	}

	/** Ringkasan penjualan: omzet, jumlah transaksi, HPP, laba kotor */
	public function summary($store_id, $from, $to)
	{
		$this->db->select('COUNT(*) AS trx, COALESCE(SUM(sa.subtotal - sa.discount),0) AS revenue,
				COALESCE(SUM(sa.total),0) AS total, COALESCE(SUM(sa.tax),0) AS tax,
				COALESCE(SUM(sa.discount),0) AS discount', FALSE)
			->from('sales sa')->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		$s = $this->db->get()->row_array();

		$this->db->select('COALESCE(SUM(si.qty * si.cost_price),0) AS hpp, COALESCE(SUM(si.qty),0) AS items', FALSE)
			->from('sale_items si')->join('sales sa', 'sa.id = si.sale_id')
			->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		$h = $this->db->get()->row_array();

		$s['hpp']   = (float) $h['hpp'];
		$s['items'] = (int) $h['items'];
		$s['gross'] = (float) $s['revenue'] - $s['hpp'];
		return $s;
	}

	public function daily($store_id, $from, $to)
	{
		$this->db->select('DATE(sa.sale_date) AS d, COUNT(*) AS trx, SUM(sa.subtotal - sa.discount) AS revenue, SUM(sa.total) AS total', FALSE)
			->from('sales sa')->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		$rows = $this->db->group_by('DATE(sa.sale_date)')->order_by('d')->get()->result_array();

		$this->db->select('DATE(sa.sale_date) AS d, SUM(si.qty * si.cost_price) AS hpp', FALSE)
			->from('sale_items si')->join('sales sa', 'sa.id = si.sale_id')->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		$hpp = array_column($this->db->group_by('DATE(sa.sale_date)')->get()->result_array(), 'hpp', 'd');

		foreach ($rows as &$r) {
			$r['hpp']   = isset($hpp[$r['d']]) ? (float) $hpp[$r['d']] : 0;
			$r['gross'] = (float) $r['revenue'] - $r['hpp'];
		}
		return $rows;
	}

	public function top_products($store_id, $from, $to, $limit = 10)
	{
		$this->db->select('si.product_name, SUM(si.qty) AS qty, SUM(si.subtotal) AS amount,
				SUM(si.subtotal - si.qty * si.cost_price) AS profit', FALSE)
			->from('sale_items si')->join('sales sa', 'sa.id = si.sale_id')->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		return $this->db->group_by('si.product_id, si.product_name')->order_by('qty', 'DESC')
			->limit($limit)->get()->result_array();
	}

	public function by_payment($store_id, $from, $to, $user_id = 0)
	{
		$this->db->select('sa.payment_method, COUNT(*) AS trx, SUM(sa.total) AS total', FALSE)
			->from('sales sa')->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		if ($user_id) $this->db->where('sa.user_id', (int) $user_id);
		return $this->db->group_by('sa.payment_method')->get()->result_array();
	}

	public function by_cashier($store_id, $from, $to)
	{
		$this->db->select('u.name, st.name AS store_name, COUNT(*) AS trx, SUM(sa.total) AS total', FALSE)
			->from('sales sa')->join('users u', 'u.id = sa.user_id')->join('stores st', 'st.id = sa.store_id')
			->where('sa.status', 'paid')
			->where('DATE(sa.sale_date) >=', $from)->where('DATE(sa.sale_date) <=', $to);
		$this->store_filter('sa', $store_id);
		return $this->db->group_by('sa.user_id, u.name, st.name')->order_by('total', 'DESC')->get()->result_array();
	}

	/** Rekap per toko (untuk super admin) */
	public function per_store($from, $to)
	{
		$this->load->model(array('Journal_model', 'Shared_model'));
		$out = array();
		foreach ($this->db->order_by('name')->get('stores')->result_array() as $st) {
			$sum = $this->summary($st['id'], $from, $to);
			$pl  = $this->profit_loss($st['id'], $from, $to);
			$out[] = array(
				'id'      => $st['id'],
				'name'    => $st['name'],
				'active'  => $st['is_active'],
				'trx'     => $sum['trx'],
				'revenue' => $sum['revenue'],
				'gross'   => $sum['gross'],
				'net'     => $pl['net'],
				'cash'    => $this->cash_balance($st['id']),
			);
		}
		return $out;
	}

	/** Laporan laba rugi sederhana */
	public function profit_loss($store_id, $from, $to)
	{
		$sum = $this->summary($store_id, $from, $to);

		// pendapatan lain (jurnal masuk manual)
		$this->db->select('j.category, SUM(j.amount) AS amount', FALSE)->from('journals j')
			->where('j.type', 'in')->where_not_in('j.category', self::NON_PL_IN)
			->where('j.trx_date >=', $from)->where('j.trx_date <=', $to);
		$this->store_filter('j', $store_id);
		$other_in = $this->db->group_by('j.category')->get()->result_array();

		// beban operasional (jurnal keluar)
		$this->db->select('j.category, SUM(j.amount) AS amount', FALSE)->from('journals j')
			->where('j.type', 'out')->where_not_in('j.category', self::NON_PL_OUT)
			->where('j.trx_date >=', $from)->where('j.trx_date <=', $to);
		$this->store_filter('j', $store_id);
		$expenses = $this->db->group_by('j.category')->order_by('amount', 'DESC')->get()->result_array();

		$t_in  = array_sum(array_column($other_in, 'amount'));
		$t_out = array_sum(array_column($expenses, 'amount'));

		// bagian bahan gabungan (dibagi sesuai % omzet), lihat Shared_model
		$this->load->model('Shared_model');
		$bg = $this->Shared_model->is_ready()
			? $this->Shared_model->share($store_id, $from, $to)
			: array('bahan' => 0.0, 'pct' => 0.0);

		return array(
			'revenue'        => (float) $sum['revenue'],
			'discount'       => (float) $sum['discount'],
			'tax'            => (float) $sum['tax'],
			'hpp'            => $sum['hpp'],
			'gross'          => $sum['gross'],
			'other_in'       => $other_in,
			'total_other_in' => $t_in,
			'expenses'       => $expenses,
			'total_expense'  => $t_out,
			'bahan_gabungan' => $bg['bahan'],
			'bahan_pct'      => $bg['pct'],
			'net'            => $sum['gross'] + $t_in - $t_out - $bg['bahan'],
		);
	}

	/**
	 * Saldo kas = saldo Buku Kas dikurangi bagian bahan gabungan sejak awal
	 * (uang bahan gabungan keluar dari kas bersama, bukan dicatat per toko).
	 */
	public function cash_balance($store_id)
	{
		$this->load->model(array('Journal_model', 'Shared_model'));
		return $this->Journal_model->balance($store_id) - $this->Shared_model->cumulative($store_id);
	}
}
