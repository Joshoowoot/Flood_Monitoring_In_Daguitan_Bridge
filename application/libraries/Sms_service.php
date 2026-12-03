<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sms_service {
	protected $api_url = 'https://www.iprogsms.com/api/v1/sms_messages';
	protected $api_base_url = 'https://www.iprogsms.com/api/v1';

	public function should_send_automatic_alert($previous_warning_level, $monitor)
	{
		if ( ! is_array($monitor)
			|| ! isset($monitor['source'], $monitor['warning_level'])
			|| $monitor['source'] !== 'arduino'
			|| ! in_array($monitor['warning_level'], array('yellow', 'red'), TRUE))
		{
			return FALSE;
		}

		return (string) $previous_warning_level !== (string) $monitor['warning_level'];
	}

	public function build_automatic_alert_message($monitor)
	{
		if ( ! is_array($monitor)
			|| ! isset($monitor['warning_level'], $monitor['water_level_cm'], $monitor['last_updated_iso'])
			|| ! in_array($monitor['warning_level'], array('green', 'yellow', 'red'), TRUE)
			|| ! is_numeric($monitor['water_level_cm']))
		{
			return array('ok' => FALSE, 'error' => 'The current bridge status is missing valid alert details.');
		}

		$timestamp = strtotime((string) $monitor['last_updated_iso']);
		if ($timestamp === FALSE)
		{
			return array('ok' => FALSE, 'error' => 'The current bridge reading has no valid timestamp.');
		}

		if ($monitor['warning_level'] === 'red')
		{
			$alert = 'ALERT LEVEL 3 - RED WARNING';
			$guidance = 'Forced evacuation is under authorized local authorities; the 2-minute warning siren requires MDRRMO approval before automatic activation.';
		}
		elseif ($monitor['warning_level'] === 'yellow')
		{
			$alert = 'ALERT LEVEL 2 - YELLOW WARNING';
			$guidance = 'Pre-emptive evacuation for flood-prone households. Barangay loudspeaker announcements should be made.';
		}
		else
		{
			$alert = 'ALERT LEVEL 1 - GREEN WARNING';
			$guidance = 'Preparedness and monitoring required. Barangay loudspeaker announcements should be made.';
		}

		$message = 'MDRRMO DULAG: ' . $alert . ' at Daguitan Bridge. Water level: '
			. number_format((float) $monitor['water_level_cm'], 2, '.', '')
			. ' cm. ' . $guidance . ' Time: ' . date('M j, g:i A', $timestamp) . '.';
		$character_count = preg_match_all('/./us', $message, $characters);
		if ($character_count === FALSE || $character_count > 320)
		{
			return array('ok' => FALSE, 'error' => 'The generated alert message exceeds the 320-character limit.');
		}

		return array('ok' => TRUE, 'message' => $message, 'character_count' => $character_count);
	}

	public function check_connection()
	{
		$api_token = $this->get_api_token();
		if ($api_token === '')
		{
			return array('ok' => FALSE, 'error' => 'The iProg API token is not configured on the server.');
		}
		if ( ! function_exists('curl_init'))
		{
			return array('ok' => FALSE, 'error' => 'The PHP cURL extension is not enabled.');
		}

		$url = $this->api_base_url . '/account/sms_credits?' . http_build_query(
			array('api_token' => $api_token),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
		$response = $this->request_json($url);
		if ( ! $response['transport_ok'])
		{
			return array(
				'ok' => FALSE,
				'error' => 'Could not connect to the iProg SMS API'
					. ($response['curl_error'] !== '' ? ': ' . $this->redact($response['curl_error'], $api_token) : '.'),
			);
		}
		if ($response['http_code'] < 200 || $response['http_code'] >= 300)
		{
			return array(
				'ok' => FALSE,
				'error' => $this->response_error(
					$response['decoded'],
					$api_token,
					'iProg returned HTTP ' . $response['http_code'] . '.'
				),
			);
		}

		$decoded = $response['decoded'];
		if ( ! $this->is_provider_success($decoded)
			|| ! isset($decoded['data']['load_balance'])
			|| ! is_numeric($decoded['data']['load_balance']))
		{
			return array(
				'ok' => FALSE,
				'error' => $this->response_error(
					$decoded,
					$api_token,
					'iProg did not confirm the account connection. Check the API token and account status.'
				),
			);
		}

		return array(
			'ok' => TRUE,
			'balance' => (float) $decoded['data']['load_balance'],
		);
	}

	public function has_sender_name_configured()
	{
		return $this->get_sender_name() !== '';
	}

	public function send_broadcast($recipients, $message)
	{
		if ( ! is_array($recipients) || empty($recipients))
		{
			return array('ok' => FALSE, 'queued' => 0, 'not_queued' => 0, 'total' => 0, 'results' => array(), 'error' => 'No resident phone numbers were provided.');
		}
		if ( ! is_string($message) || trim($message) === '')
		{
			return array('ok' => FALSE, 'queued' => 0, 'not_queued' => count($recipients), 'total' => count($recipients), 'results' => array(), 'error' => 'The SMS message is empty.');
		}

		$api_token = $this->get_api_token();
		if ($api_token === '')
		{
			return array(
				'ok' => FALSE,
				'queued' => 0,
				'not_queued' => count($recipients),
				'total' => count($recipients),
				'results' => array(),
				'error' => 'SMS cannot be sent because the iProg API token is not configured on the server.',
			);
		}
		if ( ! function_exists('curl_init'))
		{
			return array('ok' => FALSE, 'queued' => 0, 'not_queued' => count($recipients), 'total' => count($recipients), 'results' => array(), 'error' => 'SMS cannot be sent because the PHP cURL extension is not enabled.');
		}

		$total = count($recipients);
		$queued = 0;
		$results = array();
		$valid_recipients = array();
		foreach ($recipients as $index => $recipient)
		{
			$recipient = is_array($recipient) ? $recipient : array();
			$phone = $this->normalize_phone(isset($recipient['phone']) ? $recipient['phone'] : '');
			$name = isset($recipient['name']) ? (string) $recipient['name'] : '';
			if ($phone === '')
			{
				$results[$index] = array(
					'name' => $name,
					'phone' => '',
					'ok' => FALSE,
					'message_id' => '',
					'error' => 'Invalid Philippine mobile number. Use a valid 09XXXXXXXXX or +639XXXXXXXXX number.',
				);
				continue;
			}

			$valid_recipients[$index] = array('name' => $name, 'phone' => $phone);
		}

		// iProg's shared sender does not support Smart/TNT. For an individual
		// send, check the network before submitting so the admin gets a useful
		// explanation instead of a generic gateway rejection.
		if (count($valid_recipients) === 1 && ! $this->custom_sender_enabled())
		{
			$index = key($valid_recipients);
			$recipient = reset($valid_recipients);
			$network = $this->detect_network($recipient['phone'], $api_token);
			if (isset($network['is_smart_tnt']) && $network['is_smart_tnt'])
			{
				$results[$index] = array(
					'name' => $recipient['name'],
					'phone' => $recipient['phone'],
					'ok' => FALSE,
					'message_id' => '',
					'error' => 'This number is on Smart/TNT. iProg shared senders do not support Smart/TNT; request and configure an approved custom sender name and supported route before sending.',
				);
				unset($valid_recipients[$index]);
			}
		}

		if ( ! empty($valid_recipients))
		{
			$is_bulk = count($valid_recipients) > 1;
			$phones = array();
			foreach ($valid_recipients as $recipient)
			{
				$phones[] = $recipient['phone'];
			}

			$payload = array(
				'api_token' => $api_token,
				'phone_number' => implode(',', $phones),
				'message' => $message,
			);
			$sender_name = $this->get_sender_name();
			if ($sender_name !== '')
			{
				$payload['sender_name'] = $sender_name;
			}
			$url = $is_bulk ? $this->api_url . '/send_bulk' : $this->api_url;
			$response = $this->request_json($url, $payload);
			$decoded = $response['decoded'];
			$api_ok = $response['transport_ok']
				&& $response['http_code'] >= 200
				&& $response['http_code'] < 300
				&& $this->is_provider_success($decoded);
			$result_error = '';
			if ( ! $response['transport_ok'])
			{
				$result_error = 'Could not connect to the iProg SMS API'
					. ($response['curl_error'] !== '' ? ': ' . $this->redact($response['curl_error'], $api_token) : '.');
			}
			elseif ($response['http_code'] < 200 || $response['http_code'] >= 300)
			{
				$provider_error = $this->response_error(
					$decoded,
					$api_token,
					''
				);
				$result_error = 'iProg returned HTTP ' . $response['http_code']
					. ($provider_error !== '' ? ': ' . $provider_error : '.');
			}
			elseif ( ! $api_ok)
			{
				$result_error = $this->response_error(
					$decoded,
					$api_token,
					'iProg did not confirm that the message was queued. Check the API token, account credits, and recipient number.'
				);
			}

			$message_ids = array();
			if ($api_ok && is_array($decoded))
			{
				if ($is_bulk && isset($decoded['message_ids']))
				{
					if (is_array($decoded['message_ids']))
					{
						$message_ids = array_values($decoded['message_ids']);
					}
					elseif (is_scalar($decoded['message_ids']))
					{
						$message_ids = array_map('trim', explode(',', (string) $decoded['message_ids']));
					}
				}
				elseif ( ! $is_bulk && isset($decoded['message_id']) && is_scalar($decoded['message_id']))
				{
					$message_ids[] = (string) $decoded['message_id'];
				}
			}

			$message_index = 0;
			foreach ($valid_recipients as $index => $recipient)
			{
				$message_id = isset($message_ids[$message_index]) && is_scalar($message_ids[$message_index])
					? trim((string) $message_ids[$message_index])
					: '';
				$results[$index] = array(
					'name' => $recipient['name'],
					'phone' => $recipient['phone'],
					'ok' => $api_ok,
					'message_id' => $message_id,
					'error' => $result_error,
				);
				if ($api_ok)
				{
					$queued++;
				}
				$message_index++;
			}
		}

		ksort($results);
		$results = array_values($results);
		$not_queued = $total - $queued;
		return array(
			'ok' => $queued === $total && $total > 0,
			'queued' => $queued,
			'not_queued' => $not_queued,
			'total' => $total,
			'results' => $results,
			'error' => $not_queued > 0 ? $queued . ' of ' . $total . ' SMS messages were accepted into the iProg queue; ' . $not_queued . ' recipient(s) were not queued because of validation or submission errors.' : '',
		);
	}

	public function check_delivery_status($message_id)
	{
		$message_id = is_string($message_id) ? trim($message_id) : '';
		if ($message_id === '' || ! preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $message_id))
		{
			return array('ok' => FALSE, 'error' => 'The iProg message reference is invalid.');
		}

		$api_token = $this->get_api_token();
		if ($api_token === '')
		{
			return array('ok' => FALSE, 'error' => 'The iProg API token is not configured on the server.');
		}
		if ( ! function_exists('curl_init'))
		{
			return array('ok' => FALSE, 'error' => 'The PHP cURL extension is not enabled.');
		}

		$url = $this->api_base_url . '/sms_messages/status?' . http_build_query(
			array('api_token' => $api_token, 'message_id' => $message_id),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
		$response = $this->request_json($url);
		if ( ! $response['transport_ok'])
		{
			return array(
				'ok' => FALSE,
				'error' => 'Could not check the iProg message status'
					. ($response['curl_error'] !== '' ? ': ' . $this->redact($response['curl_error'], $api_token) : '.'),
			);
		}
		if ($response['http_code'] < 200 || $response['http_code'] >= 300)
		{
			return array(
				'ok' => FALSE,
				'error' => $this->response_error(
					$response['decoded'],
					$api_token,
					'iProg returned HTTP ' . $response['http_code'] . ' while checking message status.'
				),
			);
		}

		$decoded = $response['decoded'];
		$message_status = is_array($decoded) && isset($decoded['message_status']) && is_scalar($decoded['message_status'])
			? trim((string) $decoded['message_status'])
			: '';
		if ( ! $this->is_provider_success($decoded))
		{
			return array(
				'ok' => FALSE,
				'error' => $this->response_error(
					$decoded,
					$api_token,
					'iProg did not return a message delivery status.'
				),
			);
		}
		if ($message_status === '' || strlen($message_status) > 40 || ! preg_match('/^[A-Za-z0-9 _-]+$/D', $message_status))
		{
			return array(
				'ok' => FALSE,
				'error' => 'iProg accepted the status check but returned no usable message delivery status.',
			);
		}

		return array(
			'ok' => TRUE,
			'message_id' => $message_id,
			'message_status' => $message_status,
			'delivery_status' => $this->normalize_delivery_status($message_status),
			'provider_detail' => $this->delivery_status_detail($decoded, $api_token),
		);
	}

	protected function get_api_token()
	{
		$api_token = trim((string) getenv('IPROG_API_TOKEN'));
		if ($api_token === '')
		{
			$api_token = trim((string) getenv('IPROG_SMS_API_TOKEN'));
		}
		if ($api_token === '' && function_exists('get_instance'))
		{
			$CI =& get_instance();
			$CI->config->load('sms_credentials', TRUE);
			$api_token = trim((string) $CI->config->item('api_token', 'sms_credentials'));
		}
		return $api_token;
	}

	protected function custom_sender_enabled()
	{
		$configured = getenv('IPROG_CUSTOM_SENDER_APPROVED');
		if ($configured !== FALSE)
		{
			return in_array(strtolower(trim((string) $configured)), array('1', 'true', 'yes'), TRUE);
		}

		if (function_exists('get_instance'))
		{
			$CI =& get_instance();
			$CI->config->load('sms_credentials', TRUE);
			return ! empty($CI->config->item('custom_sender_approved', 'sms_credentials'));
		}

		return FALSE;
	}

	protected function detect_network($phone, $api_token)
	{
		$response = $this->request_json(
			'https://www.iprogsms.com/api/v1/phone_numbers/detect',
			array('api_token' => $api_token, 'phone_number' => $phone)
		);
		if ( ! $response['transport_ok'] || $response['http_code'] < 200 || $response['http_code'] >= 300)
		{
			return array();
		}

		$decoded = $response['decoded'];
		if ( ! is_array($decoded) || ! isset($decoded['data']) || ! is_array($decoded['data']))
		{
			return array();
		}

		return array(
			'is_smart_tnt' => ! empty($decoded['data']['is_smart_tnt'])
				|| (isset($decoded['data']['network']) && in_array(strtolower((string) $decoded['data']['network']), array('smart', 'tnt', 'smart/tnt'), TRUE)),
		);
	}

	protected function get_sender_name()
	{
		$sender_name = trim((string) getenv('IPROG_SMS_SENDER_NAME'));
		if ($sender_name === '' && function_exists('get_instance'))
		{
			$CI =& get_instance();
			$CI->config->load('sms_credentials', TRUE);
			$sender_name = trim((string) $CI->config->item('sender_name', 'sms_credentials'));
		}
		return $sender_name;
	}

	protected function normalize_delivery_status($message_status)
	{
		$status = strtolower(trim(preg_replace('/\s+/', ' ', (string) $message_status)));
		$status_map = array(
			'queued' => 'queued',
			'queue' => 'queued',
			'accepted' => 'queued',
			'pending' => 'processing',
			'processing' => 'processing',
			'sending' => 'processing',
			'in progress' => 'processing',
			'sent' => 'sent',
			'submitted' => 'sent',
			'completed' => 'sent',
			'delivered' => 'delivered',
			'failed' => 'failed',
			'failure' => 'failed',
			'delivery failed' => 'failed',
			'rejected' => 'failed',
		);
		return isset($status_map[$status]) ? $status_map[$status] : 'unknown';
	}

	protected function delivery_status_detail($decoded, $api_token)
	{
		if ( ! is_array($decoded))
		{
			return '';
		}

		$containers = array($decoded);
		if (isset($decoded['data']) && is_array($decoded['data']))
		{
			$containers[] = $decoded['data'];
		}
		foreach ($containers as $container)
		{
			foreach (array('failure_reason', 'delivery_error', 'reason', 'error') as $key)
			{
				if (isset($container[$key]) && is_scalar($container[$key]))
				{
					$detail = trim(preg_replace('/[\r\n\t]+/', ' ', (string) $container[$key]));
					if ($detail !== '')
					{
						$detail = $this->redact($detail, $api_token);
						if (preg_match('/.{0,300}/us', $detail, $matches))
						{
							return $matches[0];
						}
					}
				}
			}
		}
		return '';
	}

	protected function request_json($url, $payload = NULL)
	{
		$encoded_payload = NULL;
		if ($payload !== NULL)
		{
			$encoded_payload = json_encode($payload, JSON_UNESCAPED_UNICODE);
			if ($encoded_payload === FALSE)
			{
				return array(
					'transport_ok' => FALSE,
					'http_code' => 0,
					'decoded' => NULL,
					'curl_error' => 'Could not encode the SMS API request as JSON.',
				);
			}
		}

		$ch = curl_init($url);
		if ($ch === FALSE)
		{
			return array(
				'transport_ok' => FALSE,
				'http_code' => 0,
				'decoded' => NULL,
				'curl_error' => 'Could not initialize the HTTPS request.',
			);
		}

		$options = array(
			CURLOPT_RETURNTRANSFER => TRUE,
			CURLOPT_CONNECTTIMEOUT => 8,
			CURLOPT_TIMEOUT => 20,
			CURLOPT_SSL_VERIFYPEER => TRUE,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_HTTPHEADER => array('Accept: application/json'),
			CURLOPT_USERAGENT => 'DaguitanFloodMonitor/1.0',
		);
		if ($encoded_payload !== NULL)
		{
			$options[CURLOPT_POST] = TRUE;
			$options[CURLOPT_POSTFIELDS] = $encoded_payload;
			$options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json; charset=UTF-8';
		}
		else
		{
			$options[CURLOPT_HTTPGET] = TRUE;
		}

		if ( ! curl_setopt_array($ch, $options))
		{
			curl_close($ch);
			return array(
				'transport_ok' => FALSE,
				'http_code' => 0,
				'decoded' => NULL,
				'curl_error' => 'Could not configure the HTTPS request.',
			);
		}

		$body = curl_exec($ch);
		$http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		return array(
			'transport_ok' => $body !== FALSE,
			'http_code' => $http_code,
			'decoded' => is_string($body) ? json_decode($body, TRUE) : NULL,
			'curl_error' => (string) $curl_error,
		);
	}

	protected function is_provider_success($decoded)
	{
		if ( ! is_array($decoded) || ! isset($decoded['status']) || ! is_scalar($decoded['status']))
		{
			return FALSE;
		}
		$status = strtolower(trim((string) $decoded['status']));
		return $status === '200' || $status === 'success';
	}

	protected function response_error($decoded, $api_token, $fallback)
	{
		$message = '';
		if (is_array($decoded))
		{
			foreach (array('message', 'error') as $key)
			{
				if (isset($decoded[$key]) && is_scalar($decoded[$key]))
				{
					$message = trim((string) $decoded[$key]);
					if ($message !== '')
					{
						break;
					}
				}
			}
		}
		if ($message === '')
		{
			return $fallback;
		}
		$message = $this->redact($message, $api_token);
		if (preg_match('/.{0,300}/us', $message, $matches))
		{
			$message = $matches[0];
		}
		return $message;
	}

	protected function redact($message, $api_token)
	{
		return $api_token !== '' ? str_replace($api_token, '[redacted]', (string) $message) : (string) $message;
	}

	protected function normalize_phone($phone)
	{
		$digits = preg_replace('/\D+/', '', (string) $phone);
		if (preg_match('/^09\d{9}$/', $digits))
		{
			return $digits;
		}
		if (preg_match('/^639\d{9}$/', $digits))
		{
			return '0' . substr($digits, 2);
		}
		return '';
	}
}
