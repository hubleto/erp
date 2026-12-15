import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type AutomatActionEditorProps } from '@hubleto/apps/Automat/Components/FC/Interfaces';
import Field from '@hubleto/apps/Automat/Components/FC/Editors/Field';
import WorkflowStepTagInput from '@hubleto/apps/Automat/Components/FC/Inputs/WorkflowStepTagInput';

const componentName = 'SetWorkflowActionEditor';
const parentApp = 'Hubleto/App/Community/Workflow';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/**
 * Editor of arguments of the automat action Automats\Actions\SetWorkflow ("Move record to a workflow step").
 * Registered in Loader.tsx as 'WorkflowSetWorkflowActionEditor', named in `editorComponent` of the action
 * in Integrations/Automat.php. The step is selected with the workflow selector
 * and its tag is stored in the argument `tag`.
 */
const SetWorkflowActionEditor = (props: AutomatActionEditorProps) => {
  const args = props.value ?? {};

  return <Field
    title={T.translate('Workflow step')}
    hint={T.translate('Select the step. Its tag is stored in the action. The step is looked up in the workflow the record already uses.')}
  >
    <WorkflowStepTagInput
      value={args.tag ?? ''}
      readonly={props.readonly}
      onChange={(tag: string) => props.onChange({ ...args, tag: tag })}
    />
  </Field>;
}

export default SetWorkflowActionEditor;
