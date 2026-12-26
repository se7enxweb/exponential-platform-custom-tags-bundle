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
