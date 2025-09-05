<?php
/**
 * Configuration centralisée du portail captif Airport
 */

// Chemins des fichiers de log
define('LOG_FILE_PATH', '/tmp/airport_debug.log');
define('LOOT_FILE_PATH', '/pineapple/modules/evilportal/log/loot.txt');
define('CAP_FILE_PATH', '/pineapple/modules/evilportal/log/demo.cap');

// Configuration du portail
define('PORTAL_NAME', 'Airport');
define('PORTAL_TIMEOUT', 30); // Timeout en secondes pour aircrack-ng

// Fichiers temporaires pour l'authentification
define('PASSWORD_ATTEMPT_FILE', '/tmp/airport_password_attempt.txt');
define('AUTH_RESULT_FILE', '/tmp/airport_auth_result.txt');
define('AUTH_STATUS_FILE', '/tmp/airport_auth_status.txt');
define('ACL_ALLOW_FILE', '/tmp/airport_aclallow.txt');

// URLs de redirection pour la fermeture iOS
define('IOS_DETECTION_URLS', [
    './hotspot-detect.php',
    'http://captive.apple.com/hotspot-detect.html',
    'http://www.google.com'
]);

// Configuration de debug
define('DEBUG_ENABLED', true);
define('VERBOSE_LOGGING', true);

// Headers de cache standard
function setNoCacheHeaders() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
}

// Fonction de log centralisée
function writeLog($message, $level = 'INFO') {
    if (DEBUG_ENABLED) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
        file_put_contents(LOG_FILE_PATH, $logEntry, FILE_APPEND | LOCK_EX);
    }
}

// Fonction pour vérifier l'état d'authentification
function isClientAuthenticated() {
    return file_exists(AUTH_STATUS_FILE) && 
           strpos(file_get_contents(AUTH_STATUS_FILE), 'SUCCESS') !== false;
}

// Fonction pour définir l'état d'authentification
function setAuthenticationStatus($status) {
    file_put_contents(AUTH_STATUS_FILE, $status, LOCK_EX);
    writeLog("État d'authentification défini : $status", 'INFO');
}
?> 