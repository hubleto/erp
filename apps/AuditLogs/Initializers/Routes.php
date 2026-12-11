<?php

namespace Hubleto\App\Community\AuditLogs\Initializers;

use Hubleto\App\Community\AuditLogs\Controllers;

/**
 * Routes of the AuditLogs app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The AuditLogs app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^audit-logs(\/(?<recordId>\d+))?\/?$/' => Controllers\AuditLogs::class,
    ]);
  }

}
