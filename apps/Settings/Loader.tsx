import App from '@hubleto/react-ui/core/App'

import TableUsers from "./Components/FC/TableUsers"
import TableUserRoles from "./Components/FC/TableUserRoles"
import TableCurrencyRates from "./Components/FC/TableCurrencyRates"
import TableVatRates from "./Components/FC/TableVatRates"
import TableCountries from "./Components/FC/TableCountries"

import FormUser from "./Components/FC/FormUser"
import FormAboutMe from "./Components/FC/FormAboutMe"
import FormTeam from "./Components/FC/FormTeam"
import TableTeams from "./Components/FC/TableTeams"
import AccessToApps from "./Components/FC/AccessToApps"

class SettingsApp extends App {
  init() {
    super.init();

    // register react components
    globalThis.hubleto.registerReactComponent('SettingsFormUser', FormUser);
    globalThis.hubleto.registerReactComponent('SettingsFormAboutMe', FormAboutMe);
    globalThis.hubleto.registerReactComponent('SettingsTableUsers', TableUsers);
    globalThis.hubleto.registerReactComponent('SettingsTableUserRoles', TableUserRoles);
    globalThis.hubleto.registerReactComponent('SettingsFormTeam', FormTeam);
    globalThis.hubleto.registerReactComponent('SettingsTableTeams', TableTeams);
    globalThis.hubleto.registerReactComponent('SettingsTableCurrencyRates', TableCurrencyRates);
    globalThis.hubleto.registerReactComponent('SettingsTableVatRates', TableVatRates);
    globalThis.hubleto.registerReactComponent('SettingsTableCountries', TableCountries);
    globalThis.hubleto.registerReactComponent('SettingsAccessToApps', AccessToApps);
  }
}

// register app
globalThis.hubleto.registerApp('Hubleto/App/Community/Settings', new SettingsApp());
