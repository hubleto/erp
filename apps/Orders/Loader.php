<?php

namespace Hubleto\App\Community\Orders;

use Hubleto\App\Community\Documents\Models\Template;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Initializers\Routes::class)->init($this);

    $this->addSearchSwitch('o', 'orders');

    // workflows (Workflow app)
    $this->getService(Initializers\Workflows::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);

    // calendars (Calendar app)
    $this->getService(Initializers\Calendars::class)->init($this);

    // boards of dashboards (Dashboards app)
    $this->getService(Initializers\Dashboards::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Initializers\Automats::class)->init($this);

    // app menu (Desktop app)
    $this->getService(Initializers\Desktop::class)->init($this);

    // pricing by price lists (PriceLists app)
    $this->getService(Initializers\PriceLists::class)->init($this);
  }

  /**
   * [Description for upgradeSchema]
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\State::class)->upgradeSchema();
      $this->getModel(Models\Order::class)->upgradeSchema();
      $this->getModel(Models\Item::class)->upgradeSchema();
      $this->getModel(Models\Quote::class)->upgradeSchema();
      $this->getModel(Models\OrderDeal::class)->upgradeSchema();
      $this->getModel(Models\OrderDocument::class)->upgradeSchema();
      $this->getModel(Models\OrderActivity::class)->upgradeSchema();
      $this->getModel(Models\History::class)->upgradeSchema();
      $this->getModel(Models\Payment::class)->upgradeSchema();
    }

    if ($round == 2) {
      $mState = $this->getModel(Models\State::class);
      $mState->record->recordCreate(['title' => $this->translate('New'), 'code' => 'N', 'color' => '#444444']);
      $mState->record->recordCreate(['title' => $this->translate('Sent to customer'), 'code' => 'S', 'color' => '#444444']);
      $mState->record->recordCreate(['title' => $this->translate('Requires modification'), 'code' => 'M', 'color' => '#444444']);
      $mState->record->recordCreate(['title' => $this->translate('Accepted'), 'code' => 'A', 'color' => '#444444']);
      $mState->record->recordCreate(['title' => $this->translate('Modified'), 'code' => 'M', 'color' => '#444444']);
      $mState->record->recordCreate(['title' => $this->translate('Order created'), 'code' => 'O', 'color' => '#444444']);
      $mState->record->recordCreate(['title' => $this->translate('Rejected'), 'code' => 'R', 'color' => '#444444']);
    }
  }

  /**
   * [Description for getSidebarBadgeNumber]
   *
   * @return int
   *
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
   * [Description for renderAlerts]
   *
   * @return string
   *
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
          . $countOrdersAwaitingInvoice . ' ' . $this->translate('orders are awaiting invoice')
        . '</a><br/>
      ' : '')
      . ($countOpenOrdersWithoutFuturePlan > 0 ? '
        <a href="' . $this->env()->projectUrl . '/orders?filters%5BfOrderClosed%5D=1&filters%5BfOrderWithPlan%5D=2">'
          . $countOpenOrdersWithoutFuturePlan . ' ' . $this->translate('orders without future plan')
        . '</a><br/>
      ' : '')
    ;
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   *
   */
  public function renderSecondSidebar(): string
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    $dueAndChargeableItemsCount = $counter->dueAndChargeableItemsNotPreparedForInvoice();

    return '
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('orders/items', 'fas fa-list', 'Items', $dueAndChargeableItemsCount) . '
        ' . $this->secondSidebarButton('orders/quotes', 'fas fa-receipt', 'Quotes') . '
        ' . $this->secondSidebarButton('calendar?show=orders', 'fas fa-calendar-days', 'Calendar') . '
      </div>
    ';
  }

  /**
   * [Description for generateDemoData]
   *
   * @return void
   *
   */
  public function generateDemoData(): void
  {
    $mCustomer = $this->getModel(\Hubleto\App\Community\Customers\Models\Customer::class);
    $customerCount = $mCustomer->record->count();

    $mState = $this->getModel(Models\State::class);
    $stateCount = $mState->record->count();

    $mOrder = $this->getModel(Models\Order::class);
    $mHistory = $this->getModel(Models\History::class);
    $mItem = $this->getModel(Models\Item::class);
    $mTemplate = $this->getModel(Template::class);

    $idTemplate = $mTemplate->record->recordCreate([
      'name' => $this->translate('Demo template for order PDF'),
      'content' => '
        <div>1 {{ identifier }}</div>
        <div>2 {{ title }}</div>
        <div>3 {{ CUSTOMER.first_name }}</div>
      '
    ])['id'];

    for ($i = 1; $i <= 9; $i++) {

      $idOrder = $mOrder->record->recordCreate([
        'id_customer' => rand(1, $customerCount),
        'id_state' => rand(1, $stateCount),
        'identifier' => 'O' . date('Y') . '-00' . $i,
        'title' => $this->translate('This is a test bid #{{ number }}', ['number' => $i]),
        'price' => rand(1000, 2000) / rand(3, 5),
        'id_currency' => 1,
        'date_order' => date('Y-m-d', strtotime('-' . rand(0, 10) . ' days')),
        'id_template' => $idTemplate,
        'id_owner' => 1,
        'id_manager' => 1,
        'id_company' => 1,
      ])['id'];

      $mHistory->record->recordCreate([ 'id_order' => $idOrder, 'short_description' => $this->translate('Order created'), 'date_time' => date('Y-m-d H:i:s') ]);

      // for ($j = 0; $j <= rand(0, 3); $j++) {
      //   $mItem->record->recordCreate([
      //     'id_order' => $idOrder,
      //     'id_product' => rand(1, 5),
      //     'title' => 'Item #' . $i . '.' . $j,
      //     'amount' => rand(100, 200) / rand(3, 7),
      //     'sales_price' => rand(50, 80) / rand(2, 5),
      //   ]);
      // }
    }

  }

  /**
   * Implements fulltext search functionality for orders
   *
   * @param array $expressions List of expressions to be searched and glued with logical 'or'.
   *
   * @return array
   *
   */
  public function search(array $expressions): array
  {
    $mOrder = $this->getModel(Models\Order::class);
    $qOrders = $mOrder->record->prepareReadQuery();

    foreach ($expressions as $e) {
      $qOrders = $qOrders->where(function($q) use ($e) {
        $q->orWhere('orders.identifier', 'like', '%' . $e . '%');
        $q->orWhere('orders.title', 'like', '%' . $e . '%');
      })
      ->where('orders.is_closed', false);
    }

    $orders = $qOrders->get()->toArray();

    $results = [];

    foreach ($orders as $order) {
      $results[] = [
        "id" => $order['id'],
        "label" => $order['identifier'] . ' ' . $order['title'],
        "url" => 'orders/' . $order['id'],
      ];
    }

    return $results;
  }

}
