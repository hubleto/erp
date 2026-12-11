<?php

namespace Hubleto\App\Community\Leads\Initializers;

use Hubleto\App\Community\Leads\Controllers;

/**
 * Routes of the Leads app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('leads', Controllers\Leads::class);

    $this->router()->get([
      '/^leads\/api\/log-activity\/?$/' => Controllers\Api\LogActivity::class,
      '/^leads\/api\/save-bulk-status-change\/?$/' => Controllers\Api\SaveBulkStatusChange::class,

      '/^leads\/boards\/lead-value-by-score\/?$/' => Controllers\Boards\LeadValueByScore::class,
      '/^leads\/boards\/lead-warnings\/?$/' => Controllers\Boards\LeadWarnings::class,

      '/^leads\/settings\/?$/' => Controllers\Settings::class,

      '/^leads\/tags\/?$/' => Controllers\Tags::class,
      '/^leads\/lost-reasons\/?$/' => Controllers\LostReasons::class,

      '/^leads\/plan\/?$/' => Controllers\Plan::class,
    ]);
  }

}
