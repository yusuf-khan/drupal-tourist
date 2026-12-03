<?php

/**
 * @file
 * Settings for the local Commerce Demo site.
 */

$settings['config_sync_directory'] = '../config/demo';
$settings['file_public_path'] = 'sites/tourism_demo/files';
$settings['file_private_path'] = dirname(__DIR__, 3) . '/.ddev/tourism-demo-private';

if (getenv('IS_DDEV_PROJECT') === 'true' && is_file(dirname(__DIR__) . '/default/settings.ddev.php')) {
  require dirname(__DIR__) . '/default/settings.ddev.php';
  $databases['default']['default']['database'] = 'tourism_demo';
  $databases['default']['default']['username'] = 'tourism_demo';
}
