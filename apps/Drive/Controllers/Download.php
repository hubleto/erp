<?php

namespace Hubleto\App\Community\Drive\Controllers;

use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;
use Hubleto\App\Community\Drive\Services\Drive;

class Download extends \Hubleto\Erp\Controller
{

  public bool $requiresAuthenticatedUser = false;
  public bool $hideDefaultDesktop = true;

  public function render(): string
  {
    list($folderUid, $fileUid) = explode(":", $this->router()->urlParamAsString('f'));

    $drive = new Drive();
    $fileInfo = $drive->getFileInfo($folderUid, $fileUid);
    $fileExists = $drive->fileExists($folderUid, $fileUid);

    if (
      !$fileExists
      || ($this->authProvider()->getUserId() <= 0 && !$fileInfo['is_public'])
    ) {
      http_response_code(404);
      return '';
    }

    header("Content-Type: " . $fileInfo['mimeType']);
    header('Content-Length: ' . $fileInfo['size']);
    header("Pragma: no-cache");
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');

    return $drive->getFileContent($folderUid, $fileUid);

  }
}
