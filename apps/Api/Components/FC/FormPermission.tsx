import React, { useEffect, useState } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import request from '@hubleto/react-ui/core/Request';

export interface FormPermissionProps extends FormProps {}

const componentName = 'FormPermission'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Api';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** App with its API controllers, see Controllers\ApiControllers. */
interface ApiControllersOfApp {
  app: string,
  controllers: Array<string>,
}

/** ControllerPicker: selects the app and the API controller from the API controllers with REST access of the enabled apps. */
const ControllerPicker = () => {
  const form = React.useContext(FormMetaContext);
  const app: string = useRecordField('app', '') ?? '';
  const controller: string = useRecordField('controller', '') ?? '';

  const [apps, setApps] = useState<Array<ApiControllersOfApp>>([]);
  const [allControllers, setAllControllers] = useState('*');
  const [error, setError] = useState('');

  useEffect(() => {
    request.get(
      'api/controllers',
      {},
      (data: any) => {
        setApps(Array.isArray(data?.apps) ? data.apps : []);
        setAllControllers(data?.allControllers ?? '*');
      },
      (err: any) => { setError(err?.message ?? T.translate('The list of API controllers could not be loaded.')); }
    );
  }, []);

  if (form.readonly) return null;

  const controllersOfApp: Array<string> = apps.find((a: ApiControllersOfApp) => a.app == app)?.controllers ?? [];

  return <div className='card mt-2'>
    <div className='card-header'>{T.translate('Select from the API controller to give permission to')}</div>
    <div className='card-body flex flex-col gap-2'>
      {error ? <div className='alert alert-danger'>{error}</div> : null}
      <div>
        <label>{T.translate('App')}</label>
        <select value={apps.some((a: ApiControllersOfApp) => a.app == app) ? app : ''} onChange={(e) => form.changeRecord({app: e.target.value, controller: ''})}>
          <option value=''>-- {T.translate('select')} --</option>
          {apps.map((a: ApiControllersOfApp) => <option key={a.app} value={a.app}>{a.app}</option>)}
        </select>
      </div>
      <div>
        <label>{T.translate('Controller')}</label>
        <select value={controller == allControllers || controllersOfApp.includes(controller) ? controller : ''} onChange={(e) => form.changeRecord({controller: e.target.value})} disabled={controllersOfApp.length == 0}>
          <option value=''>-- {T.translate('select')} --</option>
          <option value={allControllers}>{allControllers} ({T.translate('all API controllers of the app')})</option>
          {controllersOfApp.map((c: string) => <option key={c} value={c}>{c}</option>)}
        </select>
      </div>
    </div>
  </div>;
}

/** TabDefault */
const TabDefault = (props: FormPermissionProps) => {
  return <>
    <Input field='id_key' />
    <ControllerPicker />
    <Input field='app' customInputProps={{readonly: true}}/>
    <Input field='controller' customInputProps={{readonly: true}}/>
  </>;
}

/** FormPermission */
const FormPermission = (props: FormPermissionProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Permission'}
    urlSlug='api/permissions'
    title={{field: 'id', sub: T.translate('Permission')}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
  ></Form>;
}

export default FormPermission;

