import React from 'react'
import Translator from '@hubleto/react-ui/core/Translator';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormNotification, { recordUrl } from './FormNotification';
import request from '@hubleto/react-ui/core/Request';

interface TableNotificationsProps extends TableProps {
  folder?: string,
}

const componentName = 'TableNotifications'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Notifications';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** Name of a user from a relation (FROM, TO). */
const userName = (user: any): string => {
  if (!user) return '?';
  const name = ((user.first_name ?? '') + ' ' + (user.last_name ?? '')).trim();
  return user.nick || name || user.email || '?';
}

/** Tags of a notification (JSON list). Class names (with backslashes) are left out. */
const readableTags = (tags: any): Array<string> => {
  let list: any = tags;
  if (typeof tags === 'string') {
    try { list = JSON.parse(tags); } catch (e) { list = []; }
  }
  if (!Array.isArray(list)) return [];
  return list.map((tag: any) => String(tag)).filter((tag: string) => tag != '' && !tag.includes('\\'));
}

/** 'Y-m-d H:i:s' without seconds. */
const formatDateTime = (value: any): string => (value ? String(value).substring(0, 16) : '');

/** Mark as read / Mark as unread button. Used in the actions column (table view) and in cards. */
const renderReadToggle = (table: TableMeta, row: any): React.JSX.Element => {
  const isRead = !!row.datetime_read;
  return <button
    className="btn btn-small btn-transparent text-nowrap"
    onClick={(e) => {
      e.preventDefault();
      e.stopPropagation();
      request.get(
        isRead ? "notifications/api/mark-as-unread" : "notifications/api/mark-as-read",
        { idNotification: row.id },
        (response: any) => { table.reload(); }
      );
    }}
  >
    <span className="icon"><i className={isRead ? "fas fa-eye-slash" : "fas fa-eye"}></i></span>
    <span className="text">{isRead ? T.translate('Mark as unread') : T.translate('Mark as read')}</span>
  </button>;
}

const TableNotifications = (props: TableNotificationsProps) => {
  const isInbox = props.folder == 'inbox';

  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Notification'}
    endpointParams={{folder: props.folder}}
    baseUrlSlug='notifications'
    view='cards'
    formModalProps={{type: 'right wide'}}
    formDefaultValues={{folder: props.folder}}
    getRowClassName={(table: TableMeta, rowData: any): string => {
      if (isInbox) {
        return rowData.datetime_read ? '' : 'bg-yellow-50 text-yellow-800';
      } else {
        return table.getDefaultRowClassName(rowData);
      }
    }}
    renderCell={(table: TableMeta, columnName: string, column: any, data: any, options: any) => {
      if (columnName == "url" && data.url) {
        return <a href={recordUrl(data.url)} target="_blank">{data.url}</a>;
      } else {
        return table.renderDefaultCell(columnName, column, data, options);
      }
    }}
    renderActionsColumn={(table: TableMeta, row: any) => {
      if (isInbox) return renderReadToggle(table, row);
    }}
    renderCard={(table: TableMeta, record: any, cardIndex: number): React.JSX.Element => {
      const isRead = !!record.datetime_read;
      const isUnreadInInbox = isInbox && !isRead;
      const tags = readableTags(record.tags);

      // Unread notifications in the inbox are highlighted. The color of the notification (if any) is shown as a stripe.
      const stripeColor = record.color || (isUnreadInInbox ? '#eab308' : '#d1d5db');

      return <div key={record.id ?? cardIndex} className='p-1 w-full'>
        <div
          className={
            'flex flex-col gap-2 p-3 rounded shadow-sm cursor-pointer hover:shadow-md border '
            + (isUnreadInInbox ? 'bg-yellow-50 border-yellow-200' : 'bg-white border-gray-200')
          }
          style={{ borderLeft: '0.4em solid ' + stripeColor }}
          onClick={() => { table.openForm(record.id); }}
        >
          <div className='flex gap-2 items-start'>
            <i className={'mt-1 ' + (isUnreadInInbox ? 'fas fa-envelope text-yellow-600' : 'fas fa-envelope-open text-gray-400')} />
            <div className='grow flex flex-col'>
              <div className={'text-base ' + (isUnreadInInbox ? 'font-bold' : 'font-semibold text-gray-700')}>
                {record.subject || <i className='text-gray-400'>{T.translate('(no subject)')}</i>}
              </div>
              <div className='text-xs text-gray-500 flex flex-wrap gap-x-3'>
                {isInbox
                  ? <span><i className='fas fa-user mr-1' />{T.translate('From')}: {userName(record.FROM)}</span>
                  : <span><i className='fas fa-user mr-1' />{T.translate('To')}: {userName(record.TO)}</span>
                }
                <span><i className='fas fa-clock mr-1' />{formatDateTime(record.datetime_sent)}</span>
                {isRead
                  ? <span><i className='fas fa-check-double mr-1' />{T.translate('Read')} {formatDateTime(record.datetime_read)}</span>
                  : <span className={isInbox ? 'text-yellow-700 font-semibold' : ''}>
                    <i className='fas fa-circle mr-1 text-[0.6em] align-middle' />{isInbox ? T.translate('Unread') : T.translate('Not read yet')}
                  </span>
                }
              </div>
            </div>
            {tags.length > 0 ? <div className='flex flex-wrap gap-1 justify-end'>
              {tags.map((tag, i) => <span key={i} className='badge text-xs'>{tag}</span>)}
            </div> : null}
          </div>

          {record.body ? <div className='text-sm text-gray-700 whitespace-pre-line break-words line-clamp-6 pl-6'>
            {record.body}
          </div> : null}

          <div className='flex gap-2 items-center justify-end'>
            {record.url ? <a
              className='btn btn-small btn-transparent'
              href={recordUrl(record.url)}
              target='_blank'
              onClick={(e) => { e.stopPropagation(); }}
            >
              <span className='icon'><i className='fas fa-arrow-up-right-from-square' /></span>
              <span className='text'>{T.translate('Open record')}</span>
            </a> : null}
            {isInbox ? renderReadToggle(table, record) : null}
          </div>
        </div>
      </div>;
    }}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormNotification {...table.getDefaultFormProps()}/>;
    }}
    {...props}
  ></Table>
}

export default TableNotifications;
