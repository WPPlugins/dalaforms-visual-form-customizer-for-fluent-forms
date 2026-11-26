=== DalaForms – Visual Form Customizer for Fluent Forms ===
Contributors: davelabs
Tags: fluent forms, form styling, form design, visual customizer, form presets
Requires at least: 6.5
Requires PHP: 7.4
Requires Plugins: fluentform
Tested up to: 7.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customize Fluent Forms visually, save private design drafts, and publish styles when ready. Works with Gutenberg, Elementor, and shortcodes.

== Description ==

**Design your Fluent Forms visually. Save your work privately. Publish your design only when you're ready.**

DalaForms gives you a dedicated workspace to style existing Fluent Forms without writing CSS or rebuilding your forms.

Choose a ready-made preset or customize colors, fields, typography, buttons, and spacing. Preview changes on the real form, save your progress as a private draft, and decide when your design goes live.

Unlike styling a form separately inside individual page layouts, DalaForms manages the appearance of the selected form in one place. Your published design can follow that form wherever it is displayed through a Fluent Forms shortcode, Gutenberg block, or the native Fluent Forms widget in Elementor.

### Design Forms Without Writing CSS

Customize the appearance of your existing forms using a visual editor:

* **Form container:** Background color, borders, corner radius, and padding.
* **Input fields:** Field backgrounds, text and placeholder colors, borders, radius, and height.
* **Typography:** Label colors, font sizes, font weight, and required-field markers.
* **Buttons:** Background and text colors, hover appearance, corners, padding, and alignment.
* **Spacing:** Adjust the gaps between fields, labels, and buttons.
* **Form states:** Style focus, validation errors, and success feedback.
* **Responsive buttons:** Keep long button labels within the form on narrow screens.

Changes appear in the live preview as you adjust the controls.

### Start with Five Ready-Made Presets

Apply a coordinated look in one click, then fine-tune it to match your site:

* **Modern:** A clean design with blue accents.
* **Minimal:** Simple, understated styling.
* **Soft:** Gentle colors and rounded corners.
* **Corporate:** A structured, professional look.
* **Nature:** Fresh green accents and softer surfaces.

You can also start from the original Fluent Forms appearance instead of applying a preset.

### Preview the Real Form Before Publishing

The customizer displays your selected Fluent Forms form in an isolated preview, without the surrounding page header, footer, or widgets.

* See design changes as you make them.
* Switch between desktop and mobile preview widths.
* Compare **Original**, **Your Design**, and **Live Design** when a design is published.
* Preview safely without submitting form entries.

### Save Drafts and Control What Goes Live

**Saving a design does not automatically change your website.**

* **Save Draft:** Keep your design changes private while you continue working.
* **Activate Design:** Apply a saved design to the public form when it is ready.
* **Publish Update:** Publish later changes to an already active design.
* **Deactivate Design:** Restore the original appearance without losing your saved work.

This workflow helps you improve forms that are already in use without publishing unfinished styling changes.

### Manage Your Designs from One Dashboard

The **Custom Designs** dashboard shows forms with saved customizations and lets you:

* See which designs are active or inactive.
* Open a design for further editing.
* Activate or deactivate the published styling.
* Delete a custom design after confirmation, without deleting the Fluent Forms form or its entries.
* Jump to **All Forms** to customize another existing form.

### Works Across Common WordPress Editors

A published design is associated with the Fluent Forms form itself, rather than a single page. It supports forms displayed through:

* Fluent Forms shortcodes.
* Gutenberg Fluent Forms blocks.
* The native Fluent Forms widget for Elementor.

The plugin changes the form's presentation only. Fluent Forms continues to handle form fields, validation, entries, notifications, and integrations.

### Who Is It For?

* **Fluent Forms Free users** who want a standalone visual styling workspace.
* **Site builders** who use the same form across multiple pages or editors.
* **Agencies and freelancers** who want to prepare design changes before publishing them.
* **Site owners** who prefer to manage and switch form styles from one dashboard.

### Independent Third-Party Add-on

DalaForms requires the Fluent Forms plugin. It is an independent third-party extension and is not affiliated with, endorsed by, or officially supported by the Fluent Forms team.

== Installation ==

1. Install and activate **Fluent Forms**.
2. Install and activate **DalaForms**.
3. Open **DalaForms** in your WordPress admin area.
4. Select **All Forms**, then choose an existing form and click **Customize**.
5. Select a preset or adjust the appearance manually using the live preview.
6. Click **Save Draft** to store your work without changing the public form.
7. Switch on **Activate Design** when you want the saved style to appear on your website.
8. For later edits to an active design, save your new draft and click **Publish Update**.

== Screenshots ==

1. **Custom Designs dashboard:** View saved designs, check which styles are active, switch a design on or off, and edit or delete its customization without altering the original Fluent Forms form.
2. **All Forms:** Browse existing Fluent Forms, see each form's design status, and open the independent visual customizer with one click.
3. **Visual customizer and presets:** Choose from five ready-made designs, compare the original form with your draft, preview desktop or mobile layouts, and decide when to activate or publish your design.
4. **Button styling and live preview:** Adjust submit button colors, dimensions, border radius, typography, and shadow while viewing the appearance of the form in real time.

== Frequently Asked Questions ==

= Does this plugin replace Fluent Forms? =

No. Fluent Forms is required to create and process the forms. DalaForms changes their appearance only.

= Does it work with the free version of Fluent Forms? =

Yes. You can use DalaForms with Fluent Forms Free. Fluent Forms Pro is not required for the styling features provided by this plugin.

= Do I need Elementor or another page builder? =

No. The customizer has its own interface in WordPress. It supports forms displayed using Fluent Forms shortcodes, Gutenberg blocks, or the native Fluent Forms Elementor widget.

= Will visitors see my changes as soon as I save? =

No. **Save Draft** stores your changes privately. Turn on **Activate Design** to make an inactive design live, or use **Publish Update** to apply new changes to a design that is already active.

= Can I compare my design with the original form? =

Yes. The preview includes **Original** and **Your Design** views. When a published design exists, you can also compare it with **Live Design**.

= Can I turn off a custom design without losing it? =

Yes. Switch off **Activate Design** to return the public form to its original appearance. Your saved design remains available for later editing or reactivation.

= What happens if I delete a custom design? =

Only the design settings managed by this plugin are removed. The underlying Fluent Forms form and its existing entries are not deleted.

= Does the preview create real form submissions? =

No. Submissions are disabled in the isolated customizer preview.

= Does it change my form fields, notifications, or integrations? =

No. The plugin customizes the visual appearance of the form. The original Fluent Forms configuration remains under Fluent Forms' control.

= Does the plugin clear the page cache when I publish changes? =

If LiteSpeed Cache is active, pages previously tagged with the form are invalidated after a successful Publish Update with design changes. Save Draft does not trigger a cache purge. Activating or deactivating a design triggers a targeted purge only when its state changes. Pages cached before form tagging was available, other caching plugins, and external CDNs may require a manual refresh.

== Privacy ==

DalaForms stores design settings in your WordPress installation. It does not manage or process form submissions; Fluent Forms remains responsible for handling form entries and their associated data.

== Changelog ==

= 1.0.0 =
* Initial release of the independent visual form customizer for Fluent Forms.
