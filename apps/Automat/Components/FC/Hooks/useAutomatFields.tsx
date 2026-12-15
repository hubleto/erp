import React from 'react';
import request from '@hubleto/react-ui/core/Request';
import { type FieldOption } from './AutomatCatalog';
import { useAutomatTriggers } from './useAutomatTriggers';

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
 *
 * The fields come from the trigger: either a fixed list of fields (e.g. the signed-in user), or fields of
 * the record model of the trigger, or (for triggers where the record model is selectable) fields of the
 * selected record model. Fields of a record model are loaded from `automats/api/get-model-fields`.
 */
export const useAutomatFields = (trigger: string, model: string): AutomatFields => {
  const triggersState = useAutomatTriggers();
  const [state, setState] = React.useState<AutomatFields>(EMPTY);

  const definition = triggersState.triggers.find((d) => d.trigger == trigger) ?? null;
  const fixedFields = definition?.fields ?? null;
  const fieldsModel = definition && !definition.recordModelSelectable ? (definition.model ?? '') : model;

  React.useEffect(() => {
    if (triggersState.loading) {
      setState({ fields: null, loading: true, error: '' });
      return;
    }

    if (fixedFields) {
      setState({ fields: fixedFields, loading: false, error: '' });
      return;
    }

    if (!fieldsModel) {
      setState(EMPTY);
      return;
    }

    if (fieldsCache[fieldsModel]) {
      setState({ fields: fieldsCache[fieldsModel], loading: false, error: '' });
      return;
    }

    let cancelled = false;
    setState({ fields: null, loading: true, error: '' });

    request.get(
      'automats/api/get-model-fields',
      { model: fieldsModel },
      (data: any) => {
        if (cancelled) return;
        if (data?.status == 'success' && Array.isArray(data.fields)) {
          fieldsCache[fieldsModel] = data.fields;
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
  }, [triggersState.loading, fixedFields, fieldsModel]);

  return state;
};
