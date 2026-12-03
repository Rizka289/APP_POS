<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model(array('Report_model', 'Product_model'));
	}

	public function index()
	{
		redirect('reports/sales');
	}

	public function sales()
	{
		list($from, $to) = $this->date_range();
		$sid = $this->store_id;
		$data = array(
			'title'      => 'Laporan Penjualan',
			'from' => $from, 'to' => $to,
			'summary'    => $this->Report_model->summary($sid, $from, $to),
			'daily'      => $this->Report_model->daily($sid, $from, $to),
			'top'        => $this->Report_model->top_products($sid, $from, $to, 15),
			'payments'   => $this->Report_model->by_payment($sid, $from, $to),
			'cashiers'   => $this->Report_model->by_cashier($sid, $from, $to),
		);
		if ($this->input->get('export') === 'csv') return $this->csv_daily($data);
		$this->render('reports/sales', $data);
	}

	public function profit_loss()
	{
		list($from, $to) = $this->date_range();
		$this->render('reports/profit_loss', array(
			'title' => 'Laporan Laba Rugi',
			'from'  => $from, 'to' => $to,
			'pl'    => $this->Report_model->profit_loss($this->store_id, $from, $to),
		));
	}

	/** Perbandingan antar toko (super admin) */
	public function stores()
	{
		$this->require_role('superadmin');
		list($from, $to) = $this->date_range();
		$this->render('reports/stores', array(
			'title' => 'Perbandingan Antar Toko',
			'from'  => $from, 'to' => $to,
			'rows'  => $this->Report_model->per_store($from, $to),
		));
	}

	public function stock()
	{
		$this->render('reports/stock', array(
			'title'    => 'Laporan Stok',
			'products' => $this->Product_model->list_products($this->store_id),
		));
	}

	private function csv_daily($data)
	{
		$fn = 'laporan-penjualan-' . $data['from'] . '-sd-' . $data['to'] . '.csv';
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . $fn . '"');
		$out = fopen('php://output', 'w');
		fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
		fputcsv($out, array('Toko', $this->data['scope_name']));
		fputcsv($out, array('Periode', $data['from'] . ' s/d ' . $data['to']));
		fputcsv($out, array());
		fputcsv($out, array('Tanggal', 'Jumlah Transaksi', 'Penjualan Bersih', 'HPP', 'Laba Kotor'));
		foreach ($data['daily'] as $r) {
			fputcsv($out, array($r['d'], $r['trx'], $r['revenue'], $r['hpp'], $r['gross']));
		}
		fputcsv($out, array('TOTAL', $data['summary']['trx'], $data['summary']['revenue'], $data['summary']['hpp'], $data['summary']['gross']));
		fclose($out);
		exit;
	}
}
