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

  const [searchString, setSearchString] = useState('');
  const [folderUid, setFolderUid] = useState('');
  const [folderContent, setFolderContent] = useState(null);
  const [path, setPath] = useState(props.path ?? []);
  const [showFolderProperties, setShowFolderProperties] = useState(0);
  const [showFileUpload, setShowFileUpload] = useState(false);
  const [showFileProperties, setShowFileProperties] = useState(0);

  useEffect(() => {
    setPath([]);
    setShowFolderProperties(0);
  }, [])

  useEffect(() => { loadData() }, [folderUid, searchString]);

  const loadData = (): void => {
    setFolderContent(null);
    request.post(
      'drive/api/get-folder-content',
      {
        folderUid: folderUid,
        search: searchString,
      },
      {},
      (folderContent: any) => {
        setFolderContent(folderContent);
      }
    );
  }

  const changeFolder = (newFolderUid: string, newPath: Array<string>) => {
    const newState = {
      recordId: 0,
      folderUid: newFolderUid,
      path: newPath,
      showFolderProperties: 0,
    };

    window.history.pushState(newState, "", '?folderUid=' + newFolderUid);
    setFolderUid(newFolderUid);
    setPath(newPath);
    setShowFileProperties(0);
    setShowFolderProperties(0);
  }

  const createSubFolder = () => {
    setShowFileUpload(false);
    setShowFolderProperties(-1);
  }

  const uploadFile = () => {
    setShowFileUpload(true);
    setShowFolderProperties(0);
  }

  const render = (): React.JSX.Element => {

    return <>
      <div className="flex gap-2 justify-between">
        <div className='flex gap-2'>
          {/* folder breadcrumbs */}
          <button
            className="btn btn-info text-xl dark:bg-blue-900 dark:text-blue-100 dark:border-blue-900"
            onClick={() => { changeFolder('', []); }}
          >
            <span className="icon"><i className="fas fa-home"></i></span>
          </button>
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
              </span>
            </button>;
          })}
          <button
            className="btn btn-transparent text-xl dark:bg-blue-900 dark:text-blue-100 dark:border-blue-900"
            onClick={() => { changeFolder('', []); }}
          >
            <input
              type='text'
              placeholder='Search...'
              onChange={(e) => {
                setSearchString(e.currentTarget.value);
              }}
            ></input>
          </button>
        </div>
        {props.mode == 'select-file' || props.mode == 'select-folder' ? null :
          <div className='flex-dyn gap-2'>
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
        }
      </div>

      {folderContent ? <div className="flex flex-col gap-1 mt-2">
        {folderContent.subFolders.length + folderContent.files.length == 0 ?
          <div className='p-2'>
            This folder is empty.
            <a role="button" onClick={() => { createSubFolder(); }}>Create new folder</a>
            or
            <a role="button" onClick={() => { uploadFile(); }}>Upload file</a>
          </div>
        : null}

        {/* folders */}
        {folderContent.subFolders.map((item, index) => {
          return <button
            key={index}
            className="relative btn w-96 btn-transparent"
            onClick={(e) => {
              changeFolder(item.uid, [...path, item]);
            }}
          >
            <span className="icon"><i className="fas fa-folder"></i></span>
            <div className="text line-clamp-2 w-full break-words font-bold">{item.name ?? ''}</div>
          </button>
        })}

        {/* files */}
        {folderContent.files.map((item, index) => {
          return <button
            key={index}
            className="relative btn w-96 btn-transparent"
            onClick={(e) => {
              if (props.mode == 'select-file') {
                if (props.onFileSelected) {
                  props.onFileSelected(item);
                }
              } else {
                setShowFileProperties(item.id);
              }
            }}
          >
            <span className="icon"><i className="fa-regular fa-file"></i></span>
            <div className="text line-clamp-2 w-full break-words">{item.name ?? ''}</div>
            {item.is_public ?
              <div className="text-xs text-yellow-800 p-1" title={T.translate('Public')}><i className='fas fa-eye'></i></div>
            : null}
          </button>
        })}

        {props.mode == 'select-folder' ? 
          <button
            className='btn btn-add'
            onClick={() => {
              if (props.onFolderSelected) props.onFolderSelected(folderUid);
            }}
          >
            <span className='icon'><i className='fas fa-arrow-right'></i></span>
            <span className='text'>Select current folder</span>
          </button>
        : null}
      </div> : <div className='mt-2'><Spinner /></div>}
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
          type='centered small theme-secondary'
          title='Upload file'
          renderHeader={true}
          renderCloseButton={true}
          onClose={() => setShowFileUpload(false)}
        >
          <div className='m-2'>
            <InputFactory
              description={{type: "file"}}
              disableHubletoDrive={true}
              uploadFolderUid={folderUid}
              uploadButtonClass="btn-square text-2xl p-16 btn-primary-outline"
              onChange={() => {
                setShowFileUpload(false);
              }}
            />
          </div>
        </Modal>
      : null}
      {showFileProperties ?
        <Modal uid='upload_file_modal' type='right'>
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