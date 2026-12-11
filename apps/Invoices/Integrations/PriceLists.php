<?php

namespace Hubleto\App\Community\Invoices\Integrations;

use Hubleto\App\Community\Invoices\Models\Invoice;
use Hubleto\App\Community\Invoices\Models\Item as InvoiceItem;

/**
 * Integration of the Invoices app with price lists (PriceLists app): invoice items can be priced by price lists and invoices can use the price calculator of price lists. Initialized by the PriceLists app when it needs it.
 */
class PriceLists extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the PriceLists app.
   *
   * @param \Hubleto\Erp\App $app The Invoices app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\PriceLists\Services\Integrations */
    $priceListsIntegrations = $this->getService(\Hubleto\App\Community\PriceLists\Services\Integrations::class);
    $priceListsIntegrations->addItemAdapter($this->app, InvoiceItem::class, [
      'productField' => 'id_product', 'quantityField' => 'amount',
      'priceField' => 'unit_price', 'discountField' => 'discount', 'vatField' => 'vat',
      'outputMap' => [],
      'parent' => [
        'model' => Invoice::class, 'fkField' => 'id_invoice',
        'customerField' => 'id_customer', 'currencyField' => 'id_currency', 'dateField' => 'date_issue',
      ],
    ]);
    $priceListsIntegrations->addPriceCalculatorConsumer($this->app, [
      'title' => $this->app->translate('Invoices'),
      'configPath' => 'apps/Hubleto\\App\\Community\\Invoices/priceCalculatorService',
    ]);
  }

}
