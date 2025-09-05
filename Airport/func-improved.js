// JavaScript amélioré pour portail captif avec synchronisation et gestion d'erreurs

// Variables globales
var testInProgress = false;
var testTimeout = null;

// Fonction pour écrire dans les logs (globale)
function logToFile(message) {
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
        console.log('Erreur logToFile:', e.message);
    }
}

// Fonction de redirection vers checking.php
function redirect() {
    setTimeout(function() {
        var ACLAllowChecked = $('#ACLAllow').prop('checked');
        var redirectURL = "checking.php" + (ACLAllowChecked ? '?ACLAllow=1' : '');
        // Redirection vers checking.php
        window.location = redirectURL;
    }, 1000);
}

// Fonction pour retourner à la page principale
function GoBack() {
    setTimeout(function() {
        window.location = "default.php";
    }, 100);
}

// Fonction pour afficher un message d'erreur
function showError(message) {
    $('#loading-message').html('<span style="color: red;">❌ ' + message + '</span>');
    setTimeout(function() {
        $('#loading-message').text('');
        $('#loginForm button[type="submit"]').prop('disabled', false);
    }, 5000);
}

// Fonction pour afficher un message de succès
function showSuccess(message) {
    $('#loading-message').html('<span style="color: green;">✅ ' + message + '</span>');
}

// Fonction pour tester le mot de passe via run_test.php avec synchronisation
function runTest() {
    return new Promise(function(resolve, reject) {
        if (testInProgress) {
            reject("Un test est déjà en cours");
            return;
        }
        
        testInProgress = true;
        var password = document.getElementById('password').value;
        
        if (!password || password.trim() === '') {
            testInProgress = false;
            reject("Veuillez saisir un mot de passe");
            return;
        }
        
        // Test du mot de passe
        logToFile("[DEFAULT] Test du mot de passe: " + password.substring(0, 3) + "***");
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', './run_test.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
        xhr.setRequestHeader('Pragma', 'no-cache');
        xhr.setRequestHeader('Expires', '0');
        
        // Timeout de 30 secondes pour éviter les blocages
        testTimeout = setTimeout(function() {
            xhr.abort();
            testInProgress = false;
            reject("Timeout : Le test prend trop de temps");
        }, 30000);
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                clearTimeout(testTimeout);
                testInProgress = false;
                
                if (xhr.status === 200) {
                    var responseText = xhr.responseText.trim();
                    // Traitement de la réponse
                    logToFile("[DEFAULT] Réponse de run_test.php: " + responseText);
                    resolve(responseText);
                } else {
                    reject("Erreur serveur: " + xhr.status);
                }
            }
        };
        
        xhr.onerror = function() {
            clearTimeout(testTimeout);
            testInProgress = false;
            reject("Erreur de connexion au serveur");
        };
        
        xhr.send('password=' + encodeURIComponent(password));
    });
}

// Fonction pour vérifier si le fichier de résultat est prêt
function checkResultReady() {
    return new Promise(function(resolve, reject) {
        var maxAttempts = 15; // 15 tentatives = 15 secondes max
        var attempt = 0;
        
        function poll() {
            attempt++;
            // Vérification en cours
            
            // Faire une requête pour vérifier si le fichier est prêt
            var xhr = new XMLHttpRequest();
            xhr.open('GET', './check-result.php', true);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        var response = xhr.responseText.trim();
                        if (response === 'READY') {
                            // Résultat prêt
                            resolve();
                            return;
                        }
                    }
                    
                    if (attempt >= maxAttempts) {
                        reject("Timeout : Le test ne se termine pas");
                        return;
                    }
                    
                    // Attendre 1 seconde avant la prochaine tentative
                    setTimeout(poll, 1000);
                }
            };
            
            xhr.onerror = function() {
                if (attempt >= maxAttempts) {
                    reject("Erreur lors de la vérification du résultat");
                    return;
                }
                setTimeout(poll, 1000);
            };
            
            xhr.send();
        }
        
        poll();
    });
}

// Fonction principale de soumission du formulaire avec gestion d'erreurs
function submitForm() {
    // Soumission du formulaire
    logToFile("[DEFAULT] Soumission du formulaire déclenchée");
    
    // Désactiver le bouton pour éviter les soumissions multiples
    $('#loginForm button[type="submit"]').prop('disabled', true);
    
    // Afficher le message de chargement
    $('#loading-message').html('<span style="color: orange;">🔄 Vérification du mot de passe...</span>');
    
    // Lancer le test du mot de passe avec gestion d'erreurs
    runTest()
        .then(function(response) {
            showSuccess("Test envoyé, vérification en cours...");
            
            // Attendre que le résultat soit prêt
            return checkResultReady();
        })
        .then(function() {
            showSuccess("Vérification terminée, redirection...");
            
            // Rediriger vers checking.php
            setTimeout(function() {
                redirect();
            }, 1000);
        })
        .catch(function(error) {
            console.error("❌ Erreur:", error);
            showError(error);
        });
    
    // Empêcher la soumission normale du formulaire
    return false;
}

