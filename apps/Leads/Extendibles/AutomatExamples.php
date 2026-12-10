<?php

namespace Hubleto\App\Community\Leads\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Leads\Models\Lead;

/**
 * Examples of automats for leads. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'name' => $this->app->translate('Close leads converted to customers'),
        'title' => $this->app->translate('Close a lead when it becomes a customer'),
        'description' => $this->app->translate(
          'When a lead is moved to the "Customer" step, it is automatically marked as closed and administrators are notified by email.'
        ),
        'trigger' => 'onModelAfterUpdate',
        'model' => Lead::class,
        'conditions' => [
          [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'lead-customer' ] ],
          [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
        ],
        'actions' => [
          [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
          [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A lead became a customer') ] ],
        ],
      ],
      [
        'name' => $this->app->translate('Notify about hot leads'),
        'title' => $this->app->translate('Notify administrators about a lead with a high score'),
        'description' => $this->app->translate(
          'Every time an open lead with a score of 80 or more is saved, administrators receive an email, so that '
          . 'nobody misses a promising lead.'
        ),
        'trigger' => 'onModelAfterUpdate',
        'model' => Lead::class,
        'conditions' => [
          [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'score', 'operator' => '>=', 'value' => '80' ] ],
          [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
        ],
        'actions' => [
          [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A hot lead was updated') ] ],
        ],
      ],
    ];
  }
}
