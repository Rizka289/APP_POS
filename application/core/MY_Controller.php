<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base controller untuk semua halaman yang wajib login.
 *
 * Aturan akses data per toko:
 *  - admin & kasir  : selalu terkunci pada store_id miliknya.
 *  - superadmin     : bisa melihat SEMUA toko (scope = 0) atau memilih satu toko
 *                     lewat pemilih toko di topbar (scope = id toko).
 */
class MY_Controller extends CI_Controller
{
	protected $user;
	/** @var int 0 = semua toko (khusus superadmin) */
	protected $store_id = 0;
	protected $data = array();

	public function __construct()
	{
		parent::__construct();

		$this->user = $this->session->userdata('auth');
		if (empty($this->user)) {
			if ($this->input->is_ajax_request()) {
				$this->json(array('ok' => FALSE, 'message' => 'Sesi habis, silakan login ulang.'), 401);
				$this->output->_display();
				exit;
			}
			redirect('login');
		}

		if ($this->user['role'] === 'superadmin') {
			$this->store_id = (int) $this->session->userdata('scope_store');
		} else {
			$this->store_id = (int) $this->user['store_id'];
		}

		$this->load->model('Store_model');
		$this->data['stores_all']   = $this->user['role'] === 'superadmin' ? $this->Store_model->all(TRUE) : array();
		$this->data['scope_store']  = $this->store_id;
		$this->data['scope_name']   = $this->store_id ? $this->Store_model->name($this->store_id) : 'Semua Toko';
	}

	/** Batasi akses berdasarkan role */
	protected function require_role($roles)
	{
		if ( ! in_array($this->user['role'], (array) $roles, TRUE)) {
			show_error('Anda tidak memiliki akses ke halaman ini.', 403, 'Akses Ditolak');
		}
	}

	/**
	 * Untuk aksi yang butuh toko spesifik (kasir, input produk, pembelian, dll).
	 * Superadmin yang masih di mode "Semua Toko" diminta memilih toko dahulu.
	 */
	protected function require_store()
	{
		if ($this->store_id <= 0) {
			$this->session->set_flashdata('warning', 'Pilih toko terlebih dahulu pada menu pemilih toko di atas.');
			redirect('dashboard');
		}
		return $this->store_id;
	}

	/** Pastikan sebuah record boleh diakses oleh user ini */
	protected function assert_store($row_store_id)
	{
		if ($this->user['role'] === 'superadmin') return TRUE;
		if ((int) $row_store_id !== (int) $this->user['store_id']) {
			show_error('Data ini bukan milik toko Anda.', 403, 'Akses Ditolak');
		}
		return TRUE;
	}

	protected function render($view, $data = array())
	{
		$data = array_merge($this->data, $data);
		$data['user'] = $this->user;
		$this->load->view('layouts/header', $data);
		$this->load->view($view, $data);
		$this->load->view('layouts/footer', $data);
	}

	protected function json($data, $status = 200)
	{
		$this->output
			->set_status_header($status)
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode($data));
	}

	/** Ambil filter tanggal dari query string, default bulan berjalan */
	protected function date_range()
	{
		$from = $this->input->get('from') ?: date('Y-m-01');
		$to   = $this->input->get('to') ?: date('Y-m-d');
		if ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
		if ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');
		return array($from, $to);
	}
}
