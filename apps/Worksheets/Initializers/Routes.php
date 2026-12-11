<?php

namespace Hubleto\App\Community\Worksheets\Initializers;

use Hubleto\App\Community\Worksheets\Controllers;

/**
 * Routes of the Worksheets app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Worksheets app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('worksheets', Controllers\Activities::class);
    $this->router()->crud('worksheets/activity-types', Controllers\ActivityTypes::class);

    $this->router()->get([
      '/^worksheets\/boards\/daily-chart\/?$/' => Controllers\Boards\DailyChart::class,
      '/^worksheets\/boards\/monthly-summary\/?$/' => Controllers\Boards\MonthlySummary::class,
      '/^worksheets\/boards\/quota\/?$/' => Controllers\Boards\Quota::class,
      '/^worksheets\/boards\/work-table\/?$/' => Controllers\Boards\WorkTable::class,
      '/^worksheets\/boards\/hours-by-month\/?$/' => Controllers\Boards\HoursByMonth::class,
      '/^worksheets\/boards\/this-month-summary\/?$/' => Controllers\Boards\ThisMonthSummary::class,
      '/^worksheets\/boards\/my-tasks\/?$/' => Controllers\Boards\MyTasks::class,
      '/^worksheets\/boards\/pinned-tasks\/?$/' => Controllers\Boards\PinnedTask::class,
      '/^worksheets\/boards\/latest-tasks\/?$/' => Controllers\Boards\LatestWorkedTasks::class,
      '/^worksheets\/api\/daily-activity-chart\/?$/' => Controllers\Api\DailyActivityChart::class,
    ]);
  }

}
