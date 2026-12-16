<?php declare(strict_types=1);

use Hubleto\App\Community\Auth\AuthProvider;
use Hubleto\Erp\Services\CompanyContext;
use Hubleto\Framework\Services\PermissionsManager;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the access of users to companies (Settings\Models\UserHasCompany): the companies in the user profile
 * (AuthProvider::normalizeUserProfile()) and CompanyContext::hasAccessToCompany().
 */
final class CompanyAccessTest extends TestCase
{

  /**
   * Returns the profile of a user with the given type and companies (relation COMPANIES, as loaded from the database).
   *
   * @param int $type
   * @param array<int> $companyIds
   *
   * @return array
   */
  private function userProfile(int $type, array $companyIds): array
  {
    /** @var AuthProvider */
    $authProvider = (new \ReflectionClass(AuthProvider::class))->newInstanceWithoutConstructor();
    return $authProvider->normalizeUserProfile([
      'id' => 5,
      'type' => $type,
      'is_active' => 1,
      'COMPANIES' => array_map(fn($id) => ['id' => 100 + $id, 'id_user' => 5, 'id_company' => $id], $companyIds),
    ]);
  }

  /**
   * Returns a CompanyContext whose permissions manager treats users of type 1 or with role 1 as administrators.
   *
   * @return CompanyContext
   */
  private function companyContext(): CompanyContext
  {
    /** @var PermissionsManager */
    $permissionsManager = (new \ReflectionClass(PermissionsManager::class))->newInstanceWithoutConstructor();
    $permissionsManager->administratorTypes = [1];
    $permissionsManager->administratorRoles = [1];

    return new class($permissionsManager) extends CompanyContext {
      public function __construct(private PermissionsManager $pm) {}
      public function permissionsManager(): \Hubleto\Framework\Interfaces\PermissionsManagerInterface { return $this->pm; }
    };
  }

  /**
   * @return void
   */
  public function testProfileContainsCompanyIds(): void
  {
    $profile = $this->userProfile(4, [2, 3]);
    $this->assertSame([2, 3], $profile['COMPANIES']);

    // the profile stored in the session is normalized again by getUser()
    /** @var AuthProvider */
    $authProvider = (new \ReflectionClass(AuthProvider::class))->newInstanceWithoutConstructor();
    $this->assertSame([2, 3], $authProvider->normalizeUserProfile($profile)['COMPANIES']);
  }

  /**
   * @return void
   */
  public function testUserHasAccessOnlyToAssignedCompanies(): void
  {
    $profile = $this->userProfile(4, [2, 3]);
    $this->assertTrue($this->companyContext()->hasAccessToCompany($profile, 2));
    $this->assertFalse($this->companyContext()->hasAccessToCompany($profile, 4));
    $this->assertFalse($this->companyContext()->hasAccessToCompany($profile, 0));
  }

  /**
   * @return void
   */
  public function testAdministratorHasAccessToAllCompanies(): void
  {
    $profile = $this->userProfile(1, []);
    $this->assertTrue($this->companyContext()->hasAccessToCompany($profile, 7));
    $this->assertFalse($this->companyContext()->hasAccessToCompany($profile, 0));
  }

  /**
   * @return void
   */
  public function testIsAdministratorAcceptsRoleRecords(): void
  {
    /** @var PermissionsManager */
    $permissionsManager = (new \ReflectionClass(PermissionsManager::class))->newInstanceWithoutConstructor();
    $permissionsManager->administratorTypes = [1];
    $permissionsManager->administratorRoles = [1];

    $this->assertTrue($permissionsManager->isAdministrator([1], 4), 'role ids');
    $this->assertTrue($permissionsManager->isAdministrator([['id' => 1, 'name' => 'Administrator']], 4), 'role records');
    $this->assertFalse($permissionsManager->isAdministrator([['id' => 2]], 4));
  }

}
