# Changelog

## Unreleased

- Added: The Platform custom tag library: typed attributes (text, textarea, number, url, color, node, image,
  select, boolean, date), nesting rules, aliases with attribute aliases, curated default set, per-scope enabling.
- Added: Generated rich text configuration: custom_tags for every tag and alias, the offered list per scope and the
  CKEditor 5 custom_tags_group (AlloyEditor toolbars on 2.x and 3.x).
- Added: A rich text input validator for typed values (min, max, pattern, URL schemes, options, dates, location ids)
  and nesting, with the tag name and line in every message; tags outside the library are left alone.
- Added: Tags callout, collapsible_section (alias Ausklappbarer_Textabschnitt) and video_player (consent facade,
  nothing loaded from the provider until the reader chooses to), English and German labels.
- Added: exponential:custom-tags:list, :draft and :parity, and bin/exponential-custom-tags for library maintainers.
- Added: The 1,003 tags of the Exponential kernel library (layout, media, commerce, data) with English and German
  labels; parity with the kernel library is complete.
- Added: Consent facades for every third-party kind of the kernel library (embed with its provider table, frame,
  map, route, street view, weather) and the consent_frame_hosts setting.
- Added: exponential:custom-tags:sync takes over the translated labels and the consent providers from a kernel
  checkout with one command.
- Added: contains text (text only) and option_labels in the library yaml; the Twig helpers
  exp_custom_tag_consent, exp_custom_tag_attribute_label, exp_custom_tag_choice_label and exp_custom_tag_url.
- Updated: The draft generator writes templates with translated labels, safe addresses, select values as classes
  and the consent facade, maps kernel locales to bundle locales and leaves out scripts the bundle does not ship.
