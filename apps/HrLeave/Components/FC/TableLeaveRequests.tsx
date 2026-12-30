import Table from '@hubleto/react-ui/components/fc/Table'
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces'
import FormLeaveRequest from './FormLeaveRequest'

const componentName = 'TableLeaveRequests';
const parentApp = 'Hubleto/App/Community/HrLeave';

const TableLeaveRequests = (props: TableProps) => <Table
  componentName={componentName}
  parentApp={parentApp}
  model={parentApp + '/Models/LeaveRequest'}
  baseUrlSlug='hr-leave/requests'
  formModalProps={{type: 'right wide'}}
  renderForm={(table: TableMeta) => <FormLeaveRequest {...table.getDefaultFormProps()} />}
  {...props}
/>

export default TableLeaveRequests;