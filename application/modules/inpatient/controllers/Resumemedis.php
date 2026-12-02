<?php
	defined('BASEPATH') OR exit('No direct script access allowed');
	class Resumemedis extends CI_Controller {

		public function __construct(){
            parent:: __construct();
            $this->load->model("Modelresumemedis","md");
        }

        public function index(){
			$data = $this->loadcombobox();
			$data['view'] = $this->input->get('view');

			switch ($data['view']) {

				case 'indikatormutu':
					$this->template->load(
						"template/dashboard-light-aside",
						"v_resumemedismutu",
						$data
					);
					break;

				case 'rawdata':
					$this->template->load(
						"template/dashboard-light-aside",
						"v_resumemedisrawdata",
						$data
					);
					break;

				default:
					$this->template->load(
						"template/dashboard-light-aside",
						"v_resumemedissummary",
						$data
					);
					break;
			}
		}

        public function loadcombobox(){
			$resultperiode = $this->md->periode();

			$periode="";
            foreach($resultperiode as $a ){
                $periode.="<option value='".$a->PERIODE."'>".$a->PERIODE."</option>";
            }

			$data['periode'] = $periode;
            return $data;
		}

        public function resumemedis(){
			$periode = trim((string) $this->input->post("selectperiode", TRUE));
			$result  = array();

			if (preg_match('/^\d{4}$/D', $periode)) {
				$nextYear = (string) ((int) $periode + 1);
				$result = $this->md->resumemedis(array(
					'startDate'         => $periode . '-01-01',
					'endDateExclusive' => $nextYear . '-01-01'
				));
			}

			if(!empty($result)){
                $json["responCode"]="00";
                $json["responHead"]="success";
                $json["responDesc"]="Data Di Temukan";
				$json['responResult']=$result;
            }else{
                $json["responCode"]="01";
                $json["responHead"]="info";
                $json["responDesc"]="Data Tidak Di Temukan";
            }

            echo json_encode($json);
        }

		public function rawresumemedis(){
			$startdate = trim((string) $this->input->post("startDate", TRUE));
			$enddate   = trim((string) $this->input->post("endDate", TRUE));
			$result    = array();

			$start = DateTime::createFromFormat('!Y-m-d', $startdate);
			$end   = DateTime::createFromFormat('!Y-m-d', $enddate);
			if (
				$start !== FALSE && $end !== FALSE &&
				$start->format('Y-m-d') === $startdate &&
				$end->format('Y-m-d') === $enddate &&
				$start <= $end
			) {
				$result = $this->md->resumemedis(array(
					'startDate'         => $startdate,
					'endDateExclusive' => $end->modify('+1 day')->format('Y-m-d')
				));
			}

			if(!empty($result)){
                $json["responCode"]="00";
                $json["responHead"]="success";
                $json["responDesc"]="Data Di Temukan";
				$json['responResult']=$result;
            }else{
                $json["responCode"]="01";
                $json["responHead"]="info";
                $json["responDesc"]="Data Tidak Di Temukan";
            }

            echo json_encode($json);
        }

	}
?>
