<?php

declare(strict_types=1);

// AI: ChatGPT, 2026-12-08. Generated a shared session initialization
// file with HttpOnly, SameSite, and HTTPS-dependent Secure cookie
// settings to satisfy the final project's session security requirements.

session_set_cookie_params([
  'httponly' => true,
  'samesite' => 'Lax',
  'secure' => !empty($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off'
]);

session_start();