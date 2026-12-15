import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import { type ActionDefinition, type AutomatActionEditorProps } from './Interfaces';
import {
  TRIGGER_ON_MODEL_AFTER_UPDATE,
  argumentsOf, createAction, findAction, getActions,
} from './Catalog';
import { AutomatFieldsContext, useAutomatFields } from './Hooks/useAutomatFields';
import { useAutomatActions } from './Hooks/useAutomatActions';
import { useRuleListField } from './Hooks/useRuleListField';
import ItemCard from './Editors/ItemCard';
import ArgumentsEditor from './Editors/ArgumentsEditor';
import UnknownClassNotice from './Editors/UnknownClassNotice';

const componentName = 'ActionsEditor';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Visual editor for the `actions` column of an automat (JSON list of { action, arguments }).
 * Offers actions registered by apps in PHP (loaded from the `automats/api/get-actions` API).
 * Actions of other classes are shown read-only (edit them as JSON).
 * Arguments of an action are edited by the React component named in `editorComponent` of the action,
 * or by the generic ArgumentsEditor generated from the argument definitions of the action.
 */

/**
 * Component which edits arguments of the action: the component named in `editorComponent` of the action
 * (registered by the app with globalThis.hubleto.registerReactComponent()), or the generic ArgumentsEditor.
 */
const getActionEditor = (action: ActionDefinition): React.ComponentType<AutomatActionEditorProps> => {
  const name = action.editorComponent ?? '';
  if (name == '') return ArgumentsEditor;
  const component = (globalThis as any).hubleto?.reactComponents?.[name];
  if (!component) {
    console.warn('Automat: editor component "' + name + '" of the action "' + action.className + '" is not registered, the generic editor is used.');
    return ArgumentsEditor;
  }
  return component;
};

const ActionsEditor = (props: { field?: string }) => {
  const list = useRuleListField(props.field ?? 'actions');
  const trigger: string = useRecordField('trigger', TRIGGER_ON_MODEL_AFTER_UPDATE) ?? TRIGGER_ON_MODEL_AFTER_UPDATE;
  const model: string = useRecordField('model', '') ?? '';
  const fields = useAutomatFields(trigger, model);
  const actionsState = useAutomatActions();
  const { items, readonly } = list;

  // Actions are loaded from the API. Until then, configured actions cannot be matched with their definitions.
  if (actionsState.loading) {
    return <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2' />{t('Loading actions...')}</div>;
  }

  if (list.error) {
    return <div className='alert alert-danger'>
      {t('This list cannot be displayed in the visual editor')}: {t(list.error)}<br/>
      {t('Fix it in the "Edit as JSON" section below.')}
    </div>;
  }

  return <AutomatFieldsContext.Provider value={fields}>
    <div className='flex flex-col gap-2'>
      {actionsState.error ? <div className='alert alert-danger'>
        {t('Actions could not be loaded')}: {actionsState.error}
      </div> : null}
      {items.length == 0 ? <div className='alert alert-info'>
        {t('No actions yet. Add an action below, otherwise this automat does nothing.')}
      </div> : null}

      {items.map((item, index) => {
        const className: string = item?.action ?? '';
        const action = findAction(className);
        const args = argumentsOf(item);
        const ActionEditor = action ? getActionEditor(action) : ArgumentsEditor;

        return <ItemCard
          key={index}
          badge={<span className='badge badge-violet'>{index == 0 ? t('THEN') : t('AND THEN')}</span>}
          icon={action ? action.icon : 'fas fa-triangle-exclamation'}
          title={action ? t(action.title) : t('Unknown action')}
          description={action ? t(action.description) : ''}
          index={index}
          count={items.length}
          readonly={readonly}
          onMove={(delta) => list.move(index, delta)}
          onDelete={() => list.remove(index)}
        >
          {action
            ? <ActionEditor
              definition={action}
              value={args}
              readonly={readonly}
              onChange={(a: any) => list.update(index, { ...item, arguments: a })}
            />
            : <UnknownClassNotice className={className} args={args} />
          }
        </ItemCard>;
      })}

      {readonly ? null : <div className='flex flex-col gap-1 mt-2'>
        <div className='text-sm text-gray-500'>{t('Add an action')}:</div>
        <div className='flex gap-2 flex-wrap'>
          {getActions().map((action) => <button
            key={action.className}
            className='btn btn-add-outline'
            title={(action.app ? action.app + ': ' : '') + t(action.description)}
            onClick={() => list.add(createAction(action))}
          >
            <span className='icon'><i className={action.icon} /></span>
            <span className='text'>{t(action.title)}</span>
          </button>)}
        </div>
      </div>}
    </div>
  </AutomatFieldsContext.Provider>;
}

export default ActionsEditor;
