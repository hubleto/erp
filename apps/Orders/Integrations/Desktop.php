<?php

namespace Hubleto\App\Community\Orders\Integrations;

use Hubleto\App\Community\Orders\Services\Counter;

/**
 * Integration of the Orders app with the Desktop app: items of the app menu, the second sidebar, the badge number in the sidebar and alerts. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'orders', $this->app->translate('Orders'), 'fas fa-money-check-dollar');
    $desktopIntegrations->addAppMenuItem($this->app, 'orders/items', $this->app->translate('Items'), 'fas fa-list');
    $desktopIntegrations->addAppMenuItem($this->app, 'orders/quotes', $this->app->translate('Quotes'), 'fas fa-receipt');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    $dueAndChargeableItemsCount = $counter->dueAndChargeableItemsNotPreparedForInvoice();

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('orders/items', 'fas fa-list', 'Items', $dueAndChargeableItemsCount) . '
        ' . $this->app->secondSidebarButton('orders/quotes', 'fas fa-receipt', 'Quotes') . '
        ' . $this->app->secondSidebarButton('calendar?show=orders', 'fas fa-calendar-days', 'Calendar') . '
      </div>
    ';
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar. Called by the Desktop app.
   *
   * @return int
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    $countDueAndChargeableItemsNotPreparedForInvoice = $counter->dueAndChargeableItemsNotPreparedForInvoice();
    $countOrdersAwaitingInvoice = $counter->ordersAwaitingInvoice();
    $countOpenOrdersWithoutFuturePlan = $counter->openOrdersWithoutFuturePlan();

    return
      // $countDueAndChargeableItemsNotPreparedForInvoice
      $countOrdersAwaitingInvoice
      + $countOpenOrdersWithoutFuturePlan
    ;
  }

  /**
   * Renders alerts of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderAlerts(): string
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    $countOrdersAwaitingInvoice = $counter->ordersAwaitingInvoice();
    $countOpenOrdersWithoutFuturePlan = $counter->openOrdersWithoutFuturePlan();

    return 
      ($countOrdersAwaitingInvoice > 0 ? '
        <a href="' . $this->env()->projectUrl . '/orders/orders-awaiting-invoice">'
          . $countOrdersAwaitingInvoice . ' ' . $this->app->translate('orders are awaiting invoice')
        . '</a><br/>
      ' : '')
      . ($countOpenOrdersWithoutFuturePlan > 0 ? '
        <a href="' . $this->env()->projectUrl . '/orders?filters%5BfOrderClosed%5D=1&filters%5BfOrderWithPlan%5D=2">'
          . $countOpenOrdersWithoutFuturePlan . ' ' . $this->app->translate('orders without future plan')
        . '</a><br/>
      ' : '')
    ;
  }

}
