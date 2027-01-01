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

if (!auth_isadmin()) {
	auth_block();
}

include $core_config['apps_path']['plug'] . "/gateway/farazsms/config.php";

switch (_OP_) {
	case "manage":
		$tpl = [
			'name' => 'farazsms',
			'vars' => [
				'DIALOG_DISPLAY' => _dialog(),
				'Manage' => _('Manage'),
				'Gateway' => _('Gateway'),
				'Faraz SMS API base URL' => _mandatory(_('Faraz SMS API base URL')),
				'API key' => _('API key'),
				'Module sender ID' => _('Module sender ID'),
				'Number format' => _('Number format'),
				'Module timezone' => _('Module timezone'),
				'Save' => _('Save'),
				'Notes' => _('Notes'),
				'HINT_API_URL' => _hint(_('Default: https://api.farazsms.com')),
				'HINT_API_KEY' => _hint(_('Fill to set or change your Faraz SMS Api-Key')),
				'HINT_MODULE_SENDER' => _hint(_('Dedicated or shared Faraz SMS line number (e.g. 3000505)')),
				'HINT_NUMBER_FORMAT' => _hint(_('Phone number format sent to API (e.g. e164 or national)')),
				'HINT_TIMEZONE' => _hint(_('Eg: +0330 for Asia/Tehran or +0400 for UTC+4')),
				'DOCS_NOTE' => _('API documentation: https://docs.farazsms.com'),
				'BUTTON_BACK' => _back('index.php?app=main&inc=core_gateway&op=gateway_list'),
				'gateway_name' => $plugin_config['farazsms']['name'],
				'url' => $plugin_config['farazsms']['url'],
				'module_sender' => $plugin_config['farazsms']['module_sender'],
				'number_format' => $plugin_config['farazsms']['number_format'],
				'datetime_timezone' => $plugin_config['farazsms']['datetime_timezone']
			]
		];
		_p(tpl_apply($tpl));
		break;

	case "manage_save":
		$url = isset($_REQUEST['url']) && trim($_REQUEST['url']) ? rtrim(trim($_REQUEST['url']), '/') : $plugin_config['farazsms']['default_url'];
		$api_key = isset($_REQUEST['api_key']) ? trim($_REQUEST['api_key']) : '';
		$module_sender = isset($_REQUEST['module_sender']) ? core_sanitize_sender($_REQUEST['module_sender']) : '';
		$number_format = isset($_REQUEST['number_format']) && trim($_REQUEST['number_format']) ? trim($_REQUEST['number_format']) : 'e164';
		$datetime_timezone = isset($_REQUEST['datetime_timezone']) ? trim($_REQUEST['datetime_timezone']) : '';

		if ($url) {
			$items = [
				'url' => $url,
				'module_sender' => $module_sender,
				'number_format' => $number_format,
				'datetime_timezone' => $datetime_timezone
			];
			if ($api_key !== '') {
				$items['api_key'] = $api_key;
			}
			if (registry_update(0, 'gateway', 'farazsms', $items)) {
				$_SESSION['dialog']['info'][] = _('Gateway module configurations has been saved');
			} else {
				$_SESSION['dialog']['danger'][] = _('Fail to save gateway module configurations');
			}
		} else {
			$_SESSION['dialog']['danger'][] = _('All mandatory fields must be filled');
		}
		header("Location: " . _u('index.php?app=main&inc=gateway_farazsms&op=manage'));
		exit();
}
