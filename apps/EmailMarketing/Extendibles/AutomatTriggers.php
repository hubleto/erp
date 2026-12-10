<?php

namespace Hubleto\App\Community\EmailMarketing\Extendibles;

use Hubleto\App\Community\EmailMarketing\Automats\Triggers\OnEmailMarketingNewsletterSent;
use Hubleto\App\Community\EmailMarketing\Models\Campaign;

/**
 * Triggers of automats provided by the EmailMarketing app. Used only when the Automat app is enabled.
 * See Extendibles/AutomatTriggers.php of the Automat app for the format.
 */
class AutomatTriggers extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'trigger' => OnEmailMarketingNewsletterSent::TRIGGER,
        'listener' => OnEmailMarketingNewsletterSent::class,
        'title' => $this->app->translate('A newsletter is sent'),
        'icon' => 'fas fa-paper-plane',
        'description' => $this->app->translate(
          'An email of a newsletter campaign is sent manually with the "Send to" button in the campaign. '
          . 'The saved record is the campaign. Conditions and actions also get the sent email (title, subject, ...) '
          . 'and the number of scheduled emails.'
        ),
        'summary' => $this->app->translate('an email of a newsletter campaign is sent manually'),
        'model' => Campaign::class,
        'arguments' => [
          [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The campaign.') ],
          [ 'name' => 'email', 'description' => $this->app->translate('The sent email: id, title, mail_subject, id_sender_account, utm_source, utm_campaign.') ],
          [ 'name' => 'newsletter', 'description' => $this->app->translate('scheduledEmails (number of emails scheduled to be sent), sentBy (ID of the user who sent them), datetime.') ],
        ],
        'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time an email of any newsletter campaign is sent.'),
      ],
    ];
  }

}
