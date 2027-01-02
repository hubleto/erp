<?php declare(strict_types=1);

namespace Hubleto\Erp\Api;

use Exception;

class TableImportCsv extends \Hubleto\Erp\Controllers\ApiController
{

  public bool $permittedForAllUsers = true;

  public function renderJson(): array
  {
    try {
      $modelName = $this->router()->urlParamAsString('model');
      $csvData = $this->router()->urlParamAsString('csvData');
      $defaultCsvImportValues = $this->router()->urlParamAsArray('defaultCsvImportValues');
      $testImport = $this->router()->urlParamAsBool('testImport');

      if (str_starts_with($csvData, 'data:text/csv;base64,')) {
        $csvData = base64_decode(str_replace('data:text/csv;base64,', '', $csvData));
      }

      // sanitize $csvData for UTF-16 BOM
      $csvData = trim($csvData, "\xEF\xBB\xBF");

      $model = $this->getModel($modelName);
      $model->throwIfModelAppNotPermitted();

      $foundRecords = [];
      $columnsMap = [];
      $failedImports = [];
      $rowNr = 0;
      $importedRecords = 0;
      $separator = ",";

      foreach (explode("\n", $csvData) as $csvLine) {
        if (empty(trim($csvLine))) continue;

        if ($rowNr == 0) {
          $columnsMap = str_getcsv(trim($csvLine));
          if (!is_array($columnsMap) || (is_array($columnsMap) && count($columnsMap) == 1)) {
            $separator = ";";
            $columnsMap = str_getcsv(trim($csvLine), $separator);
          }
        } else {
          $row = str_getcsv(trim($csvLine), $separator);

          // map the record columns by column titles in CSV file
          $recordRaw = [];
          foreach ($row as $colNr => $colValue) {
            $recordRaw[$columnsMap[$colNr]] = $colValue;
          }

          // map the record columns by column titles of the model
          $csvToModelColumnTitles = array_flip(array_map(
            function($col) { return $col->getTitle(); },
            $model->getColumns()
          ));

          $recordModel = $defaultCsvImportValues;
          foreach ($recordRaw as $colTitle => $colValue) {
            $recordModel[$csvToModelColumnTitles[$colTitle] ?? $colTitle] = $colValue;
          }

          if ($testImport) {
            $foundRecords[] = $recordModel;
          } else {
            try {
              if (!$model->getPermissions($recordModel)[0]) {
                throw new \Hubleto\Framework\Exceptions\NotEnoughPermissionsException($this->translate('Cannot save. Not enough permissions.', [], 'hubleto-erp-loader:RecordManager'));
              }
              $model->record->recordCreate($recordModel);
              $importedRecords++;
            } catch (\Throwable $e) {
              $failedImports[] = $e->getMessage();
            }
          }
        }
        $rowNr++;
      }

      $result = [
        "status" => "success",
        "failedImports" => $failedImports,
      ];

      if ($testImport) {
        $result['foundRecords'] = $foundRecords;
      } else {
        $result['importedRecords'] = $importedRecords;
      }

      return $result;
    } catch (\Throwable $e) {
      return ["status" => "error", "message" => $e->getMessage()];
    }
  }
}
