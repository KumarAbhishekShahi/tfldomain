<?php
/* Daily maintenance. CLI only: archives resumes older than the retention period (when enabled in Admin → Applications). Nothing is deleted.
 *   30 2 * * *  /usr/bin/php /home/USER/public_html/cms/cron/maintenance.php >> /home/USER/maintenance.log 2>&1 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors', '1');
require_once dirname(__DIR__) . '/bootstrap.php';
$r = tfl_resume_run_archival(false);
echo date('c') . ' archival: ' . json_encode($r) . "\n";
