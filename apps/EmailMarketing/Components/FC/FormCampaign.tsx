import React, { useState, useRef } from 'react';
import TableCampaignsSchedules from './TableCampaignsSchedules';
import TableRecipients from './TableRecipients';
import request from '@hubleto/react-ui/core/Request';
import Translator from "@hubleto/react-ui/core/Translator";
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import { type FormMeta } from '@hubleto/react-ui/components/fc/FormInterfaces';
import { useRecord, useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import InputTags from '@hubleto/react-ui/components/fc/Inputs/Tags';
import Spinner from '@hubleto/react-ui/components/fc/Spinner';

export interface FormCampaignProps extends FormProps {}

const componentName = 'FormCampaign';
const parentApp = 'Hubleto/App/Community/EmailMarketing';
const T = new Translator(parentApp + '/Loader', 'Components/FormCampaign');

/** TabDefault */
const TabDefault = (props: FormCampaignProps) => {
  const form: FormMeta = React.useContext(FormMetaContext);
  const CAMPAIGN: any = useRecord();
  const TAGS: Array<any> = useRecordField('TAGS', []);
  // const RECIPIENTS: Array<any> = useRecordField('RECIPIENTS', []);
  // const SCHEDULES: Array<any> = useRecordField('SCHEDULES', []);

  return <>
    <div className='flex gap-2 flex-col md:flex-row'>
      <div className='grow'>
        <Input field='type' renderOnlyInputField  customInputProps={{uiStyle: 'buttons'}} />
        <Input field='title' renderOnlyInputField customInputProps={{cssClass: 'text-[2em] border border-primary p-1 shadow rounded'}} />
        <Input title={T.translate('Tags')}>
          <InputTags
            field='TAGS'
            value={TAGS}
            model={parentApp + '/Models/Tag'}
            targetColumn='id_campaign'
            sourceColumn='id_tag'
            colorColumn='_LOOKUP_COLOR'
            showSelect={false}
            showTagButtons={true}
            editTagsUrl='email-marketing/tags'
            onChange={(input: any, value: any) => {
              form.changeField(input, value);
            }}
            onNewTag={(title: string) => {
              return { id: -1, name: title, color: '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0') }
            }}
          ></InputTags>
        </Input>

        <Input field='target_audience' />
        <Input field='goal' />
        <Input field='notes' />
      </div>
      <div className='grow flex flex-col gap-2'>
        {form.id <= 0 ? null : <>
          <div className='card'>
            <div className='card-body'>
              {/* <div>Campaign has <b>{RECIPIENTS.length}</b> recipients.</div> */}
              {/* {SCHEDULES ? SCHEDULES.map((s) => {
                if (s.RECIPIENTS && s.RECIPIENTS.length < RECIPIENTS.length) {
                  const EMAIL = s.EMAIL;

                  if (!EMAIL) return;
                  if (EMAIL.is_closed || !EMAIL.is_approved || !EMAIL.id_sender_account) return;

                  return <div className='badge badge-danger block'>
                    Email <i>{EMAIL.mail_subject}</i> has only {s.RECIPIENTS.length} recipients and needs to be launched.
                  </div>
                }
              }) : null} */}
            </div>
          </div>
          <div>
            <TableCampaignsSchedules
              tag='table_campaign_schedules'
              parentForm={form}
              uid={form.uid + "_table_campaign_schedules"}
              idCampaign={form.id}
              parentCampaign={CAMPAIGN}
            />
          </div>
        </>}
      </div>
    </div>
    {/* <div className='flex justify-center mt-2 bg-lime-50 p-4'>
      <div className='text-center'>
        <button
          className='btn btn-add btn-large mb-2'
          onClick={() => {
            request.post(
              'email-marketing/api/launch-campaign',
              { idCampaign: form.id },
              {},
              (data: any) => {
                form.reload();
              }
            )
          }}
        >
          <span className='icon'><i className='fas fa-bolt'></i></span>
          <span className='text'>Launch campaign</span>
        </button>
        <div>Schedules all approved emails to be sent to all campaign recipients.</div>
      </div>
    </div> */}
  </>
}

/** TabTemplate */
const TabTemplate = (props: FormCampaignProps) => {
  return <>
    <Input field='mail_body_template' />
  </>;
}

/**
 * TabRecipients
 *
 * @var [type]
 */
const TabRecipients = (props: FormCampaignProps) => {
  const form: FormMeta = React.useContext(FormMetaContext);

  const [importingRecipients, setImportingRecipients] = useState(false);

  const example1 = ["recipient@example.com", {"name": "John Smith", "age": 21}];
  const example2 = ["john.smith@example.com", {"name": "John Smith"}];

  const refEmails = useRef(null);

  return (form.id <= 0
    ? <div className='alert alert-info'>{T.translate('Create campaign first')}</div>
    : <div className='flex gap-2'>
      <div className='flex-3'>
        <TableRecipients
          tag='table_email_recipients'
          parentForm={form}
          uid={form.uid + "_table_email_recipient"}
          idCampaign={form.id}
          configuration='briefOverview'
        />
      </div>
      <div className='flex-2 gap-2'>
        <div className='card'>
          <div className='card-header'>{T.translate('Import recipients')}</div>
          <div className='card-body'>
            <div className='badge badge-info block'>
              {T.translate('One email per line or one JSON per line.')}<br/>
              {T.translate('Examples:')}<br/>
              <br/>
              <div className='font-mono'>{JSON.stringify(example1)}</div>
              <div className='font-mono'>{JSON.stringify(example2)}</div>
            </div>
            <textarea
              className='w-full h-80 mt-2'
              ref={refEmails}
              placeholder={T.translate('One email per line or one JSON per line.')}
            ></textarea>
            <button
              className='btn btn-add-outline mt-2 w-full'
              onClick={() => {
                setImportingRecipients(true);
                request.post(
                  'email-marketing/api/import-recipients',
                  {
                    idCampaign: form.id,
                    recipients: refEmails.current.value,
                  },
                  {},
                  (data: any) => {
                    form.reload();
                  }
                )
              }}
            >
              <span className='icon'><i className='fas fa-upload'></i></span>
              <span className='text'>{importingRecipients ? <Spinner size="xs"></Spinner> : T.translate('Import recipients')}</span>
            </button>
          </div>
        </div>
        <div className='card'>
          <div className='card-body'>
            <button
              className='btn btn-danger'
              onClick={() => {
                if (confirm(T.translate('Are you sure to delete all recipients in this email?'))) {
                  request.post(
                    'email-marketing/api/remove-all-recipients',
                    { idCampaign: form.id },
                    {},
                    (data: any) => {
                      form.reload();
                    }
                  );
                }
              }}
            >
              <span className='icon'><i className='fas fa-trash'></i></span>
              <span className='text'>{T.translate('Remove all recipients')}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

/** FormCampaign */
const FormCampaign = (props: FormCampaignProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Campaign'}
    urlSlug='email-marketing/campaigns'
    endpointParams={{saveRelations: ['TAGS'] }}
    title={{field: 'title', sub: T.translate('Campaign')}}
    tabs={{
      default: { title: <b>{T.translate('Campaign')}</b>, content: () => <TabDefault {...props} /> },
      template: { title: T.translate('Template'), content: () => <TabTemplate /> },
      recipients: { title: T.translate('Recipients'), content: () => <TabRecipients /> },
    }}
    {...props}
  ></Form>;
}

export default FormCampaign;