<?php

namespace Hubleto\App\Community\Orders\Integrations;

use Hubleto\App\Community\Orders\Controllers\Boards\OrderWarnings;
use Hubleto\App\Community\Dashboards\Services\Integrations;

/**
 * Boards of the Orders app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var Integrations $dashboardsIntegrations */
    $dashboardsIntegrations = $this->getService(Integrations::class);
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Order warnings'),
      'orders/boards/order-warnings',
      OrderWarnings::class
    );
  }

}
