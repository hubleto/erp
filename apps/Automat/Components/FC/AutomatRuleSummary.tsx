import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import {
  type RuleItem, type RuleKind,
  TRIGGER_ON_MODEL_AFTER_UPDATE, TRIGGER_ON_AFTER_USER_SIGN_IN,
  summarizeItem,
} from './AutomatCatalog';

const componentName = 'AutomatRuleSummary';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Human readable name of a record model (model class), e.g. "Deals > Deal".
 *
 * @param enumValues Enum values of the `model` column (from form inputs or table columns description).
 * @param model Fully qualified model class name.
 */
export const recordModelLabel = (enumValues: any, model: string): string => {
  if (!model) return '';
  return enumValues?.[model] ?? String(model).split('\\').pop();
}

export const describeTrigger = (trigger: string, recordModel: string): string => {
  switch (trigger) {
    case TRIGGER_ON_MODEL_AFTER_UPDATE:
      return recordModel
        ? t('an existing record of model') + ' "' + recordModel + '" ' + t('is saved')
        : t('an existing record of any model is saved');
    case TRIGGER_ON_AFTER_USER_SIGN_IN:
      return t('any user signs in');
    default:
      return trigger || '?';
  }
}

/** Plain-language WHEN / IF / THEN overview of an automat. Used in the form and in table cards. */
const AutomatRuleSummary = (props: {
  trigger: string,
  recordModel: string,
  conditions: Array<RuleItem>,
  actions: Array<RuleItem>,
  compact?: boolean,
}) => {
  const line = (label: string, badgeClass: string, content: any) => <div className='flex gap-2 items-start'>
    <span className={'badge ' + badgeClass + ' shrink-0 w-[5em] justify-center'}>{label}</span>
    <div className='grow'>{content}</div>
  </div>;

  const list = (kind: RuleKind, items: Array<RuleItem>, joiner: string) => items.map((item, i) => <div key={i}>
    {i > 0 ? <span className='text-gray-500 text-sm'>{joiner} </span> : null}
    {summarizeItem(kind, item, t)}
  </div>);

  return <div className={'flex flex-col ' + (props.compact ? 'gap-1 text-sm' : 'gap-2')}>
    {line(t('WHEN'), 'badge-secondary', describeTrigger(props.trigger, props.recordModel))}
    {line(t('IF'), 'badge-info', props.conditions.length == 0
      ? <i className='text-gray-500'>{t('always (no conditions)')}</i>
      : list('condition', props.conditions, t('and'))
    )}
    {line(t('THEN'), 'badge-violet', props.actions.length == 0
      ? <i className='text-gray-500'>{t('nothing (no actions)')}</i>
      : list('action', props.actions, t('then'))
    )}
  </div>;
}

export default AutomatRuleSummary;
