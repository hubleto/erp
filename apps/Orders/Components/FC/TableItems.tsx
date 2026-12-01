import React from 'react'
import Translator from '@hubleto/react-ui/core/Translator';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';
import FormItem from './FormItem';
import moment from "moment";
import request from '@hubleto/react-ui/core/Request';

interface TableItemsProps extends TableProps {
  idOrder?: number,
}

const componentName = 'TableItems'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Orders';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

const TableItems = (props: TableItemsProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Item'}
    endpointParams={{idOrder: props.idOrder}}
    baseUrlSlug='orders/items'
    formModalProps={{type: 'right wide'}}
    formDefaultValues={{id_order: props.idOrder}}
    view={props.idOrder > 0 ? 'cards' : 'table'}
    getCellClassName={(table: TableMeta, columnName: string, column: any, rowData: any): string => {
      const cellClassName = table.getDefaultCellClassName(columnName, column, rowData);
      if (columnName == 'date_due') {
        const now = moment();
        const daysDue = moment(now).diff(moment(rowData['date_due']), 'days');
        if (!rowData['INVOICE_ITEM']) {
          if (daysDue >= 0) return cellClassName + ' bg-red-200 text-red-800';
          else if (daysDue > -7) return cellClassName + ' text-yellow-800';
          else return cellClassName;
        } else {
          return cellClassName;
        }
      } else {
        return cellClassName;
      }
    }}
    renderCell={(table: TableMeta, columnName: string, column: any, data: any, options: any) => {
      if (columnName == "id_invoice_item") {
        if (data['INVOICE_ITEM']) {
          return table.renderDefaultCell(columnName, column, data, options);
        } else if (data['is_chargeable']) {
          return <button
            className='btn btn-yellow btn-small'
            onClick={(e) => {
              e.stopPropagation();
              globalThis.hubleto.showDialogConfirm(
                <>
                  <div>{data.ORDER?.identifier} ({data.ORDER?.title})</div>
                  <div className='font-bold'>{data.title}</div>
                  <div className='font-bold'>{data.unit_price} € x {data.amount} {T.translate('pcs')}</div>
                  <div className='mt-4'>{T.translate('Is this item ready to be invoiced? Press OK to confirm.')}</div>
                </>,
                {
                  headerClassName: 'dialog-warning-header',
                  contentClassName: 'dialog-warning-content',
                  footerClassName: 'dialog-warning-footer',
                  header: T.translate('Prepare for invoice'),
                  yesText: T.translate('Yes, prepare for invoice'),
                  yesButtonClass: 'btn-warning',
                  onYes: () => {
                    request.get('orders/api/prepare-item-for-invoice',
                      {
                        idOrder: data['id_order'],
                        idItem: data['id'],
                      },
                      (data: any) => {
                        table.reload();
                      }
                    );
                  },
                  noText: T.translate('Cancel'),
                  noButtonClass: 'btn-transparent',
                  onNo: () => {
                  },
                  onHide: () => {
                  },
                }
              );
            }}
          >
            <span className='icon'><i className='fas fa-euro-sign'></i></span>
            <span className='text'>{T.translate('Prepare for invoice')}</span>
          </button>;
        }
      } else {
        return table.renderDefaultCell(columnName, column, data, options);
      }
    }}
    renderCard={(table: TableMeta, record: any, cardIndex: number): React.JSX.Element => {
      const id = record.id ?? 0;
      const idOrder = record.id_order ?? 0;
      const title = record.title ?? '';
      const unitPrice = record.unit_price ?? 0;
      const amount = record.amount ?? 0;
      const discount = record.discount ?? 0;
      const vat = record.vat ?? 0;
      const dateDue = record.date_due ?? '';
      const dateDelivery = record.date_delivery ?? '';
      const chargedPeriodStart = record.charged_period_start ?? '';
      const chargedPeriodEnd = record.charged_period_end ?? '';
      const isChargeable = record.is_chargeable ?? false;
      const idInvoiceItem = record.id_invoice_item ?? 0;

      let footer: Array<any> = [];

      if (isChargeable && !idInvoiceItem) footer.push(<button
        className='btn btn-yellow btn-small'
        onClick={(e) => {
          e.stopPropagation();
          globalThis.hubleto.showDialogConfirm(
            <>
              <div className='font-bold'>{title}</div>
              <div className='font-bold'>{unitPrice} € x {amount} {T.translate('pcs')}</div>
              <div className='mt-4'>{T.translate('Is this item ready to be invoiced? Press OK to confirm.')}</div>
            </>,
            {
              headerClassName: 'dialog-warning-header',
              contentClassName: 'dialog-warning-content',
              footerClassName: 'dialog-warning-footer',
              header: T.translate('Prepare for invoice'),
              yesText: T.translate('Yes, prepare for invoice'),
              yesButtonClass: 'btn-warning',
              onYes: () => {
                request.get('orders/api/prepare-item-for-invoice',
                  {
                    idOrder: idOrder,
                    idItem: id,
                  },
                  (data: any) => {
                    table.reload();
                  }
                );
              },
              noText: T.translate('Cancel'),
              noButtonClass: 'btn-transparent',
              onNo: () => {
              },
              onHide: () => {
              },
            }
          );
        }}
      >
        <span className='icon'><i className='fas fa-euro-sign'></i></span>
        <span className='text'>{T.translate('Prepare for invoice')}</span>
      </button>);

      return <div className='p-2 md:w-1/2'>
        <div className='card w-full'>
          <div className='card-body'>
            <button
              key={cardIndex}
              className='btn btn-transparent items-start w-full flex-dyn justify-between p-4'
              onClick={() => { table.openForm(record.id); }}
            >
              <div>
                <div className='font-bold flex-dyn'>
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
                <div>
                  Due by: {globalThis.hubleto.dateFormat(dateDue)}
                </div>
                <div>
                  Charged period: {globalThis.hubleto.dateFormat(chargedPeriodStart)} - {globalThis.hubleto.dateFormat(chargedPeriodEnd)}
                </div>
              </div>
              <div className='text-right'>
                {discount == 0 ? null :
                  <div className='text-nowrap line-through text-gray-500'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 + vat / 100), 4)}</div>
                }
                <div className='text-nowrap font-bold text-2xl'>{globalThis.hubleto.currencyFormat(unitPrice * amount * (1 + vat / 100) * (1 - discount / 100), 4)}</div>
                {T.translate('incl. VAT')}
              </div>
            </button>
          </div>
          {footer.length > 0 ? <div className='card-footer'>{footer}</div> : null}
        </div>
      </div>;
    }}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormItem {...table.getDefaultFormProps()}/>;
    }}
    {...props}
  ></Table>
}

export default TableItems;
