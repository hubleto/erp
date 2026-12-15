import React from 'react';

/** Labelled input in the standard Hubleto look. Used by editors of conditions and actions. */
const Field = (props: { key?: any, title: string, hint?: string, children: any }) => {
  return <div className='input-wrapper grow'>
    <label className='input-label'>
      {props.title}
      {props.hint ? <i className='fas fa-circle-question ml-2' title={props.hint} /> : null}
    </label>
    <div className='input-body'>{props.children}</div>
  </div>;
}

export default Field;
