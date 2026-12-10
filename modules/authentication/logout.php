<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/auth_functions.php';

destroyAuthenticatedSession();
redirect(BASE_URL . 'modules/authentication/login.php?logged_out=1');
