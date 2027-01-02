<?php

namespace Hubleto\App\Community\Projects;

/**
 * Routes of the Projects app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Projects app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('projects', Controllers\Projects::class);
    $this->router()->crud('projects/rates', Controllers\ProjectsRates::class);
    $this->router()->crud('projects/tasks', Controllers\ProjectsTasks::class);
    $this->router()->crud('projects/tasks/milestones', Controllers\MilestonesTasks::class);
    $this->router()->crud('projects/orders', Controllers\ProjectsOrders::class);
    $this->router()->crud('projects/milestones', Controllers\Milestones::class);

    $this->router()->get([
      '/^projects\/api\/convert-deal-to-project\/?$/' => Controllers\Api\ConvertDealToProject::class,
      '/^projects\/api\/create-from-order\/?$/' => Controllers\Api\CreateFromOrder::class,
      '/^projects\/api\/get-statistics\/?$/' => Controllers\Api\GetStatistics::class,
      '/^projects\/api\/set-parent-order\/?$/' => Controllers\Api\SetParentOrder::class,
      '/^projects\/api\/get-monthly-overview\/?$/' => Controllers\Api\GetMonthlyOverview::class,
      '/^projects\/api\/list-projects\/?$/' => Controllers\Api\ListProjects::class,
      '/^projects\/api\/get-project\/?$/' => Controllers\Api\GetProject::class,

      '/^projects\/monthly-summary\/?$/' => Controllers\MonthlySummary::class,
    ]);
  }

}
