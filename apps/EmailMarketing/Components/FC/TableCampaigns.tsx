import React, { Component } from 'react'
import FormCampaign from './FormCampaign';
import Table from '@hubleto/react-ui/components/fc/Table';
import { type TableMeta, type TableProps } from '@hubleto/react-ui/components/fc/TableInterfaces';

const componentName = 'TableCampaigns';
const parentApp = 'Hubleto/App/Community/EmailMarketing';

const TableCampaigns = (props: TableProps) => {
  return <Table
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Campaign'}
    baseUrlSlug='email-marketing/campaigns'
    formModalProps={{type: 'right wide'}}
    view='cards'
    getRowClassName={(table: TableMeta, rowData: any): string => {
      return rowData.is_closed ? 'bg-slate-300' : table.getDefaultRowClassName(rowData);
    }}
    renderCell={(table: TableMeta, columnName: string, column: any, data: any, options: any) => {
      if (columnName == "virt_tags") {
        return data.TAGS.map((tag, key) => {
          return <div key={key} className="text-nowrap mr-2">
            <i style={{color: tag.TAG?.color}} className="fas fa-tag mr-2"></i>
            {tag.TAG?.name}
          </div>;
        });
      } else return table.renderDefaultCell(columnName, column, data, options);
    }}
    renderForm={(table: TableMeta): React.JSX.Element => {
      return <FormCampaign {...table.getDefaultFormProps()}/>;
    }}
    renderCard={(table: TableMeta, record: any, cardIndex: number): React.JSX.Element => {
      const title = record.title ?? '';
      const targetAudience = record.target_audience ?? '';
      const goal = record.goal ?? '';
      const SCHEDULES = record.SCHEDULES ?? [];
      const TAGS = record.TAGS ?? [];
      const isClosed = record.is_closed ?? false;
      const type = record.type ?? 1;

      return <div className='md:w-1/2 p-2'><button
        key={cardIndex}
        className={'btn btn-transparent items-start w-full justify-between flex-dyn p-4 ' + (isClosed ? 'bg-gray-100 striped-45' : '')}
        onClick={() => { table.openForm(record.id); }}
      >
        <span className='text flex-col gap-2 items-start w-full'>
          <div className='flex gap-2 justify-between w-full'>
            <div className='font-bold'>{title}</div>
            <div className='flex gap-2'>{TAGS ? TAGS.map((tag, key) => {
              return <div key={key} className="text-nowrap mr-2 text-sm">
                <i style={{color: tag.TAG?.color}} className="fas fa-tag mr-2"></i>
                {tag.TAG?.name}
              </div>;
            }) : null}</div>
          </div>
          <div className='text-xs'>
            <div>{type == 1 ?
              <span className='bg-lime-50 text-slate-700'>Nurturing</span>
              : <span className='bg-yellow-50 text-slate-700'>Newsletter</span>
            }</div>
            <div>{targetAudience}</div>
            <div>{goal}</div>
          </div>
          <div>
            {SCHEDULES ? SCHEDULES.map((schedule, key) => {
              const E = schedule.EMAIL;
              return <div
                key={key}
                className={'text-xs flex gap-2 items-center ' + (E?.is_closed ? 'line-through' : '')}
              >
                <i className='fas fa-envelope'></i>
                {E?.mail_subject}
              </div>;
            }) : null}
          </div>
        </span>
      </button></div>;
    }}
    {...props}
  ></Table>
}

export default TableCampaigns;
