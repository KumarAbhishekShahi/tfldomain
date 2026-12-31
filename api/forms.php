<?php
/* Public form endpoint (contact, portfolio, cohort enquiry, job application, newsletter). Not a page: it returns JSON (or the tiny unsubscribe confirmation).
 * Excluded from sitemap.xml and robots.txt (Disallow: /api/) and sent with X-Robots-Tag: noindex. */
ini_set('display_errors', '0');
require_once dirname(__DIR__) . '/cms/bootstrap.php';
tfl_forms_handle();
