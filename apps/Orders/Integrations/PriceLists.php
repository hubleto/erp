<?php

namespace Hubleto\App\Community\Orders\Integrations;

use Hubleto\App\Community\Orders\Models\Item as OrderItem;
use Hubleto\App\Community\Orders\Models\Order;

/**
 * Integration of the Orders app with price lists (PriceLists app): order items can be priced by price lists and orders can use the price calculator of price lists. Initialized by the PriceLists app when it needs it.
 */
class PriceLists extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the PriceLists app.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\PriceLists\Services\Integrations */
    $priceListsIntegrations = $this->getService(\Hubleto\App\Community\PriceLists\Services\Integrations::class);
    $priceListsIntegrations->addItemAdapter($this->app, OrderItem::class, [
      'productField' => 'id_product', 'quantityField' => 'amount',
      'priceField' => 'unit_price', 'discountField' => 'discount', 'vatField' => 'vat',
      'outputMap' => [],
      'parent' => [
        'model' => Order::class, 'fkField' => 'id_order',
        'customerField' => 'id_customer', 'supplierField' => 'id_supplier', 'currencyField' => 'id_currency',
        'dateField' => 'date_order', 'typeField' => 'purchase_sales', 'purchaseValue' => Order::PURCHASE_ORDER,
      ],
    ]);
    $priceListsIntegrations->addPriceCalculatorConsumer($this->app, [
      'title' => $this->app->translate('Orders'),
      'configPath' => 'apps/Hubleto\\App\\Community\\Orders/priceCalculatorService',
    ]);
  }

}
