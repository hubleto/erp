import React from 'react'
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormCountry from './FormCountry';

const componentName = 'TableCountries'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Settings';

/** TableCountries: countries with ISO codes, EU membership, VAT ID prefix and default currency. */
const TableCountries = (props: TableProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Country'}
    baseUrlSlug='settings/countries'
    formModalProps={{type: 'right'}}
    renderForm={(table: TableMeta) => <FormCountry {...table.getDefaultFormProps()} /> }
    {...props}
  ></Table>
}

export default TableCountries;
