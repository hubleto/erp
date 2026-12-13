import React from 'react'
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';

const componentName = 'TableRequestLogs'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Logs';

/** TableRequestLogs: logged requests (read-only). */
const TableRequestLogs = (props: TableProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/RequestLog'}
    baseUrlSlug='logs/requests'
    formModalProps={{type: 'right wide'}}
    {...props}
  ></Table>
}

export default TableRequestLogs;
