import React, { useState, useEffect } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';

export interface AccessToAppsProps {}

interface AccessToAppsData {
  idCompany: number,
  companies: Array<{id: number, name: string}>,
  apps: Array<{namespace: string, name: string}>,
  users: Array<{id: number, name: string, email: string, isAdministrator: boolean, apps: Array<string>}>,
}

const componentName = 'AccessToApps'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Settings';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** Shows the message of a failed API call. */
const showError = (data: any) => {
  globalThis.hubleto.showDialogDanger(data?.message ?? T.translate('Request failed.'));
}

/**
 * Access of all active users to apps in one company: rows = users, columns = apps, cells = checkboxes.
 * Loaded by `settings/get-access-to-apps`, saved by `settings/set-access-to-apps`.
 * Administrators have access to all apps. Only users with access to the company are listed.
 */
export const AccessToApps = (props: AccessToAppsProps) => {
  const [data, setData] = useState<AccessToAppsData|null>(null);
  const [access, setAccess] = useState<Record<number, Array<string>>>({});
  const [changed, setChanged] = useState(false);

  /** Loads the access in the company. 0 = default company. */
  const load = (idCompany: number) => {
    request.get(
      'settings/get-access-to-apps',
      {idCompany: idCompany},
      (result: any) => {
        const newAccess: Record<number, Array<string>> = {};
        (result.users ?? []).forEach((user: any) => { newAccess[user.id] = user.apps ?? []; });
        setData(result);
        setAccess(newAccess);
        setChanged(false);
      },
      showError
    );
  }

  useEffect(() => { load(0); }, []);

  /** Switches the company. Unsaved changes are lost after a confirmation. */
  const switchCompany = (idCompany: number) => {
    if (changed && !confirm(T.translate('Discard unsaved changes?'))) return;
    load(idCompany);
  }

  const toggle = (idUser: number, appNamespace: string) => {
    const apps = access[idUser] ?? [];
    setAccess({
      ...access,
      [idUser]: apps.includes(appNamespace) ? apps.filter((a) => a != appNamespace) : [...apps, appNamespace],
    });
    setChanged(true);
  }

  const save = () => {
    if (!data) return;

    const accessToSave: Record<number, Array<string>> = {};
    data.users.forEach((user) => { if (!user.isAdministrator) accessToSave[user.id] = access[user.id] ?? []; });

    request.post(
      'settings/set-access-to-apps',
      {idCompany: data.idCompany, access: accessToSave},
      {},
      () => { load(data.idCompany); },
      showError
    );
  }

  if (!data) return <div className='text-gray-500'>{T.translate('Loading...')}</div>;

  return <>
    <div className='alert alert-info mb-2'>
      {T.translate('Check the apps the users can access in the selected company. Only users with access to the company are listed. Administrators can access all apps. Users whose access changed are signed out.')}
    </div>

    <div className='flex flex-wrap gap-1 mb-2'>
      {data.companies.map((company) => <button
        key={company.id}
        className={'btn ' + (company.id == data.idCompany ? 'btn-primary' : 'btn-transparent')}
        onClick={() => switchCompany(company.id)}
      >
        <span className='icon'><i className='fas fa-warehouse'></i></span>
        <span className='text'>{company.name}</span>
      </button>)}
    </div>

    {data.users.length == 0 ? <div className='alert alert-warning'>{T.translate('No active user has access to this company.')}</div> :
      <div className='overflow-auto'>
        <table className='table-default dense'>
          <thead>
            <tr>
              <th>{T.translate('User')}</th>
              {data.apps.map((app) => <th key={app.namespace} title={app.namespace} className='align-bottom'>
                <div style={{writingMode: 'vertical-rl', transform: 'rotate(180deg)'}}>{app.name}</div>
              </th>)}
            </tr>
          </thead>
          <tbody>
            {data.users.map((user) => <tr key={user.id}>
              <td className='whitespace-nowrap'>
                <div>{user.name != '' ? user.name : user.email}</div>
                <div className='text-xs text-gray-500'>
                  {user.isAdministrator ? T.translate('Administrator') : (user.name != '' ? user.email : '')}
                </div>
              </td>
              {data.apps.map((app) => <td key={app.namespace} className='text-center'>
                <input
                  type='checkbox'
                  title={app.name}
                  disabled={user.isAdministrator}
                  checked={user.isAdministrator || (access[user.id] ?? []).includes(app.namespace)}
                  onChange={() => toggle(user.id, app.namespace)}
                />
              </td>)}
            </tr>)}
          </tbody>
        </table>
      </div>
    }

    <div className='flex gap-2 mt-2'>
      <button className='btn btn-success' disabled={!changed} onClick={save}>
        <span className='icon'><i className='fas fa-check'></i></span>
        <span className='text'>{T.translate('Save')}</span>
      </button>
      {changed ? <button className='btn btn-transparent' onClick={() => load(data.idCompany)}>
        <span className='icon'><i className='fas fa-rotate-left'></i></span>
        <span className='text'>{T.translate('Discard changes')}</span>
      </button> : null}
    </div>
  </>;
}

export default AccessToApps;
