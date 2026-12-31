<?php
/**
 * Web-facing entry point for the auth handler (login, OTP, password reset).
 * The real logic lives in app/auth/handler.php (not web-accessible).
 */
require __DIR__ . '/../app/auth/handler.php';