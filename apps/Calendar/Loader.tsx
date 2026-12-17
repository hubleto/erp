import App from '@hubleto/react-ui/core/App'
import CalendarMain from "./Components/FC/CalendarMain";
import CalendarFormActivity from "./Components/FC/CalendarFormActivity";
import CalendarShareTable from "./Components/FC/CalendarShareTable";
import FormSharedCalendar from "./Components/FC/FormSharedCalendar";

class CalendarApp extends App {
  init() {
    super.init();

    // register react components
    globalThis.hubleto.registerReactComponent('CalendarShareTable', CalendarShareTable);
    globalThis.hubleto.registerReactComponent('CalendarMain', CalendarMain);
    globalThis.hubleto.registerReactComponent('CalendarFormActivity', CalendarFormActivity);
    globalThis.hubleto.registerReactComponent('SharedCalendarForm', FormSharedCalendar);
  }
}

// register app
globalThis.hubleto.registerApp('Hubleto/App/Community/Calendar', new CalendarApp());

