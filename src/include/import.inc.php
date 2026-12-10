<?php
/**
 * Helpers for importing articles from the CSV saved by the fill-in sheet
 * (themes/historian/mockups/invulblad.html).
 *
 * @package		library
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

/** Columns the importer understands (CSV header => meaning). Others are reported as ignored. */
function library_import_known_columns()
{
	return ['title', 'subtitle', 'authors', 'language', 'venue', 'issue', 'year', 'pages', 'publisher',
		'from', 'to', 'dates', 'people', 'places', 'themes', 'summary', 'why', 'sources', 'related',
		'recurring', 'current', 'copy', 'rights', 'permission', 'scanned'];
}

/**
 * Maps a free-text answer of the fill-in sheet to a stored key
 */
function library_import_map($value, array $map, $default = '')
{
	$value = mb_strtolower(trim($value));
	foreach ($map as $needle => $key) {
		if ($value !== '' && mb_strpos($value, $needle) !== FALSE) {
			return $key;
		}
	}

	return $default;
}

/**
 * Splits a comma separated list, dropping empty items and duplicates
 */
function library_import_list($value)
{
	$items = array_filter(array_map('trim', preg_split('/[,;|]/', (string)$value)), 'strlen');

	return array_values(array_unique($items));
}

/**
 * Parses "1482-03-27: text | ????-05-06: text" into event arrays
 */
function library_import_events($value)
{
	$events = [];
	foreach (array_filter(array_map('trim', explode('|', (string)$value)), 'strlen') as $part) {
		if (preg_match('/^(\d{4}|\?{4})-(\d{2})-(\d{2})\s*:\s*(.*)$/u', $part, $m)
				&& (int)$m[2] >= 1 && (int)$m[2] <= 12 && (int)$m[3] >= 1
				&& (int)$m[3] <= cal_days_in_month(CAL_GREGORIAN, (int)$m[2], 2000)) {
			$events[] = ['year' => ctype_digit($m[1]) ? (int)$m[1] : 0, 'month' => (int)$m[2], 'day' => (int)$m[3],
				'description' => trim($m[4]) !== '' ? trim($m[4]) : '-'];
		}
	}

	return $events;
}

/**
 * Parses the uploaded CSV (separator ';', UTF-8 with or without BOM)
 *
 * @param string $path
 * @return array ['rows' => array, 'ignored' => array, 'error' => string]
 */
function library_import_parse_csv($path)
{
	$result = ['rows' => [], 'ignored' => [], 'error' => ''];
	$handle = fopen($path, 'r');
	if (!$handle) {
		$result['error'] = 'The file could not be read.';
		return $result;
	}
	// Skip a UTF-8 byte order mark: it would stick to the first (quoted) header field
	if (fread($handle, 3) !== "\xEF\xBB\xBF") {
		rewind($handle);
	}
	$header = fgetcsv($handle, 0, ';', '"', '');
	if (!$header) {
		$result['error'] = 'The file is empty.';
		return $result;
	}
	$header = array_map('trim', $header);
	if (!in_array('title', $header, TRUE)) {
		$result['error'] = 'No "title" column found. Is this the CSV saved from the fill-in sheet?';
		return $result;
	}
	$result['ignored'] = array_values(array_diff($header, library_import_known_columns()));

	$rights_map = ['auteur' => 'author', 'author' => 'author', 'uitgever' => 'publisher', 'publisher' => 'publisher',
		'vereniging' => 'society', 'society' => 'society'];
	$permission_map = ['auteur beslist' => 'author', 'toestemming' => 'granted', 'na een' => 'later', 'nee' => 'no'];
	$copy_map = ['origineel' => 'original', 'overdruk' => 'offprint', 'digitaal' => 'digital',
		'kopie' => 'photocopy', 'geen exemplaar' => 'none'];
	$language_map = ['nederlands' => 'nl', 'engels' => 'en', 'frans' => 'fr', 'duits' => 'de', 'latijn' => 'la'];

	while (($line = fgetcsv($handle, 0, ';', '"', '')) !== FALSE) {
		if (count($line) === 1 && trim($line[0]) === '') {
			continue;
		}
		$line = array_pad($line, count($header), '');
		$r = array_combine($header, array_slice($line, 0, count($header)));
		if (trim($r['title'] ?? '') === '') {
			continue;
		}
		$result['rows'][] = [
			'title' => trim($r['title']),
			'subtitle' => trim($r['subtitle'] ?? ''),
			'creator' => trim($r['authors'] ?? ''),
			'language' => library_import_map($r['language'] ?? '', $language_map),
			'venue' => trim($r['venue'] ?? ''),
			'issue' => trim($r['issue'] ?? ''),
			'year' => (int)($r['year'] ?? 0),
			'pages' => trim($r['pages'] ?? ''),
			'publisher' => trim($r['publisher'] ?? ''),
			'period_from' => (int)($r['from'] ?? 0),
			'period_to' => (int)($r['to'] ?? 0),
			'events' => library_import_events($r['dates'] ?? ''),
			'people' => library_import_list($r['people'] ?? ''),
			'places' => library_import_list($r['places'] ?? ''),
			'themes' => library_import_list($r['themes'] ?? ''),
			'description' => trim($r['summary'] ?? ''),
			'why' => trim($r['why'] ?? ''),
			'sources' => trim($r['sources'] ?? ''),
			'related' => trim($r['related'] ?? ''),
			'recurring' => trim($r['recurring'] ?? ''),
			'current_note' => trim($r['current'] ?? ''),
			'copy_status' => library_import_map($r['copy'] ?? '', $copy_map),
			'rights' => library_import_map($r['rights'] ?? '', $rights_map, trim($r['rights'] ?? '') === '' ? '' : 'unknown'),
			'permission' => library_import_map($r['permission'] ?? '', $permission_map),
			'scanned' => mb_strtolower(trim($r['scanned'] ?? '')) === 'ja' || mb_strtolower(trim($r['scanned'] ?? '')) === 'yes' ? 1 : 0];
	}
	fclose($handle);

	return $result;
}

