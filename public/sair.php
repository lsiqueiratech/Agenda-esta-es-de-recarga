<?php
require __DIR__ . '/../app/bootstrap.php';

// Só sai por POST (com token), para que um link qualquer não derrube o login.
if (e_post()) {
    $_SESSION = [];
    session_regenerate_id(true);
}
redirecionar('login.php');
