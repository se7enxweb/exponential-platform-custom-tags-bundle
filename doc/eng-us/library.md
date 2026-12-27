# The library: tags, attributes, templates and your own tags

## A tag definition

The library lives in `src/Resources/config/library/<family>.yaml`. Your own tags go in the same format into any
file or directory named in `library_paths`.

```yaml
tags:
    callout:
        label: Callout
        description: 'A highlighted note that draws attention to a tip, a warning or other information.'
        family: layout
        since: 6.0.15
        in_default_set: true
        contains: block
        attributes:
            variant:
                type: select
                default: info
                options: [info, tip, warning, danger, success]
                label: Kind
            title:
                type: text
                max: 120
                label: Heading
```

| Key | Meaning |
| --- | --- |
| `label`, `description` | English texts; translations come from `custom_tags.<locale>.xliff`. |
| `family` | layout, text, media, data, commerce, marketing or your own; also picks the toolbar icon. |
| `since` | The library release the tag arrived in (the same number as in the kernel library). |
| `inline` | `true` for a tag inside a paragraph. |
| `in_default_set` | Offered by `tag_set: default`. |
| `aliases` | Other names stored content may use; exact and case-sensitive. |
| `attribute_aliases` | Old attribute names, mapped to the attribute (`Name: title`). |
| `contains` | `any`, `block`, `inline`, `text` (text only, no tags) or `none`: what may be inside. |
| `allowed_children` | Only these tags may be inside. |
| `interactive`, `javascript` | The tag needs a script from `Resources/public/js` (loaded once per page). |
| `consent`, `schema_type` | Consent facade kind (`video`, `embed`, `frame`, `map`, `route`, `street_view`, `weather`) and schema.org type, for third-party tags. |
| `template` | Another template than `@ibexadesign/custom_tags/<id>.html.twig`. |

`align` and `class` are reserved attribute names.

### Attribute types

| Type | Stored on Platform as | Checked |
| --- | --- | --- |
| `text`, `textarea` | string | `min`/`max` characters, `pattern` |
| `number` | number | `min`, `max`, `pattern` |
| `url` | link | allowed `schemes` (default https, http, mailto, tel; case-insensitive), no protocol-relative addresses, no control characters; `ezlocation://` and `ezcontent://` internal links |
| `color` | choice | one of `color_tokens` (or `options`) |
| `select` | choice | one of `options` |
| `boolean` | boolean | true or false |
| `node`, `image` | number | a location id |
| `date` | string | `YYYY-MM-DD` (time optional) |

Every attribute can be `required` and have a `default` and a `label`; a select or color can name the English label
of a value in `option_labels` (`info: Information`; without it the value in words). Platform's own rich text only checks that a
required value is not empty; the bundle's validator checks the rest and names the tag and the line in its message.

## Templates

Each tag renders with `themes/standard/custom_tags/<id>.html.twig`. A design overrides it at
`templates/themes/<theme>/custom_tags/<id>.html.twig`. A template receives `name` (the stored name), `params` (the
values) and `content` (the rendered inner content) and uses these helpers:

| Helper | What it gives |
| --- | --- |
| `exp_custom_tag_params(name, params)` | The values by attribute name, attribute aliases resolved, defaults filled in. |
| `exp_custom_tag_assets(id)` | The shared style sheet and the tag's scripts, once per page. |
| `exp_custom_tag_label(id)` | The tag's label in the current language. |
| `exp_custom_tag_id(id)` | A page-unique element id (for `aria-labelledby`). |
| `exp_custom_tag_video(url, start)` | The consent facade of a YouTube or Vimeo address, or null. |
| `exp_custom_tag_consent(name, params)` | The consent facade of a third-party tag (`frame`, `link`, `provider_name`), or null when the content cannot be shown. |
| `exp_custom_tag_attribute_label(name, attribute)` | An attribute's label in the current language. |
| `exp_custom_tag_choice_label(name, attribute, value)` | The label of a select or color value in the current language. |
| `exp_custom_tag_url(value)` | An address safe for `href`: http, https, mailto, tel, a site path, or a location link when the router can build it; `''` for anything else (`javascript:`, `data:`, protocol-relative). |

Rules every template follows: the root element carries `class="exp-tag exp-tag-<id>" data-exp-tag="<id>"`; values
are escaped by Twig, only `content` is written raw; no inline styles (colors, radius and spacing come from the
`--exp-tag-*` tokens of `customtags.css`, in light and dark mode); third-party content loads nothing until the reader
chooses to.

### Third-party tags (consent)

A tag with `consent` renders the consent facade: a notice, a button (shown by `exp-consent-facade.js`) and a link
to the provider's page that works without JavaScript. The page loads nothing from the provider; the frame address
is only in a `data-` attribute until the reader presses the button. `exp_custom_tag_consent()` builds the frame and
the link from the tag's values (`embed`: the provider named by the `provider` attribute, from
`Resources/config/consent-providers.yaml`) and gives null unless the frame is https and on an allowed host: the
kernel library's hosts, shipped in the same file, and your own in `consent_frame_hosts`:

```yaml
exponential_platform_custom_tags:
    consent_frame_hosts: [video.example.org]   # a self-hosted PeerTube, a frame tag's intranet page ...
```

## The tags of this release

The library has the 1,003 tags of the Exponential kernel library (layout 252, media 251, commerce 250, data 250),
with the same ids, aliases, attributes, options and English, German labels; `bin/console exponential:custom-tags:list`
lists them, and the kernel's reference (`doc/eng-us/reference/custom-tags/<family>/<id>.md`) describes each one.

`callout`, `collapsible_section` and `video_player` have templates written for the Platform. The others start from
the templates the draft generator writes: the shared root markup, a heading, the values as a description list with
translated labels, select and boolean values as classes (`exp-tag-<id>--<attribute>-<value>`), the inner content,
and for the 162 third-party tags the consent facade. They follow the same rules (escaped values, safe addresses,
nothing loaded before consent) but not the kernel's look and scripts for each tag: a design that wants those
overrides the template.

## Your own tags

1. Write the definition into a file in one of your `library_paths`, for example
   `config/custom_tags/my_tags.yaml`.
2. Add the template `templates/themes/standard/custom_tags/<id>.html.twig`.
3. Add the labels to `translations/custom_tags.<locale>.xliff` (keys:
   `ibexa_richtext.custom_tags.<id>.label`, `.description`, `.attributes.<attribute>.label`,
   `.attributes.<attribute>.choices.<value>.label`; `ezrichtext.custom_tags.` on 2.x, 3.x and 4.x).
4. Clear the cache. `bin/console exponential:custom-tags:list` shows the tag.
