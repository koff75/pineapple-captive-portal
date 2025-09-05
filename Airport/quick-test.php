<?php
// Test rapide - affichage minimal pour diagnostic
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Test Rapide</title></head><body>";
echo "<h1>🧪 Test Rapide Portail Captif</h1>";

try {
    require_once('config.php');
    echo "<p>✅ Config chargé</p>";
    
    require_once('helper.php');
    echo "<p>✅ Helper chargé</p>";
    
    $ip = $_SERVER['REMOTE_ADDR'];
    echo "<p><strong>IP:</strong> $ip</p>";
    
    $mac = getClientMac($ip);
    echo "<p><strong>MAC:</strong> $mac</p>";
    
    $auth = isClientAuthenticated();
    echo "<p><strong>Authentifié:</strong> " . ($auth ? "✅ OUI" : "❌ NON") . "</p>";
    
    // Test hotspot-detect
    echo "<h2>Test hotspot-detect.php</h2>";
    echo "<script>
        fetch('hotspot-detect.php')
        .then(r => r.text())
        .then(t => {
            document.getElementById('hotspot').innerHTML = t.includes('Success') ? '✅ Success' : '❌ ' + t;
        })
        .catch(e => document.getElementById('hotspot').innerHTML = '❌ ' + e);
    </script>";
    echo "<div id='hotspot'>⏳ Test...</div>";
    
    // Test generate_204
    echo "<h2>Test generate_204</h2>";
    echo "<script>
        fetch('generate_204')
        .then(r => {
            document.getElementById('android').innerHTML = r.status === 204 ? '✅ 204 OK' : '❌ Status: ' + r.status;
        })
        .catch(e => document.getElementById('android').innerHTML = '❌ ' + e);
    </script>";
    echo "<div id='android'>⏳ Test...</div>";
    
    echo "<br><a href='diagnostic.php'>📋 Diagnostic complet</a> | <a href='default.php'>🏠 Portail</a>";
    
} catch (Exception $e) {
    echo "<p>❌ ERREUR: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?> 