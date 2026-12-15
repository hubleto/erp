import React, { useState, createRef } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import VarcharInput from '@hubleto/react-ui/components/fc/Inputs/Varchar';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import request from '@hubleto/react-ui/core/Request';
import TableUsages from './TableUsages';
import TablePermissions from './TablePermissions';

export interface FormKeyProps extends FormProps {}

const componentName = 'FormKey'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Api';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormKeyProps) => {
  return <>
    <Input field='key' />
    <Input field='valid_until' />
    <Input field='is_enabled' customInputProps={{yesText: T.translate('Enabled')}} />
    <Input field='id_on_behalf_of_user' />
    <Input field='oauth_client_id' />
    <Input field='oauth_required_scope' />
    <Input field='notes' />
    <Input field='ip_address_blacklist' />
    <Input field='ip_address_whitelist' />
  </>;
}

/** TabTest */
const TabTest = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  const key: string = useRecordField('key', '');

  const [testRequest, setTestRequest] = useState(null);
  const [testResponse, setTestResponse] = useState(null);

  const refInputApp = createRef();
  const refInputController = createRef();
  const refInputVars = createRef();

  /** Example of the real call (curl), for the last test. */
  const curlExample = (oauthConfigured: boolean): string => {
    let vars: any = testRequest.vars;
    try { vars = JSON.parse(testRequest.vars); } catch (ex) { }

    const body = JSON.stringify({key: key, app: testRequest.app, controller: testRequest.controller, vars: vars});

    return "curl -X POST '" + globalThis.hubleto.config.projectUrl + "/api/call' \\\n"
      + "  -H 'Content-Type: application/json' \\\n"
      + (oauthConfigured ? "  -H 'Authorization: Bearer <access token>' \\\n" : '')
      + "  -d '" + body.replace(/'/g, "'\\''") + "'";
  }

  return form.id > 0 ? <>
    <div className='alert alert-info mb-2'>
      {T.translate('The test runs the API controller on the server, on behalf of the user of this key, with the permissions of this key. The checks of the key itself (enabled, valid until), of the OAuth access token and of the IP lists are skipped. The API controller really runs, so it may change data. The usage is not logged.')}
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
          <td className='m-2'>{key}</td>
        </tr>
        <tr>
          <td>{T.translate('App')}</td>
          <td className='m-2'><VarcharInput uid='app' value='Hubleto\App\Community\Contacts' ref={refInputApp}></VarcharInput></td>
        </tr>
        <tr>
          <td>{T.translate('Controller')}</td>
          <td className='m-2'><VarcharInput uid='controller' value='GetContacts' ref={refInputController}></VarcharInput></td>
        </tr>
        <tr>
          <td>{T.translate('Vars')}</td>
          <td className='m-2'><VarcharInput uid='vars' value='{"idCustomer":0}' ref={refInputVars}></VarcharInput></td>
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
  </> : null;
}

