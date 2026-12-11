<?php

namespace Hubleto\App\Community\Worksheets\Integrations;

use Hubleto\App\Community\Worksheets\Automats\Triggers\OnWorksheetAdded;
use Hubleto\App\Community\Worksheets\Models\Activity;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Worksheets app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Worksheets app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addTrigger($this->app, [
      'trigger' => OnWorksheetAdded::TRIGGER,
      'listener' => OnWorksheetAdded::class,
      'title' => $this->app->translate('A worksheet record is added'),
      'icon' => 'fas fa-business-time',
      'description' => $this->app->translate(
        'A user adds a record (worked hours) to the worksheet. '
        . 'The saved record is the added activity, including the worker, task and type.'
      ),
      'summary' => $this->app->translate('a record is added to the worksheet'),
      'model' => Activity::class,
      'arguments' => [
        [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The added activity (worker, task, type, day, worked hours, ...).') ],
      ],
      'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time any user adds a record to the worksheet.'),
    ]);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Notify about worksheet records'),
      'title' => $this->app->translate('Send an email to the administrator when a worksheet record is added'),
      'description' => $this->app->translate(
        'Every time a user adds a record to the worksheet, administrators receive an email with the details '
        . 'of the record (worker, task, type, day, worked hours, description). '
        . 'Add a condition (e.g. field "worked_hours" is greater than 8) to be notified only about unusual records.'
      ),
      'trigger' => OnWorksheetAdded::TRIGGER,
      'model' => Activity::class,
      'conditions' => [],
      'actions' => [
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A worksheet record was added') ] ],
      ],
    ]);
  }

}
