import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import UserSelectInput from '@hubleto/react-ui/components/fc/Inputs/UserSelect';
import { type ArgumentDefinition, type AutomatActionEditorProps } from '../Interfaces';
import Field from './Field';
import UserInput from '../Inputs/UserInput';
import LookupInput from '../Inputs/LookupInput';
import FieldInput from '../Inputs/FieldInput';
import FieldValueInput from '../Inputs/FieldValueInput';
import WorkflowStepTagInput from '../Inputs/WorkflowStepTagInput';

const componentName = 'ArgumentsEditor';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Generic editor of arguments of a condition or action, generated from the argument definitions
 * of the action (see ArgumentDefinition). Used for all conditions and for actions without `editorComponent`.
 * It has the same props as such components, so it can also be used inside them.
 */
const ArgumentsEditor = (props: AutomatActionEditorProps) => {
  const { definition, readonly } = props;
  const args = props.value ?? {};

  const setArgument = (name: string, value: any) => {
    const newArgs = { ...args, [name]: value };

    // When the field changes, values entered for the previous field (arguments of type 'fieldValue') are cleared,
    // because they may not fit the new field (e.g. a customer ID for a yes/no field).
    if (args[name] !== value) {
      definition.arguments.forEach((a) => {
        if (a.type == 'fieldValue' && a.fieldArgument == name) newArgs[a.name] = '';
      });
    }

    props.onChange(newArgs);
  };

  const renderArgumentInput = (arg: ArgumentDefinition) => {
    switch (arg.type) {
      case 'select':
        return <select
          value={args[arg.name] ?? arg.defaultValue ?? ''}
          disabled={readonly}
          onChange={(e) => setArgument(arg.name, e.currentTarget.value)}
        >
          {Object.keys(arg.options ?? {}).map((v) => <option key={v} value={v}>{v} &nbsp; ({t(arg.options?.[v] ?? v)})</option>)}
        </select>;
      case 'field':
        return <FieldInput arg={arg} value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'user':
        return <UserInput value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'userSelect':
        return <UserSelectInput
          uid={'automat_argument_' + arg.name}
          value={args[arg.name] ? Number(args[arg.name]) : null}
          readonly={readonly}
          description={{ title: t(arg.title) }}
          onChange={(input: any, value: any) => setArgument(arg.name, value ? String(value) : '')}
        />;
      case 'lookup':
        return <LookupInput
          uid={'automat_argument_' + arg.name}
          model={arg.lookupModel ?? ''}
          value={args[arg.name] ?? ''}
          title={t(arg.title)}
          readonly={readonly}
          onChange={(v) => setArgument(arg.name, v)}
        />;
      case 'workflowStepTag':
        return <WorkflowStepTagInput value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'fieldValue':
        return <FieldValueInput
          arg={arg}
          fieldName={args[arg.fieldArgument ?? ''] ?? ''}
          value={args[arg.name] ?? ''}
          readonly={readonly}
          onChange={(v) => setArgument(arg.name, v)}
        />;
      default:
        return <input
          type='text'
          value={args[arg.name] ?? ''}
          placeholder={arg.placeholder ? t(arg.placeholder) : ''}
          disabled={readonly}
          onChange={(e) => setArgument(arg.name, e.currentTarget.value)}
        />;
    }
  };

  if (definition.arguments.length == 0) return null;

  return <div className='flex-dyn gap-2'>
    {definition.arguments.map((arg) => <Field key={arg.name} title={t(arg.title)} hint={arg.hint ? t(arg.hint) : undefined}>
      {renderArgumentInput(arg)}
    </Field>)}
  </div>;
}

export default ArgumentsEditor;
