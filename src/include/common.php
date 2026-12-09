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

// ImpressCMS 2.0/2.1 no longer fill the global $icmsModuleConfig, which icms_getConfig() relies on
// when it is asked for the preferences of the module that is currently loaded. Without this, every
// icms_getConfig('...', 'library') call on the module's own pages returns NULL.
if (is_object(icms::$module) && icms::$module->getVar('dirname') == LIBRARY_DIRNAME
		&& empty($GLOBALS['icmsModuleConfig']) && !empty(icms::$module->config)) {
	$GLOBALS['icmsModuleConfig'] = icms::$module->config;
}
