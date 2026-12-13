<?php

namespace Hubleto\App\Community\Logs\Services;

use Hubleto\App\Community\Logs\Models\RecordLog;

/**
 * Logs created, updated and deleted records into logs_records.
 */
class RecordLogger extends \Hubleto\Erp\Core
{

  /**
   * Adds an entry to the record log. Errors are ignored, logging must never break the request.
   *
   * @param int $type One of RecordLog::TYPE_* (create, update, delete).
   * @param string $context E.g. class of the controller or event listener where the log was created.
   * @param string $model Class of the model of the record.
   * @param int $recordId
   * @param string $message
   * @param int $priority 0 = lowest, higher number = higher priority.
   *
   * @return void
   */
  public function log(
    int $type,
    string $context,
    string $model,
    int $recordId,
    string $message,
    int $priority = 0
  ): void {
    try {
      $mRecordLog = $this->getModel(RecordLog::class);
      $mRecordLog->record->create([
        'datetime' => date("Y-m-d H:i:s"),
        'type' => $type,
        'context' => $context,
        'model' => $model,
        'record_id' => $recordId,
        'message' => $message,
        'priority' => $priority,
        // NULL if nobody is signed in (e.g. CLI or cron), 0 would be rejected by the foreign key to users
        'id_user' => $this->authProvider()->getUserId() > 0 ? $this->authProvider()->getUserId() : null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
      ]);
    } catch (\Throwable $e) {
      // do nothing
    }
  }

  /**
   * Logs a created record.
   *
   * @param string $context
   * @param string $model
   * @param int $recordId
   * @param string $message
   * @param int $priority
   *
   * @return void
   */
  public function logCreate(string $context, string $model, int $recordId = 0, string $message = '', int $priority = 0): void
  {
    $this->log(RecordLog::TYPE_CREATE, $context, $model, $recordId, $message, $priority);
  }

  /**
   * Logs an updated record.
   *
   * @param string $context
   * @param string $model
   * @param int $recordId
   * @param string $message
   * @param int $priority
   *
   * @return void
   */
  public function logUpdate(string $context, string $model, int $recordId = 0, string $message = '', int $priority = 0): void
  {
    $this->log(RecordLog::TYPE_UPDATE, $context, $model, $recordId, $message, $priority);
  }

  /**
   * Logs a deleted record.
   *
   * @param string $context
   * @param string $model
   * @param int $recordId
   * @param string $message
   * @param int $priority
   *
   * @return void
   */
  public function logDelete(string $context, string $model, int $recordId = 0, string $message = '', int $priority = 0): void
  {
    $this->log(RecordLog::TYPE_DELETE, $context, $model, $recordId, $message, $priority);
  }

}
