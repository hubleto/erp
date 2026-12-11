<?php

namespace Hubleto\App\Community\Tasks\Integrations;

use Hubleto\App\Community\Tasks\Services\Counter;

/**
 * Integration of the Tasks app with the Desktop app: items of the app menu, the second sidebar and the badge number in the sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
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

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'tasks', $this->app->translate('Tasks'), 'fas fa-list-check');
    $desktopIntegrations->addAppMenuItem($this->app, 'tasks/todo', $this->app->translate('Todo'), 'fas fa-receipt');
    $desktopIntegrations->addAppMenuItem($this->app, 'calendar?show=tasks', $this->app->translate('Calendar'), 'fas fa-calendar-days');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    $counter = $this->getService(Counter::class);
    $myDueTodo = $counter->myDueTodo();
    return '
      ' . $this->app->secondSidebarTitle() .'
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('tasks/todo', 'fas fa-receipt', 'Todo', $myDueTodo) . '
        ' . $this->app->secondSidebarButton('calendar?show=tasks', 'fas fa-calendar-days', 'Calendar') . '
      </div>
    ';
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar. Called by the Desktop app.
   *
   * @return int
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    return
      $counter->myDueTodo()
    ;
  }

}
