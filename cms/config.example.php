<?php
/**
 * Optional settings for The Final Leap admin. Copy to cms/config.php on the server.
 * cms/config.php is git-ignored; never commit the real one.
 *
 * TFL_SETUP_KEY: if you set a value here, the first-time "create admin password" screen
 * will ask for it. Recommended on public hosting so nobody else can claim the admin
 * before you do. Leave empty for local use.
 */
if (!defined('TFL_SETUP_KEY')) define('TFL_SETUP_KEY', '');
