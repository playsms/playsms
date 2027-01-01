<?php

/**
 * This file is part of playSMS.
 *
 * playSMS is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * playSMS is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with playSMS. If not, see <http://www.gnu.org/licenses/>.
 */
defined('_SECURE_') or die('Forbidden');

/**
 * Build payload for Faraz SMS simple SMS endpoint (POST /ws/v1/sms/simple).
 *
 * @param string $line_number Sender line number
 * @param string $text SMS message body
 * @param array $recipients List of recipient mobile numbers
 * @param string $number_format Optional number format (e.g. e164, national)
 * @return array
 */
function farazsms_build_simple_payload($line_number, $text, array $recipients, $number_format = 'e164')
{
	$payload = [
		'line_number' => (string) $line_number,
		'text' => (string) $text,
		'recipients' => array_values($recipients),
	];
	if ($number_format !== '') {
		$payload['number_format'] = (string) $number_format;
	}

	return $payload;
}

/**
 * Build payload for Faraz SMS pattern/OTP endpoint (POST /ws/v1/sms/pattern).
 *
 * @param string $code Approved pattern code
 * @param array $attributes Key-value map of pattern variables
 * @param string $recipient Recipient mobile number
 * @param string $line_number Sender line number
 * @param string $number_format Optional number format (e.g. e164, national)
 * @return array
 */
function farazsms_build_pattern_payload($code, array $attributes, $recipient, $line_number, $number_format = 'e164')
{
	$payload = [
		'code' => (string) $code,
		'attributes' => $attributes,
		'recipient' => (string) $recipient,
		'line_number' => (string) $line_number,
	];
	if ($number_format !== '') {
		$payload['number_format'] = (string) $number_format;
	}

	return $payload;
}

/**
 * Execute an authenticated JSON POST request to the Faraz SMS REST API.
 *
 * @param string $endpoint Full endpoint URL
 * @param string $api_key Faraz SMS Api-Key header value
 * @param array $payload Request body
 * @return array ['http_code' => int, 'body' => string, 'error' => string]
 */
function farazsms_http_post($endpoint, $api_key, array $payload)
{
	$json = json_encode($payload, JSON_UNESCAPED_UNICODE);
	if ($json === false) {
		return ['http_code' => 0, 'body' => '', 'error' => 'Failed to encode JSON payload'];
	}

	$ch = curl_init($endpoint);
	curl_setopt_array($ch, [
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => $json,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_HTTPHEADER => [
			'Api-Key: ' . $api_key,
			'Content-Type: application/json',
			'Accept: application/json',
		],
	]);

	$body = curl_exec($ch);
	$http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$error = curl_error($ch);
	curl_close($ch);

	return [
		'http_code' => $http_code,
		'body' => is_string($body) ? $body : '',
		'error' => $error,
	];
}

/**
 * Send a pattern/OTP SMS via Faraz SMS (POST /ws/v1/sms/pattern).
 *
 * @param string $code Approved pattern code
 * @param array $attributes Pattern variable key-value map
 * @param string $recipient Recipient mobile number
 * @param string $line_number Sender line number
 * @param string $api_key Faraz SMS Api-Key
 * @param string $base_url API base URL (default: https://api.farazsms.com)
 * @param string $number_format Number format (default: e164)
 * @return array HTTP response array
 */
function farazsms_send_pattern($code, array $attributes, $recipient, $line_number, $api_key, $base_url = 'https://api.farazsms.com', $number_format = 'e164')
{
	$endpoint = rtrim($base_url, '/') . '/ws/v1/sms/pattern';
	$payload = farazsms_build_pattern_payload($code, $attributes, $recipient, $line_number, $number_format);

	return farazsms_http_post($endpoint, $api_key, $payload);
}

