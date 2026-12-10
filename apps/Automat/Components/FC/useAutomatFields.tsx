import React from 'react';
import request from '@hubleto/react-ui/core/Request';
import { type FieldOption, TRIGGER_ON_AFTER_USER_SIGN_IN, USER_SIGN_IN_FIELDS } from './AutomatCatalog';

export interface AutomatFields {
  /** Available fields, or null if they are not known (then a text input is used). */
  fields: Array<FieldOption> | null,
  loading: boolean,
  error: string,
}

const EMPTY: AutomatFields = { fields: null, loading: false, error: '' };

/** Fields loaded from the server, by record model. Fields of a model do not change while the page is open. */
const fieldsCache: { [model: string]: Array<FieldOption> } = {};

/** Fields available in conditions and actions, shared by all cards in the Conditions and Actions tabs. */
export const AutomatFieldsContext = React.createContext<AutomatFields>(EMPTY);

/**
 * Returns fields which can be used in "Field" arguments for the given trigger and record model.
 * Fields of a record model are loaded from `automats/api/get-model-fields` whenever the model changes.
 */
export const useAutomatFields = (trigger: string, model: string): AutomatFields => {
  const [state, setState] = React.useState<AutomatFields>(EMPTY);

  React.useEffect(() => {
    if (trigger == TRIGGER_ON_AFTER_USER_SIGN_IN) {
      setState({ fields: USER_SIGN_IN_FIELDS, loading: false, error: '' });
      return;
    }

    if (!model) {
      setState(EMPTY);
      return;
    }

    if (fieldsCache[model]) {
      setState({ fields: fieldsCache[model], loading: false, error: '' });
      return;
    }

    let cancelled = false;
    setState({ fields: null, loading: true, error: '' });

    request.get(
      'automats/api/get-model-fields',
      { model: model },
      (data: any) => {
        if (cancelled) return;
        if (data?.status == 'success' && Array.isArray(data.fields)) {
          fieldsCache[model] = data.fields;
          setState({ fields: data.fields, loading: false, error: '' });
        } else {
          setState({ fields: null, loading: false, error: String(data?.message ?? 'Failed to load fields.') });
        }
      },
      (err: any) => {
        if (cancelled) return;
        setState({ fields: null, loading: false, error: String(err?.message ?? 'Failed to load fields.') });
      }
    );

    return () => { cancelled = true; };
  }, [trigger, model]);

  return state;
};
