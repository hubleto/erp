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
        <div className='alert alert-warning'>{T.translate('No API key was generated yet. API calls can not use this record.')}</div>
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
  return <>
    <KeySecretPanel {...props} />
    <Input field='is_enabled' customInputProps={{yesText: T.translate('Enabled')}} />
    <Input field='valid_from' />
    <Input field='valid_until' />
    <Input field='id_on_behalf_of_user' />
    <Input field='oauth_client_id' />
    <Input field='oauth_required_scope' />
    <Input field='notes' />
    <Input field='ip_address_blacklist' />
    <Input field='ip_address_whitelist' />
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

  const refInputApp = createRef();
  const refInputController = createRef();
  const refInputVars = createRef();

  /** Example of the real call (curl), for the last test. */
  const curlExample = (oauthConfigured: boolean): string => {
    let vars: any = testRequest.vars;
    try { vars = JSON.parse(testRequest.vars); } catch (ex) { }

    return curlCommand('<' + T.translate('API key') + ' ' + keyPrefix + '...>', oauthConfigured, {app: testRequest.app, controller: testRequest.controller, vars: vars});
  }

  return form.id > 0 ? <>
    <div className='alert alert-info mb-2'>
      {T.translate('The test runs the API controller on the server, on behalf of the user of this key, with the permissions of this key. The checks of the key itself (enabled, valid from, valid until), of the OAuth access token and of the IP lists are skipped. The API controller really runs, so it may change data. The usage is not logged.')}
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
  const checks: Array<[string, string, string]> = [
    ['405', T.translate('Method'), T.translate('Only POST requests are accepted.')],
    ['400', T.translate('Session'), T.translate('Calls from a browser where a user is signed in are refused.')],
    ['403', T.translate('App-wide IP lists'), T.translate('The IP address of the caller must be allowed by the lists in API > Settings. Checked before the key, so blocked addresses cost no database query.')],
    ['400', T.translate('Parameters'), T.translate('The body must contain app and controller, and vars must be a JSON object.')],
    ['401', T.translate('API key'), T.translate('The key from the header X-Api-Key must exist, be enabled, and be valid now (valid from, valid until).')],
    ['401', T.translate('IP lists of the key'), T.translate('The IP address of the caller must be allowed by the lists of the key. A not allowed address gets the same response as an invalid key.')],
    ['401', T.translate('OAuth access token'), T.translate('Only if OAuth is configured in API > Settings, see below.')],
    ['404', T.translate('App and controller'), T.translate('The app must be enabled and the controller must be an API controller of the app.')],
    ['403', T.translate('Permissions of the key'), T.translate('The key must have a permission for the app and the controller (tab Permissions).')],
    ['403', T.translate('User of the key'), T.translate('The user on behalf of whom the calls run must be active and must not be an administrator.')],
    ['403', T.translate('Permissions of the user'), T.translate('The user must have access to the app and the permission of the controller.')],
  ];

  return <div className='flex flex-col gap-2'>
    <div className='card'>
      <div className='card-header'>{T.translate('Calling the API')}</div>
      <div className='card-body flex flex-col gap-2'>
        <div>{T.translate('External systems call Hubleto with a POST request to the endpoint api/call. The body is a JSON object with the app, the API controller and its parameters (vars). The API key is sent in the header X-Api-Key, never in the URL or in the body, so it does not end up in logs of web servers.')}</div>
        <pre className='text-xs bg-yellow-50 p-2 whitespace-pre-wrap'>{curlCommand('<API key>', false, {app: 'Hubleto\\App\\Community\\Contacts', controller: 'GetContacts', vars: {}})}</pre>
        <div>{T.translate('The response is the JSON returned by the API controller. A refused call gets an HTTP error status and {"status": "error", "error": "..."}. The messages are short on purpose, the reason is written to the log of Hubleto.')}</div>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{T.translate('Checks of each call, in this order')}</div>
      <div className='card-body'>
        <table className='table-default dense'>
          <thead>
            <tr><th>{T.translate('HTTP status')}</th><th>{T.translate('Check')}</th><th>{T.translate('Description')}</th></tr>
          </thead>
          <tbody>
            {checks.map((check, index) => <tr key={index}><td className='font-mono'>{check[0]}</td><td>{check[1]}</td><td>{check[2]}</td></tr>)}
          </tbody>
        </table>
        <div className='mt-2'>{T.translate('Then the API controller runs. An unexpected error returns HTTP status 500.')}</div>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{T.translate('The API key')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-4'>
          <li>{T.translate('The key is generated by Hubleto and shown only once. Only its hash is stored, so the key can not be read from the database. The beginning of the key is shown to recognize it.')}</li>
          <li>{T.translate('Generate new key: the current key stops working immediately. Use it when the key may have leaked.')}</li>
          <li>{T.translate('Rotate key: creates a new record with the same settings and permissions and a new key. The current key stays valid for 7 days at most, so the integration can switch to the new key without an outage.')}</li>
          <li>{T.translate('Valid from and valid until limit when the key can be used. Without valid until, the key never expires. A disabled key can not be used at all.')}</li>
        </ul>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{T.translate('On behalf of whom the calls run')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-4'>
          <li>{T.translate('The calls run on behalf of the user selected in the key. The roles and permissions of this user decide which data the calls can read and change, and records created by the calls are owned by this user.')}</li>
          <li>{T.translate('Use a dedicated user for each integration (e.g. "API - E-shop") with a role that grants only what the integration needs. Administrators can not be selected.')}</li>
          <li>{T.translate('During API calls, security and configuration data (e.g. users, roles, settings, API keys) can not be changed.')}</li>
          <li>{T.translate('Changes made by API calls are marked in the audit log with the key that made them.')}</li>
        </ul>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{T.translate('IP lists')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-4'>
          <li>{T.translate('The key can have its own whitelist and blacklist. App-wide lists are in API > Settings and apply to all keys.')}</li>
          <li>{T.translate('The blacklist wins over the whitelist. An empty whitelist allows all addresses.')}</li>
          <li>{T.translate('One IP address or CIDR range per line (or separated by commas), e.g. 203.0.113.7, 10.0.0.0/8, 2001:db8::/32. Text after # is a comment.')}</li>
        </ul>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{T.translate('OAuth (optional, configured in API > Settings)')}</div>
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

    <div className='card'>
      <div className='card-header'>{T.translate('Testing and usage log')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-4'>
          <li>{T.translate('The tab Test runs an API controller on the server with the permissions and the user of this key, without the key itself.')}</li>
          <li>{T.translate('Calls that reached the API controller are logged in the tab Usage and in API > Usage log.')}</li>
        </ul>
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
      description: T.translate('Calls must send an access token issued by Keycloak to the client "eshop". Requires OAuth configured in API > Settings.'),
      values: {is_enabled: 1, valid_until: dateTimeInDays(365), oauth_client_id: 'eshop', oauth_required_scope: '', notes: T.translate('OAuth with Keycloak. Issuer in API > Settings, e.g. https://auth.example.com/realms/example. The client ID is read from the claim azp of the token.')},
    },
    {
      icon: 'fa-user-shield',
      title: T.translate('OAuth: client with a required scope'),
      description: T.translate('Calls must send an access token of the client "hubleto-integration" with the scope "hubleto:api" (e.g. Auth0, Okta). Requires OAuth configured in API > Settings.'),
      values: {is_enabled: 1, valid_until: dateTimeInDays(365), oauth_client_id: 'hubleto-integration', oauth_required_scope: 'hubleto:api', notes: T.translate('OAuth with a required scope. The scope is read from the claim scope (or scp) of the token.')},
    },
  ];

  return <>
    <div className='alert alert-info mb-2'>
      {T.translate('Each example fills in the fields of the key (validity, enabled, OAuth, notes). Then check the values, select the user on behalf of whom the calls run, save the key, generate the API key and add the permissions listed in the notes in the tab Permissions.')}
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
    title={{field: 'key_prefix', sub: T.translate('API Key')}}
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
