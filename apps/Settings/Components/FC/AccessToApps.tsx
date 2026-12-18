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
  const [userSearch, setUserSearch] = useState('');
  const [appSearch, setAppSearch] = useState('');
  const [hover, setHover] = useState<{idUser: number, app: string}|null>(null);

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

  // search only hides rows and columns, hidden users are still saved
  const userSearchLower = userSearch.trim().toLowerCase();
  const appSearchLower = appSearch.trim().toLowerCase();
  const users = data.users.filter((user) => (user.name + ' ' + user.email).toLowerCase().includes(userSearchLower));
  const apps = data.apps.filter((app) => (app.name + ' ' + app.namespace).toLowerCase().includes(appSearchLower));

  /** Background of a cell highlighted by hovering: the hovered cell, or its row or column. */
  const highlight = (idUser: number|null, app: string|null): string => {
    if (!hover) return '';
    const inRow = idUser !== null && hover.idUser == idUser;
    const inColumn = app !== null && hover.app == app;
    return inRow && inColumn ? 'bg-blue-200' : (inRow || inColumn ? 'bg-blue-50' : '');
  }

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

    <div className='flex flex-wrap gap-2 mb-2'>
      <div className='flex items-center gap-2'>
        <i className='fas fa-magnifying-glass text-gray-400' />
        <input type='text' value={userSearch} placeholder={T.translate('Search users')} onChange={(e) => setUserSearch(e.target.value)} />
      </div>
      <div className='flex items-center gap-2'>
        <i className='fas fa-magnifying-glass text-gray-400' />
        <input type='text' value={appSearch} placeholder={T.translate('Search apps')} onChange={(e) => setAppSearch(e.target.value)} />
      </div>
    </div>

    {data.users.length == 0 ? <div className='alert alert-warning'>{T.translate('No active user has access to this company.')}</div> :
      <div className='overflow-auto'>
        <table className='table-default dense' onMouseLeave={() => setHover(null)}>
          <thead>
            <tr>
              <th>{T.translate('User')}</th>
              {apps.map((app) => <th key={app.namespace} title={app.namespace} className={'align-bottom ' + highlight(null, app.namespace)} onMouseEnter={() => setHover({idUser: 0, app: app.namespace})}>
                <div style={{writingMode: 'vertical-rl', transform: 'rotate(180deg)'}}>{app.name}</div>
              </th>)}
            </tr>
          </thead>
          <tbody>
            {users.map((user) => <tr key={user.id}>
              <td className={'whitespace-nowrap ' + highlight(user.id, null)} onMouseEnter={() => setHover({idUser: user.id, app: ''})}>
                <div>{user.name != '' ? user.name : user.email}</div>
                <div className='text-xs text-gray-500'>
                  {user.isAdministrator ? T.translate('Administrator') : (user.name != '' ? user.email : '')}
                </div>
              </td>
              {apps.map((app) => <td
                key={app.namespace}
                className={'text-center ' + highlight(user.id, app.namespace)}
                onMouseEnter={() => setHover({idUser: user.id, app: app.namespace})}
              >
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
        {users.length == 0 || apps.length == 0 ? <div className='text-gray-500 mt-2'>{T.translate('Nothing matches the search.')}</div> : null}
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
