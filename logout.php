<?php
/**
 * BlogSphere CMS - Logout Handler
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

logout_user();
$_SESSION['flash_message'] = ['type' => 'info', 'text' => 'You have been signed out successfully.'];
redirect(BASE_URL . 'login.php');
