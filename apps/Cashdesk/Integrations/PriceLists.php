<?php

namespace Hubleto\App\Community\Cashdesk\Integrations;

use Hubleto\App\Community\Cashdesk\Models\Receipt;
use Hubleto\App\Community\Cashdesk\Models\ReceiptItem;

/**
 * Integration of the Cashdesk app with price lists (PriceLists app): receipt items can be priced by price lists. Initialized by the PriceLists app when it needs it.
 */
class PriceLists extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the PriceLists app.
   *
   * @param \Hubleto\Erp\App $app The Cashdesk app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\PriceLists\Services\Integrations */
    $priceListsIntegrations = $this->getService(\Hubleto\App\Community\PriceLists\Services\Integrations::class);
    $priceListsIntegrations->addItemAdapter($this->app, ReceiptItem::class, [
      'productField' => 'id_product', 'quantityField' => 'quantity',
      'priceField' => 'unit_price_excl_vat', 'discountField' => null, 'vatField' => 'vat_percent',
      'outputMap' => [
        'unit_price_excl_vat' => 'unit_price_excl_vat', 'unit_vat' => 'unit_vat', 'unit_price_incl_vat' => 'unit_price_incl_vat',
        'price_excl_vat' => 'total_price_excl_vat', 'price_vat' => 'total_vat', 'price_incl_vat' => 'total_price_incl_vat',
      ],
      'parent' => [
        'model' => Receipt::class, 'fkField' => 'id_receipt', 'cashRegisterField' => 'id_cash_register', 'dateField' => 'created',
      ],
    ]);
  }

}
