<?php

namespace Hubleto\App\Community\Documents\Initializers;

use Hubleto\App\Community\Documents\Controllers;

/**
 * Routes of the Documents app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Documents app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^documents\/api\/get-folder-content\/?$/' => Controllers\Api\GetFolderContent::class,
      '/^documents\/api\/get-preview-html\/?$/' => Controllers\Api\GetPreviewHtml::class,
      '/^documents\/api\/get-preview-vars\/?$/' => Controllers\Api\GetPreviewVars::class,
      '/^documents\/api\/generate-pdf\/?$/' => Controllers\Api\GeneratePdf::class,

      '/^documents\/?$/' => Controllers\Documents::class,

      '/^documents\/files\/?$/' => Controllers\FileBrowser::class,
      '/^documents\/files\/list\/?$/' => Controllers\Files::class,
      '/^documents\/files\/download\/?$/' => Controllers\DownloadFile::class,

      '/^documents(\/(?<recordId>\d+))?\/?$/' => Controllers\Documents::class,
      '/^documents\/add\/?$/' => ['controller' => Controllers\Documents::class, 'vars' => ['recordId' => -1]],

      '/^documents\/review-results(\/(?<recordId>\d+))?\/?$/' => Controllers\ReviewResults::class,
      '/^documents\/review-results\/add\/?$/' => ['controller' => Controllers\ReviewResults::class, 'vars' => ['recordId' => -1]],

      '/^documents\/versions(\/(?<recordId>\d+))?\/?$/' => Controllers\Versions::class,
      '/^documents\/versions\/add\/?$/' => ['controller' => Controllers\Versions::class, 'vars' => ['recordId' => -1]],

      '/^documents\/reviews(\/(?<recordId>\d+))?\/?$/' => Controllers\Reviews::class,
      '/^documents\/reviews\/add\/?$/' => ['controller' => Controllers\Reviews::class, 'vars' => ['recordId' => -1]],

      '/^documents\/folders(\/(?<recordId>\d+))?\/?$/' => Controllers\Folders::class,
      '/^documents\/folders\/add\/?$/' => ['controller' => Controllers\Folders::class, 'vars' => ['recordId' => -1]],

      '/^documents\/templates(\/(?<recordId>\d+))?\/?$/' => Controllers\Templates::class,
      '/^documents\/templates\/add\/?$/' => ['controller' => Controllers\Templates::class, 'vars' => ['recordId' => -1]],
    ]);
  }

}
