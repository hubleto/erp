<?php

namespace Hubleto\App\Community\Orders\Extendibles;

use Hubleto\App\Community\Orders\Automats\Triggers\OnOrderItemPreparedForInvoice;
use Hubleto\App\Community\Orders\Models\Item;

/**
 * Triggers of automats provided by the Orders app. Used only when the Automat app is enabled.
 * See Extendibles/AutomatTriggers.php of the Automat app for the format.
 */
class AutomatTriggers extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'trigger' => OnOrderItemPreparedForInvoice::TRIGGER,
        'listener' => OnOrderItemPreparedForInvoice::class,
        'title' => $this->app->translate('An order item is prepared for invoice'),
        'icon' => 'fas fa-file-invoice-dollar',
        'description' => $this->app->translate(
          'An item of an order is prepared for invoicing ("Prepare for invoice" button). '
          . 'The saved record is the order item, including its order.'
        ),
        'summary' => $this->app->translate('an order item is prepared for invoice'),
        'model' => Item::class,
        'arguments' => [
          [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The order item (title, unit price, amount, ORDER, ...).') ],
          [ 'name' => 'invoiceItem', 'description' => $this->app->translate('id of the invoice item created for the order item.') ],
        ],
        'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time any order item is prepared for invoice.'),
      ],
    ];
  }

}
