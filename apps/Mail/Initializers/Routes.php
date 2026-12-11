<?php

namespace Hubleto\App\Community\Mail\Initializers;

use Hubleto\App\Community\Mail\Controllers;

/**
 * Routes of the Mail app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Mail app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^mail\/?$/' => Controllers\Home::class,

      '/^mail\/(?<idAccount>\d+)\/(?<idMailbox>\d+)?\/?$/' => Controllers\Mails::class,
      '/^mail\/(?<idAccount>\d+)\/(?<idMailbox>\d+)\/?(?<recordId>\d+)?\/?$/' => Controllers\Mails::class,

      '/^mail\/accounts\/?(?<idAccount>\d+)?\/?$/' => Controllers\Accounts::class,
      '/^mail\/accounts\/add\/?$/' => ['controller' => Controllers\Accounts::class, 'vars' => ['recordId' => -1]],

      '/^mail\/scheduled\/?$/' => Controllers\Scheduled::class,
      '/^mail\/scheduled\/send\/?$/' => Controllers\SendScheduled::class,
      '/^mail\/sent\/?$/' => Controllers\Sent::class,
      '/^mail\/get\/?$/' => Controllers\Get::class,
      '/^mail\/mailboxes\/?$/' => Controllers\Mailboxes::class,

      '/^mail\/templates\/?(?<recordId>\d+)?\/?$/' => Controllers\Templates::class,
      '/^mail\/templates\/add\/?$/' => ['controller' => Controllers\Templates::class, 'vars' => ['recordId' => -1]],

      '/^mail\/api\/mark-as-read\/?$/' => Controllers\Api\MarkAsRead::class,
      '/^mail\/api\/mark-as-unread\/?$/' => Controllers\Api\MarkAsUnread::class,
    ]);
  }

}
