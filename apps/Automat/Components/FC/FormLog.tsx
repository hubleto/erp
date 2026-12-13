import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';

export interface FormLogProps extends FormProps {}

const componentName = 'FormLog'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormLogProps) => {
  return <>
    <Input field='logged_on' />
    <Input field='level' />
    <Input field='message' />
    <Input field='id_automat' />
    <Input field='action' />
    <Input field='record_model' />
    <Input field='record_id' />
    <Input field='id_user' />
  </>;
}

/** FormLog */
const FormLog = (props: FormLogProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Log'}
    urlSlug='automats/logs'
    endpointParams={{}}
    title={{field: 'id', sub: T.translate('Automat log')}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
  ></Form>;
}

export default FormLog;
