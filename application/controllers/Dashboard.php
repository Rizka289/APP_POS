<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
	public function index()
	{
		$this->load->model(array('Report_model', 'Product_model', 'Journal_model', 'Sale_model', 'Hr_model'));
		$today = date('Y-m-d');
		$month = date('Y-m-01');
		$sid   = $this->store_id;

		$data = array(
			'title'      => 'Dashboard',
			'today'      => $this->Report_model->summary($sid, $today, $today),
			'month'      => $this->Report_model->summary($sid, $month, $today),
			'pl_month'   => $this->Report_model->profit_loss($sid, $month, $today),
			'cash'       => $this->Report_model->cash_balance($sid),
			'low_stock'  => $this->Product_model->low_stock($sid, 8),
			'top'        => $this->Report_model->top_products($sid, $month, $today, 5),
			'chart'      => $this->Report_model->daily($sid, date('Y-m-d', strtotime('-13 days')), $today),
			'recent'     => array_slice($this->Sale_model->list_sales($sid, $today, $today), 0, 8),
			'reminders'  => is_role(array('superadmin', 'admin')) ? $this->Hr_model->reminders($sid) : array(),
			'per_store'  => ($this->user['role'] === 'superadmin' && ! $sid)
			                ? $this->Report_model->per_store($month, $today) : array(),
		);
		$this->render('dashboard/index', $data);
	}

	/** Super admin memilih toko yang ingin dilihat (0 = semua toko) */
	public function switch_store()
	{
		$this->require_role('superadmin');
		$id = (int) $this->input->post('store_id');
		if ($id && ! $this->Store_model->get($id)) $id = 0;
		$this->session->set_userdata('scope_store', $id);
		$back = $this->input->post('back');
		// hanya izinkan redirect internal
		if ($back && strpos($back, base_url()) === 0) redirect($back);
		redirect('dashboard');
	}
}
