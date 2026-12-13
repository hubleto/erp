<?php

namespace Hubleto\App\Community\Automat\Services;

use Hubleto\App\Community\Automat\Models\Log;
use Hubleto\Erp\Core;

/**
 * Helper methods shared by automat actions.
 *
 * Every action gets the arguments configured in the automat merged with arguments added by
 * the trigger (`updatedModel`, `updatedRecord`, `automat`, ...). See Services/Runner.php and
 * triggers in Automats/Triggers/*.php of the apps (registered with Services\Integrations::addTrigger()).
 *
 * Usage in an action:
 *   $helper = $this->getService(ActionHelper::class);
 *   $subject = $helper->stringArgument($arguments, 'subject', 'Default subject');
 */
class ActionHelper extends Core
{

  /**
   * Arguments added by the trigger and the runner (`updatedModel`, `updatedRecord`, `automat`, ...)
   * of the automat whose actions are being executed. Set by Runner, used by log().
   */
  protected array $runContext = [];

  /**
   * Sets the context of the automat whose actions are being executed. Called by Runner.
   *
   * @param array $context Empty array when no automat is being executed.
   *
   * @return void
   */
  public function setRunContext(array $context): void
  {
    $this->runContext = $context;
  }

  /**
   * Returns a trimmed string argument, or $default if the argument is missing or empty.
   */
  public function stringArgument(array $arguments, string $name, string $default = ''): string
  {
    $value = $arguments[$name] ?? '';
    $value = is_scalar($value) ? trim((string) $value) : '';
    return $value == '' ? $default : $value;
  }

  /**
   * Returns an integer argument, or $default if the argument is missing or empty.
   */
  public function intArgument(array $arguments, string $name, int $default = 0): int
  {
    $value = $this->stringArgument($arguments, $name);
    return $value == '' ? $default : (int) $value;
  }

  /**
   * Returns the user ID from the argument. If the argument is empty, returns the user who triggered the automat.
   */
  public function userArgument(array $arguments, string $name): int
  {
    $idUser = $this->intArgument($arguments, $name);
    return $idUser > 0 ? $idUser : (int) $this->authProvider()->getUserId();
  }

  /**
   * Returns the date (Y-m-d) which is given number of days from today.
   * The number of days is read from the argument; $default is used if it is empty. Negative values are treated as 0.
   */
  public function dateFromNowArgument(array $arguments, string $name, int $default = 0): string
  {
    $days = max(0, $this->intArgument($arguments, $name, $default));
    return date('Y-m-d', strtotime('+' . $days . ' days'));
  }

  /**
   * Appends a link to the saved record to the text (e.g. a description of a created task).
   */
  public function appendRecordLink(string $text, array $arguments): string
  {
    $recordUrl = $this->updatedRecordUrl($arguments);
    if ($recordUrl == '') return $text;
    return trim($text . "\n\n" . $this->translate('Related record') . ': ' . $recordUrl);
  }

  /**
   * Returns the name of the automat which is executing the action.
   */
  public function automatName(array $arguments): string
  {
    return (string) ($arguments['automat']['name'] ?? '');
  }

  /**
   * Returns the class of the saved record's model (for the sign-in trigger: the User model).
   */
  public function updatedModelClass(array $arguments): string
  {
    return (string) ($arguments['updatedModel'] ?? '');
  }

  /**
   * Returns the saved record (for the sign-in trigger: the signed-in user).
   */
  public function updatedRecord(array $arguments): array
  {
    return is_array($arguments['updatedRecord'] ?? null) ? $arguments['updatedRecord'] : [];
  }

  /**
   * Returns the ID of the saved record, or 0.
   */
  public function updatedRecordId(array $arguments): int
  {
    return (int) ($this->updatedRecord($arguments)['id'] ?? 0);
  }

