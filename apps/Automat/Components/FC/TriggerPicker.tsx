import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import { type TriggerDefinition } from './Interfaces';
import { TRIGGER_ON_MODEL_AFTER_UPDATE, findTrigger, parseRuleList } from './Catalog';
import { useAutomatTriggers } from './Hooks/useAutomatTriggers';

const componentName = 'TriggerPicker';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/** Icon, title, app and description of a trigger. */
const TriggerInfo = (props: { definition: TriggerDefinition, large?: boolean }) => {
  const d = props.definition;
  return <div className='flex gap-3 items-start w-full text-left'>
    <div className={
      'shrink-0 flex items-center justify-center rounded bg-primary/10 text-primary '
      + (props.large ? 'w-12 h-12 text-xl' : 'w-8 h-8')
    }>
      <i className={d.icon} />
    </div>
    <div className='grow flex flex-col gap-1 font-normal'>
      <div className='flex flex-wrap items-center gap-2'>
        <b className={props.large ? 'text-lg' : ''}>{d.title}</b>
        {d.app ? <span className='badge badge-info text-xs'>{d.app}</span> : null}
      </div>
      <div className='text-sm text-gray-500 whitespace-normal'>{d.description}</div>
      {props.large && d.model ? <div className='text-sm'>
        <i className='fas fa-database mr-1 text-gray-400' />{t('The saved record is')}: <b>{d.modelLabel}</b>
      </div> : null}
    </div>
  </div>;
}

/**
 * Modal with all available triggers as cards, grouped by the app which provides them, with a search.
 */
const TriggerPickerModal = (props: {
  triggers: Array<TriggerDefinition>,
  selectedTrigger: string,
  /** If true, a warning is shown that conditions and actions are kept. */
  hasRules: boolean,
  onSelect: (definition: TriggerDefinition) => void,
  onClose: () => void,
}) => {
  const [query, setQuery] = React.useState<string>('');

  // filter by the search query and group by app, keeping the order of the API
  const q = query.trim().toLowerCase();
  const groups: Array<{ app: string, triggers: Array<TriggerDefinition> }> = [];
  props.triggers
    .filter((d) => q == '' || (d.app + ' ' + d.title + ' ' + d.description + ' ' + d.trigger).toLowerCase().includes(q))
    .forEach((d) => {
      let group = groups.find((g) => g.app == d.app);
      if (!group) { group = { app: d.app, triggers: [] }; groups.push(group); }
      group.triggers.push(d);
    })
  ;

  return <Modal
    uid='automat_trigger_picker'
    type='centered large'
    title={t('Select the trigger - the event which starts this automat')}
    renderHeader={true}
    renderCloseButton={true}
    onClose={() => props.onClose()}
  >
    <div className='flex flex-col gap-3 p-2'>
      {props.hasRules ? <div className='text-sm text-yellow-800'>
        <i className='fas fa-triangle-exclamation mr-1' />
        {t('Conditions and actions are kept. Check them after changing the trigger, the saved record and its fields may be different.')}
      </div> : null}
      <div className='flex items-center gap-2'>
        <i className='fas fa-magnifying-glass text-gray-400' />
        <input
          type='text'
          className='grow'
          autoFocus
          value={query}
          placeholder={t('Search triggers, e.g. record, sign in, invoice, ...')}
          onChange={(e) => setQuery(e.target.value)}
        />
      </div>
      {groups.length == 0 ? <div className='text-sm text-gray-500'>{t('No triggers match your search.')}</div> : null}
      {groups.map((group) => <div key={group.app} className='flex flex-col gap-1'>
        <div className='text-xs uppercase text-gray-500 font-semibold'>{group.app || t('Other')}</div>
        <div className='grid grid-cols-1 lg:grid-cols-2 gap-2'>
          {group.triggers.map((d) => <button
            key={d.trigger}
            className={
              'btn btn-transparent h-auto p-2 border rounded items-start '
              + (d.trigger == props.selectedTrigger ? 'border-primary bg-primary/10' : 'border-gray-200')
            }
            onClick={() => props.onSelect(d)}
          >
            <TriggerInfo definition={d} />
          </button>)}
        </div>
      </div>)}
    </div>
  </Modal>;
}

/**
 * Trigger of an automat. Shows the selected trigger; another trigger is selected in a modal (TriggerPickerModal).
 * Triggers come from the `automats/api/get-triggers` API.
 *
 * Selecting a trigger also sets the record model: the fixed model of the trigger, or (for triggers with
 * a selectable record model) the previously selected one.
 */
const TriggerPicker = () => {
  const form = React.useContext(FormMetaContext);
  const trigger: string = useRecordField('trigger', TRIGGER_ON_MODEL_AFTER_UPDATE) ?? TRIGGER_ON_MODEL_AFTER_UPDATE;
  const model: string = useRecordField('model', '') ?? '';
  const conditions = parseRuleList(useRecordField('conditions'));
  const actions = parseRuleList(useRecordField('actions'));
  const { triggers, loading, error } = useAutomatTriggers();
  const [showModal, setShowModal] = React.useState<boolean>(false);

  const readonly = !!form.readonly;
  const selected = triggers.find((d) => d.trigger == trigger) ?? null;

  const select = (definition: TriggerDefinition) => {
    const current = findTrigger(trigger);
    const newModel = definition.recordModelSelectable
      ? (current?.recordModelSelectable ? model : '')
      : (definition.model ?? '');

    form.changeRecord({ trigger: definition.trigger, model: newModel });
    setShowModal(false);
  };

  return <div className='card'>
    <div className='card-header flex items-center gap-2'>
      <span className='badge badge-secondary'>{t('WHEN')}</span>
      <span>{t('Trigger - the event which starts this automat')}</span>
      <div className='grow'></div>
      {!readonly && !loading && !error ? <button
        className={'btn btn-small ' + (selected ? 'btn-transparent' : 'btn-add-outline')}
        onClick={() => setShowModal(true)}
      >
        <span className='icon'><i className={selected ? 'fas fa-arrows-rotate' : 'fas fa-hand-pointer'} /></span>
        <span className='text'>{selected ? t('Change trigger') : t('Select trigger')}</span>
      </button> : null}
    </div>
    <div className='card-body flex flex-col gap-3'>
      {loading ? <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2' />{t('Loading triggers...')}</div> : null}
      {error ? <div className='alert alert-danger'>{t('Triggers could not be loaded')}: {error}</div> : null}

      {selected ? <TriggerInfo definition={selected} large /> : null}
      {!loading && !error && !selected ? <div className='alert alert-warning'>
        {trigger
          ? <>{t('The trigger')} <code>{trigger}</code> {t('is not available (the app which provides it may be disabled). This automat does not run. Select another trigger.')}</>
          : t('Select a trigger.')
        }
      </div> : null}
    </div>

    {showModal ? <TriggerPickerModal
      triggers={triggers}
      selectedTrigger={trigger}
      hasRules={!!selected && (conditions.items.length > 0 || actions.items.length > 0)}
      onSelect={select}
      onClose={() => setShowModal(false)}
    /> : null}
  </div>;
}

export default TriggerPicker;
