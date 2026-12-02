import React, { useState, useEffect } from 'react'
import ImageUploading, { ImageType } from 'react-images-uploading';
import Input, { type InputProps, type InputMeta, InputMetaContext } from '@hubleto/react-ui/components/fc/Input'
import Translator from '@hubleto/react-ui/core/Translator';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import FileBrowser from './FileBrowser';
import request from '@hubleto/react-ui/core/Request';
import Spinner from '@hubleto/react-ui/components/fc/Spinner';
import LoaderBar from '@hubleto/react-ui/components/fc/LoaderBar';

export interface FileInputProps extends InputProps {
  acceptType?: Array<string>,
  disableHubletoDrive?: boolean,
  uploadFolderUid?: string,
  uploadButtonClass?: string,
}

const componentName = 'InputFile'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Drive';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

const getFileUrl = (input: any): string => {
  if (input.value) {
    if (input.value.fileData) {
      return input.value.fileData;
    } else {
      return globalThis.hubleto.config.uploadUrl + '/' + input.value;
    }
  } else {
    return '';
  }
}

const getFileName = (input: any): string => {
  let filename = '';
  if (input.value.fileName) {
    filename = input.value.fileName;
  } else if (input.value) {
    filename = input.value;
  }
  return filename.split(/[\/]/).pop();
}

const getFileSize = (input: any): number => {
  if (input.value.fileSize) {
    return input.value.fileSize;
  } else {
    return 0;
  }
}

export const ValueComponent = (props: FileInputProps) => {
  const input = React.useContext(InputMetaContext);

  const [fileInfo, setFileInfo] = useState(null);

  useEffect(() => { loadFileInfo(); }, [])

  const loadFileInfo = (): void => {
    request.post(
      'drive/api/get-file-info',
      {
        file: input.value
      },
      {},
      (fileInfo: any) => {
        setFileInfo(fileInfo);
      }
    );
  }

  return <a
    href={fileInfo?.downloadUrl ?? '#'}
    target='_blank'
    onClick={(e) => { e.stopPropagation(); }}
    className="btn btn-primary-outline btn-small"
  >
    {fileInfo ? 
      <span className="text flex-col">
        <div>{fileInfo.name}</div>
        <div>{fileInfo.mimeType} {Math.round((fileInfo.size ?? 0) * 100 / 1024) / 100} kB</div>
      </span>
    : <LoaderBar />}
  </a>;
}

export const InputComponent = (props: FileInputProps) => {
  const input = React.useContext(InputMetaContext);

  const [uploadedFile, setUploadedFile] = useState(null);
  const [selectedFolderUid, setSelectedFolderUid] = useState(props.uploadFolderUid);
  const [selectFolder, setSelectFolder] = useState(false);
  const [selectFile, setSelectFile] = useState(false);
  const [uploadingFile, setUploadingFile] = useState(false);

  const onFileChange = (input: any, files: Array<any>) => {
    setUploadedFile(files[0]);
    if (selectedFolderUid === null) setSelectFolder(true);
  };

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
          input.changeValue(newValue);
        }
      )
    }
  }, [uploadedFile, selectedFolderUid])

  return uploadingFile ? <div className='block text-center m-4'><Spinner /></div> : <div className='flex flex-col gap-2'>
    {input.value ? <ValueComponent {...props} /> : null}
    {input.readonly ? null : <>
      <ImageUploading
        value={input.value && input.value.fileData != null
          ? [input.value]
          : []
        }
        onChange={(files: Array<ImageType>, addUpdateIndex: any) => onFileChange(input, files)}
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
      {props.disableHubletoDrive ? null : <>
        <button
          className="btn btn-small btn-transparent"
          onClick={() => { setSelectFile(true); }}
        >
          <span className="icon"><i className="fas fa-database"></i></span>
          <span className="text">{T.translate('Find on Hubleto drive')}</span>
        </button>
      </>}
      {selectFolder ?
        <Modal
          uid='select_folder_modal'
          isOpen={true}
          type='centered'
        >
          <FileBrowser
            mode='select-folder'
            onFolderSelected={(folderUid: string) => {
              setSelectedFolderUid(folderUid);
              console.log('selected folder', folderUid);
            }}
          />
        </Modal>
      : null}
      {selectFile ? 
        <Modal
          uid='select_file_modal'
          isOpen={true}
          type='centered'
        >
          <FileBrowser
            mode='select-file'
            onFileSelected={(file) => {
              // const newValue = {
              //   changed: true,
              //   fileName: file ? file.file.name : null,
              //   fileData: file ? file.fileData : null,
              //   fileSize: file ? (parseInt(file.file.size) ?? 0) : null,
              // };

              // input.changeValue(newValue);
              console.log('selected file', file);
            }}
          />
        </Modal>
      : null}
    </>}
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