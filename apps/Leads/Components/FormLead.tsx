import React, { Component, createRef, ChangeEvent } from 'react';
import FormExtended, { FormExtendedProps, FormExtendedState } from '@hubleto/react-ui/ext/FormExtended';
import InputTags2 from '@hubleto/react-ui/core/Inputs/Tags2';
import FormInput from '@hubleto/react-ui/core/FormInput';
import request from '@hubleto/react-ui/core/Request';
import Calendar from '../../Calendar/Components/Calendar';
import Lookup from '@hubleto/react-ui/core/Inputs/Lookup';
import ModalForm from '@hubleto/react-ui/core/ModalForm';
import FormDocument, { FormDocumentProps, FormDocumentState } from '../../Documents/Components/FormDocument';
import LeadFormActivity, { LeadFormActivityProps, LeadFormActivityState } from './LeadFormActivity';
import Hyperlink from '@hubleto/react-ui/core/Inputs/Hyperlink';
import { FormProps, FormState } from '@hubleto/react-ui/core/Form';
import moment, { Moment } from "moment";

import TableLeadHistory from './TableLeadHistory';
import TableTasks from '@hubleto/apps/Tasks/Components/TableTasks';
import TableDocuments from '@hubleto/apps/Documents/Components/TableDocuments';
import TableEmailClicks from '@hubleto/apps/EmailMarketing/Components/TableEmailClicks';

export interface FormLeadProps extends FormExtendedProps {}

export interface FormLeadState extends FormExtendedState {
  showIdDocument: number,
  showIdActivity: number,
  activityTime: string,
  activityDate: string,
  activitySubject: string,
  activityAllDay: boolean,
  tableLeadDocumentsDescription: any,
  tablesKey: number,
}

export default class FormLead<P, S> extends FormExtended<FormLeadProps,FormLeadState> {
  static defaultProps: any = {
    ...FormExtended.defaultProps,
    model: 'Hubleto/App/Community/Leads/Models/Lead',
    renderWorkflowUi: true,
    renderOwnerManagerUi: true,
  };

  props: FormLeadProps;
  state: FormLeadState;

  refLogActivityInput: any;
  refActivityModal: any;
  refActivityForm: any;

  translationContext: string = 'Hubleto\\App\\Community\\Leads\\Loader';
  translationContextInner: string = 'Components\\FormLead';

  parentApp: string = 'Hubleto/App/Community/Leads';

  constructor(props: FormLeadProps) {
    super(props);

    this.refLogActivityInput = React.createRef();
    this.refActivityModal = React.createRef();
    this.refActivityForm = React.createRef();

    this.state = {
      ...this.getStateFromProps(props),
      showIdDocument: 0,
      showIdActivity: 0,
      activityTime: '',
      activityDate: '',
      activitySubject: '',
      activityAllDay: false,
      tableLeadDocumentsDescription: null,
      tablesKey: 0,
    };
  }

  componentDidUpdate(prevProps: FormProps, prevState: FormState): void {
    if (prevState.isInlineEditing != this.state.isInlineEditing) this.setState({tablesKey: Math.random()} as FormLeadState)
  }

  getStateFromProps(props: FormLeadProps) {
    return {
      ...super.getStateFromProps(props),
      tabs: [
        { uid: 'default', title: <b>{this.translate('Lead')}</b> },
        { uid: 'calendar', title: this.translate('Calendar') },
        { uid: 'email_clicks', title: this.translate('Email Clicks') },
        { uid: 'tasks', title: this.translate('Tasks'), showCountFor: 'TASKS' },
        { uid: 'history', icon: 'fas fa-clock-rotate-left', position: 'right' },
        { uid: 'timeline', icon: 'fas fa-timeline', position: 'right' },
        ...this.getCustomTabs()
      ]
    };
  }

  getRecordFormUrl(): string {
    return 'leads/' + (this.state.record.id > 0 ? this.state.record.id : 'add');
  }

