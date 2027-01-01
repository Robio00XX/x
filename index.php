<?php
// Empêche le script de s'arrêter en cas de déconnexion de l'utilisateur
ignore_user_abort(true);

// --- CONFIGURATION ---
// Remplacez cette URL par votre lien de destination pour le Brésil, l'Espagne et l'Argentine.
$targetURL = 'https://tanishkshah.com/wp-content/upload/2027/'; 
$defaultURL = 'https://google.com'; // Redirection pour tous les autres pays

// Liste des pays à rediriger vers $targetURL
$targetCountries = ['AT','DE','MA' ]; 

// Noms des fichiers de log
$logFileTarget = 'visits.log';    // Pour les visiteurs des pays ciblés
$logFileOthers = 'notvisits.log'; // Pour les autres visiteurs

// --- FIN DE LA CONFIGURATION ---


/**
 * Récupère l'adresse IP réelle du visiteur.
 * @return string L'adresse IP du visiteur.
 */
function getVisitorIP() {
    // Vérifie si l'IP est derrière un proxy
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    // Prend la première IP si une liste est fournie (fréquent avec les proxys)
    return explode(',', $ip)[0];
}

/**
 * Obtient le code pays à partir d'une adresse IP en utilisant l'API ip-api.com.
 * @param string $ip L'adresse IP à vérifier.
 * @return string|null Le code pays (ex: 'BR') ou null en cas d'échec.
 */
function getCountryCodeFromIP($ip) {
    // Utilise l'API pour obtenir les informations de géolocalisation
    $url = "http://ip-api.com/json/{$ip}?fields=status,countryCode";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    // Si la requête a fonctionné
    if ($response) {
        $data = json_decode($response, true);
        // Vérifie si la réponse est valide et si le statut est "success"
        if (json_last_error() === JSON_ERROR_NONE && isset($data['status']) && $data['status'] === 'success') {
            return $data['countryCode'];
        }
    }
    return null; // Retourne null si l'API échoue ou si l'IP est invalide
}

// Début du script principal
$visitorIP = getVisitorIP();
$countryCode = getCountryCodeFromIP($visitorIP);

$redirectURL = $defaultURL;
$logFile = $logFileOthers;
$isTargeted = false;

// Vérifie si le pays du visiteur est dans la liste des pays ciblés
if ($countryCode !== null && in_array($countryCode, $targetCountries)) {
    $redirectURL = $targetURL;
    $logFile = $logFileTarget;
    $isTargeted = true;
}

// Préparation du message de log
// Format : Date - Heure - IP - Code Pays
$logMessage = date('Y-m-d H:i:s') . " - IP: " . $visitorIP . " - Country: " . ($countryCode ?? 'Unknown') . "\n";

// Enregistre l'information dans le fichier de log approprié
// FILE_APPEND permet d'ajouter la ligne à la fin du fichier sans l'écraser
file_put_contents($logFile, $logMessage, FILE_APPEND);

// Effectue la redirection vers l'URL déterminée
header("Location: " . $redirectURL);
exit(); // Important: arrête l'exécution du script après la redirection

?>