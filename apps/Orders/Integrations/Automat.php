<?php

namespace Hubleto\App\Community\Orders\Integrations;

use Hubleto\App\Community\Orders\Automats\Triggers\OnOrderItemPreparedForInvoice;
use Hubleto\App\Community\Orders\Models\Item;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Orders app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addTrigger($this->app, [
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
    ]);

    $automatIntegrations->addExample($this->app, [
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
    ]);
  }

}
