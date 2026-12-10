<?php

namespace Hubleto\App\Community\Automat\Services;

use Hubleto\Erp\Core;

/**
 * Helper methods shared by automat actions.
 *
 * Every action gets the arguments configured in the automat merged with arguments added by
 * the trigger (`updatedModel`, `updatedRecord`, `automat`, ...). See Services/AutomatRunner.php and
 * triggers in Automats/Triggers/*.php of the apps (registered in Extendibles/AutomatTriggers.php).
 *
 * Usage in an action:
 *   $helper = $this->getService(ActionHelper::class);
 *   $subject = $helper->stringArgument($arguments, 'subject', 'Default subject');
 */
class ActionHelper extends Core
{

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
   * Returns the ID of the user who triggered the automat (saved the record or signed in), or 0.
   */
  public function triggeringUserId(): int
  {
    return (int) $this->authProvider()->getUserId();
  }

  /**
   * Returns the user ID from the argument. If the argument is empty, returns the user who triggered the automat.
   */
  public function userArgument(array $arguments, string $name): int
  {
    $idUser = $this->intArgument($arguments, $name);
    return $idUser > 0 ? $idUser : $this->triggeringUserId();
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
   * Throws an exception (= the action fails) if the community app is not enabled.
   */
  public function requireApp(string $appShortName): void
  {
    if (!$this->appManager()->getCommunityApp($appShortName)) {
      throw new \Exception('the ' . $appShortName . ' app is not enabled.');
    }
  }

  /**
   * Writes a message to the log, prefixed with 'Automat <short name of the action class>: '.
   *
   * @param string $level debug, info, warning or error
   */
  public function log(object $action, string $level, string $message): void
  {
    $parts = explode('\\', get_class($action));
    $message = 'Automat ' . end($parts) . ': ' . $message;

    switch ($level) {
      case 'error': $this->logger()->error($message); break;
      case 'warning': $this->logger()->warning($message); break;
      case 'debug': $this->logger()->debug($message); break;
      default: $this->logger()->info($message); break;
    }
  }

}
