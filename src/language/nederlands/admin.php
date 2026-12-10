<?php
/**
         * Nederlandse taal constanten gebruikt in de admin sectie van de Library module
 *
 * @copyright	Copyright fiammybe (David Janssens) 2026
 * @license		http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since		1.0
 * @author		fiammybe (David Janssens) <david.j@impresscms.org>
 * @package		library
 * @version		$Id$
 */

defined("ICMS_ROOT_PATH") or die("ICMS root pad niet gedefinieerd");

// Requirements
define("_AM_LIBRARY_REQUIREMENTS", "Library Vereisten");
define("_AM_LIBRARY_REQUIREMENTS_INFO", "We hebben uw systeem beoordeeld, helaas voldoet het niet aan alle vereisten die nodig zijn voor Library om te functioneren. Hieronder staan de vereisten die nodig zijn.");
define("_AM_LIBRARY_REQUIREMENTS_ICMS_BUILD", "Library vereist minimaal ImpressCMS 1.3.");
define("_AM_LIBRARY_REQUIREMENTS_SUPPORT", "Als u vragen of opmerkingen heeft, bezoek dan onze forums op <a href='http://community.impresscms.org'>http://community.impresscms.org</a>.");

// Publication
define("_AM_LIBRARY_PUBLICATIONS", "Publicaties");
define("_AM_LIBRARY_PUBLICATIONS_DSC", "Alle publicaties in de module");
define("_AM_LIBRARY_PUBLICATION_CREATE", "Voeg een publicatie toe");
define("_AM_LIBRARY_PUBLICATION", "Publicatie");
define("_AM_LIBRARY_PUBLICATION_CREATE_INFO", "Vul het volgende formulier in om een nieuwe publicatie te maken.");
define("_AM_LIBRARY_PUBLICATION_EDIT", "Bewerk deze publicatie");
define("_AM_LIBRARY_PUBLICATION_EDIT_INFO", "Vul het volgende formulier in om deze publicatie te bewerken.");
define("_AM_LIBRARY_PUBLICATION_MODIFIED", "De publicatie is succesvol gewijzigd.");
define("_AM_LIBRARY_PUBLICATION_CREATED", "De publicatie is succesvol gemaakt.");
define("_AM_LIBRARY_PUBLICATION_VIEW", "Publicatie info");
define("_AM_LIBRARY_PUBLICATION_VIEW_DSC", "Hier is de info over deze publicatie.");

// Categories
define("_AM_LIBRARY_PUBLICATION_ALL_PUBLICATIONS", "Alle publicaties");
define("_AM_LIBRARY_PUBLICATION_FILTER_BY_CATEGORY", "Filter op categorie");

// Tags
define("_AM_LIBRARY_PUBLICATION_FILTER_BY_TAG", "Filter op tag");

// Toggle switches
define("_AM_LIBRARY_PUBLICATION_OFFLINE", "Publicatie offline gezet.");
define("_AM_LIBRARY_PUBLICATION_ONLINE", "Publicatie online gezet.");
define("_AM_LIBRARY_PUBLICATION_FEDERATION_ENABLED", "Federatie ingeschakeld.");
define("_AM_LIBRARY_PUBLICATION_FEDERATION_DISABLED", "Federatie uitgeschakeld.");

// Gebeurtenissen
define("_AM_LIBRARY_EVENTS", "Gedateerde gebeurtenissen");
define("_AM_LIBRARY_EVENT_CREATE", "Gedateerde gebeurtenis toevoegen");
define("_AM_LIBRARY_EVENT_EDIT", "Deze gebeurtenis bewerken");
define("_AM_LIBRARY_EVENT_CREATED", "De gebeurtenis werd aangemaakt.");
define("_AM_LIBRARY_EVENT_MODIFIED", "De gebeurtenis werd gewijzigd.");

// Import
define("_AM_LIBRARY_IMPORT", "Artikels importeren uit CSV");
define("_AM_LIBRARY_IMPORT_INFO", "Upload het CSV-bestand dat uit het invulblad werd bewaard (scheidingsteken ';', UTF-8). Eerst verschijnt een voorbeeld; er wordt niets bewaard tot u bevestigt. Artikels die al bestaan (zelfde titel en jaar) worden overgeslagen.");
define("_AM_LIBRARY_IMPORT_FILE", "CSV-bestand");
define("_AM_LIBRARY_IMPORT_PREVIEW", "Voorbeeld");
define("_AM_LIBRARY_IMPORT_CONFIRM", "Deze artikels importeren");
define("_AM_LIBRARY_IMPORT_DONE", "Import voltooid: %d artikels aangemaakt, %d overgeslagen, %d gebeurtenissen, %d categorieën aangemaakt.");
define("_AM_LIBRARY_IMPORT_NO_IMTAGGING", "De module imtagging is niet geïnstalleerd, dus personen, plaatsen en thema's kunnen niet worden geïmporteerd.");
