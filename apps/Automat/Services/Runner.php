<?php declare(strict_types=1);

namespace Hubleto\App\Community\Automat\Services;

use Hubleto\App\Community\Automat\Services\Integrations;
use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;

/**
 * Evaluates conditions and executes actions of automats. Used by triggers (Automats/Triggers/*.php in any app),
 * which call run() when their event is fired.
 */
class Runner extends \Hubleto\Erp\Core
{

  /** True while automats are being evaluated and executed. See run(). */
  private static bool $running = false;

  /**
   * Evaluates conditions and executes actions of all enabled automats for given trigger.
   *
   * @param string $trigger Name of the trigger (event).
   * @param string $forModel Record model to filter automats by. Empty = no filter.
   * @param array $context Arguments added to arguments of each condition and action. Usually `updatedModel`
   *   (class of the "saved record"), `updatedRecord` (the "saved record") and other data of the trigger.
   *
   * @return void
   */
  public function run(string $trigger, string $forModel, array $context): void
  {
    // Actions may save records using models (e.g. CreateTask), which fires events again.
    // Events fired while automats are running are ignored, so automats cannot start each other
    // or run in an endless loop.
    if (self::$running) return;

    self::$running = true;
    try {
      $this->runNow($trigger, $forModel, $context);
    } finally {
      self::$running = false;
    }
  }

  /**
   * Loads a record including its relations (e.g. TASK, CUSTOMER), so that conditions can use
   * fields of related records (TASK.title). Returns $fallback if the record cannot be loaded.
   *
   * @param string $modelClass
   * @param int $id
   * @param array $fallback
   *
   * @return array
   */
  public function loadRecord(string $modelClass, int $id, array $fallback = []): array
  {
    if ($id <= 0) return $fallback;

    try {
      /** @var \Hubleto\Framework\Model */
      $model = $this->getModel($modelClass);
      $record = $model->record->prepareReadQuery()->where($model->table . '.id', $id)->first()?->toArray();
      return is_array($record) && !empty($record) ? $record : $fallback;
    } catch (\Throwable $e) {
      $this->logger()->warning('Automat: loading record #' . $id . ' of ' . $modelClass . ' failed: ' . $e->getMessage());
      return $fallback;
    }
  }

  protected function runNow(string $trigger, string $forModel, array $context): void
  {
    try {
      $automats = Integrations::getAutomats($trigger, $forModel);
    } catch (\Throwable $e) {
      $this->logger()->error('Automat: failed to load automats for ' . $trigger . ': ' . $e->getMessage());
      return;
    }

    foreach ($automats as $automat) {

      // the automat itself is also available to conditions and actions (e.g. for notifications)
      $automatContext = array_merge($context, [
        'automat' => [
          'id' => (int) ($automat['id'] ?? 0),
          'name' => (string) ($automat['name'] ?? ''),
          'trigger' => $trigger,
        ],
      ]);

      $logPrefix = 'Automat "' . ($automat['name'] ?? '') . '" (#' . ($automat['id'] ?? 0) . '): ';

      try {
        $conditions = $automat['conditions'] ?? [];

        $match = true;
        foreach ($conditions as $condition) {
          /** @var \Hubleto\App\Community\Automat\Interfaces\AutomatEvaluatorInterface */
          $evaluator = $this->getService($condition['evaluator'] ?? '');

          $arguments = array_merge(is_array($condition['arguments'] ?? null) ? $condition['arguments'] : [], $automatContext);

          $match = $evaluator->matches($arguments);
          if (!$match) break;
        }
      } catch (\Throwable $e) {
        $this->logger()->error($logPrefix . 'evaluating conditions failed: ' . $e->getMessage());
        continue;
      }

      if (!$match) continue;

      // Actions are executed one by one. An action fails by throwing an exception. When an action fails,
      // the remaining actions of the automat are skipped, so that the automat does not continue half-done.
      $actions = $automat['actions'] ?? [];

      // actions write to the log of automats using ActionHelper::log(), which needs the automat and the record
      /** @var ActionHelper */
      $actionHelper = $this->getService(ActionHelper::class);
      $actionHelper->setRunContext($automatContext);

      foreach ($actions as $index => $action) {
        $actionClass = (string) ($action['action'] ?? '');
        $actionLabel = 'action ' . ($index + 1) . '/' . count($actions) . ' (' . $actionClass . ')';

        try {
          $actionObject = $this->getService($actionClass);
          if (!($actionObject instanceof AutomatActionInterface)) {
            throw new \Exception('the class does not implement AutomatActionInterface.');
          }

          $arguments = array_merge(is_array($action['arguments'] ?? null) ? $action['arguments'] : [], $automatContext);

          $actionObject->execute($arguments);

          $this->logger()->info($logPrefix . $actionLabel . ' executed successfully.');
        } catch (\Throwable $e) {
          $skipped = count($actions) - $index - 1;
          $this->logger()->warning(
            $logPrefix . $actionLabel . ' failed: ' . $e->getMessage()
            . ($skipped > 0 ? ' Remaining ' . $skipped . ' action(s) skipped.' : '')
          );
          break;
        }
      }

      // each action catches its exceptions above, so the context is always cleared here
      $actionHelper->setRunContext([]);

    }
  }

}
