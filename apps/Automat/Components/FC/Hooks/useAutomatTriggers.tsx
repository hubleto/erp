import React from 'react';
import request from '@hubleto/react-ui/core/Request';
import { type TriggerDefinition } from '../Interfaces';
import { getTriggers, setTriggers } from '../Catalog';

export interface AutomatTriggersState {
  triggers: Array<TriggerDefinition>,
  loading: boolean,
  error: string,
}

let loaded: boolean = false;
let pendingRequest: Promise<Array<TriggerDefinition>> | null = null;

/** Loads triggers registered by apps (Services\Integrations::addTrigger()). Loaded only once per page. */
const loadTriggers = (): Promise<Array<TriggerDefinition>> => {
  if (!pendingRequest) {
    pendingRequest = new Promise((resolve, reject) => {
      request.get(
        'automats/api/get-triggers',
        {},
        (data: any) => {
          if (data?.status == 'success' && Array.isArray(data.triggers)) {
            setTriggers(data.triggers);
            loaded = true;
            resolve(data.triggers);
          } else {
            pendingRequest = null; // allow retry
            reject(new Error(String(data?.message ?? 'Failed to load triggers.')));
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
 * Returns triggers available in automats. Components using findTrigger() or describeTrigger()
 * call this hook to be re-rendered when the triggers are loaded.
 */
export const useAutomatTriggers = (): AutomatTriggersState => {
  const [state, setState] = React.useState<AutomatTriggersState>({
    triggers: getTriggers(),
    loading: !loaded,
    error: '',
  });

  React.useEffect(() => {
    if (loaded) return;
    let cancelled = false;
    loadTriggers().then(
      (triggers) => { if (!cancelled) setState({ triggers: triggers, loading: false, error: '' }); },
      (err: any) => { if (!cancelled) setState({ triggers: [], loading: false, error: String(err?.message ?? 'Failed to load triggers.') }); }
    );
    return () => { cancelled = true; };
  }, []);

  return state;
};
