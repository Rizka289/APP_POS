<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('User_model');
	}

	public function login()
	{
		if ($this->session->userdata('auth')) redirect('dashboard');

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('username', 'Username', 'required|trim');
			$this->form_validation->set_rules('password', 'Password', 'required');

			if ($this->form_validation->run()) {
				$u = $this->User_model->by_username($this->input->post('username', TRUE));
				$ok = $u && password_verify($this->input->post('password'), $u['password']);

				if ( ! $ok) {
					$this->session->set_flashdata('error', 'Username atau password salah.');
				} elseif ( ! $u['is_active']) {
					$this->session->set_flashdata('error', 'Akun Anda dinonaktifkan.');
				} elseif ($u['role'] !== 'superadmin' && ! $u['store_active']) {
					$this->session->set_flashdata('error', 'Toko Anda sedang dinonaktifkan.');
				} else {
					$this->session->sess_regenerate(TRUE);
					$this->session->set_userdata('auth', array(
						'id'         => (int) $u['id'],
						'name'       => $u['name'],
						'username'   => $u['username'],
						'role'       => $u['role'],
						'store_id'   => $u['store_id'] ? (int) $u['store_id'] : NULL,
						'store_name' => $u['store_name'] ?: 'Semua Toko',
					));
					$this->session->set_userdata('scope_store', 0);
					$this->User_model->touch_login($u['id']);
					redirect($u['role'] === 'kasir' ? 'pos' : 'dashboard');
				}
				redirect('login');
			}
		}
		$this->load->view('auth/login');
	}

	public function logout()
	{
		$this->session->sess_destroy();
		redirect('login');
	}
}
