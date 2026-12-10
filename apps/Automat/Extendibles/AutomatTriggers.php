<?php

namespace Hubleto\App\Community\Automat\Extendibles;

use Hubleto\App\Community\Automat\Automats\Triggers\OnModelAfterUpdate;

/**
 * Triggers (events) which can start automats. Any app can provide its triggers in `Extendibles/AutomatTriggers.php`.
 * The Automat app registers their listeners when it is initialized and offers them in the automat form
 * (loaded by the `automats/api/get-triggers` API).
 *
 * Each trigger is an array:
 *   - trigger: name of the event, e.g. 'onWorksheetAdded'. The app fires it with
 *     `$this->eventManager()->fire('onWorksheetAdded', [ ... ])`.
 *   - listener: class handling the event (Automats/Triggers/*.php). It must implement
 *     \Hubleto\Framework\Interfaces\EventListenerInterface, have a public method with the name of the trigger
 *     and run automats with \Hubleto\App\Community\Automat\Services\AutomatRunner::run().
 *   - title, icon (Font Awesome), description: shown when selecting the trigger and in the help.
 *   - summary: text of the WHEN line in the plain-words summary of an automat, e.g. 'any user signs in'.
 *   - recordModelSelectable: if true, the user can limit the automat to a record model (only for generic triggers).
 *   - model: class of the "saved record" the trigger passes to conditions and actions (`updatedRecord`).
 *     Fields of this model are offered in "Field" arguments.
 *   - fields: fixed list of fields of the "saved record" ([ [ 'value' => 'email', 'label' => 'Email' ], ... ]).
 *     Use instead of `model` when the saved record is not a record of a model (e.g. profile of a signed-in user).
 *   - arguments: data passed to conditions and actions in addition to `updatedModel`, `updatedRecord`
 *     and `automat` ([ [ 'name' => 'signIn', 'description' => '...' ], ... ]).
 *   - noConditionsText: shown in the Conditions tab when the automat has no conditions.
 *
 * All texts must be translated.
 */
class AutomatTriggers extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'trigger' => OnModelAfterUpdate::TRIGGER,
        'listener' => OnModelAfterUpdate::class,
        'title' => $this->app->translate('A record is saved'),
        'icon' => 'fas fa-floppy-disk',
        'description' => $this->app->translate(
          'An existing record (deal, order, task, ...) is saved. Creating or deleting a record does not start automats. '
          . 'Select a record model to limit the automat to records of one model.'
        ),
        'summary' => $this->app->translate('an existing record is saved'),
        'recordModelSelectable' => true,
        'arguments' => [
          [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The saved record.') ],
        ],
        'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time a record of the selected record model (or of any model, if none is selected) is saved.'),
      ],
    ];
  }

}
