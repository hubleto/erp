<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

use Hubleto\App\Community\Automat\Services\Integrations;

/**
 * Returns triggers which can start automats. Triggers are registered by apps with Services\Integrations::addTrigger().
 *
 * Request: automats/api/get-triggers
 * Response: { status: 'success', triggers: [ { trigger, app, title, icon, description, summary,
 *   recordModelSelectable, model, modelLabel, fields, arguments, noConditionsText }, ... ] }
 *
 * See Services\Integrations::addTrigger() for the format of a trigger definition.
 */
class GetTriggers extends \Hubleto\Erp\Controllers\ApiController
{

  public function response(): array
  {
    /** @var Integrations */
    $integrations = $this->getService(Integrations::class);

    $triggers = [];
    foreach ($integrations->getTriggers() as $definition) {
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
