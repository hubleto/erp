<?php

namespace Hubleto\App\Community\HrPerformance\Initializers;

use Hubleto\App\Community\HrPerformance\Controllers;

/**
 * Routes of the HrPerformance app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The HrPerformance app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get(['hr-performance' => Controllers\Home::class]);

    $this->router()->crud('hr-performance/courses', Controllers\Courses::class);
    $this->router()->crud('hr-performance/goals', Controllers\Goals::class);
    $this->router()->crud('hr-performance/learnings', Controllers\Learnings::class);
    $this->router()->crud('hr-performance/reviews', Controllers\Reviews::class);
  }

}
