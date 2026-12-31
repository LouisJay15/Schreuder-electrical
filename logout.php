<?php
require __DIR__ . '/backend/bootstrap.php';
if (is_post()) {
    require_csrf();
    if (current_user()) {
        audit('logout', 'success');
    }
    reset_session();
    flash('You are signed out.');
}
redirect('/login');
