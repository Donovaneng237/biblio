<?php
require_once __DIR__ . '/includes/header.php';
// Détruire la session et rediriger
session_unset();
session_destroy();
redirect('index.php');
