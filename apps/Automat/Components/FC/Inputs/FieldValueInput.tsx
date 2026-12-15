import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type ArgumentDefinition, type FieldOption } from '../Interfaces';
import { AutomatFieldsContext } from '../Hooks/useAutomatFields';
import LookupInput from './LookupInput';

const componentName = 'FieldValueInput';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Input for a value of a field (argument type 'fieldValue'). The input depends on the type of the field
 * selected in another argument: yes/no, number, date, time, color, enum values, lookup or text.
 * Falls back to a text input when the field is unknown (fields not loaded or no record model selected).
 * Fields are taken from AutomatFieldsContext, provided by ConditionsEditor and ActionsEditor.
 */
const FieldValueInput = (props: { arg: ArgumentDefinition, fieldName: string, value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const { arg, fieldName, readonly } = props;
  const { fields } = React.useContext(AutomatFieldsContext);
  const value = props.value === undefined || props.value === null ? '' : String(props.value);
  const field: FieldOption | null = (fields ?? []).find((f) => f.value == fieldName) ?? null;

  const input = (type: string, inputProps: any = {}) => <input
    type={type}
    value={value}
    placeholder={arg.placeholder ? t(arg.placeholder) : ''}
    disabled={readonly}
    onChange={(e) => props.onChange(e.currentTarget.value)}
    {...inputProps}
  />;

  const select = (options: { [value: string]: string }) => <select
    value={value}
    disabled={readonly}
    onChange={(e) => props.onChange(e.currentTarget.value)}
  >
    <option value=''>{t('-- Empty --')}</option>
    {value !== '' && !(value in options) ? <option value={value}>{value} ({t('unknown value')})</option> : null}
    {Object.keys(options).map((v) => <option key={v} value={v}>{t(String(options[v]))}</option>)}
  </select>;

  if (!field) return input('text');

  if (field.enumValues && Object.keys(field.enumValues).length > 0) return select(field.enumValues);

  switch (field.type) {
    case 'boolean':
      return select({ '1': t('Yes'), '0': t('No') });
    case 'int':
    case 'year':
      return input('number', { step: 1 });
    case 'decimal':
    case 'currency':
      return input('number', { step: 'any' });
    case 'date':
      return input('date');
    case 'time':
      return input('time');
    case 'datetime':
      // stored as 'Y-m-d H:i:s', the input works with 'Y-m-dTH:i'
      return <input
        type='datetime-local'
        value={value.replace(' ', 'T').substring(0, 16)}
        disabled={readonly}
        onChange={(e) => props.onChange(e.currentTarget.value ? e.currentTarget.value.replace('T', ' ') + ':00' : '')}
      />;
    case 'color':
      return input('color');
    case 'lookup':
      return field.lookupModel
        ? <LookupInput uid={'automat_field_value_' + arg.name} model={field.lookupModel} value={value} readonly={readonly} onChange={props.onChange} />
        : input('number', { step: 1 });
    case 'text':
      return <textarea
        value={value}
        placeholder={arg.placeholder ? t(arg.placeholder) : ''}
        disabled={readonly}
        onChange={(e) => props.onChange(e.currentTarget.value)}
      />;
    default:
      return input('text');
  }
}

export default FieldValueInput;
