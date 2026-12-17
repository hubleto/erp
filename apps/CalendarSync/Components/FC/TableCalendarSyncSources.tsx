import React from 'react';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormCalendarSyncSource from './FormCalendarSyncSource';

interface TableCalendarSyncSourcesProps extends TableProps {}

const componentName = 'TableCalendarSyncSources'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/CalendarSync';

/** Calendar sources (Google calendars, ICS urls) synchronized to the Calendar app. */
const TableCalendarSyncSources = (props: TableCalendarSyncSourcesProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Source'}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormCalendarSyncSource {...table.getDefaultFormProps()}/>;
    }}
    {...props}
  ></Table>;
}

export default TableCalendarSyncSources;
