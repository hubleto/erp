<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * API keys: adds the binding of a key to an OAuth client (`oauth_client_id`) and a required scope (`oauth_required_scope`),
 * used when OAuth is configured (see Auth app, Services\OAuthTokenValidator).
 * Deletes the settings of the previous OAuth implementation (outbound client credentials, including the stored client secret).
 */
class Key_0003 extends Migration
{

  /**
   * Adds the columns `oauth_client_id` and `oauth_required_scope`, and deletes the obsolete settings.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_keys', 'oauth_client_id', 'varchar(255) NULL default NULL', after: 'id_on_behalf_of_user');
    $this->addColumn('api_keys', 'oauth_required_scope', 'varchar(255) NULL default NULL', after: 'oauth_client_id');
  }

  /**
   * Drops the columns `oauth_client_id` and `oauth_required_scope`. The deleted settings are not restored.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('api_keys', 'oauth_required_scope');
    $this->dropColumn('api_keys', 'oauth_client_id');
  }

  /**
   * No foreign keys.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
  }

  /**
   * No foreign keys.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
  }
}
