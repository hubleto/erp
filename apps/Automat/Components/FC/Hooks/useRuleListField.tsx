import React from 'react';
import { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import { type RuleItem } from '../Interfaces';
import { parseRuleList, serializeRuleList } from '../Catalog';

export interface RuleListField {
  items: Array<RuleItem>,
  /** Set if the value of the column is not a valid list. Items are empty then. */
  error: string,
  readonly: boolean,
  add: (item: RuleItem) => void,
  update: (index: number, item: RuleItem) => void,
  move: (index: number, delta: number) => void,
  remove: (index: number) => void,
}

/**
 * Items of a column of the automat form holding a JSON list of conditions or actions (`conditions`, `actions`).
 * The column holds a JSON string; every change is written back to the form as a JSON string.
 */
export const useRuleListField = (field: string): RuleListField => {
  const form = React.useContext(FormMetaContext);
  const value = useRecordField(field);
  const { items, error } = parseRuleList(value);

  const save = (newItems: Array<RuleItem>) => {
    form.changeField({ field: field }, serializeRuleList(newItems));
  };

  return {
    items: items,
    error: error,
    readonly: !!form.readonly,
    add: (item) => save([...items, item]),
    update: (index, item) => save(items.map((it, i) => (i == index ? item : it))),
    move: (index, delta) => {
      const target = index + delta;
      if (target < 0 || target >= items.length) return;
      const newItems = [...items];
      [newItems[index], newItems[target]] = [newItems[target], newItems[index]];
      save(newItems);
    },
    remove: (index) => save(items.filter((it, i) => i != index)),
  };
};
