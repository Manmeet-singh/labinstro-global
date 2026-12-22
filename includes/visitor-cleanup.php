<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/functions.php';
require_once __DIR__.'/visitor-store.php';
va_purge(va_settings(),true);
