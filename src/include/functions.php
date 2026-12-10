<?php
/**
 * Helper functions of the Library module. Loaded by include/common.php and by the classes, because
 * ImpressCMS can load a class (for example from the search) without running common.php.
 *
 * @package		library
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

if (!function_exists('library_config')) {
	/**
	 * Module preference of Library. icms_getConfig() can answer NULL for every key while the page is
	 * served by this module, so read the loaded module configuration first.
	 *
	 * @param string $key preference name
	 * @return mixed
	 */
	function library_config($key)
	{
		if (is_object(icms::$module) && icms::$module->getVar('dirname') == 'library'
				&& isset(icms::$module->config[$key])) {
			return icms::$module->config[$key];
		}

		return icms_getConfig($key, 'library');
	}
}
