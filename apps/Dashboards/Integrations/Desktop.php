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
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Dashboards app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'dashboards', $this->app->translate('Dashboards'), 'fas fa-table');
    $desktopIntegrations->addAppMenuItem($this->app, 'dashboards/manage', $this->app->translate('Manage'), 'fas fa-list');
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
