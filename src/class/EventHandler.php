<?php
/**
 * Handler for dated events linked to publications.
 *
 * @package		library
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

class mod_library_EventHandler extends icms_ipf_Handler {

	/**
	 * Constructor
	 *
	 * @param icms_db_legacy_Database $db database connection object
	 */
	public function __construct(&$db)
	{
		parent::__construct($db, "event", "event_id", "event_description", "", "library");
	}

	/**
	 * Returns all events as plain arrays, joined to the title of an online publication
	 *
	 * @return array rows with event_day, event_month, event_year, event_description, publication_id, title, short_url
	 */
	public function getAllWithPublications()
	{
		$publication_handler = icms_getModuleHandler('publication', 'library', 'library');
		$sql = "SELECT e.`event_id`, e.`event_day`, e.`event_month`, e.`event_year`, e.`event_description`,"
				. " p.`publication_id`, p.`title`, p.`short_url`"
				. " FROM " . $this->table . " e, " . $publication_handler->table . " p"
				. " WHERE e.`publication_id` = p.`publication_id` AND p.`online_status` = '1'"
				. " ORDER BY e.`event_month`, e.`event_day`, e.`event_year`";
		$result = icms::$xoopsDB->query($sql);
		$rows = [];
		if ($result) {
			while ($row = icms::$xoopsDB->fetchArray($result)) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * Returns the events of one publication, oldest first
	 *
	 * @param int $publication_id
	 * @return array of mod_library_Event
	 */
	public function getEventsForPublication($publication_id)
	{
		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('publication_id', (int)$publication_id));
		$criteria->setSort('event_year');
		$criteria->setOrder('ASC');

		return $this->getObjects($criteria);
	}

	/**
	 * Deletes all events of a publication (called when the publication is deleted)
	 *
	 * @param int $publication_id
	 */
	public function deleteForPublication($publication_id)
	{
		$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('publication_id', (int)$publication_id));
		$this->deleteAll($criteria);
	}

	/**
	 * Basic validation: the day must exist in the month
	 */
	protected function beforeSave(& $obj)
	{
		$day = (int)$obj->getVar('event_day', 'e');
		$month = (int)$obj->getVar('event_month', 'e');
		if ($month < 1 || $month > 12 || $day < 1 || $day > cal_days_in_month(CAL_GREGORIAN, $month, 2000)) {
			$obj->setErrors(_CO_LIBRARY_EVENT_INVALID_DATE);
			return FALSE;
		}

		return TRUE;
	}
}
