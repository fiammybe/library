<?php
/**
 * Today page: the historical event closest to today (or to a chosen date), anniversaries,
 * the annual feast of the Holy Blood, and what comes next.
 *
 * Add ?date=YYYY-MM-DD to see the page on another day.
 *
 * @package		library
 */

include_once "header.php";
$xoopsOption["template_main"] = "library_today.html";
include_once ICMS_ROOT_PATH . "/header.php";
include_once ICMS_ROOT_PATH . '/modules/library/include/today.inc.php';

global $icmsConfig, $xoTheme;

// Which date? Default today (UTC date of the server clock), or ?date= for previews
$tz = new DateTimeZone('UTC');
$now = new DateTimeImmutable('today', $tz);
if (isset($_GET['date']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $_GET['date'], $m)
		&& checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && (int)$m[1] >= 1000 && (int)$m[1] <= 2999) {
	$now = new DateTimeImmutable($_GET['date'], $tz);
}

$library_event_handler = icms_getModuleHandler('event', 'library', 'library');
$events = $library_event_handler->getAllWithPublications();
$year = (int)$now->format('Y');

$closest = library_closest_event($events, $now);
if ($closest) {
	$icmsTpl->assign('library_today_event', library_event_for_display($closest, $year));
}

$anniversaries = [];
foreach (library_anniversaries($events, $now) as $row) {
	$anniversaries[] = library_event_for_display($row + ['diff' => library_days_between($now, $row['occurrence'])], $year);
}
$icmsTpl->assign('library_today_anniversaries', $anniversaries);

$upcoming = [];
foreach (library_upcoming_events($events, $now, 3, $closest ? $closest['event_id'] : NULL) as $row) {
	$upcoming[] = library_event_for_display($row, $year);
}
$icmsTpl->assign('library_today_upcoming', $upcoming);

// Holy Blood procession: from three weeks before to three days after Ascension Day
$ascension = library_ascension($year);
$until = library_days_between($now, $ascension);
if ($until >= -3 && $until <= 21) {
	$icmsTpl->assign('library_today_season', [
		'title' => _CO_LIBRARY_TODAY_HOLY_BLOOD,
		'label' => _CO_LIBRARY_TODAY_ASCENSION,
		'date' => library_format_date($ascension),
		'when' => library_days_label($until)]);
}

$icmsTpl->assign('library_today_date', library_format_date($now));
$icmsTpl->assign('library_today_iso', $now->format('Y-m-d'));
$icmsTpl->assign('library_today_is_real_today', !isset($_GET['date']));
$icmsTpl->assign('library_page_title', _CO_LIBRARY_TODAY);

$icms_metagen = new icms_ipf_Metagen(_CO_LIBRARY_TODAY, '', '');
$icms_metagen->createMetaTags();

$icmsTpl->assign("library_show_breadcrumb", icms::$module->config['library_show_breadcrumb']);
$icmsTpl->assign("library_module_home", '<a href="' . ICMS_URL . "/modules/"
		. icms::$module->getVar("dirname") . '/">' . icms::$module->getVar("name") . "</a>");

include_once "footer.php";
