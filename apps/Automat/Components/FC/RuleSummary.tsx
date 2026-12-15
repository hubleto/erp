import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type RuleItem } from './Interfaces';
import { findTrigger, summarizeAction, summarizeCondition } from './Catalog';
import { useAutomatActions } from './Hooks/useAutomatActions';
import { useAutomatTriggers } from './Hooks/useAutomatTriggers';

const componentName = 'RuleSummary';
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

/**
 * Text of the WHEN line. Uses triggers loaded by useAutomatTriggers().
 *
 * @param trigger Name of the trigger.
 * @param recordModel Label of the selected record model. Shown only for triggers with a selectable record model.
 */
export const describeTrigger = (trigger: string, recordModel: string): string => {
  const definition = findTrigger(trigger);
  if (!definition) return (trigger || '?') + ' (' + t('trigger not available') + ')';
  if (!definition.recordModelSelectable) return definition.summary;
  return definition.summary + ', ' + (recordModel
    ? t('record model') + ' "' + recordModel + '"'
    : t('any record model')
  );
}

/**
 * Value of the `is_enabled` column as boolean. The value may come as 1/0, '1'/'0' or true/false.
 * Missing value means enabled (default of the column).
 */
export const isAutomatEnabled = (value: any): boolean => (value === undefined || value === null || value === '' || value == 1);

/** Plain-language WHEN / IF / THEN overview of an automat. Used in the form and in table cards. */
const RuleSummary = (props: {
  trigger: string,
  recordModel: string,
  conditions: Array<RuleItem>,
  actions: Array<RuleItem>,
  compact?: boolean,
  /** true / false = show whether the automat is enabled. Not set = do not show (e.g. for examples). */
  enabled?: boolean,
}) => {
  useAutomatActions(); // re-render when actions are loaded, so that they are summarized properly
  const triggersState = useAutomatTriggers(); // the same for triggers

  const line = (label: string, badgeClass: string, content: any) => <div className='flex gap-2 items-start'>
    <span className={'badge ' + badgeClass + ' shrink-0 w-[5em] justify-center'}>{label}</span>
    <div className='grow'>{content}</div>
  </div>;

  const list = (
    items: Array<RuleItem>,
    summarize: (item: RuleItem, t: (s: string) => string) => string,
    joiner: string,
  ) => items.map((item, i) => <div key={i}>
    {i > 0 ? <span className='text-gray-500 text-sm'>{joiner} </span> : null}
    {summarize(item, t)}
  </div>);

  const disabled = props.enabled === false;
  const gapClass = props.compact ? 'gap-1' : 'gap-2';

  return <div className={'flex flex-col ' + gapClass + (props.compact ? ' text-sm' : '')}>
    {props.enabled === undefined ? null
      : disabled
        ? line(t('OFF'), 'badge-danger', <b className='text-red-700'>{t('Disabled. This automat does not run until it is enabled.')}</b>)
        : line(t('ON'), 'badge-success', <span className='text-green-700'>{t('Enabled. This automat runs automatically.')}</span>)
    }
    <div className={'flex flex-col ' + gapClass + (disabled ? ' opacity-50' : '')}>
      {line(t('WHEN'), 'badge-secondary', triggersState.loading
        ? <i className='text-gray-500'>{props.trigger}</i>
        : describeTrigger(props.trigger, props.recordModel)
      )}
      {line(t('IF'), 'badge-info', props.conditions.length == 0
        ? <i className='text-gray-500'>{t('always (no conditions)')}</i>
        : list(props.conditions, summarizeCondition, t('and'))
      )}
      {line(t('THEN'), 'badge-violet', props.actions.length == 0
        ? <i className='text-gray-500'>{t('nothing (no actions)')}</i>
        : list(props.actions, summarizeAction, t('then'))
      )}
    </div>
  </div>;
}

export default RuleSummary;
