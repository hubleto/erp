import React, { Component } from 'react';
import FormExtended, { FormExtendedProps, FormExtendedState } from '@hubleto/react-ui/ext/FormExtended';
import request from '@hubleto/react-ui/core/Request';

export interface FormMailProps extends FormExtendedProps {}
export interface FormMailState extends FormExtendedState {}

export default class FormMail<P, S> extends FormExtended<FormMailProps,FormMailState> {
  static defaultProps: any = {
    ...FormExtended.defaultProps,
    model: 'Hubleto/App/Community/Mail/Models/Mail',
  };

  props: FormMailProps;
  state: FormMailState;

  translationContext: string = 'Hubleto\\App\\Community\\Mail\\Loader';
  translationContextInner: string = 'Components\\FormMail';

  constructor(props: FormMailProps) {
    super(props);
    this.state = this.getStateFromProps(props);
  }

  getStateFromProps(props: FormMailProps) {
    return {
      ...super.getStateFromProps(props),
    };
  }

  getRecordFormUrl(): string {
    return 'mail/' + this.state.record.id_mailbox + '/' + (this.state.record.id > 0 ? this.state.record.id : 'add');
  }

  renderTitle(): null|JSX.Element {
    return <>
      <h2>{this.state.record.subject ? this.state.record.subject : ''}</h2>
      <small>{this.translate('Mail')}</small>
    </>;
  }

  /**
   * Sends an unsent outgoing e-mail now, also one that failed (F-083). The e-mail is saved first.
   */
  sendMail() {
    const R = this.state.record;
    if (!R.id || R.id <= 0) return;
    request.post(
      'mail/api/send',
      { idMail: R.id },
      {},
      (res: any) => {
        alert(res?.message ?? '');
        this.reload();
      },
      (err: any) => {
        alert(err?.message ?? this.translate('Sending failed'));
      }
    );
  }

  // renderSaveButton(): null|JSX.Element {
  //   return <>
  //     <button onClick={() => this.saveRecord()} className="btn btn-add-outline">
  //       <span className="icon"><i className="fa-solid fa-file-pen"></i></span>
  //       <span className="text">{this.translate('Save draft')}</span>
  //     </button>
  //   </>;
  // }

  renderHeaderLeft(): null|JSX.Element {
    const R = this.state.record;
    const isSent = !!R.datetime_sent;
    const isOutgoing = R.id > 0 && !R.id_mailbox && !R.is_template;
    const hasFailed = !!R.datetime_send_failed;

    return <>
      {super.renderHeaderLeft()}
      {isSent || !isOutgoing ? null :
        <button onClick={() => this.sendMail()} className="btn btn-add-outline">
          <span className="icon"><i className="fas fa-paper-plane"></i></span>
          <span className="text">{hasFailed ? this.translate('Send again') : this.translate('Send now')}</span>
        </button>
      }
    </>;
  }

  renderContent(): JSX.Element {
    const R = this.state.record;
    const isSent = (R.datetime_sent !== null);
    const readonly = isSent;

    return <>
      <div className='flex gap-2'>
        <div className='flex-3'>
          {this.inputWrapper('from')}
          {this.inputWrapper('subject', {cssClass: 'text-2xl'})}
          {this.inputWrapper('body_html', {readonly: readonly})}
        </div>
        <div className='flex-1'>
          {R.ATTACHMENTS ? <div className='flex gap-2 flex-wrap'>{R.ATTACHMENTS.map((att, key) => {
            return <div className='mt-2' key={key}>
              <a
                href={globalThis.hubleto.config.uploadUrl + '/' + att.file}
                className='btn btn-blue-outline'
                target='_blank'
              >
                <span className='icon'><i className='fas fa-link'></i></span>
                <span className='text'>{att.name} ({Math.round(att.size/1024*100)/100} kB)</span>
              </a>
            </div>
          })}</div> : null}
          {this.inputWrapper('to')}
          {this.inputWrapper('cc')}
          {this.inputWrapper('bcc')}
          {this.inputWrapper('reply_to')}
          {this.inputWrapper('in_reply_to')}
          {this.inputWrapper('datetime_created', {readonly: true})}
          {this.inputWrapper('datetime_scheduled_to_send', {readonly: true})}
          {this.inputWrapper('datetime_sent', {readonly: true})}
          {this.inputWrapper('datetime_read', {readonly: true})}
          {R.datetime_send_failed && !R.datetime_sent ? <>
            {this.inputWrapper('datetime_send_failed', {readonly: true})}
            {this.inputWrapper('send_attempts', {readonly: true})}
            {this.inputWrapper('send_error', {readonly: true})}
          </> : null}
        </div>
      </div>
    </>;
  }
}

