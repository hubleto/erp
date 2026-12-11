<?php

namespace Hubleto\App\Community\Tasks\Initializers;

/**
 * Items of the app menu (Desktop app) of the Tasks app. Registered by Loader::init().
 */
class AppMenu extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Tasks app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'tasks', $this->app->translate('Tasks'), 'fas fa-list-check');
    $appMenu->addItem($this->app, 'tasks/todo', $this->app->translate('Todo'), 'fas fa-receipt');
    $appMenu->addItem($this->app, 'calendar?show=tasks', $this->app->translate('Calendar'), 'fas fa-calendar-days');
  }

}
