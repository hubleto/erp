<?php

namespace Hubleto\App\Community\Api;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Permission used by the management controllers of the Api app. It does not start with `Hubleto/App`,
   * so it is not granted by enabling the Api app for a user: only administrators (or roles that explicitly have it) get it.
   * An API key acts on behalf of a user, so a non-administrator could otherwise get access to data of other users.
   */
  public const ADMIN_ONLY_PERMISSION = 'Hubleto/Administrator/Api';

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Routes::class)->init($this);

    $this->cronManager()->addCron(Crons\CleanUsages::class);
  }

  // upgradeSchema
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Key::class)->upgradeSchema();
      $this->getModel(Models\Permission::class)->upgradeSchema();
      $this->getModel(Models\Usage::class)->upgradeSchema();
    }
  }
}
