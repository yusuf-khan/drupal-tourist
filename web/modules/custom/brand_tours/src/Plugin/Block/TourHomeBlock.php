<?php

namespace Drupal\brand_tours\Plugin\Block;

use Drupal\brand_tours\TourBrowse;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Renders the homepage storefront as a Layout Builder block.
 */
#[Block(id: 'tour_home', admin_label: new TranslatableMarkup('Tour storefront homepage'))]
final class TourHomeBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $storage = \Drupal::entityTypeManager()->getStorage('commerce_product');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'tour_package')
      ->condition('status', 1)
      ->exists('field_tour_gallery')
      ->sort('product_id', 'ASC')
      ->range(0, 4)
      ->execute();
    $options = TourBrowse::options();
    $destinations = [];
    foreach ($options['destination'] as $id => $label) {
      $image = strtolower($label);
      $destinations[] = [
        'name' => $label,
        'url' => TourBrowse::url('destination', $id),
        'image' => in_array($image, ['jaipur', 'panaji', 'agra', 'kochi'], TRUE) ? $image : NULL,
        'id' => $id,
      ];
    }
    $categories = [];
    foreach ($options['category'] as $id => $label) {
      $categories[] = ['name' => $label, 'url' => TourBrowse::url('category', $id)];
    }
    return [
      '#theme' => 'tour_home',
      '#destinations' => $destinations,
      '#categories' => $categories,
      '#tours' => $ids ? TourBrowse::cards($storage->loadMultiple($ids)) : [],
      '#cache' => TourBrowse::cache(),
    ];
  }

}
