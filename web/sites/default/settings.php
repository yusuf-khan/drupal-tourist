<?php

/**
 * @file
 * Site settings shared by all environments.
 */

$settings['config_sync_directory'] = '../config/sync';

if (getenv('IS_DDEV_PROJECT') === 'true' && is_file(__DIR__ . '/settings.ddev.php')) {
  require __DIR__ . '/settings.ddev.php';
  $config['config_split.config_split.local_payment']['status'] = TRUE;
}

if (is_file(__DIR__ . '/settings.local.php')) {
  require __DIR__ . '/settings.local.php';
}
