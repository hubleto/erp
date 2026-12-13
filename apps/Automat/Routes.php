<?php

namespace Hubleto\App\Community\Automat;

/**
 * Routes of the Automat app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Automat app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('automats', Controllers\Automats::class);
    $this->router()->crud('automats/logs', Controllers\Logs::class);

    $this->router()->get([
      '/^automats\/api\/get-model-fields\/?$/' => Controllers\Api\GetModelFields::class,
      '/^automats\/api\/get-examples\/?$/' => Controllers\Api\GetExamples::class,
      '/^automats\/api\/get-actions\/?$/' => Controllers\Api\GetActions::class,
      '/^automats\/api\/get-triggers\/?$/' => Controllers\Api\GetTriggers::class,
      '/^automats\/api\/get-lookup-options\/?$/' => Controllers\Api\GetLookupOptions::class,
    ]);
  }

}
