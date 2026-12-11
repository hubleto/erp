<?php

namespace Hubleto\App\Community\Deals\Integrations;

/**
 * Integration of the Deals app with the Products app: additional product types. Initialized by the Products app when it needs it.
 */
class Products extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Products app.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Products\Services\Integrations */
    $productsIntegrations = $this->getService(\Hubleto\App\Community\Products\Services\Integrations::class);
    $productsIntegrations->addProductType($this->app, 10, 'deal.identifier');
    $productsIntegrations->addProductType($this->app, 11, 'deal.price_excl_vat');
  }

}
