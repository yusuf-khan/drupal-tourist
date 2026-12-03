<?php

/**
 * @file
 * Adds unrestricted flat rates to the local Commerce Demo stores.
 */

use Drupal\Core\Database\Database;

if (getenv('IS_DDEV_PROJECT') !== 'true' || Database::getConnection()->getConnectionOptions()['database'] !== 'tourism_demo') {
  throw new RuntimeException('Run this script against the local Commerce Demo database.');
}

$entities = \Drupal::entityTypeManager();
$methods = $entities->getStorage('commerce_shipping_method');

foreach ($entities->getStorage('commerce_store')->loadMultiple() as $store) {
  if (!$store->isPublished()) {
    continue;
  }
  if (!$store->get('shipping_countries')->isEmpty()) {
    $store->set('shipping_countries', [])->save();
  }
  $name = 'Demo standard delivery (' . $store->id() . ')';
  if ($methods->loadByProperties(['name' => $name])) {
    continue;
  }
  $methods->create([
    'name' => $name,
    'status' => TRUE,
    'stores' => [$store->id()],
    'plugin' => [
      'target_plugin_id' => 'flat_rate',
      'target_plugin_configuration' => [
        'rate_label' => 'Demo standard delivery',
        'rate_amount' => [
          'number' => '0',
          'currency_code' => $store->getDefaultCurrencyCode(),
        ],
        'services' => ['default'],
        'default_package_type' => 'custom_box',
        'workflow' => 'shipment_default',
      ],
    ],
  ])->save();
}
