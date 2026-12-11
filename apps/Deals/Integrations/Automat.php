<?php

namespace Hubleto\App\Community\Deals\Integrations;

use Hubleto\App\Community\Automat\Automats\Actions\LogMessage;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Workflow\Automats\Actions\SetWorkflow;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Deals\Models\Deal;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Deals app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Close won deals'),
      'title' => $this->app->translate('Close a deal when it is won'),
      'description' => $this->app->translate(
        'When a deal is moved to the "WON" step, it is automatically marked as closed and administrators are notified by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Deal::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-won' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A deal was won') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Close lost deals'),
      'title' => $this->app->translate('Close a deal when it is lost'),
      'description' => $this->app->translate(
        'When a deal is moved to the "LOST" step, it is automatically marked as closed and administrators are notified by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Deal::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-lost' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A deal was lost') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Move closed deals to LOST'),
      'title' => $this->app->translate('Move a deal closed without a result to the "LOST" step'),
      'description' => $this->app->translate(
        'When somebody closes a deal which is neither won nor lost, the deal is moved to the "LOST" step '
        . 'and administrators are notified by email. Shows how several conditions are combined: all three must be met.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Deal::class,
      'conditions' => [
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '=', 'value' => '1' ] ],
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIsNot' => 'deal-won' ] ],
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIsNot' => 'deal-lost' ] ],
      ],
      'actions' => [
        [ 'action' => SetWorkflow::class, 'arguments' => [ 'tag' => 'deal-lost' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A closed deal was moved to LOST') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Log big deals'),
      'title' => $this->app->translate('Log every update of a big deal in the contracting step'),
      'description' => $this->app->translate(
        'Combines two conditions (both must be met). It does not change any record, it only writes to the log '
        . 'and notifies administrators by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Deal::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-contracting' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'price_excl_vat', 'operator' => '>=', 'value' => '10000' ] ],
      ],
      'actions' => [
        [ 'action' => LogMessage::class, 'arguments' => [ 'message' => 'Big deal in contracting was updated.' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A big deal in contracting was updated') ] ],
      ],
    ]);
  }

}
