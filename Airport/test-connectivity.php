<?php
/**
 * Script de test pour vérifier la connectivité après authentification
 */
require_once('config.php');
require_once('helper.php');

header("Content-Type: text/html; charset=UTF-8");
setNoCacheHeaders();

$clientIP = $_SERVER['REMOTE_ADDR'];
$clientMAC = getClientMac($clientIP);
$isAuthenticated = isClientAuthenticated();

// Tester les fichiers d'autorisation
$authFiles = [
    '/tmp/authorized_clients.txt',
    '/tmp/internet_clients.txt', 
    '/tmp/authorized_macs.txt'
];

$authFileStatus = [];
foreach ($authFiles as $file) {
    $exists = file_exists($file);
    $hasMAC = false;
    if ($exists) {
        $content = file_get_contents($file);
        $hasMAC = strpos($content, $clientMAC) !== false;
    }
    $authFileStatus[$file] = ['exists' => $exists, 'hasMAC' => $hasMAC];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Connectivité - Airport Portal</title>
    <link rel="stylesheet" href="css/bootstrap-4.3.1.min.css">
    <style>
        .status-ok { color: #28a745; }
        .status-error { color: #dc3545; }
        .test-card { margin-bottom: 20px; }
        .endpoint-test { margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2>🔧 Test de Connectivité - Airport Portal</h2>
        
        <div class="card test-card">
            <div class="card-header"><h4>📊 État du Client</h4></div>
            <div class="card-body">
                <p><strong>IP Client:</strong> <?= htmlspecialchars($clientIP) ?></p>
                <p><strong>MAC Client:</strong> <?= htmlspecialchars($clientMAC) ?></p>
                <p><strong>Authentifié:</strong> 
                    <span class="<?= $isAuthenticated ? 'status-ok' : 'status-error' ?>">
                        <?= $isAuthenticated ? '✅ OUI' : '❌ NON' ?>
                    </span>
                </p>
            </div>
        </div>

        <div class="card test-card">
            <div class="card-header"><h4>📁 Fichiers d'Autorisation</h4></div>
            <div class="card-body">
                <?php foreach ($authFileStatus as $file => $status): ?>
                    <div class="endpoint-test">
                        <strong><?= basename($file) ?>:</strong>
                        <span class="<?= $status['exists'] ? 'status-ok' : 'status-error' ?>">
                            <?= $status['exists'] ? '✅ Existe' : '❌ Absent' ?>
                        </span>
                        <?php if ($status['exists']): ?>
                            | <span class="<?= $status['hasMAC'] ? 'status-ok' : 'status-error' ?>">
                                <?= $status['hasMAC'] ? '✅ MAC trouvé' : '❌ MAC absent' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card test-card">
            <div class="card-header"><h4>🌐 Test des Endpoints</h4></div>
            <div class="card-body">
                <div class="endpoint-test">
                    <strong>hotspot-detect.php (Apple):</strong>
                    <button onclick="testEndpoint('hotspot-detect.php', 'hotspot-result')" class="btn btn-sm btn-primary">Tester</button>
                    <div id="hotspot-result" class="mt-2"></div>
                </div>
                
                <div class="endpoint-test">
                    <strong>generate_204 (Android):</strong>
                    <button onclick="testEndpoint('generate_204', 'android-result')" class="btn btn-sm btn-primary">Tester</button>
                    <div id="android-result" class="mt-2"></div>
                </div>
            </div>
        </div>

        <div class="card test-card">
            <div class="card-header"><h4>📋 Actions</h4></div>
            <div class="card-body">
                <a href="default.php" class="btn btn-secondary">← Retour au portail</a>
                <a href="logs-viewer.php" class="btn btn-info">📋 Voir les logs</a>
                <button onclick="location.reload()" class="btn btn-primary">🔄 Actualiser</button>
            </div>
        </div>
    </div>

    <script>
        function testEndpoint(endpoint, resultDiv) {
            const resultElement = document.getElementById(resultDiv);
            resultElement.innerHTML = '<span style="color: #007bff;">⏳ Test en cours...</span>';
            
            fetch(endpoint)
                .then(response => {
                    if (response.status === 204) {
                        resultElement.innerHTML = '<span class="status-ok">✅ 204 No Content (Succès Android)</span>';
                    } else if (response.ok) {
                        return response.text().then(text => {
                            if (text.includes('Success')) {
                                resultElement.innerHTML = '<span class="status-ok">✅ Success (Authentifié)</span>';
                            } else {
                                resultElement.innerHTML = '<span class="status-error">❌ Réponse inattendue: ' + text + '</span>';
                            }
                        });
                    } else {
                        resultElement.innerHTML = '<span class="status-error">❌ Erreur HTTP ' + response.status + '</span>';
                    }
                })
                .catch(error => {
                    resultElement.innerHTML = '<span class="status-error">❌ Erreur: ' + error.message + '</span>';
                });
        }
    </script>
</body>
</html> 