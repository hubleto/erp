import React from 'react';
import request from '@hubleto/react-ui/core/Request';
import { type ActionDefinition } from '../Interfaces';
import { getActions, setActions } from '../Catalog';

export interface AutomatActionsState {
  actions: Array<ActionDefinition>,
  loading: boolean,
  error: string,
}

let loaded: boolean = false;
let pendingRequest: Promise<Array<ActionDefinition>> | null = null;

/** Loads actions registered by apps (Services\Manager::addAction()). Loaded only once per page. */
const loadActions = (): Promise<Array<ActionDefinition>> => {
  if (!pendingRequest) {
    pendingRequest = new Promise((resolve, reject) => {
      request.get(
        'automats/api/get-actions',
        {},
        (data: any) => {
          if (data?.status == 'success' && Array.isArray(data.actions)) {
            setActions(data.actions);
            loaded = true;
            resolve(data.actions);
          } else {
            pendingRequest = null; // allow retry
            reject(new Error(String(data?.message ?? 'Failed to load actions.')));
          }
        },
        (err: any) => {
          pendingRequest = null; // allow retry
          reject(err);
        }
      );
    });
  }
  return pendingRequest;
};

/**
 * Returns actions available in automats. Components using getActions(), findAction()
 * or summarizeAction() call this hook to be re-rendered when the actions are loaded.
 */
export const useAutomatActions = (): AutomatActionsState => {
  const [state, setState] = React.useState<AutomatActionsState>({
    actions: getActions(),
    loading: !loaded,
    error: '',
  });

  React.useEffect(() => {
    if (loaded) return;
    let cancelled = false;
    loadActions().then(
      (actions) => { if (!cancelled) setState({ actions: actions, loading: false, error: '' }); },
      (err: any) => { if (!cancelled) setState({ actions: [], loading: false, error: String(err?.message ?? 'Failed to load actions.') }); }
    );
    return () => { cancelled = true; };
  }, []);

  return state;
};
