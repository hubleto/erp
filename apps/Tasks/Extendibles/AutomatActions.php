<?php

namespace Hubleto\App\Community\Tasks\Extendibles;

use Hubleto\App\Community\Tasks\Automats\Actions\CreateTask;

/**
 * Actions of the Tasks app for automats (Automat app).
 * See Extendibles/AutomatActions.php of the Automat app for the format.
 */
class AutomatActions extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    $triggeringUser = $this->app->translate('the user who triggered the automat');

    return [
      [
        'action' => CreateTask::class,
        'title' => $this->app->translate('Create a task'),
        'icon' => 'fas fa-list-check',
        'description' => $this->app->translate(
          'Creates a task in the Tasks app. Developer and tester are the user who triggered the automat '
          . '(saved the record or signed in), unless you select other users. A link to the saved record is added to the description of the task.'
        ),
        'arguments' => [
          [
            'name' => 'title',
            'title' => $this->app->translate('Title'),
            'placeholder' => $this->app->translate('e.g. Prepare the contract'),
            'hint' => $this->app->translate('Optional. Default is "Follow up: <name of the automat>".'),
            'emptyText' => $this->app->translate('Follow up: <name of the automat>'),
          ],
          [
            'name' => 'description',
            'title' => $this->app->translate('Description'),
            'placeholder' => $this->app->translate('e.g. Send the contract to the customer.'),
          ],
          [
            'name' => 'deadlineInDays',
            'title' => $this->app->translate('Deadline in days'),
            'placeholder' => '7',
            'hint' => $this->app->translate('Optional. Number of days from today. Default is 7.'),
            'emptyText' => '7',
          ],
          [
            'name' => 'idDeveloper',
            'title' => $this->app->translate('Developer'),
            'type' => 'user',
            'hint' => $this->app->translate('Optional. Default is the user who triggered the automat.'),
            'emptyText' => $triggeringUser,
          ],
          [
            'name' => 'idTester',
            'title' => $this->app->translate('Tester'),
            'type' => 'user',
            'hint' => $this->app->translate('Optional. Default is the user who triggered the automat.'),
            'emptyText' => $triggeringUser,
          ],
        ],
        'summary' => $this->app->translate('create a task "{title}" for {idDeveloper}, tested by {idTester}, deadline in {deadlineInDays} days'),
      ],
    ];
  }

}
