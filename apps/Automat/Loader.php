<?php

namespace Hubleto\App\Community\Automat;

use Hubleto\Framework\Interfaces\EventListenerInterface;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    $this->router()->crud('automats', Controllers\Automats::class);

    $this->router()->get([
      '/^automats\/api\/get-model-fields\/?$/' => Controllers\Api\GetModelFields::class,
      '/^automats\/api\/get-examples\/?$/' => Controllers\Api\GetExamples::class,
      '/^automats\/api\/get-actions\/?$/' => Controllers\Api\GetActions::class,
      '/^automats\/api\/get-triggers\/?$/' => Controllers\Api\GetTriggers::class,
      '/^automats\/api\/get-lookup-options\/?$/' => Controllers\Api\GetLookupOptions::class,
    ]);

    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    $settingsApp->addSetting($this, [
      'title' => $this->translate('Automats'),
      'icon' => 'fas fa-robot',
      'url' => 'automats'
    ]);

    $this->registerTriggers();
  }

  /**
   * Registers listeners of triggers provided by enabled apps (Extendibles/AutomatTriggers.php).
   * The listener of a trigger is called when the event with the name of the trigger is fired.
   *
   * @return void
   */
  public function registerTriggers(): void
  {
    /** @var AutomatManager */
    $automatManager = $this->getService(AutomatManager::class);

    foreach ($automatManager->getTriggers() as $trigger => $definition) {
      try {
        $listener = $this->getService($definition['listener']);
        if (!($listener instanceof EventListenerInterface)) {
          throw new \Exception('the listener does not implement EventListenerInterface.');
        }
        $this->eventManager()->addEventListener($trigger, $listener);
      } catch (\Throwable $e) {
        $this->logger()->warning('Automat: trigger "' . $trigger . '" could not be registered: ' . $e->getMessage());
      }
    }
  }

  /**
   * [Description for installApp]
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mAutomat = $this->getModel(Models\Automat::class);
      $mAutomat->upgradeSchema();
    }
  }

}
