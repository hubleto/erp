import React from 'react';
import request from '@hubleto/react-ui/core/Request';
import { type BlockDefinition, getActions, setActions } from './AutomatCatalog';

export interface AutomatActionsState {
  actions: Array<BlockDefinition>,
  loading: boolean,
  error: string,
}

let loaded: boolean = false;
let pendingRequest: Promise<Array<BlockDefinition>> | null = null;

/** Loads actions registered by apps (Services\Manager::addAction()). Loaded only once per page. */
const loadActions = (): Promise<Array<BlockDefinition>> => {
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
 * Returns actions available in automats. Components using catalogFor('action'), findBlock('action', ...)
 * or summarizeItem('action', ...) call this hook to be re-rendered when the actions are loaded.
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
