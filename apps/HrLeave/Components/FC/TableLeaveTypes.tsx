import Table from '@hubleto/react-ui/components/fc/Table'
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces'
import FormLeaveType from './FormLeaveType'

const componentName = 'TableLeaveTypes';
const parentApp = 'Hubleto/App/Community/HrLeave';

const TableLeaveTypes = (props: TableProps) => <Table
  componentName={componentName}
  parentApp={parentApp}
  model={parentApp + '/Models/LeaveType'}
  baseUrlSlug='hr-leave/types'
  formModalProps={{type: 'right wide'}}
  renderForm={(table: TableMeta) => <FormLeaveType {...table.getDefaultFormProps()} />}
  {...props}
/>

export default TableLeaveTypes;