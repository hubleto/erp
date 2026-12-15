<?php

namespace Hubleto\App\Community\HrEmployees\Models\Migrations;

use Hubleto\Framework\Migration;

class Employee_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('hr_employees', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('hr_employees', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_employees', 'id_company', 'companies', name: 'fk__hr_employees__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_employees', 'id_company', 'fk__hr_employees__id_company');
  }
}