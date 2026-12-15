import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';

const componentName = 'UnknownClassNotice';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/**
 * Read-only notice for a configured condition or action whose class is not available in the editor
 * (e.g. its app is disabled or the class was renamed). Shows the stored class and arguments.
 * The item can still be moved or removed in its card, and edited in the "Edit as JSON" section.
 */
const UnknownClassNotice = (props: { className: string, args: any }) => {
  return <div className='flex flex-col gap-1'>
    <div className='alert alert-warning'>
      {props.className
        ? <>{t('The class')} <code>{props.className}</code> {t('is not available (e.g. its app is disabled or the class was renamed).')}</>
        : t('No class is set.')
      }
      {' '}{t('Edit it in the "Edit as JSON" section below.')}
    </div>
    <div className='text-sm text-gray-500'>
      {t('Arguments')}: <code>{JSON.stringify(props.args ?? {})}</code>
    </div>
  </div>;
}

export default UnknownClassNotice;
