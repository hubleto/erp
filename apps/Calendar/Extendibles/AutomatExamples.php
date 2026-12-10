<?php

namespace Hubleto\App\Community\Calendar\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Calendar\Automats\Actions\AddCalendarEvent;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Projects\Models\Project;

/**
 * Examples of automats adding calendar events. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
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
      ],
      [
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
      ],
    ];
  }
}
