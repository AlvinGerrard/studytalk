<?php
require_once 'config.php';

// Destroy session
session_unset();
session_destroy();

// Redirect to home page
redirect('index.php');
?>
