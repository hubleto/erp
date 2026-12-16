import React from 'react'
import Translator from '@hubleto/react-ui/core/Translator';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormPermission from './FormPermission';

interface TablePermissionsProps extends TableProps {
  // Delete or change, if your table shall be filterable
  // by some field. Check prepareReadQuery() in model's
  // record manager if appropriate filtering is applied.
  idKey?: number,
}

const componentName = 'TablePermissions'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Api';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

const TablePermissions = (props: TablePermissionsProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Permission'}
    endpointParams={{idKey: props.idKey}}
    baseUrlSlug='api/permissions'
    view='cards'
    formModalProps={{type: 'right wide'}}
    formDefaultValues={{id_key: props.idKey}}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormPermission {...table.getDefaultFormProps()}/>;
    }}
    renderCard={(table: TableMeta, record: any, cardIndex: number): React.JSX.Element => {
      const app: string = record.app ?? '';
      const isAllControllers: boolean = record.controller == '*';

      return <div key={cardIndex} className='p-2 md:w-1/2'><button
        className='btn btn-transparent items-start w-full shadow-sm'
        onClick={() => { table.openForm(record.id); }}
      >
        <span className='icon'>
          <i className={'fas ' + (isAllControllers ? 'fa-asterisk' : 'fa-plug') + ' text-2xl m-2'}></i>
        </span>
        <span className='text flex-col text-left'>
          <b>{app.split('\\').pop()}</b>
          <span className='text-xs text-gray-500'>{app}</span>
          <span>{isAllControllers ? T.translate('All API controllers of the app') : record.controller}</span>
        </span>
      </button></div>;
    }}
    {...props}
  ></Table>
}

export default TablePermissions;
