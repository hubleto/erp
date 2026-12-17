import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';

const componentName = 'FormSharedCalendar'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Calendar';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** Link to the shared calendar in ICS format, shown for saved shares. */
const ShareLink = () => {
  const id = useRecordField<number>('id');
  const shareKey = useRecordField<string>('share_key');

  if (!(id > 0)) return null;

  const url = globalThis.hubleto.config.projectUrl + '/calendar/' + shareKey + '/ics';

  return <div className="flex gap-2 mt-4 input-element">
    <input type="text" className="flex-grow bg-muted" value={url} readOnly={true}/>
    <button className="btn btn-primary px-2" onClick={() => navigator.clipboard.writeText(url)}>
      {T.translate('Copy share link')}
    </button>
  </div>;
}

/** TabDefault */
const TabDefault = () => {
  return <>
    <Input field='id_owner' />
    <Input field='calendar' />
    <Input field='view_details' />
    <Input field='enabled' />
    <div className="flex align-middle justify-between">
      <div><Input field='date_from' /></div>
      <div><Input field='date_to' /></div>
    </div>
    <ShareLink />
  </>;
}

/** FormSharedCalendar */
const FormSharedCalendar = (props: FormProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/SharedCalendar'}
    urlSlug=''
    title={{field: 'calendar', sub: T.translate('Shared calendar')}}
    tabs={{default: {content: () => <TabDefault />}}}
    {...props}
  ></Form>;
}

export default FormSharedCalendar;
