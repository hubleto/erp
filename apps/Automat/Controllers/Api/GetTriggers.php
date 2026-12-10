<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

use Hubleto\App\Community\Automat\AutomatManager;

/**
 * Returns triggers which can start automats. Triggers are provided by enabled apps as `Extendibles/AutomatTriggers`.
 *
 * Request: automats/api/get-triggers
 * Response: { status: 'success', triggers: [ { trigger, app, title, icon, description, summary,
 *   recordModelSelectable, model, modelLabel, fields, arguments, noConditionsText }, ... ] }
 *
 * See Extendibles/AutomatTriggers.php of the Automat app for the format of a trigger definition.
 */
class GetTriggers extends \Hubleto\Erp\Controllers\ApiController
{

  public function response(): array
  {
    /** @var AutomatManager */
    $automatManager = $this->getService(AutomatManager::class);

    $triggers = [];
    foreach ($automatManager->getTriggers() as $definition) {
      unset($definition['listener']);

      // human readable name of the fixed record model, e.g. "Worksheets > Activity"
      $definition['modelLabel'] = '';
      if ($definition['model'] != '') {
        $shortName = substr((string) strrchr('\\' . $definition['model'], '\\'), 1);
        $definition['modelLabel'] = ($definition['app'] == '' ? '' : $definition['app'] . ' > ') . $shortName;
      }

      $triggers[] = $definition;
    }

    return [ 'status' => 'success', 'triggers' => $triggers ];
  }

}
