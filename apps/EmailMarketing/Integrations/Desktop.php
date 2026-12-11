<?php

namespace Hubleto\App\Community\EmailMarketing\Integrations;

/**
 * Integration of the EmailMarketing app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'email-marketing/emails', $this->app->translate('Emails'), 'fas fa-users-viewfinder');
    $desktopIntegrations->addAppMenuItem($this->app, 'email-marketing/email-recipients', $this->app->translate('Recipients'), 'fas fa-paper-plane');
    $desktopIntegrations->addAppMenuItem($this->app, 'email-marketing/recipient-statuses', $this->app->translate('Recipient statuses'), 'fas fa-check-double');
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
