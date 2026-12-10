<?php
/**
* Category index display page (categories come from the imtagging module).
*
* @copyright	Copyright Madfish (Simon Wilkinson) 2012
* @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
* @since		1.0
* @author		Madfish (Simon Wilkinson) <simon@isengard.biz>
* @package		library
* @version		$Id$
*/

include_once "header.php";
$xoopsOption["template_main"] = "library_tag.html";
include_once ICMS_ROOT_PATH . "/header.php";

global $icmsConfig, $xoTheme;

// This page depends on the imtagging module
if (!icms_get_module_status("imtagging"))
{
	// imtagging module unavailable - nothing to do
	exit;
}

$library_publication_handler = icms_getModuleHandler('publication', basename(dirname(__FILE__)), 'library');
$category_handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');

// Total number of online publications
$publicationCount = $library_publication_handler->getCount(icms_buildCriteria(['online_status' => '1']));

// Build the tree: top-level categories (persons, places, themes...) with their first-level children
$children = [];
$categories = $category_handler->getObjects(FALSE, TRUE, TRUE);
foreach ($categories as $id => $categoryObj) {
	$children[(int)$categoryObj->getVar('category_pid', 'e')][] = $id;
}

$link = function ($id) use ($categories, $library_publication_handler) {
	return [
		'title' => $categories[$id]->getVar('category_title'),
		'itemLink' => '<a href="' . LIBRARY_URL . 'publication.php?category_id=' . (int)$id . '">'
			. $categories[$id]->getVar('category_title') . '</a>',
		'publicationCount' => $library_publication_handler->getPublicationCountForCategory($id)];
};

$parentCategories = [];
foreach ($children[0] ?? [] as $id) {
	$parent = $link($id);
	foreach ($children[$id] ?? [] as $child_id) {
		$parent['subcategories'][] = $link($child_id);
	}
	if (isset($parent['subcategories'])) {
		usort($parent['subcategories'], function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
	}
	$parentCategories[] = $parent;
}
usort($parentCategories, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });

// Used to divide the page layout into two columns
foreach ($parentCategories as $i => &$parent) {
	$parent['count'] = $i + 1;
}
unset($parent);

$icmsTpl->assign("library_page_title", _CO_LIBRARY_CATEGORY_INDEX);
$icmsTpl->assign('library_category_list', $parentCategories);

// RSS feed
$icmsTpl->assign('library_rss_link', 'rss.php');
$icmsTpl->assign('library_rss_title', _CO_LIBRARY_SUBSCRIBE_RSS);
$xoTheme->addLink('alternate', LIBRARY_URL . 'rss.php', ['type' => 'application/rss+xml',
	'title' => $icmsConfig['sitename'] . ' - ' .  _CO_LIBRARY_NEW]);

// Generate page metadata (can be customised in module preferences)
global $icmsConfigMetaFooter;
$library_meta_keywords = icms::$module->config['library_meta_keywords']
		? icms::$module->config['library_meta_keywords'] : $icmsConfigMetaFooter['meta_keywords'];
$icms_metagen = new icms_ipf_Metagen(icms::$module->getVar('name'), $library_meta_keywords,
	_CO_LIBRARY_META_TAG_INDEX_DESCRIPTION);
$icms_metagen->createMetaTags();

$icmsTpl->assign("library_show_breadcrumb", icms::$module->config['library_show_breadcrumb']);
$icmsTpl->assign("library_module_home", '<a href="' . ICMS_URL . "/modules/"
		. icms::$module->getVar("dirname") . '/">' . icms::$module->getVar("name") . "</a>");
$icmsTpl->assign('library_publication_count', $publicationCount);

include_once "footer.php";
