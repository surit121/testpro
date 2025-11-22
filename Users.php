<?php
error_reporting(0);
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * @property Users_model $users
 */
class Users extends CI_Controller {

	public function __construct()
  	{
      parent::__construct();
      $this->load->model(array('Users_model'=>'users'));
    }

	public function authenticate($redirect_to_login = true)
	{
		if(isset($_SESSION['user_data']) && !empty($_SESSION['user_data']))	{
			redirect(base_url('kitchen-menu'));
		} else if ($redirect_to_login) {
			redirect(base_url('users/login'));
		}
	}

	public function login()
	{
		$this->authenticate(false);
		//$this->load->view('users/login_old');
		$this->load->view('users/login');
	}

	public function login_submit()
	{
		//echo '<pre>';
		// print_r($_POST); 
		//die();

		$user_name=$this->input->post('user_name');
		$user_pass= md5($this->input->post('user_pass'));
		
		$sql = "select user_id,user_type_id,full_name,pincode,mobile,active_inactive,email,password,profile_image, item_id,is_verified,vat_no 
		from user_master 
		where user_type_id = 2 AND (email='".$user_name."' OR mobile='".$user_name."') AND password='".$user_pass."'";
		$chk_no_exist = $this->db->query($sql);


		if($chk_no_exist->num_rows()>0)
		{
		  $row = $chk_no_exist->row();
		  
		  $active_inactive = $row->active_inactive; //Users Status 0=Inactive,1=Active
		  $db_password = $row->password;

          $is_verified = $row->is_verified; 
          
          if ($is_verified == 0) {
            echo '6'; // Not verified
            die();
          }
          
		  if($active_inactive==0){
		    echo '1'; // Inactive User
		    die();
		  }
          else{
		    if($user_pass!=$db_password){
		      echo '2'; // Password Mismatched
		      die();
		    }
		    elseif($user_pass==$db_password && $active_inactive==1){
		      $user_id = $row->user_id;
		      $user_type_id = $row->user_type_id;
		      $full_name = $row->full_name;
		      $pincode = $row->pincode;
		      $mobile = $row->mobile;
		      $profile_image = $row->profile_image;
              $vat_no = $row->vat_no;

		      if($active_inactive = 1)
		      {
		        $session_variables = array(
					'user_id'=>$user_id,
					'user_type_id'=>$user_type_id,
					'full_name'=>$full_name,
					'pincode'=>$pincode,
					'mobile'=>$mobile,
					'profile_image'=>$profile_image,
                    'vat_no'=>$vat_no,
					'item_id' => $row->item_id,
					'email'=>$row->email
		        );
		        $sess_data = array('user_data'=>$session_variables);
		        $this->session->set_userdata($sess_data);
		        echo '4'; // For Normal Login
		        die();
		      }else{
		        echo '5'; // For Normal Login Error
		      }
		    }
		  }
		  
		}else{
		  echo '0'; // Mobile not found
		  die();
		}
		die();

	}

	public function signup()
	{
		$this->authenticate(false);
		$this->load->helper('location');
		$countries = getCountries();
		//$this->load->view('users/signup_old');
		$this->load->view('users/signup', compact('countries'));
	}

	public function signup_submit()
	{
		$response = array('success' => false, 'message' => 'An error occurred. Please try again later.');
		//echo '<pre>';print_r($_POST); print_r($_FILES); die;
		$datetime =  date('Y-m-d H:i:s');

		$full_name = trim($this->input->post('full_name'));
		$pincode = trim($this->input->post('pincode'));
		$address = trim($this->input->post('address'));
		$email = trim($this->input->post('email'));
		$mobile = trim($this->input->post('mobile'));
		$password = trim($this->input->post('password'));
		$country = trim($this->input->post('country'));
        $vat_no = trim($this->input->post('vat_no'));

		if (strlen($vat_no) >= 2) {
    		$vat_no = strtoupper(substr($vat_no, 0, 2)) . substr($vat_no, 2);
		}
		// pre($this->input->post(), true);

		if(empty($full_name) || empty($pincode) || empty($address) || empty($email) || empty($mobile) || 
			empty($password) || empty($country) || empty($vat_no)) {
			$response['message'] = "Please fill all the fields";
			echo json_encode($response);
			exit;
		}
		if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
			$response['message'] = "Please enter a valid email address";
			echo json_encode($response);
			exit;
		}
		$user_data = $this->users->getUser(array('email' => $email));
		if (!empty($user_data)) {
			$response['message'] = "Email already exists";
			echo json_encode($response);
			exit;
		}
		$user_data = $this->users->getUser(array('mobile' => $mobile));
		if (!empty($user_data)) {
			$response['message'] = "Mobile number already exists";
			echo json_encode($response);
			exit;
		}
      
