<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Halaman kasir */
class Pos extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Product_model', 'Sale_model'));
	}

	public function index()
	{
		$sid = $this->require_store();
		$st  = $this->Store_model->get($sid);
		$this->render('pos/index', array(
			'title'      => 'Kasir',
			'store_name' => $st['name'],
			'antrian'    => $this->Sale_model->queue_ready() && ! empty($st['pakai_antrian']),
			'products'   => $this->Product_model->search_pos($sid, '', 60),
			'body_class' => 'pos-page',
		));
	}

	/** AJAX: rekap penjualan hari ini per metode bayar (kasir: transaksinya sendiri) */
	public function rekap()
	{
		session_write_close();
		$sid = $this->store_id;
		if ( ! $sid) return $this->json(array('ok' => FALSE));
		$this->load->model('Report_model');
		$today = date('Y-m-d');
		$uid = $this->user['role'] === 'kasir' ? $this->user['id'] : 0;
		$rows = $this->Report_model->by_payment($sid, $today, $today, $uid);
		$out = array();
		foreach (payment_methods() as $k => $lbl) $out[$k] = array('label' => $lbl, 'trx' => 0, 'total' => 0.0);
		$sum = 0; $trx = 0;
		foreach ($rows as $r) {
			if (isset($out[$r['payment_method']])) {
				$out[$r['payment_method']]['trx'] = (int) $r['trx'];
				$out[$r['payment_method']]['total'] = (float) $r['total'];
			}
			$sum += (float) $r['total']; $trx += (int) $r['trx'];
		}
		$unpaid = array('trx' => 0, 'total' => 0.0);
		if ($this->Sale_model->queue_ready()) {
			$this->db->select('COUNT(*) AS trx, COALESCE(SUM(total),0) AS total', FALSE)
				->where('store_id', $sid)->where('status', 'unpaid')->where('DATE(sale_date)', $today);
			if ($uid) $this->db->where('user_id', $uid);
			$u = $this->db->get('sales')->row_array();
			$unpaid = array('trx' => (int) $u['trx'], 'total' => (float) $u['total']);
		}
		$this->json(array('ok' => TRUE, 'methods' => $out, 'total' => $sum, 'trx' => $trx, 'unpaid' => $unpaid,
			'mine' => (bool) $uid, 'time' => date('H:i')));
	}

	/** AJAX: cari produk berdasarkan nama/barcode */
	public function search()
	{
		session_write_close(); // baca-saja: jangan mengunci sesi saat mengetik
		$sid = $this->store_id;
		if ( ! $sid) return $this->json(array());
		$q = trim((string) $this->input->get('q', TRUE));
		$this->json($this->Product_model->search_pos($sid, $q, 30));
	}

	/** AJAX: simpan transaksi */
	public function checkout()
	{
		if ($this->input->method() !== 'post') show_404();
		$sid = $this->store_id;
		if ( ! $sid) return $this->json(array('ok' => FALSE, 'message' => 'Pilih toko terlebih dahulu.'));

		$items = json_decode((string) $this->input->post('items'), TRUE);
		if ( ! is_array($items)) $items = array();

		$res = $this->Sale_model->checkout($sid, $this->user['id'], $items, array(
			'discount'       => (float) $this->input->post('discount'),
			'tax_percent'    => (float) $this->input->post('tax_percent'),
			'paid'           => (float) $this->input->post('paid'),
			'payment_method' => (string) $this->input->post('payment_method'),
			'customer_name'  => trim((string) $this->input->post('customer_name', TRUE)),
			'note'           => trim((string) $this->input->post('note', TRUE)),
			'pay_later'      => (bool) $this->input->post('pay_later'),
		));
		if ($res['ok']) $res['receipt_url'] = site_url('pos/receipt/' . $res['sale_id']);
		$this->json($res);
	}

	/** Struk (siap cetak printer thermal 58/80mm) */
	public function receipt($id)
	{
		$sale = $this->Sale_model->get($id);
		if ( ! $sale) show_404();
		$this->assert_store($sale['store_id']);
		$this->load->view('pos/receipt', array('sale' => $sale));
	}
}
