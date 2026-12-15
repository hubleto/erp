import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type ArgumentDefinition } from '../Interfaces';
import { AutomatFieldsContext } from '../Hooks/useAutomatFields';

const componentName = 'FieldInput';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Input for a field (column) of the record (argument type 'field'). A select with fields of the selected
 * record model (or of the signed-in user), or a text input if the fields are not known.
 * Fields are taken from AutomatFieldsContext, provided by ConditionsEditor and ActionsEditor.
 */
const FieldInput = (props: { arg: ArgumentDefinition, value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const { arg, value, readonly } = props;
  const { fields, loading, error } = React.useContext(AutomatFieldsContext);

  if (fields === null) {
    return <div className='flex flex-col gap-1 w-full'>
      <input
        type='text'
        value={value ?? ''}
        placeholder={arg.placeholder ? t(arg.placeholder) : ''}
        disabled={readonly}
        onChange={(e) => props.onChange(e.currentTarget.value)}
      />
      {loading ? <div className='text-sm text-gray-500'>{t('Loading fields...')}</div> : null}
      {error ? <div className='text-sm text-red-600'>{t('Fields could not be loaded')}: {error}</div> : null}
    </div>;
  }

  const options = fields.filter((f) => arg.fieldScope == 'all' || !f.relation);
  const isKnown = !value || options.some((f) => f.value == value);

  return <select
    value={value ?? ''}
    disabled={readonly}
    onChange={(e) => props.onChange(e.currentTarget.value)}
  >
    <option value=''>{t('-- Select field --')}</option>
    {isKnown ? null : <option value={value}>{value} ({t('not available for the selected record model')})</option>}
    {options.map((f) => <option key={f.value} value={f.value}>{t(f.label)}</option>)}
  </select>;
}

export default FieldInput;
