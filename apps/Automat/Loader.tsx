import App from '@hubleto/react-ui/core/App'
import TableAutomats from "./Components/FC/TableAutomats"

class Automat extends App {
  init() {
    super.init();

    // register react components
    globalThis.hubleto.registerReactComponent('AutomatTableAutomats', TableAutomats);
  }
}

// register app
globalThis.hubleto.registerApp('Hubleto/App/Community/Automat', new Automat());
