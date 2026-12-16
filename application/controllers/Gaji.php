<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gaji extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('superadmin', 'admin'));
		$this->load->model('Hr_model');
		if ( ! $this->Hr_model->is_ready()) {
			show_error('Fitur gaji belum aktif. Jalankan database/update_gaji_sewa.sql di phpMyAdmin terlebih dahulu.', 500, 'Perlu update database');
		}
	}

	public function index()
	{
		list($from, $to) = $this->date_range();
		$hist = $this->Hr_model->payrolls($this->store_id, $from, $to);
		$this->render('gaji/index', array(
			'title'  => 'Gaji Karyawan',
			'unpaid' => $this->Hr_model->unpaid($this->store_id, date('Y-m-d', strtotime('-1 day'))),
			'hist'   => $hist, 'total' => array_sum(array_column($hist, 'total')),
			'from'   => $from, 'to' => $to,
		));
	}

	public function bayar($employee_id)
	{
		$emp = $this->Hr_model->employee($employee_id);
		if ( ! $emp) show_404();
		$this->assert_store($emp['store_id']);

		if ($this->input->method() === 'post') {
			$re = '/^\d{4}-\d{2}-\d{2}$/';
			$this->form_validation->set_rules('period_from', 'Mulai', 'required|regex_match[' . $re . ']');
			$this->form_validation->set_rules('period_to', 'Sampai', 'required|regex_match[' . $re . ']');
			$this->form_validation->set_rules('paid_date', 'Tanggal bayar', 'required|regex_match[' . $re . ']');
			$this->form_validation->set_rules('days', 'Hari kerja', 'required|numeric|greater_than_equal_to[0]');
			$this->form_validation->set_rules('daily_wage', 'Upah harian', 'required|numeric|greater_than_equal_to[0]');
			foreach (array('overtime' => 'Lembur', 'bonus' => 'Bonus', 'deduction' => 'Potongan') as $k => $l) {
				$this->form_validation->set_rules($k, $l, 'numeric');
			}
			if ($this->form_validation->run()) {
				$res = $this->Hr_model->pay_salary($emp, array(
					'period_from' => $this->input->post('period_from'), 'period_to' => $this->input->post('period_to'),
					'days' => $this->input->post('days'), 'daily_wage' => $this->input->post('daily_wage'),
					'overtime' => $this->input->post('overtime'), 'bonus' => $this->input->post('bonus'),
					'deduction' => $this->input->post('deduction'), 'paid_date' => $this->input->post('paid_date'),
					'payment_method' => array_key_exists($this->input->post('payment_method'), payment_methods()) ? $this->input->post('payment_method') : 'cash',
					'note' => trim((string) $this->input->post('note', TRUE)),
					'advance' => (bool) $this->input->post('advance'),
				), $this->user['id']);
				$this->session->set_flashdata($res[0] ? 'success' : 'error', $res[1]);
				redirect($res[0] ? 'gaji' : current_url());
			}
		}

		// usulan periode: dari setelah gaji terakhir s/d kemarin (atau tanggal berhenti)
		$last = $this->Hr_model->last_paid_to($emp['id']);
		$from = $last ? date('Y-m-d', strtotime($last . ' +1 day')) : $emp['start_date'];
		$to   = $emp['stop_date'] ?: date('Y-m-d', strtotime('-1 day'));
		if ($to < $from) $to = $from;
		$this->render('gaji/bayar', array(
			'title' => 'Bayar Gaji ' . $emp['name'], 'emp' => $emp,
			'from' => $from, 'to' => $to, 'last' => $last,
			'store_name' => $this->Store_model->name($emp['store_id']),
		));
	}

	public function hapus($id)
	{
		if ($this->input->method() !== 'post') show_404();
		$p = $this->Hr_model->payroll($id);
		if ( ! $p) show_404();
		$this->assert_store($p['store_id']);
		$res = $this->Hr_model->delete_payroll($id);
		$this->session->set_flashdata($res[0] ? 'success' : 'error', $res[1]);
		redirect('gaji');
	}
}
