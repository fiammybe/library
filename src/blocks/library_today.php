<?php
/**
 * "Today in history" block: the historical event closest to today and the article that covers it
 *
 * @package		library
 */

if (!defined("ICMS_ROOT_PATH")) {
	die("ICMS root path not defined");
}

/**
 * Prepare the block for display
 *
 * @param array $options (none)
 * @return array
 */
function show_today_event($options)
{
	include_once ICMS_ROOT_PATH . '/modules/library/include/common.php';
	include_once ICMS_ROOT_PATH . '/modules/library/include/today.inc.php';
	icms_loadLanguageFile('library', 'common');

	$library_event_handler = icms_getModuleHandler('event', 'library', 'library');
	$now = new DateTimeImmutable('today', new DateTimeZone('UTC'));
	$closest = library_closest_event($library_event_handler->getAllWithPublications(), $now);
	if (!$closest) {
		return [];
	}

	return ['event' => library_event_for_display($closest, (int)$now->format('Y'))];
}
