<?php
require_once('config.php');
require_once('helper.php');

// Récupérer l'URI de la requête
$requestUri = $_SERVER['REQUEST_URI'] ?? 'unknown';

// Vérifier l'authentification
$clientIP = $_SERVER['REMOTE_ADDR'];
$clientMAC = getClientMac($clientIP);

// Vérifier l'état d'authentification de plusieurs façons
$isAuthenticated = isClientAuthenticated();

// Vérification additionnelle via les fichiers d'autorisation
$authorizedFiles = [
    '/tmp/authorized_clients.txt',
    '/tmp/internet_clients.txt',
    '/tmp/authorized_macs.txt'
];

$isInAuthorizedList = false;
foreach ($authorizedFiles as $authFile) {
    if (file_exists($authFile)) {
        $content = file_get_contents($authFile);
        if (strpos($content, $clientMAC) !== false) {
            $isInAuthorizedList = true;
            break;
        }
    }
}

// Client authentifié si l'une des méthodes le confirme
$finalAuthStatus = $isAuthenticated || $isInAuthorizedList;

if ($finalAuthStatus) {
    // AUTHENTIFIÉ → Retourner Success
    
    // Log pour debug
    writeLog("hotspot-detect: CLIENT AUTHENTIFIÉ - MAC: $clientMAC, IP: $clientIP, URI: $requestUri", 'SUCCESS');
    
    // Déterminer le type de réponse selon l'URL
    if (strpos($requestUri, 'library/test/success.html') !== false || 
        strpos($requestUri, 'hotspot-detect.html') !== false) {
        // Format HTML pour les requêtes Apple spécifiques
        header("Content-Type: text/html; charset=UTF-8");
        echo '<HTML><HEAD><TITLE>Success</TITLE></HEAD><BODY>Success</BODY></HTML>';
    } else {
        // Format texte simple pour autres tests
        header("Content-Type: text/plain; charset=UTF-8");
        echo 'Success';
    }
    
    exit();
} else {
    // PAS AUTHENTIFIÉ → Rediriger vers la page d'authentification
    
    // Log pour debug
    writeLog("hotspot-detect: CLIENT NON AUTHENTIFIÉ - Redirection vers auth - MAC: $clientMAC, URI: $requestUri", 'INFO');
    
    header("Location: default.php");
    exit();
}
?> 