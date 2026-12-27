<?php

namespace Hubleto\App\Community\PriceLists\Integrations;

use Hubleto\App\Community\PriceLists\Controllers\Boards\ExpiringPriceLists;
use Hubleto\App\Community\PriceLists\Controllers\Boards\MarginWarnings;
use Hubleto\App\Community\Dashboards\Services\Integrations;

/**
 * Boards of the PriceLists app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The PriceLists app.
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
      $this->app->translate('Expiring price lists'),
      'price-lists/board/expiring',
      ExpiringPriceLists::class
    );
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Margin warnings'),
      'price-lists/board/margin-warnings',
      MarginWarnings::class
    );
  }

}
