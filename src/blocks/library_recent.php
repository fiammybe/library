<?php
/**
 * Recent publications block file
 *
 * This file holds the functions needed for the recent publications block
 *
 * @copyright	http://smartfactory.ca The SmartFactory
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since		1.0
 * @author		marcan aka Marc-André Lanciault <marcan@smartfactory.ca>
 * @author		Madfish aka Simon Wilkinson <simon@isengard.biz>
 * Modified for use in the Library module by Madfish
 * @version		$Id$
 */

if (!defined("ICMS_ROOT_PATH")) {
    die("ICMS root path not defined");
}

/**
 * Prepare recent publications block for display
 *
 * Option 0: number of items. Option 1: imtagging category id (0 = all). Option 2: take the
 * category from the category_id URL parameter (dynamic filtering).
 *
 * @param array $options
 * @return array 
 */
function show_recent_publications($options)
{
	// Check for dynamic category filtering
	if ($options[2] == 1 && isset($_GET['category_id'])) {
		$options[1] = (int)trim($_GET['category_id']);
	}
	
	$publicationObjects = [];
	$libraryModule = icms::handler("icms_module")->getByDirname('library');
	include_once(ICMS_ROOT_PATH . '/modules/' . $libraryModule->getVar('dirname') . '/include/common.php');
	$library_publication_handler = icms_getModuleHandler('publication', $libraryModule->getVar('dirname'), 'library');
	
	// Sanitise the options as a precaution
	$clean_limit = isset($options[0]) ? (int)$options[0] : 0;
	$clean_category_id = isset($options[1]) ? (int)$options[1] : 0 ;

	$criteria = new icms_db_criteria_Compo();
	$criteria->add(new icms_db_criteria_Item('online_status', '1'));
	if ($clean_category_id && icms_get_module_status("imtagging")) {
		$ids = $library_publication_handler->getPublicationIdsForCategory($clean_category_id);
		$criteria->add(new icms_db_criteria_Item('publication_id', "('" . implode("','", $ids ?: [0]) . "')", 'IN'));
	}
	$criteria->setSort('date');
	$criteria->setOrder('DESC');
	$criteria->setLimit($clean_limit);
	$publicationObjects = $library_publication_handler->getObjects($criteria, TRUE, TRUE);

	// Prepare publication for display
	$publication_list = [];
	foreach ($publicationObjects as $object)
	{
		$publication = [];
		$publication['title'] = $object->getVar('title');
		$publication['submission_time'] = $object->getVar('submission_time');
		
		// Add SEO friendly string to URL
		$short_url = $object->getVar('short_url', 'e');
		if (!empty($short_url))
		{
			$publication['itemUrl'] = $object->getItemLink(TRUE) . "&amp;title=" . $short_url;
		}
        
		$publication_list[] = $publication;
	}
	
	// Assign to template
	if (!empty($publication_list)) {
		$block['library_recent_publications'] = $publication_list;
	} else {
		$block = [];
	}	

	return $block;
}

/**
 * Edit recent publications block options
 *
 * @param array $options
 * @return string 
 */
function edit_recent_publications($options) 
{
	// Select number of recent publications to display in the block
	$form = '<table>';
	$form .= '<tr><td>' . _MB_LIBRARY_RANDOM_LIMIT . '</td>';
	$form .= '<td>' . '<input type="text" name="options[0]" value="' . $options[0] . '"/></td></tr>';	
	
	// Optionally display results from a single category - but only if the imtagging module is installed
	if (icms_get_module_status("imtagging"))
	{
		$category_handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
		$categoryList = [0 => _MB_LIBRARY_RECENT_ALL] + $category_handler->getList();
		$form .= '<tr><td>' . _MB_LIBRARY_RECENT_TAG . '</td>';
		// Parameters icms_form_elements_Select: ($caption, $name, $value = null, $size = 1, $multiple = TRUE)
		$form_select = new icms_form_elements_Select('', 'options[1]', $options[1], '1', FALSE);
		$form_select->addOptionArray($categoryList);
		$form .= '<td>' . $form_select->render() . '</td></tr>';
		// Dynamic filtering - overrides the category filter
		$form .= '<tr><td>' . _MB_LIBRARY_PUBLICATION_DYNAMIC_TAG . '</td>';			
		$form .= '<td><input type="radio" name="options[2]" value="1"';
		if ($options[2] == 1) {
			$form .= ' checked="checked"';
		}
        
		$form .= '/>' . _MB_LIBRARY_PUBLICATION_YES;
		$form .= '<input type="radio" name="options[2]" value="0"';
		if ($options[2] == 0) {
			$form .= ' checked="checked"';
		}
        
		$form .= '/>' . _MB_LIBRARY_PUBLICATION_NO . '</td></tr>';
	}
	
	return $form . '</table>';
}
