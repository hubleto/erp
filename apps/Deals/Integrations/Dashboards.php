<?php

namespace Hubleto\App\Community\Deals\Integrations;

use Hubleto\App\Community\Dashboards\Services\Integrations;
use Hubleto\App\Community\Deals\Controllers\Boards\DealValueByResult;
use Hubleto\App\Community\Deals\Controllers\Boards\DealWarnings;
use Hubleto\App\Community\Deals\Controllers\Boards\MostValuableDeals;

/**
 * Boards of the Deals app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var Integrations */
    $dashboardsIntegrations = $this->getService(Integrations::class);
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Deal warnings'),
      'deals/boards/deal-warnings',
      DealWarnings::class
    );
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Most valuable deals'),
      'deals/boards/most-valuable-deals',
      MostValuableDeals::class
    );
    $dashboardsIntegrations->addBoard(
      $this->app,
      $this->app->translate('Deal value by result'),
      'deals/boards/deal-value-by-result',
      DealValueByResult::class
    );
  }

}
