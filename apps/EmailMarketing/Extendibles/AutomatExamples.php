<?php

namespace Hubleto\App\Community\EmailMarketing\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\EmailMarketing\Models\Campaign;

/**
 * Examples of automats for email marketing campaigns. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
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
      ],
      [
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
      ],
    ];
  }
}
