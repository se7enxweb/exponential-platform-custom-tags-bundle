# Die Bibliothek: Tags, Attribute, Templates und eigene Tags

## Eine Tag-Definition

Die Bibliothek liegt in `src/Resources/config/library/<familie>.yaml`. Eigene Tags kommen im selben Format in jede
Datei oder jedes Verzeichnis aus `library_paths`.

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

| Schlüssel | Bedeutung |
| --- | --- |
| `label`, `description` | Englische Texte; Übersetzungen kommen aus `custom_tags.<locale>.xliff`. |
| `family` | layout, text, media, data, commerce, marketing oder eine eigene; bestimmt auch das Symbol. |
| `since` | Die Bibliotheksversion, mit der der Tag kam (dieselbe Nummer wie in der Kernel-Bibliothek). |
| `inline` | `true` für einen Tag innerhalb eines Absatzes. |
| `in_default_set` | Wird mit `tag_set: default` angeboten. |
| `aliases` | Andere Namen, unter denen Inhalte gespeichert sein können; exakt, Groß-/Kleinschreibung zählt. |
| `attribute_aliases` | Alte Attributnamen, dem Attribut zugeordnet (`Name: title`). |
| `contains` | `any`, `block`, `inline` oder `none`: was darin stehen darf. |
| `allowed_children` | Nur diese Tags dürfen darin stehen. |
| `interactive`, `javascript` | Der Tag braucht ein Skript aus `Resources/public/js` (einmal pro Seite geladen). |
| `consent`, `schema_type` | Art der Einwilligungsfassade und schema.org-Typ für Tags mit Drittinhalten. |
| `template` | Ein anderes Template als `@ibexadesign/custom_tags/<id>.html.twig`. |

`align` und `class` sind reservierte Attributnamen.

### Attributtypen

| Typ | Auf der Plattform gespeichert als | Geprüft |
| --- | --- | --- |
| `text`, `textarea` | string | `min`/`max` Zeichen, `pattern` |
| `number` | number | `min`, `max`, `pattern` |
| `url` | link | erlaubte `schemes` (Standard https, http, mailto, tel; ohne Rücksicht auf Groß-/Kleinschreibung), keine protokollrelativen Adressen, keine Steuerzeichen; interne Links `ezlocation://` und `ezcontent://` |
| `color` | choice | eines der `color_tokens` (oder `options`) |
| `select` | choice | eine der `options` |
| `boolean` | boolean | true oder false |
| `node`, `image` | number | eine Location-ID |
| `date` | string | `JJJJ-MM-TT` (Uhrzeit optional) |

Jedes Attribut kann `required` sein und einen `default` und ein `label` haben. Der Rich Text der Plattform prüft nur,
ob ein Pflichtwert nicht leer ist; der Validator des Bundles prüft den Rest und nennt Tag und Zeile in der Meldung.

## Templates

Jeder Tag wird mit `themes/standard/custom_tags/<id>.html.twig` dargestellt. Ein Design überschreibt es unter
`templates/themes/<theme>/custom_tags/<id>.html.twig`. Ein Template erhält `name` (der gespeicherte Name), `params`
(die Werte) und `content` (der dargestellte Inhalt) und nutzt diese Helfer:

| Helfer | Liefert |
| --- | --- |
| `exp_custom_tag_params(name, params)` | Die Werte nach Attributnamen, Attribut-Aliase aufgelöst, Standardwerte ergänzt. |
| `exp_custom_tag_assets(id)` | Das gemeinsame Stylesheet und die Skripte des Tags, einmal pro Seite. |
| `exp_custom_tag_label(id)` | Die Beschriftung des Tags in der aktuellen Sprache. |
| `exp_custom_tag_id(id)` | Eine auf der Seite eindeutige Element-ID (für `aria-labelledby`). |
| `exp_custom_tag_video(url, start)` | Die Einwilligungsfassade einer YouTube- oder Vimeo-Adresse, oder null. |

Regeln für jedes Template: Das Wurzelelement trägt `class="exp-tag exp-tag-<id>" data-exp-tag="<id>"`; Werte maskiert
Twig, nur `content` wird roh ausgegeben; keine Inline-Styles (Farben, Radius und Abstände kommen aus den
`--exp-tag-*`-Tokens von `customtags.css`, hell und dunkel); Drittinhalte laden nichts, bevor der Leser es möchte.

## Die Tags dieser Version

| Tag | Familie | Was er ist |
| --- | --- | --- |
| `callout` | layout | Eine hervorgehobene Notiz (info, tip, warning, danger, success) mit optionaler Überschrift. |
| `collapsible_section` | layout | Ein Abschnitt zum Auf- und Zuklappen (`<details>`); Alias `Ausklappbarer_Textabschnitt`. |
| `video_player` | media | Ein YouTube- oder Vimeo-Video hinter der Einwilligungsfassade, mit einem Link, der ohne JavaScript funktioniert. |

## Eigene Tags

1. Die Definition in eine Datei aus `library_paths` schreiben, etwa `config/custom_tags/meine_tags.yaml`.
2. Das Template `templates/themes/standard/custom_tags/<id>.html.twig` anlegen.
3. Die Beschriftungen in `translations/custom_tags.<locale>.xliff` eintragen (Schlüssel:
   `ibexa_richtext.custom_tags.<id>.label`, `.description`, `.attributes.<attribut>.label`,
   `.attributes.<attribut>.choices.<wert>.label`; `ezrichtext.custom_tags.` in 2.x, 3.x und 4.x).
4. Cache leeren. `bin/console exponential:custom-tags:list` zeigt den Tag.
