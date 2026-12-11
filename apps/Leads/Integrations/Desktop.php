<?php

namespace Hubleto\App\Community\Leads\Integrations;

use Hubleto\App\Community\Leads\Services\Counter;

/**
 * Integration of the Leads app with the Desktop app: items of the app menu, the second sidebar, the badge number in the sidebar and alerts. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'leads', $this->app->translate('Leads'), 'fas fa-people-arrows');
    $desktopIntegrations->addAppMenuItem($this->app, 'leads/plan', $this->app->translate('Plan'), 'fas fa-list-ol');
    $desktopIntegrations->addAppMenuItem($this->app, 'calendar?show=leads', $this->app->translate('Calendar'), 'fas fa-calendar-days');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('leads/plan', 'fas fa-list-ol', 'Plan') . '
        ' . $this->app->secondSidebarButton('calendar?show=leads', 'fas fa-calendar-days', 'Calendar') . '
        ' . $this->app->secondSidebarButton('leads/tags', 'fas fa-tag', 'Tags') . '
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
    return $counter->openLeadsWithoutFuturePlan();
  }

  /**
   * Renders alerts of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderAlerts(): string
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);
    $openLeadsWithoutFuturePlan = $counter->openLeadsWithoutFuturePlan();

    return 
      ''
      . ($openLeadsWithoutFuturePlan > 0 ? '
        <a href="' . $this->env()->projectUrl . '/leads?filters%5BfLeadClosed%5D=1&filters%5BfLeadWithPlan%5D=2">'
          . $openLeadsWithoutFuturePlan . ' ' . $this->app->translate('open leads without future plan')
        . '</a><br/>
      ' : '')
    ;
  }

}
