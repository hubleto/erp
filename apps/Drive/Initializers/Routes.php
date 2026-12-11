<?php

namespace Hubleto\App\Community\Drive\Initializers;

use Hubleto\App\Community\Drive\Controllers;

/**
 * Routes of the Drive app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Drive app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('drive/files', Controllers\Files::class);

    $this->router()->get([
      '/^drive\/api\/get-file-info\/?$/' => Controllers\Api\GetFileInfo::class,
      '/^drive\/api\/upload-file\/?$/' => Controllers\Api\UploadFile::class,
      '/^drive\/api\/get-folder-content\/?$/' => Controllers\Api\GetFolderContent::class,
      '/^drive\/download\/?$/' => Controllers\Download::class,
      '/^drive\/?$/' => Controllers\Home::class,
    ]);
  }

}