  /**
   * Returns the model of the saved record, or null if the model is unknown.
   */
  public function updatedModel(array $arguments): null|\Hubleto\Framework\Model
  {
    $modelClass = $this->updatedModelClass($arguments);
    if ($modelClass == '' || !class_exists($modelClass) || !is_subclass_of($modelClass, \Hubleto\Framework\Model::class)) {
      return null;
    }
    $model = $this->getModel($modelClass);
    return $model instanceof \Hubleto\Framework\Model ? $model : null;
  }

  /**
   * Writes values directly to the saved record in the database.
   * The query builder is used, so no events are fired and no other automats are started.
   * Throws an exception if the model of the saved record is unknown or the record has no ID.
   *
   * @return int Number of updated rows (0 also when the values were already set).
   */
  public function updateRecord(array $arguments, array $values): int
  {
    $model = $this->updatedModel($arguments);
    $recordId = $this->updatedRecordId($arguments);
    if (!$model) throw new \Exception('unknown model of the saved record: "' . $this->updatedModelClass($arguments) . '".');
    if ($recordId <= 0) throw new \Exception('the saved record has no ID.');
    if (count($values) == 0) return 0;

    return (int) $model->record->where('id', $recordId)->update($values);
  }

  /**
   * Returns the full URL of the saved record, or an empty string if the model has no detail URL.
   */
  public function updatedRecordUrl(array $arguments): string
  {
    $model = $this->updatedModel($arguments);
    if (!$model || $this->updatedRecordId($arguments) <= 0) return '';

    $recordUrl = $model->getRecordDetailUrl($this->updatedRecord($arguments));
    return $recordUrl == '' ? '' : $this->env()->projectUrl . '/' . $recordUrl;
  }

  /**
   * Formats the saved record (argument `updatedRecord`) as HTML for emails:
   *   - a button "Open record" linking to the record (detail URL of the model, see updatedRecordUrl()),
   *   - a table of fields of the record with titles of columns, values of lookups (`_LOOKUP[id_*]`) instead of IDs,
   *     labels of enum values, ✔ / ✘ for booleans and units of columns (e.g. €).
   * The ID, related records, internal values (`_LOOKUP`, `_ENUM`, `_LEVEL`, ...), passwords and empty values are left out.
   *
   * @return string Empty string if there is no saved record.
   */
  public function formatSavedRecordToHtml(array $arguments): string
  {
    $record = $this->updatedRecord($arguments);
    if (empty($record)) return '';

    $model = $this->updatedModel($arguments);
    $columns = $model ? $model->getColumns() : [];
    $keys = $model ? array_keys($columns) : array_keys($record);

    $rows = '';
    foreach ($keys as $key) {
      $key = (string) $key;
      if ($key == 'id' || str_starts_with($key, '_') || !array_key_exists($key, $record)) continue;

      $column = $columns[$key] ?? null;
      if ($column instanceof \Hubleto\Framework\Db\Column\PrimaryKey || $column instanceof \Hubleto\Framework\Db\Column\Password) continue;

      $valueHtml = $this->formatFieldValueToHtml($column, $key, $record);
      if ($valueHtml === null) continue;

      $rows .= '<tr style="border-bottom:1px solid #ddd;">'
        . '<td style="color:#666;vertical-align:top;">' . htmlspecialchars($column ? $column->getTitle() : $key) . '</td>'
        . '<td style="vertical-align:top;">' . $valueHtml . '</td>'
        . '</tr>';
    }

    $html = '';

    $recordUrl = $this->updatedRecordUrl($arguments);
    if ($recordUrl != '') {
      $html .= '<p style="margin:0 0 12px 0;"><a href="' . htmlspecialchars($recordUrl) . '" style="display:inline-block;padding:8px 16px;'
        . 'background:#2563eb;color:#ffffff;text-decoration:none;border-radius:4px;font-weight:bold;">'
        . htmlspecialchars($this->translate('Open record')) . '</a></p>';
    }

    if ($rows != '') {
      $html .= '<table cellpadding="6" style="border-collapse:collapse;font-size:13px;">' . $rows . '</table>';
    }

    return $html;
  }

