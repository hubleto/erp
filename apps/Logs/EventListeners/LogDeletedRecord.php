<?php declare(strict_types=1);

namespace Hubleto\App\Community\Logs\EventListeners;

use Hubleto\App\Community\Logs\Services\RecordLogger;
use Hubleto\Framework\Interfaces\ModelInterface;

class LogDeletedRecord extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  /**
   * Logs the deleted record, unless the model disables it.
   *
   * @param ModelInterface $model
   * @param int $idRecord
   *
   * @return void
   */
  public function onModelAfterDelete(ModelInterface $model, int $idRecord): void
  {
    /** @var RecordLogger */
    $logger = $this->getService(RecordLogger::class);

    try {
      if (isset($model->disableAuditLog) && $model->disableAuditLog) return;
      $logger->logDelete(get_class($this), get_class($model), $idRecord);
    } catch (\Throwable $e) {
      // do nothing
    }
  }

}