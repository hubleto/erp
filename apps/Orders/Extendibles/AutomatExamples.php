<?php

namespace Hubleto\App\Community\Orders\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Orders\Automats\Triggers\OnOrderItemPreparedForInvoice;
use Hubleto\App\Community\Orders\Models\Item;

/**
 * Examples of automats for orders. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'name' => $this->app->translate('Notify about items ready to invoice'),
        'title' => $this->app->translate('Send an email to the administrator when an order item is prepared for invoice'),
        'description' => $this->app->translate(
          'Every time an order item is prepared for invoicing ("Prepare for invoice" button), administrators receive '
          . 'an email with the details of the item (order, title, unit price, amount, ...), so that they can issue the invoice.'
        ),
        'trigger' => OnOrderItemPreparedForInvoice::TRIGGER,
        'model' => Item::class,
        'conditions' => [],
        'actions' => [
          [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('An order item is ready to invoice') ] ],
        ],
      ],
    ];
  }
}
