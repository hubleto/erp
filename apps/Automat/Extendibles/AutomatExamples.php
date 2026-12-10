<?php

namespace Hubleto\App\Community\Automat\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\LogMessage;
use Hubleto\App\Community\Automat\Automats\Triggers\OnModelAfterUpdate;

/**
 * Examples of automats shown in the "Examples" tab of the automat form.
 *
 * Any app can provide its own examples by creating `Extendibles/AutomatExamples.php`
 * with the same structure. They are loaded by `automats/api/get-examples`.
 *
 * Each example: name, title, description, trigger (see Extendibles/AutomatTriggers.php),
 * model (record model class, '' = any),
 * conditions ([ ['evaluator' => class, 'arguments' => [...]], ... ]),
 * actions ([ ['action' => class, 'arguments' => [...]], ... ]).
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'name' => $this->app->translate('Log saved records'),
        'title' => $this->app->translate('Write a message to the log when any record is saved'),
        'description' => $this->app->translate(
          'Every time an existing record of any model is saved, a message is written to the application log. '
          . 'Use it to check that automats run, then select a record model and replace the action with a real one.'
        ),
        'trigger' => OnModelAfterUpdate::TRIGGER,
        'model' => '',
        'conditions' => [],
        'actions' => [
          [ 'action' => LogMessage::class, 'arguments' => [ 'message' => $this->app->translate('A record was saved.') ] ],
        ],
      ],
    ];
  }
}
