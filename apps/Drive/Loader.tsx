import App from '@hubleto/react-ui/core/App'
import TableFiles from "./Components/FC/TableFiles"
import FileBrowser from "./Components/FC/FileBrowser"
import InputCustomizer from '@hubleto/react-ui/core/InputCustomizer';
import FileInput from './Components/FC/InputFile';

class DocumentsApp extends App {
  init() {
    super.init();

    // register react components
    globalThis.hubleto.registerReactComponent('DriveFileBrowser', FileBrowser);
    globalThis.hubleto.registerReactComponent('DocumentsTableFiles', TableFiles);

    InputCustomizer.setRendererForType('file', (inputProps: any) => <FileInput {...inputProps} />);
  }
}

// register app
globalThis.hubleto.registerApp('Hubleto/App/Community/Drive', new DocumentsApp());
