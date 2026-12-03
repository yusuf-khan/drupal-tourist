<?php

namespace Drupal\brand_tours\Controller;

use Drupal\brand_tours\TourBrowse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\search_api\Entity\Index;
use Drupal\search_api\SearchApiException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Searches the tour index and displays results using the storefront cards.
 */
final class CatalogController extends ControllerBase {

  /**
   * Builds the tour listing and its filters.
   */
  public function browse(Request $request): array {
    $input = $request->query->all();
    $options = TourBrowse::options();
    $value = static fn (string $name): string => is_string($input[$name] ?? NULL) ? trim($input[$name]) : '';
    $filters = [
      'q' => mb_substr($value('q'), 0, 120),
      'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value('date')) ? $value('date') : '',
      'travelers' => max(0, min(100, (int) $value('travelers'))),
      'days' => max(0, min(30, (int) $value('days'))),
      'layout' => $value('layout') === 'list' ? 'list' : 'grid',
      'sort' => in_array($value('sort'), ['title', 'duration'], TRUE) ? $value('sort') : '',
    ];
    foreach ($options as $key => $values) {
      $id = (int) $value($key);
      $filters[$key] = isset($values[$id]) ? $id : 0;
    }

    $index = Index::load('tours');
    $pager = \Drupal::service('pager.manager');
    $query = $index->query(['limit' => 12, 'offset' => 12 * $pager->findPage()]);
    $query->addCondition('published', TRUE);
    if ($filters['q'] !== '') {
      $query->keys($filters['q'])->setFulltextFields(['title', 'summary']);
    }
    foreach (['destination', 'category', 'language', 'date'] as $key) {
      if ($filters[$key]) {
        $query->addCondition($key, $filters[$key]);
      }
    }
    if ($filters['travelers']) {
      $query->addCondition('group_max', $filters['travelers'], '>=');
    }
    if ($filters['days']) {
      $query->addCondition('duration', $filters['days'], '<=');
    }
    if ($filters['sort'] === 'title') {
      $query->sort('title_sort');
    }
    elseif ($filters['sort'] === 'duration') {
      $query->sort('duration');
    }
    elseif ($filters['q'] !== '') {
      $query->sort('search_api_relevance', 'DESC');
    }
    $query->sort('created', 'DESC');
    $query->sort('search_api_id');
    $results = $query->execute();
    $products = [];
    foreach ($results->getResultItems() as $item) {
      try {
        $product = $item->getOriginalObject()->getValue();
      }
      catch (SearchApiException) {
        // A product may have been deleted since the index was read.
        continue;
      }
      if ($product->isPublished() && $product->access('view')) {
        $products[$product->id()] = $product;
      }
    }
    $total = $results->getResultCount();
    $pager->createPager($total, 12);

    $cache = TourBrowse::cache();
    $cache['contexts'][] = 'url.query_args';
    $cache['max-age'] = 60;
    return [
      '#theme' => 'tour_catalog',
      '#filters' => $filters,
      '#options' => $options,
      '#tours' => TourBrowse::cards($products),
      '#total' => $total,
      '#pager' => ['#type' => 'pager'],
      '#cache' => $cache,
    ];
  }

}
