<?php

namespace Hubleto\App\Community\Products\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of additional product types, offered in the "type" field of a product
 * next to the built-in types (Models\Product::TYPE_ENUM_VALUES).
 *
 * Apps register their product types in the class Integrations\Products of the app (AppName/Integrations/Products.php),
 * whose init() is called only when the Products app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $productsIntegrations = $this->getService(\Hubleto\App\Community\Products\Services\Integrations::class);
 *   $productsIntegrations->addProductType($this->app, 10, $this->app->translate('Subscription'));
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** Product types registered by addProductType(), [ type => title ]. */
  protected array $productTypes = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Products app (their Integrations\Products classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Products');
  }

  /**
   * Registers an additional product type.
   *
   * @param AppInterface $app App providing the product type.
   * @param int $type Value of the type stored in the product.
   * @param string $title Title of the type.
   *
   * @return void
   */
  public function addProductType(AppInterface $app, int $type, string $title): void
  {
    $this->productTypes[$type] = $title;
  }

  /**
   * Returns product types registered by addProductType().
   *
   * @return array<int, string> [ type => title ]
   */
  public function getProductTypes(): array
  {
    $this->lazyLoadIntegrations();
    return $this->productTypes;
  }

}
