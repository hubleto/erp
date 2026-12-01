import React from "react";
import moment from 'moment';
import Translator from "@hubleto/react-ui/core/Translator";
import Modal from "@hubleto/react-ui/components/fc/Modal";
import ModalHeader from "@hubleto/react-ui/components/fc/ModalComponents/Header";

interface ActivityPreviewProps {
  // An event of the calendar, as it comes to its eventClick.
  event: any,
  calendarTitle?: string,
  onClose: () => void,
}

const T = new Translator('Hubleto/App/Community/Calendar/Loader', 'Components/ActivityPreview');

// An activity of another user can only be viewed, so it is shown here instead of in its form.
const ActivityPreview = (props: ActivityPreviewProps) => {
  const event = props.event;

  return <Modal
    uid='event_preview_modal'
    isOpen={true}
    type='right'
    showHeader={true}
    title={<h2>{event.title}</h2>}
    onClose={props.onClose}
  >
    <ModalHeader></ModalHeader>
    <table className="table-default dense"><tbody>
      {props.calendarTitle ? <tr>
        <td>{T.translate("Calendar")}</td>
        <td>{props.calendarTitle}</td>
      </tr> : null}
      <tr>
        <td>{T.translate("Start")}</td>
        <td>{moment(event.start).format(event.allDay ? 'YYYY-MM-DD' : 'YYYY-MM-DD HH:mm')}</td>
      </tr>
      {/* The calendar moves the end of all-day events by one day, so only timed events show it. */}
      {event.end && !event.allDay ? <tr>
        <td>{T.translate("End")}</td>
        <td>{moment(event.end).format('YYYY-MM-DD HH:mm')}</td>
      </tr> : null}
      {event.extendedProps.owner ? <tr>
        <td>{T.translate("Owner")}</td>
        <td>{event.extendedProps.owner}</td>
      </tr> : null}
      {event.extendedProps.details ? <tr>
        <td>{T.translate("Details")}</td>
        <td>{event.extendedProps.details}</td>
      </tr> : null}
    </tbody></table>
  </Modal>;
}

export default ActivityPreview;
