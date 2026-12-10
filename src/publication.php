<?php
/**
* Publication display page.
*
* Categories (persons, places, themes, annual feasts) come from the imtagging module.
*
* @copyright	Copyright Madfish (Simon Wilkinson) 2012
* @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
* @since		1.0
* @author		Madfish (Simon Wilkinson) <simon@isengard.biz>
* @package		library
* @version		$Id$
*/

/**
 * Link to the publication index filtered by an imtagging category
 *
 * @param int $id
 * @param string $title
 * @return string
 */
function modifyItemLink($id, $title) {
	return '<a href="' . LIBRARY_URL . 'publication.php?category_id=' . (int)$id . '">' . $title . '</a>';
}

include_once "header.php";
$xoopsOption["template_main"] = "library_publication.html";
include_once ICMS_ROOT_PATH . "/header.php";

global $xoTheme, $icmsConfig;

// Sanitise the parameters
$clean_publication_id = isset($_GET["publication_id"]) ? (int)$_GET["publication_id"] : 0 ;
$clean_category_id = isset($_GET["category_id"]) ? (int)$_GET["category_id"] : 0 ;
$clean_start = isset($_GET["start"]) ? (int)$_GET["start"] : 0;
$clean_m3u = isset($_GET['m3u']) ? (int)$_GET['m3u'] : 0; // Flag indicating streamable content

$library_publication_handler = icms_getModuleHandler("publication", basename(dirname(__FILE__)), "library");
if ($clean_publication_id) {
	$publicationObj = $library_publication_handler->get($clean_publication_id);
} else {
	$publicationObj = '';
}

// Optional categorisation support (only if the imtagging module is installed)
$use_categories = icms_get_module_status("imtagging");
$category_buffer = [];
if ($use_categories) {
	$imtagging_category_handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
	$category_buffer = $imtagging_category_handler->getObjects(FALSE, TRUE, TRUE);

	// Append the category (with its parents) to the breadcrumb title
	if ($clean_category_id && isset($category_buffer[$clean_category_id])) {
		$path = [];
		$walk = $category_buffer[$clean_category_id];
		$guard = 0;
		while ($walk && $guard++ < 20) {
			array_unshift($path, $walk->getVar('category_title'));
			$pid = (int)$walk->getVar('category_pid', 'e');
			$walk = ($pid && isset($category_buffer[$pid])) ? $category_buffer[$pid] : NULL;
		}
		$icmsTpl->assign('library_tag_name', $category_buffer[$clean_category_id]->getVar('category_title'));
		$icmsTpl->assign('library_category_path', implode(' &rsaquo; ', $path));
	} else {
		$clean_category_id = 0;
	}
}

// RSS feed links
$icmsTpl->assign('library_rss_link', 'rss.php');
$icmsTpl->assign('library_rss_title', _CO_LIBRARY_SUBSCRIBE_RSS);
$rss_attributes = ['type' => 'application/rss+xml',
	'title' => $icmsConfig['sitename'] . ' - ' .  _CO_LIBRARY_NEW];
$xoTheme->addLink('alternate', LIBRARY_URL . 'rss.php', $rss_attributes);

////////////////////////////////////////////////////////////////////
//////////////////// DISPLAY SINGLE PUBLICATION ////////////////////
////////////////////////////////////////////////////////////////////

if($publicationObj && !$publicationObj->isNew())
{
	// If the m3u flag is present stream the linked content should be STREAMED via m3u playlist
	if ($clean_m3u == 1) {
		$publicationObj->initiateStreaming();
	}
	// Display single object
	else
	{
		// Prepare publication for display
		$publication = $library_publication_handler->toArrayForDisplay($publicationObj, TRUE);

		// update hits counter
		if (!icms_userIsAdmin(icms::$module->getVar('dirname')))
		{
			$library_publication_handler->updateCounter($publicationObj);
		}

		// Prepare categories for display: grouped (persons, places, themes) and as one flat list
		$publication['category_groups'] = $library_publication_handler->getCategoryGroupsForPublication(
				$publicationObj->getVar('publication_id', 'e'));
		$flat = [];
		foreach ($publication['category_groups'] as $group) {
			$flat = array_merge($flat, $group['links']);
		}
		$publication['tags'] = implode(', ', $flat);

		// Events (dates the article is about)
		$publication['events'] = [];
		$library_event_handler = icms_getModuleHandler('event', 'library', 'library');
		foreach ($library_event_handler->getEventsForPublication($publicationObj->getVar('publication_id', 'e')) as $eventObj) {
			$publication['events'][] = [
				'date' => $eventObj->formattedDate(),
				'description' => $eventObj->getVar('event_description'),
				'iso' => sprintf('%04d-%02d-%02d', $eventObj->getVar('event_year', 'e'),
					$eventObj->getVar('event_month', 'e'), $eventObj->getVar('event_day', 'e'))];
		}

		// Collections - append links to related publications
		if ($publicationObj->getVar('type', 'e') == 'Collection')
		{
			$criteria = '';
			$related_work_objects = $related_works = [];

			$criteria = icms_buildCriteria(['source' => $publication['publication_id'],
				'online_status' => '1']);
			$related_work_objects = $library_publication_handler->getObjects($criteria, TRUE);
			if ($related_work_objects) {
				foreach ($related_work_objects as $pubObj) {
					$related_works[] = '<a href="' . LIBRARY_URL . 'publication.php?publication_id='
							. $pubObj->getVar('publication_id') . '">'
							. $pubObj->getVar('title', 'e') . '</a>';
				}
				$publication['related_works'] = $related_works;
			}
		}

		// Assign to template
		$icmsTpl->assign("library_publication_view_mode", "single");
		$icmsTpl->assign("library_publication", $publication);

		// Display comments
		if (icms::$module->config['com_rule']) {
			$icmsTpl->assign('library_publication_comment', TRUE);
			include_once ICMS_ROOT_PATH . '/include/comment_view.php';
		}

		// Generate page metadata
		$icms_metagen = new icms_ipf_Metagen($publicationObj->getVar("title"),
		$publicationObj->getVar("meta_keywords", "n"),
		$publicationObj->getVar("meta_description", "n"));
		$icms_metagen->createMetaTags();
	}
}

