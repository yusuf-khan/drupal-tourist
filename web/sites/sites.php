<?php

/**
 * @file
 * Routes the DDEV demo hostname to a separate Drupal site.
 */

if (getenv('IS_DDEV_PROJECT') === 'true') {
  $sites['drupal-tourist-demo.ddev.site'] = 'tourism_demo';
}
