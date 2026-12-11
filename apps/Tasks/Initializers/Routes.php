<?php

namespace Hubleto\App\Community\Tasks\Initializers;

use Hubleto\App\Community\Tasks\Controllers;

/**
 * Routes of the Tasks app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Tasks app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('tasks', Controllers\Tasks::class);
    $this->router()->crud('tasks/todo', Controllers\Todos::class);

    $this->router()->get([
      '/^tasks\/api\/create-from-mail\/?$/' => Controllers\Api\CreateFromMail::class,
      '/^tasks\/boards\/my-recent-tasks\/?$/' => Controllers\Boards\MyRecentTasks::class,
    ]);
  }

}
