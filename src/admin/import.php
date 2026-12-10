<?php
/**
 * Admin page to import articles from the CSV saved by the fill-in sheet.
 *
 * Step 1: upload the file. Step 2: preview what would happen. Step 3: confirm. Nothing is saved
 * before the confirmation, and articles that already exist (same title and year) are skipped.
 * Imported articles are created OFFLINE so that rights and permission can be checked first.
 *
 * @package		library
 */

include_once "admin_header.php";
include_once ICMS_ROOT_PATH . '/modules/library/include/import.inc.php';

$library_publication_handler = icms_getModuleHandler("publication", "library", "library");

icms_cp_header();
icms::$module->displayAdminMenu(2, _AM_LIBRARY_IMPORT);

echo '<h2>' . _AM_LIBRARY_IMPORT . '</h2><p>' . _AM_LIBRARY_IMPORT_INFO . '</p>';
if (!icms_get_module_status("imtagging")) {
	echo '<p><strong>' . _AM_LIBRARY_IMPORT_NO_IMTAGGING . '</strong></p>';
}

$op = isset($_POST['op']) ? $_POST['op'] : '';

// Step 3: confirmed import
if ($op === 'confirm' && isset($_SESSION['library_import_rows'])) {
	if (!icms::$security->check()) {
		echo '<p><strong>' . implode('<br />', icms::$security->getErrors()) . '</strong></p>';
	} else {
		$report = library_import_rows($_SESSION['library_import_rows'], $library_publication_handler);
		unset($_SESSION['library_import_rows']);
		echo '<p><strong>' . sprintf(_AM_LIBRARY_IMPORT_DONE, $report['created'], $report['skipped'],
			$report['events'], $report['categories']) . '</strong></p>';
		foreach ($report['errors'] as $error) {
			echo '<p>' . htmlspecialchars($error) . '</p>';
		}
	}
}
// Step 2: file uploaded - show the preview
elseif ($op === 'upload' && isset($_FILES['csv']) && is_uploaded_file($_FILES['csv']['tmp_name'])) {
	if (!icms::$security->check()) {
		echo '<p><strong>' . implode('<br />', icms::$security->getErrors()) . '</strong></p>';
	} else {
		$parsed = library_import_parse_csv($_FILES['csv']['tmp_name']);
		if ($parsed['error']) {
			echo '<p><strong>' . htmlspecialchars($parsed['error']) . '</strong></p>';
		} else {
			$_SESSION['library_import_rows'] = $parsed['rows'];
			echo '<h3>' . _AM_LIBRARY_IMPORT_PREVIEW . '</h3>';
			echo '<table class="outer"><tr><th>Title</th><th>Year</th><th>Venue</th><th>Dates</th><th>Persons</th>'
				. '<th>Places</th><th>Themes</th><th>Status</th></tr>';
			foreach ($parsed['rows'] as $row) {
				$exists = library_import_exists($row, $library_publication_handler);
				echo '<tr><td>' . htmlspecialchars($row['title']) . '</td><td>' . (int)$row['year'] . '</td><td>'
					. htmlspecialchars($row['venue']) . '</td><td>' . count($row['events']) . '</td><td>'
					. htmlspecialchars(implode(', ', $row['people'])) . '</td><td>'
					. htmlspecialchars(implode(', ', $row['places'])) . '</td><td>'
					. htmlspecialchars(implode(', ', $row['themes'])) . '</td><td>'
					. ($exists ? 'exists - skipped' : 'new') . '</td></tr>';
			}
			echo '</table>';
			if ($parsed['ignored']) {
				echo '<p><em>Columns not imported: ' . htmlspecialchars(implode(', ', $parsed['ignored'])) . '</em></p>';
			}
			echo '<form method="post" action="import.php">' . icms::$security->getTokenHTML()
				. '<input type="hidden" name="op" value="confirm" />'
				. '<input type="submit" value="' . _AM_LIBRARY_IMPORT_CONFIRM . '" /></form>';
		}
	}
}

// Step 1: upload form
echo '<form method="post" action="import.php" enctype="multipart/form-data">' . icms::$security->getTokenHTML()
	. '<input type="hidden" name="op" value="upload" />'
	. '<p><label for="csv">' . _AM_LIBRARY_IMPORT_FILE . '</label> <input type="file" id="csv" name="csv" accept=".csv" /></p>'
	. '<input type="submit" value="' . _AM_LIBRARY_IMPORT_PREVIEW . '" /></form>';

icms_cp_footer();
