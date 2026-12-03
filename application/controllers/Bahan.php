<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Belanja bahan gabungan (dibagi ke lapak sesuai % omzet) - khusus super admin */
class Bahan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('superadmin');
		$this->load->model('Shared_model');
		if ( ! $this->Shared_model->is_ready()) {
			show_error('Fitur Bahan Gabungan belum aktif. Jalankan file database/update_bahan_gabungan.sql '
				. 'di phpMyAdmin (database pos_ci3) terlebih dahulu.', 500, 'Perlu update database');
		}
	}

	public function index()
	{
		list($from, $to) = $this->date_range();
		$items = $this->Shared_model->list_items($from, $to);
		$this->render('bahan/index', array(
			'title'   => 'Bahan Gabungan',
			'from'    => $from, 'to' => $to,
			'items'   => $items,
			'alloc'   => $this->Shared_model->allocate($from, $to),
			'members' => $this->Shared_model->member_stores(),
		));
	}

	public function form($id = NULL)
	{
		$row = $id ? $this->Shared_model->get($id) : NULL;
		if ($id && ! $row) show_404();

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('trx_date', 'Tanggal', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
			$this->form_validation->set_rules('name', 'Nama Bahan', 'required|trim|max_length[150]');
			$this->form_validation->set_rules('qty', 'Qty', 'numeric');
			$this->form_validation->set_rules('unit_price', 'Harga Satuan', 'numeric');
			$this->form_validation->set_rules('amount', 'Total', 'numeric');
			if ($this->form_validation->run()) {
				$qty   = $this->input->post('qty') !== '' ? (float) $this->input->post('qty') : NULL;
				$price = $this->input->post('unit_price') !== '' ? (float) $this->input->post('unit_price') : NULL;
				$amount = (float) $this->input->post('amount');
				// qty x harga diisi -> total dihitung otomatis (sama seperti Excel)
				if ($qty !== NULL && $price !== NULL && $qty > 0 && $price > 0) $amount = $qty * $price;

				if ($amount <= 0) {
					$this->session->set_flashdata('error', 'Isi Qty & Harga Satuan, atau isi Total langsung.');
					redirect(current_url());
				}
				$data = array(
					'trx_date'   => $this->input->post('trx_date'),
					'name'       => $this->input->post('name', TRUE),
					'qty'        => $qty,
					'unit_price' => $price,
					'amount'     => $amount,
					'note'       => $this->input->post('note', TRUE),
				);
				if ( ! $id) $data['user_id'] = $this->user['id'];
				$this->Shared_model->save($data, $id);
				$this->session->set_flashdata('success', 'Belanja bahan disimpan.');
				if ($this->input->post('again')) redirect('bahan/form');
				$m = substr($data['trx_date'], 0, 7);
				redirect('bahan?from=' . $m . '-01&to=' . date('Y-m-t', strtotime($m . '-01')));
			}
		}
		$this->render('bahan/form', array(
			'title' => $id ? 'Edit Belanja Bahan' : 'Catat Belanja Bahan Gabungan',
			'row'   => $row,
		));
	}

	public function delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$this->Shared_model->delete($id);
		$this->session->set_flashdata('success', 'Data bahan dihapus.');
		redirect($this->input->server('HTTP_REFERER') ?: 'bahan');
	}
}
