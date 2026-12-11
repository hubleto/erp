<?php

namespace Hubleto\App\Community\Dashboards;

class Loader extends \Hubleto\Erp\App
{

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
    $this->getService(Initializers\Routes::class)->init($this);

    // app menu (Desktop app)
    $this->getService(Initializers\Desktop::class)->init($this);
  }

  /**
   * [Description for installApp]
   *
   * @param int $round
   * 
   * @return void
   * 
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Dashboard::class)->upgradeSchema();
      $this->getModel(Models\Panel::class)->upgradeSchema();
    }
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   * 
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
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $dashboardButtonsHtml . '
      </div>
    ';
  }

  public function getWelcomeScreenMessages(): array
  {
    $messages = [];

    /** @var Models\Dashboard */
    $mDashboard = $this->getModel(Models\Dashboard::class);

    $defaultDashboard = $mDashboard->getDefaultDashboard();

    if (!$defaultDashboard) {
      $messages[] = [
        'class' => 'warning',
        'icon' => 'fas fa-table',
        'title' => $this->translate('No dashboard configured'),
        'content' => $this->translate('You do not have default dashboard configured.'),
        'button' => '
          <a class="btn btn-primary" href="dashboards">
            <span class="text">' . $this->translate('Configure your default dashboard') . '</span>
          </a>
        ',
      ];
    }

    return $messages;
  }

}
