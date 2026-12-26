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
| `contains` | `any`, `block`, `inline` or `none`: what may be inside. |
| `allowed_children` | Only these tags may be inside. |
| `interactive`, `javascript` | The tag needs a script from `Resources/public/js` (loaded once per page). |
| `consent`, `schema_type` | Consent facade kind and schema.org type, for third-party tags. |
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

Every attribute can be `required` and have a `default` and a `label`. Platform's own rich text only checks that a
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

Rules every template follows: the root element carries `class="exp-tag exp-tag-<id>" data-exp-tag="<id>"`; values
are escaped by Twig, only `content` is written raw; no inline styles (colors, radius and spacing come from the
`--exp-tag-*` tokens of `customtags.css`, in light and dark mode); third-party content loads nothing until the reader
chooses to.

## The tags of this release

| Tag | Family | What it is |
| --- | --- | --- |
| `callout` | layout | A highlighted note (info, tip, warning, danger, success) with an optional heading. |
| `collapsible_section` | layout | A section the reader opens and closes (`<details>`); alias `Ausklappbarer_Textabschnitt`. |
| `video_player` | media | A YouTube or Vimeo video behind the consent facade, with a link that works without JavaScript. |

## Your own tags

1. Write the definition into a file in one of your `library_paths`, for example
   `config/custom_tags/my_tags.yaml`.
2. Add the template `templates/themes/standard/custom_tags/<id>.html.twig`.
3. Add the labels to `translations/custom_tags.<locale>.xliff` (keys:
   `ibexa_richtext.custom_tags.<id>.label`, `.description`, `.attributes.<attribute>.label`,
   `.attributes.<attribute>.choices.<value>.label`; `ezrichtext.custom_tags.` on 2.x, 3.x and 4.x).
4. Clear the cache. `bin/console exponential:custom-tags:list` shows the tag.
