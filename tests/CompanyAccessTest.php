<?php declare(strict_types=1);

use Hubleto\App\Community\Auth\AuthProvider;
use Hubleto\Erp\Services\CompanyContext;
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
   * Returns a CompanyContext that treats users of type 1 as administrators (no permissions manager needed).
   *
   * @return CompanyContext
   */
  private function companyContext(): CompanyContext
  {
    return new class extends CompanyContext {
      public function __construct() {}
      public function isAdministrator(array $userProfile): bool { return (int) ($userProfile['type'] ?? 0) === 1; }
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

}
