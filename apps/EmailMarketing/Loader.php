<?php

namespace Hubleto\App\Community\EmailMarketing;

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

    // workflows (Workflow app)
    $this->getService(Initializers\Workflows::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Initializers\Automats::class)->init($this);

    // app menu (Desktop app)
    $this->getService(Initializers\Desktop::class)->init($this);

    // mail template variables (Mail app)
    $this->getService(Initializers\Mail::class)->init($this);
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
      $this->getModel(Models\Campaign::class)->upgradeSchema();
      $this->getModel(Models\Email::class)->upgradeSchema();
      $this->getModel(Models\Recipient::class)->upgradeSchema();
      $this->getModel(Models\EmailClick::class)->upgradeSchema();
      $this->getModel(Models\RecipientStatus::class)->upgradeSchema();
      $this->getModel(Models\CampaignSchedule::class)->upgradeSchema();
      $this->getModel(Models\CampaignScheduleRecipient::class)->upgradeSchema();
      $this->getModel(Models\CampaignTag::class)->upgradeSchema();
      $this->getModel(Models\Tag::class)->upgradeSchema();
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
    return '
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('email-marketing/campaigns', 'fas fa-users-viewfinder', 'Campaigns') . '
        ' . $this->secondSidebarButton('email-marketing/analytics', 'fas fa-chart-line', 'Analytics') . '
        ' . $this->secondSidebarButton('email-marketing/emails', 'fas fa-envelope', 'Emails') . '
        ' . $this->secondSidebarButton('email-marketing/emails/sent', 'fas fa-arrow-right-from-bracket', 'Sent') . '
        ' . $this->secondSidebarButton('email-marketing/emails/clicks', 'fas fa-hand-pointer', 'Clicks') . '
        ' . $this->secondSidebarButton('email-marketing/recipients', 'fas fa-paper-plane', 'Recipients') . '
        ' . $this->secondSidebarButton('email-marketing/recipients/statuses', 'fas fa-check-double', 'Recipient statuses') . '
        ' . $this->secondSidebarButton('email-marketing/tags', 'fas fa-tag', 'Tags') . '
      </div>
    ';
  }

}
