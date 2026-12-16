<?php

namespace Hubleto\App\Community\Drive\Controllers\Api;

use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Services\Drive;

class GetFileInfo extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'path' => ['type' => 'string', 'required' => true, 'description' => 'Path of the file.'],
  ];

  public function renderJson(): array
  {
    $path = $this->router()->urlParamAsString('path');

    if (str_starts_with($path, '.drive')) {
      $mFile = $this->getModel(File::class);
      $file = $mFile->record->with('FOLDER')->where('path', $path)->first();

      $folderUid = $file->FOLDER->uid ?? '';
      $fileUid = $file->uid ?? '';

      $drive = new Drive();
      $fileInfoRaw = $drive->getFileInfo($folderUid, $fileUid);

      $fileInfo = [
        "isDrive" => true,
        "id" => $file->id ?? 0,
        "uid" => $fileInfoRaw['uid'],
        "name" => $fileInfoRaw['name'],
        "size" => $fileInfoRaw['size'],
        "mimeType" => $fileInfoRaw['mimeType'],
        "downloadUrl" => $fileInfoRaw['downloadUrl'],
      ];
    } else {
      $filePath = $this->env()->uploadFolder . DIRECTORY_SEPARATOR . $path;
      $pathinfo = pathinfo($filePath);

      $fileInfo = [
        'isDrive' => false,
        'id' => 0,
        'uid' => '',
        'name' => $pathinfo['basename'],
        'size' => @filesize($filePath),
        'mimeType' => @mime_content_type($filePath),
        'downloadUrl' => $this->env()->uploadUrl . '/' . $path,
      ];
    }

    return $fileInfo;
  }
}
