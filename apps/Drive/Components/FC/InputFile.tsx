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

  return <>
    <button
      onClick={() => setShowFileProperties(fileInfo.id)}
      className="btn btn-primary-outline btn-small"
    >
      {fileInfo ? 
        <span className="text gap-2">
          <div>{fileInfo.name}</div>
          <div className='text-xs text-gray-600'>{fileInfo.mimeType} {Math.round((fileInfo.size ?? 0) * 100 / 1024) / 100} kB</div>
        </span>
      : <div className='p-1'><Spinner size='xs' /></div>}
    </button>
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
  const [showUploadButtons, setShowUploadButtons] = useState(!hasValue);
  const [selectedFolderUid, setSelectedFolderUid] = useState(props.uploadFolderUid);
  const [selectFolder, setSelectFolder] = useState(false);
  const [selectFile, setSelectFile] = useState(false);
  const [uploadingFile, setUploadingFile] = useState(false);

  useEffect(() => {
    if (uploadedFile && selectedFolderUid !== null) {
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
    }
  }, [uploadedFile, selectedFolderUid])

  const uploadButtons = <>
    <ImageUploading
      value={input.value && input.value.fileData != null
        ? [input.value]
        : []
      }
      onChange={(files: Array<ImageType>, addUpdateIndex: any) => {
        setSelectedFolderUid(null);
        setUploadedFile(files[0]);
        setSelectFolder(true);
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
            <span className="text">{T.translate('Upload from your computer')}</span>
          </button>
        </div>
      )}
    </ImageUploading>
    {props.disableHubletoDrive ? null : <div>
      <button
        className="btn btn-small btn-transparent"
        onClick={() => { setSelectFile(true); }}
      >
        <span className="icon"><i className="fas fa-database"></i></span>
        <span className="text">{T.translate('Find on Hubleto drive')}</span>
      </button>
    </div>}
  </>;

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
        title={<div className='flex gap-2 items-center'><i className='fas fa-database'></i><span>Select folder</span></div>}
        renderHeader={true}
        renderCloseButton={true}
        onClose={() => setSelectFolder(false)}
      >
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
        title={<div className='flex gap-2 items-center'><i className='fas fa-database'></i><span>Select file</span></div>}
        renderHeader={true}
        renderCloseButton={true}
        onClose={() => setSelectFile(false)}
      >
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