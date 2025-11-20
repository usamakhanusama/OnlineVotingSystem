<?php
// session hardening
session_set_cookie_params([
  'lifetime' => 0,
  'path' => '/',
  'domain' => '',
  'secure' => false,    // HTTPS হলে true
  'httponly' => true,
  'samesite' => 'Lax'
]);
session_start();
