import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';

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
 * The workflow and then its step are selected from buttons. The tag of the selected step is stored as the value. A step without a tag cannot be used in automats,
 * so a warning is shown and the value is cleared.
 */
const WorkflowStepTagInput = (props: { value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const value = props.value ? String(props.value) : '';
  const [workflows, setWorkflows] = React.useState<any>(null);
  const [error, setError] = React.useState<string>('');
  const [selection, setSelection] = React.useState<WorkflowStepSelection | null>(null);
  const [changeWorkflow, setChangeWorkflow] = React.useState<boolean>(false);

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

  const idWorkflow = selection?.idWorkflow ?? 0;
  const steps = workflows[idWorkflow]?.STEPS ?? [];
  const selectedStep = selection?.step ?? null;
  const stepWithoutTag = selectedStep && !selectedStep.tag;
  const tagNotFound = value != '' && !findStepByTag(workflows, value);

  const selectWorkflow = (newIdWorkflow: number) => {
    setSelection({ idWorkflow: newIdWorkflow, idWorkflowStep: 0, step: null });
    setChangeWorkflow(false);
  };

  const selectStep = (step: any) => {
    if (props.readonly) return;
    setSelection({ idWorkflow: idWorkflow, idWorkflowStep: Number(step.id), step: step });
    props.onChange(step.tag ? String(step.tag) : '');
  };

  return <div className='flex flex-col gap-1 w-full'>
    {idWorkflow <= 0 || changeWorkflow
      ? (props.readonly ? null : <div className='flex flex-wrap gap-1'>
        {Object.keys(workflows).map((id: string) => <button
          key={id}
          className={'btn btn-small ' + (Number(id) == idWorkflow ? 'btn-primary' : 'btn-transparent')}
          onClick={() => selectWorkflow(Number(id))}
        >
          <span className='text'>{workflows[id]?.name}</span>
        </button>)}
      </div>)
      : <div className='flex flex-col items-start'>
        <div>
          {steps.map((s: any) => <button
            key={s.id}
            onClick={() => selectStep(s)}
            className={'btn btn-small ' + (s.id == selection?.idWorkflowStep ? 'btn-primary' : 'btn-transparent') + ' border-none rounded-none'}
          >
            <div
              className='icon p-0'
              style={{
                borderTop: '1em solid transparent',
                borderBottom: '1em solid transparent',
                borderLeft: '1em solid ' + s.color,
              }}
            ></div>
            <div className='text'>{s.name}</div>
          </button>)}
        </div>
        {props.readonly ? null : <a href='#' className='text-xs' onClick={(e) => { e.preventDefault(); setChangeWorkflow(true); }}>
          {t('Change workflow')}
        </a>}
      </div>
    }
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
