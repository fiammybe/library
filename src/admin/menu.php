<?php
/**
 * Configuring the amdin side menu for the module
 *
 * @copyright	Copyright Madfish (Simon Wilkinson) 2012
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since		1.0
 * @author		Madfish (Simon Wilkinson) <simon@isengard.biz>
 * @package		library
 * @version		$Id$
 */

global $icmsConfig;

$adminmenu[] = [
	"title" => _MI_LIBRARY_PUBLICATIONS,
	"link" => "admin/publication.php"];

$adminmenu[] = [
	"title" => _MI_LIBRARY_EVENTS,
	"link" => "admin/event.php"];

// Categories (persons, places, themes) are managed in the imtagging module
if (icms_get_module_status("imtagging")) {
	$adminmenu[] = [
	"title" => _MI_LIBRARY_CATEGORIES,
	"link" => "../imtagging/admin/category.php"];
}

$adminmenu[] = [
	"title" => _MI_LIBRARY_IMPORT,
	"link" => "admin/import.php"];

$module = icms::handler("icms_module")->getByDirname(basename(dirname(__FILE__, 2)));

$headermenu[] = [
	"title" => _CO_ICMS_GOTOMODULE,
	"link" => ICMS_URL . "/modules/" . $module->getVar("dirname") . "/"];

$headermenu[] = [
	"title" => _PREFERENCES,
	"link" => "../../system/admin.php?fct=preferences&amp;op=showmod&amp;mod=" . $module->getVar("mid")];

$headermenu[] = [
	"title" => _MI_LIBRARY_TEMPLATES,
	"link" => '../../system/admin.php?fct=tplsets&op=listtpl&tplset=' 
		. $icmsConfig['template_set'] . '&moddir=' . $module->getVar("dirname")];

$headermenu[] = [
	"title" => _CO_ICMS_UPDATE_MODULE,
	"link" => ICMS_URL . "/modules/system/admin.php?fct=modulesadmin&amp;op=update&amp;module=" . basename(dirname(__FILE__, 2))];

$headermenu[] = [
	"title" => _MODABOUT_ABOUT,
	"link" => ICMS_URL . "/modules/" . $module->getVar("dirname") . "/admin/about.php"];

$headermenu[] = [
	"title" => _MI_LIBRARY_MANUAL,
	"link" => ICMS_URL . "/modules/" . $module->getVar("dirname") . "/docs/library_manual.pdf"];

unset($module_handler);