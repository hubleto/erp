<?php

namespace Hubleto\App\Community\Help\Initializers;

use Hubleto\App\Community\Help\Controllers;

/**
 * Routes of the Help app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Help app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^help\/?$/' => Controllers\Help::class,
      '/^help\/api\/welcome-guide-previous-step\/?$/' => Controllers\Api\WelcomeGuidePreviousStep::class,
      '/^help\/api\/welcome-guide-next-step\/?$/' => Controllers\Api\WelcomeGuideNextStep::class,
      '/^help\/search\/?$/' => Controllers\Search::class,
    ]);
  }

}
