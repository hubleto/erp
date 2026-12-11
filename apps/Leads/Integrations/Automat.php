<?php

namespace Hubleto\App\Community\Leads\Integrations;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Leads\Models\Lead;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Leads app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addExample($this->app, [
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
    ]);
    $automatIntegrations->addExample($this->app, [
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
    ]);
  }

}
