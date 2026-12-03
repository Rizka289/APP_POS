<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Categories extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model('Category_model');
	}

	public function index()
	{
		$edit = NULL;
		if ($this->input->get('edit')) {
			$edit = $this->Category_model->get($this->input->get('edit'));
			if ($edit) $this->assert_store($edit['store_id']);
		}
		$this->render('categories/index', array(
			'title'      => 'Kategori Produk',
			'categories' => $this->Category_model->list_by_store($this->store_id),
			'edit'       => $edit,
		));
	}

	public function save()
	{
		$this->form_validation->set_rules('name', 'Nama Kategori', 'required|trim|max_length[100]');
		if ( ! $this->form_validation->run()) {
			$this->session->set_flashdata('error', strip_tags(validation_errors()));
			redirect('categories');
		}
		$id = (int) $this->input->post('id');
		if ($id) {
			$row = $this->Category_model->get($id);
			if ( ! $row) show_404();
			$this->assert_store($row['store_id']);
			$this->Category_model->save(array('name' => $this->input->post('name', TRUE)), $id);
		} else {
			$sid = $this->require_store();
			$this->Category_model->save(array('store_id' => $sid, 'name' => $this->input->post('name', TRUE)));
		}
		$this->session->set_flashdata('success', 'Kategori disimpan.');
		redirect('categories');
	}

	public function delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$row = $this->Category_model->get($id);
		if ( ! $row) show_404();
		$this->assert_store($row['store_id']);
		$this->Category_model->delete($id);
		$this->session->set_flashdata('success', 'Kategori dihapus.');
		redirect('categories');
	}
}
