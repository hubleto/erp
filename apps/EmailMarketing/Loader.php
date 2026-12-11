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
    $this->getService(Routes::class)->init($this);

    // workflows (Workflow app)
    $this->getService(Integrations\Workflow::class)->init($this);

    // settings (Settings app)
    $this->getService(Integrations\Settings::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Integrations\Automat::class)->init($this);

    // app menu and second sidebar (Desktop app)
    $this->getService(Integrations\Desktop::class)->init($this);

    // mail template variables (Mail app)
    $this->getService(Integrations\Mail::class)->init($this);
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
}
