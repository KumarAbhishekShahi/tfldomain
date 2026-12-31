<?php
/* Router for PHP's built-in server:   php -S 127.0.0.1:8000 router.php
 * Blocks internal folders/files; everything else is served normally (static files, directory index, admin/api.php). */
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$norm = '/' . trim(preg_replace('#/+#', '/', $path), '/');
$deny = preg_match('#^/(cms|src|node_modules)(/|$)#', $norm) || preg_match('#/\.#', $norm) || strpos($norm, '..') !== false
    || preg_match('#^/(package(-lock)?\.json|tailwind\.config\.js|router\.php|README\.md)$#', $norm)
    || (preg_match('#\.(php|tmp)$#i', $norm) && !in_array($norm, ['/admin/api.php', '/api/forms.php'], true));
if ($deny) { http_response_code(404); header('Content-Type: text/html; charset=utf-8'); echo '<h1>404 - Not found</h1>'; return true; }
if (is_dir(__DIR__ . $norm) && substr($path, -1) !== '/' && $norm !== '/') { header('Location: ' . $norm . '/', true, 301); return true; }
header('X-Content-Type-Options: nosniff');
if (PHP_SAPI !== 'cli-server') {
    /* Apache/Nginx: .htaccess sends every URL that is not a real file or folder here. Returning false would give an
     * empty page with status 200 (a "soft 404"), so answer with a proper 404 instead. */
    http_response_code(404); header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/><meta name="robots" content="noindex"/><title>Page not found | The Final Leap</title></head>'
        . '<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:15vh auto;padding:0 1.5rem;text-align:center;color:#1D1A4E"><h1>404: Page not found</h1><p>The page you are looking for does not exist or has moved.</p><p><a href="/" style="color:#1D4ED8">Back to the home page</a></p></body></html>';
    return true;
}
return false; // PHP built-in dev server: serve the requested file as-is (or its own 404)
