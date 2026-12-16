<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Antrian pesanan (untuk lapak yang memakai nomor antrian)
 *   index : papan antrian untuk kasir / yang memasak (ubah status, lunasi)
 *   layar : tampilan nomor untuk pelanggan (TV / HP / tablet), tanpa tombol
 */
class Antrian extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('Sale_model');
		if ( ! $this->Sale_model->queue_ready()) {
			show_error('Fitur antrian belum aktif. Jalankan file database/update_antrian.sql di phpMyAdmin terlebih dahulu.',
				500, 'Perlu update database');
		}
	}

	private function store_or_redirect()
	{
		$sid = $this->require_store();
		$st  = $this->Store_model->get($sid);
		if (empty($st['pakai_antrian'])) {
			$this->session->set_flashdata('warning', 'Toko "' . $st['name'] . '" belum memakai antrian. Aktifkan di Data Toko (superadmin).');
			redirect('dashboard');
		}
		return $st;
	}

	public function index()
	{
		$st = $this->store_or_redirect();
		$this->render('antrian/index', array('title' => 'Antrian Pesanan', 'store' => $st));
	}

	/** Layar pelanggan (tanpa menu samping) */
	public function layar()
	{
		$st = $this->store_or_redirect();
		$this->load->view('antrian/layar', array('store' => $st));
	}

	/** AJAX: data antrian hari ini */
	public function data()
	{
		session_write_close(); // baca-saja: jangan mengunci sesi (polling tiap 5 detik)
		if ( ! $this->store_id) return $this->json(array('ok' => FALSE, 'rows' => array()));
		$rows = $this->Sale_model->queue_list($this->store_id, date('Y-m-d'));
		$out = array();
		foreach ($rows as $r) {
			$out[] = array(
				'id'       => (int) $r['id'],
				'no'       => (int) $r['queue_no'],
				'status'   => $r['order_status'],
				'unpaid'   => $r['status'] === 'unpaid',
				'total'    => (float) $r['total'],
				'name'     => (string) $r['customer_name'],
				'note'     => (string) $r['note'],
				'time'     => date('H:i', strtotime($r['sale_date'])),
				'minutes'  => (int) floor((time() - strtotime($r['sale_date'])) / 60),
				'items'    => array_map(function ($i) { return array('n' => $i['product_name'], 'q' => (int) $i['qty']); }, $r['items']),
			);
		}
		$this->json(array('ok' => TRUE, 'rows' => $out, 'now' => date('H:i:s')));
	}

	/** AJAX POST: ubah status pesanan */
	public function status($id = 0, $to = '')
	{
		if ($this->input->method() !== 'post') show_404();
		$sale = $this->Sale_model->get($id);
		if ( ! $sale) return $this->json(array('ok' => FALSE, 'message' => 'Pesanan tidak ditemukan.'));
		$this->assert_store($sale['store_id']);
		list($ok, $msg) = $this->Sale_model->set_order_status($id, $to);
		$this->json(array('ok' => $ok, 'message' => $msg));
	}

	/** AJAX POST: lunasi pesanan bayar-nanti */
	public function bayar($id = 0)
	{
		if ($this->input->method() !== 'post') show_404();
		$sale = $this->Sale_model->get($id);
		if ( ! $sale) return $this->json(array('ok' => FALSE, 'message' => 'Pesanan tidak ditemukan.'));
		$this->assert_store($sale['store_id']);
		$res = $this->Sale_model->pay_order($id, $this->user['id'],
			(string) $this->input->post('payment_method'), (float) $this->input->post('paid'));
		$out = array('ok' => $res[0], 'message' => $res[1], 'receipt_url' => site_url('pos/receipt/' . (int) $id));
		// langsung tandai selesai bila diminta (bayar saat ambil)
		if ($res[0] && $this->input->post('finish')) {
			$this->Sale_model->set_order_status($id, 'selesai');
		}
		$this->json($out);
	}
}
