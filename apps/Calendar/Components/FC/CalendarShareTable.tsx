import React, { useState } from 'react';
import request from '@hubleto/react-ui/core/Request';
import Translator from '@hubleto/react-ui/core/Translator';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableDescription } from '@hubleto/react-ui/components/fc/TableInterfaces';

interface CalendarShareTableProps {
  configs?: any,
}

const componentName = 'CalendarShareTable'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Calendar';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/**
 * Calendars which can be shared as ICS, with the number of their shares, and the table of all shares.
 */
const CalendarShareTable = (props: CalendarShareTableProps) => {
  const [configs, setConfigs] = useState<any>(props.configs ?? {});

  // The table is mounted again (new key) to reload it or to open the form of a new share.
  const [tableKey, setTableKey] = useState(0);
  const [newCalendar, setNewCalendar] = useState('');

  /**
   * Reloads the number of shares of each calendar.
   */
  const loadShareCounts = () => {
    request.get('calendar/api/get-shared-calendars', {}, (data: any) => {
      setConfigs((prev: any) => {
        let updated = {};
        for (let calendar in prev) updated[calendar] = { ...prev[calendar], shared: 0 };
        (data ?? []).forEach((share: any) => {
          if (updated[share.calendar]) updated[share.calendar].shared += 1;
        });
        return updated;
      });
    });
  }

  /**
   * Mounts the table again, optionally with the form of a new share of given calendar opened.
   *
   * @param calendar Calendar to share. Empty: no form is opened.
   */
  const remountTable = (calendar: string) => {
    setNewCalendar(calendar);
    setTableKey((key) => key + 1);
  }

  const stopSharingCalendar = (calendar: string) => {
    request.post(
      'calendar/api/stop-sharing-calendar',
      { calendar: calendar },
      {},
      () => remountTable(''),
      () => remountTable('')
    );
  }

  const stopSharingConfirm = (calendar: string) => {
    globalThis.hubleto.showDialogConfirm(
      T.translate('You are about to remove all shared access to the calendar "{calendar}". Do you want to continue?').replace('{calendar}', calendar),
      {
        headerClassName: 'dialog-danger-header',
        contentClassName: 'dialog-danger-content',
        footerClassName: 'dialog-danger-footer',
        header: T.translate('Stop sharing "{calendar}"').replace('{calendar}', calendar),
        yesText: T.translate('Yes, remove all shares'),
        yesButtonClass: 'btn-danger',
        onYes: () => { stopSharingCalendar(calendar); },
        noText: T.translate('No, keep current sharing'),
        onNo: () => { },
      }
    );
  }

  return <>
    <div className="card w-1/2 m-auto">
      <div className="card-header">
        {T.translate('Share calendar as ICS')}
      </div>
      <div className="card-body">
        <table className="table-default dense w-full">
          <tbody>
            {Object.entries(configs).map(([calendar, config]: [string, any]) => (
              <tr key={calendar} style={{"borderLeft": "1em solid " + config.color}}>
                <td>{config.title}</td>
                <td className="text-right">
                  {config.shared == 1 && T.translate('Shared 1 time')}
                  {config.shared > 1 && T.translate('Shared {count} times').replace('{count}', config.shared)}
                  {config.shared > 0 &&
                    <button onClick={() => stopSharingConfirm(calendar)} className="btn btn-transparent btn-small">
                      <span className="icon"><i className="fas fa-chain-broken"></i></span>
                      <span className="text">{T.translate('Stop sharing')}</span>
                    </button>
                  }
                  <button onClick={() => remountTable(calendar)} className="btn btn-transparent btn-small">
                    <span className="icon"><i className="fas fa-share-nodes"></i></span>
                    <span className="text">{T.translate('Share calendar')} {config.shared >= 1 && T.translate('again')}</span>
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
    <div className="card w-1/2 m-auto mt-2">
      <div className="card-header">
        {T.translate('Shared calendars')}
      </div>
      <div className="card-body">
        <React.Fragment key={tableKey}><Table
          componentName={componentName}
          parentApp={parentApp}
          model={parentApp + '/Models/SharedCalendar'}
          formReactComponent='SharedCalendarForm'
          description={{ui: {showHeader: false}} as TableDescription}
          descriptionSource='both'
          recordId={newCalendar != '' ? -1 : 0}
          formDefaultValues={newCalendar != '' ? {calendar: newCalendar} : null}
          onAfterLoadData={() => loadShareCounts()}
        ></Table></React.Fragment>
      </div>
    </div>
  </>;
}

export default CalendarShareTable;
