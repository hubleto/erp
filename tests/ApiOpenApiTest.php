<?php declare(strict_types=1);

use Hubleto\App\Community\Api\Services\OpenApiGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Controller used by ApiOpenApiTest, with declared parameters.
 * The summary continues on the second line.
 *
 * Not part of the summary.
 */
final class ApiOpenApiTestController
{

  public array $parameters = [
    'idCustomer' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the customer.'],
    'mode' => ['type' => 'string', 'enum' => ['percent', 'amount']],
    'any' => [],
  ];

}

/**
 * Tests of the parts of the OpenAPI description taken from API controllers (Services\OpenApiGenerator).
 */
final class ApiOpenApiTest extends TestCase
{

  /**
   * @return void
   */
  public function testDeclaredParametersBecomeJsonSchemas(): void
  {
    $parameters = (new OpenApiGenerator())->getControllerParameters(ApiOpenApiTestController::class);

    $this->assertSame(['idCustomer'], $parameters['required']);
    $this->assertSame(['idCustomer', 'mode', 'any'], array_keys($parameters['properties']));
    $this->assertSame(['type' => 'integer', 'description' => 'ID of the customer.'], $parameters['properties']['idCustomer'], '`required` is not a part of the schema.');
    $this->assertSame(['type' => 'string', 'enum' => ['percent', 'amount']], $parameters['properties']['mode']);
    $this->assertEquals(new \stdClass(), $parameters['properties']['any'], 'A parameter of any type is encoded as an empty JSON object.');
  }

  /**
   * @return void
   */
  public function testControllerWithoutDeclarationHasNoParameters(): void
  {
    $this->assertSame(
      ['properties' => [], 'required' => []],
      (new OpenApiGenerator())->getControllerParameters(\stdClass::class)
    );
  }

  /**
   * @return void
   */
  public function testSummaryIsTheFirstParagraphOfTheDocComment(): void
  {
    $generator = new OpenApiGenerator();

    $this->assertSame(
      'Controller used by ApiOpenApiTest, with declared parameters. The summary continues on the second line.',
      $generator->getControllerSummary(ApiOpenApiTestController::class)
    );
    $this->assertSame('', $generator->getControllerSummary(\stdClass::class));
  }

}
