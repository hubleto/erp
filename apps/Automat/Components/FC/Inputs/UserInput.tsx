import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';
import { userLabel } from '../Catalog';

const componentName = 'UserInput';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Loads active users. Shares the cache with Hubleto user inputs (globalThis.hubleto.users, keyed by user ID).
 */
let pendingUsersRequest: Promise<any> | null = null;

const loadUsers = (): Promise<any> => {
  if (!pendingUsersRequest) {
    pendingUsersRequest = new Promise((resolve, reject) => {
      request.post('api/get-users', {}, {},
        (data: any) => {
          if ((globalThis as any).hubleto) (globalThis as any).hubleto.users = data;
          resolve(data ?? {});
        },
        (err: any) => {
          pendingUsersRequest = null; // allow retry
          reject(err);
        }
      );
    });
  }
  return pendingUsersRequest;
};

/** Returns active users ({ idUser: user }), loaded once per page. */
export const useUsers = (): { users: any, error: string } => {
  const [users, setUsers] = React.useState<any>((globalThis as any).hubleto?.users ?? null);
  const [error, setError] = React.useState<string>('');

  React.useEffect(() => {
    if (users) return;
    let cancelled = false;
    loadUsers().then(
      (data: any) => { if (!cancelled) setUsers(data); },
      (err: any) => { if (!cancelled) setError(String(err?.message ?? 'Failed to load users.')); }
    );
    return () => { cancelled = true; };
  }, []);

  return { users, error };
};

/** Select of a user (argument type 'user'). Empty value = the user who triggered the automat. */
const UserInput = (props: { value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const { users, error } = useUsers();
  const value = props.value ? String(props.value) : '';

  if (error) return <div className='flex flex-col gap-1 w-full'>
    <input
      type='text'
      value={value}
      placeholder={t('User ID')}
      disabled={props.readonly}
      onChange={(e) => props.onChange(e.currentTarget.value)}
    />
    <div className='text-sm text-red-600'>{t('Users could not be loaded')}: {error}</div>
  </div>;

  const userList: Array<any> = users ? Object.values(users) : [];
  const isKnown = !value || userList.some((u: any) => String(u.id) == value);

  return <select
    value={value}
    disabled={props.readonly || !users}
    onChange={(e) => props.onChange(e.currentTarget.value)}
  >
    <option value=''>{users ? t('-- The user who triggered the automat --') : t('Loading users...')}</option>
    {isKnown ? null : <option value={value}>{t('User')} #{value} ({t('inactive or unknown')})</option>}
    {userList.map((u: any) => <option key={u.id} value={String(u.id)}>{userLabel(u.id, t)}{u.email ? ' (' + u.email + ')' : ''}</option>)}
  </select>;
}

export default UserInput;
