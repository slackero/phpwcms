<?php
/**
 * phpwcms
 *
 * Loads the bundled Microsoft Entra ID OAuth2 provider classes.
 * The Composer autoloader must be loaded first for league/oauth2-client.
 */

require_once __DIR__ . '/EntraID.php';
require_once __DIR__ . '/EntraIDResourceOwner.php';
