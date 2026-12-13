import App from '@hubleto/react-ui/core/App'
import TableAutomats from "./Components/FC/TableAutomats"
import TableLogs from "./Components/FC/TableLogs"

class Automat extends App {
  init() {
    super.init();

    // register react components
    globalThis.hubleto.registerReactComponent('AutomatTableAutomats', TableAutomats);
    globalThis.hubleto.registerReactComponent('AutomatTableLogs', TableLogs);
  }
}

// register app
globalThis.hubleto.registerApp('Hubleto/App/Community/Automat', new Automat());
