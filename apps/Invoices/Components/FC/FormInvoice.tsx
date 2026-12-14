import React, { useState, useEffect } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps, type FormMeta, type FormTabs } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import request from '@hubleto/react-ui/core/Request';
import TableItems from './TableItems';
import TablePayments from './TablePayments';
import TextareaWithHtmlPreview from "@hubleto/react-ui/components/fc/Inputs/TextareaWithHtmlPreview";
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import { type ModalMeta } from '@hubleto/react-ui/components/fc/ModalInterfaces';
import VarcharInput from '@hubleto/react-ui/components/fc/Inputs/Varchar';
import IntInput from '@hubleto/react-ui/components/fc/Inputs/Int';
import LookupInput from '@hubleto/react-ui/components/fc/Inputs/Lookup';
import FileInput from '@hubleto/react-ui/components/fc/Inputs/File';
import ModalHeader from '@hubleto/react-ui/components/fc/ModalComponents/Header';
import LoaderBar from '@hubleto/react-ui/components/fc/LoaderBar';
import moment from "moment";
import Spinner from '@hubleto/react-ui/components/fc/Spinner';
import FormPayment from './FormPayment';

export interface FormInvoiceProps extends FormProps {}

const componentName = 'FormInvoice'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Invoices';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

const CustomerInfo = (props: any) => {
  const { idCustomer } = props;

  const [loading, setLoading] = useState(false);
  const [customer, setCustomer] = useState(null);

  useEffect(() => {
    setLoading(true);
    request.post(
      'invoices/api/get-customer-info',
      { idCustomer: idCustomer },
      {},
      (data: any) => {
        setCustomer(data);
        setLoading(false);
      },
      (err: any) => {
        setCustomer(null);
        setLoading(false);
      }
    );
  }, [idCustomer]);

  if (loading) return <div className='alert alert-blue block'><Spinner></Spinner></div>;
  return customer ? <div className='alert alert-blue block'>
    <div className='text-lg font-bold'>{customer.name}</div>
    <div>
      {customer.street_line_1}, {customer.zip} {customer.city}<br/>
      {customer.region}<br/>
      <br/>
      {T.translate('ID')} #: {customer.company_id ?? T.translate('N/A')}<br/>
      {T.translate('VAT')}: {customer.vat_id ?? T.translate('N/A')}<br/>
    </div>
  </div> : null;
}

const SupplierInfo = (props: any) => {
  const { idSupplier } = props;

  const [loading, setLoading] = useState(false);
  const [supplier, setSupplier] = useState(null);

  useEffect(() => {
    setLoading(true);
    request.post(
      'invoices/api/get-supplier-info',
      { idSupplier: idSupplier },
      {},
      (data: any) => {
        setSupplier(data);
        setLoading(false);
      },
      (err: any) => {
        setSupplier(null);
        setLoading(false);
      }
    );
  }, [idSupplier]);

  if (loading) return <div className='alert alert-blue block'><Spinner></Spinner></div>;
  return supplier ? <div className='alert alert-blue block'>
    <div className='text-lg font-bold'>{supplier.name}</div>
    <div>
      {supplier.street_line_1}, {supplier.zip} {supplier.city}<br/>
      {supplier.region}<br/>
      <br/>
      {T.translate('ID')} #: {supplier.company_id ?? T.translate('N/A')}<br/>
      {T.translate('VAT')}: {supplier.vat_id ?? T.translate('N/A')}<br/>
    </div>
  </div> : null;
}

