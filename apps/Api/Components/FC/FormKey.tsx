import React, { useState, createRef } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import VarcharInput from '@hubleto/react-ui/components/fc/Inputs/Varchar';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import request from '@hubleto/react-ui/core/Request';
import TableUsages from './TableUsages';
import TablePermissions from './TablePermissions';

export interface FormKeyProps extends FormProps {}

const componentName = 'FormKey'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Api';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** KeySecretPanel: generates the API key (shown once) or rotates it. See Controllers\KeySecret. */
const KeySecretPanel = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  const keyPrefix: string = useRecordField('key_prefix', '');

  const [generated, setGenerated] = useState(null);
  const [error, setError] = useState(null);

  if (form.id <= 0) {
    return <div className='alert alert-info mb-2'>{T.translate('Save the key first. Then generate the API key here.')}</div>;
  }

  const runAction = (action: string, confirmText: string) => {
    if (!confirm(confirmText)) return;

    setGenerated(null);
    setError(null);

    request.post(
      'api/keys/' + form.id + '/secret',
      {action: action},
      {},
      (data: any) => {
        setGenerated(data);
        if (data.idKey == form.id) {
          // not a change made by the user: the record store is updated without marking the form as changed
          form.recordStore.setRecord((prev: any) => ({...prev, key_prefix: data.keyPrefix}));
        }
      },
      (err: any) => { setError(err); }
    );
  }

  return <div className='card mb-2'>
    <div className='card-header'>{T.translate('API key')}</div>
    <div className='card-body flex flex-col gap-2'>
      {keyPrefix ?
        <div>{T.translate('The key starts with')}: <b className='font-mono'>{keyPrefix}...</b></div>
      :
        <div className='alert alert-warning'>{T.translate('No API key was generated yet. Generate the key before using it.')}</div>
      }
      <div className='flex gap-2 flex-wrap'>
        <button
          className='btn btn-primary-outline'
          onClick={() => runAction('generate', keyPrefix
            ? T.translate('Generate a new key? The current key stops working immediately.')
            : T.translate('Generate the API key?')
          )}
        >
          <span className='icon'><i className='fas fa-key'></i></span>
          <span className='text'>{keyPrefix ? T.translate('Generate new key') : T.translate('Generate key')}</span>
        </button>
        {keyPrefix ?
          <button
            className='btn btn-transparent'
            onClick={() => runAction('rotate', T.translate('Rotate the key? A new key with the same settings and permissions is created. The current key stays valid for 7 days at most, so the integration can switch to the new key.'))}
          >
            <span className='icon'><i className='fas fa-rotate'></i></span>
            <span className='text'>{T.translate('Rotate key')}</span>
          </button>
        : null}
      </div>
      {generated ?
        <div className='alert alert-success flex-col items-start gap-2'>
          <b>{T.translate('Copy the API key now. It is not shown again, only its hash is stored.')}</b>
          <pre className='font-mono text-sm select-all bg-white p-2 w-full whitespace-pre-wrap break-all'>{generated.key}</pre>
          {generated.idKey != form.id ?
            <a className='btn btn-transparent' href={globalThis.hubleto.config.projectUrl + '/api/keys/' + generated.idKey}>
              <span className='icon'><i className='fas fa-arrow-right'></i></span>
              <span className='text'>{T.translate('Open the new key')}</span>
            </a>
          : null}
        </div>
      : null}
      {error ? <div className='alert alert-danger'>{error.message ?? T.translate('The key could not be generated.')}</div> : null}
    </div>
  </div>;
}

/** TabDefault */
const TabDefault = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  const keyPrefix: string = useRecordField('key_prefix', '');
  const [showExamples, setShowExamples] = useState(false);

  return <div className='flex-dyn'>
    <div className='flex-5'>
      <Input field='name' />
      <Input field='is_enabled' customInputProps={{yesText: T.translate('Enabled')}} />
      <Input field='valid_from' />
      <Input field='valid_until' />
      <Input field='id_on_behalf_of_user' />
      <Input field='id_on_behalf_of_company' />
      <Input field='oauth_client_id' />
      <Input field='oauth_required_scope' />
      <Input field='rate_limit_max_requests' />
      <Input field='rate_limit_period' />
      <Input field='notes' />
      <Input field='ip_address_blacklist' />
      <Input field='ip_address_whitelist' />
    </div>
    <div className='flex-1'>
      {/* examples can be applied only before the API key is generated, see Controllers\ApplyExample */}
      {form.readonly || keyPrefix ? null : <div>
        <button className='btn btn-transparent' onClick={() => setShowExamples(true)}>
          <span className='icon'><i className='fas fa-lightbulb'></i></span>
          <span className='text'>{T.translate('Show examples')}</span>
        </button>
      </div>}
      {showExamples ? <ExamplesModal
        uid={props.uid + '_examples_modal'}
        onClose={() => setShowExamples(false)}
      /> : null}
    </div>
  </div>;
}

