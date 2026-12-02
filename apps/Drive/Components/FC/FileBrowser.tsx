import React, { Component, useState, useEffect, useCallback} from 'react'
import request from "@hubleto/react-ui/core/Request";
import { type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';
import Spinner from '@hubleto/react-ui/components/fc/Spinner';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import Translator from '@hubleto/react-ui/core/Translator';
import FormFile from './FormFile';
import { InputFactory } from '@hubleto/react-ui/core/InputFactory';
import FormCampaignScheduleRecipient from '@hubleto/apps/EmailMarketing/Components/FC/FormCampaignScheduleRecipient';

interface FileBrowserProps extends TableProps {
  fileUid?: string,
  path?: Array<any>,
  mode?: 'default' | 'select-file' | 'select-folder',
  onFileSelected?: (file: any) => void,
  onFolderSelected?: (folderUid: string) => void,
}

const componentName = 'FileBrowser'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Drive';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);


const FileBrowser = (props: FileBrowserProps) => {

  const [loadingData, setLoadingData] = useState(true);
  const [folderUid, setFolderUid] = useState('');
  const [folderContent, setFolderContent] = useState(null);
  const [path, setPath] = useState(props.path ?? []);
  const [showFolderProperties, setShowFolderProperties] = useState(0);
  const [showFileUpload, setShowFileUpload] = useState(false);
  const [showFileProperties, setShowFileProperties] = useState(0);

  useEffect(() => {
    setPath([]);
    setShowFolderProperties(0);
    loadData();
  }, [])

  useEffect(() => { loadData() }, [path]);

  const loadData = (): void => {
    setLoadingData(true);
    request.get(
      '',
      {
        route: 'drive/api/get-folder-content',
        folderUid: folderUid
      },
      (folderContent: any) => {
        setLoadingData(false);
        setFolderContent(folderContent);
      }
    );
  }

  const changeFolder = (newFolderUid: string, newPath: Array<string>) => {
    if (props.mode == 'select-folder') {
      if (props.onFolderSelected) props.onFolderSelected(newFolderUid);
    } else {
      const newState = {
        recordId: 0,
        folderUid: newFolderUid,
        path: newPath,
        showFolderProperties: 0,
      };

      window.history.pushState(newState, "", '?folderUid=' + newFolderUid);
      setFolderUid(newFolderUid);
      setPath(newPath);
      setShowFolderProperties(0);
    }
  }

  const createSubFolder = () => {
    setShowFolderProperties(-1);
  }

  const uploadFile = () => {
    setShowFileUpload(true);
  }

  const render = (): React.JSX.Element => {

    if (!folderContent) {
      return <Spinner></Spinner>;
    }

    return loadingData ? <Spinner /> : <>
      <div className="flex gap-2">
        <button
          className="btn btn-info text-xl dark:bg-blue-900 dark:text-blue-100 dark:border-blue-900"
          onClick={() => { changeFolder('', []); }}
        >
          <span className="icon"><i className="fas fa-home"></i></span>
        </button>

        {/* folder breadcrubs */}
        {path.map((item, index) => {
          const isLast = index == path.length - 1;

          return <button
            key={index}
            className={"btn text-xl " + (isLast ? "btn-info dark:bg-blue-900 dark:text-blue-100 dark:border-blue-900" : "btn-cancel dark:bg-gray-700 dark:text-gray-200")}
            onClick={() => {
              changeFolder(item.uid, [...path, item]);
            }}
          >
            <span className="text flex items-center gap-1">
              <span className="truncate max-w-[150px]">{item.name}</span>
              {isLast ? <i className='fa fa-chevron-down'></i> : <></>}
            </span>
          </button>;
        })}
        <button
          className="btn btn-transparent text-xl"
          onClick={() => { createSubFolder(); }}
        >
          <span className="icon"><i className="fas fa-plus"></i></span>
          <span className="text">{T.translate('Add folder')}</span>
        </button>
        <button
          className="btn btn-transparent text-xl"
          onClick={() => { uploadFile(); }}
        >
          <span className="icon"><i className="fas fa-plus"></i></span>
          <span className="text">{T.translate('Upload file')}</span>
        </button>
      </div>

      <div className="flex gap-2 mt-2">
        {folderContent.subFolders ? folderContent.subFolders.map((item, index) => {
          return <button
            key={index}
            className="relative btn btn-square w-32 btn-transparent"
            onClick={(e) => {
              changeFolder(item.uid, [...path, item]);
            }}
          >
            <span className="icon"><i className="fas fa-folder"></i></span>
            <div className="text line-clamp-2 w-full break-words">{item.name ?? ''}</div>
          </button>
        }) : null}


        {/* files */}
        {folderContent.files ? folderContent.files.map((item, index) => {
          return <button
            key={index}
            className="relative btn btn-square w-32 btn-transparent"
            onClick={(e) => {
              if (props.mode == 'select-file') {
                if (props.onFileSelected) {
                  props.onFileSelected(item);
                }
              } else {
                console.log('selected file', item);
                setShowFileProperties(item.id);
              }
            }}
          >
            <span className="icon"><i className="fas fa-file"></i></span>
            <div className="text line-clamp-2 w-full break-words">{item.name ?? ''}</div>
            {item.is_public ?
              <div className="text-xs text-yellow-800 p-1">{T.translate('Public')}</div>
            : null}
          </button>
        }) : null}
      </div>
      {showFolderProperties ?
        <Modal
          uid='create_sub_folder_modal'
          isOpen={true}
          type='right'
        >
          <Form
            uid='create_sub_folder_form'
            model='Hubleto/App/Community/Drive/Models/Folder'
            id={showFolderProperties}
            onAfterSaveRecord={(form, saveResponse, customSaveOptions) => {
              loadData();
              setShowFolderProperties(0)
            }}
            onClose={() => { setShowFolderProperties(0)}}
            onAfterDeleteRecord={() => {
              const secondLastIndex = path.length - 2;
              let item = path[secondLastIndex]
              let newPath: Array<any> = [];
              for (let i = 0; i <= secondLastIndex; i++) newPath.push(path[i]);
              changeFolder(item.uid, newPath);
              setShowFolderProperties(0);
            }}
          />
        </Modal>
      : null}
      {showFileUpload ?
        <Modal
          uid='upload_file_modal'
          isOpen={true}
          type='right'
        >
          <InputFactory
            description={{type: "file"}}
            disableHubletoDrive={true}
            uploadFolderUid={folderUid}
            onChange={() => {
              setShowFileUpload(false);
              loadData();
            }}
          />
        </Modal>
      : null}
      {showFileProperties ?
        <Modal
          uid='upload_file_modal'
          isOpen={true}
          type='right'
        >
          <FormFile
            id={showFileProperties}
            onClose={() => { setShowFileProperties(0); }}
          />
        </Modal>
      : null}
    </>
  }
 return render();
}

export default FileBrowser;