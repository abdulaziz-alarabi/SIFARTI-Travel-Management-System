<?php
/**
 * Loaded first by every page: config, DB, helpers, auth, session, security headers.
 */
define('ROOT_PATH', dirname(__DIR__));

$GLOBALS['SIFARTI_CFG'] = require ROOT_PATH . '/config/config.php';

function cfg(string $key, $default = null)
{
    return $GLOBALS['SIFARTI_CFG'][$key] ?? $default;
}

error_reporting(E_ALL);
ini_set('display_errors', cfg('debug') ? '1' : '0');

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/helpers.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/services.php';

sifarti_session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
