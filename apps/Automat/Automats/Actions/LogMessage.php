<?php

namespace Hubleto\App\Community\Automat\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\Erp\Core;

/**
 * Writes a message to the application log.
 *
 * Arguments:
 *   - message: text of the message.
 */
class LogMessage extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    $helper->log($this, 'info', $helper->stringArgument($arguments, 'message'));
  }

}
