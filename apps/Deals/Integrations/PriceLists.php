<?php

namespace Hubleto\App\Community\Deals\Integrations;

use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Deals\Models\Item as DealItem;

/**
 * Integration of the Deals app with price lists (PriceLists app): deal items can be priced by price lists and deals can use the price calculator of price lists. Initialized by the PriceLists app when it needs it.
 */
class PriceLists extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the PriceLists app.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\PriceLists\Services\Integrations */
    $priceListsIntegrations = $this->getService(\Hubleto\App\Community\PriceLists\Services\Integrations::class);
    $priceListsIntegrations->addItemAdapter($this->app, DealItem::class, [
      'productField' => 'id_product', 'quantityField' => 'amount',
      'priceField' => 'unit_price', 'discountField' => 'discount', 'vatField' => 'vat',
      'outputMap' => [],
      'parent' => [
        'model' => Deal::class, 'fkField' => 'id_deal',
        'customerField' => 'id_customer', 'currencyField' => 'id_currency',
      ],
    ]);
    $priceListsIntegrations->addPriceCalculatorConsumer($this->app, [
      'title' => $this->app->translate('Deals'),
      'configPath' => 'apps/Hubleto\\App\\Community\\Deals/priceCalculatorService',
    ]);
  }

}
