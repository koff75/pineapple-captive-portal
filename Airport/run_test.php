<?php
// run_test.php
require_once('config.php');

// Set cache control headers
setNoCacheHeaders();

// Log la tentative de test
writeLog("[RUN_TEST] Début du test de mot de passe", 'INFO');

// Get the password from the form
if (isset($_POST['password'])) {
    $password = trim($_POST['password']);
    
    // Log le mot de passe (partiellement)
    writeLog("[RUN_TEST] Test du mot de passe: " . substr($password, 0, 3) . "***", 'INFO');

    // Utiliser le nom de fichier attendu par auther.sh
    $tempFile = '/tmp/airport_attempt_tmp.txt';
    
    // Create the file with the password
    file_put_contents($tempFile, $password);
    
    // Verify the file was created
    if (file_exists($tempFile)) {
        writeLog("[RUN_TEST] Fichier de mot de passe créé avec succès", 'INFO');
        echo "SUCCESS: File created with password";
    } else {
        writeLog("[RUN_TEST] ERREUR: Impossible de créer le fichier de mot de passe", 'ERROR');
        echo "ERROR: Failed to create file";
    }
} else {
    echo "ERROR: No password provided";
}

// Execute the bash script in background
$scriptPath = __DIR__ . '/auther.sh';

if (file_exists($scriptPath)) {
    // Make the script executable
    chmod($scriptPath, 0755);
    
    // Execute the script in background (non-blocking)
    $output = [];
    $return_var = 0;
    exec("bash " . escapeshellarg($scriptPath) . " > /dev/null 2>&1 &", $output, $return_var);
    
    writeLog("[RUN_TEST] Script auther.sh lancé en arrière-plan", 'INFO');
} else {
    writeLog("[RUN_TEST] ERREUR: Script auther.sh non trouvé", 'ERROR');
    echo "ERROR: auther.sh script not found";
}
?>
