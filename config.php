<?php
/**
 * Qwiki Configuration
 * All site-wide settings are defined here as constants.
 */

//=============================================================//
// TIMEZONE
//=============================================================//
date_default_timezone_set("Europe/Istanbul");

//=============================================================//
// SITE SETTINGS
//=============================================================//
define("QW_SITE_NAME", "Qwiki");
define("QW_SITE_TAGLINE", "Knowledge, simplified.");

//=============================================================//
// FILE SYSTEM SETTINGS
//=============================================================//
define("QW_DIR_WIKI", "wiki");
define("QW_PAGE_INDEX", "index");
define("QW_PAGE_404", "__wiki__" . DIRECTORY_SEPARATOR . "404");

//=============================================================//
// LOCALIZATION & VERSIONING
//=============================================================//
define("QW_DEFAULT_LANG", "en");

//=============================================================//
// SECURITY & FEATURES
//=============================================================//
define("QW_DISABLE_INFO_PAGE", false);
