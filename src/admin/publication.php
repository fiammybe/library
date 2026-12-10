<?php
/**
 * Admin page to manage publications
 *
 * List, add, edit and delete publication objects
 *
 * @copyright	Copyright Madfish (Simon Wilkinson) 2012
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since		1.0
 * @author		Madfish (Simon Wilkinson) <simon@isengard.biz>
 * @package		library
 * @version		$Id$
 */

/**
 * Edit a Publication
 *
 * @param int $publication_id Publicationid to be edited
*/
function editPublication($pubObj)
{
	global $library_publication_handler, $icmsAdminTpl;

	$pubObj->contextualiseFormFields();

	if (!$pubObj->isNew()){
		$pubObj->loadCategories();
		icms::$module->displayAdminMenu(0, _AM_LIBRARY_PUBLICATIONS . " > " . _CO_ICMS_EDITING);
		$sform = $pubObj->getForm(_AM_LIBRARY_PUBLICATION_EDIT, "addpublication");
		$sform->assign($icmsAdminTpl);
	} else {
		$pubObj->setVar('language', library_config('default_language'));
		icms::$module->displayAdminMenu(0, _AM_LIBRARY_PUBLICATIONS . " > " . _CO_ICMS_CREATINGNEW);
		$sform = $pubObj->getForm(_AM_LIBRARY_PUBLICATION_CREATE, "addpublication");
		$sform->assign($icmsAdminTpl);

	}

	$icmsAdminTpl->display("db:library_admin_publication.html");
}

include_once "admin_header.php";

$library_publication_handler = icms_getModuleHandler("publication",
		basename(dirname(__FILE__, 2)), "library");

$clean_op = "";
/** Create a whitelist of valid values, be sure to use appropriate types for each value
 * Be sure to include a value for no parameter, if you have a default condition
 */
$valid_op =  ["mod", "changedField", "addpublication", "del", "view", "changeStatus",
	"changeFederated", ""];
if (isset($_GET["op"])) {
    $clean_op = htmlentities($_GET["op"]);
}

if (isset($_POST["op"])) {
    $clean_op = htmlentities($_POST["op"]);
}

// Sanitise the publication id and category filter parameters
$clean_publication_id = isset($_GET["publication_id"]) ? (int)$_GET["publication_id"] : 0 ;
$clean_category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0 ;

if (in_array($clean_op, $valid_op, TRUE)) {
	switch ($clean_op)
	{
		case "mod":
				icms_cp_header();
				$publicationObj = $library_publication_handler->get($clean_publication_id);
				editPublication($publicationObj);
			break;

		case "changedField":
			icms_cp_header();
			$publicationObj = $library_publication_handler->get($clean_publication_id);
			if (isset($_POST['op']))
			{
				$controller = new icms_ipf_Controller($library_publication_handler);
				$controller->postDataToObject($publicationObj);
			}

			editpublication($publicationObj);
			break;

		case "addpublication":
			$controller = new icms_ipf_Controller($library_publication_handler);
			$controller->storeFromDefaultForm(_AM_LIBRARY_PUBLICATION_CREATED,
					_AM_LIBRARY_PUBLICATION_MODIFIED);
			break;

		case "del":
			$controller = new icms_ipf_Controller($library_publication_handler);
			$controller->handleObjectDeletion();
			break;

		case "view" :
			$publicationObj = $library_publication_handler->get($clean_publication_id);
			icms_cp_header();
			$publicationObj->displaySingleObject();
			break;

		case "changeStatus":
			$status = $library_publication_handler->changeStatus($clean_publication_id, 'online_status');
			$ret = '/modules/' . basename(dirname(__FILE__, 2)) . '/admin/publication.php';
			if ($status == 0) {
				redirect_header(ICMS_URL . $ret, 2, _AM_LIBRARY_PUBLICATION_OFFLINE);
			} else {
				redirect_header(ICMS_URL . $ret, 2, _AM_LIBRARY_PUBLICATION_ONLINE);
			}

			break;

		case "changeFederated":
			$federated = $library_publication_handler->changeStatus($clean_publication_id, 'federated');
			$ret = '/modules/' . basename(dirname(__FILE__, 2)) . '/admin/publication.php';
			if ($federated == 0) {
				redirect_header(ICMS_URL . $ret, 2, _AM_LIBRARY_PUBLICATION_FEDERATION_DISABLED);
			} else {
				redirect_header(ICMS_URL . $ret, 2, _AM_LIBRARY_PUBLICATION_FEDERATION_ENABLED);
			}

			break;

		default:
			icms_cp_header();
			icms::$module->displayAdminMenu(0, _AM_LIBRARY_PUBLICATIONS);

		// Display a category select filter (if the imtagging module is installed)
		$criteria = null;
		if (icms_get_module_status("imtagging"))
		{
			$category_handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
			$options = '<option value="publication.php">' . _AM_LIBRARY_PUBLICATION_ALL_PUBLICATIONS . '</option>';
			foreach ($category_handler->getList() as $id => $title) {
				$options .= '<option value="publication.php?category_id=' . (int)$id . '"'
					. ($id == $clean_category_id ? ' selected="selected"' : '') . '>' . $title . '</option>';
			}
			echo '<h3>' . _AM_LIBRARY_PUBLICATION_FILTER_BY_CATEGORY . '</h3>'
				. '<select onchange="location.href=this.value">' . $options . '</select>';

			if ($clean_category_id)
			{
				// Use the publication ids of this category (and subcategories) to filter the table
				$ids = $library_publication_handler->getPublicationIdsForCategory($clean_category_id);
				$criteria = new icms_db_criteria_Compo();
				$criteria->add(new icms_db_criteria_Item('publication_id', "('" . implode("','", $ids ?: [0]) . "')", 'IN'));
			}
		}

		$objectTable = new icms_ipf_view_Table($library_publication_handler, $criteria);
		$objectTable->addQuickSearch('title');
		$objectTable->addColumn(new icms_ipf_view_Column("online_status"));
		$objectTable->addColumn(new icms_ipf_view_Column("title", FALSE, FALSE, 'getAdminViewItemLink'));
		$objectTable->addColumn(new icms_ipf_view_Column('creator'));
		$objectTable->addColumn(new icms_ipf_view_Column('type', _GLOBAL_LEFT, false));
		$objectTable->addColumn(new icms_ipf_view_Column('format', _GLOBAL_LEFT, false));
		$objectTable->addColumn(new icms_ipf_view_Column('counter'));
		$objectTable->addColumn(new icms_ipf_view_Column('date'));
		$objectTable->setDefaultSort('date');
		$objectTable->setDefaultOrder('DESC');
		$objectTable->addFilter('online_status', 'online_status_filter');
		$objectTable->addFilter('format', 'format_filter');
		$objectTable->addFilter('type' , 'type_filter');
		$objectTable->addFilter('rights', 'rights_filter');

		$objectTable->addIntroButton("addpublication", "publication.php?op=mod", _AM_LIBRARY_PUBLICATION_CREATE);
		$icmsAdminTpl->assign("library_publication_table", $objectTable->fetch());
		$icmsAdminTpl->display("db:library_admin_publication.html");
		break;
	}

	icms_cp_footer();
}

/**
 * If you want to have a specific action taken because the user input was invalid,
 * place it at this point. Otherwise, a blank page will be displayed
 */
