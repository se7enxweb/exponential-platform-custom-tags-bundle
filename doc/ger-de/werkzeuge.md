# Plattform- und Kernel-Bibliothek im Gleichschritt halten

Der Exponential-6-Kernel hat eine eigene Custom-Tag-Bibliothek (content.ini, Templates für Web, E-Mail, Feeds und
Druck, der klassische Online-Editor und der admin4-Editor). Die Plattform-Bibliothek ist davon getrennt und besitzt
ihre eigenen Definitionen; keine Seite liest zur Laufzeit die Konfiguration der anderen. Werkzeuge halten beide
konsistent.

## 1. Das Manifest (Kernel)

```bash
./console exp:customtag:export --labels --output=share/customtags/manifest.json
```

schreibt jeden Bibliothekstag des Kernels als JSON: ID, Familie, since, inline, typisierte Attribute,
Verschachtelung, Aliase, Ausgaben und die übersetzten Beschriftungen. Die Ausgabe hat keinen Zeitstempel, dieselbe
Bibliothek ergibt dieselben Bytes; die Tests des Kernels schlagen fehl, wenn `share/customtags/manifest.json` veraltet
ist. Das Bundle hält eine Kopie in `tests/fixtures/kernel-manifest.json`.

## 2. Entwürfe (Plattform)

```bash
bin/console exponential:custom-tags:draft --manifest=manifest.json --output=var/custom-tags-drafts
```

schreibt für jeden Kernel-Tag, den die Plattform-Bibliothek noch nicht hat, das Bibliotheks-YAML (pro Familie), ein
Start-Template in Twig und die XLIFF-Beschriftungen jeder Sprache aus dem Manifest. Das sind Entwürfe: prüfen, dann in
die Bibliothek übernehmen. Vertrauenswürdige Tags (rohes HTML) werden nie entworfen.

## 3. Parität (beide Seiten, in der CI)

```bash
bin/console exponential:custom-tags:parity --manifest=manifest.json          # Plattform
./console exp:customtag:parity --against=platform-library.json               # Kernel
```

Auf beiden Seiten gelten dieselben Regeln: dieselben Tag-IDs und Aliase, dasselbe inline, dieselben Attributnamen,
verträgliche Typen (text und textarea gelten als gleich), dieselben Optionen und Pflichtangaben; auf der Plattform
außerdem jede Beschriftung in jeder mitgelieferten Sprache. Jeder Tag wird als PASS, FAIL oder SKIP gemeldet; der
Exit-Code ist 1, wenn ein Tag abweicht. `platform-library.json` ist die Ausgabe von
`bin/console exponential:custom-tags:list --json`.

Ein absichtlich abweichender Tag steht mit Begründung in `src/Resources/config/parity-exceptions.yaml`:

```yaml
exceptions:
    raw_html: 'trusted in the kernel: raw HTML is not offered on Platform'
```

## Veröffentlichungen

Jede Version einer Plattformlinie erscheint vor der Kernel-Version, die die Kernel-Bibliothek bringt (6.0.15). Keine
Plattformversion verlangt diese Kernel-Version: Platform Legacy und Nexus behalten eine Kernel-Bedingung, die sie
bereits erlaubt, und die Plattform-Bibliothek funktioniert ohne sie.
