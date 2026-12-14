<?php

namespace Hubleto\App\Community\Logs;

/**
 * Routes of the Logs app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Logs app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('logs/requests', Controllers\Requests::class);
    $this->router()->crud('logs/records', Controllers\Records::class);

    $this->router()->get([
      '/^logs\/?$/' => Controllers\Home::class,
      '/^logs\/file-log\/?$/' => Controllers\FileLog::class,
    ]);
  }

}