/**
 * Hook sendsms() called by daemon sendsmsd.
 *
 * @param string $smsc Selected SMSC
 * @param string $sms_sender SMS sender ID
 * @param string $sms_footer SMS message footer
 * @param string $sms_to Mobile phone number
 * @param string $sms_msg SMS message
 * @param int $uid User ID
 * @param int $gpid Group phonebook ID
 * @param int $smslog_id SMS Log ID
 * @param string $sms_type Type of SMS
 * @param int $unicode Indicate that the SMS message is in unicode
 * @return bool true if delivery successful
 */
function farazsms_hook_sendsms($smsc, $sms_sender, $sms_footer, $sms_to, $sms_msg, $uid = 0, $gpid = 0, $smslog_id = 0, $sms_type = 'text', $unicode = 0)
{
	global $plugin_config;

	// override $plugin_config by $plugin_config from selected SMSC
	$plugin_config = gateway_apply_smsc_config($smsc, $plugin_config);

	$module_sender = isset($plugin_config['farazsms']['module_sender']) && core_sanitize_sender($plugin_config['farazsms']['module_sender'])
		? core_sanitize_sender($plugin_config['farazsms']['module_sender']) : '';
	$sms_sender = $module_sender ?: core_sanitize_sender($sms_sender);
	$sms_to = core_sanitize_mobile($sms_to);
	$sms_footer = core_sanitize_footer($sms_footer);
	$sms_msg = stripslashes($sms_msg . $sms_footer);

	$api_url = isset($plugin_config['farazsms']['url']) && $plugin_config['farazsms']['url']
		? rtrim($plugin_config['farazsms']['url'], '/')
		: 'https://api.farazsms.com';
	$api_key = isset($plugin_config['farazsms']['api_key']) ? trim($plugin_config['farazsms']['api_key']) : '';
	$number_format = isset($plugin_config['farazsms']['number_format']) ? trim($plugin_config['farazsms']['number_format']) : 'e164';

	_log("enter smsc:" . $smsc . " smslog_id:" . $smslog_id . " uid:" . $uid . " from:" . $sms_sender . " to:" . $sms_to, 3, "farazsms_hook_sendsms");

	if ($sms_sender && $sms_to && $sms_msg && $api_key) {
		$endpoint = $api_url . '/ws/v1/sms/simple';
		$payload = farazsms_build_simple_payload($sms_sender, $sms_msg, [$sms_to], $number_format);

		_log("send url:[" . $endpoint . "]", 3, "farazsms_hook_sendsms");

		$result = farazsms_http_post($endpoint, $api_key, $payload);

		if ($result['error'] === '' && $result['http_code'] >= 200 && $result['http_code'] < 300) {
			$decoded = json_decode($result['body'], true);
			$remote_id = 0;
			if (is_array($decoded)) {
				if (isset($decoded['data']['message_id'])) {
					$remote_id = (string) $decoded['data']['message_id'];
				} elseif (isset($decoded['message_id'])) {
					$remote_id = (string) $decoded['message_id'];
				} elseif (isset($decoded['data']['id'])) {
					$remote_id = (string) $decoded['data']['id'];
				}
			}

			_log("sent smslog_id:" . $smslog_id . " remote_id:" . $remote_id . " smsc:" . $smsc, 2, "farazsms_hook_sendsms");
			if ($remote_id && dba_update(_DB_PREF_ . '_tblSMSOutgoing', ['remote_id' => $remote_id], ['smslog_id' => $smslog_id, 'flag_deleted' => 0])) {
				$p_status = 1;
				dlr($smslog_id, $uid, $p_status);
			} else {
				$p_status = 0;
				dlr($smslog_id, $uid, $p_status);
			}

			return true;
		}

		_log("failed smslog_id:" . $smslog_id . " http_code:" . $result['http_code'] . " error:[" . $result['error'] . "] response:[" . $result['body'] . "] smsc:" . $smsc, 2, "farazsms_hook_sendsms");
	} else {
		_log("failed smslog_id:" . $smslog_id . " missing required config or message parameters smsc:" . $smsc, 2, "farazsms_hook_sendsms");
	}

	$p_status = 2;
	dlr($smslog_id, $uid, $p_status);

	return false;
}
