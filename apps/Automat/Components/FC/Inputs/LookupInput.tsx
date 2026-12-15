import React from 'react';
import HubletoLookupInput from '@hubleto/react-ui/components/fc/Inputs/Lookup';

/**
 * Standard Hubleto lookup input (Inputs/Lookup of react-ui) for a record of the model, e.g. a customer for id_customer.
 * Used for lookup fields in conditions and for arguments of type 'lookup'. Empty value = no record.
 * Records are loaded from `automats/api/get-lookup-options`, because automat arguments store plain record IDs
 * and the standard lookup endpoint (api/record/lookup) returns encrypted IDs. The selected record is always
 * included in the records, so that its label can be shown.
 */
const LookupInput = (props: { uid: string, model: string, value: string, title?: string, readonly: boolean, onChange: (value: string) => void }) => {
  const value = props.value ? String(props.value) : '';
  return <HubletoLookupInput
    uid={props.uid}
    model={props.model}
    endpoint={'automats/api/get-lookup-options?selected=' + encodeURIComponent(value)}
    value={value ? Number(value) : null}
    readonly={props.readonly}
    description={props.title ? { title: props.title } : undefined}
    onChange={(input: any, newValue: any) => props.onChange(newValue ? String(newValue) : '')}
  />;
}

export default LookupInput;
