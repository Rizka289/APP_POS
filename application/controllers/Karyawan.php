<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Karyawan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model('Hr_model');
		if ( ! $this->Hr_model->is_ready()) {
			show_error('Fitur karyawan & sewa belum aktif. Jalankan database/update_gaji_sewa.sql di phpMyAdmin terlebih dahulu.', 500, 'Perlu update database');
		}
	}

	public function index()
	{
		$this->render('karyawan/index', array(
			'title' => 'Data Karyawan',
			'rows'  => $this->Hr_model->employees($this->store_id),
		));
	}

	private function input_employee()
	{
		return array(
			'name'         => $this->input->post('name', TRUE),
			'phone'        => (string) $this->input->post('phone', TRUE),
			'daily_wage'   => (float) $this->input->post('daily_wage'),
			'pay_day'      => (string) $this->input->post('pay_day'),
			'contract_end' => (string) $this->input->post('contract_end'),
			'note'         => (string) $this->input->post('note', TRUE),
		);
	}

	private function rules($with_start = TRUE)
	{
		$this->form_validation->set_rules('name', 'Nama', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('daily_wage', 'Upah harian', 'required|numeric|greater_than_equal_to[0]');
		$this->form_validation->set_rules('pay_day', 'Tanggal gajian', 'integer|greater_than[0]|less_than[32]');
		if ($with_start) $this->form_validation->set_rules('start_date', 'Tanggal mulai kerja', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
	}

	public function form($id = NULL)
	{
		$row = $id ? $this->Hr_model->employee($id) : NULL;
		if ($id && ! $row) show_404();
		if ($row) $this->assert_store($row['store_id']); else $this->require_store();

		if ($this->input->method() === 'post') {
			$this->rules();
			if ($this->form_validation->run()) {
				$data = $this->input_employee();
				$data['start_date'] = $this->input->post('start_date');
				$dup = $this->Hr_model->same_name_elsewhere($data['name'], $row ? $row['store_id'] : $this->store_id, $id);
				if ($dup && ! $this->input->post('confirm_dup')) {
					$this->session->set_flashdata('warning', $data['name'] . ' sudah terdaftar aktif di ' . $dup['store_name']
						. '. Kalau memang orang yang berbeda / bekerja di 2 lapak, centang "Tetap simpan" lalu simpan lagi.');
					redirect(current_url());
				}
				if ( ! $row) { $data['store_id'] = $this->store_id; $data['is_active'] = 1; }
				$this->Hr_model->save_employee($data, $id);
				$this->session->set_flashdata('success', 'Data karyawan disimpan.');
				redirect('karyawan');
			}
		}
		$this->render('karyawan/form', array(
			'title' => $id ? 'Edit Karyawan' : 'Tambah Karyawan',
			'row'   => $row,
			'store_name' => $this->Store_model->name($row ? $row['store_id'] : $this->store_id),
		));
	}

	/** Ganti karyawan (sebelum kontrak habis) atau berhentikan tanpa pengganti */
	public function ganti($id)
	{
		$old = $this->Hr_model->employee($id);
		if ( ! $old || ! $old['is_active']) show_404();
		$this->assert_store($old['store_id']);

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('last_day', 'Hari terakhir kerja', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
			$this->form_validation->set_rules('reason', 'Alasan', 'required|trim|max_length[255]');
			$mode = $this->input->post('mode') === 'stop' ? 'stop' : 'replace';
			if ($mode === 'replace') $this->rules(FALSE);
			if ($this->form_validation->run()) {
				$last = $this->input->post('last_day');
				$reason = $this->input->post('reason', TRUE);
				if ($last < $old['start_date']) {
					$this->session->set_flashdata('error', 'Hari terakhir kerja tidak boleh sebelum tanggal mulai kerja.');
					redirect(current_url());
				}
				if ($mode === 'stop') {
					$this->Hr_model->stop_employee($old['id'], $last, $reason);
					$this->session->set_flashdata('success', $old['name'] . ' diberhentikan per ' . tgl($last) . '. Lunasi sisa gajinya di menu Gaji Karyawan.');
				} else {
					$res = $this->Hr_model->replace_employee($old['id'], $last, $reason, $this->input_employee());
					$this->session->set_flashdata($res[0] ? 'success' : 'error', $res[1]);
					if ( ! $res[0]) redirect(current_url());
				}
				redirect('gaji');
			}
		}
		$this->render('karyawan/ganti', array('title' => 'Ganti / Berhentikan Karyawan', 'old' => $old,
			'unpaid' => array_values(array_filter($this->Hr_model->unpaid($old['store_id']), function ($u) use ($old) { return $u['id'] == $old['id']; }))));
	}
}
