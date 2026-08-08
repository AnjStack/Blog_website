<?php
/**
 * BlogSphere CMS - Admin Logout Handler
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';

logout_user();
$_SESSION['flash_message'] = ['type' => 'info', 'text' => 'You have signed out from the Control Panel.'];
redirect(BASE_URL . 'admin/login.php');
