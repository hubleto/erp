<?php

namespace Hubleto\App\Community\HrPerformance\Integrations;

/**
 * Integration of the HrPerformance app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The HrPerformance app.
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
      ['url' => 'hr-performance', 'title' => $this->app->translate('Performance & development'), 'icon' => 'fas fa-chart-line'],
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
        ' . $this->app->secondSidebarButton('hr-performance/goals', 'fas fa-bullseye', 'Goals') . '
        ' . $this->app->secondSidebarButton('hr-performance/reviews', 'fas fa-star-half-stroke', 'Reviews') . '
        ' . $this->app->secondSidebarButton('hr-performance/courses', 'fas fa-book-open', 'Courses') . '
        ' . $this->app->secondSidebarButton('hr-performance/learnings', 'fas fa-graduation-cap', 'Learning assignments') . '
      </div>
    ';
  }

  // Uncomment following to show the badge number of the app in the sidebar.
  // public function getSidebarBadgeNumber(): int
  // {
  //   $counter = $this->getService(\Hubleto\App\Community\HrPerformance\Services\Counter::class);
  //   return $counter->overdueDevelopmentItems();
  // }

}
