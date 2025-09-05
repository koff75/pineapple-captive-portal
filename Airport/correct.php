<?php
require_once('config.php');
require_once('helper.php');
$destination = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "";
setNoCacheHeaders();
header("Content-Type: text/html; charset=UTF-8");

// Vérifier l'authentification avec la fonction centralisée et le referer
if (!isClientAuthenticated() || 
    !isset($_SERVER['HTTP_REFERER']) || 
    strpos($_SERVER['HTTP_REFERER'], 'checking.php') === false) {
    // Redirect to checking.php if conditions are not met
    header("Location: checking.php");
    exit();
}

// Libérer le client sur le réseau (SANS iptables)
$clientIP = $_SERVER['REMOTE_ADDR'];
$clientMAC = getClientMac($clientIP);

writeLog("[CORRECT] Client IP: $clientIP, MAC: $clientMAC", 'INFO');

// Ajouter à la liste des clients autorisés - Écriture robuste dans tous les fichiers
$authorizedFiles = [
    '/tmp/authorized_clients.txt' => "$clientMAC|$clientIP|" . date('Y-m-d H:i:s'),
    '/tmp/internet_clients.txt' => $clientMAC,
    '/tmp/authorized_macs.txt' => $clientMAC
];

foreach ($authorizedFiles as $authFile => $entry) {
    // Créer le répertoire si nécessaire
    $dir = dirname($authFile);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    // Vérifier si l'entrée existe déjà pour éviter les doublons
    $currentContent = file_exists($authFile) ? file_get_contents($authFile) : '';
    if (strpos($currentContent, $clientMAC) === false) {
        file_put_contents($authFile, $entry . "\n", FILE_APPEND | LOCK_EX);
        writeLog("[CORRECT] MAC ajouté à " . basename($authFile) . ": $clientMAC", 'SUCCESS');
    }
}

// Écrire dans le fichier ACL pour EvilPortal/PineAP si disponible
$evilPortalACL = '/pineapple/modules/evilportal/includes/autoauth';
if (is_dir('/pineapple/modules/evilportal/')) {
    $evilContent = file_exists($evilPortalACL) ? file_get_contents($evilPortalACL) : '';
    if (strpos($evilContent, $clientMAC) === false) {
        file_put_contents($evilPortalACL, $clientMAC . "\n", FILE_APPEND | LOCK_EX);
        writeLog("[CORRECT] MAC ajouté à EvilPortal autoauth: $clientMAC", 'INFO');
    }
}

