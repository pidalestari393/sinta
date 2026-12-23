<?php
require __DIR__ . '/inc/inti.php';
if (dikirim()) {
    $_SESSION = [];
    session_regenerate_id(true);
}
pergi('masuk.php');
