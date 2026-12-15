import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';

const componentName = 'ItemCard';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/** Card of one condition or action: badge, icon, title, buttons to move and remove it, and its editor. */
const ItemCard = (props: {
  key?: any,
  /** E.g. IF / AND for conditions, THEN / AND THEN for actions. */
  badge: React.ReactNode,
  icon: string,
  title: string,
  /** Shown above the editor, if not empty. */
  description?: string,
  index: number,
  count: number,
  readonly: boolean,
  onMove: (delta: number) => void,
  onDelete: () => void,
  children: any,
}) => {
  const { index, count, readonly } = props;

  return <div className='card'>
    <div className='card-header flex items-center gap-2'>
      {props.badge}
      <i className={props.icon} />
      <b>{props.title}</b>
      <div className='grow'></div>
      {readonly ? null : <div className='flex gap-1'>
        <button className='btn btn-transparent btn-small' disabled={index == 0} title={t('Move up')} onClick={() => props.onMove(-1)}>
          <span className='icon'><i className='fas fa-arrow-up' /></span>
        </button>
        <button className='btn btn-transparent btn-small' disabled={index == count - 1} title={t('Move down')} onClick={() => props.onMove(1)}>
          <span className='icon'><i className='fas fa-arrow-down' /></span>
        </button>
        <button className='btn btn-delete-outline btn-small' title={t('Remove')} onClick={() => props.onDelete()}>
          <span className='icon'><i className='fas fa-trash-can' /></span>
        </button>
      </div>}
    </div>
    <div className='card-body flex flex-col gap-2'>
      {props.description ? <div className='text-sm text-gray-500'>{props.description}</div> : null}
      {props.children}
    </div>
  </div>;
}

export default ItemCard;