const InvoicingProfileDetails = (props: any) => {
  const { profile } = props;

  const COMPANY = profile?.COMPANY;

  return <div className='alert alert-white text-black block'>
    <div className='text-lg font-bold'>{COMPANY?.name}</div>
    <div>
      {COMPANY?.street_1}, {COMPANY?.zip} {COMPANY?.city}<br/>
      {COMPANY?.country}<br/>
      <br/>
      {T.translate('ID')} #: {COMPANY?.company_id ?? T.translate('N/A')}<br/>
      {T.translate('VAT')}: {COMPANY?.vat_id ?? T.translate('N/A')}<br/>
    </div>
  </div>
}
/** TabDefault */
const TabDefault = (props: FormInvoiceProps) => {
  const form = React.useContext(FormMetaContext);

  const [linkExistingItem, setLinkExistingItem] = useState(false);
  const [addPayment, setAddPayment] = useState(false);

  const idCustomer: number = useRecordField('id_customer', 0);
  const idSupplier: number = useRecordField('id_supplier', 0);
  const inboundOutbound: number = useRecordField('inbound_outbound', 0);
  const totalExclVat: number = useRecordField('total_excl_vat', 0);
  const totalInclVat: number = useRecordField('total_incl_vat', 0);
  const totalPayments: number = useRecordField('total_payments', 0);

  const number: string = useRecordField('number', '');
  const isReadonly: boolean = useRecordField('is_readonly', false);
  const vs: string = useRecordField('vs', '');
  const cs: string = useRecordField('cs', '');
  const ss: string = useRecordField('ss', '');

  const dateDelivery: string = useRecordField('date_delivery', '');
  const dateIssue: string = useRecordField('date_issue', '');
  const dateDue: string = useRecordField('date_due', '');
  const dateSent: string = useRecordField('date_sent', '');
  const datePayment: string = useRecordField('date_payment', '');

  const CUSTOMER: any = useRecordField('CUSTOMER', {});
  const SUPPLIER: any = useRecordField('SUPPLIER', {});
  const PROFILE: any = useRecordField('PROFILE', {});
  const ITEMS: any = useRecordField('ITEMS', []);
  const CURRENCY: any = useRecordField('CURRENCY', {});
  const currencySymbol = CURRENCY.symbol ?? '';
  const currencyIsoCode = CURRENCY.code ?? '';

  if (form.id <= 0) {
    return <div className='flex flex-col gap-2 max-w-120 m-auto'>
      <Input field='inbound_outbound'  renderOnlyInputField customInputProps={{ uiStyle: 'buttons' }} />
      <Input field='type' renderOnlyInputField customInputProps={{ cssClass: 'w-auto', uiStyle: 'buttons' }} />
      <Input field='id_profile' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
      {inboundOutbound == 1 ? <>
        <Input key='id_supplier' field='id_supplier' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
        <SupplierInfo idSupplier={idSupplier} />
      </> : <>
        <Input key='id_customer' field='id_customer' customInputProps={{wrapperCssClass: 'flex gap-2', cssClass: 'text-lg'}} />
        <CustomerInfo idCustomer={idCustomer} />
      </>}
    </div>;
  } else {
    return <>
      <div className='flex flex-col md:flex-row gap-2'>
        <div className="flex flex-5 gap-2">
          <div className='flex-1 min-w-80'>
          {isReadonly ? <div className='alert alert-info my-2'>
            <i className='fas fa-lock mr-2'></i>
            {T.translate('This invoice is posted to the ledger and is read-only. Reverse the posting to edit it.')}
          </div> : null}
          {number == '' ? <div className='alert badge-warning my-2'>
            <button
              className='btn btn-warning btn-large'
              onClick={() => {
                request.post(
                  'invoices/api/generate-invoice-number',
                  { idInvoice: form.id },
                  {},
                  (data: any) => {
                    form.reload();
                  }
                )
              }}
            >
              <span className='icon'><i className='fas fa-bolt'></i></span>
              <span className='text'>{T.translate('Issue invoice')}</span>
            </button>
            <i className='fas fa-triangle-exclamation'></i>
            {T.translate('This is draft invoice without number. Number will be generated automatically once issued. You may also type custom invoice number.')}<br/>
          </div> : null}
            <div className='flex-dyn gap-2'>
              <div className='grow flex-1'>
                <Input field='id_currency' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
              </div>
              <div className='grow flex-1'>
                <Input field='id_payment_method' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
              </div>
            </div>
            <div className='flex-dyn gap-2 items-center'>
              <div className='grow'>
                <Input field='number' renderOnlyInputField customInputProps={{cssClass: 'text-[2em] w-full p-1 shadow rounded'}} />
              </div>
            </div>
            <div className='flex-dyn mt-2'>
              {inboundOutbound == 1 ? <>
                <div className='grow'>
                  <Input key='id_supplier' field='id_supplier' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
                  <SupplierInfo idSupplier={idSupplier} />
                </div>
                <div className='grow'>
                  <Input field='id_profile' customInputProps={{wrapperCssClass: 'flex gap-2', title: 'Customer'}} />
                  <InvoicingProfileDetails profile={PROFILE} />
                </div>
              </> : <>
                <div className='grow'>
                  <Input field='id_profile' customInputProps={{wrapperCssClass: 'flex gap-2', title: 'Supplier'}} />
                  <InvoicingProfileDetails profile={PROFILE} />
                </div>
                <div className='grow'>
                  <Input key='id_customer' field='id_customer' customInputProps={{wrapperCssClass: 'flex gap-2', cssClass: 'text-lg'}} />
                  <CustomerInfo idCustomer={idCustomer} />
                </div>
              </>}
            </div>
            <div className='flex-dyn mt-2 gap-2'>
              <div className='grow'><Input field='vs' renderOnlyInputField customInputProps={{cssClass: (vs == '' ? 'border border-red-400' : '')}} /></div>
              <div className='grow'><Input field='cs' renderOnlyInputField customInputProps={{cssClass: (cs == '' ? 'border border-red-400' : '')}} /></div>
              <div className='grow'><Input field='ss' renderOnlyInputField customInputProps={{cssClass: (ss == '' ? 'border border-red-400' : '')}} /></div>
            </div>

            {form.id <= 0 ? null : <div className='card mt-2'>
              {/* <div className='card-header'>{T.translate('Items')}</div> */}
              <div className='card-body'>
                <div className='flex flex-col gap-2'>
                  <Input field='description_before' renderOnlyInputField customInputProps={{cssClass: 'h-10'}} />
                  <table className='table-default dense not-striped'>
                    <tbody>
                      
                      {ITEMS.map((item, key) => {
                        const rowBgClass = item._toBeDeleted_ ? 'bg-red-100' : (key % 2 == 0 ? 'bg-white' : 'bg-gray-100');
                        const priceExclVat = item.unit_price * item.amount  * (1 - item.discount / 100);
                        const priceInclVat = priceExclVat * (1 + item.vat / 100);

                        return <>
                          <tr className='border-none'>
                            <th rowSpan={4}>
                              <div className='badge text-2xl'>{key + 1}</div>
                            </th>
                            <th className='text-xs'>{T.translate('Item')}</th>
                            <th className='text-xs'>{T.translate('Unit price')} [{currencySymbol}/{T.translate('unit')}]</th>
                            <th className='text-xs'>{T.translate('Amount [units]')}</th>
                            <th className='text-xs'>{T.translate('VAT [%]')}</th>
                            <th className='text-xs'>{T.translate('Discount [%]')}</th>
                            <th className='text-xs'>{T.translate('Excl. VAT')} [{currencySymbol}]</th>
                            <th className='text-xs'>{T.translate('Incl. VAT')} [{currencySymbol}]</th>
                            <th rowSpan={4}><div className='flex flex-col gap-2'>
                              <button
                                className='btn btn-transparent btn-small'
                                onClick={() => {
                                  request.post(
                                    'invoices/api/unlink-existing-item',
                                    {
                                      idInvoice: form.id,
                                      idItem: item.id
                                    },
                                    {},
                                    (result: any) => {
                                      form.reload();
                                    }
                                  );
                                }}
                              >
                                <span className='icon'><i className='fas fa-link-slash'></i></span>
                              </button>
                              {/* <button
                                className='btn btn-danger btn-small'
                                onClick={() => {
                                  let newItems = [...ITEMS];
                                  if (newItems[key]._toBeDeleted_) {
                                    delete newItems[key]._toBeDeleted_;
                                  } else {
                                    newItems[key]._toBeDeleted_ = true;
                                  }
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              >
                                <span className='icon'><i className='fas fa-trash'></i></span>
                              </button> */}
                            </div></th>
                          </tr>
                          <tr key={key + 'a'} className={rowBgClass + ' border-none'}>
                            <td>
                              <VarcharInput
                                value={item.item}
                                cssClass='bg-white text-blue-500 min-w-96'
                                onChange={(input: any, value: any) => {
                                  let newItems = [...ITEMS];
                                  newItems[key].item = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></VarcharInput>
                            </td>
                            <td>
                              <IntInput
                                value={item.unit_price}
                                cssClass='bg-white text-blue-500 !w-16'
                                onChange={(input: any, value: any) => {
                                  let newItems = [...ITEMS];
                                  newItems[key].unit_price = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></IntInput>
                            </td>
                            <td>
                              <IntInput
                                value={item.amount}
                                cssClass='bg-white text-blue-500 !w-16'
                                onChange={(input: any, value: any) => {
                                  let newItems = [...ITEMS];
                                  newItems[key].amount = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></IntInput>
                            </td>
                            <td>
                              <IntInput
                                value={item.vat}
                                cssClass={'w-auto !w-16 text-blue-500 ' + (item.vat ? 'bg-white' : 'bg-red-100')}
                                onChange={(input: any, value: any) => {
                                  let newItems = [...ITEMS];
                                  newItems[key].vat = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></IntInput>
                            </td>
                            <td>
                              <IntInput
                                value={item.discount}
                                cssClass='bg-white w-auto !w-16'
                                onChange={(input: any, value: any) => {
                                  let newItems = [...ITEMS];
                                  newItems[key].discount = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></IntInput>
                            </td>
                            <td>
                              <div className={'text-nowrap badge text-base ' + (priceExclVat < 0 ? 'badge-red' : '')}>
                                {globalThis.hubleto.formatCurrency(priceExclVat, currencyIsoCode)}
                              </div>
                            </td>
                            <td>
                              <div className={'text-nowrap badge text-base ' + (priceInclVat < 0 ? 'badge-red' : 'badge-green')}>
                                {globalThis.hubleto.formatCurrency(priceInclVat, currencyIsoCode)}
                              </div>
                            </td>
                          </tr>
                          <tr className='border-none'>
                            <th className='text-xs'>{T.translate('Ordered in')}</th>
                            <th className='text-xs' colSpan={3}>{T.translate('Attachment #1')}</th>
                            <th className='text-xs' colSpan={3}>{T.translate('Attachment #2')}</th>
                          </tr>
                          <tr key={key + 'b'} className={rowBgClass + ' border-none'}>
                            <td>
                              <LookupInput
                                value={item.id_order}
                                cssClass='bg-white w-full'
                                description={{
                                  model: 'Hubleto/App/Community/Orders/Models/Order'
                                }}
                                onChange={(input: any, value: any) => {
                                  let newItems = ITEMS;
                                  newItems[key].id_order = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></LookupInput>
                              {item.id_order > 0 ?
                                <LookupInput
                                  value={item.id_order_item}
                                  cssClass='bg-white w-auto'
                                  description={{
                                    model: 'Hubleto/App/Community/Orders/Models/Item'
                                  }}
                                  customEndpointParams={{idOrder: item.id_order}}
                                  onChange={(input: any, value: any) => {
                                    request.post('orders/api/get-item',
                                      {idItem: input.value},
                                      {},
                                      (data: any) => {
                                        const P = data.item;
                                        let newItems = ITEMS;
                                        newItems[key].id_order_item = value;
                                        newItems[key].item = P?.title ?? '';
                                        newItems[key].unit_price = P?.sales_price ?? 0;
                                        newItems[key].amount = P?.amount ?? 0;
                                        newItems[key].price_excl_vat = P?.price_excl_vat ?? 0;
                                        newItems[key].price_incl_vat = P?.price_incl_vat ?? 0;
                                        newItems[key].vat = P?.vat ?? 0;
                                        newItems[key].discount = P?.discount ?? 0;
                                        form.changeRecord({ITEMS: newItems});
                                      }
                                    )
                                  }}
                                ></LookupInput>
                              : null}
                            </td>
                            <td colSpan={3}>
                              <FileInput
                                value={item.attachment_1}
                                cssClass='bg-white w-auto'
                                onChange={(input: any, value: any) => {
                                  let newItems = ITEMS;
                                  newItems[key].attachment_1 = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></FileInput>
                            </td>
                            <td colSpan={3}>
                              <FileInput
                                value={item.attachment_2}
                                cssClass='bg-white w-auto'
                                onChange={(input: any, value: any) => {
                                  let newItems = ITEMS;
                                  newItems[key].attachment_2 = value;
                                  form.changeRecord({ITEMS: newItems});
                                }}
                              ></FileInput>
                            </td>
                          </tr>
                        </>;
                      })}



                    </tbody>
                  </table>
                  <div className='flex gap-2'>
                    <button
                      className='btn btn-add mt-2'
                      onClick={() => {
                        form.changeRecord({ITEMS: [...ITEMS, {
                          id_invoice: form.id,
                          id_customer: idCustomer,
                        }]});
                      }}
                    >
                      <span className='icon'><i className='fas fa-plus'></i></span>
                      <span className='text'>{T.translate('Add new item')}</span>
                    </button>
                    <button
                      className='btn btn-add-outline mt-2'
                      onClick={() => {
                        setLinkExistingItem(true);
                      }}
                    >
                      <span className='icon'><i className='fas fa-link'></i></span>
                      <span className='text'>{T.translate('Link existing item')}</span>
                    </button>
                  </div>
                  <Input field='description_after' renderOnlyInputField customInputProps={{cssClass: 'h-10'}} />
                </div>
              </div>
            </div>}



          </div>
        </div>
        <div className='gap-2 flex-1'>
          <div className='p-2 grow text-nowrap bg-slate-50 text-slate-800'>
            <div className='text-sm'>
              <b>{globalThis.hubleto.formatCurrency(totalExclVat, currencyIsoCode)}</b>
              <span className='ml-2'>{T.translate('excl. VAT')}</span>
            </div>
            <div className='mt-2'>
              <span className='text-2xl badge badge-yellow'>
                {globalThis.hubleto.formatCurrency(totalInclVat, currencyIsoCode)}
              </span>
              <span className='text-sm ml-2'>{T.translate('incl. VAT')}</span>
            </div>
            <div className='text-sm mt-2'>
              <b>{globalThis.hubleto.formatCurrency(totalPayments, currencyIsoCode)}</b>
              <span className='ml-2'>{T.translate('paid')}</span>
              <button
                className='btn btn-transparent btn-small ml-2'
                onClick={() => setAddPayment(true)}
              >
                <span className='icon'><i className='fas fa-plus'></i></span>
                <span className='text'>Add payment</span>
              </button>
            </div>
          </div>
          <div className={'border-t-4 border-t-blue-400 grow ' + (dateDelivery ? '' : 'bg-gradient-to-b from-red-50 to-white')}>
            <Input field='date_delivery' customInputProps={{wrapperCssClass: 'block'}} />
          </div>
          <div className={'border-t-4 border-t-orange-300 grow ' + (dateIssue ? '' : 'bg-gradient-to-b from-red-50 to-white')}>
            <Input field='date_issue' customInputProps={{wrapperCssClass: 'block'}} />
          </div>
          <div className={'border-t-4 border-t-green-400 grow ' + (dateDue ? '' : 'bg-gradient-to-b from-red-50 to-white')}>
            <Input field='date_due' customInputProps={{wrapperCssClass: 'block'}} />
          </div>
          <div className={'border-t-4 border-t-violet-400 grow ' + (dateSent ? '' : 'bg-gradient-to-b from-red-50 to-white')}>
            <Input field='date_sent' customInputProps={{wrapperCssClass: 'block'}} />
          </div>
          <div className={'border-t-4 border-t-green-600 grow ' + (datePayment ? '' : 'bg-gradient-to-b from-red-50 to-white')}>
            <Input field='date_payment' customInputProps={{wrapperCssClass: 'block'}} />
          </div>
          <div>
            <Input field='number_external' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
            <Input field='notes' />
            <Input field='id_issued_by' customInputProps={{wrapperCssClass: 'flex gap-2'}} />
          </div>
        </div>
      </div>
      {addPayment ? <>
        <Modal
          uid={props.uid + '_modal_link_prepared_item'}
          type='centered'
        >
          <FormPayment
            id={-1}
            idInvoice={form.id}
            onClose={() => {
              setAddPayment(false);
              form.reload();
            }}
            onAfterSaveRecord={() => {
              setAddPayment(false);
              form.reload();
            }}
          />
        </Modal>
      </> : null}
      {linkExistingItem ? <>
        <Modal
          uid={props.uid + '_modal_link_prepared_item'}
          // isOpen={true}
          type='centered'
          // renderHeader={true}
          title={<>
            <h2>{T.translate('Link existing item')}</h2>
          </>}
          onClose={(modal: ModalMeta) => {
            setLinkExistingItem(false);
          }}
        >
          <ModalHeader></ModalHeader>
          <TableItems
            uid={props.uid + "_table_link_not_invoiced_items"}
            tag={"link_not_invoiced_items"}
            parentForm={form}
            linkingItemToInvoice={true}
            idInvoice={0}
            filters={{fStatus: 1}}
            readonly={true}
            onRowClick={(table: any, row: any) => {
              request.post(
                'invoices/api/link-existing-item',
                {
                  idInvoice: form.id,
                  idItem: row.id
                },
                {},
                (result: any) => {
                  setLinkExistingItem(false);
                  form.reload();
                }
              );
            }}
          />
        </Modal>
      </> : null}
    </>;
  }
}

/** TabPayments */
const TabPayments = (props: FormInvoiceProps) => {
  const form = React.useContext(FormMetaContext);
  return <TablePayments
    uid={props.uid + "_table_invoice_payments"}
    tag={'table_invoice_payments'}
    parentForm={form}
    idInvoice={form.id}
  />;
}

/** TabEmail */
const TabEmail = (props: FormInvoiceProps) => {
  const form = React.useContext(FormMetaContext);

  const [sendingInvoice, setSendingInvoice] = useState(false);
  const [sendInvoiceEmailType, setSendInvoiceEmailType] = useState('send-invoice');
  const [sendInvoicePreparedData, setSendInvoicePreparedData] = useState(null);
  const [sendInvoiceResult, setSendInvoiceResult] = useState(null);
  const [htmlPreview, setHtmlPreview] = useState('');

  const number: string = useRecordField('number', '');
  const pdf: string = useRecordField('pdf', '');

  const updateEmailPreview = () => {
    console.log('updateEmailPreview', sendInvoiceEmailType);
    setSendInvoicePreparedData(null);
    setSendInvoiceResult(null);

    request.post(
      'invoices/api/send-invoice-in-email',
      {
        idInvoice: form.id,
        emailType: sendInvoiceEmailType,
        prepare: true
      },
      {},
      (result: any) => {
        setSendInvoicePreparedData(result);
      }
    );
  }

  useEffect(() => { updateEmailPreview(); }, [sendInvoiceEmailType]);

  return <>
     {number && pdf ? <div className='flex-dyn'>
      <div className='flex-1'>
        <div className='btn-group btn-group-vertical'>
          <button
            className={'btn ' + (sendInvoiceEmailType == 'send-invoice' ? 'btn-primary': 'btn-transparent')}
            onClick={() => {
              setSendInvoiceEmailType('send-invoice');
            }}
          >
            <span className='text'>{T.translate('Send invoice')}</span>
          </button>
          <button
            className={'btn ' + (sendInvoiceEmailType == 'notify-due-invoice' ? 'btn-primary': 'btn-transparent')}
            onClick={() => {
              setSendInvoiceEmailType('notify-due-invoice');
            }}
          >
            <span className='text'>{T.translate('Send notification on due invoice')}</span>
          </button>
        </div>
        {sendInvoicePreparedData ?
          <div className='mt-2'>
            {sendInvoiceResult ? 
              <div className='alert alert-success'>{T.translate('Email was sent')}</div>
            :
              !sendInvoicePreparedData.senderAccount ? 
                <div className='alert alert-dange'>{T.translate('Sender account is not configured, cannot send email.')}</div>
              : <button className='btn btn-add-outline'
                onClick={() => {
                  setSendingInvoice(true);
                  request.post(
                    'invoices/api/send-invoice-in-email',
                    {
                      idInvoice: form.id,
                      idSenderAccount: sendInvoicePreparedData.senderAccount.id,
                      subject: sendInvoicePreparedData.subject,
                      bodyHtml: sendInvoicePreparedData.bodyHtml,
                      to: sendInvoicePreparedData.to,
                      cc: sendInvoicePreparedData.cc,
                      bcc: sendInvoicePreparedData.bcc,
                      ATTACHMENTS: sendInvoicePreparedData.ATTACHMENTS,
                    },
                    {},
                    (result: any) => {
                      setSendInvoiceResult(result);
                      setSendingInvoice(false);
                    }
                  );
                }}
              >
                <span className='icon'><i className='fas fa-paper-plane'></i></span>
                <span className='text'>{sendingInvoice ? <Spinner size="sm" /> : T.translate('Send email')}</span>
              </button>
            }
          </div>
        : null}
      </div>
      <div className='flex-10 mt-2'>
        {!sendInvoicePreparedData
          ? <div className='alert alert-warning'>
            {T.translate('Preparing email...')}
            <LoaderBar></LoaderBar>
          </div>
          : <>
            <table className='table-default dense'><tbody>
              <tr>
                <td>{T.translate('Subject')}:</td>
                <td>
                  <input
                    className='w-full bg-white'
                    value={sendInvoicePreparedData.subject ?? ''}
                    onChange={(e: any) => {
                      setSendInvoicePreparedData({
                        ...sendInvoicePreparedData,
                        subject: e.currentTarget.value
                      });
                    }}
                  />
                </td>
              </tr>
              <tr>
                <td>{T.translate('From')}:</td>
                <td>{sendInvoicePreparedData.senderAccount?.name ?? <div className='text-red-800'>{T.translate('Not configured')}</div>}</td>
              </tr>
              <tr>
                <td>{T.translate('To')}:</td>
                <td className={sendInvoicePreparedData.to == '' ? 'bg-red-100' : ''}>
                  <input
                    className='w-full bg-white'
                    value={sendInvoicePreparedData.to ?? ''}
                    onChange={(e: any) => {
                      setSendInvoicePreparedData({
                        ...sendInvoicePreparedData,
                        to: e.currentTarget.value
                      });
                    }}
                  />
                </td>
              </tr>
              <tr>
                <td>{T.translate('CC')}:</td>
                <td>
                  <input
                    className='w-full bg-white'
                    value={sendInvoicePreparedData.cc ?? ''}
                    onChange={(e: any) => {
                      setSendInvoicePreparedData({
                        ...sendInvoicePreparedData,
                        cc: e.currentTarget.value
                      });
                    }}
                  />
                </td>
              </tr>
              <tr>
                <td>{T.translate('BCC')}:</td>
                <td>
                  <input
                    className='w-full bg-white'
                    value={sendInvoicePreparedData.bcc ?? ''}
                    onChange={(e: any) => {
                      setSendInvoicePreparedData({
                        ...sendInvoicePreparedData,
                        bcc: e.currentTarget.value
                      });
                    }}
                  />
                </td>
              </tr>
              <tr>
                <td>{T.translate('Email')}:</td>
                <td>
                  <TextareaWithHtmlPreview
                    value={sendInvoicePreparedData.bodyHtml ?? ''}
                    onChange={(input: any) => {
                      setSendInvoicePreparedData({
                        ...sendInvoicePreparedData,
                        subject: input.value
                      });
                    }}
                  ></TextareaWithHtmlPreview>
                </td>
              </tr>
              <tr>
                <td>{T.translate('Attachments')}:</td>
                <td>
                  {sendInvoicePreparedData.attachments ? sendInvoicePreparedData.attachments.map((att, index) => {
                    return <a
                      className='badge badge-info'
                      href={globalThis.hubleto.config.uploadUrl + "/" + att.file}
                      target="_blank"
                    >{att.name}</a>
                  }) : null}
                </td>
              </tr>
            </tbody></table>
          </>
        }
      </div>
    </div> : <div className='flex flex-col gap-2'>
      {number ? null : <div className='alert alert-danger'>{T.translate('Invoice was not issued yet.')}</div>}
      {pdf ? null : <div className='alert alert-danger'>{T.translate('PDF version of the invoice was not generated yet.')}</div>}
    </div>}
  </>;
}

/** FormInvoice */
const FormInvoice = (props: FormInvoiceProps) => {

  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Invoice'}
    urlSlug='invoices'
    endpointParams={{saveRelations: ['ITEMS']}}
    title={{fields: ['number'], sub: <></>}}
    getTabs={(form: FormMeta): FormTabs => {
      let tabs: FormTabs = {
        default: { title: <b>{T.translate('Invoice')}</b>, content: () => <TabDefault {...props} /> }
      }

      if (form.id > 0) {
        tabs.payments = { title: T.translate('Payments'), content: () => <TabPayments {...props} /> };
        tabs.email = { title: T.translate('Email'), content: () => <TabEmail {...props} /> };
      }

      return tabs;
    }}
    renderTitle={(): React.JSX.Element => {
        const type = useRecordField('type', 0);
        const number = useRecordField('number', '');
        const dateSent: string = useRecordField('date_sent', '');
        const datePayment: string = useRecordField('date_payment', '');
        const inboundOutbound = useRecordField('inbound_outbound', 0);
        let title = (inboundOutbound == 1 ? T.translate('Inbound') : T.translate('Outbound'));

        switch (type) {
          case 1: case '1': title += ' ' + T.translate('Proforma Invoice'); break;
          case 2: case '2': title += ' ' + T.translate('Advance Invoice'); break;
          case 3: case '3': title += ' ' + T.translate('Invoice'); break;
          case 4: case '4': title += ' ' + T.translate('Credit Note'); break;
          case 5: case '5': title += ' ' + T.translate('Debit Note'); break;
        }

        return <div>
          <h2>{title} {number}</h2>
          <small>
            {number == '' ? <div className='badge badge-warning'>{T.translate('Draft')}</div> : null}
            {dateSent ? <div className='badge badge-success'>{T.translate('Sent')}</div> : <div className='badge badge-error'>{T.translate('Not sent')}</div>}
            {datePayment ? <div className='badge badge-success'>{T.translate('Paid')}</div> : <div className='badge badge-error'>{T.translate('Not paid')}</div>}
          </small>
        </div>;
      }
    }
    renderTopInputs={(form: FormMeta) => {
      return (form.id > 0 ? <div className='modal-top-inputs'>
        <Input field='inbound_outbound' renderOnlyInputField customInputProps={{ uiStyle: 'buttons' }} />
        <Input field='type' renderOnlyInputField customInputProps={{ cssClass: 'w-auto', uiStyle: 'buttons' }} />
      </div> : null);
    }}
    {...props}
  ></Form>;
}

export default FormInvoice;
