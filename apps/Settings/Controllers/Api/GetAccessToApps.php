<?php

namespace Hubleto\App\Community\Settings\Controllers\Api;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Settings\Models\Company;

/**
 * Returns the access of all active users to apps in one company. Used by the view `settings/access-to-apps`.
 * Only administrators may call it.
 *
 * The access is stored in `users.apps` as {"companies": {"<idCompany>": [app namespaces]}}. Other formats are treated as no access.
 */
class GetAccessToApps extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idCompany' => ['type' => 'integer', 'description' => 'ID of the company. Default: the active company of the user, or the first company.'],
  ];

  /**
   * Returns the companies, the apps whose access can be configured and the active users with their access in the company.
   *
   * @return array{status: string, idCompany: int, companies: array, apps: array, users: array}
   */
  public function response(): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();

    $companies = $this->getCompanies();
    $idCompany = $this->resolveCompany($this->router()->urlParamAsInteger('idCompany'), $companies);

    $users = [];
    foreach ($this->loadActiveUsers() as $user) {
      $isAdministrator = $this->permissionsManager()->isAdministrator((array) ($user['ROLES'] ?? []), (int) ($user['type'] ?? 0));
      if (!$isAdministrator && !$this->userHasCompany($user, $idCompany)) continue;

      $users[] = [
        'id' => (int) $user['id'],
        'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
        'email' => (string) ($user['email'] ?? ''),
        'isAdministrator' => $isAdministrator,
        'apps' => $this->getAppsInCompany((string) ($user['apps'] ?? ''), $idCompany),
      ];
    }

    return [
      'status' => 'success',
      'idCompany' => $idCompany,
      'companies' => $companies,
      'apps' => $this->getConfigurableApps(),
      'users' => $users,
    ];
  }

  /**
   * Returns all companies, ordered by name.
   *
   * @return array<int, array{id: int, name: string}>
   */
  public function getCompanies(): array
  {
    $mCompany = $this->getModel(Company::class);
    return array_map(
      fn($company) => ['id' => (int) $company['id'], 'name' => (string) $company['name']],
      $mCompany->record->orderBy('name')->get(['id', 'name'])->toArray()
    );
  }

  /**
   * Returns the requested company if it exists, otherwise the active company of the user, otherwise the first company.
   *
   * @param int $idCompany Requested company.
   * @param array<int, array{id: int, name: string}> $companies All companies (see getCompanies()).
   *
   * @return int ID of the company, 0 if there is no company.
   */
  public function resolveCompany(int $idCompany, array $companies): int
  {
    $ids = array_column($companies, 'id');
    if (in_array($idCompany, $ids, true)) return $idCompany;

    $idActiveCompany = (int) ($this->authProvider()->getUser()['id_active_company'] ?? 0);
    if (in_array($idActiveCompany, $ids, true)) return $idActiveCompany;

    return (int) ($ids[0] ?? 0);
  }

  /**
   * Returns the installed apps whose access can be configured, i.e. those not permitted for all users, ordered by name.
   *
   * @return array<int, array{namespace: string, name: string}>
   */
  public function getConfigurableApps(): array
  {
    $apps = [];
    foreach ($this->appManager()->getInstalledApps() as $app) {
      if ($app->permittedForAllUsers) continue;
      $apps[] = ['namespace' => $app->namespace, 'name' => (string) ($app->manifest['name'] ?? $app->namespace)];
    }

    usort($apps, fn($a, $b) => strcasecmp($a['name'], $b['name']));

    return $apps;
  }

  /**
   * Returns active users with their roles and companies, ordered by name.
   *
   * @return array<int, array>
   */
  public function loadActiveUsers(): array
  {
    $mUser = $this->getModel(User::class);
    return $mUser->record
      ->with('ROLES')
      ->with('COMPANIES')
      ->where('is_active', '<>', 0)
      ->orderBy('first_name')
      ->orderBy('last_name')
      ->get()
      ->toArray()
    ;
  }

  /**
   * Returns TRUE if the user can access the company (relation COMPANIES). Does not consider administrators.
   *
   * @param array $user User with the relation COMPANIES.
   * @param int $idCompany
   *
   * @return bool
   */
  public function userHasCompany(array $user, int $idCompany): bool
  {
    foreach ((array) ($user['COMPANIES'] ?? []) as $company) {
      if ((int) ($company['id_company'] ?? 0) === $idCompany) return true;
    }
    return false;
  }

  /**
   * Returns the namespaces of the apps the user can access in the company.
   *
   * @param string $appsJson Content of `users.apps`.
   * @param int $idCompany
   *
   * @return array<int, string>
   */
  public function getAppsInCompany(string $appsJson, int $idCompany): array
  {
    $apps = $this->decodeAppsByCompany($appsJson)[$idCompany] ?? [];
    return is_array($apps) ? array_values(array_filter($apps, 'is_string')) : [];
  }

  /**
   * Decodes `users.apps` and returns its `companies`. Returns an empty array if they are missing or invalid.
   *
   * @param string $appsJson Content of `users.apps`.
   *
   * @return array<int|string, mixed> Key: ID of the company. Value: namespaces of the apps.
   */
  public function decodeAppsByCompany(string $appsJson): array
  {
    $apps = @json_decode($appsJson, true);
    return is_array($apps['companies'] ?? null) ? $apps['companies'] : [];
  }

}
