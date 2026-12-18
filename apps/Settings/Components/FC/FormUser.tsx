import React, { useState, useEffect } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormMeta, type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import request from '@hubleto/react-ui/core/Request';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import Divider from '@hubleto/react-ui/components/fc/FormComponents/Divider';
import Table from '@hubleto/react-ui/components/fc/Table';

export interface FormUserProps extends FormProps {}

const componentName = 'FormUser'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Settings';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormUserProps) => {

  const form = React.useContext(FormMetaContext);
  const photo: any = useRecordField('photo', '');
  const appsRaw: any = useRecordField('apps');
  const permissionsRaw: any = useRecordField('permissions');
  const isAdministrator = globalThis.hubleto.userHasRole(1);

  // companies the edited user can access (relation COMPANIES, saved with the user); administrators can access all companies
  const COMPANIES: Array<any> = useRecordField('COMPANIES', []);
  const userType: number = useRecordField('type', 0);
  const userRoles: Array<any> = useRecordField('ROLES', []);
  const isEditedUserAdministrator = userType == 1 || (userRoles ?? []).some((role: any) => (role?.id ?? role) == 1);

  const [appsInfo, setAppsInfo] = useState(null);
  const [companies, setCompanies] = useState([]);
  const [idCompany, setIdCompany] = useState(0);
  const [appSearch, setAppSearch] = useState('');

  useEffect(() => {
    request.get(
      'api/get-info-for-form-user',
      {},
      (result: any) => {
        setAppsInfo(result.apps ?? []);
        setCompanies(result.companies ?? []);
      }
    );
  }, [])

  let permissions: any = {};
  let apps: any = [];

  try {
    permissions = JSON.parse(permissionsRaw);
  } catch (ex) {
    permissions = {};
  }

  if (!permissions) permissions = {};


  try {
    apps = JSON.parse(appsRaw);
  } catch (ex) {
    apps = {};
  }

  // Older format: a list of apps permitted in all companies (still accepted by AuthProvider::normalizeUserProfile()).
  // Converted to the format with apps of each company, each company getting the list. Otherwise the changes
  // would be lost: JSON.stringify() ignores the property `companies` added to an array.
  if (Array.isArray(apps)) {
    const appsInAllCompanies = apps;
    apps = {companies: {}};
    (companies ?? []).forEach((company: any) => { apps.companies[company.id] = [...appsInAllCompanies]; });
  }

  if (!apps) apps = {};
  if (!apps.companies) apps.companies = {};
  if (!apps.companies[idCompany]) apps.companies[idCompany] = [];

  console.log('appsRaw', appsRaw);
  console.log('permissionsRaw', permissionsRaw);

  /** Returns true if the edited user can access the company (not counting administrators). */
  const hasAccessToCompany = (idCompanyToCheck: number): boolean => {
    return (COMPANIES ?? []).some((c: any) => c.id_company == idCompanyToCheck && !c._toBeDeleted_);
  }

  /** Gives or removes access of the edited user to the company. Saved together with the user. */
  const toggleAccessToCompany = (idCompanyToToggle: number) => {
    let newCompanies = [...(COMPANIES ?? [])];
    const index = newCompanies.findIndex((c: any) => c.id_company == idCompanyToToggle);
    if (index < 0) {
      newCompanies.push({id: -1, id_user: form.id > 0 ? form.id : {_useMasterRecordId_: true}, id_company: idCompanyToToggle});
    } else if (newCompanies[index].id > 0) {
      newCompanies[index] = {...newCompanies[index], _toBeDeleted_: !newCompanies[index]._toBeDeleted_};
    } else {
      newCompanies.splice(index, 1);
    }
    form.changeRecord({COMPANIES: newCompanies});
  }

  return <>
    <div className='w-full flex flex-col gap-2'>
      {form.id == -1 && !globalThis.hubleto.isPremium ?
        <div className="badge badge-warning text-lg w-full block p-8">
          {T.translate('You may add new users only in Premium account.')}<br/>
          <br/>
          <a href={globalThis.hubleto.config.projectUrl + '/cloud'} className="btn btn-primary">
            <span className="icon"><i className="fas fa-medal"></i></span>
            <span className="text">{T.translate('Activate Premium account')}</span>
          </a>
        </div>
      : <>
        <div className="p-4 text-center">
          {photo ?
            <img
              src={photo.fileData || (globalThis.hubleto.config.uploadUrl + '/' + photo)}
              className='max-w-32 max-h-32 rounded-xl'
            />
          : <i className="fas fa-user text-primary text-[8em]"></i>}
          <div className='mt-2'>
            <Input field='photo' renderOnlyInputField />
          </div>
        </div>
        <div>
          <div className='flex gap-2 flex-col md:flex-row'>
            <div className="flex-1">
              <Divider>{T.translate('About the user')}</Divider>
              <Input field='type' readonly={!isAdministrator} />
              <Input field='first_name' />
              <Input field='last_name' />
              <Input field='nick' />
              <Input field='position' />
              <Input field='email' readonly={!isAdministrator} />
              <Input field='phone_1' />
              <Input field='phone_2' />
              <Input field='language' />
              <Input field='timezone' />
              <Input field='id_active_company' readonly={!isAdministrator} />

              <Divider>{T.translate('Access to Hubleto')}</Divider>
              <Input field='is_active' customInputProps={{
                readonly: form.id == globalThis.hubleto.idUser,
              }} />
              <Input field='password' />

              <Divider>{T.translate('Roles')}</Divider>

              {form.id < 0 ?
                <div className="badge badge-info">{T.translate('First create user, then you will be prompted to assign roles.')}</div>
              :
                <Table
                  uid='user_roles'
                  model='Hubleto/App/Community/Auth/Models/UserHasRole'
                  readonly={!isAdministrator}
                  parentForm={form}
                  endpointParams={{idUser: form.id}}
                  formDefaultValues={{id_user: form.id}}
                ></Table>
              }
            </div>
            <div className="flex-1 md:flex-row">
              <Divider>{T.translate('Access to companies')}</Divider>
              {isEditedUserAdministrator ?
                <div className='alert alert-info mb-2'>{T.translate('Administrators have access to all companies.')}</div>
              :
                <div className='text-sm text-gray-500 mb-2'>{T.translate('Check the companies the user can switch to. Click a company to configure the user\'s permissions and apps in it.')}</div>
              }
              <div className='list'>
                {companies ? companies.map((company, key) => {
                  return <div key={key} className='flex gap-2 items-center'>
                    <input
                      type='checkbox'
                      checked={isEditedUserAdministrator || hasAccessToCompany(company.id)}
                      disabled={!isAdministrator || isEditedUserAdministrator}
                      title={T.translate('User can access this company')}
                      onChange={() => toggleAccessToCompany(company.id)}
                    />
                    <button
                      className={'btn btn-list-item grow ' + (company.id == idCompany ? 'btn-primary' : 'btn-transparent')}
                      onClick={() => setIdCompany(company.id)}
                    >
                      <span className='text'>{company.name}</span>
                    </button>
                  </div>
                }) : null}
              </div>
              {idCompany > 0 ? <>
                <Divider>{T.translate('Permissions for records')}</Divider>
                <div className='list'>
                  <div className='list-item'><div className='flex gap-2 justify-between p-1'>
                    <div>{T.translate('Reading')}</div>
                    <div>
                      <select
                        onChange={(event) => {
                          permissions.recordsRead = event.currentTarget.value;
                          form.changeRecord({permissions: JSON.stringify(permissions)});
                        }}
                        disabled={!isAdministrator}
                        value={permissions.recordsRead ?? 'all'}
                      >
                        <option value='owned'>{T.translate('Can read only owned records')}</option>
                        <option value='owned-and-managed'>{T.translate('Can read only owned and managed records')}</option>
                        <option value='all'>{T.translate('Can read all records')}</option>
                      </select>
                    </div>
                  </div></div>
                  <div className='list-item'><div className='flex gap-2 justify-between p-1'>
                    <div>{T.translate('Modifying')}</div>
                    <div>
                      <select
                        onChange={(event) => {
                          permissions.recordsModify = event.currentTarget.value;
                          form.changeRecord({permissions: JSON.stringify(permissions)});
                        }}
                        disabled={!isAdministrator}
                        value={permissions.recordsModify ?? 'none'}
                      >
                        <option value='none'>{T.translate('Cannot modify any records')}</option>
                        <option value='owned'>{T.translate('Can modify only owned records')}</option>
                        <option value='owned-and-managed'>{T.translate('Can modify only owned and managed records')}</option>
                        <option value='all'>{T.translate('Can modify all records')}</option>
                      </select>
                    </div>
                  </div></div>
                </div>
                <Divider>{T.translate('Access to apps')}</Divider>
                <div className='flex items-center gap-2 mb-2'>
                  <i className='fas fa-magnifying-glass text-gray-400' />
                  <input
                    type='text'
                    className='grow'
                    value={appSearch}
                    placeholder={T.translate('Search apps')}
                    onChange={(e) => setAppSearch(e.target.value)}
                  />
                </div>
                <div className='h-32 overflow'>
                  <div className="list">
                    {appsInfo ? <>
                      {Object.keys(appsInfo).map((appNamespace: any) => {
                        const app = appsInfo[appNamespace];

                        // search in the name and the namespace of the app, case-insensitive
                        const search = appSearch.trim().toLowerCase();
                        if (search != '' && !((app.manifest?.name ?? '') + ' ' + appNamespace).toLowerCase().includes(search)) return null;

                        const permitted = app.permittedForAllUsers || apps.companies[idCompany].includes(appNamespace);

                        return <button
                          key={appNamespace}
                          className={
                            "btn btn-small btn-list-item "
                            + (app.permittedForAllUsers ? "btn-disabled" : (permitted ? "btn-primary-outline" : "btn-transparent"))
                          }
                          onClick={() => {
                            if (!isAdministrator) return;
                            if (!app.permittedForAllUsers) {
                              if (apps.companies[idCompany].includes(appNamespace)) {
                                apps.companies[idCompany] = apps.companies[idCompany].filter((a: string) => a != appNamespace);
                              } else {
                                apps.companies[idCompany].push(appNamespace);
                              }

                              form.changeRecord({apps: JSON.stringify(apps)});
                            }
                          }}
                        >
                          <span className="icon"><i className={"fas fa-" + (permitted ? "square-check" : "square")}></i></span>
                          <span className="text">
                            {app.manifest.name}
                          </span>
                        </button>
                      })}
                    </> : null}
                  </div>
                </div>
              </> : <div className='alert alert-info mt-2'>
                Select company for which you want to configure user's permissions.
              </div>}
            </div>
          </div>
        </div>
      </>}
    </div>
  </>;
}

/** FormUser */
const FormUser = (props: FormUserProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={'Hubleto/App/Community/Auth/Models/User'}
    urlSlug='settings/users'
    title={{fields: ['first_name', 'last_name'], sub: ''}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
    endpointParams={{...(props.endpointParams ?? {}), saveRelations: ['COMPANIES']}}
  ></Form>;
}

export default FormUser;