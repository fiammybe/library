<?php
/**
 * Class representing a dated event that a publication is about.
 *
 * A publication can have many events (for example "27 March 1482: death of Mary of Burgundy").
 * Events feed the "Today" page, anniversaries and the per-publication timeline.
 *
 * @package		library
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

class mod_library_Event extends icms_ipf_Object {

	/**
	 * Constructor
	 *
	 * @param mod_library_EventHandler $handler Object handler
	 */
	public function __construct(&$handler)
	{
		parent::__construct($handler);

		$this->quickInitVar("event_id", XOBJ_DTYPE_INT, TRUE);
		$this->quickInitVar("publication_id", XOBJ_DTYPE_INT, TRUE);
		$this->quickInitVar("event_day", XOBJ_DTYPE_INT, TRUE);
		$this->quickInitVar("event_month", XOBJ_DTYPE_INT, TRUE);
		$this->quickInitVar("event_year", XOBJ_DTYPE_INT, FALSE);
		$this->quickInitVar("event_description", XOBJ_DTYPE_TXTBOX, TRUE);

		$this->setControl('publication_id', [
			'name' => 'select',
			'itemHandler' => 'publication',
			'method' => 'getList',
			'module' => 'library']);
	}

	public function getVar($key, $format = "s")
	{
		if ($format == "s" && in_array($key, ['publication_id'])) {
			return call_user_func([$this, $key]);
		}

		return parent::getVar($key, $format);
	}

	/**
	 * Converts the publication id to a link to the publication (admin and list views)
	 */
	public function publication_id()
	{
		$id = $this->getVar('publication_id', 'e');
		$publication_handler = icms_getModuleHandler('publication', 'library', 'library');
		$publicationObj = $publication_handler->get($id);
		if ($publicationObj && !$publicationObj->isNew()) {
			return $publicationObj->getVar('title');
		}

		return $id;
	}

	/**
	 * Formatted date, for example "27 March 1482" (year omitted when unknown)
	 */
	public function formattedDate()
	{
		$months = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August',
			'September', 'October', 'November', 'December'];
		$month = (int)$this->getVar('event_month', 'e');
		$date = (int)$this->getVar('event_day', 'e') . ' ' . ($months[$month] ?? '');
		$year = (int)$this->getVar('event_year', 'e');

		return $year ? $date . ' ' . $year : $date;
	}
}
