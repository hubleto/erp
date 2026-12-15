import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import {
  EVALUATORS, TRIGGER_ON_MODEL_AFTER_UPDATE,
  argumentsOf, createCondition, findEvaluator, findTrigger,
} from './Catalog';
import { AutomatFieldsContext, useAutomatFields } from './Hooks/useAutomatFields';
import { useAutomatTriggers } from './Hooks/useAutomatTriggers';
import { useRuleListField } from './Hooks/useRuleListField';
import ItemCard from './Editors/ItemCard';
import ArgumentsEditor from './Editors/ArgumentsEditor';
import UnknownClassNotice from './Editors/UnknownClassNotice';

const componentName = 'ConditionsEditor';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Visual editor for the `conditions` column of an automat (JSON list of { evaluator, arguments }).
 * Offers the conditions in EVALUATORS. Conditions of other classes are shown read-only (edit them as JSON).
 */
const ConditionsEditor = (props: { field?: string }) => {
  const list = useRuleListField(props.field ?? 'conditions');
  const trigger: string = useRecordField('trigger', TRIGGER_ON_MODEL_AFTER_UPDATE) ?? TRIGGER_ON_MODEL_AFTER_UPDATE;
  const model: string = useRecordField('model', '') ?? '';
  const fields = useAutomatFields(trigger, model);
  useAutomatTriggers(); // re-render when triggers are loaded (findTrigger)
  const { items, readonly } = list;

  if (list.error) {
    return <div className='alert alert-danger'>
      {t('This list cannot be displayed in the visual editor')}: {t(list.error)}<br/>
      {t('Fix it in the "Edit as JSON" section below.')}
    </div>;
  }

  const noConditionsText = findTrigger(trigger)?.noConditionsText
    || t('No conditions yet. Without conditions, the actions run every time the trigger happens.');

  return <AutomatFieldsContext.Provider value={fields}>
    <div className='flex flex-col gap-2'>
      {items.length == 0 ? <div className='alert alert-info'>{noConditionsText}</div> : null}

      {items.map((item, index) => {
        const className: string = item?.evaluator ?? '';
        const evaluator = findEvaluator(className);
        const args = argumentsOf(item);

        return <ItemCard
          key={index}
          badge={<span className='badge badge-info'>{index == 0 ? t('IF') : t('AND')}</span>}
          icon={evaluator ? evaluator.icon : 'fas fa-triangle-exclamation'}
          title={evaluator ? t(evaluator.title) : t('Unknown condition')}
          description={evaluator ? t(evaluator.description) : ''}
          index={index}
          count={items.length}
          readonly={readonly}
          onMove={(delta) => list.move(index, delta)}
          onDelete={() => list.remove(index)}
        >
          {evaluator
            ? <ArgumentsEditor
              definition={evaluator}
              value={args}
              readonly={readonly}
              onChange={(a) => list.update(index, { ...item, arguments: a })}
            />
            : <UnknownClassNotice className={className} args={args} />
          }
        </ItemCard>;
      })}

      {readonly ? null : <div className='flex flex-col gap-1 mt-2'>
        <div className='text-sm text-gray-500'>{t('Add a condition')}:</div>
        <div className='flex gap-2 flex-wrap'>
          {EVALUATORS.map((action) => <button
            key={action.className}
            className='btn btn-add-outline'
            title={t(action.description)}
            onClick={() => list.add(createCondition(action))}
          >
            <span className='icon'><i className={action.icon} /></span>
            <span className='text'>{t(action.title)}</span>
          </button>)}
        </div>
      </div>}
    </div>
  </AutomatFieldsContext.Provider>;
}

export default ConditionsEditor;
