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

    // listener of the trigger of automats (Automat app)
    $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class)->addTriggerListener(Automats\Triggers\OnEmailMarketingNewsletterSent::TRIGGER, Automats\Triggers\OnEmailMarketingNewsletterSent::class);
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
