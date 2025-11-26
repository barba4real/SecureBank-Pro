<?php
// FR wrapper delegating to EN implementation; keep single source to avoid divergence.
session_start();
require_once 'auth.php';
checkAuth();
header('Content-Type: application/json');
require_once '../../backend/db_connect.php';

// Inclure directement la version anglaise pour la logique.
require_once __DIR__ . '/../en/token_logs_api.php';
