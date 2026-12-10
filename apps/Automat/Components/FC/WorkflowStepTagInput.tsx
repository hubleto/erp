import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';
import ErpWorkflowSelector from '@hubleto/react-ui/components/cc/ErpWorkflowSelector';

const componentName = 'WorkflowStepTagInput';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

interface WorkflowStepSelection {
  idWorkflow: number,
  idWorkflowStep: number,
  /** The selected step (with `name` and `tag`), or null if no step is selected. */
  step: any,
}

let pendingWorkflowsRequest: Promise<any> | null = null;

/** Loads workflows with their steps ({ idWorkflow: { name, STEPS: [...] } }). Shared by all inputs on the page. */
const loadWorkflows = (): Promise<any> => {
  if (!pendingWorkflowsRequest) {
    pendingWorkflowsRequest = new Promise((resolve, reject) => {
      request.post('workflow/api/get-workflows', {}, {},
        (data: any) => {
          if (data?.status == 'success') {
            resolve(data.workflows ?? {});
          } else {
            pendingWorkflowsRequest = null; // allow retry
            reject(new Error(String(data?.message ?? 'Failed to load workflows.')));
          }
        },
        (err: any) => {
          pendingWorkflowsRequest = null; // allow retry
          reject(err);
        }
      );
    });
  }
  return pendingWorkflowsRequest;
};

/** Finds the first step with the given tag in any workflow. */
const findStepByTag = (workflows: any, tag: string): WorkflowStepSelection | null => {
  if (!workflows || !tag) return null;
  for (const idWorkflow of Object.keys(workflows)) {
    const step = (workflows[idWorkflow]?.STEPS ?? []).find((s: any) => s.tag == tag);
    if (step) return { idWorkflow: Number(idWorkflow), idWorkflowStep: Number(step.id), step: step };
  }
  return null;
};

/**
 * Input for a tag of a workflow step (argument type 'workflowStepTag').
 *
 * The step is selected with ErpWorkflowSelector, the same selector as in forms of records with a workflow.
 * The tag of the selected step is stored as the value. A step without a tag cannot be used in automats,
 * so a warning is shown and the value is cleared.
 */
const WorkflowStepTagInput = (props: { value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const value = props.value ? String(props.value) : '';
  const [workflows, setWorkflows] = React.useState<any>(null);
  const [error, setError] = React.useState<string>('');
  const [selection, setSelection] = React.useState<WorkflowStepSelection | null>(null);

  React.useEffect(() => {
    let cancelled = false;
    loadWorkflows().then(
      (data: any) => { if (!cancelled) setWorkflows(data); },
      (err: any) => { if (!cancelled) setError(String(err?.message ?? 'Failed to load workflows.')); }
    );
    return () => { cancelled = true; };
  }, []);

  // Shows the step of the stored tag (also when the value is changed elsewhere, e.g. in the JSON editor).
  React.useEffect(() => {
    if (!workflows) return;
    if ((selection?.step?.tag ?? '') == value) return;
    const found = findStepByTag(workflows, value);
    if (found) setSelection(found);
    else setSelection(selection ? { ...selection, idWorkflowStep: 0, step: null } : null);
  }, [value, workflows]);

  if (error) {
    return <div className='flex flex-col gap-1 w-full'>
      <input type='text' value={value} disabled={props.readonly} onChange={(e) => props.onChange(e.currentTarget.value)} />
      <div className='text-sm text-red-600'>{t('Workflows could not be loaded')}: {error}</div>
    </div>;
  }

  if (!workflows) return <div className='text-sm text-gray-500'>{t('Loading workflows...')}</div>;

  // ErpWorkflowSelector works with a parent form (FormExtended). This adapter provides the record
  // with the selected workflow and step and receives changes made in the selector.
  const parentForm = {
    state: {
      record: {
        id: 0,
        id_workflow: selection?.idWorkflow ?? 0,
        id_workflow_step: selection?.idWorkflowStep ?? 0,
      },
    },
    props: { model: '' },
    setRecord: () => {},
    updateRecord: (changes: any, callback?: () => void) => {
      // Workflow changed in the selector. Records with WORKFLOW_HISTORY are only reloads of the history.
      if (changes && changes.id_workflow !== undefined && changes.WORKFLOW_HISTORY === undefined) {
        setSelection({ idWorkflow: Number(changes.id_workflow), idWorkflowStep: 0, step: null });
      }
      if (callback) callback();
    },
  };

  const selectedStep = selection?.step ?? null;
  const stepWithoutTag = selectedStep && !selectedStep.tag;
  const tagNotFound = value != '' && !findStepByTag(workflows, value);

  return <div className='flex flex-col gap-1 w-full'>
    <ErpWorkflowSelector
      parentForm={parentForm}
      readonly={props.readonly}
      onWorkflowStepChange={(idWorkflowStep: number, step: any) => {
        setSelection({ idWorkflow: Number(step?.id_workflow ?? selection?.idWorkflow ?? 0), idWorkflowStep: Number(idWorkflowStep), step: step });
        props.onChange(step?.tag ? String(step.tag) : '');
      }}
    />
    <div className='flex gap-2 items-center text-sm'>
      {value
        ? <span className='text-gray-500'>{t('Tag')}: <code>{value}</code></span>
        : (stepWithoutTag ? null : <span className='text-gray-500'>{t('No step selected.')}</span>)
      }
      {value && !props.readonly ? <button
        className='btn btn-transparent btn-small'
        onClick={() => {
          setSelection(selection ? { ...selection, idWorkflowStep: 0, step: null } : null);
          props.onChange('');
        }}
      >
        <span className='icon'><i className='fas fa-xmark' /></span>
        <span className='text'>{t('Clear')}</span>
      </button> : null}
    </div>
    {stepWithoutTag ? <div className='alert alert-warning'>
      {t('The step')} "{selectedStep.name}" {t('has no tag, so it cannot be used in automats. Set a tag for this step in Settings > Workflows, or select another step.')}
    </div> : null}
    {tagNotFound ? <div className='alert alert-warning'>
      {t('No workflow step has the tag')} "{value}". {t('Select another step or set this tag for a step in Settings > Workflows.')}
    </div> : null}
  </div>;
}

export default WorkflowStepTagInput;
