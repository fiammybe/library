<?php
/**
 * Common file of the module included on all pages of the module
 *
 * @copyright	Copyright Madfish (Simon Wilkinson) 2012
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since		1.0
 * @author		Madfish (Simon Wilkinson) <simon@isengard.biz>
 * @package		library
 * @version		$Id$
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");
if (!defined("LIBRARY_DIRNAME")) {
    define("LIBRARY_DIRNAME", $modversion["dirname"] = basename(dirname(__FILE__, 2)));
}

if (!defined("LIBRARY_URL")) {
    define("LIBRARY_URL", ICMS_URL."/modules/".LIBRARY_DIRNAME."/");
}

if (!defined("LIBRARY_ROOT_PATH")) {
    define("LIBRARY_ROOT_PATH", ICMS_ROOT_PATH."/modules/".LIBRARY_DIRNAME."/");
}

if (!defined("LIBRARY_IMAGES_URL")) {
    define("LIBRARY_IMAGES_URL", LIBRARY_URL."images/");
}

if (!defined("LIBRARY_ADMIN_URL")) {
    define("LIBRARY_ADMIN_URL", LIBRARY_URL."admin/");
}

// Include the common language file of the module
icms_loadLanguageFile("library", "common");

if (!function_exists('library_config')) {
	/**
	 * Module preference of Library.
	 *
	 * icms_getConfig() can answer NULL for every key while the page is served by this module, so
	 * the loaded module configuration is read first.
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