  /**
   * Returns HTML of the value of a field (escaped), or null if the value is empty or it is a relation.
   * Without the column, only `id_*` fields are treated as lookups.
   */
  protected function formatFieldValueToHtml(mixed $column, string $key, array $record): null|string
  {
    $value = $record[$key];

    if ($column instanceof \Hubleto\Framework\Db\Column\Boolean) {
      return (bool) $value
        ? '<span style="color:#16a34a;">&#10004;</span>'
        : '<span style="color:#dc2626;">&#10008;</span>';
    }

    // related records are not shown
    if (is_array($value) && !($column instanceof \Hubleto\Framework\Db\Column\Json)) return null;

    if ($value === null || $value === '') return null;

    $isLookup = $column ? $column instanceof \Hubleto\Framework\Db\Column\Lookup : str_starts_with($key, 'id_');
    if ($isLookup) {
      if ((int) $value <= 0) return null;
      $lookup = trim((string) ($record['_LOOKUP[' . $key . ']'] ?? ''));
      return htmlspecialchars($lookup != '' ? $lookup : '#' . $value);
    }

    // label of an enum value, loaded with the record or from the column
    $enum = trim((string) ($record['_ENUM[' . $key . ']'] ?? ''));
    if ($enum == '' && $column && !is_array($value)) $enum = trim((string) ($column->getEnumValues()[$value] ?? ''));
    if ($enum != '') return htmlspecialchars($enum);

    if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $unit = $column ? trim($column->getUnit()) : '';

    return nl2br(htmlspecialchars((string) $value . ($unit != '' ? ' ' . $unit : '')));
  }

  /**
   * Writes a message to the log, prefixed with 'Automat <short name of the action class>: ',
   * and adds an entry to the log of automats (Models\Log), browsable in the Automat app.
   *
   * @param string $level debug, info, warning or error
   */
  public function log(object $action, string $level, string $message): void
  {
    $parts = explode('\\', get_class($action));
    $prefixedMessage = 'Automat ' . end($parts) . ': ' . $message;

    switch ($level) {
      case 'error': $this->logger()->error($prefixedMessage); break;
      case 'warning': $this->logger()->warning($prefixedMessage); break;
      case 'debug': $this->logger()->debug($prefixedMessage); break;
      default: $this->logger()->info($prefixedMessage); break;
    }

    $this->addLogEntry(get_class($action), $level, $message);
  }

  /**
   * Adds an entry to the log of automats (Models\Log). The automat, the record and the user
   * are taken from the context of the running automat (see setRunContext()).
   * Failures are only written to the application log, so they never stop the action.
   *
   * @param string $actionClass Class of the action writing the message.
   * @param string $level debug, info, warning or error (other values are stored as info)
   * @param string $message
   *
   * @return void
   */
  public function addLogEntry(string $actionClass, string $level, string $message): void
  {
    try {
      $idAutomat = (int) ($this->runContext['automat']['id'] ?? 0);
      $recordId = (int) ($this->updatedRecord($this->runContext)['id'] ?? 0);
      $idUser = (int) $this->authProvider()->getUserId();

      /** @var Log */
      $mLog = $this->getModel(Log::class);
      $mLog->record->recordCreate([
        'logged_on' => date('Y-m-d H:i:s'),
        'level' => isset(Log::ENUM_LEVELS[$level]) ? $level : Log::LEVEL_INFO,
        'id_automat' => $idAutomat > 0 ? $idAutomat : null,
        'action' => $actionClass,
        'message' => $message,
        'record_model' => $this->updatedModelClass($this->runContext),
        'record_id' => $recordId > 0 ? $recordId : null,
        'id_user' => $idUser > 0 ? $idUser : null,
      ]);
    } catch (\Throwable $e) {
      $this->logger()->error('Automat: adding an entry to the log of automats failed: ' . $e->getMessage());
    }
  }

}
