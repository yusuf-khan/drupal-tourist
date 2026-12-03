<?php

namespace Drupal\brand_tours\Entity;

use Drupal\commerce_product\Entity\ProductVariation;

/**
 * Supplies contextual order item titles for tour departures.
 */
final class TourDeparture extends ProductVariation {

  /**
   * {@inheritdoc}
   */
  public function getOrderItemTitle() {
    $departure = parent::getOrderItemTitle();
    $tour = $this->getProduct();
    return $tour ? $tour->label() . ' - ' . $departure : $departure;
  }

}
