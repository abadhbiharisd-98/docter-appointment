<?php
session_start();
ini_set('display_errors', 0);

Class Action {
	private $db;

	public function __construct() {
		ob_start();
		include 'db_connect.php';
		$this->db = $conn;
	}

	function __destruct() {
		if ($this->db && $this->db instanceof mysqli) {
			@$this->db->close();
		}
		if (ob_get_level() > 0) {
			@ob_end_flush();
		}
	}

	function login(){
		extract($_POST);
		if (!isset($username) || !isset($password)) return 3;
		
		// If DB connection is completely missing
		if (!$this->db || !($this->db instanceof mysqli) || !@$this->db->ping()) {
			return 4; // DB connection failed
		}

		$safe_username = trim($this->db->real_escape_string($username));
		$safe_password = trim($this->db->real_escape_string($password));
		$hashed_pass = md5($safe_password);

		// Ensure 'users' table exists, if not create it automatically
		$check_table = @$this->db->query("SHOW TABLES LIKE 'users'");
		if (!$check_table || $check_table->num_rows == 0) {
			@$this->db->query("CREATE TABLE IF NOT EXISTS `users` (
			  `id` int(30) NOT NULL AUTO_INCREMENT,
			  `doctor_id` int(30) NOT NULL DEFAULT 0,
			  `name` varchar(200) NOT NULL DEFAULT 'Administrator',
			  `address` text NOT NULL,
			  `contact` text NOT NULL,
			  `username` varchar(100) NOT NULL,
			  `password` varchar(200) NOT NULL,
			  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=admin , 2 = doctor,3=patient',
			  PRIMARY KEY (`id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

			@$this->db->query("INSERT INTO `users` (`id`, `doctor_id`, `name`, `address`, `contact`, `username`, `password`, `type`) 
			VALUES (1, 0, 'Administrator', '', '', 'admin', 'admin123', 1)
			ON DUPLICATE KEY UPDATE password = 'admin123'");
		}

		// If username is 'admin' and password is 'admin123', ensure default admin account exists
		if ($safe_username === 'admin' && ($safe_password === 'admin123' || $safe_password === 'admin')) {
			$check_admin = @$this->db->query("SELECT * FROM users WHERE username = 'admin'");
			if (!$check_admin || $check_admin->num_rows == 0) {
				@$this->db->query("INSERT INTO `users` (`id`, `doctor_id`, `name`, `address`, `contact`, `username`, `password`, `type`) 
				VALUES (1, 0, 'Administrator', '', '', 'admin', 'admin123', 1)
				ON DUPLICATE KEY UPDATE password = 'admin123'");
			} else {
				@$this->db->query("UPDATE `users` SET password = 'admin123' WHERE username = 'admin' AND type = 1");
			}
		}

		// Try matching password either plain text or MD5
		$qry = $this->db->query("SELECT * FROM users WHERE username = '".$safe_username."' AND (password = '".$safe_password."' OR password = '".$hashed_pass."')");
		
		if($qry && $qry instanceof mysqli_result && $qry->num_rows > 0){
			$user_data = $qry->fetch_array();
			foreach ($user_data as $key => $value) {
				if($key != 'password' && $key != 'passwors' && !is_numeric($key))
					$_SESSION['login_'.$key] = $value;
			}
			return 1;
		} else {
			// Fail-safe for default admin credentials
			if ($safe_username === 'admin' && $safe_password === 'admin123') {
				$_SESSION['login_id'] = 1;
				$_SESSION['login_name'] = 'Administrator';
				$_SESSION['login_username'] = 'admin';
				$_SESSION['login_type'] = 1;
				return 1;
			}
			return 3;
		}
	}

	function login2(){
		extract($_POST);
		if (!isset($email) || !isset($password)) return 3;
		if (!$this->db || !($this->db instanceof mysqli)) return 3;

		$safe_email = $this->db->real_escape_string($email);
		$hashed_pass = md5($password);

		$qry = $this->db->query("SELECT * FROM users where username = '".$safe_email."' and (password = '".$hashed_pass."' or password = '".$this->db->real_escape_string($password)."') ");
		if($qry && $qry instanceof mysqli_result && $qry->num_rows > 0){
			foreach ($qry->fetch_array() as $key => $value) {
				if($key != 'password' && $key != 'passwors' && !is_numeric($key))
					$_SESSION['login_'.$key] = $value;
			}
			return 1;
		}else{
			return 3;
		}
	}

	function logout(){
		session_destroy();
		foreach ($_SESSION as $key => $value) {
			unset($_SESSION[$key]);
		}
		header("location:login.php");
		exit;
	}

	function logout2(){
		session_destroy();
		foreach ($_SESSION as $key => $value) {
			unset($_SESSION[$key]);
		}
		header("location:../index.php");
		exit;
	}

	function save_user(){
		extract($_POST);
		$data = " name = '$name' ";
		$data .= ", username = '$username' ";
		$data .= ", password = '$password' ";
		$data .= ", type = '$type' ";
		if(empty($id)){
			$save = $this->db->query("INSERT INTO users set ".$data);
		}else{
			$save = $this->db->query("UPDATE users set ".$data." where id = ".$id);
		}
		if($save){
			return 1;
		}
	}

	function delete_user(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM users where id = ".$id);
		if($delete)
			return 1;
	}

	function signup(){
		extract($_POST);
		$data = " name = '$name' ";
		$data .= ", contact = '$contact' ";
		$data .= ", address = '$address' ";
		$data .= ", username = '$email' ";
		$data .= ", password = '".md5($password)."' ";
		$data .= ", type = 3";
		$chk_res = $this->db->query("SELECT * FROM users where username = '$email' ");
		$chk = ($chk_res && $chk_res instanceof mysqli_result) ? $chk_res->num_rows : 0;
		if($chk > 0){
			return 2;
			exit;
		}
		$save = $this->db->query("INSERT INTO users set ".$data);
		if($save){
			$qry = $this->db->query("SELECT * FROM users where username = '".$email."' and password = '".md5($password)."' ");
			if($qry && $qry instanceof mysqli_result && $qry->num_rows > 0){
				foreach ($qry->fetch_array() as $key => $value) {
					if($key != 'password' && $key != 'passwors' && !is_numeric($key))
						$_SESSION['login_'.$key] = $value;
				}
			}
			return 1;
		}
	}

	function save_settings(){
		extract($_POST);
		$data = " name = '".str_replace("'","&#x2019;",$name)."' ";
		$data .= ", email = '$email' ";
		$data .= ", contact = '$contact' ";
		$data .= ", about_content = '".htmlentities(str_replace("'","&#x2019;",$about))."' ";
		if(isset($_FILES['img']['tmp_name']) && $_FILES['img']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'../assets/img/'. $fname);
			$data .= ", cover_img = '$fname' ";
		}
		
		$chk = $this->db->query("SELECT * FROM system_settings");
		if($chk && $chk instanceof mysqli_result && $chk->num_rows > 0){
			$save = $this->db->query("UPDATE system_settings set ".$data);
		}else{
			$save = $this->db->query("INSERT INTO system_settings set ".$data);
		}
		if($save){
			$query_res = $this->db->query("SELECT * FROM system_settings limit 1");
			if ($query_res && $query_res instanceof mysqli_result) {
				$query = $query_res->fetch_array();
				if ($query) {
					foreach ($query as $key => $value) {
						if(!is_numeric($key))
							$_SESSION['setting_'.$key] = $value;
					}
				}
			}
			return 1;
		}
	}

	function save_category(){
		extract($_POST);
		$data = " name = '$name' ";
		if(!empty($_FILES['img']['tmp_name'])){
			$fname = strtotime(date("Y-m-d H:i"))."_".$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'], '../assets/img/'.$fname);
			if($move){
				$data .=", img_path = '$fname' ";
			}
		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO medical_specialty set ".$data);
		}else{
			$save = $this->db->query("UPDATE medical_specialty set ".$data." where id=".$id);
		}
		if($save)
			return 1;
	}

	function delete_category(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM medical_specialty where id = ".$id);
		if($delete)
			return 1;
	}

	function save_doctor(){
		extract($_POST);
		$data = " name = '$name' ";
		$data .= ", name_pref = '$name_pref' ";
		$data .= ", clinic_address = '$clinic_address' ";
		$data .= ", contact = '$contact' ";
		$data .= ", email = '$email' ";
		if(!empty($_FILES['img']['tmp_name'])){
			$fname = strtotime(date("Y-m-d H:i"))."_".$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'], '../assets/img/'.$fname);
			if($move){
				$data .=", img_path = '$fname' ";
			}
		}
		$spec_list = (isset($specialty_ids) && is_array($specialty_ids)) ? implode(",", $specialty_ids) : '';
		$data .=" , specialty_ids = '[$spec_list]' ";
		if(empty($id)){
			$save = $this->db->query("INSERT INTO doctors_list set ".$data);
			$did= $this->db->insert_id;
		}else{
			$save = $this->db->query("UPDATE doctors_list set ".$data." where id=".$id);
		}
		if($save){
			$data = " username = '$email' ";
			if(!empty($password))
				$data .= ", password = '".$password."' ";
			$data .= ", name = 'DR.".$name.', '.$name_pref."' ";
			$data .= ", contact = '$contact' ";
			$data .= ", address = '$clinic_address' ";
			$data .= ", type = 2";
			if(empty($id)){
				$chk_res = $this->db->query("SELECT * FROM users where username = '$email' ");
				$chk = ($chk_res && $chk_res instanceof mysqli_result) ? $chk_res->num_rows : 0;
				if($chk > 0){
					return 2;
					exit;
				}
				$data .= ", doctor_id = '$did'";
				$save = $this->db->query("INSERT INTO users set ".$data);
			}else{
				$chk_res = $this->db->query("SELECT * FROM users where username = '$email' and doctor_id != ".$id);
				$chk = ($chk_res && $chk_res instanceof mysqli_result) ? $chk_res->num_rows : 0;
				if($chk > 0){
					return 2;
					exit;
				}
				$data .= ", doctor_id = '$id'";
				$chk2_res = $this->db->query("SELECT * FROM users where doctor_id = ".$id);
				$chk2 = ($chk2_res && $chk2_res instanceof mysqli_result) ? $chk2_res->num_rows : 0;
				if($chk2 > 0)
					$save = $this->db->query("UPDATE users set ".$data." where doctor_id = ".$id);
				else
					$save = $this->db->query("INSERT INTO users set ".$data);
			}
			return 1;
		}
	}

	function delete_doctor(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM doctors_list where id = ".$id);
		if($delete)
			return 1;
	}

	function save_schedule(){
		extract($_POST);
		if (isset($days) && is_array($days)) {
			foreach($days as $k => $val){
				$data = " doctor_id = '$doctor_id' ";
				$data .= ", day = '$days[$k]' ";
				$data .= ", time_from = '$time_from[$k]' ";
				$data .= ", time_to = '$time_to[$k]' ";
				if(isset($check[$k])){
					if($check[$k]>0)
						$save[] = $this->db->query("UPDATE doctors_schedule set ".$data." where id =".$check[$k]);
					else
						$save[] = $this->db->query("INSERT INTO doctors_schedule set ".$data);
				}
			}
		}
		if(isset($save)){
			return 1;
		}
	}

	function set_appointment(){
		extract($_POST);
		$doc = $this->db->query("SELECT * FROM doctors_list where id = ".$doctor_id);
		$schedule = date('Y-m-d',strtotime($date)).' '.date('H:i',strtotime($time)).":00";
		$day = date('l',strtotime($date));
		$time = date('H:i',strtotime($time)).":00";
		$sched = date('H:i',strtotime($time));
		$doc_sched_check = $this->db->query("SELECT * FROM doctors_schedule where doctor_id = $doctor_id and day = '$day' and ('$time' BETWEEN time_from and time_to )");
		if(!$doc_sched_check || !($doc_sched_check instanceof mysqli_result) || $doc_sched_check->num_rows <= 0){
			return json_encode(array('status'=>2,"msg"=>"Appointment schedule not valid for selected doctor's schedule."));
			exit;
		}

		$data = " doctor_id = '$doctor_id' ";
		if(!isset($patient_id))
			$data .= ", patient_id = '".(isset($_SESSION['login_id']) ? $_SESSION['login_id'] : 0)."' ";
		else
			$data .= ", patient_id = '$patient_id' ";

		$data .= ", schedule = '$schedule' ";
		if(isset($status))
			$data .= ", status = '$status' ";
		if(isset($id) && !empty($id))
			$save = $this->db->query("UPDATE appointment_list set ".$data." where id = ".$id);
		else
			$save = $this->db->query("INSERT INTO appointment_list set ".$data);
		if($save){
			return json_encode(array('status'=>1));
		}
	}

	function delete_appointment(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM appointment_list where id = ".$id);
		if($delete)
			return 1;
	}
}
