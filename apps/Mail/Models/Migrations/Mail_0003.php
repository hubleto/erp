<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Failed sending of an e-mail: time and error message of the last failed attempt.
 * Failed e-mails are listed in Mail > Failed to send and can be sent again.
 */
class Mail_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `mails` add `datetime_send_failed` datetime NULL default NULL");
    $this->db->execute("alter table `mails` add `send_error` text NULL");
    $this->db->execute("alter table `mails` add index(`datetime_send_failed`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `mails` drop `datetime_send_failed`");
    $this->db->execute("alter table `mails` drop `send_error`");
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
