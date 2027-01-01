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

// gateway configuration in registry
$reg = gateway_get_registry('farazsms');

// plugin configuration
$plugin_config['farazsms'] = [
	'name' => 'farazsms',
	'default_url' => 'https://api.farazsms.com',
	'url' => isset($reg['url']) && $reg['url'] ? rtrim($reg['url'], '/') : 'https://api.farazsms.com',
	'api_key' => isset($reg['api_key']) && $reg['api_key'] ? $reg['api_key'] : '',
	'module_sender' => isset($reg['module_sender']) ? $reg['module_sender'] : '',
	'number_format' => isset($reg['number_format']) && $reg['number_format'] ? $reg['number_format'] : 'e164',
	'datetime_timezone' => isset($reg['datetime_timezone']) ? $reg['datetime_timezone'] : '',
];

// smsc configuration
$plugin_config['farazsms']['_smsc_config_'] = [
	'url' => _('Faraz SMS API base URL'),
	'api_key' => _('API key'),
	'module_sender' => _('Module sender ID'),
	'number_format' => _('Number format'),
	'datetime_timezone' => _('Module timezone')
];
