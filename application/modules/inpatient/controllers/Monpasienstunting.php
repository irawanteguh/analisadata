<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Monpasienstunting extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Modelmonpasienstunting', 'md');
    }

    public function index()
    {
        $rows = $this->md->get_pasien();
        $data['pasien'] = $rows;
        $data['pasien_json'] = json_encode($rows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $this->template->load('template/dashboard-light-aside', 'v_monpasienstunting', $data);
    }
}
