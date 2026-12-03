<?php

namespace Drupal\brand_tours;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Url;

/**
 * Shared tour catalog queries and render defaults.
 */
final class TourBrowse {

  /**
   * Returns terms that are used by published tours.
   */
  public static function options(): array {
    $manager = \Drupal::entityTypeManager();
    $products = $manager->getStorage('commerce_product');
    $ids = $products->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'tour_package')
      ->condition('status', 1)
      ->execute();
    $fields = [
      'destination' => 'field_tour_destination',
      'category' => 'field_tour_category',
      'language' => 'field_tour_languages',
    ];
    $options = array_fill_keys(array_keys($fields), []);
    foreach ($products->loadMultiple($ids) as $product) {
      foreach ($fields as $key => $name) {
        foreach ($product->get($name)->referencedEntities() as $term) {
          if ($term->access('view')) {
            $options[$key][$term->id()] = $term->label();
          }
        }
      }
    }
    foreach ($options as &$values) {
      asort($values, SORT_NATURAL | SORT_FLAG_CASE);
    }
    return $options;
  }

  /**
   * Renders product cards with the shared view mode.
   */
  public static function cards(array $products): array {
    return \Drupal::entityTypeManager()->getViewBuilder('commerce_product')
      ->viewMultiple($products, 'tour_card');
  }

  /**
   * Gives a cached listing the relevant entity list dependencies.
   */
  public static function cache(): array {
    return [
      'tags' => Cache::mergeTags(
        \Drupal::entityTypeManager()->getDefinition('commerce_product')->getListCacheTags(),
        \Drupal::entityTypeManager()->getDefinition('taxonomy_term')->getListCacheTags(),
      ),
      'contexts' => ['languages:language_content', 'user.permissions'],
    ];
  }

  /**
   * Builds the catalog link for a term.
   */
  public static function url(string $filter, int $id): string {
    return Url::fromRoute('brand_tours.catalog', [], ['query' => [$filter => $id]])->toString();
  }

}
