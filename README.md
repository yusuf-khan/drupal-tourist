# Drupal tourism storefront

Phase 0 provides the local Commerce Kickstart base and a separate Commerce Demo site for checkout testing.

## Local setup

Run from the project root in WSL with Docker and DDEV available.

```sh
ddev start
ddev composer install
ddev drush site:install commerce_kickstart --db-url=mysql://db:db@db/db -y
ddev drush php:eval '$sync = \Drupal::service("config.storage.sync"); \Drupal::configFactory()->getEditable("system.site")->set("uuid", $sync->read("system.site")["uuid"])->save();'
ddev drush entity:delete shortcut -y
ddev drush config:import -y
ddev drush php:script ../scripts/seed-tour-setup.php
ddev drush php:script ../scripts/seed-tour-catalog.php
ddev drush search-api:index tours
ddev drush status
ddev drush user:login
```

Use these commands on a fresh local database. Kickstart uses an install hook, so install the profile first and then clear the fresh install's sample shortcut links and import the exported configuration. Browse to [the local storefront](https://drupal-tourist.ddev.site). Drupal configuration is in `config/sync`. The brand placeholder is stored in `system.site:name`.

The project uses Centarro's Commerce Kickstart **3.x project template**, whose Drupal 11 revision installs the **4.x profile**. Composer locks the project to Commerce 3 and Belgrade 3. The legacy Certified Projects bundle was removed because it pinned Belgrade 2. Centarro Claro is required by the Kickstart installer. The Composer patch supplies the missing block body storage and updates Kickstart's CKEditor list settings for Drupal 11.4 and adapts the demo installer to Commerce Shipping 3.

The `brand_travel` subtheme inherits Belgrade and declares the corresponding block regions. Add storefront overrides under `web/themes/custom/brand_travel`.

## Local demo

The demo uses a separate Drupal multisite directory at `web/sites/tourism_demo`, the `tourism_demo` database, and a local configuration directory at `config/demo`. Create that database once, then install on the demo host only.

```sh
mkdir -p config/demo .ddev/tourism-demo-private
ddev exec --service=db mariadb -uroot -proot -e "CREATE DATABASE IF NOT EXISTS tourism_demo; CREATE USER IF NOT EXISTS 'tourism_demo'@'%' IDENTIFIED BY 'db'; GRANT ALL PRIVILEGES ON tourism_demo.* TO 'tourism_demo'@'%';"
ddev drush --uri=https://drupal-tourist-demo.ddev.site site:install commerce_kickstart --db-url=mysql://tourism_demo:db@db/tourism_demo --site-name='Commerce Demo' -y
ddev drush --uri=https://drupal-tourist-demo.ddev.site en bootstrap_styles config_rewrite -y
ddev drush --uri=https://drupal-tourist-demo.ddev.site en commerce_kickstart_layout_builder -y
ddev drush --uri=https://drupal-tourist-demo.ddev.site en commerce_kickstart_product -y
ddev drush --uri=https://drupal-tourist-demo.ddev.site en commerce_demo -y
ddev drush --uri=https://drupal-tourist-demo.ddev.site php:script ../scripts/demo-shipping.php
ddev drush --uri=https://drupal-tourist-demo.ddev.site config:set system.theme admin claro -y
ddev drush --uri=https://drupal-tourist-demo.ddev.site cr
ddev drush --uri=https://drupal-tourist-demo.ddev.site status
```

Open [the demo storefront](https://drupal-tourist-demo.ddev.site). Choose a demo product, add it to the cart, and check for the example gateway during checkout. Log in to demo administration with `ddev drush --uri=https://drupal-tourist-demo.ddev.site user:login`.

Staging and production use the shared configuration and install Composer dependencies with `--no-dev`. Provide environment-specific database credentials, hash salt, and trusted host patterns in the ignored `web/sites/default/settings.local.php`.

## Phase 0 checks

```sh
ddev composer validate
ddev drush status --fields=bootstrap,php-version,install-profile,theme,config-sync
ddev drush config:status
ddev drush pm:list --type=module --status=enabled --filter=commerce
ddev drush --uri=https://drupal-tourist-demo.ddev.site config:get commerce_payment.commerce_payment_gateway.example_credit_card
```

## Phase 1 tour editing

In Commerce, open **Products**, select **Add product**, and choose **Tour Package**. Select the local INR store, enter a short summary and rich description, and choose a destination and at least one category.

- Add images with alternative text or remote video through Media Library.
- Add one **Itinerary day** for each day, with optional image, meals, and accommodation.
- Enter duration, difficulty, group sizes, languages, policies, and pickup details. The pickup coordinates are available for the Phase 2 map.
- Use **Search and social metadata** for page title, description, and Open Graph overrides.
- Add a **Tour departure** variation for every date, slot, and ticket type. Give each a unique SKU, a label such as `15 Jan 2027, 09:00, Adult`, an INR price, and a starting seat count. The storefront currently uses the full variation label as the selection.

Pathauto generates a `/tours/<title>` alias. Live seat enforcement and restoration follow in the checkout phase. Reviews, aggregate ratings, and structured SEO data follow in their respective phases.

The seed script adds four example destinations in a country, state, and city hierarchy, plus categories, languages, and Adult, Child, Infant, and Senior ticket values. It creates a placeholder INR store when no store exists. These values are content and can be seeded again after configuration import. Use business details when creating the store for staging or production.

## Phase 2 storefront

The main [tour storefront](https://drupal-tourist.ddev.site/) uses the demo's Belgrade base theme. Edit the **Tour homepage** display with Layout Builder. Browse or filter tours at [/tours](https://drupal-tourist.ddev.site/tours). Search API indexes published Tour Package content by title, summary, destination, category, language, duration, and configured dates.

The local catalog seed adds ten tours, two departure dates per tour, Adult and Child variants, and four destination photos. The seed script uses stable UUIDs so running it again preserves edits to seeded tours. The existing reference demo remains available on its separate hostname.

- Open a destination on the homepage, switch the listing between grid and list view, and filter by a sample departure date.
- Open a tour to inspect the photos, itinerary, pickup map link, and departure form. Select a departure and add it to the cart.
- The catalog filters use normal links and form submissions with JavaScript enhancement. Prices are shown in INR at this stage.
- Photo attributions and licenses are available [on the storefront](https://drupal-tourist.ddev.site/photo-credits).

## Local test payments

On the main DDEV storefront, add a tour departure to the cart and proceed to guest checkout. Select **Example credit card (test)** and use Visa `4111 1111 1111 1111`, a future expiry date, and CVV `123`. Use sample billing information and an `example.test` email. The gateway simulates a payment.

The local payment config split lives in `config/splits/local_payment`. The main site's DDEV settings activate it, so a local config import restores the example module and gateway. The shared config leaves the split inactive for staging and production.
