<?php

namespace Hubleto\App\Community\Worksheets\Integrations;

use Hubleto\App\Community\Worksheets\Controllers;

/**
 * Boards of the Worksheets app for dashboards (Dashboards app). Initialized by the Dashboards app when it needs it.
 */
class Dashboards extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers boards of the app in the dashboards manager.
   *
   * @param \Hubleto\Erp\App $app The Worksheets app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Dashboards\Services\Integrations $dashboardsApp */
    $dashboardsApp = $this->getService(\Hubleto\App\Community\Dashboards\Services\Integrations::class);
    if ($dashboardsApp) {
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Daily chart'),
        'worksheets/boards/daily-chart',
        Controllers\Boards\DailyChart::class,
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Monthly summary'),
        'worksheets/boards/monthly-summary',
        Controllers\Boards\MonthlySummary::class,
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('This month summary'),
        'worksheets/boards/this-month-summary',
        Controllers\Boards\ThisMonthSummary::class,
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Quota for today'),
        'worksheets/boards/quota'
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Work Table'),
        'worksheets/boards/work-table'
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Hours by Month'),
        'worksheets/boards/hours-by-month'
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('My Tasks'),
        'worksheets/boards/my-tasks'
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Pinned tasks'),
        'worksheets/boards/pinned-tasks'
      );
      $dashboardsApp->addBoard(
        $this->app,
        $this->app->translate('Latest worked on tasks'),
        'worksheets/boards/latest-tasks'
      );
    }
  }

}
