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
    $this->getService(Routes::class)->init($this);

    // app menu and second sidebar (Desktop app)
    $this->getService(Integrations\Desktop::class)->init($this);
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
