<?php

namespace Hubleto\App\Community\Worksheets;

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

    // boards of dashboards (Dashboards app)
    $this->getService(Initializers\Boards::class)->init($this);

    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\AppMenuManager::class);
    $appMenu->addItem($this, 'worksheets', $this->translate('Worksheets'), 'fas fa-user-clock');
    $appMenu->addItem($this, 'worksheets/activity-types', $this->translate('Activity types'), 'fas fa-table');

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Initializers\Automats::class)->init($this);
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   *
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->secondSidebarTitle() .'
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('worksheets/activity-types', 'fas fa-tag', 'Activity types') . '
      </div>
    ';
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\ActivityType::class)->upgradeSchema();
      $this->getModel(Models\Activity::class)->upgradeSchema();
    }
  }

}
