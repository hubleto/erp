<?php

namespace Hubleto\App\Community\Orders\Controllers\Api;

use Hubleto\App\Community\Orders\Models\Item as OrderItem;
use Hubleto\App\Community\Invoices\Models\Item as InvoiceItem;

class PrepareItemForInvoice extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idOrder' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the order.'],
    'idItem' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the item of the order.'],
  ];

  public function renderJson(): array
  {
    $idOrder = $this->router()->urlParamAsInteger("idOrder");
    $idItem = $this->router()->urlParamAsInteger("idItem");

    $idInvoiceItem = 0;

    /** @var Item */
    $mOrderItem = $this->getModel(OrderItem::class);
    $orderItem = $mOrderItem->record
      ->where($mOrderItem->table . '.id', $idItem)
      ->where($mOrderItem->table . '.id_order', $idOrder)
      ->with('ORDER')
      ->first();

    if ($orderItem) {
      /** @var InvoiceItem */
      $mInvoiceItem = $this->getModel(InvoiceItem::class);
      $idInvoiceItem = $mInvoiceItem->record->recordCreate([
        'id_invoice' => 0,
        'id_customer' => $orderItem->ORDER->id_customer,
        'id_order' => $idOrder,
        'id_order_item' => $idItem,
        'item' => $orderItem['title'],
        'unit_price' => $orderItem['unit_price'],
        'amount' => $orderItem['amount'],
        'discount' => $orderItem['discount'],
        'vat' => $orderItem['vat'],
        'attachment_1' => $orderItem['attachment_1'],
        'attachment_2' => $orderItem['attachment_2'],
        'date_delivery' => $orderItem['date_delivery'],
      ])['id'];

      $mOrderItem->record
        ->where($mOrderItem->table . '.id', $idItem)
        ->where($mOrderItem->table . '.id_order', $idOrder)
        ->update(['id_invoice_item' => $idInvoiceItem])
      ;

      $this->fireItemPreparedForInvoice(array_merge($orderItem->toArray(), ['id_invoice_item' => $idInvoiceItem]), (int) $idInvoiceItem);
    }

    return [
      "status" => "success",
      "idInvoiceItem" => $idInvoiceItem,
    ];
  }

  /**
   * Fires `onOrderItemPreparedForInvoice` (a trigger of automats, see Automats/Triggers/OnOrderItemPreparedForInvoice.php).
   * A failing listener must never break preparing items for invoice.
   *
   * @param array $orderItem
   * @param int $idInvoiceItem
   *
   * @return void
   */
  public function fireItemPreparedForInvoice(array $orderItem, int $idInvoiceItem): void
  {
    try {
      $this->eventManager()->fire('onOrderItemPreparedForInvoice', [ $orderItem, $idInvoiceItem ]);
    } catch (\Throwable $e) {
      $this->logger()->error('onOrderItemPreparedForInvoice listener failed: ' . $e->getMessage());
    }
  }

}
