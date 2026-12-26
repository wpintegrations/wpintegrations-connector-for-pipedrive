=== WPIntegrations Form Connector for Pipedrive ===
Contributors: wpintegrations
Tags: pipedrive, crm, contact form 7, wpforms, leads
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send Contact Form 7, Elementor Pro, WPForms, Fluent Forms, Gravity Forms, Forminator, Ninja Forms and Formidable submissions to Pipedrive.

== Description ==

**WPIntegrations Form Connector for Pipedrive** sends form submissions, from whichever form plugin your site uses, to Pipedrive as people, linked to their organization. For each integration you choose whether it also creates a lead in your Leads Inbox, and you can map the message to a note.

= Supported form plugins =

* Contact Form 7
* Elementor Pro Forms
* WPForms (Lite and paid editions)
* Fluent Forms
* Gravity Forms
* Forminator
* Ninja Forms
* Formidable Forms

One plugin covers them all: each integration picks a form plugin, then a form, then the Pipedrive fields it fills.

= Why this plugin =

* **No duplicate people** — the person is looked up by email first. By default, a known person's name is replaced by the submitted name, and a phone or organization is added only when they have none yet. Turn updating off to leave known people as they are.
* **Organizations, matched by name** — map a company field, and a person without an organization is linked to the Pipedrive organization with exactly that name, created when it does not exist yet.
* **Optional leads** — with "Create a lead" on (the default), each submission sent to Pipedrive also adds a lead to the Leads Inbox, linked to the person and organization, titled from a form field or from the person's name and the integration's name.
* **The message as a note** — map your message field, and it is added as a note on the lead (or on the person, when no lead is created).
* **Name parts** — a full name field, or first and last name fields separately, as your form has them.
* **Consent checkbox** — map your form's consent box, and only people who tick it are sent.
* **Doesn't hold up your form** — on hosts running PHP-FPM or LiteSpeed (most of them), delivery happens after the visitor already has their confirmation, so a slow API doesn't slow your form down.
* **Full delivery log** — see every request, response and failure. Nothing is silent.
* **Secure by design** — your API token is stored encrypted, every admin endpoint requires administrator capability, and nothing is sent anywhere except Pipedrive's API.

= What this free version includes =

* Unlimited integrations, across all eight form plugins
* Persons with name, email and phone, found by email or created, with an option to update people who already exist
* Organizations found by name or created, and linked to the person
* An optional lead for each submission, linked to the person and organization
* A note from any form field
* A consent checkbox that decides whether anything is sent
* A delivery log with the full request and response for every send

= Pro version =

