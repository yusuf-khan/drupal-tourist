<?php

/**
 * @file
 * Adds a local homepage, photo credits, and ten example tours.
 */

use Drupal\Core\Database\Database;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;

if (getenv('IS_DDEV_PROJECT') !== 'true' || Database::getConnection()->getConnectionOptions()['database'] !== 'db') {
  throw new RuntimeException('Run this script against the main local DDEV site.');
}

$manager = \Drupal::entityTypeManager();
$uuid = static function (string $key): string {
  $hex = md5('brand_travel sample content:' . $key);
  return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-4' . substr($hex, 13, 3) . '-8' . substr($hex, 17, 3) . '-' . substr($hex, 20, 12);
};
$by_uuid = static fn ($storage, string $key) => array_values($storage->loadByProperties(['uuid' => $uuid($key)]))[0] ?? NULL;
$store = \Drupal::service('commerce_store.default_store_resolver')->resolve();
if (!$store || $store->getDefaultCurrencyCode() !== 'INR') {
  throw new RuntimeException('An INR default store is required. Run seed-tour-setup.php first on a fresh local site.');
}

$photos = [
  'jaipur' => ['Jaipur', 'Hawa Mahal in Jaipur', 'Prajeshdutta', 'Hawa_Mahal_in_Jaipur%2C_India.jpg', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/'],
  'panaji' => ['Panaji', 'The Immaculate Conception Church in Panaji', 'Raghith', 'Our_Lady_of_the_Immaculate_Conception_Church_Goa.jpg', 'CC0 1.0', 'https://creativecommons.org/publicdomain/zero/1.0/'],
  'agra' => ['Agra', 'The Taj Mahal in Agra', 'Swapnil.Karambelkar', 'Agra_tajmahal_front_view.jpg', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/'],
  'kochi' => ['Kochi', 'Fishing nets at sunset in Kochi', 'Renikk', 'SunsetChineseNet.jpg', 'Public domain', 'https://commons.wikimedia.org/wiki/File:SunsetChineseNet.jpg'],
];
$media_storage = $manager->getStorage('media');
$image_dir = \Drupal::service('extension.list.theme')->getPath('brand_travel') . '/images';
$public_dir = 'public://tour-samples';
if (!\Drupal::service('file_system')->prepareDirectory($public_dir, FileSystemInterface::CREATE_DIRECTORY)) {
  throw new RuntimeException('Could not prepare the sample media directory.');
}
$media = [];
$credits = '<p>Photos were resized and converted to WebP. The storefront may crop images to fit cards.</p><ul>';
foreach ($photos as $key => [$city, $alt, $author, $source, $license, $license_url]) {
  $media[$key] = $by_uuid($media_storage, "media:$key");
  if (!$media[$key]) {
    $data = file_get_contents("$image_dir/$key.webp");
    if ($data === FALSE) {
      throw new RuntimeException("Missing sample image for $city.");
    }
    $file = \Drupal::service('file.repository')->writeData($data, "$public_dir/$key.webp", FileExists::Rename);
    $media[$key] = $media_storage->create([
      'uuid' => $uuid("media:$key"),
      'bundle' => 'image',
      'name' => $alt,
      'uid' => 1,
      'status' => TRUE,
      'field_media_image' => ['target_id' => $file->id(), 'alt' => $alt],
    ]);
    $media[$key]->save();
  }
  $credits .= '<li><a href="https://commons.wikimedia.org/wiki/File:' . $source . '">' . $alt . '</a> by ' . $author . ', <a href="' . $license_url . '">' . $license . '</a>.</li>';
}
$credits .= '</ul>';

$tours = [
  ['pink-city-walk', 'jaipur', 'Pink City Heritage Walk', 'Cultural', 1, 1800, 'Walk through old Jaipur, from the carved facade of Hawa Mahal to the lanes around the city bazaars.'],
  ['panaji-heritage', 'panaji', 'Panaji Old Quarter Walk', 'Cultural', 1, 1600, 'Explore Panaji on foot, with time to see the church square and the colorful lanes of Fontainhas.'],
  ['taj-sunrise', 'agra', 'Taj Mahal Sunrise Tour', 'Cultural', 1, 3200, 'Start early for soft morning light at the Taj Mahal and hear the stories behind its marble details.'],
  ['fort-kochi-walk', 'kochi', 'Fort Kochi Waterfront Walk', 'Family', 1, 1500, 'Follow the waterfront to the fishing nets and take a leisurely walk through the historic streets of Fort Kochi.'],
  ['amber-fort', 'jaipur', 'Amber Fort and Jaipur Bazaars', 'Family', 1, 2900, 'Spend the morning at Amber Fort and the afternoon browsing craft stalls in Jaipur.'],
  ['jaipur-weekend', 'jaipur', 'Jaipur Palaces Weekend', 'Cultural', 2, 6800, 'Take two days to see Jaipur at an unhurried pace, with palace courtyards, markets, and a guided city walk.'],
  ['mandovi-waterfront', 'panaji', 'Mandovi Waterfront and Beach Day', 'Beach', 1, 2500, 'Walk along the Mandovi and spend an easy afternoon at a beach near Panaji.'],
  ['agra-fort', 'agra', 'Agra Fort and Marble Craft Trail', 'Cultural', 1, 2600, 'Walk through Agra Fort and learn how local artisans work with decorative stone.'],
  ['agra-weekend', 'agra', 'Agra Heritage Weekend', 'Family', 2, 6200, 'Combine Agra Fort and the Taj Mahal with time to browse the city.'],
  ['kochi-weekend', 'kochi', 'Kochi History and Harbor Weekend', 'Cultural', 2, 5400, 'Get to know the city over two days, from Fort Kochi and its fishing nets to the streets of Mattancherry.'],
];
$coordinates = [
  'jaipur' => ['26.923936', '75.826744'],
  'panaji' => ['15.498657', '73.828594'],
  'agra' => ['27.169973', '78.042099'],
  'kochi' => ['9.968733', '76.242731'],
];
$terms = $manager->getStorage('taxonomy_term');
$get_term = static function (string $vid, string $name) use ($terms) {
  $term = array_values($terms->loadByProperties(['vid' => $vid, 'name' => $name]))[0] ?? NULL;
  if (!$term) {
    throw new RuntimeException("Missing $vid term $name. Run seed-tour-setup.php.");
  }
  return $term;
};
$text = static fn (string $value): array => ['value' => '<p>' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</p>', 'format' => 'basic_html'];
$products = $manager->getStorage('commerce_product');
$variation_storage = $manager->getStorage('commerce_product_variation');
$paragraphs = $manager->getStorage('paragraph');
$attributes = $manager->getStorage('commerce_product_attribute_value');
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
foreach ($tours as [$key, $city, $title, $category, $days, $price, $description]) {
  if ($by_uuid($products, "product:$key")) {
    continue;
  }
  $variations = [];
  foreach ([7, 14] as $offset) {
    $date = $today->modify("+$offset days");
    foreach (['Adult' => $price, 'Child' => (int) round($price * 0.75)] as $ticket => $amount) {
      $attribute = array_values($attributes->loadByProperties(['attribute' => 'ticket_type', 'name' => $ticket]))[0];
      $variations[] = $variation_storage->create([
        'type' => 'tour_departure',
        'sku' => strtoupper("TR-$key-" . $date->format('Ymd') . "-$ticket"),
        'title' => $date->format('d M Y') . ", 09:00, $ticket",
        'status' => TRUE,
        'price' => ['number' => (string) $amount, 'currency_code' => 'INR'],
        'field_departure_date' => $date->format('Y-m-d'),
        'field_departure_slot' => '09:00',
        'field_departure_seats' => 12,
        'attribute_ticket_type' => $attribute,
      ]);
    }
  }

  $itinerary = [['entity' => $paragraphs->create([
    'type' => 'itinerary_day',
    'field_itinerary_day' => 1,
    'field_itinerary_title' => 'Meet your guide and explore',
    'field_itinerary_description' => $text($description),
  ])]];
  if ($days > 1) {
    $itinerary[] = ['entity' => $paragraphs->create([
      'type' => 'itinerary_day',
      'field_itinerary_day' => 2,
      'field_itinerary_title' => 'A second day in the city',
      'field_itinerary_description' => $text('Continue the trip with a guided neighborhood walk and time to explore independently.'),
    ])];
  }
  $named_city = $photos[$city][0];
  [$latitude, $longitude] = $coordinates[$city];
  $products->create([
    'uuid' => $uuid("product:$key"),
    'type' => 'tour_package',
    'title' => $title,
    'uid' => 1,
    'stores' => [$store],
    'variations' => $variations,
    'status' => TRUE,
    'field_tour_summary' => $description,
    'field_tour_description' => $text($description),
    'field_tour_gallery' => [$media[$city]],
    'field_tour_destination' => $get_term('tour_destination', $named_city),
    'field_tour_category' => [$get_term('tour_category', $category)],
    'field_tour_languages' => [$get_term('tour_language', 'English'), $get_term('tour_language', 'Hindi')],
    'field_tour_days' => $days,
    'field_tour_nights' => $days - 1,
    'field_tour_difficulty' => 'easy',
    'field_tour_group_min' => 1,
    'field_tour_group_max' => 12,
    'field_tour_itinerary' => $itinerary,
    'field_tour_inclusions' => $text('Guided sightseeing as described in the itinerary.'),
    'field_tour_exclusions' => $text('Meals, overnight accommodation, and site entry fees.'),
    'field_tour_what_to_carry' => $text('Comfortable shoes, drinking water, and sun protection.'),
    'field_tour_pickup' => "$named_city meeting point",
    'field_tour_latitude' => $latitude,
    'field_tour_longitude' => $longitude,
  ])->save();
}

$about = <<<'HTML'
<p>We built this site for travelers who want to explore India one destination at a time. Browse a short city walk, a coastal day trip, or a weekend itinerary and see what each tour includes before you book.</p>
<h2>Choose a trip that fits</h2>
<p>Compare destinations, travel dates, and tour lengths. Each tour page brings together the itinerary, pickup details, and available departures so you can plan with fewer surprises.</p>
<h2>Explore four destinations</h2>
<p>Start with Jaipur's historic bazaars, Panaji's old quarter, Agra's landmarks, or the waterfront in Fort Kochi.</p>
HTML;

$nodes = $manager->getStorage('node');
foreach ([
  'tour-home' => ['tour_home', 'Welcome', NULL],
  'about-us' => ['page', 'About us', ['value' => $about, 'format' => 'basic_html']],
  'photo-credits' => ['page', 'Photo credits', ['value' => $credits, 'format' => 'basic_html']],
] as $slug => [$bundle, $title, $body]) {
  if (!$by_uuid($nodes, "page:$slug")) {
    $values = [
      'uuid' => $uuid("page:$slug"),
      'type' => $bundle,
      'title' => $title,
      'uid' => 1,
      'status' => TRUE,
      'path' => ['alias' => "/$slug", 'pathauto' => 0],
    ];
    if ($body) {
      $values['body'] = $body;
    }
    $nodes->create($values)->save();
  }
}
$menu = $manager->getStorage('menu_link_content');
if (!$by_uuid($menu, 'menu:photo-credits')) {
  $menu->create([
    'uuid' => $uuid('menu:photo-credits'),
    'title' => 'Photo credits',
    'menu_name' => 'footer',
    'link' => ['uri' => 'internal:/photo-credits'],
  ])->save();
}

if (!$by_uuid($menu, 'menu:about-us')) {
  $menu->create([
    'uuid' => $uuid('menu:about-us'),
    'title' => 'About us',
    'menu_name' => 'main',
    'weight' => 1,
    'link' => ['uri' => 'internal:/about-us'],
  ])->save();
}
