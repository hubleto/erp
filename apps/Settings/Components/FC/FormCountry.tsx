import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form from '@hubleto/react-ui/components/fc/Form';

const componentName = 'FormCountry'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Settings';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** FormCountry: one country. All columns are rendered from the model's description. */
const FormCountry = (props: FormProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Country'}
    urlSlug='settings/countries'
    title={{field: 'name', sub: T.translate('Country')}}
    {...props}
  ></Form>;
}

export default FormCountry;
