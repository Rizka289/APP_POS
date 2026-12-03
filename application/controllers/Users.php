<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Manajemen user.
 *  - superadmin : kelola semua user di semua toko (termasuk superadmin lain)
 *  - admin      : hanya kelola admin/kasir di tokonya sendiri
 */
class Users extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model('User_model');
	}

	public function index()
	{
		$this->render('users/index', array(
			'title' => 'Data User',
			'users' => $this->User_model->list_users($this->store_id),
		));
	}

	private function allowed_roles()
	{
		return $this->user['role'] === 'superadmin' ? array('superadmin', 'admin', 'kasir') : array('admin', 'kasir');
	}

	public function form($id = NULL)
	{
		$row = $id ? $this->User_model->get($id) : NULL;
		if ($id && ! $row) show_404();
		if ($row) {
			if ($this->user['role'] !== 'superadmin' && $row['role'] === 'superadmin') show_error('Akses ditolak', 403);
			if ($row['store_id']) $this->assert_store($row['store_id']);
		}

		if ($this->input->method() === 'post') {
			$roles = $this->allowed_roles();
			$this->form_validation->set_rules('name', 'Nama', 'required|trim|max_length[100]');
			$this->form_validation->set_rules('username', 'Username', 'required|trim|alpha_dash|min_length[3]|max_length[50]');
			$this->form_validation->set_rules('role', 'Role', 'required|in_list[' . implode(',', $roles) . ']');
			$this->form_validation->set_rules('password', 'Password', ($id ? '' : 'required|') . 'min_length[6]');

			$role = $this->input->post('role');
			if ($this->user['role'] === 'superadmin') {
				$store_id = $role === 'superadmin' ? NULL : (int) $this->input->post('store_id');
			} else {
				$store_id = (int) $this->user['store_id'];
			}

			if ($this->form_validation->run()) {
				$username = $this->input->post('username', TRUE);
				if ($this->User_model->username_taken($username, $id)) {
					$this->session->set_flashdata('error', 'Username sudah dipakai.');
				} elseif ($role !== 'superadmin' && ! $this->Store_model->get($store_id)) {
					$this->session->set_flashdata('error', 'Pilih toko untuk user ini.');
				} elseif ($id && (int) $id === $this->user['id'] && ! $this->input->post('is_active')) {
					$this->session->set_flashdata('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
				} else {
					$this->User_model->save(array(
						'name'      => $this->input->post('name', TRUE),
						'username'  => $username,
						'password'  => $this->input->post('password'),
						'role'      => $role,
						'store_id'  => $store_id,
						'is_active' => $this->input->post('is_active') ? 1 : 0,
					), $id);
					$this->session->set_flashdata('success', 'User disimpan.');
					redirect('users');
				}
				redirect(current_url());
			}
		}

		$this->render('users/form', array(
			'title'  => $id ? 'Edit User' : 'Tambah User',
			'row'    => $row,
			'roles'  => $this->allowed_roles(),
			'stores' => $this->Store_model->all(),
		));
	}

	public function delete($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$row = $this->User_model->get($id);
		if ( ! $row) show_404();
		if ($row['store_id']) $this->assert_store($row['store_id']);
		if ($this->user['role'] !== 'superadmin' && $row['role'] === 'superadmin') show_error('Akses ditolak', 403);

		if ((int) $id === $this->user['id']) {
			$this->session->set_flashdata('error', 'Tidak bisa menghapus akun sendiri.');
		} elseif ($this->User_model->has_transactions($id)) {
			$this->session->set_flashdata('error', 'User sudah memiliki transaksi, nonaktifkan saja.');
		} else {
			$this->User_model->delete($id);
			$this->session->set_flashdata('success', 'User dihapus.');
		}
		redirect('users');
	}
}
