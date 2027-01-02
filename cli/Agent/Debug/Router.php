<?php declare(strict_types=1);

namespace Hubleto\Erp\Cli\Agent\Debug;

use Hubleto\Framework\Services\Router as FrameworkRouter;

class Router extends \Hubleto\Erp\Cli\Agent\Command
{
  public array $releaseConfig = [];

  public function run(): void
  {

    $routeToDebug = (string) ($this->arguments[3] ?? '');

    if (empty($routeToDebug)) {
      $routes = $this->router()->getRoutes(FrameworkRouter::HTTP_GET);

      $this->terminal()->cyan("Available routes (Route -> Controller):\n");
      foreach ($routes as $route => $controller) {
        $this->terminal()->cyan("  {$route} -> " . $this->describeController($controller) . "\n");
      }
    } else {
      $this->terminal()->cyan("Debugging route '" . $routeToDebug . "':\n");
      $routeData = $this->router()->parseRoute(FrameworkRouter::HTTP_GET, $routeToDebug);
      $controller = (string) ($routeData['controller'] ?? '');
      $variables = (array) ($routeData['vars'] ?? []);

      $this->terminal()->cyan("  - Controller: " . ($controller === '' ? 'not found' : $controller) . "\n");
      $this->terminal()->cyan("  - Variables:\n");
      foreach ($variables as $varName => $varValue) {
        $this->terminal()->cyan("      {$varName} = " . (is_scalar($varValue) ? $varValue : json_encode($varValue)) . "\n");
      }
    }

  }

  /**
   * Converts the definition of a route to a printable text. The definition is either a name of the controller's class
   * or an array with the controller and variables (see Router::crud()) or with a redirect.
   *
   * @param mixed $controller
   *
   * @return string
   *
   */
  private function describeController(mixed $controller): string
  {
    if (!is_array($controller)) return (string) $controller;
    if (!empty($controller['redirect'])) return 'redirect to ' . ($controller['redirect']['url'] ?? '');

    $vars = (array) ($controller['vars'] ?? []);
    return ($controller['controller'] ?? '') . (count($vars) > 0 ? ' ' . json_encode($vars) : '');
  }
}
