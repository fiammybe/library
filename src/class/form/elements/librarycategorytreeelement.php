<?php
/**
 * Category checkbox tree for publications, provided by the imtagging module.
 *
 * IPF looks for custom form elements in the module of the object being edited, so this thin
 * wrapper makes the imtagging element available to the library module.
 */
defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

include_once ICMS_ROOT_PATH . '/modules/imtagging/class/form/elements/imtaggingcategorytreeelement.php';

class LibraryCategorytreeElement extends ImtaggingCategoryTreeElement {
}