// Vérifier ACL Allow message
$ACLMessage = '';
if (file_exists(ACL_ALLOW_FILE) && 
    strpos(file_get_contents(ACL_ALLOW_FILE), 'true') !== false) {
    $ACLMessage = 'Added: ' . getClientMac($_SERVER['REMOTE_ADDR']) . ' to ACL Allowed List.';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta charset="UTF-8">
    <link rel="stylesheet" href="css/bootstrap-4.3.1.min.css">
    <script type="text/javascript" src="js/jquery-3.7.1.min.js"></script>
    <script type="text/javascript" src="js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="style.css">
    <script type="text/javascript" src="func-improved.js"></script>

    <script>
        var destinationValue = "<?php echo $destination; ?>";
        
        // Afficher immédiatement le contenu au cas où JavaScript ne fonctionne pas
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page correcte chargée');
            document.body.style.display = 'block';
        });
        
        // Fonction de debug qui écrit dans /tmp avec gestion d'erreur
        function debugLog(message) {
            try {
                var xhr = new XMLHttpRequest();
                var url = "./debug_log.php";
                var timestamp = new Date().toISOString();
                var params = "message=" + encodeURIComponent("[" + timestamp + "] " + message);
                
                xhr.open("POST", url, true);
                xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                xhr.onerror = function() {
                    console.log('Erreur debug log:', message);
                };
                xhr.send(params);
            } catch (e) {
                console.log('Erreur debugLog:', e.message);
            }
        }
        
        // Logique complète sans redirections externes pour les fenêtres captives
        try {
            // Fonction pour déclencher la fermeture automatique iOS/macOS
            function triggerCaptivePortalClose() {
                debugLog("🍎 Déclenchement de la fermeture automatique du portail captif");
                
                // Appeler hotspot-detect.php pour que l'OS détecte le changement d'état
                var xhr = new XMLHttpRequest();
                xhr.open('GET', './hotspot-detect.php', true);
                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4 && xhr.status === 200) {
                        if (xhr.responseText.indexOf('Success') !== -1) {
                            debugLog("🎉 Success détecté - l'OS va fermer le portail captif automatiquement");
                            // Mettre à jour l'interface pour indiquer le succès
                            var countdownElement = document.getElementById('countdown');
                            if (countdownElement) {
                                countdownElement.innerHTML = '<span style="color: green;">✅ Connecté ! La fenêtre va se fermer automatiquement.</span>';
                            }
                        }
                    }
                };
                xhr.send();
            }

            function auth_success(targetValue) {
                debugLog("✅ Authentification réussie pour: " + targetValue);
                debugLog("🌐 Client autorisé, l'OS va détecter la connectivité");
            }

            // Fonction de fermeture optimisée pour les portails captifs
            function handleCaptivePortalSuccess() {
                debugLog("🌐 Gestion du succès du portail captif...");
                
                // Déclencher les vérifications de connectivité pour tous les OS
                var testUrls = [
                    './hotspot-detect.php',      // iOS/macOS detection
                    './generate_204',            // Android detection
                    '/hotspot-detect.html',      // Fallback iOS
                    '/library/test/success.html' // Fallback iOS
                ];
                
                // Appeler chaque URL pour déclencher les vérifications OS
                testUrls.forEach(function(url, index) {
                    setTimeout(function() {
                        var xhr = new XMLHttpRequest();
                        xhr.open('GET', url, true);
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 || xhr.status === 204) {
                                    debugLog("✅ Test connectivité " + url + ": Success (status " + xhr.status + ")");
                                    
                                    // Mettre à jour l'interface utilisateur
                                    var countdownElement = document.getElementById('countdown');
                                    if (countdownElement) {
                                        countdownElement.innerHTML = '<span style="color: green;">✅ Connecté ! Vous pouvez fermer cette fenêtre.</span>';
                                    }
                                }
                            }
                        };
                        xhr.send();
                    }, index * 200); // Espacer les requêtes de 200ms
                });
                
                // Mettre à jour l'interface après quelques secondes
                setTimeout(function() {
                    var countdownElement = document.getElementById('countdown');
                    if (countdownElement) {
                        countdownElement.innerHTML = '<span style="color: green;">🎉 Connexion établie ! La fenêtre va se fermer automatiquement.</span>';
                    }
                    
                    // Masquer le bouton de redirection car nous ne voulons pas de redirection externe
                    var continueButton = document.querySelector('button[onclick="continueManually()"]');
                    if (continueButton) {
                        continueButton.style.display = 'none';
                    }
                    
                    // Afficher un message de succès final
                    var cardBody = document.querySelector('.card-body');
                    if (cardBody) {
                        var successMsg = document.createElement('div');
                        successMsg.className = 'alert alert-success mt-3';
                        successMsg.innerHTML = '<strong>🌐 Internet accessible !</strong><br>Vous pouvez maintenant fermer cette fenêtre et utiliser Internet normalement.';
                        cardBody.appendChild(successMsg);
                    }
                }, 3000);
            }

            // Fonction pour fermer manuellement (sans redirection externe)
            function continueManually() {
                try {
                    clearInterval(countdownInterval);
                    document.getElementById('countdown').innerHTML = '<span style="color: green;">🌐 Connexion en cours...</span>';
                    
                    // Au lieu de rediriger, juste déclencher les tests de connectivité
                    handleCaptivePortalSuccess();
                    
                    // Tenter de fermer la fenêtre si c'est possible (pour les fenêtres captives)
                    setTimeout(function() {
                        try {
                            if (window.close && (window.opener || window.parent !== window)) {
                                window.close();
                            }
                        } catch (e) {
                            debugLog("Impossible de fermer la fenêtre automatiquement: " + e.message);
                        }
                    }, 2000);
                } catch (e) {
                    debugLog("Erreur dans continueManually: " + e.message);
                }
            }

            // Exposer la fonction globalement
            window.continueManually = continueManually;

            // Compte à rebours et barre de progression
            var countdown = 5; // Augmenté à 5 secondes pour laisser le temps aux OS de détecter
            var countdownInterval = setInterval(function() {
                try {
                    countdown--;
                    var timerElement = document.getElementById('timer');
                    if (timerElement) {
                        timerElement.textContent = countdown;
                    }
                    
                    // Mettre à jour la barre de progression
                    var progressElement = document.getElementById('progress-bar');
                    if (progressElement) {
                        var progress = ((5 - countdown) / 5) * 100;
                        progressElement.style.width = progress + '%';
                    }
                    
                    if (countdown <= 0) {
                        clearInterval(countdownInterval);
                        handleCaptivePortalSuccess();
                    }
                } catch (e) {
                    debugLog("Erreur dans countdown: " + e.message);
                    clearInterval(countdownInterval);
                }
            }, 1000);

            // Démarrer l'authentification immédiatement
            setTimeout(function() {
                debugLog("🔑 Authentification automatique...");
                auth_success(destinationValue);
            }, 1000);
            
            // Déclencher immédiatement la vérification pour fermeture automatique
            triggerCaptivePortalClose();

        } catch (e) {
            console.log('Erreur JavaScript globale:', e);
            // Fallback ultime
            document.getElementById('simple-fallback').style.display = 'block';
            document.getElementById('main-content').style.display = 'none';
        }
    </script>
    <style>
        /* Fallback CSS pour assurer l'affichage sur iOS */
        body {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        .container {
            max-width: 100% !important;
        }
        /* Style de base au cas où Bootstrap ne charge pas */
        .fallback-container {
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 20px;
        }
        .fallback-success {
            color: #28a745;
            font-size: 24px;
            font-weight: bold;
        }
        .fallback-button {
            background: #28a745;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            cursor: pointer;
        }
    </style>
    <title><?= $ssid ?></title>
</head>

<body>
    <!-- Version fallback sans Bootstrap au cas où les CSS ne chargent pas -->
    <noscript>
        <div class="fallback-container">
            <div class="fallback-success">✅ Connexion réussie !</div>
            <p>Votre appareil est maintenant connecté au réseau WiFi.</p>
            <p><strong>MAC autorisé: <?= htmlspecialchars($clientMAC); ?></strong></p>
            <button class="fallback-button" onclick="if(window.close){window.close();}else{alert('Vous pouvez fermer cette fenêtre manuellement.');}">
                ✅ Fermer la fenêtre
            </button>
        </div>
    </noscript>

    <!-- Version principale avec Bootstrap -->
    <div class="container mt-5" id="main-content">
        <div class="form-row justify-content-center">
            <div class="col-md-6">
                <div class="card rounded-lg border-light shadow">
                    <div class="card-body text-center">
                        <!-- Connexion réussie -->
                        <h3 class="card-title text-center text-success">
                            ✅ Connexion r&eacute;ussie !
                        </h3>
                        <div class="alert alert-success" role="alert">
                            <strong>😊 Authentification r&eacute;ussie !</strong><br>
                            Votre appareil est maintenant connect&eacute; au r&eacute;seau WiFi.<br>
                            <small><strong>MAC autorisé:</strong> <?= htmlspecialchars($clientMAC); ?></small>
                        </div>
                        
                        <?php if (!empty($ACLMessage)): ?>
                        <div class="alert alert-info" role="alert">
                            <strong>✅ ACL Autorisé</strong><br>
                            <?= htmlspecialchars($ACLMessage); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div id="countdown" class="text-center mt-3 mb-3 font-weight-bold" style="color: #28a745;">
                            Fermeture automatique dans <span id="timer">5</span> secondes...
                        </div>
                        
                        <div class="progress mt-3 mb-3" style="height: 8px;">
                            <div id="progress-bar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                        </div>
                        
                        <!-- Bouton continuer -->
                        <button type="button" class="btn btn-success btn-lg" onclick="continueManually()">
                            ✅ Fermer maintenant
                        </button>
                        
                        <!-- Fallback simple si Bootstrap ne fonctionne pas -->
                        <div id="simple-fallback" style="display: none; padding: 20px; text-align: center;">
                            <h2 style="color: #28a745;">✅ Connexion réussie !</h2>
                            <p>Votre appareil est connecté au WiFi.</p>
                            <p><strong>MAC autorisé: <?= htmlspecialchars($clientMAC); ?></strong></p>
                            <button style="background: #28a745; color: white; padding: 15px 30px; border: none; border-radius: 5px; font-size: 18px;" onclick="continueManually()">
                                ✅ Fermer la fenêtre
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 