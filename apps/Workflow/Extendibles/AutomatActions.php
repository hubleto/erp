<?php

namespace Hubleto\App\Community\Workflow\Extendibles;

use Hubleto\App\Community\Workflow\Automats\Actions\SetWorkflow;

/**
 * Actions of the Workflow app for automats (Automat app).
 * See Extendibles/AutomatActions.php of the Automat app for the format.
 */
class AutomatActions extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'action' => SetWorkflow::class,
        'title' => $this->app->translate('Move record to a workflow step'),
        'icon' => 'fas fa-forward-step',
        'description' => $this->app->translate(
          'Moves the saved record to the step with the given tag. '
          . 'The step is looked up in the workflow the record already uses; if there is no such step, the action fails '
          . 'and the following actions are skipped.'
        ),
        'arguments' => [
          [
            'name' => 'tag',
            'title' => $this->app->translate('Step tag'),
            'placeholder' => $this->app->translate('e.g. order-paid'),
          ],
        ],
        'summary' => $this->app->translate('move record to workflow step "{tag}"'),
      ],
    ];
  }

}
