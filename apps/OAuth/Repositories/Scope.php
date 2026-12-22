<?php

namespace Hubleto\App\Community\OAuth\Repositories;

use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use Hubleto\App\Community\OAuth\Entities\ScopeEntity;

class Scope extends \Hubleto\Erp\Core implements ScopeRepositoryInterface
{
  public string $translationContext = 'Hubleto\\App\\Community\\OAuth\\Loader';
  public string $translationContextInner = 'Repositories\\Scope';

  public function getScopeEntityByIdentifier($scopeIdentifier): ?ScopeEntityInterface
  {
    $scopes = [
      'basic' => [
        'description' => $this->translate('Basic details about you'),
      ],
      'email' => [
        'description' => $this->translate('Your email address'),
      ],
    ];

    if (array_key_exists($scopeIdentifier, $scopes) === false) {
      return null;
    }

    $scope = new ScopeEntity();
    $scope->setIdentifier($scopeIdentifier);

    return $scope;
  }

  public function finalizeScopes(
    array $scopes,
    $grantType,
    ClientEntityInterface $clientEntity,
    $userIdentifier = null,
    $authCodeId = null
  ): array {
    // Example of programatically modifying the final scope of the access token
    if ((int) $userIdentifier === 1) {
      $scope = new ScopeEntity();
      $scope->setIdentifier('email');
      $scopes[] = $scope;
    }

    return $scopes;
  }

}
