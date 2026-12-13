import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';

export interface FormRecordLogProps extends FormProps {}

const componentName = 'FormRecordLog'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Logs';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormRecordLogProps) => {
  return <>
    <Input field='datetime' />
    <Input field='type' />
    <Input field='context' />
    <Input field='model' />
    <Input field='record_id' />
    <Input field='message' />
    <Input field='priority' />
    <Input field='id_user' />
    <Input field='ip' />
  </>;
}

/** FormRecordLog: a logged create, update or delete of a record (read-only). */
const FormRecordLog = (props: FormRecordLogProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/RecordLog'}
    urlSlug='logs/records'
    title={{fields: ['model', 'id'], sub: T.translate('Record log')}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
  ></Form>;
}

export default FormRecordLog;
