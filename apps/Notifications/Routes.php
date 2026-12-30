<?php

namespace Hubleto\App\Community\Notifications;

/**
 * Routes of the Notifications app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Notifications app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^notifications(\/(?<recordId>\d+))?\/?$/' => Controllers\Notifications::class,
      '/^notifications\/settings\/?$/' => Controllers\Settings::class,
      '/^notifications\/api\/mark-as-read\/?$/' => Controllers\Api\MarkAsRead::class,
      '/^notifications\/api\/mark-as-unread\/?$/' => Controllers\Api\MarkAsUnread::class,
      '/^notifications\/boards\/daily-digest\/?$/' => Controllers\Boards\DailyDigest::class,
    ]);
  }

}
