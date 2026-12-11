<?php

namespace Hubleto\App\Community\Orders\Initializers;

use Hubleto\App\Community\Orders\Controllers;

/**
 * Routes of the Orders app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('orders', Controllers\Orders::class);
    $this->router()->crud('orders/items', Controllers\Items::class);
    $this->router()->crud('orders/quotes', Controllers\Quotes::class);

    $this->router()->get([
      '/^orders\/api\/generate-invoice\/?$/' => Controllers\Api\GenerateInvoice::class,
      '/^orders\/api\/log-activity\/?$/' => Controllers\Api\LogActivity::class,
      '/^orders\/api\/create-from-deal\/?$/' => Controllers\Api\CreateFromDeal::class,
      '/^orders\/api\/set-parent-deal\/?$/' => Controllers\Api\SetParentDeal::class,
      '/^orders\/api\/get-item\/?$/' => Controllers\Api\GetItem::class,
      '/^orders\/api\/prepare-item-for-invoice\/?$/' => Controllers\Api\PrepareItemForInvoice::class,
      '/^orders\/api\/prepare-items-for-invoice\/?$/' => Controllers\Api\PrepareItemsForInvoice::class,
      '/^orders\/api\/get-statistics\/?$/' => Controllers\Api\GetStatistics::class,

      '/^orders\/boards\/order-warnings\/?$/' => Controllers\Boards\OrderWarnings::class,

      '/^orders\/orders-awaiting-invoice\/?$/' => Controllers\OrdersAwaitingInvoice::class,

      '/^orders\/states\/?$/' => Controllers\States::class,
    ]);
  }

}
