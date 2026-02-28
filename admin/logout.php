<?php
require_once __DIR__ . '/../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (Security::validateCSRFToken($csrfToken)) {
        Auth::logout();
        header('Location: login.php');
        exit;
    }
}

header('Location: index.php');
exit;
