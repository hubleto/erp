<?php declare(strict_types=1);

namespace Hubleto\App\Community\Logs\EventListeners;

use Hubleto\App\Community\Logs\Services\RecordLogger;
use Hubleto\Framework\Interfaces\ModelInterface;

class LogCreatedRecord extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  /**
   * Logs the created record, unless the model disables it.
   *
   * @param ModelInterface $model
   * @param array $record
   *
   * @return void
   */
  public function onModelAfterCreate(ModelInterface $model, array $record): void
  {
    /** @var RecordLogger */
    $logger = $this->getService(RecordLogger::class);

    try {
      if (isset($model->disableAuditLog) && $model->disableAuditLog) return;
      $logger->logCreate(get_class($this), get_class($model), (int) $record['id']);
    } catch (\Throwable $e) {
      // do nothing
    }
  }

}