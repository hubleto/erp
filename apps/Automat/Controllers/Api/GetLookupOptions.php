<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

/**
 * Returns records of a model which can be selected as a value of a lookup field (e.g. a customer for `id_customer`).
 * Unlike api/record/lookup, it returns plain (not encrypted) IDs, because they are stored in automat arguments.
 *
 * Request: automats/api/get-lookup-options?model=Hubleto\App\Community\Customers\Models\Customer&search=acme&selected=5
 * Response: { status: 'success', options: [ { id: 5, label: 'ACME Inc.' }, ... ] }
 *
 * At most 50 records matching the search are returned. The record with ID `selected` is always included,
 * so that the current value can be shown.
 */
class GetLookupOptions extends \Hubleto\Erp\Controllers\ApiController
{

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
      return [ 'status' => 'error', 'message' => $this->translate('Unknown record model.'), 'options' => [] ];
    }

    /** @var \Hubleto\Framework\Model */
    $model = $this->getModel($modelClass);

    $options = [];

    $rows = $model->record->prepareLookupQuery($search)->limit(self::MAX_OPTIONS)->get()->toArray();
    foreach ($rows as $row) {
      $options[(int) $row['id']] = [ 'id' => (int) $row['id'], 'label' => $model->getLookupValue($row) ];
    }

    if ($selected > 0 && !isset($options[$selected])) {
      $row = $model->record->prepareLookupQuery('')->where($model->table . '.id', $selected)->first()?->toArray();
      if (is_array($row)) {
        $options = [ $selected => [ 'id' => $selected, 'label' => $model->getLookupValue($row) ] ] + $options;
      }
    }

    return [ 'status' => 'success', 'options' => array_values($options) ];
  }

}
