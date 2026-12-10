<?php
/**
 * Admin page to manage dated events
 *
 * An event is a date (day, month and optionally year) that a publication is about. Events feed
 * the Today page, anniversaries and the per-publication list of dates.
 *
 * @package		library
 */

/**
 * Edit an event
 *
 * @param mod_library_Event $eventObj
 */
function editEvent($eventObj)
{
	global $icmsAdminTpl;

	if (!$eventObj->isNew()) {
		icms::$module->displayAdminMenu(1, _AM_LIBRARY_EVENTS . " > " . _CO_ICMS_EDITING);
		$sform = $eventObj->getForm(_AM_LIBRARY_EVENT_EDIT, "addevent");
	} else {
		icms::$module->displayAdminMenu(1, _AM_LIBRARY_EVENTS . " > " . _CO_ICMS_CREATINGNEW);
		$sform = $eventObj->getForm(_AM_LIBRARY_EVENT_CREATE, "addevent");
	}
	$sform->assign($icmsAdminTpl);
	$icmsAdminTpl->display("db:library_admin_event.html");
}

include_once "admin_header.php";

$library_event_handler = icms_getModuleHandler("event", basename(dirname(__FILE__, 2)), "library");

$valid_op = ["mod", "changedField", "addevent", "del", ""];
$clean_op = "";
if (isset($_GET["op"])) {
	$clean_op = htmlentities($_GET["op"]);
}
if (isset($_POST["op"])) {
	$clean_op = htmlentities($_POST["op"]);
}
$clean_event_id = isset($_GET["event_id"]) ? (int)$_GET["event_id"] : 0;
$clean_publication_id = isset($_GET["publication_id"]) ? (int)$_GET["publication_id"] : 0;

if (in_array($clean_op, $valid_op, TRUE)) {
	switch ($clean_op) {
		case "mod":
			icms_cp_header();
			$eventObj = $library_event_handler->get($clean_event_id);
			if ($eventObj->isNew() && $clean_publication_id) {
				// Arriving from a publication: preselect it
				$eventObj->setVar('publication_id', $clean_publication_id);
			}
			editEvent($eventObj);
			break;

		case "changedField":
			icms_cp_header();
			$eventObj = $library_event_handler->get($clean_event_id);
			$controller = new icms_ipf_Controller($library_event_handler);
			$controller->postDataToObject($eventObj);
			editEvent($eventObj);
			break;

		case "addevent":
			$controller = new icms_ipf_Controller($library_event_handler);
			$controller->storeFromDefaultForm(_AM_LIBRARY_EVENT_CREATED, _AM_LIBRARY_EVENT_MODIFIED);
			break;

		case "del":
			$controller = new icms_ipf_Controller($library_event_handler);
			$controller->handleObjectDeletion();
			break;

		default:
			icms_cp_header();
			icms::$module->displayAdminMenu(1, _AM_LIBRARY_EVENTS);

			$criteria = NULL;
			if ($clean_publication_id) {
				$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('publication_id', $clean_publication_id));
			}
			$objectTable = new icms_ipf_view_Table($library_event_handler, $criteria);
			$objectTable->addQuickSearch('event_description');
			$objectTable->addColumn(new icms_ipf_view_Column("event_description"));
			$objectTable->addColumn(new icms_ipf_view_Column("event_day"));
			$objectTable->addColumn(new icms_ipf_view_Column("event_month"));
			$objectTable->addColumn(new icms_ipf_view_Column("event_year"));
			$objectTable->addColumn(new icms_ipf_view_Column("publication_id"));
			$objectTable->setDefaultSort('event_year');
			$objectTable->setDefaultOrder('ASC');
			$objectTable->addIntroButton("addevent", "event.php?op=mod", _AM_LIBRARY_EVENT_CREATE);
			$icmsAdminTpl->assign("library_event_table", $objectTable->fetch());
			$icmsAdminTpl->display("db:library_admin_event.html");
			break;
	}

	icms_cp_footer();
}
