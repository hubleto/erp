<?php declare(strict_types=1);

use Hubleto\App\Community\Auth\AuthProvider;
use Hubleto\Framework\Exceptions\GeneralException;
use PHPUnit\Framework\TestCase;

/**
 * Tests of API calls on behalf of a company: attributes that AuthProvider::startActAs() can not override
 * (the company of the key is passed to it as an override of the active company).
 */
final class ApiOnBehalfOfCompanyTest extends TestCase
{

  /**
   * @return void
   */
  public function testStartActAsRefusesProtectedOverrides(): void
  {
    /** @var AuthProvider */
    $authProvider = (new \ReflectionClass(AuthProvider::class))->newInstanceWithoutConstructor();
    $this->expectException(GeneralException::class);
    $this->expectExceptionMessage('type');
    $authProvider->startActAs(5, 'test', ['id_active_company' => 2, 'type' => 1]);
  }

}
