import App from '@hubleto/react-ui/core/App'
import TableWorkflows from "./Components/FC/TableWorkflows"
import TableWorkflowSteps from "./Components/FC/TableWorkflowSteps"
import SetWorkflowActionEditor from "./Components/FC/SetWorkflowActionEditor"

class Workflow extends App {
  init() {
    super.init();

    // register react components
    globalThis.hubleto.registerReactComponent('WorkflowTableWorkflows', TableWorkflows);
    globalThis.hubleto.registerReactComponent('WorkflowTableWorkflowSteps', TableWorkflowSteps);
    // editor of the automat action SetWorkflow, see `editorComponent` in Integrations/Automat.php
    globalThis.hubleto.registerReactComponent('WorkflowSetWorkflowActionEditor', SetWorkflowActionEditor);
  }
}

// register app
globalThis.hubleto.registerApp('Hubleto/App/Enterprise/Workflow', new Workflow());



