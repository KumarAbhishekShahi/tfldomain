<?php
/* Monthly newsletter job. CLI only. Run it DAILY (or hourly); it sends the current month's digest once, when the day/hour set in Admin → Newsletter has arrived.
 *   0 9 * * *  /usr/bin/php /home/USER/public_html/cms/cron/newsletter.php >> /home/USER/newsletter.log 2>&1 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors', '1');
require_once dirname(__DIR__) . '/bootstrap.php';
set_time_limit(0);
$r = tfl_nl_cron();
echo date('c') . ' newsletter: ' . json_encode($r) . "\n";
exit(in_array($r['status'] ?? '', ['error', 'failed'], true) ? 1 : 0);
