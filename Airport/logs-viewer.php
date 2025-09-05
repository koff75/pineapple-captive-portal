<?php
// Interface de visualisation des logs en temps réel
require_once('config.php');
setNoCacheHeaders();

$action = $_GET['action'] ?? 'view';
$logFile = LOG_FILE_PATH;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔍 Logs Debug - Portail Captif</title>
    <style>
        body { 
            font-family: 'Courier New', monospace; 
            margin: 0; 
            padding: 20px; 
            background: #1e1e1e; 
            color: #fff; 
        }
        .header {
            background: #2d2d2d;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .controls {
            background: #2d2d2d;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .controls button {
            margin: 5px;
            padding: 8px 15px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-refresh { background: #4CAF50; color: white; }
        .btn-clear { background: #f44336; color: white; }
        .btn-download { background: #2196F3; color: white; }
        .btn-auto { background: #FF9800; color: white; }
        .log-container {
            background: #000;
            border: 1px solid #444;
            border-radius: 5px;
            padding: 15px;
            height: 70vh;
            overflow-y: auto;
            font-size: 12px;
            line-height: 1.4;
        }
        .log-line {
            margin-bottom: 5px;
            word-wrap: break-word;
        }
        .log-timestamp { color: #90CAF9; }
        .log-level-error { color: #f44336; font-weight: bold; }
        .log-level-success { color: #4CAF50; font-weight: bold; }
        .log-level-warning { color: #FF9800; font-weight: bold; }
        .log-level-info { color: #2196F3; }
        .log-component { color: #9C27B0; font-weight: bold; }
        .status {
            position: fixed;
            top: 10px;
            right: 10px;
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: bold;
        }
        .status.auto { background: #4CAF50; color: white; }
        .status.manual { background: #FF9800; color: white; }
        .stats {
            background: #2d2d2d;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-around;
            text-align: center;
        }
        .stat-item {
            flex: 1;
            padding: 5px;
        }
        .stat-number {
            font-size: 20px;
            font-weight: bold;
            color: #4CAF50;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔍 Logs Debug - Portail Captif</h1>
        <p>Surveillance en temps réel de l'authentification</p>
    </div>

    <div class="stats">
        <div class="stat-item">
            <div class="stat-number" id="log-count">0</div>
            <div>Logs</div>
        </div>
        <div class="stat-item">
            <div class="stat-number" id="auth-attempts">0</div>
            <div>Tentatives Auth</div>
        </div>
        <div class="stat-item">
            <div class="stat-number" id="success-count">0</div>
            <div>Succès</div>
        </div>
        <div class="stat-item">
            <div class="stat-number" id="ios-requests">0</div>
            <div>Requêtes iOS</div>
        </div>
    </div>

    <div class="controls">
        <button class="btn-refresh" onclick="refreshLogs()">🔄 Actualiser</button>
        <button class="btn-clear" onclick="clearLogs()">🗑️ Vider Logs</button>
        <button class="btn-download" onclick="downloadLogs()">💾 Télécharger</button>
        <button class="btn-auto" id="auto-btn" onclick="toggleAuto()">⏸️ Arrêter Auto</button>
    </div>

    <div class="status auto" id="status">Auto-actualisation: ON</div>

    <div class="log-container" id="log-container">
        <div class="log-line">📋 Chargement des logs...</div>
    </div>

    <script>
        let autoRefresh = true;
        let refreshInterval;
        let stats = { logs: 0, auth: 0, success: 0, ios: 0 };

        function formatLogLine(line) {
            if (!line.trim()) return '';
            
            // Détecter les composants
            line = line.replace(/\[CORRECT\]/g, '<span class="log-component">[CORRECT]</span>');
            line = line.replace(/\[DEFAULT\]/g, '<span class="log-component">[DEFAULT]</span>');
            line = line.replace(/\[CHECKING\]/g, '<span class="log-component">[CHECKING]</span>');
            line = line.replace(/\[RUN_TEST\]/g, '<span class="log-component">[RUN_TEST]</span>');
            
            // Détecter les niveaux de log
            if (line.includes('SUCCESS') || line.includes('✅')) {
                line = '<span class="log-level-success">' + line + '</span>';
                stats.success++;
            } else if (line.includes('ERROR') || line.includes('❌')) {
                line = '<span class="log-level-error">' + line + '</span>';
            } else if (line.includes('WARNING') || line.includes('⚠️')) {
                line = '<span class="log-level-warning">' + line + '</span>';
            } else if (line.includes('🍎') || line.includes('hotspot-detect')) {
                line = '<span class="log-level-info">' + line + '</span>';
                stats.ios++;
            }
            
            // Compter les tentatives d'auth
            if (line.includes('Test du mot de passe') || line.includes('🔑')) {
                stats.auth++;
            }
            
            // Formater timestamp
            line = line.replace(/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/g, 
                '<span class="log-timestamp">[$1]</span>');
            
            stats.logs++;
            return '<div class="log-line">' + line + '</div>';
        }

        function refreshLogs() {
            fetch('?action=get_logs')
                .then(response => response.text())
                .then(data => {
                    // Reset stats
                    stats = { logs: 0, auth: 0, success: 0, ios: 0 };
                    
                    if (data.trim()) {
                        const lines = data.split('\n');
                        const formattedLines = lines.map(formatLogLine).filter(line => line.trim());
                        document.getElementById('log-container').innerHTML = formattedLines.join('');
                    } else {
                        document.getElementById('log-container').innerHTML = '<div class="log-line">📭 Aucun log disponible</div>';
                    }
                    
                    // Scroll to bottom
                    const container = document.getElementById('log-container');
                    container.scrollTop = container.scrollHeight;
                    
                    // Update stats
                    document.getElementById('log-count').textContent = stats.logs;
                    document.getElementById('auth-attempts').textContent = stats.auth;
                    document.getElementById('success-count').textContent = stats.success;
                    document.getElementById('ios-requests').textContent = stats.ios;
                })
                .catch(error => {
                    document.getElementById('log-container').innerHTML = 
                        '<div class="log-line log-level-error">❌ Erreur lors du chargement: ' + error + '</div>';
                });
        }

        function clearLogs() {
            if (window.confirm && confirm('Êtes-vous sûr de vouloir vider tous les logs ?')) {
                fetch('?action=clear_logs')
                    .then(() => {
                        refreshLogs();
                        // Utiliser console.log au lieu d'alert pour éviter les popups
                        console.log('✅ Logs vidés');
                        // Afficher un message dans l'interface
                        const container = document.getElementById('log-container');
                        container.innerHTML = '<div class="log-line log-level-success">✅ Logs vidés avec succès</div>';
                    });
            }
        }

        function downloadLogs() {
            window.open('?action=download_logs', '_blank');
        }

        function toggleAuto() {
            autoRefresh = !autoRefresh;
            const btn = document.getElementById('auto-btn');
            const status = document.getElementById('status');
            
            if (autoRefresh) {
                btn.innerHTML = '⏸️ Arrêter Auto';
                status.innerHTML = 'Auto-actualisation: ON';
                status.className = 'status auto';
                startAutoRefresh();
            } else {
                btn.innerHTML = '▶️ Démarrer Auto';
                status.innerHTML = 'Auto-actualisation: OFF';
                status.className = 'status manual';
                stopAutoRefresh();
            }
        }

        function startAutoRefresh() {
            refreshInterval = setInterval(refreshLogs, 2000); // Actualiser toutes les 2 secondes
        }

        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        }

        // Initialisation
        refreshLogs();
        startAutoRefresh();
        
        // Actualisation au focus de la fenêtre
        window.addEventListener('focus', refreshLogs);
    </script>
</body>
</html>

<?php
// Gérer les actions AJAX
if ($action === 'get_logs') {
    if (file_exists($logFile)) {
        // Lire les dernières 200 lignes pour éviter les fichiers trop volumineux
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $recentLines = array_slice($lines, -200);
        echo implode("\n", $recentLines);
    } else {
        echo "Aucun fichier de log trouvé.";
    }
    exit();
}

if ($action === 'clear_logs') {
    if (file_exists($logFile)) {
        file_put_contents($logFile, '');
    }
    echo "OK";
    exit();
}

if ($action === 'download_logs') {
    if (file_exists($logFile)) {
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="airport_debug_' . date('Y-m-d_H-i-s') . '.log"');
        readfile($logFile);
    } else {
        echo "Aucun fichier de log à télécharger.";
    }
    exit();
}
?> 