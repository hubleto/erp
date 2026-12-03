import React, { useState, useEffect } from 'react'
import ImageUploading, { ImageType } from 'react-images-uploading';
import Input, { type InputProps, type InputMeta, InputMetaContext } from '@hubleto/react-ui/components/fc/Input'
import Translator from '@hubleto/react-ui/core/Translator';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import FileBrowser from './FileBrowser';
import request from '@hubleto/react-ui/core/Request';
import Spinner from '@hubleto/react-ui/components/fc/Spinner';
import LoaderBar from '@hubleto/react-ui/components/fc/LoaderBar';
import FormFile from './FormFile';

export interface FileInputProps extends InputProps {
  acceptType?: Array<string>,
  disableHubletoDrive?: boolean,
  uploadFolderUid?: string,
  uploadButtonClass?: string,
}

const componentName = 'InputFile'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Drive';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

export const ValueComponent = (props: FileInputProps) => {
  const input = React.useContext(InputMetaContext);

  const [fileInfo, setFileInfo] = useState(null);
  const [showFileProperties, setShowFileProperties] = useState(false);

  useEffect(() => { loadFileInfo(); }, [input.value]);

  const loadFileInfo = (): void => {
    setFileInfo(null);
    request.post(
      'drive/api/get-file-info',
      {
        path: input.value
      },
      {},
      (fileInfo: any) => {
        setFileInfo(fileInfo);
      }
    );
  }

  const fileInfoFormatted = fileInfo
    ? <>
      <span className="icon">
        <i className={fileInfo.isDrive ? "fas fa-folder-open" : "fas fa-up-right-from-square"}></i>
      </span>
      <span className="text gap-2">
        <div>{fileInfo.name}</div>
        <div className='text-xs text-gray-600'>{fileInfo.mimeType} {Math.round((fileInfo.size ?? 0) * 100 / 1024) / 100} kB</div>
      </span>
    </> : <div className='p-1'><Spinner size='xs' /></div>
  ;

  return <>
    {fileInfo && fileInfo.id ?
      <button
        onClick={() => setShowFileProperties(fileInfo.id)}
        className="btn btn-primary-outline btn-small"
      >
        {fileInfoFormatted}
      </button>
    : <a
        href={fileInfo?.downloadUrl ?? "#"}
        target="_blank"
        className="btn btn-primary-outline btn-small"
      >
        {fileInfoFormatted}
      </a>
    }
    {showFileProperties ?
      <Modal uid='upload_file_modal' type='right'>
        <FormFile
          id={showFileProperties}
          onClose={() => { setShowFileProperties(0); }}
        />
      </Modal>
    : null}
  </>;
}

export const InputComponent = (props: FileInputProps) => {
  const input = React.useContext(InputMetaContext);
  const hasValue = input.value != null && input.value != '';

  const [uploadedFile, setUploadedFile] = useState(null);
  const [uploadedFileName, setUploadedFileName] = useState(null);
  const [showUploadButtons, setShowUploadButtons] = useState(!hasValue);
  const [selectedFolderUid, setSelectedFolderUid] = useState(props.uploadFolderUid);
  const [selectFolder, setSelectFolder] = useState(false);
  const [selectFile, setSelectFile] = useState(false);
  const [uploadingFile, setUploadingFile] = useState(false);

  useEffect(() => {
    if (uploadedFile && typeof selectedFolderUid === 'string') {
      const newValue = {
        changed: true,
        folderUid: selectedFolderUid,
        fileName: uploadedFile.file.name ?? '',
        fileData: uploadedFile.fileData ?? '',
        fileSize: parseInt(uploadedFile.file.size) ?? 0,
      };

      setUploadingFile(true);

      request.post(
        'drive/api/upload-file',
        {
          folderUid: selectedFolderUid,
          fileName: newValue.fileName,
          fileData: newValue.fileData,
        },
        {},
        (result: any) => {
          setUploadingFile(false);
          setUploadedFile(null);
          setSelectedFolderUid('');
          setSelectFolder(false);
          input.changeValue(result.filePath);
        }
      )
    } else if (uploadedFile) {
      setSelectedFolderUid(null);
      setSelectFolder(true);
      setUploadedFileName(uploadedFile.file.name);
    }
  }, [uploadedFile, selectedFolderUid])

  const uploadButtons = <>
    <ImageUploading
      value={input.value && input.value.fileData != null
        ? [input.value]
        : []
      }
      onChange={(files: Array<ImageType>, addUpdateIndex: any) => {
        setUploadedFile(files[0]);
      }}
      maxNumber={1}
      dataURLKey="fileData"
      acceptType={props.acceptType ?? []}
      allowNonImageType={true}
    >
      {({
        imageList,
        onImageUpload,
        onImageUpdate,
        onImageRemove,
        isDragging,
        dragProps,
      }) => (
        <div className="upload__image-wrapper">
          <button
            className={"btn btn-small btn-transparent " + (props.uploadButtonClass ?? "")}
            style={isDragging ? { color: 'red' } : undefined}
            onClick={onImageUpload}
            {...dragProps}
          >
            <span className="icon"><i className="fas fa-upload"></i></span>
            <span className="text">{T.translate('Upload')}</span>
          </button>
        </div>
      )}
    </ImageUploading>
    {props.disableHubletoDrive ? null : <div>
      <button
        className="btn btn-small btn-transparent"
        onClick={() => { setSelectFile(true); }}
      >
        <span className="icon"><i className="fas fa-folder-open"></i></span>
        <span className="text">{T.translate('Find on drive')}</span>
      </button>
    </div>}
  </>;

  const hubletoDriveTitle = <div className='flex gap-4 items-center'><i className='fas fa-folder-open'></i><span>Hubleto drive</span></div>;

  return uploadingFile ? <div className='block text-center m-4'><Spinner /></div> : <div className='flex-dyn gap-2'>
    {hasValue ? <ValueComponent {...props} /> : null}
    {input.readonly ? null : (showUploadButtons ? uploadButtons :
      <button
        className='btn btn-transparent'
        onClick={() => setShowUploadButtons(true)}
      >
        <span className='icon'><i className='fas fa-ellipsis'></i></span>
      </button>
    )}
    {selectFolder ?
      <Modal
        uid='select_folder_modal'
        type='centered'
        title={hubletoDriveTitle}
        renderHeader={true}
        renderCloseButton={true}
        onClose={() => setSelectFolder(false)}
      >
        <div className='alert alert-info mb-2'>
          <div>Select folder to save <b>{uploadedFileName}</b> to.</div>
        </div>
        <FileBrowser
          mode='select-folder'
          onFolderSelected={(folderUid: string) => {
            setSelectedFolderUid(folderUid);
            setSelectFolder(false);
          }}
        />
      </Modal>
    : null}
    {selectFile ? 
      <Modal
        uid='select_file_modal'
        type='centered'
        title={hubletoDriveTitle}
        renderHeader={true}
        renderCloseButton={true}
        onClose={() => setSelectFile(false)}
      >
        <div className='alert alert-info mb-2'>
          Select file
        </div>
        <FileBrowser
          mode='select-file'
          onFileSelected={(file) => {
            input.changeValue(file.path);
            setSelectFile(false);
          }}
        />
      </Modal>
    : null}
  </div>;
};

export const FileInput = (props: FileInputProps) => {
  return <Input
    inputClassName='varchar'
    isInitialized={props.description?.autocomplete ? false : true}
    renderValueComponent={(input: InputMeta) => <ValueComponent {...props} />}
    renderInputComponent={(input: InputMeta) => <InputComponent {...props} />}
    {...props}
  />;
};

export default FileInput;