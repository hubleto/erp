<?php declare(strict_types=1);

use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\App\Community\Api\Services\Validator;
use Hubleto\Framework\Exceptions\GeneralException;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the permissions of API keys (Validator::validatePermission()), including the permission of all API controllers of an app.
 */
final class ApiPermissionTest extends TestCase
{

  /**
   * Returns a key record with the given permissions, without a database.
   *
   * @param array<int, array{0: string, 1: string}> $permissions List of [app, controller].
   *
   * @return KeyRecord
   */
  private function keyWithPermissions(array $permissions): KeyRecord
  {
    /** @var KeyRecord */
    $key = (new \ReflectionClass(KeyRecord::class))->newInstanceWithoutConstructor();
    $key->setRelation('PERMISSIONS', new \Illuminate\Database\Eloquent\Collection(
      array_map(fn($p) => (object) ['app' => $p[0], 'controller' => $p[1]], $permissions)
    ));
    return $key;
  }

  /**
   * @return void
   */
  public function testExactPermission(): void
  {
    $key = $this->keyWithPermissions([['Hubleto\App\Community\Contacts', 'GetContacts']]);
    (new Validator())->validatePermission($key, 'Hubleto\App\Community\Contacts', 'GetContacts');
    $this->addToAssertionCount(1);
  }

  /**
   * @return void
   */
  public function testAllControllersOfApp(): void
  {
    $key = $this->keyWithPermissions([['Hubleto\App\Community\Contacts', Validator::ALL_CONTROLLERS]]);
    (new Validator())->validatePermission($key, 'Hubleto\App\Community\Contacts', 'GetCustomerContacts');
    $this->addToAssertionCount(1);
  }

  /**
   * @return void
   */
  public function testAllControllersDoNotCoverOtherApps(): void
  {
    $key = $this->keyWithPermissions([['Hubleto\App\Community\Contacts', Validator::ALL_CONTROLLERS]]);
    $this->expectException(GeneralException::class);
    $this->expectExceptionCode(403);
    (new Validator())->validatePermission($key, 'Hubleto\App\Community\Deals', 'GetDeals');
  }

  /**
   * @return void
   */
  public function testOtherControllerIsRefused(): void
  {
    $key = $this->keyWithPermissions([['Hubleto\App\Community\Contacts', 'GetContacts']]);
    $this->expectException(GeneralException::class);
    $this->expectExceptionCode(403);
    (new Validator())->validatePermission($key, 'Hubleto\App\Community\Contacts', 'GetCustomerContacts');
  }

  /**
   * @return void
   */
  public function testRestAccessIsDisabledByDefault(): void
  {
    $validator = new Validator();

    $this->assertFalse($validator->isRestAccessEnabled(\Hubleto\App\Community\Customers\Controllers\Api\GetCustomer::class));
    $this->assertTrue($validator->isRestAccessEnabled(\Hubleto\App\Community\Projects\Controllers\Api\GetMonthlyOverview::class));
  }

}
