import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';

export interface FormNotificationProps extends FormProps {}

const componentName = 'FormNotification'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Notifications';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

export const recordUrl = (url: string): string => {
  const isAbsolute = url.startsWith('http://') || url.startsWith('https://') || url.startsWith('/');
  if (isAbsolute) return url;
  return globalThis.hubleto.config.projectUrl + '/' + url;
}

/** TabDefault */
const TabDefault = (props: FormNotificationProps) => {
  const url: string = useRecordField('url', '');

  return <div className='flex gap-2'>
    <div className='flex-3'>
      <Input field='id_to' />
      <Input field='subject' />
      <Input field='url' />
      {url != '' ? <a className='btn btn-small btn-transparent mb-2' href={recordUrl(url)} target='_blank'>
        <span className='icon'><i className='fas fa-arrow-up-right-from-square' /></span>
        <span className='text'>{T.translate('Open record')}</span>
      </a> : null}
      <Input field='model' />
      <Input field='record_id' />
      <Input field='body' />
    </div>
    <div className='flex-1'>
      <Input field='id_from' />
      <Input field='priority' />
      <Input field='category' />
      <Input field='tags' />
      <Input field='datetime_sent' />
    </div>
  </div>;
}

/** FormNotification */
const FormNotification = (props: FormNotificationProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Notification'}
    urlSlug='notifications'
    endpointParams={{}}
    onAfterFormInitialized={(form: any) => {}}
    title={{field: 'subject', sub: T.translate('Notification')}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
  ></Form>;
}

export default FormNotification;