/** TabKeyGenerator */
const TabKeyGenerator = (props: FormKeyProps) => {
  return <>
    <KeySecretPanel {...props} />
  </>;
}

/** Returns the curl command of a call to api/call. */
const curlCommand = (apiKey: string, oauthConfigured: boolean, body: any): string => {
  return "curl -X POST '" + globalThis.hubleto.config.projectUrl + "/api/call' \\\n"
    + "  -H 'Content-Type: application/json' \\\n"
    + "  -H 'X-Api-Key: " + apiKey + "' \\\n"
    + (oauthConfigured ? "  -H 'Authorization: Bearer <access token>' \\\n" : '')
    + "  -d '" + JSON.stringify(body).replace(/'/g, "'\\''") + "'";
}

/** TabTest */
const TabTest = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  const keyPrefix: string = useRecordField('key_prefix', '');

  const [testRequest, setTestRequest] = useState(null);
  const [testResponse, setTestResponse] = useState(null);

  // first permission of the key: undefined = loading, null = the key has no permissions
  const [firstPermission, setFirstPermission] = useState<any>(undefined);

  // loaded from the server, so that permissions added in the tab Permissions are used without reloading the form
  React.useEffect(() => {
    if (form.id <= 0) return;
    request.get(
      'api/record/load-table-data',
      {
        model: parentApp + '/Models/Permission',
        idKey: form.id,
        itemsPerPage: 1,
        page: 1,
        orderBy: {field: 'api_permissions.id', direction: 'asc'},
      },
      (data: any) => { setFirstPermission(data?.records?.[0] ?? null); },
      () => { setFirstPermission(null); }
    );
  }, [form.id]);

  const refInputApp = createRef();
  const refInputController = createRef();
  const refInputVars = createRef();

  /** Example of the real call (curl), for the last test. */
  const curlExample = (oauthConfigured: boolean): string => {
    let vars: any = testRequest.vars;
    try { vars = JSON.parse(testRequest.vars); } catch (ex) { }

    return curlCommand('<' + T.translate('API key') + ' ' + keyPrefix + '...>', oauthConfigured, {app: testRequest.app, controller: testRequest.controller, vars: vars});
  }

  if (form.id <= 0) return null;

  if (!keyPrefix) {
    return <div className='alert alert-warning mb-2'>{T.translate('The API key was not generated yet. Generate it first.')}</div>;
  }

  if (firstPermission === undefined) {
    return <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2'></i>{T.translate('Loading permissions of the key...')}</div>;
  }

  if (firstPermission === null) {
    return <div className='alert alert-warning mb-2'>{T.translate('The key has no permissions. Add a permission in the tab Permissions first.')}</div>;
  }

  // a permission of all API controllers of the app (*) does not name a controller to test
  const testController: string = firstPermission.controller == '*' ? '' : firstPermission.controller;

  return <>
    <div className='alert alert-info mb-2'>
      {T.translate('The test runs the API controller on the server, on behalf of the user of this key, with the permissions of this key. The checks of the key itself (enabled, valid from, valid until), of the OAuth access token, of the IP lists and of the rate limits are skipped. The API controller really runs, so it may change data. The usage is not logged.')}
    </div>
    <table className='table-default dense'>
      <thead>
        <tr><th>{T.translate('Parameter')}</th><th>{T.translate('Value')}</th></tr>
      </thead>
      <tbody>
        <tr>
          <td>{T.translate('Endpoint')}</td>
          <td className='m-2'>{globalThis.hubleto.config.projectUrl + '/api/call'}</td>
        </tr>
        <tr>
          <td>{T.translate('Key')}</td>
          <td className='m-2 font-mono'>{keyPrefix ? keyPrefix + '...' : '-'}</td>
        </tr>
        <tr>
          <td>{T.translate('App')}</td>
          <td className='m-2'><VarcharInput uid='app' value={firstPermission.app} ref={refInputApp}></VarcharInput></td>
        </tr>
        <tr>
          <td>{T.translate('Controller')}</td>
          <td className='m-2'><VarcharInput uid='controller' value={testController} ref={refInputController}></VarcharInput>
            {testController ? null : <div className='text-xs text-gray-500'>{T.translate('The key may call all API controllers of the app. Enter the controller to test.')}</div>}</td>
        </tr>
        <tr>
          <td>{T.translate('Vars')}</td>
          <td className='m-2'><VarcharInput uid='vars' value='{}' ref={refInputVars}></VarcharInput></td>
        </tr>
      </tbody>
    </table>
    <button
      className='btn btn-primary-outline mt-2'
      onClick={() => {
        let testRequest = {
          app: refInputApp.current.value,
          controller: refInputController.current.value,
          vars: refInputVars.current.value,
        }

        setTestRequest(testRequest);
        setTestResponse(null);
        request.post(
          'api/keys/' + form.id + '/test',
          testRequest,
          {},
          (data: any) => { setTestResponse(data); },
          (error: any) => { setTestResponse({httpStatus: 0, response: error, oauthConfigured: false}); }
        )
      }}
    >
      <span className='icon'><i className='fas fa-bolt'></i></span>
      <span className='text'>{T.translate('Run test')}</span>
    </button>
    {testResponse ?
      <div className='card mt-2'>
        <div className='card-header'>{T.translate('Test result')}</div>
        <div className='card-body'>
          <div className='text-sm'>{T.translate('Example of the real call')}</div>
          <pre className='text-xs bg-yellow-50 p-2 whitespace-pre-wrap'>{curlExample(testResponse.oauthConfigured)}</pre>
          <div className='text-sm mt-2'>{T.translate('HTTP status of the real call')}: <b>{testResponse.httpStatus}</b></div>
          <pre className='text-xs bg-blue-50 p-2'>{JSON.stringify(testResponse.response, null, 2)}</pre>
        </div>
      </div>
    : null}
  </>;
}

