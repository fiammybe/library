<?php
/**
 * English language constants used in admin section of the module
 *
 * @copyright	Copyright Madfish (Simon Wilkinson) 2012
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since		1.0
 * @author		Madfish (Simon Wilkinson) <simon@isengard.biz>
 * @package		library
 * @version		$Id$
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

// Requirements
define("_AM_LIBRARY_REQUIREMENTS", "Library Requirements");
define("_AM_LIBRARY_REQUIREMENTS_INFO", "We've reviewed your system, unfortunately it doesn't meet all the requirements needed for Library to function. Below are the requirements needed.");
define("_AM_LIBRARY_REQUIREMENTS_ICMS_BUILD", "Library requires at least ImpressCMS 1.3.");
define("_AM_LIBRARY_REQUIREMENTS_SUPPORT", "Should you have any question or concerns, please visit our forums at <a href='http://community.impresscms.org'>http://community.impresscms.org</a>.");

// Publication
define("_AM_LIBRARY_PUBLICATIONS", "Publications");
define("_AM_LIBRARY_PUBLICATIONS_DSC", "All publications in the module");
define("_AM_LIBRARY_PUBLICATION_CREATE", "Add a publication");
define("_AM_LIBRARY_PUBLICATION", "Publication");
define("_AM_LIBRARY_PUBLICATION_CREATE_INFO", "Fill-out the following form to create a new publication.");
define("_AM_LIBRARY_PUBLICATION_EDIT", "Edit this publication");
define("_AM_LIBRARY_PUBLICATION_EDIT_INFO", "Fill-out the following form in order to edit this publication.");
define("_AM_LIBRARY_PUBLICATION_MODIFIED", "The publication was successfully modified.");
define("_AM_LIBRARY_PUBLICATION_CREATED", "The publication has been successfully created.");
define("_AM_LIBRARY_PUBLICATION_VIEW", "Publication info");
define("_AM_LIBRARY_PUBLICATION_VIEW_DSC", "Here is the info about this publication.");

// Categories
define("_AM_LIBRARY_PUBLICATION_ALL_PUBLICATIONS", "All publications");
define("_AM_LIBRARY_PUBLICATION_FILTER_BY_CATEGORY", "Filter by category");

// Tags
define("_AM_LIBRARY_PUBLICATION_FILTER_BY_TAG", "Filter by tag");

// Toggle switches
define("_AM_LIBRARY_PUBLICATION_OFFLINE", "Publication set offline.");
define("_AM_LIBRARY_PUBLICATION_ONLINE", "Publication set online.");
define("_AM_LIBRARY_PUBLICATION_FEDERATION_ENABLED", "Federation enabled.");
define("_AM_LIBRARY_PUBLICATION_FEDERATION_DISABLED", "Federation disabled.");

// Events
define("_AM_LIBRARY_EVENTS", "Dated events");
define("_AM_LIBRARY_EVENT_CREATE", "Add a dated event");
define("_AM_LIBRARY_EVENT_EDIT", "Edit this event");
define("_AM_LIBRARY_EVENT_CREATED", "The event was created.");
define("_AM_LIBRARY_EVENT_MODIFIED", "The event was modified.");

// Import
define("_AM_LIBRARY_IMPORT", "Import articles from CSV");
define("_AM_LIBRARY_IMPORT_INFO", "Upload the CSV file saved from the fill-in sheet (separator ';', UTF-8). A preview is shown first; nothing is saved until you confirm. Articles that already exist (same title and year) are skipped.");
define("_AM_LIBRARY_IMPORT_FILE", "CSV file");
define("_AM_LIBRARY_IMPORT_PREVIEW", "Preview");
define("_AM_LIBRARY_IMPORT_CONFIRM", "Import these articles");
define("_AM_LIBRARY_IMPORT_DONE", "Import finished: %d articles created, %d skipped, %d events, %d categories created.");
define("_AM_LIBRARY_IMPORT_NO_IMTAGGING", "The imtagging module is not installed, so persons, places and themes cannot be imported.");
