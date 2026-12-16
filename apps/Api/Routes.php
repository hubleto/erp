<?php

namespace Hubleto\App\Community\Api;

/**
 * Routes of the Api app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Api app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('api/keys', Controllers\Keys::class);
    $this->router()->crud('api/permissions', Controllers\Permissions::class);
    $this->router()->crud('api/usages', Controllers\Usages::class);

    $this->router()->get([
      '/^api\/?$/' => Controllers\Home::class,
      '/^api\/call\/?$/' => Controllers\Call::class,
      '/^api\/openapi\/?$/' => Controllers\OpenApi::class,
      '/^api\/settings\/?$/' => Controllers\Settings::class,
      '/^api\/how-to-use\/?$/' => Controllers\HowToUse::class,
      '/^api\/controllers\/?$/' => Controllers\ApiControllers::class,
      '/^api\/keys\/(?<recordId>\d+)\/test\/?$/' => Controllers\TestKey::class,
      '/^api\/keys\/(?<recordId>\d+)\/secret\/?$/' => Controllers\KeySecret::class,
      '/^api\/keys\/apply-example\/?$/' => Controllers\ApplyExample::class,
    ]);
  }

}
