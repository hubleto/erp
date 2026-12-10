<?php

namespace Hubleto\App\Community\Automat\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\Erp\Core;

/**
 * Writes a value into a field (database column) of the saved record.
 *
 * Arguments:
 *   - column: name of the column, e.g. is_closed.
 *   - value: new value.
 */
class UpdateRecord extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    $column = $helper->stringArgument($arguments, 'column');
    if ($column == '') {
      $helper->log($this, 'warning', 'no field to update (automat "' . $helper->automatName($arguments) . '").');
      return;
    }

    $helper->updateRecord($arguments, [ $column => $arguments['value'] ?? null ]);
  }

}
