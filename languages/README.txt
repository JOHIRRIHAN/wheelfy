Wheelfy Theme - Language Files
==============================

This folder contains translations for the Wheelfy theme (text domain: wheelfy).

Current files:
- wheelfy-hu_HU.po  Hungarian (partial; add more entries and compile to .mo)

To complete Hungarian localization:
1. Generate the full template: wp i18n make-pot /path/to/wheelfy languages/wheelfy.pot
   (Requires WP-CLI: https://wp-cli.org/)
2. Update wheelfy-hu_HU.po with all msgid from the .pot and add Hungarian msgstr.
3. Compile .po to .mo: msgfmt -o wheelfy-hu_HU.mo wheelfy-hu_HU.po
   (Or use Poedit: https://poedit.net/)

WordPress will load languages/wheelfy-hu_HU.mo when the site language is set to Magyar (hu_HU) in Settings > General.