/** TabHowItWorks */
const TabHowItWorks = (props: FormKeyProps) => {
  return <div className='flex flex-col gap-2'>
    <div className='card'>
      <div className='card-header'>{T.translate('API key')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-4'>
          <li>{T.translate('External systems call Hubleto at the endpoint api/call. Every call needs an API key.')}</li>
          <li>{T.translate('The permissions of the key decide which API controllers may be called (tab Permissions).')}</li>
          <li>{T.translate('The calls run on behalf of the user selected in the key. The roles and permissions of this user decide which data the calls can read and change.')}</li>
          <li>{T.translate('Calls from a browser where a user is signed in are refused. Use the tab Test to try the key.')}</li>
        </ul>
      </div>
    </div>
    <div className='card'>
      <div className='card-header'>{T.translate('OAuth (optional, configured in API > OAuth)')}</div>
      <div className='card-body'>
        <p className='mb-2'>
          {T.translate('Hubleto is not an OAuth server here, it does not issue tokens. It only validates tokens issued by another OAuth server (e.g. Keycloak, Entra ID, Auth0, Okta). In OAuth terms, the API of Hubleto is a resource server, not an authorization server.')}
        </p>
        <ol className='list-decimal ml-4'>
          <li>{T.translate('The external system (e.g. an e-shop) is registered as a client on that OAuth server. Hubleto never sees its client secret.')}</li>
          <li>{T.translate('The external system gets an access token from that OAuth server.')}</li>
          <li>{T.translate('The external system calls api/call with its API key and the header "Authorization: Bearer <access token>".')}</li>
          <li>
            {T.translate('Hubleto validates the token locally, with no request to the OAuth server per call:')}
            <ul className='list-disc ml-4'>
              <li>{T.translate('the signature is checked with the public keys of the OAuth server (fetched once and cached for an hour, or a public key configured in the settings);')}</li>
              <li>{T.translate('then the issuer, audience and expiration are checked, and the OAuth client ID and required scope of this key, if set.')}</li>
            </ul>
          </li>
        </ol>
        <p className='mt-2'>
          {T.translate('The settings only say which OAuth server to trust: issuer, audience, and the JWKS URI or a public key. If OAuth is not configured, calls are authenticated by the API key only.')}
        </p>
      </div>
    </div>
  </div>;
}

/** Example configuration of a key, see TabExamples. */
interface KeyExample {
  icon: string,
  title: string,
  description: string,
  values: any,
}

/** Returns the date and time in the given number of days, in the format of DateTime inputs. */
const dateTimeInDays = (days: number): string => {
  const d = new Date(Date.now() + days * 86400000);
  const p = (n: number) => String(n).padStart(2, '0');
  return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
}

/** TabExamples */
const TabExamples = (props: FormKeyProps) => {
  const form = React.useContext(FormMetaContext);
  const [appliedExample, setAppliedExample] = useState('');

  const noOAuth = {oauth_client_id: '', oauth_required_scope: ''};

  const examples: Array<KeyExample> = [
    {
      icon: 'fa-cart-shopping',
      title: T.translate('E-shop: read customers and contacts'),
      description: T.translate('Valid for 1 year. The e-shop reads customers and their contacts.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), notes: T.translate('E-shop integration. Permissions to add: Hubleto\\App\\Community\\Customers / GetCustomer, Hubleto\\App\\Community\\Contacts / GetCustomerContacts.')},
    },
    {
      icon: 'fa-file-signature',
      title: T.translate('Web form: log activities of leads'),
      description: T.translate('Valid for 1 year. A contact form on the website logs activities of leads.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), notes: T.translate('Web form integration. Permissions to add: Hubleto\\App\\Community\\Leads / LogActivity.')},
    },
    {
      icon: 'fa-file-invoice',
      title: T.translate('Accounting: create invoices from orders'),
      description: T.translate('Valid for 90 days, then rotate the key. The accounting system creates invoices from orders.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(90), notes: T.translate('Accounting integration. Rotate the key every 90 days. Permissions to add: Hubleto\\App\\Community\\Orders / GetItem, Hubleto\\App\\Community\\Invoices / CreateInvoiceFromOrder.')},
    },
    {
      icon: 'fa-chart-line',
      title: T.translate('Reporting: read statistics'),
      description: T.translate('Valid for 1 year. A BI tool reads statistics of orders and projects.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), notes: T.translate('Reporting integration. Permissions to add: Hubleto\\App\\Community\\Orders / GetStatistics, Hubleto\\App\\Community\\Projects / GetStatistics, Hubleto\\App\\Community\\Projects / GetMonthlyOverview.')},
    },
    {
      icon: 'fa-calendar',
      title: T.translate('Calendar: read events'),
      description: T.translate('Valid for 1 year. An external calendar reads events of the user of the key.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(365), notes: T.translate('Calendar integration. Permissions to add: Hubleto\\App\\Community\\Calendar / GetCalendarEvents.')},
    },
    {
      icon: 'fa-flask',
      title: T.translate('Short-lived test key'),
      description: T.translate('Valid for 1 day. For trying the API, e.g. during development of an integration.'),
      values: {...noOAuth, is_enabled: 1, valid_until: dateTimeInDays(1), notes: T.translate('Test key. Expires in 1 day. Delete it after the test.')},
    },
    {
      icon: 'fa-server',
      title: T.translate('Internal system: never expires'),
      description: T.translate('No expiration. Only for trusted internal systems. Review the key regularly.'),
      values: {...noOAuth, is_enabled: 1, valid_until: null, notes: T.translate('Internal system. The key never expires: review it regularly and disable it when it is not used.')},
    },
    {
      icon: 'fa-pause',
      title: T.translate('Paused integration'),
      description: T.translate('The key is disabled. All its calls are refused until it is enabled again.'),
      values: {is_enabled: 0, notes: T.translate('Disabled. Enable the key when the integration is ready.')},
    },
    {
      icon: 'fa-key',
      title: T.translate('OAuth: Keycloak client'),
      description: T.translate('Calls must send an access token issued by Keycloak to the client "eshop". Requires OAuth configured in API > OAuth.'),
      values: {is_enabled: 1, valid_until: dateTimeInDays(365), oauth_client_id: 'eshop', oauth_required_scope: '', notes: T.translate('OAuth with Keycloak. Issuer in API > OAuth, e.g. https://auth.example.com/realms/example. The client ID is read from the claim azp of the token.')},
    },
    {
      icon: 'fa-user-shield',
      title: T.translate('OAuth: client with a required scope'),
      description: T.translate('Calls must send an access token of the client "hubleto-integration" with the scope "hubleto:api" (e.g. Auth0, Okta). Requires OAuth configured in API > OAuth.'),
      values: {is_enabled: 1, valid_until: dateTimeInDays(365), oauth_client_id: 'hubleto-integration', oauth_required_scope: 'hubleto:api', notes: T.translate('OAuth with a required scope. The scope is read from the claim scope (or scp) of the token.')},
    },
  ];

  return <>
    <div className='alert alert-info mb-2'>
      {T.translate('Each example fills in the fields of the key (validity, enabled, OAuth, notes). Then check the values, select the user on behalf of whom the calls run, save the key and add the permissions listed in the notes in the tab Permissions.')}
    </div>
    <div className='grid grid-cols-1 md:grid-cols-2 gap-2'>
      {examples.map((example: KeyExample, index: number) =>
        <button
          key={index}
          className='btn btn-transparent h-auto'
          onClick={() => {
            if (!confirm(T.translate('This replaces the values of the key with the example. Continue?'))) return;
            form.changeRecord(example.values);
            setAppliedExample(example.title);
          }}
        >
          <span className='icon'><i className={'fas ' + example.icon}></i></span>
          <span className='text text-left'>
            <b>{example.title}</b><br/>
            <span className='text-xs'>{example.description}</span>
          </span>
        </button>
      )}
    </div>
    {appliedExample ?
      <div className='alert alert-success mt-2'>
        {T.translate('Example applied')}: <b>{appliedExample}</b>. {T.translate('Review the values in the tab API Key and save the key.')}
      </div>
    : null}
  </>;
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
  : null;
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
  : null;
}

/** FormKey */
const FormKey = (props: FormKeyProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Key'}
    urlSlug='api/keys'
    endpointParams={{}}
    title={{field: 'key', sub: T.translate('API Key')}}
    tabs={{
      default: {title: <b>{T.translate('API Key')}</b>, content: () => <TabDefault {...props} />},
      permissions: {title: T.translate('Permissions'), content: () => <TabPermissions {...props} />},
      examples: {title: T.translate('Examples'), content: () => <TabExamples {...props} />},
      test: {title: T.translate('Test'), content: () => <TabTest {...props} />},
      usage: {title: T.translate('Usage'), content: () => <TabUsage {...props} />},
      howItWorks: {title: T.translate('How it works'), content: () => <TabHowItWorks {...props} />},
    }}
    {...props}
  ></Form>;
}

export default FormKey;