        // Generate OTP
        $otp = rand(100000, 999999);


		list($latitude, $longitude) = get_coordinates($pincode);

		if($_FILES["profile_image"]["tmp_name"] !="")
		{
			$path = 'uploads/kitchen_users/';
			$time = time();			

	      	$extension_profile_image = pathinfo ( $_FILES['profile_image']['name'] , PATHINFO_EXTENSION); 
			$profile_image_photo = $time.'_users.'.$extension_profile_image;
			$upload_path_profile_image_photo = $path.$profile_image_photo;

			$userData = array(
				'user_type_id'=>2,
				'full_name'=>$full_name,
				'pincode'=>$pincode, 
				'address'=>$address, 
				'email'=>$email,
				'mobile'=>$mobile,
				'password'=>md5($password),
				'profile_image'=>$upload_path_profile_image_photo,
				'country' => $country,
                'otp'=> $otp,
      		    'is_verified'  => 0,
                'vat_no'=> $vat_no,
				'created_date'=>date("Y-m-d H:i:s"),
				'latitude' => $latitude,
				'longitude' => $longitude
			);

			  
			if(move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path_profile_image_photo))
			{
				$patient_photo_uploaded = $time.'_users_.'.$extension_profile_image;
			}
		} else {
			$userData = array(
				'user_type_id'=>2,
				'full_name'=>$full_name,
				'pincode'=>$pincode,
				'address'=>$address,
				'email'=>$email,
				'mobile'=>$mobile,
				'country' => $country,
                'otp'=> $otp,
      		    'is_verified'  => 0,
                'vat_no'=> $vat_no,
				'password'=>md5($password),
				'created_date'=>date("Y-m-d H:i:s"),
				'latitude' => $latitude,
				'longitude' => $longitude
			);
		}

	    //print_r($userData); die();
      
       

	/*    $res = $this->users->add_user($userData);
	    if($res == true){
			$user_data = $this->users->getUser(array('email' => $email));
			$item_id = $user_data->full_name;
			$item_id = substr($item_id, 0, 3);
			$item_id = strtoupper($item_id);
			$item_id = $item_id . '0' . $user_data->user_id;

			$this->users->update_user(array('user_id' => $user_data->user_id), array('item_id' => $item_id));

			$response['success'] = true;
			$response['message'] = "Signup successfully completed. OTP sent to your email.";
            // For security, pass only the email or user_id
   			$response['redirect'] = base_url('verify_otp');
			echo json_encode($response);
			exit;
	    }else{
	      $response['message'] = "Opps! some problem arises,try again later";
	    }
	    echo json_encode($response);
        */
       /* $insert_id = $this->users->insert_user($userData);
        if ($insert_id) {
            // Send OTP to email
            $this->load->library('email');
            $email_config = $this->config->item('emailconfig');
            $this->email->initialize($email_config);
            $this->email->from(SMTP_FROM, SMTP_FROM_NAME);
            $this->email->to($email);
            $this->email->subject('Your OTP Code');
            $this->email->message("<p>Dear $full_name,</p><p>Your OTP code is <b>$otp</b></p>");
            if (!$this->email->send()) {
                $response['message'] = 'Signup successful, but OTP email failed to send.<br> Error: '.$this->email->print_debugger();
            }
          
            $response['success']  = true;
            $response['message']  = "Signup successful. Please check your email for OTP.";
            $response['redirect'] = base_url('verify_otp?email=' . urlencode($email));
          
        } else {
            $response['success'] = false;
            $response['message'] = "Error occurred while adding data.";
        }

        echo json_encode($response);
        exit;*/
		$insert_id = $this->users->insert_user($userData);
		if ($insert_id) {
			// Generate Kitchen ID: first 3 chars of full name (uppercase) + user id
			$prefix = strtoupper(substr($full_name, 0, 3));
			$item_id = $prefix . $insert_id; // e.g. TAS78

			// Update the user with item_id
			$this->users->update_user(
				['user_id' => $insert_id],
				['item_id' => $item_id]
			);

			// Send OTP to email
			$this->load->library('email');
			$email_config = $this->config->item('emailconfig');
			$this->email->initialize($email_config);
			$this->email->from(SMTP_FROM, SMTP_FROM_NAME);
			$this->email->to($email);
			$this->email->subject('Your OTP Code');
			$this->email->message("<p>Dear $full_name,</p><p>Your OTP code is <b>$otp</b></p>");
			if (!$this->email->send()) {
				$response['message'] = 'Signup successful, but OTP email failed to send. Error: ' . $this->email->print_debugger();
			}

			$response['success']  = true;
			$response['message']  = "Signup successful. Please check your email for OTP.";
			$response['redirect'] = base_url('verify_otp?email=' . urlencode($email));
		} else {
			$response['success'] = false;
			$response['message'] = "Error occurred while adding data.";
		}

		echo json_encode($response);
		exit;
	}

	/*public function dashboard()
	{
		echo "Dashboard Page";
	}*/
   

