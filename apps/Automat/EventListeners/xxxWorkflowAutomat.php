<?php declare(strict_types=1);

namespace Hubleto\App\Community\Automat\EventListeners;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Automat\Services\Integrations;
use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Models\Automat;
use Hubleto\Framework\Interfaces\ModelInterface;

class WorkflowAutomat extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  /** True while automats are being evaluated and executed. See runAutomats(). */
  private static bool $running = false;

  /**
   * Trigger `onModelAfterUpdate`: an existing record was saved.
   * Conditions and actions get `updatedModel` and `updatedRecord` arguments.
   */
  public function onModelAfterUpdate(ModelInterface $model, array $originalRecord, array $savedRecord): void
  {
    if (!$model || !$savedRecord) return;

    $updatedModel = get_class($model);

    // only automats without record model or with record model of the updated model
    $this->runAutomats(Automat::TRIGGER_ON_MODEL_AFTER_UPDATE, $updatedModel, [
      'updatedModel' => $updatedModel,
      'updatedRecord' => $savedRecord,
    ]);
  }

  /**
   * Trigger `onAfterUserSignIn`: a user signed in.
   *
   * Conditions and actions get:
   *   - `user`: profile of the signed-in user, normalized by the auth provider (no password or tokens).
   *     The same profile is passed as `updatedRecord` (with `updatedModel` = User), so that
   *     "Field of the saved record" conditions can be used to check fields of the signed-in user.
   *   - `signIn`: date and time, IP address and browser of the sign-in.
   */
  public function onAfterUserSignIn(array $user): void
  {
    if ((int) ($user['id'] ?? 0) <= 0) return;

    $userProfile = $this->authProvider()->normalizeUserProfile($user);

    $this->runAutomats(Automat::TRIGGER_ON_AFTER_USER_SIGN_IN, '', [
      'updatedModel' => User::class,
      'updatedRecord' => $userProfile,
      'user' => $userProfile,
      'signIn' => [
        'datetime' => date('Y-m-d H:i:s'),
        'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        'userAgent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
      ],
    ]);
  }

  /**
   * Evaluates conditions and executes actions of all automats for given trigger.
   *
   * @param string $trigger
   * @param string $forModel Record model to filter automats by. Empty = no filter.
   * @param array $context Arguments added to arguments of each condition and action.
   *
   * @return void
   */
  protected function runAutomats(string $trigger, string $forModel, array $context): void
  {
    // Actions may save records using models (e.g. CreateTask), which fires events again.
    // Events fired while automats are running are ignored, so automats cannot start each other
    // or run in an endless loop.
    if (self::$running) return;

    self::$running = true;
    try {
      $this->runAutomatsNow($trigger, $forModel, $context);
    } finally {
      self::$running = false;
    }
  }

  protected function runAutomatsNow(string $trigger, string $forModel, array $context): void
  {
    try {
      $automats = AutomatManager::getAutomats($trigger, $forModel);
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

    }
  }

}