////////////////////////////////////////////////////////////////////
//////////////////// DISPLAY INDEX PAGE ////////////////////////////
////////////////////////////////////////////////////////////////////

else
{
	// Set page title
	$icmsTpl->assign("library_page_title", _MD_LIBRARY_ALL_PUBLICATIONS);

	// Category select box (if preferences allow, and only if imtagging is installed)
	if ($use_categories && icms::$module->config['library_show_tag_select_box'] == TRUE && $category_buffer) {
		$children = [];
		foreach ($category_buffer as $id => $categoryObj) {
			$children[(int)$categoryObj->getVar('category_pid', 'e')][] = $id;
		}
		$options = '<option value="publication.php">' . _CO_LIBRARY_PUBLICATION_ALL_TAGS . '</option>';
		$render = function ($pid, $depth) use (&$render, &$options, $children, $category_buffer, $clean_category_id) {
			foreach ($children[$pid] ?? [] as $id) {
				$options .= '<option value="publication.php?category_id=' . $id . '"'
					. ($id == $clean_category_id ? ' selected="selected"' : '') . '>'
					. str_repeat('&nbsp;&nbsp;', $depth) . $category_buffer[$id]->getVar('category_title') . '</option>';
				if ($depth < 8) {
					$render($id, $depth + 1);
				}
			}
		};
		$render(0, 0);
		$icmsTpl->assign('library_tag_select_box', '<select name="category_id" onchange="location.href=this.value">'
				. $options . '</select>');
	}

	// Generate page metadata (can be customised in module preferences)
	global $icmsConfigMetaFooter;
	$library_meta_keywords = $library_meta_description = '';

	if (icms::$module->config['library_meta_keywords']) {
		$library_meta_keywords = icms::$module->config['library_meta_keywords'];
	} else {
		$library_meta_keywords = $icmsConfigMetaFooter['meta_keywords'];
	}
	if (icms::$module->config['library_meta_description']) {
		$library_meta_description = icms::$module->config['library_meta_description'];
	} else {
		$library_meta_description = $icmsConfigMetaFooter['meta_description'];
	}
	$icms_metagen = new icms_ipf_Metagen(icms::$module->getVar('name'), $library_meta_keywords,
		$library_meta_description);
	$icms_metagen->createMetaTags();

	// Subcategories of the selected category (immediate children only), with publication counts
	if ($clean_category_id && $use_categories) {
		$i = 1;
		foreach ($category_buffer as $id => $subcatObj) {
			if ((int)$subcatObj->getVar('category_pid', 'e') !== $clean_category_id) {
				continue;
			}
			$icmsTpl->append('library_subcategories', [
				'itemLink' => modifyItemLink($id, $subcatObj->getVar('category_title')),
				'count' => $i,
				'publicationCount' => $library_publication_handler->getPublicationCountForCategory($id)]);
			$i++;
		}
	}

	// View publications index as a list of summaries
	if (icms::$module->config['library_publication_index_display_mode'] == '1')
	{
		// Initialise
		$criteria = $publication_count = '';
		$library_publication_summaries = [];

		// Sort publications by category
		if ($clean_category_id && $use_categories) {
			$publication_count = $library_publication_handler->getPublicationCountForCategory($clean_category_id);
			$library_publication_summaries = $library_publication_handler->getPublicationsForCategory(
					$clean_category_id, $publication_count, $clean_start);
			$icmsTpl->assign('library_publication_summaries', $library_publication_summaries);

			// Pagination control - adjust for category
			$pagenav = new icms_view_PageNav($publication_count,
				icms::$module->config['number_publications_per_page'], $clean_start, 'start',
				'category_id=' . $clean_category_id);
			$icmsTpl->assign('library_navbar', $pagenav->renderNav());
		} else { // Do not sort by category
			$criteria = new icms_db_criteria_Compo();
			$criteria->add(new icms_db_criteria_Item('online_status', '1'));

			// Count the number of online publications for the pagination control
			$publication_count = $library_publication_handler->getCount($criteria);

			// Continue to retrieve publications for this page view
			$criteria->setStart($clean_start);
			$criteria->setLimit(icms::$module->config['number_publications_per_page']);
			$criteria->setSort('date');
			$criteria->setOrder('DESC');
			$library_publication_summaries = $library_publication_handler->getObjects($criteria, TRUE, TRUE);

			// Manually convert some fields to human readable from buffers, to reduce query load
			$system_mimetype_handler = icms_getModuleHandler('mimetype', 'system');
			$format_buffer = $system_mimetype_handler->getObjects(FALSE, TRUE, TRUE);
			$rights_options = $library_publication_handler->getRightsOptions();
			foreach ($library_publication_summaries as &$publication) {
				$publication = $library_publication_handler->toArrayForDisplay($publication, FALSE);
				if (!empty($publication['rights'])) {
					$publication['rights'] = isset($rights_options[$publication['rights']])
							? $rights_options[$publication['rights']] : $publication['rights'];
				}
				if (isset($publication['format']) && isset($format_buffer[$publication['format']])) {
					$publication['format'] = $format_buffer[$publication['format']]->getVar('extension');
				}
			}
			unset($publication);

			// Assign publications to template
			$icmsTpl->assign('library_publication_summaries', $library_publication_summaries);

			// Pagination control
			$pagenav = new icms_view_PageNav($publication_count,
					icms::$module->config['number_publications_per_page'], $clean_start, 'start', FALSE);
			$icmsTpl->assign('library_navbar', $pagenav->renderNav());
		}

		// Persons, places and themes of each summary (grouped by root category)
		if ($use_categories && is_array($library_publication_summaries)) {
			// Years come straight from the stored date: the 'date' field may be hidden by a preference
			$ids = [];
			foreach ($library_publication_summaries as $summary) {
				if (is_array($summary) && !empty($summary['publication_id'])) {
					$ids[] = (int)$summary['publication_id'];
				}
			}
			$years = [];
			if ($ids) {
				$db = icms_db_Factory::instance();
				$result = $db->query("SELECT publication_id, `date` FROM " . $db->prefix('library_publication')
						. " WHERE publication_id IN (" . implode(',', $ids) . ")");
				while ($row = $db->fetchArray($result)) {
					$years[(int)$row['publication_id']] = $row['date'] ? date('Y', (int)$row['date']) : '';
				}
			}
			foreach ($library_publication_summaries as &$summary) {
				if (is_array($summary) && !empty($summary['publication_id'])) {
					$summary['category_groups'] = $library_publication_handler
							->getCategoryGroupsForPublication($summary['publication_id']);
					// A short flat list of category links for compact layouts, and the year for display
					$flat = [];
					foreach ($summary['category_groups'] as $group) {
						$flat = array_merge($flat, $group['links']);
					}
					$summary['tags_flat'] = array_slice($flat, 0, 4);
					$summary['year'] = isset($years[$summary['publication_id']]) ? $years[$summary['publication_id']] : '';
				}
			}
			unset($summary);
			$icmsTpl->assign('library_publication_summaries', $library_publication_summaries);
		}
		// If there are no publications, then display a message
		if (!$library_publication_summaries) {
			$icmsTpl->assign('library_no_publications', TRUE);
		}
	} else { // Display publication index as compact table

		$criteria = NULL;
		if ($clean_category_id && $use_categories) {
			$criteria = new icms_db_criteria_Compo();
			// Use the publication ids belonging to this category (and subcategories) to filter the table
			$ids = $library_publication_handler->getPublicationIdsForCategory($clean_category_id);
			$criteria->add(new icms_db_criteria_Item('online_status', '1'));
			$criteria->add(new icms_db_criteria_Item('publication_id', "('" . implode("','", $ids ?: [0]) . "')", 'IN'));
		}

		$objectTable = new icms_ipf_view_Table($library_publication_handler, $criteria, []);
		$objectTable->isForUserSide();
		$objectTable->addQuickSearch('title');
		$objectTable->addColumn(new icms_ipf_view_Column("title"));
		$objectTable->addColumn(new icms_ipf_view_Column("creator"));
		$objectTable->addColumn(new icms_ipf_view_Column("type"));
		$objectTable->addColumn(new icms_ipf_view_Column("date"));
		$objectTable->setDefaultSort('date');
		$objectTable->setDefaultOrder('DESC');
		$objectTable->addFilter('format', 'format_filter');
		$objectTable->addFilter('type' , 'type_filter');
		$objectTable->addFilter('rights', 'rights_filter');

		$icmsTpl->assign("library_publication_table", $objectTable->fetch());
	}
}

$icmsTpl->assign("library_show_breadcrumb", icms::$module->config['library_show_breadcrumb']);
$icmsTpl->assign("library_module_home", '<a href="' . ICMS_URL . "/modules/"
		. icms::$module->getVar("dirname") . '/">' . icms::$module->getVar("name") . "</a>");
$icmsTpl->assign("page_displaytitle", "Publications");

include_once "footer.php";
