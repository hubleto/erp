<?php declare(strict_types=1);

use Hubleto\App\Community\Projects\Controllers\Api\GetProject;
use Hubleto\App\Community\Projects\Services\ProjectApi;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the API of projects (Projects\Controllers\Api\ListProjects and GetProject).
 */
final class ProjectsApiTest extends TestCase
{

  /**
   * @return void
   */
  public function testRecordsAreReturnedWithTypedValues(): void
  {
    $project = (new \ReflectionClass(ProjectApi::class))->newInstanceWithoutConstructor()->formatRecord(
      ['id' => '7', 'id_customer' => null, 'budget' => '100.0000', 'is_closed' => '1', '_LOOKUP[id_main_developer]' => ' Jane '],
      ProjectApi::PROJECT_FIELDS
    );

    $this->assertSame(7, $project['id']);
    $this->assertNull($project['idCustomer']);
    $this->assertSame(100.0, $project['budget']);
    $this->assertTrue($project['isClosed']);
    $this->assertSame('Jane', $project['mainDeveloper']);
  }

  /**
   * @return void
   */
  public function testOnlyOpenRecordsAfterTheDeadlineAreOverdue(): void
  {
    $api = (new \ReflectionClass(ProjectApi::class))->newInstanceWithoutConstructor();

    $this->assertTrue($api->isOverdue(false, '2027-01-01', '2027-01-02'));
    $this->assertFalse($api->isOverdue(false, '2027-01-02', '2027-01-02'));
    $this->assertFalse($api->isOverdue(true, '2027-01-01', '2027-01-02'));
    $this->assertFalse($api->isOverdue(false, null, '2027-01-02'));
  }

  /**
   * @return void
   */
  public function testSummaryOfBudget(): void
  {
    $controller = (new \ReflectionClass(GetProject::class))->newInstanceWithoutConstructor();
    $worked = [['workedHours' => 10.5, 'chargeableHours' => 8.0]];
    $tasks = [['isClosed' => false, 'isOverdue' => true, 'estimatedHours' => 20.0], ['isClosed' => true, 'isOverdue' => false, 'estimatedHours' => null]];

    $summary = $controller->getSummary(['budget' => 1000.0, 'averageHourlyCosts' => 20.0], $tasks, [], [['amount' => 90.0]], $worked);

    $this->assertSame(1, $summary['overdueTasksCount']);
    $this->assertSame(1, $summary['closedTasksCount']);
    $this->assertSame(210.0, $summary['laborCosts']);
    $this->assertSame(700.0, $summary['remainingBudget']);
    $this->assertNull($controller->getSummary(['budget' => null, 'averageHourlyCosts' => null], [], [], [], [])['remainingBudget']);
  }

  /**
   * @return void
   */
  public function testSharedWithIsReturnedAsList(): void
  {
    $controller = (new \ReflectionClass(GetProject::class))->newInstanceWithoutConstructor();

    $this->assertSame([['idUser' => 5, 'access' => 'read']], $controller->getSharedWith('{"5":"read","6":null}'));
    $this->assertSame([], $controller->getSharedWith(''));
  }

}
