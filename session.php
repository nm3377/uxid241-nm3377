<?php

declare(strict_types=1);

// AI: ChatGPT - configure secure session cookie settings.

session_set_cookie_params([
  'httponly' => true,
  'samesite' => 'Lax',
  'secure' => !empty($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off'
]);

session_start();