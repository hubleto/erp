import React, { useState } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormMeta, type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import { type FormRecord } from '@hubleto/react-ui/components/cc/Form';

export interface FormItemProps extends FormProps {
  idOrder?: number,
}

const componentName = 'FormItem'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Orders';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormItemProps) => {
  const form = React.useContext(FormMetaContext);
  const title: string = useRecordField('title', '');
  const unitPrice: number = useRecordField('unit_price', 0);
  const amount: number = useRecordField('amount', 0);
  const discount: number = useRecordField('discount', 0);
  const vat: number = useRecordField('vat', 0);

  const dateDue: string = useRecordField('date_due', '');
  const dateDelivery: string = useRecordField('date_delivery', '');
  const chargedPeriodStart: string = useRecordField('charged_period_start', '');
  const chargedPeriodEnd: string = useRecordField('charged_period_end', '');

  const [showDiscountInput, setShowDiscountInput] = useState(discount > 0);

  return <>
    <Input field='title' renderOnlyInputField customInputProps={{cssClass: 'text-[2em] border border-primary p-1 shadow rounded'}} />
    <div className="flex-dyn mt-2">
      <div className='flex-1'>
        <Input field='id_product' />
        <div className='flex-dyn items-center'>
          <Input field='amount' customInputProps={{cssClass: (amount == 0 ? 'border border-red-400' : '')}} />
          <Input field='unit_price' customInputProps={{cssClass: (unitPrice == 0 ? 'border border-red-400' : '')}} />
          <Input field='vat' customInputProps={{cssClass: (vat == 0 ? 'border border-red-400' : '')}} />
          <div>
            {showDiscountInput ? <Input field='discount' /> : <button className='btn btn-transparent small' onClick={() => setShowDiscountInput(true)}>
              <span className='icon'><i className='fas fa-percent'></i></span>
              <span className='text'>{T.translate('Add discount')}</span>
            </button>}
          </div>
        </div>
        <div className='card mb-2'>
          <div className='card-body flex-dyn justify-between bg-blue-100 p-4'>
            <div>
              <div className='font-bold mb-2 flex-dyn'>
                <div>{globalThis.hubleto.numberFormat(amount, 4)}</div>
                <div>x</div>
                <div className='text-nowrap'>{globalThis.hubleto.currencyFormat(unitPrice)}</div>
                <div>{title}</div>
              </div>
              <div className='flex-dyn'>
                {discount == 0 ? null :
                  <div className='text-nowrap line-through text-gray-500'>{globalThis.hubleto.currencyFormat(unitPrice * amount, 4)}</div>
                }
                <div className='text-nowrap'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 - discount / 100), 4)} {T.translate('excl. VAT')}</div>
              </div>
            </div>
            <div className='text-right'>
              {discount == 0 ? null :
                <div className='text-nowrap line-through text-gray-500'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 + vat / 100), 4)}</div>
              }
              <div className='text-nowrap font-bold text-2xl'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 + vat / 100) * (1 - discount / 100), 4)}</div>
              {T.translate('incl. VAT')}
            </div>
          </div>
        </div>
        <div className='flex-dyn'>
          <Input field='date_due' customInputProps={{cssClass: (dateDue == '' ? 'border border-red-400' : '')}} />
          {/* <Input field='date_delivery' customInputProps={{cssClass: (dateDelivery == '' ? 'border border-red-400' : '')}} /> */}
          <Input title='Charged period'>
            <Input field='charged_period_start' noWrapper renderOnlyInputField customInputProps={{cssClass: (chargedPeriodStart == '' ? 'border border-red-400' : '')}} />
            <div>-</div>
            <Input field='charged_period_end' noWrapper renderOnlyInputField customInputProps={{cssClass: (chargedPeriodEnd == '' ? 'border border-red-400' : '')}} />
          </Input>
        </div>
        <div className='flex-dyn'>
          <Input field='attachment_1' />
          <Input field='attachment_2' />
        </div>
      </div>
      <div className='flex-1'>
        <Input field='is_chargeable' />
        <Input field='notes' />
        {/* <div className='bg-slate-50 p-2'>
          <b>{T.translate('Summary')}</b><br/>
          <table className='table-default dense w-full'>
            <thead>
              <tr>
                <th></th>
                <th>{T.translate('Without discount')}</th>
                <th>{T.translate('With discount')}</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><b>{title}</b></td>
                <td className='text-nowrap'>
                  <div className='flex gap-2'>
                    <div>{globalThis.hubleto.currencyFormat(unitPrice, 4)}</div>
                    <div>x</div>
                    <div>{globalThis.hubleto.numberFormat(amount, 4)}</div>
                  </div>
                </td>
                <td className='text-nowrap'>
                  <div className='flex gap-2'>
                    <div>{globalThis.hubleto.currencyFormat(unitPrice * (1 - discount / 100), 4)}</div>
                    <div>x</div>
                    <div>{globalThis.hubleto.numberFormat(amount, 4)}</div>
                  </div>
                </td>
              </tr>
              <tr>
                <td>{T.translate('Excluding VAT')}</td>
                <td className='text-nowrap'>{globalThis.hubleto.currencyFormat(unitPrice * amount, 4)}</td>
                <td className='text-nowrap'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 - discount / 100), 4)}</td>
              </tr>
              <tr>
                <td>{T.translate('Including {vat}% VAT').replace('{vat}', globalThis.hubleto.numberFormat(vat, 0))}</td>
                <td className='text-nowrap'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 + vat / 100), 4)}</td>
                <td className='text-nowrap'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 + vat / 100) * (1 - discount / 100), 4)}</td>
              </tr>
            </tbody>
          </table>
        </div> */}
        <Input field='position' />
        <Input field='id_order' />
        <Input field='id_invoice_item' />
      </div>
    </div>
  </>;
}

/** FormItem */
const FormItem = (props: FormItemProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Item'}
    urlSlug='orders/items'
    endpointParams={{idOrder: props.idOrder}}
    onBeforeCopyRecord={(form: FormMeta, record: FormRecord) => {
      return {
        ...record,
        title: T.translate('Copy of') + ' ' + (record.title ?? ''),
        id_invoice_item: null,
        date_due: null,
        attachment_1: null,
        attachment_2: null,
        notes: null,
        id: -1
      };
    }}
    title={{fields: ['title'], sub: T.translate('Order Item')}}
    tabs={{default: {content: () => <TabDefault {...props} />}}}
    {...props}
  ></Form>;
}

export default FormItem;


