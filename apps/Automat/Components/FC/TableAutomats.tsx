import React from 'react'
import Translator from '@hubleto/react-ui/core/Translator';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormAutomat from './FormAutomat';
import AutomatRuleSummary, { recordModelLabel, isAutomatEnabled } from './AutomatRuleSummary';
import { TRIGGER_ON_MODEL_AFTER_UPDATE, parseRuleList } from './AutomatCatalog';

interface TableAutomatsProps extends TableProps {}

const componentName = 'TableAutomats'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

const TableAutomats = (props: TableAutomatsProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Automat'}
    baseUrlSlug='automats'
    view='cards'
    formModalProps={{type: 'right wide'}}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormAutomat {...table.getDefaultFormProps()}/>;
    }}
    renderCard={(table: TableMeta, record: any, cardIndex: number): React.JSX.Element => {
      const trigger: string = record.trigger ?? TRIGGER_ON_MODEL_AFTER_UPDATE;
      const conditions = parseRuleList(record.conditions);
      const actions = parseRuleList(record.actions);
      // shown only for triggers with a selectable record model, see describeTrigger()
      const recordModel = recordModelLabel(table.description?.columns?.model?.enumValues, record.model ?? '');

      return <div key={cardIndex} className='p-2 w-full'><button
        className='btn btn-transparent items-start w-full h-full shadow-sm'
        onClick={() => { table.openForm(record.id); }}
      >
        <div className='flex flex-col gap-2 p-2 w-full text-left font-normal'>
          <div className='flex gap-2 items-center'>
            <i className='fas fa-robot text-gray-400' />
            <b className='grow text-lg'>{record.name ?? ''}</b>
            <span className='badge' title={T.translate('Execution order')}>#{record.execution_order ?? ''}</span>
          </div>
          {record.description ? <div className='text-sm text-gray-500'>{record.description}</div> : null}
          {conditions.error || actions.error
            ? <div className='badge badge-danger'>{T.translate('Conditions or actions contain invalid JSON.')}</div>
            : <AutomatRuleSummary
              compact
              enabled={isAutomatEnabled(record.is_enabled)}
              trigger={trigger}
              recordModel={recordModel}
              conditions={conditions.items}
              actions={actions.items}
            />
          }
        </div>
      </button></div>;
    }}
    {...props}
  ></Table>
}

export default TableAutomats;
