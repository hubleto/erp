import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';

const componentName = 'FormCalendarSyncSource'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/CalendarSync';
const T = new Translator(parentApp + '/Loader', 'Components/FormSource');

/** TabDefault */
const TabDefault = () => {
  const type = useRecordField<string>('type');

  return <>
    <Input field='name' />
    <Input field='type' />
    <Input field='link' />
    {type == 'google' ?
      <div className="alert-info mt-1">
        {T.translate('Enter the Calendar ID from the settings of your calendar in Google Calendar (look at the bottom of the page).')}
        <br/> {T.translate('It should be in the form of')} <span>{'<'}Google Calendar identifier{'>'}@group.calendar.google.com</span>.
        <br/> {T.translate('The calendar must also be set to public or the API Key specified in the config file must have access to it.')}
      </div>
    : null}
    {type == 'ics' ?
      <div className="alert-info mt-1">
        {T.translate('Enter the URL that points to an ICS file.')}
      </div>
    : null}
    <Input field='active' />
    {type == 'google' ?
      <div className="alert-warning mt-1">
        {T.translate('When using Google calendar, make sure you define an API key in ConfigEnv.php: $config[\'google-api-key\'] = ...')}
      </div>
    : null}
  </>;
}

/** FormCalendarSyncSource */
const FormCalendarSyncSource = (props: FormProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Source'}
    urlSlug=''
    title={{field: 'name', sub: T.translate('Calendar source')}}
    tabs={{default: {content: () => <TabDefault />}}}
    {...props}
  ></Form>;
}

export default FormCalendarSyncSource;
