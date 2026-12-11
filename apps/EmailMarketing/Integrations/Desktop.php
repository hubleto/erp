<?php

namespace Hubleto\App\Community\EmailMarketing\Integrations;

/**
 * Integration of the EmailMarketing app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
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
      ['url' => 'email-marketing/emails', 'title' => $this->app->translate('Emails'), 'icon' => 'fas fa-users-viewfinder'],
      ['url' => 'email-marketing/email-recipients', 'title' => $this->app->translate('Recipients'), 'icon' => 'fas fa-paper-plane'],
      ['url' => 'email-marketing/recipient-statuses', 'title' => $this->app->translate('Recipient statuses'), 'icon' => 'fas fa-check-double'],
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
        ' . $this->app->secondSidebarButton('email-marketing/campaigns', 'fas fa-users-viewfinder', 'Campaigns') . '
        ' . $this->app->secondSidebarButton('email-marketing/analytics', 'fas fa-chart-line', 'Analytics') . '
        ' . $this->app->secondSidebarButton('email-marketing/emails', 'fas fa-envelope', 'Emails') . '
        ' . $this->app->secondSidebarButton('email-marketing/emails/sent', 'fas fa-arrow-right-from-bracket', 'Sent') . '
        ' . $this->app->secondSidebarButton('email-marketing/emails/clicks', 'fas fa-hand-pointer', 'Clicks') . '
        ' . $this->app->secondSidebarButton('email-marketing/recipients', 'fas fa-paper-plane', 'Recipients') . '
        ' . $this->app->secondSidebarButton('email-marketing/recipients/statuses', 'fas fa-check-double', 'Recipient statuses') . '
        ' . $this->app->secondSidebarButton('email-marketing/tags', 'fas fa-tag', 'Tags') . '
      </div>
    ';
  }

}
