<?php

namespace Hubleto\App\Community\Deals\Integrations;

use Hubleto\App\Community\Deals\Services\Counter;

/**
 * Integration of the Deals app with the Desktop app: items of the app menu, the second sidebar, the badge number in the sidebar and alerts. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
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
      ['url' => 'deals', 'title' => $this->app->translate('Deals'), 'icon' => 'fas fa-people-arrows'],
      ['url' => 'deals/plan', 'title' => $this->app->translate('Plan'), 'icon' => 'fas fa-list-ol'],
      ['url' => 'calendar?show=deals', 'title' => $this->app->translate('Calendar'), 'icon' => 'fas fa-calendar-days'],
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
        ' . $this->app->secondSidebarButton('deals/plan', 'fas fa-list-ol', 'Plan') . '
        ' . $this->app->secondSidebarButton('calendar?show=deals', 'fas fa-calendar-days', 'Calendar') . '
        ' . $this->app->secondSidebarButton('deals/lost-reasons', 'fas fa-cog', 'Reasons for `Lost`') . '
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
    return $counter->openDealsWithoutFuturePlan();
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

    $openDealsWithoutFuturePlan = $counter->openDealsWithoutFuturePlan();

    return 
      ''
      . ($openDealsWithoutFuturePlan > 0 ? '
        <a href="' . $this->env()->projectUrl . '/deals?filters%5BfDealClosed%5D=1&filters%5BfDealWithPlan%5D=2">'
          . $openDealsWithoutFuturePlan . ' ' . $this->app->translate('open deals without future plan')
        . '</a><br/>
      ' : '')
    ;
  }

}