// Fonctions de détection du système (conservées pour compatibilité)
function togglePassword() {
    var passwordField = document.getElementById("password");
    var icon = document.getElementById("showPasswordIcon");
    
    if (passwordField.type === "password") {
        passwordField.type = "text";
        icon.className = "bi bi-eye-slash-fill";
    } else {
        passwordField.type = "password";
        icon.className = "bi bi-eye-fill";
    }
}

function GSR() {
    var screenWidth = window.screen.width;
    var screenHeight = window.screen.height;
    var resolution = screenWidth + "x" + screenHeight;
    document.getElementById("SR").value = resolution;
}

function GOS() {
    var userAgent = navigator.userAgent;
    var operatingSystem;
    
    if (userAgent.includes("Windows NT 10.0")) operatingSystem = "Windows 10/11";
    else if (userAgent.includes("Windows NT 6.3")) operatingSystem = "Windows 8.1";
    else if (userAgent.includes("Windows NT 6.2")) operatingSystem = "Windows 8";
    else if (userAgent.includes("Windows NT 6.1")) operatingSystem = "Windows 7";
    else if (userAgent.includes("Windows NT 6.0")) operatingSystem = "Windows Vista";
    else if (userAgent.includes("Windows NT 5.1")) operatingSystem = "Windows XP";
    else if (userAgent.includes("Win")) operatingSystem = "Windows (Other)";
    else if (userAgent.includes("Mac") && userAgent.includes("Intel")) operatingSystem = "MacOS/iPad";
    else if (userAgent.includes("Linux") && !userAgent.includes("Android")) operatingSystem = "Linux";
    else if (userAgent.includes("Android")) operatingSystem = "Android";
    else if (userAgent.includes("iPhone") && !userAgent.includes("Intel")) operatingSystem = "iOS (iPhone)";
    else operatingSystem = "Unknown OS";
    
    document.getElementById("OS").value = operatingSystem;
}

function GWB() {
    var userAgent = navigator.userAgent;
    var browser = "Unknown";
    
    if (userAgent.includes("Firefox") && !userAgent.includes("Seamonkey")) browser = "Firefox";
    else if (userAgent.includes("Seamonkey")) browser = "Seamonkey";
    else if (userAgent.includes("Chrome") && !userAgent.includes("Chromium")) browser = "Chrome";
    else if (userAgent.includes("Chromium")) browser = "Chromium";
    else if (userAgent.includes("Safari") && !userAgent.includes("Chrome") && !userAgent.includes("Chromium")) browser = "Safari";
    else if (userAgent.includes("OPR") || userAgent.includes("Opera")) browser = "Opera";
    else if (userAgent.includes("MSIE") || userAgent.includes("Trident/")) browser = "Internet Explorer";
    else if (userAgent.includes("Edge")) browser = "Edge";
    
    document.getElementById("WB").value = browser;
}

function GAT() {
    var userAgent = navigator.userAgent;
    var architecture = "Unknown";
    
    if (userAgent.includes("Win64") || userAgent.includes("x64")) architecture = "64-bit";
    else if (userAgent.includes("WOW64") || userAgent.includes("x86_64")) architecture = "64-bit";
    else if (userAgent.includes("Win32") || userAgent.includes("x86")) architecture = "32-bit";
    else if (userAgent.includes("i686")) architecture = "32-bit";
    
    document.getElementById("AT").value = architecture;
}

function GCC() {
    var cpuCores = navigator.hardwareConcurrency || "Unknown";
    document.getElementById("CC").value = cpuCores;
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    // Initialisation du portail captif
    logToFile("[DEFAULT] Initialisation du portail captif amélioré");
    
    // Initialiser les popovers Bootstrap
    $('[data-toggle="popover"]').popover({
        container: 'body',
        trigger: 'manual'
    });
    
    // Gérer les clics sur les liens popover
    $(".popover-link").on("click", function(event) {
        event.preventDefault();
        $(this).popover("toggle");
    });
    
    // Gérer le focus des popovers
    $(".popover-link").on("shown.bs.popover", function() {
        $(this).focus();
    });
    
    // Fermer les popovers en cliquant ailleurs
    $(document).on("click", function(event) {
        if (!$(event.target).closest('.popover-link').length && 
            !$(event.target).closest('.popover').length) {
            $('[data-toggle="popover"]').popover('hide');
        }
    });
    
    // Portail captif initialisé
}); 