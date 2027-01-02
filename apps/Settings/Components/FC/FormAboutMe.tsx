import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormMeta, type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import SaveButton from '@hubleto/react-ui/components/fc/FormComponents/SaveButton';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import Divider from '@hubleto/react-ui/components/fc/FormComponents/Divider';

export interface FormAboutMeProps extends FormProps {}

const componentName = 'FormAboutMe'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Settings';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = () => {
  const photo: any = useRecordField('photo', '');
  const photoUrl = photo?.fileData || (typeof photo == 'string' && photo != '' ? globalThis.hubleto.config.uploadUrl + '/' + photo : '');

  return <div className='w-full flex flex-col gap-2'>
    <div className="p-4 text-center">
      {photoUrl ?
        <img src={photoUrl} className='max-w-32 max-h-32 rounded-xl mx-auto' />
      : <i className="fas fa-user text-primary text-[8em]"></i>}
      <div className='mt-2'>
        <Input field='photo' renderOnlyInputField />
      </div>
    </div>
    <Divider>{T.translate('About me')}</Divider>
    <Input field='first_name' />
    <Input field='last_name' />
    <Input field='nick' />
    <Input field='position' />
    <Input field='email' readonly={true} />
    <Input field='phone_1' />
    <Input field='phone_2' />
    <Input field='language' />
    <Input field='timezone' />
  </div>;
}

/**
 * Profile of the signed-in user. Saved by `settings/save-my-profile`, which accepts only the fields editable here
 * (`api/record/save` of users is permitted only to administrators).
 */
const FormAboutMe = (props: FormAboutMeProps) => {
  const endpoint = {
    describeForm: 'api/form/describe',
    describeFormAndLoadRecord: 'api/form-describe-and-load',
    getRecord: 'api/record/get',
    ...(globalThis.hubleto.config.defaultFormEndpoint ?? {}),
    saveRecord: 'settings/save-my-profile',
    deleteRecord: '',
  };

  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={'Hubleto/App/Community/Auth/Models/User'}
    urlSlug=''
    title={{fields: ['first_name', 'last_name'], sub: ''}}
    tabs={{default: {content: () => <TabDefault />}}}
    {...props}
    endpoint={endpoint}
    // Users may not modify records of users in general (canUpdate is false), but may save their own profile.
    onAfterRecordLoaded={(form: FormMeta) => form.setReadonly(false)}
    renderSaveButton={(form: FormMeta) => <FormMetaContext.Provider value={{...form, permissions: {...form.permissions, canUpdate: true}}}>
      <SaveButton />
    </FormMetaContext.Provider>}
  ></Form>;
}

export default FormAboutMe;
