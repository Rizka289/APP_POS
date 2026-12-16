<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Manajemen toko / cabang (khusus super admin) */
class Stores extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('superadmin');
	}

	public function index()
	{
		$this->load->model('Shared_model');
		$gmap = array_column($this->Shared_model->groups(), 'name', 'id');
		$this->render('stores/index', array('title' => 'Data Toko', 'stores' => $this->Store_model->all(), 'gmap' => $gmap));
	}

	public function form($id = NULL)
	{
		$store = $id ? $this->Store_model->get($id) : NULL;
		if ($id && ! $store) show_404();

		if ($this->input->method() === 'post') {
			$unique = $store && $store['code'] === $this->input->post('code') ? '' : '|is_unique[stores.code]';
			$this->form_validation->set_rules('code', 'Kode Toko', 'required|trim|alpha_dash|max_length[20]' . $unique);
			$this->form_validation->set_rules('name', 'Nama Toko', 'required|trim|max_length[100]');
			if ($this->form_validation->run()) {
				$data = array(
					'code'           => strtoupper($this->input->post('code', TRUE)),
					'name'           => $this->input->post('name', TRUE),
					'address'        => $this->input->post('address', TRUE),
					'phone'          => $this->input->post('phone', TRUE),
					'receipt_footer' => $this->input->post('receipt_footer', TRUE),
					'is_active'      => $this->input->post('is_active') ? 1 : 0,
				);
				$this->load->model('Shared_model');
				if ($this->Shared_model->is_ready()) {
					// kelompok usaha untuk bahan gabungan (boleh buat kelompok baru langsung)
					$gid = (int) $this->input->post('material_group_id');
					$new = trim((string) $this->input->post('new_group', TRUE));
					if ($new !== '') $gid = $this->Shared_model->find_or_create_group($new);
					if ($gid && ! $this->Shared_model->group($gid)) $gid = 0;
					$data['material_group_id']   = $gid ?: NULL;
					$data['ikut_bahan_gabungan'] = $gid ? 1 : 0;
				}
				if ($this->db->field_exists('pakai_antrian', 'stores')) {
					$data['pakai_antrian'] = $this->input->post('pakai_antrian') ? 1 : 0;
				}
				$this->Store_model->save($data, $id);
				$this->session->set_flashdata('success', 'Data toko disimpan.');
				redirect('stores');
			}
		}
		$this->load->model('Shared_model');
		$this->render('stores/form', array('title' => $id ? 'Edit Toko' : 'Tambah Toko', 'store' => $store,
			'groups' => $this->Shared_model->groups(), 'groups_ready' => $this->Shared_model->is_ready()));
	}

	public function delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		if ( ! $this->Store_model->can_delete($id)) {
			$this->session->set_flashdata('error', 'Toko sudah memiliki user/transaksi. Nonaktifkan saja.');
		} else {
			$this->Store_model->delete($id);
			$this->session->set_flashdata('success', 'Toko dihapus.');
		}
		redirect('stores');
	}
}
