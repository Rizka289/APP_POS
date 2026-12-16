<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Pembukuan / Buku Kas: catat pemasukan & pengeluaran */
class Journals extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model('Journal_model');
	}

	public function index()
	{
		list($from, $to) = $this->date_range();
		$type = in_array($this->input->get('type'), array('in', 'out'), TRUE) ? $this->input->get('type') : '';
		$cat  = (string) $this->input->get('category', TRUE);

		$rows    = $this->Journal_model->list_entries($this->store_id, $from, $to, $type, $cat);
		$opening = ($type || $cat) ? NULL : $this->Journal_model->opening_balance($this->store_id, $from);

		// bahan gabungan ikut tampil di buku kas supaya saldo = uang sebenarnya
		$this->load->model('Shared_model');
		$bg_ready = $this->Shared_model->is_ready();
		if ($bg_ready && $type !== 'in' && ($cat === '' || $cat === 'Bahan Gabungan')) {
			$rows = array_merge($rows, $this->Shared_model->cash_rows($this->store_id, $from, $to));
			usort($rows, function ($a, $b) {
				if ($a['trx_date'] !== $b['trx_date']) return strcmp($a['trx_date'], $b['trx_date']);
				$sa = $a['ref_type'] === 'shared';
				$sb = $b['ref_type'] === 'shared';
				if ($sa !== $sb) return $sa ? 1 : -1;                       // bahan gabungan setelah transaksi hari itu
				return (int) preg_replace('/\D/', '', $a['id']) - (int) preg_replace('/\D/', '', $b['id']);
			});
		}
		if ($opening !== NULL && $bg_ready) $opening -= $this->Shared_model->cash_before($this->store_id, $from);
		$t_in = $t_out = 0;
		foreach ($rows as $r) {
			if ($r['type'] === 'in') $t_in += $r['amount'];
			else $t_out += $r['amount'];
		}
		$run = $opening;
		foreach ($rows as &$r) {
			if ($run !== NULL) $run += $r['type'] === 'in' ? $r['amount'] : -$r['amount'];
			$r['saldo'] = $run;
		}
		unset($r);
		$rows = array_reverse($rows);

		$this->render('journals/index', array(
			'title'   => 'Buku Kas / Pembukuan',
			'rows'    => $rows,
			'opening' => $opening,
			't_in' => $t_in,
			't_out' => $t_out,
			'from' => $from,
			'to' => $to,
			'type' => $type,
			'cat' => $cat,
			'cats'    => array_values(array_unique(array_merge(
				$this->Journal_model->categories_used($this->store_id),
				$bg_ready ? array('Bahan Gabungan') : array()
			))),
		));
	}

	public function form($id = NULL)
	{
		$row = $id ? $this->Journal_model->get($id) : NULL;
		if ($id) {
			if (! $row) show_404();
			$this->assert_store($row['store_id']);
			if ($row['ref_type']) {
				$this->session->set_flashdata('error', 'Jurnal otomatis (penjualan/pembelian) tidak bisa diedit.');
				redirect('journals');
			}
		} else {
			$this->require_store();
		}

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('trx_date', 'Tanggal', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
			$this->form_validation->set_rules('type', 'Jenis', 'required|in_list[in,out]');
			$this->form_validation->set_rules('category', 'Kategori', 'required|trim|max_length[50]');
			$this->form_validation->set_rules('amount', 'Nominal', 'required|numeric|greater_than[0]');
			$this->form_validation->set_rules('description', 'Keterangan', 'trim|max_length[255]');
			if ($this->form_validation->run()) {
				$cat = $this->input->post('category', TRUE);
				if (in_array($cat, array('Penjualan', 'Pembelian Stok', 'Pembatalan Penjualan'), TRUE)) {
					$cat = 'Lain-lain'; // kategori sistem tidak boleh diinput manual
				}
				$data = array(
					'trx_date'    => $this->input->post('trx_date'),
					'type'        => $this->input->post('type'),
					'category'    => $cat,
					'amount'      => $this->input->post('amount'),
					'description' => $this->input->post('description', TRUE),
				);
				if ($id) {
					$this->Journal_model->update($id, $data);
				} else {
					$data['store_id'] = $this->store_id;
					$data['user_id']  = $this->user['id'];
					$this->Journal_model->insert($data);
				}
				$this->session->set_flashdata('success', 'Catatan kas disimpan.');
				redirect('journals');
			}
		}
		$this->render('journals/form', array(
			'title' => $id ? 'Edit Catatan Kas' : 'Catat Pemasukan / Pengeluaran',
			'row'   => $row,
			'type'  => $row ? $row['type'] : ($this->input->get('type') === 'in' ? 'in' : 'out'),
		));
	}

	public function delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$row = $this->Journal_model->get($id);
		if (! $row) show_404();
		$this->assert_store($row['store_id']);
		if ($row['ref_type']) {
			$this->session->set_flashdata('error', 'Jurnal otomatis tidak bisa dihapus. Batalkan transaksinya.');
		} else {
			$this->Journal_model->delete($id);
			$this->session->set_flashdata('success', 'Catatan kas dihapus.');
		}
		redirect('journals');
	}
}
