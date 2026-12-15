<?php
require_once 'config/config.php';
$_SESSION = [];
session_destroy();
start_session();
flash_set('success', 'You have been logged out.');
redirect('index.php');