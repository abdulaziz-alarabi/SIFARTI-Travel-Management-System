<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (is_post()) {
    csrf_verify();
    logout_session();
    sifarti_session_start();
    flash('success', 'تم تسجيل الخروج.');
}
redirect('auth/login.php');
