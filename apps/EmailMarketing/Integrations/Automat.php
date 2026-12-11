<?php

namespace Hubleto\App\Community\EmailMarketing\Integrations;

use Hubleto\App\Community\EmailMarketing\Automats\Triggers\OnEmailMarketingNewsletterSent;
use Hubleto\App\Community\EmailMarketing\Models\Campaign;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the EmailMarketing app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addTrigger($this->app, [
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
    ]);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Notify about launched campaigns'),
      'title' => $this->app->translate('Notify administrators when a campaign is launched'),
      'description' => $this->app->translate(
        'Every time a campaign in the "Launched" step is saved (e.g. right after it was moved there), administrators receive an email with the details of the campaign.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Campaign::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'email-marketing-launched' ] ],
      ],
      'actions' => [
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A campaign was launched') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Close analysed campaigns'),
      'title' => $this->app->translate('Close a campaign when its analysis starts'),
      'description' => $this->app->translate(
        'When a campaign is moved to the "Analysis" step, it is marked as closed (no more emails are planned) '
        . 'and administrators are notified by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Campaign::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'email-marketing-analysis' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A campaign was closed') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Notify about sent newsletters'),
      'title' => $this->app->translate('Send an email to the administrator when a newsletter is sent'),
      'description' => $this->app->translate(
        'Every time somebody sends an email of a newsletter campaign with the "Send to" button, administrators receive '
        . 'an email with the campaign, the sent email (title, subject) and the number of scheduled emails.'
      ),
      'trigger' => OnEmailMarketingNewsletterSent::TRIGGER,
      'model' => Campaign::class,
      'conditions' => [],
      'actions' => [
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A newsletter was sent') ] ],
      ],
    ]);
  }

}
