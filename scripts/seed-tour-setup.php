<?php

/**
 * @file
 * Seeds the lookup values and an INR store for local tour editing.
 */

use Drupal\Core\Database\Database;

if (getenv('IS_DDEV_PROJECT') !== 'true' || Database::getConnection()->getConnectionOptions()['database'] !== 'db') {
  throw new RuntimeException('Run this script against the main local DDEV site.');
}

$entity_manager = \Drupal::entityTypeManager();
$terms = $entity_manager->getStorage('taxonomy_term');
$ensure_term = static function (string $vocabulary, string $name, int $parent = 0) use ($terms): int {
  $ids = $terms->getQuery()
    ->accessCheck(FALSE)
    ->condition('vid', $vocabulary)
    ->condition('name', $name)
    ->condition('parent.target_id', $parent)
    ->range(0, 1)
    ->execute();
  if ($ids) {
    return (int) reset($ids);
  }
  $term = $terms->create(['vid' => $vocabulary, 'name' => $name, 'parent' => $parent]);
  $term->save();
  return (int) $term->id();
};

$india = $ensure_term('tour_destination', 'India');
foreach (['Rajasthan' => 'Jaipur', 'Goa' => 'Panaji', 'Uttar Pradesh' => 'Agra', 'Kerala' => 'Kochi'] as $state => $city) {
  $region = $ensure_term('tour_destination', $state, $india);
  $ensure_term('tour_destination', $city, $region);
}

foreach (['Adventure', 'Cultural', 'Beach', 'Wildlife', 'Honeymoon', 'Family', 'Pilgrimage'] as $category) {
  $ensure_term('tour_category', $category);
}
foreach (['English', 'Hindi'] as $language) {
  $ensure_term('tour_language', $language);
}

$values = $entity_manager->getStorage('commerce_product_attribute_value');
foreach (['Adult', 'Child', 'Infant', 'Senior'] as $weight => $name) {
  if (!$values->loadByProperties(['attribute' => 'ticket_type', 'name' => $name])) {
    $values->create(['attribute' => 'ticket_type', 'name' => $name, 'weight' => $weight])->save();
  }
}

$stores = $entity_manager->getStorage('commerce_store');
if (!$stores->getQuery()->accessCheck(FALSE)->count()->execute()) {
  $stores->create([
    'type' => 'online',
    'name' => 'India tours (local sample)',
    'mail' => 'tours@example.test',
    'default_currency' => 'INR',
    'timezone' => 'Asia/Kolkata',
    'address' => [
      'country_code' => 'IN',
      'administrative_area' => 'RJ',
      'locality' => 'Jaipur',
      'postal_code' => '302001',
      'address_line1' => 'Example office',
    ],
    'is_default' => TRUE,
  ])->save();
}
