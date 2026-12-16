<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

/**
 * Returns fields (columns) of a record model, which can be used in conditions and actions.
 *
 * Request: automats/api/get-model-fields?model=Hubleto\App\Community\Deals\Models\Deal
 * Response: { status: 'success', fields: [ { value: 'is_closed', label: 'Closed', type: 'boolean', relation: false, enumValues: null, lookupModel: '' }, ... ] }
 *
 * Fields of related records (UPPERCASE relation name + dot, e.g. CUSTOMER.name) are included
 * with `relation: true`. They can be used in conditions, but not in "Set a field" actions.
 */
class GetModelFields extends \Hubleto\Erp\Controllers\ApiController
{

  public array $parameters = [
    'model' => ['type' => 'string', 'required' => true, 'description' => 'Class of the model, e.g. Hubleto\\App\\Community\\Deals\\Models\\Deal. Backslashes may be replaced by slashes.'],
  ];

  public function response(): array
  {
    $modelClass = trim(str_replace('/', '\\', $this->router()->urlParamAsString('model')), '\\');

    if (
      $modelClass == ''
      || !class_exists($modelClass)
      || !is_subclass_of($modelClass, \Hubleto\Framework\Model::class)
    ) {
      return [ 'status' => 'error', 'message' => $this->translate('Unknown record model.'), 'fields' => [] ];
    }

    $model = $this->getModel($modelClass);

    $fields = $this->describeFields($model, '', '');

    foreach ($model->relations as $relationName => $relation) {
      $relatedModelClass = (string) ($relation[1] ?? '');
      if ($relatedModelClass == '' || !class_exists($relatedModelClass)) continue;

      try {
        $relatedModel = $this->getModel($relatedModelClass);
        $fields = array_merge(
          $fields,
          $this->describeFields($relatedModel, $relationName . '.', $relationName . ' > ')
        );
      } catch (\Throwable $e) {
        // related model cannot be loaded, skip it
      }
    }

    return [ 'status' => 'success', 'fields' => $fields ];
  }

  /**
   * @return array<int, array{value: string, label: string, type: string, relation: bool, enumValues: array|null, lookupModel: string}>
   */
  protected function describeFields(\Hubleto\Framework\Model $model, string $valuePrefix, string $labelPrefix): array
  {
    $fields = [];

    foreach ($model->getColumns() as $columnName => $column) {
      $type = $column->getType();
      if (in_array($type, ['password', 'virtual'])) continue;

      $title = $column->getTitle();
      $enumValues = $column->getEnumValues();
      $fields[] = [
        'value' => $valuePrefix . $columnName,
        'label' => $labelPrefix . ($title == '' ? $columnName : $title) . ' (' . $columnName . ')',
        'type' => $type,
        'relation' => $valuePrefix != '',
        // [ value => label ], or null if the field has no enum values. Used to offer the values in a select.
        'enumValues' => count($enumValues) > 0 ? $enumValues : null,
        // Model of the records the field refers to (lookup fields only).
        'lookupModel' => $type == 'lookup' ? $column->getLookupModel() : '',
      ];
    }

    return $fields;
  }

}