  onAfterLoadFormDescription(description: any) {
    request.get(
      'api/table/describe',
      {
        model: 'Hubleto/App/Community/Leads/Models/LeadDocument',
        idLead: this.state.id,
      },
      (description: any) => {
        this.setState({tableLeadDocumentsDescription: description} as any);
      }
    );

    return description;
  }

  getEndpointParams(): object {
    return {
      ...super.getEndpointParams() as any,
      saveRelations: ['TAGS'],
    };
  }

  contentClassName(): string
  {
    return this.state.record.is_closed ? 'bg-slate-100' : '';
  }

  renderTitle(): JSX.Element {
    const R = this.state.record;

    return <>
      <small>{this.translate('Lead')}</small>
      <h2>{R.title ? R.title : '-'}</h2>
    </>;
  }

  renderSubTitle(): JSX.Element {
    return <small>{this.translate('Lead')}</small>;
  }

  logCompletedActivity() {
    request.get(
      'leads/api/log-activity',
      {
        idLead: this.state.record.id,
        activity: this.refLogActivityInput.current.value,
      },
      (result: any) => {
        this.loadRecord();
        this.refLogActivityInput.current.value = '';
      }
    );
  }

  scheduleActivity() {
    this.setState({
      showIdActivity: -1,
      activityDate: moment().add(1, 'week').format('YYYY-MM-DD'),
      activityTime: moment().add(1, 'week').format('H:00:00'),
      activitySubject: this.refLogActivityInput.current.value,
      activityAllDay: false,
    } as FormLeadState);
  }

