<?php declare(strict_types=1);

namespace Hubleto\App\Community\Logs\EventListeners;

use Hubleto\Erp\Controller;
use Hubleto\App\Community\Logs\Services\RequestLogger;

class LogRequest extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  /**
   * Logs the request, unless the controller disables it.
   *
   * @param Controller $controller
   *
   * @return void
   */
  public function onControllerBeforeInit(Controller $controller): void
  {
    if (!$controller->disableLogUsage) {
      try {
        /** @var RequestLogger */
        $requestLogger = $this->getService(RequestLogger::class);
        $requestLogger->logRequest();
      } catch (\Throwable $e) {
        //
      }
    }
  }

}
