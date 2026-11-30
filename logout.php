<?php

require_once __DIR__ . '/includes/auth.php';

if (!is_post()) {
    redirect(current_user() ? 'dashboard.php' : 'login.php');
}

if (!csrf_ok()) {
    flash('danger', 'The form expired. Please try again.');
    redirect(current_user() ? 'dashboard.php' : 'login.php');
}

unset($_SESSION['user_id']);
session_regenerate_id(true);
flash('success', 'You have logged out.');
redirect('login.php');
