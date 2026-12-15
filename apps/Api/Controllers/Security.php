<?php

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Services\Csrf;
use Hubleto\App\Community\Api\Services\IpFilter;

/**
 * App-wide security settings of `api/call`: IP whitelist and blacklist, checked before the API key (see Services\Validator::validateGlobalIp()).
 * Changes are saved only from a POST request with a valid CSRF token.
 */
class Security extends \Hubleto\Erp\Controller
{

  /** Config values edited by this controller (input name => config path). */
  public const SETTINGS = [
    'ipWhitelist' => 'api/ipWhitelist',
    'ipBlacklist' => 'api/ipBlacklist',
  ];

  /**
   * Restricts the controller to administrators (see Loader::ADMIN_ONLY_PERMISSION).
   */
  public function __construct()
  {
    parent::__construct();
    $this->permission = \Hubleto\App\Community\Api\Loader::ADMIN_ONLY_PERMISSION;
  }

  /**
   * Saves the settings (action `save`) and renders them.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();

    /** @var Csrf */
    $csrf = $this->getService(Csrf::class);

    $router = $this->router();
    $errors = [];
    $message = '';

    if ($router->urlParamAsString('action') === 'save') {
      if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$csrf->verify($router->urlParamAsString('csrfToken'))) {
        $errors[] = $this->translate('The form has expired. Reload the page and try again.');
      } else {
        /** @var IpFilter */
        $ipFilter = $this->getService(IpFilter::class);

        $values = [];
        foreach (self::SETTINGS as $input => $path) {
          $values[$input] = trim($router->urlParamAsString($input));
          $invalidEntries = $ipFilter->getInvalidEntries($values[$input]);
          if (count($invalidEntries) > 0) {
            $errors[] = $this->translate('Invalid IP address or CIDR range: {{ entries }}', ['entries' => implode(', ', $invalidEntries)]);
          }
        }

        if (count($errors) === 0) {
          foreach (self::SETTINGS as $input => $path) {
            $this->config()->save($path, $values[$input]);
          }
          $message = $this->translate('Settings were saved.');
        }
      }
    }

    foreach (self::SETTINGS as $input => $path) {
      $this->viewParams[$input] = $this->config()->getAsString($path);
    }

    $this->viewParams['currentIp'] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $this->viewParams['csrfToken'] = $csrf->getToken();
    $this->viewParams['errors'] = $errors;
    $this->viewParams['message'] = $message;

    $this->setView('@Hubleto:App:Community:Api/Security.twig');
  }

}