  renderTab(tabUid: string) {
    const R = this.state.record;

    switch (tabUid) {
      case 'default':
        let nextActivity = null;
        let nextActivityDate = null;

        if (R.ACTIVITIES) {
          Object.keys(R.ACTIVITIES).map((key) => {
            if (nextActivityDate !== null) return;
            const activity = R.ACTIVITIES[key];
            const dateStart = moment(activity.date_start);
            if (!activity.completed && dateStart.isAfter()) {
              nextActivity = activity;
              nextActivityDate = dateStart;
            }
          });
        }

        return <>
          <div className='card card-body flex flex-col gap-2 md:flex-row'>
            <div className='grow'>
              {/* <FormInput title={"Contact"} required={true}>
                <Lookup {...this.getInputProps('id_contact')}
                  model='Hubleto/App/Community/Contacts/Models/Contact'
                  customEndpointParams={{idCustomer: R.id_customer}}
                  readonly={R.is_closed}
                  value={R.id_contact}
                  urlAdd='contacts/add'
                  onChange={(input: any, value: any) => {
                    this.updateRecord({ id_contact: value })
                    if (R.id_contact == 0) {
                      R.id_contact = null;
                      this.setState({record: R})
                    }
                  }}
                ></Lookup>
              </FormInput> */}
              {/* {R.CONTACT && R.CONTACT.VALUES ? <div className="ml-4 text-sm p-2 bg-lime-100 text-lime-900 mb-2">
                {R.CONTACT.VALUES.map((item, key) => {
                  return <div key={key}>{item.value}</div>;
                })}
              </div> : null} */}
              {this.inputWrapper('title', {cssClass: 'text-2xl', readonly: R.is_closed})}
              {/* {this.inputWrapper('id_level', {readonly: R.is_closed, uiStyle: 'buttons'})}
              {this.inputWrapper('status', {readonly: R.is_closed, uiStyle: 'buttons', onChange: (input: any, value: any) => {this.updateRecord({lost_reason: null})}})} */}
              {this.inputWrapper('email')}
              {this.inputWrapper('phone')}
              {this.inputWrapper('profile_link_1')}
              {this.inputWrapper('profile_link_2')}
              {this.inputWrapper('profile_link_3')}
              {this.inputWrapper('source_channel', {readonly: R.is_closed})}
              <FormInput title={ this.translate('Tags') }>
                <InputTags2 {...this.getInputProps('tags_input')}
                  value={this.state.record.TAGS}
                  readonly={R.is_closed}
                  model='Hubleto/App/Community/Leads/Models/Tag'
                  targetColumn='id_lead'
                  sourceColumn='id_tag'
                  colorColumn='_LOOKUP_COLOR'
                  showSelect={false}
                  showTagButtons={true}
                  onChange={(input: any, value: any) => {
                    R.TAGS = value;
                    this.setState({record: R});
                  }}
                  onNewTag={(title: string) => {
                    return { id: -1, name: title, color: '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0') }
                  }}
                ></InputTags2>
              </FormInput>
              {this.inputWrapper('note', {cssClass: 'bg-yellow-50 dark:bg-slate-600', readonly: R.is_closed})}
              {this.state.record.status == 4 ? this.inputWrapper('lost_reason', {readonly: R.is_closed}): null}
            </div>
            <div className='border-l border-gray-200'></div>
            <div className='grow'>
              {this.state.id > 0 ? <>
                {nextActivityDate ?
                  <div className='block alert alert-success'>
                    <i className='fas fa-calendar mr-2'></i>
                    {this.translate('Next activity is planned for')} <b>{nextActivityDate.format('YYYY-MM-DD')}</b>.<br/>
                    <br/>
                    <i>{nextActivity.subject}</i>
                  </div>
                : <div className='block alert alert-danger'>
                    <i className='fas fa-calendar mr-2'></i>
                    {this.translate('No future activity is planned.')}
                  </div>
                }
              </> : null}
              <div className='flex flex-row *:w-1/2'>
                {this.inputWrapper('price', { cssClass: 'text-2xl', readonly: R.is_closed ? true : false })}
                {this.inputWrapper('id_currency')}
              </div>
              {this.inputWrapper('score', {readonly: R.is_closed})}
              {this.inputWrapper('id_team', {readonly: R.is_closed})}
              {this.inputWrapper('date_expected_close', {readonly: R.is_closed})}
              {/* <FormInput title={"Customer"}>
                <Lookup {...this.getInputProps('id_customer')}
                  model='Hubleto/App/Community/Customers/Models/Customer'
                  urlAdd='customers/add'
                  readonly={R.is_closed}
                  value={R.id_customer}
                  onChange={(input: any, value: any) => {
                    this.updateRecord({ id_customer: value, id_contact: null });
                    if (R.id_customer == 0) {
                      R.id_customer = null;
                      this.setState({record: R});
                    }
                  }}
                ></Lookup>
              </FormInput> */}
              {this.inputWrapper('id_customer')}
              {this.inputWrapper('id_contact')}
              {this.inputWrapper('shared_folder', {readonly: R.is_closed})}
              {this.inputWrapper('date_created')}
            </div>
          </div>
        </>
      break;

      case 'calendar':
        //@ts-ignore
        const tmpCalendarSmall = <Calendar
          onCreateCallback={() => this.loadRecord()}
          readonly={R.is_closed}
          initialView='dayGridMonth'
          headerToolbar={{ start: 'title', center: '', end: 'prev,today,next' }}
          eventsEndpoint={globalThis.hubleto.config.projectUrl + '/calendar/api/get-calendar-events?calendar=leads&idLead=' + R.id}
          onDateClick={(date, time, info) => {
            this.setState({
              activityDate: date,
              activityTime: time,
              activityAllDay: false,
              showIdActivity: -1,
            } as FormLeadState);
          }}
          onEventClick={(info) => {
            this.setState({
              showIdActivity: parseInt(info.event.id),
            } as FormLeadState);
            info.jsEvent.preventDefault();
          }}
        ></Calendar>;

        const recentActivitiesAndCalendar = <div className='card card-body flex flex-col gap-2'>
          <div>
            {tmpCalendarSmall}
          </div>
          <div>
            <div className="hubleto component input"><div className="input-element w-full flex gap-2">
              <input
                className="w-full bg-blue-50 border border-blue-800 p-1 text-blue-800 placeholder-blue-300"
                placeholder={this.translate('Type recent activity here')}
                ref={this.refLogActivityInput}
                onKeyUp={(event: any) => {
                  if (event.keyCode == 13) {
                    if (event.shiftKey) {
                      this.scheduleActivity();
                    } else {
                      this.logCompletedActivity();
                    }
                  }
                }}
                onChange={(event: ChangeEvent<HTMLInputElement>) => {
                  this.refLogActivityInput.current.value = event.target.value;
                }}
              />
            </div></div>
            <div className='mt-2'>
              <button onClick={() => {this.logCompletedActivity()}} className="btn btn-blue-outline btn-small w-full">
                <span className="icon"><i className="fas fa-check"></i></span>
                <span className="text">{this.translate('Log completed activity')}</span>
                <span className="shortcut">{this.translate('Enter')}</span>
              </button>
              <button onClick={() => {this.scheduleActivity()}} className="btn btn-small w-full btn-blue-outline">
                <span className="icon"><i className="fas fa-clock"></i></span>
                <span className="text">{this.translate('Schedule activity')}</span>
                <span className="shortcut">{this.translate('Shift+Enter')}</span>
              </button>
            </div>
            {this.divider(this.translate('Most recent activities'))}
            {R.ACTIVITIES ? <div className="list">{R.ACTIVITIES.reverse().slice(0, 7).map((item, index) => {
              return <>
                <button key={index} className={"btn btn-small btn-transparent btn-list-item " + (item.completed ? "bg-green-50" : "bg-red-50")}
                  onClick={() => this.setState({showIdActivity: item.id} as FormLeadState)}
                >
                  <span className="icon">{item.date_start} {item.time_start}<br/>@{item['_LOOKUP[id_owner]']}</span>
                  <span className="text">
                    {item.subject}
                    {item.completed ? null : <div className="text-red-800">{this.translate('Not completed yet')}</div>}
                  </span>
                </button>
              </>
            })}</div> : null}
          </div>
        </div>;

        //@ts-ignore
        const tmpCalendarLarge = <Calendar
          onCreateCallback={() => this.loadRecord()}
          readonly={R.is_closed}
          initialView='timeGridWeek'
          views={"timeGridDay,timeGridWeek,dayGridMonth,listYear"}
          eventsEndpoint={globalThis.hubleto.config.projectUrl + '/calendar/api/get-calendar-events?calendar=leads&idLead=' + R.id}
          onDateClick={(date, time, info) => {
            this.setState({
              activityDate: date,
              activityTime: time,
              activityAllDay: false,
              showIdActivity: -1,
            } as FormLeadState);
          }}
          onEventClick={(info) => {
            this.setState({
              showIdActivity: parseInt(info.event.id),
            } as FormLeadState);
            info.jsEvent.preventDefault();
          }}
        ></Calendar>;

        return <>
          <div className='flex gap-2 mt-2'>
            <div className='flex-2 w-2/3'>
              {tmpCalendarLarge}
            </div>
            <div className='flex-1 w-1/3'>
              {this.state.id > 0 ? recentActivitiesAndCalendar : null}
            </div>
          </div>
          {this.state.showIdActivity == 0 ? null :
            <ModalForm
              ref={this.refActivityModal}
              form={this.refActivityForm}
              uid='activity_form'
              isOpen={true}
              type='right'
            >
              <LeadFormActivity
                ref={this.refActivityForm}
                modal={this.refActivityModal}
                id={this.state.showIdActivity}
                isInlineEditing={true}
                description={{
                  defaultValues: {
                    id_lead: R.id,
                    id_contact: R.id_contact,
                    date_start: this.state.activityDate,
                    time_start: this.state.activityTime == "00:00:00" ? null : this.state.activityTime,
                    date_end: this.state.activityDate,
                    all_day: this.state.activityAllDay,
                    subject: this.state.activitySubject,
                  }
                }}
                idCustomer={R.id_customer}
                onClose={() => { this.setState({ showIdActivity: 0 } as FormLeadState) }}
                onSaveCallback={(form: LeadFormActivity<LeadFormActivityProps, LeadFormActivityState>, saveResponse: any) => {
                  if (saveResponse.status == "success") {
                    this.setState({ showIdActivity: 0 } as FormLeadState);
                  }
                }}
              ></LeadFormActivity>
            </ModalForm>
          }
        </>;
      break;

      case 'email_clicks':
        return <TableEmailClicks
          tag={"table_email_clicks"}
          parentForm={this}
          uid={this.props.uid + "_table_email_clicks"}
          email={R.email}
        />;
      break;

      case 'documents':
        return <TableDocuments
          tag={"table_lead_document"}
          parentForm={this}
          uid={this.props.uid + "_table_lead_document"}
          junctionTitle='Lead'
          junctionModel='Hubleto/App/Community/Leads/Models/LeadDocument'
          junctionSourceColumn='id_lead'
          junctionSourceRecordId={R.id}
          junctionDestinationColumn='id_document'
        />;
      break;

      case 'tasks':
        return <TableTasks
          tag={"table_lead_task"}
          parentForm={this}
          uid={this.props.uid + "_table_lead_task"}
          junctionTitle='Lead'
          junctionModel='Hubleto/App/Community/Leads/Models/LeadTask'
          junctionSourceColumn='id_lead'
          junctionSourceRecordId={R.id}
          junctionDestinationColumn='id_task'
        />;
      break;

      case 'history':

        if (R.HISTORY && R.HISTORY.length > 0) {
          if (R.HISTORY.length > 1 && (R.HISTORY[0].id < R.HISTORY[R.HISTORY.length-1].id))
            R.HISTORY = this.state.record.HISTORY.reverse();
        }

        return <>
          <div className='card'>
            <div className='card-body [&_*]:whitespace-normal'>
              <TableLeadHistory
                uid={this.props.uid + "_table_lead_history"}
                data={{ records: R.HISTORY }}
                descriptionSource="props"
                onRowClick={(table) => {}}
                description={{
                  permissions: {
                    canCreate: false,
                    canDelete: false,
                    canRead: true,
                    canUpdate: false,
                  },
                  ui: {
                    showFooter: false,
                    showHeader: false,
                  },
                  columns: {
                    description: { type: "varchar", title: this.translate("Description")},
                    change_date: { type: "date", title: this.translate("Change Date")},
                  },
                  inputs: {
                    description: { type: "varchar", title: this.translate("Description"), readonly: true},
                    change_date: { type: "date", title: this.translate("Change Date")},
                  },
                }}
                readonly={true}
              ></TableLeadHistory>
            </div>
          </div>
        </>;
      break;

      case 'timeline':
        return this.renderTimeline([
          {
            data: (thisForm) => thisForm.state.record.ACTIVITIES,
            icon: 'fas fa-calendar',
            color: '#32678fff',
            timestampFormatter: (entry) => entry.date_start,
            valueFormatter: (entry) => entry.subject,
            userNameFormatter: (entry) => entry['_LOOKUP[id_owner]'],
          },
          { 
            data: (thisForm) => thisForm.state.record.WORKFLOW_HISTORY,
            icon: 'fas fa-timeline',
            color: '#8f3248ff',
            timestampFormatter: (entry) => entry.datetime_change,
            valueFormatter: (entry) => entry.WORKFLOW_STEP?.name ?? '---',
            userNameFormatter: (entry) => entry.USER?.nick,
          },
        ]);
      break;

      default:
        return super.renderTab(tabUid);
      break;
    }
  }
}