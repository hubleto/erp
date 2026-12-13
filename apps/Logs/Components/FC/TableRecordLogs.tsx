import React from 'react'
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormRecordLog from './FormRecordLog';

const componentName = 'TableRecordLogs'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Logs';

/** TableRecordLogs: logged creates, updates and deletes of records (read-only). */
const TableRecordLogs = (props: TableProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/RecordLog'}
    baseUrlSlug='logs/records'
    formModalProps={{type: 'right wide'}}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormRecordLog {...table.getDefaultFormProps()}/>;
    }}
    {...props}
  ></Table>
}

export default TableRecordLogs;
