<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Portal extends CI_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->helper('url');
		$this->load->helper('auth_session');
		if ( ! maintain_resident_session($this))
		{
			redirect('login');
			return;
		}
		if ($this->session->userdata('auth_role') !== 'user')
		{
			redirect('login');
		}
	}

	public function index()
	{
		$barangay = (string) $this->session->userdata('auth_barangay');
		$auth_name = (string) $this->session->userdata('auth_name');
		$auth_phone = (string) $this->session->userdata('auth_phone');
		release_auth_session_lock();
		$this->load->model('Monitor_model');
		$live = $this->Monitor_model->get_status($barangay);
		$this->load->model('Admin_portal_model');
		$live['monitor'] = $this->Admin_portal_model->enrich_monitor($live['monitor']);
		$this->load->model('Evacuation_center_model');
		$evacuation_centers = array_values(array_filter($this->Evacuation_center_model->all(), function ($center) {
			return ! empty($center['active']);
		}));
		$this->load->model('Hazard_model');
		$hazards = array_values(array_filter($this->Hazard_model->all(), function ($hazard) {
			return ! empty($hazard['active']);
		}));
		$base = rtrim(base_url(), '/');
		$level = $live['monitor']['warning_level'];

		$actions = array(
			'green' => array(
				'Keep drainage around your home clear.',
				'Save this page or install the app for live updates.',
				'Know which evacuation center your barangay assigns.',
			),
			'yellow' => array(
				'Stay alert and avoid the riverbank and low-lying roads.',
				'Prepare a go-bag: IDs, flashlight, drinking water, medicines.',
				'Keep phones charged and listen for MDRRMO updates.',
			),
			'red' => array(
				'Move immediately to higher ground or your assigned evacuation center.',
				'Do not cross flowing water on foot or by vehicle.',
				'Follow barangay officials and MDRRMO instructions.',
			),
		);

		$this->load->model('Notification_model');
		$notify_uid = $this->Notification_model->resolve_user_id_from_session();
		$this->load->view('dash/portal', array(
			'base_url'     => $base . '/',
			'asset_url'    => $base . '/assets/',
			'page_title'   => 'Resident Portal',
			'monitor'      => $live['monitor'],
			'announcement' => $live['announcement'],
			'weather'      => $live['weather'],
			'auth_name'    => $auth_name,
			'resident_barangay' => $barangay,
			'announcements' => $this->Monitor_model->list_published_announcements($barangay),
			'auth_phone'   => $auth_phone,
			'logout_url'   => site_url('auth/logout'),
			'status_url'   => $base . '/index.php/api/status',
			'notify_audience' => 'user',
			'notify_unread'   => ($notify_uid > 0)
				? $this->Notification_model->count_unread($notify_uid, 'user')
				: 0,
			'notify_config' => array(
				'listUrl'    => $base . '/index.php/api/notifications',
				'readUrl'    => $base . '/index.php/api/notifications/read',
				'readAllUrl' => $base . '/index.php/api/notifications/read_all',
				'pushStatusUrl' => $base . '/index.php/api/notifications/push_status',
				'pushSubscriptionUrl' => $base . '/index.php/api/notifications/push_subscription',
				'serviceWorkerUrl' => $base . '/sw.js',
				'pollMs'     => 10000,
			),
			'actions_map'  => $actions,
			'actions'      => isset($actions[$level]) ? $actions[$level] : $actions['green'],
			'evacuation_centers' => $evacuation_centers,
			'hazards' => $hazards,
			'hazard_types' => $this->Hazard_model->types(),
		));
	}

	public function announcements()
	{
		$barangay = (string) $this->session->userdata('auth_barangay');
		$auth_name = (string) $this->session->userdata('auth_name');
		release_auth_session_lock();
		$this->load->model('Monitor_model');
		$live = $this->Monitor_model->get_status($barangay);
		$base = rtrim(base_url(), '/');
		$this->load->view('announcements', array_merge(array(
			'base_url'          => $base . '/',
			'asset_url'         => $base . '/assets/',
			'status_url'        => $base . '/index.php/api/status',
			'home_url'          => site_url('portal'),
			'announcements_url' => site_url('portal/announcements'),
			'login_user'        => site_url('login'),
			'signup_url'        => site_url('signup'),
			'logout_url'        => site_url('auth/logout'),
			'auth_role'         => 'user',
			'auth_name'         => $auth_name,
			'resident_barangay' => $barangay,
			'page_title'        => 'Resident Announcements',
			'resident_portal'   => TRUE,
			'nav_page'          => 'announcements',
			'monitor'           => $live['monitor'],
			'weather'           => $live['weather'],
			'announcement'      => $live['announcement'],
			'announcements'     => $this->Monitor_model->list_published_announcements($barangay),
		), $this->notification_view_data()));
	}

	public function go_bag()
	{
		$this->load->model('Family_evacuation_plan_model');
		if ( ! $this->session->userdata('family_plan_share_token'))
		{
			$this->session->set_userdata('family_plan_share_token', bin2hex(random_bytes(32)));
		}
		$share_status = $this->Family_evacuation_plan_model->shared_status((int) $this->session->userdata('auth_id'));
		$base = rtrim(base_url(), '/');
		$this->load->view('dash/go_bag', array_merge(array(
			'base_url'   => $base . '/',
			'asset_url'  => $base . '/assets/',
			'page_title' => 'Go Bag Checklist',
			'auth_name'  => $this->session->userdata('auth_name'),
			'family_plan_share_status' => $share_status,
			'family_plan_share_token' => $this->session->userdata('family_plan_share_token'),
			'family_plan_status_url' => site_url('portal/family-plan/status'),
			'family_plan_share_url' => site_url('portal/family-plan/share'),
			'family_plan_revoke_url' => site_url('portal/family-plan/revoke'),
			'logout_url' => site_url('auth/logout'),
			'portal_url' => site_url('portal'),
		), $this->notification_view_data()));
	}

	public function family_plan_status()
	{
		$this->load->model('Family_evacuation_plan_model');
		$result = $this->Family_evacuation_plan_model->shared_status((int) $this->session->userdata('auth_id'));
		$this->family_plan_json($result, ! empty($result['ok']) ? 200 : 500);
	}

	public function family_plan_share()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->family_plan_json(array('ok' => FALSE, 'error' => 'Use the share form to submit your plan.'), 405);
			return;
		}
		$posted_token = (string) $this->input->post('family_plan_token');
		$session_token = (string) $this->session->userdata('family_plan_share_token');
		if ($session_token === '' || ! hash_equals($session_token, $posted_token))
		{
			$this->family_plan_json(array('ok' => FALSE, 'error' => 'This form has expired. Refresh the page and try again.'), 403);
			return;
		}
		if ((string) $this->input->post('consent') !== '1')
		{
			$this->family_plan_json(array('ok' => FALSE, 'error' => 'Confirm the sharing consent before sharing your plan.'), 400);
			return;
		}
		$this->load->model('Family_evacuation_plan_model');
		$result = $this->Family_evacuation_plan_model->share((int) $this->session->userdata('auth_id'), array(
			'meetingPoint' => $this->input->post('meetingPoint', TRUE),
			'evacuationPlace' => $this->input->post('evacuationPlace', TRUE),
			'contactName' => $this->input->post('contactName', TRUE),
			'contactPhone' => $this->input->post('contactPhone', TRUE),
			'householdCount' => $this->input->post('householdCount', TRUE),
			'transportAssistance' => $this->input->post('transportAssistance', TRUE),
			'supportNeeds' => $this->input->post('supportNeeds'),
			'lastReviewedAt' => $this->input->post('lastReviewedAt', TRUE),
		));
		if ( ! empty($result['ok']))
		{
			$this->load->model('Notification_model');
			$this->Notification_model->on_family_plan_shared(
				(int) $this->session->userdata('auth_id'),
				(string) $this->session->userdata('auth_name'),
				(string) $this->session->userdata('auth_barangay')
			);
		}
		$this->family_plan_json($result, ! empty($result['ok']) ? 200 : 400);
	}

	public function family_plan_revoke()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->family_plan_json(array('ok' => FALSE, 'error' => 'Use the revoke button to remove your shared plan.'), 405);
			return;
		}
		$posted_token = (string) $this->input->post('family_plan_token');
		$session_token = (string) $this->session->userdata('family_plan_share_token');
		if ($session_token === '' || ! hash_equals($session_token, $posted_token))
		{
			$this->family_plan_json(array('ok' => FALSE, 'error' => 'This form has expired. Refresh the page and try again.'), 403);
			return;
		}
		$this->load->model('Family_evacuation_plan_model');
		$user_id = (int) $this->session->userdata('auth_id');
		$was_shared = $this->Family_evacuation_plan_model->shared_status($user_id);
		$ok = $this->Family_evacuation_plan_model->revoke($user_id);
		if ($ok && ! empty($was_shared['shared']))
		{
			$this->load->model('Notification_model');
			$this->Notification_model->on_family_plan_revoked(
				$user_id,
				(string) $this->session->userdata('auth_name'),
				(string) $this->session->userdata('auth_barangay')
			);
		}
		$this->family_plan_json(
			$ok ? array('ok' => TRUE) : array('ok' => FALSE, 'error' => 'The shared copy could not be removed right now. Please try again.'),
			$ok ? 200 : 500
		);
	}

	protected function family_plan_json($payload, $status)
	{
		$this->output
			->set_status_header((int) $status)
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES));
	}

	public function reports()
	{
		$this->load->model('Community_report_model');
		$this->load->model('Hazard_model');
		$user_id = (int) $this->session->userdata('auth_id');
		$error = '';
		$form_values = array(
			'report_type' => '',
			'barangay' => (string) $this->session->userdata('auth_barangay'),
			'landmark' => '',
			'description' => '',
		);

		if ( ! $this->session->userdata('community_report_token'))
		{
			$this->session->set_userdata('community_report_token', bin2hex(random_bytes(32)));
		}

		if ($this->input->method(TRUE) === 'POST')
		{
			$posted_token = (string) $this->input->post('report_token');
			$session_token = (string) $this->session->userdata('community_report_token');
			if ($session_token === '' || ! hash_equals($session_token, $posted_token))
			{
				$error = 'This form has expired. Refresh the page and try again.';
			}
			else
			{
				foreach (array_keys($form_values) as $field)
				{
					$form_values[$field] = trim((string) $this->input->post($field, TRUE));
				}
				$photo = NULL;
				if (isset($_FILES['report_photo']) && (int) $_FILES['report_photo']['error'] !== UPLOAD_ERR_NO_FILE)
				{
					if ( ! is_dir(APPPATH . 'data' . DIRECTORY_SEPARATOR . 'report_uploads')
						&& ! @mkdir(APPPATH . 'data' . DIRECTORY_SEPARATOR . 'report_uploads', 0750, TRUE))
					{
						$error = 'Photo storage is unavailable. Remove the photo or try again later.';
					}
					else
					{
						$config = array(
							'upload_path' => APPPATH . 'data' . DIRECTORY_SEPARATOR . 'report_uploads' . DIRECTORY_SEPARATOR,
							'allowed_types' => 'jpg|jpeg|png|webp',
							'max_size' => 3072,
							'max_width' => 6000,
							'max_height' => 6000,
							'encrypt_name' => TRUE,
							'detect_mime' => TRUE,
							'remove_spaces' => TRUE,
							'file_ext_tolower' => TRUE,
						);
						$this->load->library('upload', $config);
						if ( ! $this->upload->do_upload('report_photo'))
						{
							$error = trim(strip_tags($this->upload->display_errors('', ' ')));
						}
						else
						{
							$photo = $this->upload->data();
							$mime = $this->Community_report_model->photo_mime($photo['full_path']);
							if ($mime === NULL)
							{
								@unlink($photo['full_path']);
								$photo = NULL;
								$error = 'The uploaded file is not a supported image. Use a JPEG, PNG, or WebP photo.';
							}
						}
					}
				}

				if ($error === '')
				{
					$result = $this->Community_report_model->create($user_id, $this->input->post(NULL, TRUE), $photo);
					if (empty($result['ok']))
					{
						if (is_array($photo) && ! empty($photo['full_path']) && is_file($photo['full_path']))
						{
							unlink($photo['full_path']);
						}
						$error = isset($result['error']) ? $result['error'] : 'Could not submit the report.';
					}
					else
					{
						$report = $this->Community_report_model->find((int) $result['id']);
						if ($report)
						{
							$this->load->model('Notification_model');
							$this->Notification_model->on_community_report_submitted(
								$report,
								(string) $this->session->userdata('auth_name')
							);
						}
						$this->session->set_flashdata('report_notice', 'Your report was submitted. Its status is now Received.');
						redirect('portal/reports');
						return;
					}
				}
			}
		}

		$base = rtrim(base_url(), '/');
		$this->load->view('dash/community_reports', array_merge(array(
			'base_url' => $base . '/',
			'asset_url' => $base . '/assets/',
			'page_title' => 'Flood and Hazard Reports',
			'auth_name' => $this->session->userdata('auth_name'),
			'resident_barangay' => (string) $this->session->userdata('auth_barangay'),
			'logout_url' => site_url('auth/logout'),
			'portal_url' => site_url('portal'),
			'barangays' => $this->Hazard_model->barangays(),
			'reports' => $this->Community_report_model->list_for_user($user_id),
			'report_statuses' => $this->Community_report_model->statuses(),
			'report_token' => $this->session->userdata('community_report_token'),
			'report_error' => $error,
			'report_notice' => $this->session->flashdata('report_notice'),
			'report_form_values' => $form_values,
			'report_photo_base' => site_url('portal/report-photo'),
		), $this->notification_view_data()));
	}

	public function report_photo($id = 0)
	{
		if ($this->session->userdata('auth_role') !== 'user')
		{
			show_404();
			return;
		}
		$this->load->model('Community_report_model');
		$path = $this->Community_report_model->photo_path((int) $id, (int) $this->session->userdata('auth_id'));
		$mime = $path !== NULL ? $this->Community_report_model->photo_mime($path) : NULL;
		if ($path === NULL || $mime === NULL)
		{
			show_404();
			return;
		}
		$this->output
			->set_header('X-Content-Type-Options: nosniff')
			->set_header('Cache-Control: private, no-store')
			->set_content_type($mime)
			->set_output(file_get_contents($path));
	}

	public function profile_image()
	{
		if ($this->session->userdata('auth_role') !== 'user')
		{
			show_404();
			return;
		}

		$user_id = (int) $this->session->userdata('auth_id');
		release_auth_session_lock();
		$this->load->model('Auth_model');
		$filename = $this->Auth_model->resident_profile_image($user_id);
		$avatars = $this->Auth_model->resident_profile_avatars();
		$avatar_keys = array_keys($avatars);
		$default_avatar_file = $avatars[$avatar_keys[0]]['file'];
		if (isset($avatars[$filename]))
		{
			return $this->output_resident_profile_avatar($avatars[$filename]['file']);
		}

		$upload_dir = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'profile_uploads' . DIRECTORY_SEPARATOR;
		if ( ! is_string($filename) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename))
		{
			return $this->output_resident_profile_avatar($default_avatar_file);
		}
		$path = $upload_dir . $filename;

		if ( ! is_file($path))
		{
			log_message('error', 'A resident profile picture referenced by the database is missing from storage.');
			return $this->output_resident_profile_avatar($default_avatar_file);
		}

		$image_info = @getimagesize($path);
		$allowed_mimes = array('image/jpeg', 'image/png', 'image/webp');
		if ($image_info === FALSE || ! isset($image_info['mime']) || ! in_array($image_info['mime'], $allowed_mimes, TRUE))
		{
			log_message('error', 'Resident profile image could not be served because its file is invalid.');
			return $this->output_resident_profile_avatar($default_avatar_file);
		}

		$image = file_get_contents($path);
		if ($image === FALSE)
		{
			log_message('error', 'Could not read the resident profile image from storage.');
			show_error('The profile picture is temporarily unavailable.', 500);
			return;
		}

		$this->output
			->set_header('X-Content-Type-Options: nosniff')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_content_type($image_info['mime'])
			->set_output($image);
	}

	protected function output_resident_profile_avatar($filename)
	{
		$known_avatar = FALSE;
		foreach ($this->Auth_model->resident_profile_avatars() as $avatar)
		{
			if (isset($avatar['file']) && $avatar['file'] === $filename)
			{
				$known_avatar = TRUE;
				break;
			}
		}
		if ( ! $known_avatar)
		{
			show_404();
			return;
		}

		$path = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR
			. 'resident-avatars' . DIRECTORY_SEPARATOR . $filename;
		if ( ! is_file($path))
		{
			log_message('error', 'A resident profile avatar asset is missing.');
			show_error('The profile avatar is temporarily unavailable.', 500);
			return;
		}

		$image = file_get_contents($path);
		if ($image === FALSE)
		{
			log_message('error', 'Could not read the resident profile avatar asset.');
			show_error('The profile avatar is temporarily unavailable.', 500);
			return;
		}

		$this->output
			->set_header('X-Content-Type-Options: nosniff')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_content_type('image/svg+xml')
			->set_output($image);
	}

	public function profile()
	{
		$this->load->model('Auth_model');
		$this->load->model('Hazard_model');
		$base = rtrim(base_url(), '/');
		$user_id = (int) $this->session->userdata('auth_id');
		if ($user_id < 1)
		{
			redirect('login');
			return;
		}

		$notice = $this->session->flashdata('profile_notice');
		$error = '';
		$profile_avatars = $this->Auth_model->resident_profile_avatars();
		$profile_image = $this->Auth_model->resident_profile_image($user_id);
		$profile_avatar_keys = array_keys($profile_avatars);
		$selected_profile_avatar = isset($profile_avatars[$profile_image])
			? $profile_image
			: (empty($profile_image) ? $profile_avatar_keys[0] : '');
		$form_values = array(
			'name' => (string) $this->session->userdata('auth_name'),
			'phone' => (string) $this->session->userdata('auth_phone'),
			'barangay' => (string) $this->session->userdata('auth_barangay'),
		);

		if ( ! $this->session->userdata('profile_form_token'))
		{
			$this->session->set_userdata('profile_form_token', bin2hex(random_bytes(32)));
		}

		if ($this->input->method(TRUE) === 'POST')
		{
			$posted_token = (string) $this->input->post('profile_form_token');
			$session_token = (string) $this->session->userdata('profile_form_token');
			if ($session_token === '' || ! hash_equals($session_token, $posted_token))
			{
				$error = 'This form has expired. Please refresh the page and try again.';
			}
			else
			{
				$action = (string) $this->input->post('action', TRUE);
				if ($action === 'profile_photo')
				{
					if ( ! isset($_FILES['profile_photo']) || (int) $_FILES['profile_photo']['error'] === UPLOAD_ERR_NO_FILE)
					{
						$error = 'Choose a photo to upload.';
					}
					else
					{
						$upload_dir = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'profile_uploads';
						if ( ! is_dir($upload_dir) && ! @mkdir($upload_dir, 0750, TRUE))
						{
							$error = 'Photo storage is unavailable. Please try again later.';
						}
						else
						{
							$config = array(
								'upload_path' => $upload_dir . DIRECTORY_SEPARATOR,
								'allowed_types' => 'jpg|jpeg|png|webp',
								'max_size' => 3072,
								'max_width' => 6000,
								'max_height' => 6000,
								'encrypt_name' => TRUE,
								'detect_mime' => TRUE,
								'remove_spaces' => TRUE,
								'file_ext_tolower' => TRUE,
							);
							$this->load->library('upload', $config);
							if ( ! $this->upload->do_upload('profile_photo'))
							{
								$error = trim(strip_tags($this->upload->display_errors('', ' ')));
							}
							else
							{
								$uploaded = $this->upload->data();
								$image_info = @getimagesize($uploaded['full_path']);
								$allowed_mimes = array('image/jpeg', 'image/png', 'image/webp');
								if ($image_info === FALSE || ! isset($image_info['mime'])
									|| ! in_array($image_info['mime'], $allowed_mimes, TRUE)
									|| ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $uploaded['file_name']))
								{
									@unlink($uploaded['full_path']);
									$error = 'The uploaded file is not a supported image. Use a JPEG, PNG, or WebP photo.';
								}
								else
								{
									$existing_image = $this->Auth_model->resident_profile_image($user_id);
									$result = $this->Auth_model->save_resident_profile_photo($user_id, $uploaded['file_name']);
									if (empty($result['ok']))
									{
										@unlink($uploaded['full_path']);
										$error = isset($result['error']) ? $result['error'] : 'Could not save your profile photo.';
									}
									else
									{
										if (is_string($existing_image)
											&& preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $existing_image))
										{
											$old_image_path = $upload_dir . DIRECTORY_SEPARATOR . $existing_image;
											if (is_file($old_image_path) && ! @unlink($old_image_path))
											{
												log_message('error', 'Could not remove a previous resident profile picture after photo upload.');
											}
										}
										$this->session->set_flashdata('profile_notice', 'Your profile photo has been saved to your account.');
										$this->session->unset_userdata('profile_form_token');
										redirect('portal/profile');
										return;
									}
								}
							}
						}
					}
				}
				elseif ($action === 'profile_avatar')
				{
					$existing_image = $this->Auth_model->resident_profile_image($user_id);
					$avatar = (string) $this->input->post('profile_avatar', TRUE);
					if (isset($profile_avatars[$avatar]))
					{
						$selected_profile_avatar = $avatar;
					}
					$result = $this->Auth_model->save_resident_profile_avatar($user_id, $avatar);
					if (empty($result['ok']))
					{
						$error = isset($result['error']) ? $result['error'] : 'Could not save your profile avatar.';
					}
					else
					{
						if (is_string($existing_image)
							&& preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $existing_image))
						{
							$old_image_path = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'profile_uploads'
								. DIRECTORY_SEPARATOR . $existing_image;
							if (is_file($old_image_path) && ! @unlink($old_image_path))
							{
								log_message('error', 'Could not remove a previous resident profile picture after avatar selection.');
							}
						}
						$this->session->set_flashdata('profile_notice', 'Your avatar has been saved to your account.');
						$this->session->unset_userdata('profile_form_token');
						redirect('portal/profile');
						return;
					}
				}
				elseif ($action === 'profile')
				{
					$form_values['name'] = trim((string) $this->input->post('name', TRUE));
					$form_values['phone'] = trim((string) $this->input->post('phone', TRUE));
					$form_values['barangay'] = trim((string) $this->input->post('barangay', TRUE));
					$result = $this->Auth_model->update_resident_profile(
						$user_id,
						$form_values['name'],
						$form_values['phone'],
						$form_values['barangay']
					);
					if (empty($result['ok']))
					{
						$error = isset($result['error']) ? $result['error'] : 'Could not save your profile.';
					}
					else
					{
						$this->session->set_userdata(array(
							'auth_name' => $form_values['name'],
							'auth_phone' => $this->Auth_model->normalize_phone($form_values['phone']),
							'auth_barangay' => $form_values['barangay'],
						));
						$this->load->model('Sync_model');
						$sync = $this->Sync_model->try_auto_copy_now(FALSE);
						$this->session->set_flashdata('profile_notice', $this->profile_save_notice('Profile details updated.', $sync));
						$this->session->unset_userdata('profile_form_token');
						redirect('portal/profile');
						return;
					}
				}
				elseif ($action === 'password')
				{
					$current_password = (string) $this->input->post('current_password', FALSE);
					$new_password = (string) $this->input->post('new_password', FALSE);
					$confirm_password = (string) $this->input->post('confirm_password', FALSE);
					if ($new_password !== $confirm_password)
					{
						$error = 'The new password and confirmation do not match.';
					}
					else
					{
						$result = $this->Auth_model->change_resident_password($user_id, $current_password, $new_password);
						if (empty($result['ok']))
						{
							$error = isset($result['error']) ? $result['error'] : 'Could not update your password.';
						}
						else
						{
							$this->load->model('Sync_model');
							$sync = $this->Sync_model->try_auto_copy_now(FALSE);
							$this->session->set_flashdata('profile_notice', $this->profile_save_notice('Password updated.', $sync));
							$this->session->unset_userdata('profile_form_token');
							redirect('portal/profile');
							return;
						}
					}
				}
				else
				{
					$error = 'Choose a valid profile action and try again.';
				}
			}
		}

		$form_token = (string) $this->session->userdata('profile_form_token');
		$auth_name = (string) $this->session->userdata('auth_name');
		$auth_user = (string) $this->session->userdata('auth_user');
		$auth_phone = (string) $this->session->userdata('auth_phone');
		$auth_barangay = (string) $this->session->userdata('auth_barangay');
		if ($this->input->method(TRUE) === 'GET')
		{
			release_auth_session_lock();
		}
		$this->load->view('dash/profile', array_merge(array(
			'asset_url'  => $base . '/assets/',
			'page_title' => 'My Profile',
			'auth_name'  => $auth_name,
			'auth_user'  => $auth_user,
			'auth_phone' => $auth_phone,
			'auth_barangay' => $auth_barangay,
			'barangays' => $this->Hazard_model->barangays(),
			'profile_notice' => $notice,
			'profile_error' => $error,
			'profile_form_token' => $form_token,
			'profile_form_values' => $form_values,
			'profile_avatars' => $profile_avatars,
			'selected_profile_avatar' => $selected_profile_avatar,
			'logout_url' => site_url('auth/logout'),
			'portal_url' => site_url('portal'),
		), $this->notification_view_data()));
	}

	protected function profile_save_notice($success, $sync)
	{
		if ( ! empty($sync['online']) && ! empty($sync['ok']) && empty($sync['failed']))
		{
			return $success . ' Cloud copy synchronized.';
		}
		if (empty($sync['online']))
		{
			return $success . ' Saved locally; cloud sync will resume when a connection is available.';
		}
		return $success . ' Saved locally, but cloud sync needs attention: ' . $sync['message'];
	}

	public function help()
	{
		$auth_name = (string) $this->session->userdata('auth_name');
		release_auth_session_lock();
		$this->load->model('Monitor_model');
		$base = rtrim(base_url(), '/');
		$live = $this->Monitor_model->get_status();
		$this->load->view('dash/help', array_merge(array(
			'asset_url'  => $base . '/assets/',
			'page_title' => 'Help and How to Use',
			'auth_name'  => $auth_name,
			'monitor'    => $live['monitor'],
			'status_url' => $base . '/index.php/api/status',
			'logout_url' => site_url('auth/logout'),
			'portal_url' => site_url('portal'),
		), $this->notification_view_data()));
	}

	public function evacuation_centers()
	{
		$base = rtrim(base_url(), '/');
		$this->load->model('Evacuation_center_model');
		$this->load->model('Hazard_model');
		$this->load->model('Monitor_model');
		$live = $this->Monitor_model->get_status();
		$centers = array();
		foreach ($this->Evacuation_center_model->all() as $center)
		{
			if (empty($center['active'])) continue;
			$center['image_url'] = (isset($center['image']) && is_string($center['image'])
				&& preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $center['image']))
				? site_url('evacuation-center-image/' . $center['image'])
				: '';
			$phone = isset($center['phone']) ? preg_replace('/[^0-9+]/', '', (string) $center['phone']) : '';
			$center['phone_link'] = ($phone !== '') ? 'tel:' . $phone : '';
			$center['maps'] = 'https://www.google.com/maps/dir/?api=1&destination='
				. rawurlencode($center['latitude'] . ',' . $center['longitude']);
			$centers[] = $center;
		}

		$this->load->view('dash/evacuation_centers', array_merge(array(
			'base_url' => $base . '/',
			'asset_url' => $base . '/assets/',
			'page_title' => 'Evacuation Centers',
			'auth_name' => $this->session->userdata('auth_name'),
			'logout_url' => site_url('auth/logout'),
			'portal_url' => site_url('portal'),
			'centers' => $centers,
			'monitor' => $live['monitor'],
			'barangays' => $this->Hazard_model->barangays(),
			'resident_barangay' => (string) $this->session->userdata('auth_barangay'),
			'hazards' => array_values(array_filter($this->Hazard_model->all(), function ($hazard) {
				return ! empty($hazard['active']);
			})),
			'hazard_types' => $this->Hazard_model->types(),
		), $this->notification_view_data()));
	}

	protected function notification_view_data()
	{
		$this->load->model('Notification_model');
		$user_id = $this->Notification_model->resolve_user_id_from_session();
		$base = rtrim(base_url(), '/');

		return array(
			'notify_audience' => 'user',
			'notify_unread' => ($user_id > 0)
				? $this->Notification_model->count_unread($user_id, 'user')
				: 0,
			'notify_config' => array(
				'listUrl' => $base . '/index.php/api/notifications',
				'readUrl' => $base . '/index.php/api/notifications/read',
				'readAllUrl' => $base . '/index.php/api/notifications/read_all',
				'pushStatusUrl' => $base . '/index.php/api/notifications/push_status',
				'pushSubscriptionUrl' => $base . '/index.php/api/notifications/push_subscription',
				'serviceWorkerUrl' => $base . '/sw.js',
				'pollMs' => 10000,
			),
		);
	}
}