A separate Pro plugin, sold on [wpintegrations.net](https://wpintegrations.net/plugins/connect-wordpress-forms-to-pipedrive/), adds:

* Deals in the pipeline and stage you choose, with a value and currency
* Your Pipedrive custom fields on persons, organizations, leads and deals
* The owner, lead labels and lead value set from the form
* Smart values resolved at submission time — page URL, submission time, the logged-in user's name and email, site title and URL — and fixed values
* Conditions — send only when the answers match
* A delivery queue that retries failed sends automatically, and Resend for failed deliveries in the log

= Source code and third-party libraries =

The complete, human-readable source of this plugin is public at [github.com/wpintegrations/wpintegrations-connector-for-pipedrive](https://github.com/wpintegrations/wpintegrations-connector-for-pipedrive).

The admin screens are a React app. The compiled bundle in `build/assets/` is generated with Vite from the source in `resources/js/`, which ships with the plugin together with `package.json` and `vite.config.mjs`. To rebuild it, install Node.js 18 or later and pnpm, then run `pnpm install` and `pnpm run build` in the plugin folder.

The bundle includes these open-source libraries:

* React and React DOM 18.3.1 (MIT) — [github.com/facebook/react](https://github.com/facebook/react)
* Ant Design 5.29.3 (MIT) — [github.com/ant-design/ant-design](https://github.com/ant-design/ant-design)
* Ant Design Icons 5.6.1 (MIT) — [github.com/ant-design/ant-design-icons](https://github.com/ant-design/ant-design-icons)

This plugin is built by WPIntegrations and is not affiliated with, endorsed by, or sponsored by Pipedrive, Contact Form 7, Elementor, WPForms, Fluent Forms, Gravity Forms, Forminator, Ninja Forms or Formidable Forms. All names are the trademarks of their respective owners, used here only to describe what the plugin connects.

= Requirements =

* At least one of the supported form plugins (Elementor forms need Elementor Pro)
* A Pipedrive account and your personal API token (Personal preferences → API in Pipedrive)

== External services ==

This plugin connects to the **Pipedrive API** (operated by Pipedrive OÜ, https://www.pipedrive.com/). Nothing is sent until you save an API token, and form data is sent only when a form that has an integration is submitted.

* **What is sent:** the email and the form fields you explicitly map — name, phone, organization name, lead title and note. The email is first used to look the person up, and the organization name to look the organization up, so neither is created twice. Nothing is sent when a mapped consent box is left empty.
* **What is read:** whether a person with the submitted email, or an organization with the submitted name, already exists; and, for Test connection, your own Pipedrive user and company name.
* **Where:** `https://api.pipedrive.com/api/v2/persons`, `https://api.pipedrive.com/api/v2/persons/search`, `https://api.pipedrive.com/api/v2/organizations`, `https://api.pipedrive.com/api/v2/organizations/search`, `https://api.pipedrive.com/v1/leads`, `https://api.pipedrive.com/v1/notes` and `https://api.pipedrive.com/v1/users/me`, authenticated with your own API token.

No data is sent to WPIntegrations or any other third party. Pipedrive terms of service: https://www.pipedrive.com/en/terms-of-service — privacy notice: https://www.pipedrive.com/en/privacy

== Installation ==

Step by step, with the test at the end: [getting started guide](https://wpintegrations.net/docs/wordpress-forms-pipedrive-getting-started/).

1. Install and activate the plugin.
2. In Pipedrive, open **Personal preferences → API** (from your account menu at the top right) and copy your personal API token. Paste it on the plugin's **Settings** tab, save, and use **Test connection**.
3. Open the **Integrations** tab and create an integration: pick the form plugin and the form, map the fields, choose whether to create a lead, and save.

== Frequently Asked Questions ==

= Which fields do I have to map? =

**Email** — Pipedrive's person is found by it. Every other field is optional. Pipedrive needs a name for every person: a new person submitted without a name gets the part of the email before the @. A submission with an empty or invalid email is not sent, and the log says why.

= What happens when the same person submits twice? =

The person is found by email, so no duplicate is created. With "Update people who already exist in Pipedrive" on (the default), their name is replaced by the submitted name (and kept when the form sends none), and a phone or organization is added only when they have none yet. With it off, the person is left as they are. Either way, a new lead is added when "Create a lead" is on, and a new note when a note field is mapped.

= How are organizations matched? =

By exact name. When an organization with the submitted name exists, the person and lead are linked to it; otherwise it is created. A known person who already belongs to an organization keeps it, and their lead is linked to that one.

= Is a lead always created? =

No. "Create a lead" is an option on each integration, on by default. With it off, only the person and their organization are saved, and a mapped note is added to the person.

= What is the lead called? =

The value of the field you map to "Lead title". Without one, the title is the person's name followed by the integration's name, for example "Ana Souza — Contact page".

= How do I only send people who ticked the consent box? =

Map your consent checkbox to "Consent — only send when this is ticked". A submission where it is left empty is not sent, and the log says why.

= Where do I find my Pipedrive API token? =

In Pipedrive, open the account menu at the top right, then **Personal preferences → API**. The token acts as you, so the people, organizations and leads it creates are owned by you.

= Does it work with the free version of Elementor? =

The Forms widget is an Elementor Pro feature, so Elementor Pro is required for Elementor forms. The other form plugins work in their free editions, except Gravity Forms, which is paid only.

= What happens if Pipedrive is temporarily unavailable? =

The submission is not delivered, and the failure is recorded in the Logs tab with the full response.

= Where is the source code of the admin screens? =

In `resources/js/` inside the plugin, and publicly at [github.com/wpintegrations/wpintegrations-connector-for-pipedrive](https://github.com/wpintegrations/wpintegrations-connector-for-pipedrive). The compiled files in `build/` are generated from it with Vite: run `pnpm install` and then `pnpm run build` in the plugin folder. See "Source code and third-party libraries" above for the bundled libraries.

= Where do I see errors? =

The **Logs** tab shows every delivery with every request and response.

== Screenshots ==

1. Start a new integration and pick the form plugin: Contact Form 7, Elementor Pro, WPForms, Fluent Forms, Gravity Forms, Forminator, Ninja Forms or Formidable Forms.
2. Choose the form whose submissions go to Pipedrive.
3. Map the form's fields to the person, organization, lead title and note, and choose whether to create a lead and update people who already exist.
4. Every integration in one list, switched on or off with a click.
5. The delivery log shows what reached Pipedrive.
6. Settings: your Pipedrive API token, stored encrypted, and how long logs are kept.

== Changelog ==

= 1.0.1 =
* New: after several deliveries in a row have worked, the plugin's own screen asks once for a review. Close it and it does not come back.
* Tweak: links go to the plugin's own page and getting started guide.

= 1.0.0 =
* Initial release: Contact Form 7, Elementor Pro, WPForms, Fluent Forms, Gravity Forms, Forminator, Ninja Forms and Formidable Forms submissions to Pipedrive persons, organizations, leads and notes, with a consent checkbox, a delivery log and encrypted API token storage.
