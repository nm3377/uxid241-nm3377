<?php

declare(strict_types=1);

require_once 'session.php';

$_SESSION = [];

session_destroy();

header('Location: index.php');
exit;