<?php

namespace Hubleto\App\Community\Dashboards\Integrations;

use Hubleto\App\Community\Dashboards\Models;

/**
 * Integration of the Dashboards app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Dashboards app.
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
      ['url' => 'dashboards', 'title' => $this->app->translate('Dashboards'), 'icon' => 'fas fa-table'],
      ['url' => 'dashboards/manage', 'title' => $this->app->translate('Manage'), 'icon' => 'fas fa-list'],
    ];
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    /** @var Models\Dashboard */
    $mDashboard = $this->getModel(Models\Dashboard::class);

    $dashboards = $mDashboard->record->prepareReadQuery()
      ->where('id_owner', $this->authProvider()->getUserId())
      ->with('PANELS')
      ->orderBy('is_default')
      ->get()
    ;

    $dashboardButtonsHtml = '<div class="list dense border-none">';
    foreach ($dashboards as $dashboard) {
      $dashboardButtonsHtml .= '
        <a
          class="
            btn btn-list-item
            ' . ($dashboard->slug == $this->router()->urlParamAsString('dashboardSlug') ? "btn-active" : "btn-transparent") . '
          "
          href="' . $this->env()->projectUrl . '/dashboards/~/' . $dashboard->slug . '"
        >
          <span class="text">' . $dashboard->title . '</span>
        </a>
      ';
    }
    $dashboardButtonsHtml .= '</div>';

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $dashboardButtonsHtml . '
      </div>
    ';
  }

}
