<?php
if (PHP_VERSION_ID < 70400) { http_response_code(500); exit('The Final Leap admin needs PHP 7.4 or newer.'); }
define('TFL_ROOT', dirname(__DIR__));
define('TFL_CMS', __DIR__);
define('TFL_CONTENT', __DIR__ . '/content');
define('TFL_DATA', __DIR__ . '/data');
if (is_file(__DIR__ . '/config.php')) require_once __DIR__ . '/config.php';
if (!defined('TFL_SETUP_KEY')) define('TFL_SETUP_KEY', '');
/* Fallbacks for hosts without the mbstring extension (every mb_* function the code uses). */
if (!function_exists('mb_strlen')) { function mb_strlen($s, $enc = null) { $n = @preg_match_all('/./su', (string)$s); return $n === false ? strlen((string)$s) : $n; } }
if (!function_exists('mb_substr')) { function mb_substr($s, $a, $l = null, $enc = null) { $c = @preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY); if ($c === false) return $l === null ? substr((string)$s, $a) : substr((string)$s, $a, $l); return implode('', $l === null ? array_slice($c, $a) : array_slice($c, $a, $l)); } }
if (!function_exists('mb_check_encoding')) { function mb_check_encoding($s = null, $enc = null) { return (bool)@preg_match('//u', (string)$s); } }
if (!function_exists('mb_convert_encoding')) { function mb_convert_encoding($s, $to, $from = null) { $s = (string)$s; return @preg_match('//u', $s) ? $s : (function_exists('iconv') ? (string)@iconv('UTF-8', 'UTF-8//IGNORE', $s) : preg_replace('/[\x80-\xFF]+/', '', $s)); } }
if (!function_exists('mb_strtoupper')) { function mb_strtoupper($s, $enc = null) { return strtoupper((string)$s); } }
require_once __DIR__ . '/markup.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/chrome.php';
require_once __DIR__ . '/shared.php';
require_once __DIR__ . '/render.php';
require_once __DIR__ . '/sections.php';
require_once __DIR__ . '/build.php';
require_once __DIR__ . '/upgrade.php';
require_once __DIR__ . '/forms.php';        // mail.php, resumes.php, newsletter.php are loaded from here
