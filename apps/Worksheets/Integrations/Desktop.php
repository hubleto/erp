<?php

namespace Hubleto\App\Community\Worksheets\Integrations;

/**
 * Integration of the Worksheets app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Worksheets app.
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
      ['url' => 'worksheets', 'title' => $this->app->translate('Worksheets'), 'icon' => 'fas fa-user-clock'],
      ['url' => 'worksheets/activity-types', 'title' => $this->app->translate('Activity types'), 'icon' => 'fas fa-table'],
    ];
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->app->secondSidebarTitle() .'
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('worksheets/activity-types', 'fas fa-tag', 'Activity types') . '
      </div>
    ';
  }

}