/** Example configuration of a key, see ExamplesModal. Applied by Controllers\ApplyExample. */
interface KeyExample {
  icon: string,
  title: string,
  description: string,
  values: any,
  permissions: Array<{app: string, controller: string}>,
}

/** Columns of the key sent with an example, see EXAMPLE_COLUMNS in Controllers\ApplyExample. */
const exampleColumns = [
  'is_enabled', 'valid_from', 'valid_until', 'id_on_behalf_of_user', 'id_on_behalf_of_company', 'oauth_client_id', 'oauth_required_scope',
  'rate_limit_max_requests', 'rate_limit_period', 'notes', 'ip_address_whitelist', 'ip_address_blacklist',
];

/** Returns the date and time in the given number of days, in the format of DateTime inputs. */
const dateTimeInDays = (days: number): string => {
  const d = new Date(Date.now() + days * 86400000);
  const p = (n: number) => String(n).padStart(2, '0');
  return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
}

/** ExamplesModal: example configurations of a key. A selected example is saved with its permissions (Controllers\ApplyExample), then the form reloads. */
const ExamplesModal = (props: {uid: string, onClose: () => void}) => {
  const form = React.useContext(FormMetaContext);
  const idOnBehalfOfUser: number = useRecordField('id_on_behalf_of_user', 0);
  const idOnBehalfOfCompany: number = useRecordField('id_on_behalf_of_company', 0);
  const [applying, setApplying] = useState(false);
  const [error, setError] = useState(null);

  const noOAuth = {oauth_client_id: '', oauth_required_scope: ''};
  const app = (name: string): string => 'Hubleto\\App\\Community\\' + name;

  const examples: Array<KeyExample> = [
    {
      icon: 'fa-cart-shopping',
      title: T.translate('E-shop: calculate prices'),
      description: T.translate('Valid for 1 year, at most 120 calls per minute. The e-shop calculates prices and VAT of its items.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), rate_limit_max_requests: 120, rate_limit_period: 60, notes: T.translate('E-shop integration.')},
      permissions: [
        {app: app('PriceLists'), controller: 'CalculateItem'},
        {app: app('PriceLists'), controller: 'CalculateItems'},
        {app: app('PriceLists'), controller: 'ConvertVat'},
      ],
    },
    {
      icon: 'fa-handshake',
      title: T.translate('CRM: create orders and projects from deals'),
      description: T.translate('Valid for 1 year, at most 100 calls per hour. An external workflow creates orders and projects from won deals.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), rate_limit_max_requests: 100, rate_limit_period: 3600, notes: T.translate('CRM integration.')},
      permissions: [
        {app: app('Orders'), controller: 'CreateFromDeal'},
        {app: app('Projects'), controller: 'ConvertDealToProject'},
      ],
    },
    {
      icon: 'fa-file-invoice',
      title: T.translate('Accounting: create invoices from orders'),
      description: T.translate('Valid for 90 days, then rotate the key. The accounting system creates invoices from orders.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(90), notes: T.translate('Accounting integration. Rotate the key every 90 days.')},
      permissions: [
        {app: app('Orders'), controller: 'GenerateInvoice'},
        {app: app('Invoices'), controller: 'CreateInvoiceFromOrder'},
      ],
    },
    {
      icon: 'fa-chart-line',
      title: T.translate('Reporting: read hours worked on projects'),
      description: T.translate('Valid for 1 year. A BI tool reads monthly overviews of hours worked on projects.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), notes: T.translate('Reporting integration.')},
      permissions: [
        {app: app('Projects'), controller: 'GetMonthlyOverview'},
      ],
    },
    {
      icon: 'fa-flask',
      title: T.translate('Short-lived test key'),
      description: T.translate('Valid for 1 day. For trying the API, e.g. during development of an integration.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(1), notes: T.translate('Test key. Expires in 1 day. Delete it after the test.')},
      permissions: [],
    },
    {
      icon: 'fa-server',
      title: T.translate('Internal system: never expires'),
      description: T.translate('No expiration. Only for trusted internal systems. Review the key regularly.'),
      values: {...noOAuth, is_enabled: 1, valid_until: null, notes: T.translate('Internal system. The key never expires: review it regularly and disable it when it is not used.')},
      permissions: [],
    },
    {
      icon: 'fa-pause',
      title: T.translate('Paused integration'),
      description: T.translate('The key is disabled. All its calls are refused until it is enabled again.'),
      values: {is_enabled: 0, notes: T.translate('Disabled. Enable the key when the integration is ready.')},
      permissions: [],
    },
    {
      icon: 'fa-key',
      title: T.translate('OAuth: Keycloak client'),
      description: T.translate('Calls must send an access token issued by Keycloak to the client "eshop". Requires OAuth configured in API > Settings.'),
      values: {is_enabled: 1, valid_until: dateTimeInDays(365), oauth_client_id: 'eshop', oauth_required_scope: '', notes: T.translate('OAuth with Keycloak. Issuer in API > Settings, e.g. https://auth.example.com/realms/example. The client ID is read from the claim azp of the token.')},
      permissions: [],
    },
    {
      icon: 'fa-user-shield',
      title: T.translate('OAuth: client with a required scope'),
      description: T.translate('Calls must send an access token of the client "hubleto-integration" with the scope "hubleto:api" (e.g. Auth0, Okta). Requires OAuth configured in API > Settings.'),
      values: {is_enabled: 1, valid_until: dateTimeInDays(365), oauth_client_id: 'hubleto-integration', oauth_required_scope: 'hubleto:api', notes: T.translate('OAuth with a required scope. The scope is read from the claim scope (or scp) of the token.')},
      permissions: [],
    },
  ];

  /** Saves the key with the values and permissions of the example, then reloads the form (or opens the created key). */
  const applyExample = (example: KeyExample) => {
    if (!confirm(T.translate('Apply the example "{{ title }}"? The key is saved with its values and its permissions replace all permissions of the key. This can not be undone.').replace('{{ title }}', example.title))) return;

    // current values of the form, overwritten by the example
    const record = form.getRecord() ?? {};
    const values: any = {};
    exampleColumns.forEach((column: string) => { if (column in record) values[column] = record[column]; });

    setApplying(true);
    setError(null);

    request.post(
      'api/keys/apply-example',
      {idKey: form.id, values: {...values, ...example.values}, permissions: example.permissions},
      {},
      (data: any) => {
        if (form.id > 0) {
          setApplying(false);
          props.onClose();
          form.reload();
        } else {
          window.location.href = globalThis.hubleto.config.projectUrl + '/api/keys/' + data.idKey;
        }
      },
      (err: any) => { setApplying(false); setError(err); }
    );
  }

  return <Modal
    uid={props.uid}
    type='centered large'
    title={T.translate('Examples of API keys')}
    renderHeader={true}
    renderCloseButton={true}
    onClose={() => props.onClose()}
  >
    <div className='alert alert-warning mb-2'>
      <b>{T.translate('Applying an example can not be undone.')}</b>&nbsp;
      {T.translate('The key is saved immediately with the values of the example (validity, enabled, OAuth, rate limit, notes) and the permissions of the example replace all permissions of the key. Then generate the API key.')}
    </div>
    {idOnBehalfOfUser > 0 && idOnBehalfOfCompany > 0 ? null :
      <div className='alert alert-info mb-2'>{T.translate('First select the user and the company on behalf of which the calls run, in the fields On behalf of user and On behalf of company.')}</div>
    }
    {error ? <div className='alert alert-danger mb-2'>{error.message ?? T.translate('The example could not be applied.')}</div> : null}
    <div className='grid grid-cols-1 md:grid-cols-2 gap-2'>
      {examples.map((example: KeyExample, index: number) =>
        <button
          key={index}
          className='btn btn-transparent h-auto'
          disabled={applying || !(idOnBehalfOfUser > 0) || !(idOnBehalfOfCompany > 0)}
          onClick={() => applyExample(example)}
        >
          <span className='icon'><i className={'fas ' + example.icon}></i></span>
          <span className='text text-left block'>
            <b>{example.title}</b><br/>
            <span className='text-xs'>{example.description}</span>
            {example.permissions.length > 0 ?
              <span className='text-xs block mt-1'>
                {T.translate('Permissions')}: {example.permissions.map((p) => p.app.split('\\').pop() + ' / ' + p.controller).join(', ')}
              </span>
            : null}
          </span>
        </button>
      )}
    </div>
    <div className='card mt-2'>
      <div className='card-header'>{T.translate('How it works')}</div>
      <div className='card-body flex flex-col gap-2'>
        <ul className='list-disc ml-4'>
          <li>{T.translate('External systems call the API with a POST request to api/call and send the key in the header X-Api-Key.')}</li>
          <li>{T.translate('The calls run on behalf of the user of the key, and only the API controllers in the tab Permissions can be called.')}</li>
          <li>{T.translate('The key is shown only once, when it is generated. Only its hash is stored.')}</li>
        </ul>
        <div>
          <a className='btn btn-primary' href={globalThis.hubleto.config.projectUrl + '/api/how-to-use'}>
            <span className='icon'><i className='fas fa-book'></i></span>
            <span className='text'>{T.translate('How to use API')}</span>
          </a>
        </div>
      </div>
    </div>
  </Modal>;
}

/** TabPermissions */
const TabPermissions = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  return form.id > 0 ?
    <TablePermissions
      uid={props.uid + "_table_permissions"}
      tag={props.uid + "_table_permissions"}
      parentForm={form}
      idKey={form.id}
    />
  : <div className='alert alert-info mb-2'>{T.translate('Save the key first. Then configure permissions.')}</div>;
}

/** TabUsage */
const TabUsage = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  return form.id > 0 ?
    <TableUsages
      uid={props.uid + "_table_usage"}
      tag={props.uid + "_table_usage"}
      parentForm={form}
      idKey={form.id}
      readonly={true}
    />
  : <div className='alert alert-info mb-2'>{T.translate('Save the key first. Usage will be available aftwerwards.')}</div>;
}

/** FormKey */
const FormKey = (props: FormKeyProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Key'}
    urlSlug='api/keys'
    endpointParams={{}}
    title={{fields: ['name', 'key_prefix'], sub: T.translate('API Key')}}
    tabs={{
      default: {title: <b>{T.translate('Configuration')}</b>, content: () => <TabDefault {...props} />},
      permissions: {title: T.translate('Permissions'), content: () => <TabPermissions {...props} />},
      keyGenerator: {title: <b>{T.translate('Generate key')}</b>, content: () => <TabKeyGenerator {...props} />},
      test: {title: T.translate('Test'), content: () => <TabTest {...props} />},
      usage: {title: T.translate('Usage'), content: () => <TabUsage {...props} />},
    }}
    {...props}
  ></Form>;
}

export default FormKey;
