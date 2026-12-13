<?php declare(strict_types=1);

namespace Hubleto\App\Community\Logs\EventListeners;

use Hubleto\App\Community\Logs\Services\RecordLogger;
use Hubleto\Framework\Interfaces\ModelInterface;

class LogUpdatedRecord extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  /**
   * Logs the updated record if it has changed, unless the model disables it.
   *
   * @param ModelInterface $model
   * @param array $originalRecord
   * @param array $savedRecord
   *
   * @return void
   */
  public function onModelAfterUpdate(ModelInterface $model, array $originalRecord, array $savedRecord): void
  {
    /** @var RecordLogger */
    $logger = $this->getService(RecordLogger::class);

    try {
      if (isset($model->disableAuditLog) && $model->disableAuditLog) return;

      $diff = $model->diffRecords($originalRecord, $savedRecord);
      if (count($diff) == 0) return;

      $logger->logUpdate(get_class($this), get_class($model), (int) $savedRecord['id']);
    } catch (\Throwable $e) {
      // do nothing
    }
  }

}