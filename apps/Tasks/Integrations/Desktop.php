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
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Tasks app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'tasks', 'title' => $this->app->translate('Tasks'), 'icon' => 'fas fa-list-check'],
      ['url' => 'tasks/todo', 'title' => $this->app->translate('Todo'), 'icon' => 'fas fa-receipt'],
      ['url' => 'calendar?show=tasks', 'title' => $this->app->translate('Calendar'), 'icon' => 'fas fa-calendar-days'],
    ];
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