/**
 * Does an article with this title (and year) already exist?
 */
function library_import_exists(array $row, $publication_handler)
{
	$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('title', $row['title']));
	foreach ($publication_handler->getObjects($criteria) as $existing) {
		$timestamp = (int)$existing->getVar('date', 'e');
		if (!$row['year'] || !$timestamp || (int)date('Y', $timestamp) === (int)$row['year']) {
			return TRUE;
		}
	}

	return FALSE;
}

/**
 * Finds or creates an imtagging category by title under a parent (0 = top level)
 *
 * @return int category id
 */
function library_import_category($title, $parent_id, &$created)
{
	static $cache = [];
	$key = $parent_id . '|' . mb_strtolower($title);
	if (isset($cache[$key])) {
		return $cache[$key];
	}
	$handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
	$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('category_title', $title));
	$criteria->add(new icms_db_criteria_Item('category_pid', (int)$parent_id));
	$found = $handler->getObjects($criteria);
	if ($found) {
		return $cache[$key] = (int)$found[0]->getVar('category_id', 'e');
	}
	$obj = $handler->create();
	$obj->setVar('category_title', $title);
	$obj->setVar('category_pid', (int)$parent_id);
	if ($handler->insert($obj, TRUE)) {
		$created++;
		return $cache[$key] = (int)$obj->getVar('category_id', 'e');
	}

	return 0;
}

/**
 * Creates the publications, events and category links for the parsed rows
 *
 * @return array counts and errors
 */
function library_import_rows(array $rows, $publication_handler)
{
	$report = ['created' => 0, 'skipped' => 0, 'events' => 0, 'categories' => 0, 'errors' => []];
	$event_handler = icms_getModuleHandler('event', 'library', 'library');
	$use_categories = icms_get_module_status("imtagging");
	if ($use_categories) {
		$link_handler = icms_getModuleHandler('category_link', 'imtagging', 'imtagging');
		$roots = [
			'people' => library_import_category('Persons', 0, $report['categories']),
			'places' => library_import_category('Places', 0, $report['categories']),
			'themes' => library_import_category('Themes', 0, $report['categories'])];
	}
	// Format is a required field; use the pdf mimetype if the module allows it
	$format_id = 0;
	foreach ($publication_handler->getFormatOptions() as $id => $extension) {
		if (strtolower($extension) === '.pdf') {
			$format_id = (int)$id;
		}
	}

	foreach ($rows as $row) {
		if (library_import_exists($row, $publication_handler)) {
			$report['skipped']++;
			continue;
		}
		$obj = $publication_handler->create();
		$obj->setVar('type', 'Text');
		$obj->setVar('title', $row['title']);
		$obj->setVar('subtitle', $row['subtitle']);
		$obj->setVar('creator', $row['creator']);
		$obj->setVar('description', $row['description'] !== '' ? $row['description'] : $row['title']);
		$obj->setVar('format', $format_id);
		$obj->setVar('date', $row['year'] ? mktime(12, 0, 0, 1, 1, $row['year']) : 0);
		$obj->setVar('language', $row['language']);
		foreach (['venue', 'issue', 'pages', 'publisher', 'period_from', 'period_to', 'why', 'sources',
				'related', 'recurring', 'current_note', 'copy_status', 'rights', 'permission', 'scanned'] as $field) {
			$obj->setVar($field, $row[$field]);
		}
		$obj->setVar('online_status', 0); // draft until rights and permission are checked
		$obj->setVar('federated', 0);
		$obj->setVar('submitter', is_object(icms::$user) ? icms::$user->getVar('uid') : 1);
		$obj->setVar('submission_time', time());
		$obj->setVar('oai_identifier', $publication_handler->setOaiId() . '-' . substr(md5($row['title'] . $row['year']), 0, 6));

		if ($use_categories) {
			$ids = [];
			foreach (['people', 'places', 'themes'] as $group) {
				foreach ($row[$group] as $name) {
					$id = library_import_category($name, $roots[$group], $report['categories']);
					if ($id) {
						$ids[] = $id;
					}
				}
			}
			$obj->setVar('categories', $ids);
		} else {
			$ids = [];
		}

		if (!$publication_handler->insert($obj, TRUE)) {
			$report['errors'][] = $row['title'] . ': ' . strip_tags($obj->getHtmlErrors());
			continue;
		}
		$report['created']++;

		// Store the links explicitly: saving resets the non-persistable 'categories' variable
		if ($use_categories) {
			$obj->setVar('categories', $ids);
			$link_handler->storeCategoriesForObject($obj, 'categories');
		}

		foreach ($row['events'] as $event) {
			$eventObj = $event_handler->create();
			$eventObj->setVar('publication_id', $obj->getVar('publication_id', 'e'));
			$eventObj->setVar('event_day', $event['day']);
			$eventObj->setVar('event_month', $event['month']);
			$eventObj->setVar('event_year', $event['year']);
			$eventObj->setVar('event_description', $event['description']);
			if ($event_handler->insert($eventObj, TRUE)) {
				$report['events']++;
			}
		}
	}

	return $report;
}
