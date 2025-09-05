<?php
// Version simple pour consulter les logs depuis mobile ou autre appareil
require_once('config.php');
setNoCacheHeaders();
$logFile = LOG_FILE_PATH;
$action = $_GET['action'] ?? 'view';

if ($action === 'clear') {
    if (file_exists($logFile)) {
        file_put_contents($logFile, '');
        echo "✅ Logs vidés<br><a href='quick-logs.php'>Retour</a>";
        exit();
    }
}

echo "<!DOCTYPE html>";
echo "<html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<title>📋 Logs Debug Rapide</title>";
echo "<style>body{font-family:monospace;font-size:12px;margin:10px;background:#000;color:#0f0;} ";
echo ".log{margin:2px 0;word-wrap:break-word;} .error{color:#f00;} .success{color:#0f0;} .info{color:#0af;} ";
echo ".header{color:#ff0;font-weight:bold;margin:10px 0;} .controls{margin:10px 0;} ";
echo "a{color:#0af;text-decoration:none;margin-right:10px;} button{padding:5px;margin:2px;}";
echo "</style></head><body>";

echo "<div class='header'>📋 LOGS DEBUG - " . date('H:i:s') . "</div>";
echo "<div class='controls'>";
echo "<a href='?'>🔄 Actualiser</a>";
echo "<a href='?action=clear' onclick='return confirm(\"Vider les logs?\")'>🗑️ Vider</a>";
echo "<a href='logs-viewer.php'>📊 Interface Complète</a>";
echo "</div>";

if (file_exists($logFile)) {
    $content = file_get_contents($logFile);
    if (trim($content)) {
        $lines = explode("\n", $content);
        $recentLines = array_slice(array_filter($lines), -50); // 50 dernières lignes
        
        echo "<div style='font-size:11px;color:#888;margin:10px 0;'>";
        echo "Affichage des " . count($recentLines) . " dernières lignes (sur " . count($lines) . " total)";
        echo "</div>";
        
        foreach ($recentLines as $line) {
            if (empty(trim($line))) continue;
            
            $class = 'log';
            if (strpos($line, '❌') !== false || strpos($line, 'ERROR') !== false) {
                $class .= ' error';
            } elseif (strpos($line, '✅') !== false || strpos($line, 'SUCCESS') !== false) {
                $class .= ' success'; 
            } elseif (strpos($line, '🍎') !== false || strpos($line, 'hotspot-detect') !== false) {
                $class .= ' info';
            }
            
            echo "<div class='{$class}'>" . htmlspecialchars($line) . "</div>";
        }
    } else {
        echo "<div class='log'>📭 Aucun log disponible</div>";
    }
} else {
    echo "<div class='log error'>❌ Fichier de log non trouvé: {$logFile}</div>";
}

echo "<script>setTimeout(function(){location.reload();}, 10000);</script>"; // Auto-refresh toutes les 10s
echo "</body></html>";
?> 