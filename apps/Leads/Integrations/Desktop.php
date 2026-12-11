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
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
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
      ['url' => 'leads', 'title' => $this->app->translate('Leads'), 'icon' => 'fas fa-people-arrows'],
      ['url' => 'leads/plan', 'title' => $this->app->translate('Plan'), 'icon' => 'fas fa-list-ol'],
      ['url' => 'calendar?show=leads', 'title' => $this->app->translate('Calendar'), 'icon' => 'fas fa-calendar-days'],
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
