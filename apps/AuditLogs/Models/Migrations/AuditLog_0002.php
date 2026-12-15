<?php

namespace Hubleto\App\Community\AuditLogs\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Adds `acting_context`: why the change was made on behalf of the user (e.g. 'api-key:12'), see AuthProvider::startActAs().
 */
class AuditLog_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('audit_logs', 'acting_context', 'varchar(255)', after: 'ip');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('audit_logs', 'acting_context');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
