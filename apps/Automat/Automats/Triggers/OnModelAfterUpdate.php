<?php declare(strict_types=1);

namespace Hubleto\App\Community\Automat\Automats\Triggers;

use Hubleto\App\Community\Automat\Services\Runner;
use Hubleto\Framework\Interfaces\ModelInterface;

/**
 * Trigger `onModelAfterUpdate`: an existing record of any model was saved.
 * Conditions and actions get `updatedModel` (model class) and `updatedRecord` (the saved record).
 *
 * Registered in Integrations/Automat.php of the app (Automat Services\Integrations::addTrigger()). Automats can be limited to a record model.
 */
class OnModelAfterUpdate extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onModelAfterUpdate';

  public function onModelAfterUpdate(ModelInterface $model, array $originalRecord, array $savedRecord): void
  {
    if (!$model || !$savedRecord) return;

    $updatedModel = get_class($model);

    // only automats without record model or with record model of the updated model
    $this->getService(Runner::class)->run(self::TRIGGER, $updatedModel, [
      'updatedModel' => $updatedModel,
      'updatedRecord' => $savedRecord,
    ]);
  }

}
