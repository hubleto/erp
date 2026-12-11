<?php

namespace Hubleto\App\Community\EmailMarketing\Initializers;

use Hubleto\App\Community\EmailMarketing\Controllers;

/**
 * Routes of the EmailMarketing app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^email-marketing\/api\/save-recipients-from-contacts\/?$/' => Controllers\Api\SaveRecipientsFromContacts::class,
      '/^email-marketing\/api\/close-email-in-campaign\/?$/' => Controllers\Api\CloseEmailInCampaign::class,
      '/^email-marketing\/api\/launch-email-in-campaign\/?$/' => Controllers\Api\LaunchEmailInCampaign::class,
      '/^email-marketing\/api\/get-email-preview-info\/?$/' => Controllers\Api\GetEmailPreviewInfo::class,
      '/^email-marketing\/api\/get-email-test-info\/?$/' => Controllers\Api\GetEmailTestInfo::class,
      '/^email-marketing\/api\/get-email-launch-info\/?$/' => Controllers\Api\GetEmailLaunchInfo::class,
      '/^email-marketing\/api\/remove-recipient-from-email\/?$/' => Controllers\Api\RemoveRecipientFromEmail::class,
      '/^email-marketing\/api\/import-recipients\/?$/' => Controllers\Api\ImportRecipients::class,
      '/^email-marketing\/api\/remove-all-recipients\/?$/' => Controllers\Api\RemoveAllRecipients::class,
      '/^email-marketing\/api\/send-test-email\/?$/' => Controllers\Api\SendTestEmail::class,
      '/^email-marketing\/api\/launch\/?$/' => Controllers\Api\Launch::class,

      '/^email-marketing\/?$/' => Controllers\Home::class,
      '/^email-marketing\/analytics\/?$/' => Controllers\Analytics::class,

      '/^email-marketing\/campaigns(\/(?<recordId>\d+))?\/?$/' => Controllers\Campaigns::class,
      '/^email-marketing\/campaigns\/add?\/?$/' => ['controller' => Controllers\Campaigns::class, 'vars' => [ 'recordId' => -1 ]],

      '/^email-marketing\/campaigns\/schedules(\/(?<recordId>\d+))?\/?$/' => Controllers\CampaignsSchedules::class,
      '/^email-marketing\/campaigns\/schedules\/add?\/?$/' => ['controller' => Controllers\CampaignsSchedules::class, 'vars' => [ 'recordId' => -1 ]],

      '/^email-marketing\/campaigns\/schedules\/recipients(\/(?<recordId>\d+))?\/?$/' => Controllers\CampaignsSchedulesRecipients::class,
      '/^email-marketing\/campaigns\/schedules\/recipients\/add?\/?$/' => ['controller' => Controllers\CampaignsSchedulesRecipients::class, 'vars' => [ 'recordId' => -1 ]],

      '/^email-marketing\/emails(\/(?<recordId>\d+))?\/?$/' => Controllers\Emails::class,
      '/^email-marketing\/emails\/add?\/?$/' => ['controller' => Controllers\Emails::class, 'vars' => [ 'recordId' => -1 ]],

      '/^email-marketing\/emails\/clicks(\/(?<recordId>\d+))?\/?$/' => Controllers\EmailClicks::class,
      '/^email-marketing\/emails\/sent\/?$/' => Controllers\SentEmails::class,

      '/^email-marketing\/recipients(\/(?<recordId>\d+))?\/?$/' => Controllers\Recipients::class,
      '/^email-marketing\/recipients\/add?\/?$/' => ['controller' => Controllers\Recipients::class, 'vars' => [ 'recordId' => -1 ]],
      '/^email-marketing\/recipients\/statuses(\/(?<recordId>\d+))?\/?$/' => Controllers\RecipientStatuses::class,
      '/^email-marketing\/recipients\/statuses\/add?\/?$/' => ['controller' => Controllers\RecipientStatuses::class, 'vars' => [ 'recordId' => -1 ]],

      '/^email-marketing\/tags\/?$/' => Controllers\Tags::class,
      '/^email-marketing\/tags\/add\/?$/' => Controllers\Tags::class, 'vars' => [ 'recordId' => -1 ],

      '/^email-marketing\/click-tracker\/?$/' => Controllers\ClickTracker::class,
      '/^email-marketing\/email-preview\/?$/' => Controllers\EmailPreview::class,
      '/^email-marketing\/unsubscribe\/?$/' => Controllers\Unsubscribe::class,
    ]);
  }

}