public function verify_otp()
{
    $email = $this->input->get('email');
    $data['email'] = $email;
    $data['error'] = '';

    if ($this->input->method() === 'post') {
        $input_otp = $this->input->post('otp');
        $user = $this->users->get_user_by_email($email); // use model alias

        if ($user && $user['otp'] == $input_otp) {
            $this->users->verify_user($user['user_id']); // use user_id here!
            $this->session->set_userdata('user_id', $user['user_id']); // set user_id in session
            redirect(base_url());
        } else {
            $data['error'] = "OTP mismatch, try again";
        }
    }

    $this->load->view('users/verify_otp', $data);
}

public function cancel_signup()
{
    // Get email from query string
    $email = $this->input->get('email');
    if ($email) {
        // Delete the unverified user
        $this->users->delete_unverified_user($email);
    }
    // Redirect to signup form (change if your signup route is different)
   redirect(base_url('signup'));
}

  
  
	public function logout()
	{
		$this->session->unset_userdata('user_data');
    	redirect(base_url());
	}
	
	public function profile () {
		$user_data = $this->session->userdata('user_data');
		$user_profile = $this->users->get_user_profile($user_data['user_id']);
		$user_contact = $this->users->get_user_contact($user_data['user_id']);
		$user_delivery_arr = $this->users->get_user_delivery(array('user_id' => $user_data['user_id']));
		if (empty($user_contact)) {
			$user_contact = [
				'name' => '',
				'email' => '',
				'mobile' => '',
				'address' => '',
			];
		}
		$user_delivery = [
			'pickup' => 'yes',
			'distance' => '',
			'postcodes' => []
		];
		if (!empty($user_delivery_arr)) {
			$user_delivery['pickup'] = 'no';
			foreach ($user_delivery_arr as $row) {
				if ($row->name == 'postcodes') {
					$postcodes = explode('##', $row->value);
					$postcodes = array_filter($postcodes);
					$user_delivery['postcodes'] = $postcodes;
					continue;
				}
				$user_delivery[$row->name] = $row->value;
			}
		}
		$output = $this->load->view('users/profile', array('user_profile' => $user_profile, 'user_contact' => $user_contact, 'user_delivery' => $user_delivery), true);
		echo $output;
	}

	public function update_profile () {
		$response = array('success' => false, 'message' => 'An error occurred. Please try again later.');
		$user_data = $this->session->userdata('user_data');
		if (empty($user_data)) {
			$response['message'] = "You are not logged in";
			echo json_encode($response);
			exit;
		}

		if (empty($this->input->post('address')) || empty($this->input->post('pincode')) || empty($this->input->post('phone')) || 
			empty($this->input->post('email')) || empty($this->input->post('owner_name')) || empty($this->input->post('owner_address'))
			|| empty($this->input->post('owner_phone')) || empty($this->input->post('owner_email'))) {
			$response['message'] = "Please fill all the fields";
			echo json_encode($response);
			exit;
		}
		if ((!empty($this->input->post('password')) || !empty($this->input->post('confirm_password'))) && 
			$this->input->post('password') !== $this->input->post('confirm_password')) {
			$response['message'] = "Password and Confirm Password do not match";
			echo json_encode($response);
			exit;
		}
	/*	if (trim($this->input->post('phone')) != $user_data['mobile']) {
			$owner_phone_check = $this->users->getUser(array('mobile' => trim($this->input->post('phone'))));
			if (!empty($owner_phone_check)) {
				$response['message'] = "Phone number already exists";
				echo json_encode($response);
				exit;
			}
		} */
		if (trim($this->input->post('email')) != $user_data['email']) {
			$owner_email_check = $this->users->getUser(array('email' => trim($this->input->post('email'))));
			if (!empty($owner_email_check)) {
				$response['message'] = "Email already exists";
				echo json_encode($response);
				exit;
			}
		}
	/*	$owner_phone_check = $this->users->getUserContact(array('phone' => trim($this->input->post('owner_phone')), 'user_id !=' => $user_data['user_id']));
		if (!empty($owner_phone_check)) {
			$response['message'] = "Owner Phone number already exists";
			echo json_encode($response);
			exit;
		}
		$owner_email_check = $this->users->getUserContact(array('email' => trim($this->input->post('owner_email')), 'user_id !=' => $user_data['user_id']));
		if (!empty($owner_email_check)) {
			$response['message'] = "Owner Email already exists";
			echo json_encode($response);
			exit;
		}*/
		
		$user_data_arr = [
			'address' => trim($this->input->post('address')),
			'pincode' => trim($this->input->post('pincode')),
			'mobile' => trim($this->input->post('phone')),
			'email' => trim($this->input->post('email')),
		];
		
		// Upload profile image if exists
		if ($_FILES["profile_image"]["tmp_name"] != "" && $_FILES["profile_image"]["error"] == 0) {
			$path = 'uploads/kitchen_users/';
			$time = time();
			$extension_profile_image = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
			$profile_image = 'user_' . $user_data['user_id'] . '_' . $time . '.' . $extension_profile_image;
			$upload_path_profile_image = $path . $profile_image;
			if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $upload_path_profile_image)) {
				$user_data_arr['profile_image'] = $upload_path_profile_image;
			}
		}

		if (!empty($this->input->post('password'))) {
			$user_data_arr['password'] = md5(trim($this->input->post('password')));
		}
		
		$res = $this->users->update_user(array('user_id' => $user_data['user_id']), $user_data_arr);
		if ($res) {
			if (isset($user_data_arr['profile_image'])) {
				$user_data['profile_image'] = $user_data_arr['profile_image'];
			}
			$user_data['pincode'] = $this->input->post('pincode');
			$this->session->set_userdata('user_data', $user_data);
			// Update user contact information
			$check_user_contact = $this->users->get_user_contact($user_data['user_id']);
			$user_contact_arr = [
				'name' => trim($this->input->post('owner_name')),
				'email' => trim($this->input->post('owner_email')),
				'phone' => trim($this->input->post('owner_phone')),
				'address' => trim($this->input->post('owner_address')),
			];
			if (!empty($check_user_contact)) {
				//$this->users->update_user_contact($user_data['user_id'], $user_contact_arr);
				$this->users->update_user_contact(
					['user_id' => $user_data['user_id']],
					$user_contact_arr
				);
			} else {
				$user_contact_arr['user_id'] = $user_data['user_id'];
				$this->users->add_user_contact($user_contact_arr);
			}
			// update delivery options
			$delivery_options = [];
			if ($this->input->post('deliverypickup') && $this->input->post('deliverypickup') == 'on') {
				$delivery_options[] = [
					'user_id' => $user_data['user_id'],
					'name' => 'pickup',
					'value' => 'yes'
				];
			}
			if ($this->input->post('deliveryBox') && $this->input->post('deliveryBox') == 'on') {
				if ($this->input->post('distanceCheckbox') && $this->input->post('distanceCheckbox') == 'on') {
					$delivery_options[] = [
						'user_id' => $user_data['user_id'],
						'name' => 'distance',
						'value' => $this->input->post('distance')
					];
				}
				if ($this->input->post('postcodeCheckbox') && $this->input->post('postcodeCheckbox') == 'on') {
					$postcodes = $this->input->post('postcodes');
					$postcodes = json_decode($postcodes, true);
					$postcodes = '##' . implode('##', $postcodes) . '##';
					$delivery_options[] = [
						'user_id' => $user_data['user_id'],
						'name' => 'postcodes',
						'value' => $postcodes
					];
				}
			}
			$this->users->delete_user_delivery(['user_id' => $user_data['user_id']]);
			if (!empty($delivery_options)) {
				foreach ($delivery_options as $option) {
					$this->users->add_user_delivery($option);
				}
			}

			$response['success'] = true;
			$response['message'] = 'Profile successfully updated';
		}
		echo json_encode($response);
		exit;
	}

	public function updateallitemids () {
		$this->load->model(['api/User_model', 'Pages_model', 'api/Order_model']);
		$all_users = [];
		$all_users_arr = $this->User_model->get_all_users(array('user_type_id' => 2));
		foreach ($all_users_arr as $key => $value) {
			$item_id = $value['full_name'];
			$item_id = substr($item_id, 0, 3);
			$item_id = strtoupper($item_id);
			$item_id = $item_id . '0' . $value['user_id'];
			$all_users[$value['user_id']] = array(
				'user_id' => $value['user_id'],
				'item_id' => $item_id
			);

			// $this->users->update_user(array('user_id' => $value['user_id']), array('item_id' => $item_id));
		}

		$master_menu_arr = $this->Pages_model->get_all_master_menu();
		foreach ($master_menu_arr as $key => $value) {
			if (empty($all_users[$value->added_by]['item_id'])) {
				continue;
			}
			$item_id = $all_users[$value->added_by]['item_id'] . 'M0' . $value->menu_id;
			// $this->Pages_model->update_menu(array('item_id' => $item_id), $value->menu_id);
		}

		$offer_menu_arr = $this->Pages_model->get_offer_master();
		$offer_menu_list = [];
		foreach ($offer_menu_arr as $key => $value) {
			if (empty($all_users[$value->added_by]['item_id'])) {
				continue;
			}
			$item_id = $all_users[$value->added_by]['item_id'] . 'OF0' . $value->offer_id;
			$offer_menu_list[$value->offer_id] = [
				'added_by' => $value->added_by
			];
			// $this->Pages_model->update_offer(array('item_id' => $item_id), $value->offer_id);
		}

		$order_arr = $this->Order_model->get_orders_table();
		$kitchen_categories_arr = $this->Pages_model->get_kitchen_categories();
		foreach ($kitchen_categories_arr as $key => $value) {
			$kitchen_categories[$value->id] = $value;
		}
		// pre($kitchen_categories,1);
		// pre($order_arr,1);
		// pre($offer_menu_list, 1);
		foreach ($order_arr as $key => $value) {
			if (empty($offer_menu_list[$value['item_id']])) {
				continue;
			}
			$kitchen_id = $offer_menu_list[$value['item_id']]['added_by'];
			$category_name = $kitchen_categories[$value['order_offering_category']]->name;
			$category_name_code = strtoupper(substr($category_name, 0, 1)) . 'F';
			$new_order_batch_id = $this->getBatchId($kitchen_id, $category_name_code);
			$this->Order_model->update_order(array('order_batch_id' => $value['order_batch_id']), array('order_batch_id' => $new_order_batch_id));
			$this->Order_model->update_order_extra(array('order_batch_id' => $value['order_batch_id']), array('order_batch_id' => $new_order_batch_id));
		}
		

		echo 'Update all item ids';
	}

	private function getBatchId($kitchen_id, $category_name_code, $exist_new_id = '') {
		$this->load->model(['api/User_model', 'api/Order_model']);
        // $kitchen = $this->User_model->get_user_by_id($kitchen_id, 2);
        // $new_id = $category_name_code . $kitchen['item_id'];
		if (strlen($kitchen_id) < 2) {
			$kitchen_id = str_pad($kitchen_id, 2, '0', STR_PAD_LEFT);
		}
        $new_id = $kitchen_id . $category_name_code;
		$last_order_id = $this->Order_model->get_last_order_id(array('order_batch_id' => $new_id));
		if ($last_order_id == 0) {
			$new_id .= '01';
		} else {
			$last_order_id = str_replace($new_id, '', $last_order_id);
			$last_order_id = intval($last_order_id) + 1;
			if ($exist_new_id != '') {
				$last_order_id = intval($last_order_id) + intval($exist_new_id);
			}
			$new_id .= str_pad($last_order_id, 2, '0', STR_PAD_LEFT);
		}
        $existing_order = $this->Order_model->get_orders_table(['order_batch_id' => $new_id]);
        if ($existing_order) {
            return $this->getBatchId($kitchen_id, $category_name_code, $last_order_id);
        }
        return $new_id;
    }

	public function updatenotifications () {
		$this->load->model(['api/Order_model']);
		$notifications = $this->Order_model->get_notifications();
		foreach ($notifications as $key => $value) {
			$message = $value->message;
			preg_match('/Order ID: (\S+)/', $message, $matches);
			echo $order_id = trim($matches[1]);
			preg_match('/Date: (\S+)/', $message, $matches);
			echo '<br>';
			echo $order_date = trim($matches[1]);
			echo '<br>';
			echo '<br>';
			$new_message = '<strong>New Order ID:</strong> ' . $order_id . '<br><strong>Order Date:</strong> ' . $order_date;
			$this->Order_model->update_notification([ 'id' => $value->id], [ 'message' => $new_message, 'other' => $order_id ]);
		}
		// pre($notifications, 1);
	}

	public function updateuserlocation () {
		$this->load->model(['api/User_model' => 'User_model']);
		$users = $this->User_model->get_all_users(array());
		$all_upda_data = [];
		foreach ($users as $key => $value) {
			if (empty($value['pincode'])) {
				continue;
			}
			// $coordinates = get_coordinates($value['pincode']);
			if (empty($coordinates)) {
				continue;
			}
			list($latitude, $longitude) = $coordinates;
			$update_data = [
				'latitude' => $latitude,
				'longitude' => $longitude
			];
			$all_upda_data[] = [
				'user_id' => $value['user_id'],
				'update_data' => $update_data
			];
			// $this->User_model->update_user($value['user_id'], $update_data);
			// pre($update_data);
		}
		pre($all_upda_data);
		echo 'Update user location completed';
		exit;
	}
  
  // Forgot Password
	public function forgot_password() {
		$this->authenticate(false);
		$this->load->view('users/forgot_password');
	}

	// Forgot Password Submit
	public function forgot_password_submit() {
		$response = array('status' => 'error', 'message' => 'An error occurred. Please try again later.');
		$email = $this->input->post('email');
		
		if (empty($email)) {
			$response['message'] = "Please enter your email address";
			echo json_encode($response);
			exit;
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$response['message'] = "Please enter a valid email address";
			echo json_encode($response);
			exit;
		}

		$user_data = $this->users->getUser(array('email' => $email));
		if (empty($user_data)) {
			$response['message'] = "Email not found";
			echo json_encode($response);
			exit;
		}

		$this->load->model('api/token_model');
		$this->token_model->delete_token_by_email($email, 'forgot_password_web'); // Delete any existing tokens for this email
		$token = bin2hex(random_bytes(32)); // Generate a random token
		$token_data = array(
			'email' => $email,
			'token' => $token,
			'type' => 'forgot_password_web',
			'ip_address' => $this->input->ip_address(),
			'created_at' => date('Y-m-d H:i:s'),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+1 hour')) // Token valid for 1 hour
		);
		// Insert token into the database
		$inserted = $this->token_model->insert_token($token_data);
		if (!$inserted) {
			$response['message'] = "Failed to generate token. Please try again later.";
			echo json_encode($response);
			exit;
		}
		// Send reset password email
		$this->load->library('email');
		/** @var array $email_config */
		$email_config = $this->config->item('emailconfig');
		$this->email->initialize($email_config);
		$this->email->from(SMTP_FROM, SMTP_FROM_NAME);
		$this->email->to($email);
		$this->email->subject('Password Reset Request');
		$reset_link = base_url('reset-password?token=' . urlencode($token));
		$this->email->message('<p>Dear User,</p><p>Click the link below to reset your password:</p><p><a href="' . $reset_link . '">' . $reset_link . '</a></p><p>Best regards,<br>' . SMTP_FROM_NAME . '</p>');
		if (!$this->email->send()) {
			$response['message'] = "Failed to send email. Please try again later.";
			echo json_encode($response);
			exit;
		}

		// Assuming OTP is sent successfully
		$response['status'] = 'success';
		$response['message'] = "Password reset link has been sent to your email address. Please check your inbox.";
		
		echo json_encode($response);
	}

	// Reset Password
	public function reset_password() {
		$token = $this->input->get('token');
		if (empty($token)) {
			show_error('Invalid token', 400);
		}
		$this->load->model('api/token_model');
		$token_data = $this->token_model->get_token($token, 'forgot_password_web');
		if (empty($token_data) || strtotime($token_data['expires_at']) < time()) {
			show_error('Token expired or invalid', 400);
		}
		$this->load->view('users/reset_password', ['token' => $token]);
	}
	// Reset Password Submit
	public function reset_password_submit () {
		$response = array('status' => 'error', 'message' => 'An error occurred. Please try again later.');
		$token = $this->input->post('token');
		$password = $this->input->post('password');
		$confirm_password = $this->input->post('confirm_password');

		if (empty($token) || empty($password) || empty($confirm_password)) {
			$response['message'] = "Please fill in all fields.";
			echo json_encode($response);
			exit;
		}

		if (strlen($password) < 8 || strlen($password) > 15) {
			$response['message'] = "Password must be between 8 and 15 characters.";
			echo json_encode($response);
			exit;
		}

		if ($password !== $confirm_password) {
			$response['message'] = "Passwords do not match.";
			echo json_encode($response);
			exit;
		}

		$this->load->model('api/token_model');
		$token_data = $this->token_model->get_token($token, 'forgot_password_web');
		if (empty($token_data) || strtotime($token_data['expires_at']) < time()) {
			$response['message'] = "Token expired or invalid.";
			echo json_encode($response);
			exit;
		}

		$this->load->model('api/user_model');
		$where = array('email' => $token_data['email']);
		$data = array(
			'password' => md5($password) // Hash the new password
		);
		$update = $this->users->update_user($where, $data);
		if (!$update) {
			$response['message'] = "Failed to update password. Please try again later.";
			echo json_encode($response);
			exit;
		}
		$this->token_model->delete_token($token);
		// session flash message
		$this->session->set_flashdata('msg', 'Password has been reset successfully. You can now log in with your new password.');

		$response['status'] = 'success';
		$response['message'] = "Password has been reset successfully.";
		echo json_encode($response);
	}
}