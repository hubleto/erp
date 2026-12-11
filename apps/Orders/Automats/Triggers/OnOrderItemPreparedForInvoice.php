<?php declare(strict_types=1);

namespace Hubleto\App\Community\Orders\Automats\Triggers;

use Hubleto\App\Community\Automat\Services\Runner;
use Hubleto\App\Community\Orders\Models\Item;

/**
 * Trigger `onOrderItemPreparedForInvoice`: an order item was prepared for invoicing ("Prepare for invoice").
 * The event is fired by Controllers/Api/PrepareItemForInvoice.php and PrepareItemsForInvoice.php.
 *
 * Conditions and actions get:
 *   - `updatedRecord`: the order item, including related records (e.g. ORDER), with `updatedModel` = Item.
 *   - `invoiceItem`: { id } of the invoice item created for the order item.
 *
 * Registered in Integrations/Automat.php of the app (Automat Services\Integrations::addTrigger()). Used only when the Automat app is enabled.
 */
class OnOrderItemPreparedForInvoice extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onOrderItemPreparedForInvoice';

  /**
   * @param array $orderItem The order item.
   * @param int $idInvoiceItem ID of the created invoice item.
   */
  public function onOrderItemPreparedForInvoice(array $orderItem, int $idInvoiceItem): void
  {
    $idOrderItem = (int) ($orderItem['id'] ?? 0);
    if ($idOrderItem <= 0) return;

    /** @var Runner */
    $runner = $this->getService(Runner::class);

    $runner->run(self::TRIGGER, Item::class, [
      'updatedModel' => Item::class,
      'updatedRecord' => $runner->loadRecord(Item::class, $idOrderItem, $orderItem),
      'invoiceItem' => [ 'id' => $idInvoiceItem ],
    ]);
  }

}
