import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import TableReviews from './TableReviews';

export interface FormVersionProps extends FormProps {}

const componentName = 'FormVersion'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/AppXXX';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormVersionProps) => {
  const form = React.useContext(FormMetaContext);

  return <div className='flex gap-2 h-full'>
    <div className='flex-3'>
      <Input field='uid' customInputProps={{readonly: true}} />
      <Input field='id_document' />
      <Input field='version' />
      <Input field='file' />
      <Input field='notes' />
      <Input field='created_on' />
      <Input field='id_created_by' />
    </div>
    <div className='card flex-1'>
        <div className='card-header'>{T.translate('Reviews')}</div>
        <div className='card-body'>
          {form.id > 0 ?
            <TableReviews
              tag={"table_documents_versions_reviews"}
              parentForm={form}
              uid={props.uid + "_table_documents_versions_reviews"}
              idDocument={form.getRecord().id_document}
              idVersion={form.id}
            />
          :
            <div className="badge badge-info">{T.translate('First create the document version to add document reviews.')}</div>
          }
        </div>
    </div>
  </div>;
}

/** FormVersion */
const FormVersion = (props: FormVersionProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Version'}
    urlSlug='documents/versions'
    endpointParams={{}}
    onAfterFormInitialized={(form: any) => {}}
    title={{field: 'version', sub: T.translate('Version')}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
  ></Form>;
}

export default FormVersion;
