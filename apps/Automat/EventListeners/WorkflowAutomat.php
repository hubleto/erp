<?php declare(strict_types=1);

namespace Hubleto\App\Community\Automat\EventListeners;

use Hubleto\App\Community\Automat\AutomatManager;
use Hubleto\Framework\Interfaces\ModelInterface;

class WorkflowAutomat extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  public function onModelAfterUpdate(ModelInterface $model, array $originalRecord, array $savedRecord): void
  {
    if (!$model || !$savedRecord) return;

    $updatedModel = get_class($model);

    // only automats without record model or with record model of the updated model
    foreach (AutomatManager::getAutomats('onModelAfterUpdate', $updatedModel) as $automat) {

      try {
        $conditions = $automat['conditions'] ?? [];

        $match = true;
        foreach ($conditions as $condition) {
          /** @var \Hubleto\App\Community\Automat\Interfaces\AutomatEvaluatorInterface */
          $evaluator = $this->getService($condition['evaluator'] ?? '');

          $arguments = $condition['arguments'] ?? [];
          $arguments['updatedModel'] = $updatedModel;
          $arguments['updatedRecord'] = $savedRecord;

          $match = $evaluator->matches($arguments);
          if (!$match) break;
        }

        if ($match) {
          $actions = $automat['actions'] ?? [];
          foreach ($actions as $action) {
            /** @var \Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface */
            $actionObject = $this->getService($action['action'] ?? '');

            $arguments = $action['arguments'] ?? [];
            $arguments['updatedModel'] = $updatedModel;
            $arguments['updatedRecord'] = $savedRecord;

            $actionObject->execute($arguments);
          }
        }
      } catch (\Throwable $e) {
        //
      }

    }
  }

}
