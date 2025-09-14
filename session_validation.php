<?php
function validate_session()
{
    // Check if user agent matches
    if (!isset($_SESSION['user_agent']) || $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
        return false;
    }

    if (!isset($_SESSION['ip_address']) || $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        return false;
    }

    // Check if session is too old
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 86400)) { // 24 hours
        return false;
    }

    return true;
}
?>