<?php

namespace Hubleto\App\Community\Api\Controllers;

use Hubleto\App\Community\Api\Services\Csrf;
use Hubleto\App\Community\Auth\Services\OAuthJwksProvider;
use Hubleto\App\Community\Auth\Services\OAuthTokenValidator;

/**
 * Settings of the OAuth server that authenticates callers of `api/call` (see Auth app, Services\OAuthTokenValidator).
 * Changes are saved only from a POST request with a valid CSRF token.
 */
class OAuth extends \Hubleto\Erp\Controller
{

  /** Config values edited by this controller (input name => config path). */
  public const SETTINGS = [
    'issuer' => 'api/oauth/issuer',
    'audience' => 'api/oauth/audience',
    'jwksUri' => 'api/oauth/jwksUri',
    'publicKeyPem' => 'api/oauth/publicKeyPem',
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
   * Saves the settings (action `save`) or tests the connection to the OAuth server (action `test`) and renders the settings.
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();

    /** @var Csrf */
    $csrf = $this->getService(Csrf::class);

    $router = $this->router();
    $action = $router->urlParamAsString('action');
    $errors = [];
    $message = '';
    $testResult = null;

    if ($action !== '') {
      if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$csrf->verify($router->urlParamAsString('csrfToken'))) {
        $errors[] = $this->translate('The form has expired. Reload the page and try again.');
      } elseif ($action === 'save') {
        $values = [];
        foreach (self::SETTINGS as $input => $path) {
          $values[$input] = trim($router->urlParamAsString($input));
        }

        $errors = $this->validateSettings($values);

        if (count($errors) === 0) {
          $this->saveSettings($values);
          $message = $this->translate('Settings were saved.');
        }
      } elseif ($action === 'test') {
        $testResult = $this->test();
      }
    }

    foreach (self::SETTINGS as $input => $path) {
      $this->viewParams[$input] = $this->config()->getAsString($path);
    }

    $this->viewParams['defaultAudience'] = $this->config()->getAsString('accountUid');
    $this->viewParams['isConfigured'] = $this->getService(OAuthJwksProvider::class)->isConfigured();
    $this->viewParams['csrfToken'] = $csrf->getToken();
    $this->viewParams['errors'] = $errors;
    $this->viewParams['message'] = $message;
    $this->viewParams['testResult'] = $testResult;

    $this->setView('@Hubleto:App:Community:Api/OAuth.twig');
  }

  /**
   * Validates the submitted settings.
   *
   * @param array $values Submitted values (input name => value).
   *
   * @return array List of errors, empty if the settings are valid.
   */
  public function validateSettings(array $values): array
  {
    $errors = [];

    foreach (['issuer', 'jwksUri'] as $input) {
      if (
        $values[$input] !== ''
        && (filter_var($values[$input], FILTER_VALIDATE_URL) === false || !str_starts_with(strtolower($values[$input]), 'https://'))
      ) {
        $errors[] = $this->translate('Issuer and JWKS URI must be HTTPS URLs.');
        break;
      }
    }

    if ($values['publicKeyPem'] !== '') {
      try {
        $this->getService(OAuthTokenValidator::class)->getPublicKey(['pem' => $values['publicKeyPem']]);
      } catch (\Throwable $e) {
        $errors[] = $this->translate('Public key must be an RSA public key in PEM format.');
      }
    }

    return $errors;
  }

  /**
   * Saves the settings. Empty values are deleted, so defaults apply (e.g. audience = account UID).
   * Deletes the cached JWKS.
   *
   * @param array $values Validated values (input name => value).
   *
   * @return void
   */
  public function saveSettings(array $values): void
  {
    foreach (self::SETTINGS as $input => $path) {
      if ($values[$input] === '') {
        $this->config()->delete($path);
        $this->config()->set($path, null); // delete() does not change the config loaded in this request
      } else {
        $this->config()->save($path, $values[$input]);
      }
    }

    $this->getService(OAuthJwksProvider::class)->clearCache();
  }

  /**
   * Tests the saved settings: reads the static public key, or fetches the JWKS (via discovery, if needed).
   *
   * @return array{ok: bool, message: string, jwksUri: string, keyIds: array}
   */
  public function test(): array
  {
    /** @var OAuthJwksProvider */
    $jwksProvider = $this->getService(OAuthJwksProvider::class);

    $result = ['ok' => false, 'message' => '', 'jwksUri' => '', 'keyIds' => []];

    try {
      if (!$jwksProvider->isConfigured()) {
        $result['message'] = $this->translate('OAuth is not configured.');
      } elseif ($this->config()->getAsString('api/oauth/publicKeyPem') !== '') {
        $this->getService(OAuthTokenValidator::class)->getPublicKey(['pem' => $this->config()->getAsString('api/oauth/publicKeyPem')]);
        $result['ok'] = true;
        $result['message'] = $this->translate('The static public key is valid. The JWKS is not used.');
      } else {
        $result['jwksUri'] = $jwksProvider->getJwksUri();
        foreach ($jwksProvider->refresh() as $key) {
          $result['keyIds'][] = (string) ($key['kid'] ?? '') . ' (' . (string) ($key['kty'] ?? '') . ', ' . (string) ($key['alg'] ?? '-') . ')';
        }
        $result['ok'] = true;
        $result['message'] = $this->translate('The JWKS was fetched.');
      }
    } catch (\Throwable $e) {
      $result['message'] = $this->translate('Test failed.') . ' ' . $e->getMessage();
    }

    return $result;
  }

}
