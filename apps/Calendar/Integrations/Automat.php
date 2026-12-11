<?php

namespace Hubleto\App\Community\Calendar\Integrations;

use Hubleto\App\Community\Calendar\Automats\Actions\AddCalendarEvent;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Projects\Models\Project;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Calendar app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Calendar app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addAction($this->app, [
      'action' => AddCalendarEvent::class,
      'title' => $this->app->translate('Add a calendar event'),
      'icon' => 'fas fa-calendar-plus',
      'description' => $this->app->translate(
        'Adds an all-day event to the calendar. The responsible user is the user who triggered the automat '
        . '(saved the record or signed in), unless you select another user. A link to the saved record is added to the description of the event.'
      ),
      'arguments' => [
        [
          'name' => 'subject',
          'title' => $this->app->translate('Subject'),
          'placeholder' => $this->app->translate('e.g. Call the customer'),
          'hint' => $this->app->translate('Optional. Default is "Follow up: <name of the automat>".'),
          'emptyText' => $this->app->translate('Follow up: <name of the automat>'),
        ],
        [
          'name' => 'description',
          'title' => $this->app->translate('Description'),
          'placeholder' => $this->app->translate('e.g. Ask about the offer.'),
        ],
        [
          'name' => 'daysFromNow',
          'title' => $this->app->translate('Days from now'),
          'placeholder' => '0',
          'hint' => $this->app->translate('Optional. Number of days from today to the day of the event. Default is 0 (today).'),
          'emptyText' => '0',
        ],
        [
          'name' => 'idResponsible',
          'title' => $this->app->translate('Responsible'),
          'type' => 'user',
          'hint' => $this->app->translate('Optional. Default is the user who triggered the automat.'),
          'emptyText' => $this->app->translate('the user who triggered the automat'),
        ],
      ],
      'summary' => $this->app->translate('add calendar event "{subject}" for {idResponsible}, in {daysFromNow} days'),
    ]);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Plan win-back calls for lost deals'),
      'title' => $this->app->translate('Add a win-back call to the calendar when a deal is lost'),
      'description' => $this->app->translate(
        'When a deal is moved to the "LOST" step, it is marked as closed and a calendar event "Win-back call" in 30 days '
        . 'is added for the user who moved the deal. Administrators are notified by email. '
        . 'Closing the deal makes sure the event is added only once.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Deal::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-lost' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [
          'action' => AddCalendarEvent::class,
          'arguments' => [
            'subject' => $this->app->translate('Win-back call'),
            'description' => $this->app->translate('Call the customer of the lost deal and ask whether their needs have changed.'),
            'daysFromNow' => '30',
            'idResponsible' => '',
          ],
        ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A deal was lost') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Schedule project reviews'),
      'title' => $this->app->translate('Schedule a review meeting when a project is delivered'),
      'description' => $this->app->translate(
        'When a project is moved to the "Delivered" step, it is marked as closed and a calendar event "Project review with the customer" '
        . 'in 7 days is added for the user who moved the project. Administrators are notified by email. '
        . 'Closing the project makes sure the event is added only once.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Project::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'project-delivered' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [
          'action' => AddCalendarEvent::class,
          'arguments' => [
            'subject' => $this->app->translate('Project review with the customer'),
            'description' => $this->app->translate('Review the delivered project with the customer and collect feedback.'),
            'daysFromNow' => '7',
            'idResponsible' => '',
          ],
        ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A project was delivered') ] ],
      ],
    ]);
  }

}
