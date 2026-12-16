<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Belanja bahan gabungan per kelompok usaha (dibagi ke toko sesuai % omzet) - khusus super admin */
class Bahan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('superadmin');
		$this->load->model('Shared_model');
		if ( ! $this->Shared_model->is_ready()) {
			show_error('Fitur Bahan Gabungan per kelompok usaha belum aktif. Jalankan database/update_kelompok_usaha.sql '
				. 'di phpMyAdmin terlebih dahulu (setelah update_bahan_gabungan.sql).', 500, 'Perlu update database');
		}
	}

	public function index()
	{
		list($from, $to) = $this->date_range();
		$groups = $this->Shared_model->groups();
		$gid = (int) $this->input->get('group');
		if ($gid && ! $this->Shared_model->group($gid)) $gid = 0;
		$this->render('bahan/index', array(
			'title'   => 'Bahan Gabungan',
			'from'    => $from, 'to' => $to, 'gid' => $gid,
			'groups'  => $groups,
			'items'   => $this->Shared_model->list_items($from, $to, $gid),
			'alloc'   => $this->Shared_model->allocate($from, $to, $gid),
			'members' => $this->Shared_model->member_stores($gid),
		));
	}

	public function form($id = NULL)
	{
		$row = $id ? $this->Shared_model->get($id) : NULL;
		if ($id && ! $row) show_404();
		$groups = $this->Shared_model->groups();
		if (empty($groups)) {
			$this->session->set_flashdata('warning', 'Buat kelompok usaha dulu (mis. Takoyaki, Penyetan).');
			redirect('bahan');
		}

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('trx_date', 'Tanggal', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
			$this->form_validation->set_rules('group_id', 'Kelompok usaha', 'required|integer');
			$this->form_validation->set_rules('name', 'Nama Bahan', 'required|trim|max_length[150]');
			$this->form_validation->set_rules('qty', 'Qty', 'numeric');
			$this->form_validation->set_rules('unit_price', 'Harga Satuan', 'numeric');
			$this->form_validation->set_rules('amount', 'Total', 'numeric');
			if ($this->form_validation->run()) {
				$gid = (int) $this->input->post('group_id');
				if ( ! $this->Shared_model->group($gid)) {
					$this->session->set_flashdata('error', 'Pilih kelompok usaha.');
					redirect(current_url());
				}
				$qty   = $this->input->post('qty') !== '' ? (float) $this->input->post('qty') : NULL;
				$price = $this->input->post('unit_price') !== '' ? (float) $this->input->post('unit_price') : NULL;
				$amount = (float) $this->input->post('amount');
				if ($qty !== NULL && $price !== NULL && $qty > 0 && $price > 0) $amount = $qty * $price;
				if ($amount <= 0) {
					$this->session->set_flashdata('error', 'Isi Qty & Harga Satuan, atau isi Total langsung.');
					redirect(current_url());
				}
				$data = array(
					'trx_date'   => $this->input->post('trx_date'),
					'group_id'   => $gid,
					'name'       => $this->input->post('name', TRUE),
					'qty'        => $qty,
					'unit_price' => $price,
					'amount'     => $amount,
					'note'       => $this->input->post('note', TRUE),
				);
				if ( ! $id) $data['user_id'] = $this->user['id'];
				$this->Shared_model->save($data, $id);
				$this->session->set_flashdata('success', 'Belanja bahan disimpan.');
				if ($this->input->post('again')) redirect('bahan/form?group=' . $gid);
				$m = substr($data['trx_date'], 0, 7);
				redirect('bahan?group=' . $gid . '&from=' . $m . '-01&to=' . date('Y-m-t', strtotime($m . '-01')));
			}
		}
		$this->render('bahan/form', array(
			'title'  => $id ? 'Edit Belanja Bahan' : 'Catat Belanja Bahan Gabungan',
			'row'    => $row,
			'groups' => $groups,
			'gid'    => $row ? (int) $row['group_id'] : ((int) $this->input->get('group') ?: (count($groups) === 1 ? (int) $groups[0]['id'] : 0)),
		));
	}

	public function delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$this->Shared_model->delete($id);
		$this->session->set_flashdata('success', 'Data bahan dihapus.');
		redirect($this->input->server('HTTP_REFERER') ?: 'bahan');
	}

	// ---------- kelompok usaha ----------

	public function group_save()
	{
		if ($this->input->method() !== 'post') show_404();
		$id = (int) $this->input->post('id');
		$name = (string) $this->input->post('name', TRUE);
		if ($id) {
			$res = $this->Shared_model->rename_group($id, $name);
		} else {
			$new = $this->Shared_model->find_or_create_group($name);
			$res = $new ? array(TRUE, 'Kelompok "' . trim($name) . '" siap. Masukkan tokonya lewat Data Toko → Edit.') : array(FALSE, 'Nama kelompok wajib diisi.');
		}
		$this->session->set_flashdata($res[0] ? 'success' : 'error', $res[1]);
		redirect('bahan');
	}

	public function group_delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$res = $this->Shared_model->delete_group($id);
		$this->session->set_flashdata($res[0] ? 'success' : 'error', $res[1]);
		redirect('bahan');
	}
}
