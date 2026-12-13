import React from 'react'
import Translator from '@hubleto/react-ui/core/Translator';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormLog from './FormLog';

interface TableLogsProps extends TableProps {
  idAutomat?: number,
}

const componentName = 'TableLogs'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

const TableLogs = (props: TableLogsProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Log'}
    endpointParams={{idAutomat: props.idAutomat}}
    baseUrlSlug='automats/logs'
    formModalProps={{type: 'right wide'}}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormLog {...table.getDefaultFormProps()}/>;
    }}
    {...props}
  ></Table>
}

export default TableLogs;
