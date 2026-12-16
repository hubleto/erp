<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

/**
 * Returns records of a model which can be selected as a value of a lookup field (e.g. a customer for `id_customer`)
 * or of an automat argument of type 'lookup'. Used by the LookupInput component as its endpoint.
 * Unlike api/record/lookup, it returns plain (not encrypted) IDs, because they are stored in automat arguments.
 *
 * Request: automats/api/get-lookup-options?model=Hubleto\App\Community\Customers\Models\Customer&search=acme&selected=5
 * Response (format of api/record/lookup): [ { id: 5, _LOOKUP: 'ACME Inc.', _URL_DETAIL: 'customers/5', ... }, ... ]
 *
 * At most 50 records matching the search are returned. The record with ID `selected` is always included,
 * so that the current value can be shown. An unknown model returns an empty list.
 */
class GetLookupOptions extends \Hubleto\Erp\Controllers\ApiController
{

  public array $parameters = [
    'model' => ['type' => 'string', 'required' => true, 'description' => 'Class of the model, e.g. Hubleto\\App\\Community\\Deals\\Models\\Deal. Backslashes may be replaced by slashes.'],
    'search' => ['type' => 'string', 'description' => 'Text to search in the records.'],
    'selected' => ['type' => 'integer', 'description' => 'ID of the selected record.'],
  ];

  const MAX_OPTIONS = 50;

  public function response(): array
  {
    $modelClass = trim(str_replace('/', '\\', $this->router()->urlParamAsString('model')), '\\');
    $search = trim($this->router()->urlParamAsString('search'));
    $selected = $this->router()->urlParamAsInteger('selected');

    if (
      $modelClass == ''
      || !class_exists($modelClass)
      || !is_subclass_of($modelClass, \Hubleto\Framework\Model::class)
    ) {
      $this->logger()->warning('Automat: lookup options requested for unknown model "' . $modelClass . '".');
      return [];
    }

    /** @var \Hubleto\Framework\Model */
    $model = $this->getModel($modelClass);

    $rowsById = [];

    $rows = $model->record->prepareLookupQuery($search)->limit(self::MAX_OPTIONS)->get()->toArray();
    foreach ($rows as $row) {
      $rowsById[(int) $row['id']] = $row;
    }

    if ($selected > 0 && !isset($rowsById[$selected])) {
      $row = $model->record->prepareLookupQuery('')->where($model->table . '.id', $selected)->first()?->toArray();
      if (is_array($row)) {
        $rowsById = [ $selected => $row ] + $rowsById;
      }
    }

    $rows = array_values($rowsById);

    // prepareLookupData() encrypts IDs, automat arguments store plain IDs
    $data = array_values($model->record->prepareLookupData($rows));
    foreach ($data as $key => $item) {
      $data[$key]['id'] = (int) $rows[$key]['id'];
    }

    return $data;
  }

}
