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
 *   - value: new value. Empty value clears the field (NULL for non-text fields).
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

    $value = $arguments['value'] ?? null;

    // Empty value clears the field. Only text fields can store an empty string, other fields
    // (numbers, dates, yes/no, lookups, ...) are set to NULL.
    $columns = $helper->updatedModel($arguments)?->getColumns() ?? [];
    $columnType = isset($columns[$column]) ? $columns[$column]->getType() : '';
    if ($value === '' && !in_array($columnType, ['varchar', 'text', 'color', 'json', ''])) {
      $value = null;
    }

    $helper->updateRecord($arguments, [ $column => $value ]);
  }

}
