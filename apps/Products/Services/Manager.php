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
 *   $productsManager = $this->getService(\Hubleto\App\Community\Products\Services\Manager::class);
 *   $productsManager->addProductType($this->app, 10, $this->app->translate('Subscription'));
 */
class Manager extends \Hubleto\Erp\Core
{

  /** Product types registered by addProductType(), [ type => title ]. */
  protected array $productTypes = [];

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
    $this->appManager()->initIntegrations('Products');
    return $this->productTypes;
  }

}
