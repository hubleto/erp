<?php

namespace Hubleto\App\Community\Drive\Controllers\Api;

use Exception;
use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;
use Hubleto\App\Community\Drive\Services\Drive;
use Hubleto\Framework\Helper;

class UploadFile extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'folderUid' => ['type' => 'string', 'description' => 'UID of the folder to upload the file to.'],
    'fileName' => ['type' => 'string', 'required' => true, 'description' => 'Name of the file.'],
    'fileData' => ['type' => 'string', 'required' => true, 'description' => 'Content of the file, as it is or as a base64 data URL (data:...;base64,...).'],
  ];

  public function renderJson(): array
  {
    $folderUid = $this->router()->urlParamAsString('folderUid');
    $fileName = $this->router()->urlParamAsString('fileName');
    $fileData = $this->router()->urlParamAsString('fileData');

    if (empty($fileName)) throw new Exception('Filename must not be empty.');
    if (empty($fileData)) throw new Exception('File content must not be empty.');

    if (preg_match('/data:.*;base64,/', $fileData, $m)) {
      $fileData = base64_decode(substr($fileData, strlen($m[0])));
    }

    $drive = new Drive();
    $fileUid = $drive->saveFile($folderUid, $fileName, $fileData);
    $file = $drive->getFileInfo($folderUid, $fileUid);

    return [
      "folderUid" => $folderUid,
      "fileUid" => $fileUid,
      "filePath" => $file['path'] ?? '',
      "fileName" => $fileName,
      "fileSize" => strlen($fileData),
      "success" => true,
    ];
  }
}
