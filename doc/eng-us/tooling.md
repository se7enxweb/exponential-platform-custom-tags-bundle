# Keeping the Platform and kernel libraries in step

The Exponential 6 kernel has its own custom tag library (content.ini, templates for web, e-mail, feeds and print,
the legacy Online Editor and the admin4 editor). The Platform library is separate and owns its definitions; neither
side reads the other's configuration at runtime. Tooling keeps the two consistent.

## 1. The manifest (kernel side)

```bash
./console exp:customtag:export --labels --output=share/customtags/manifest.json
```

writes every library tag of the kernel as JSON: id, family, since, inline, typed attributes, nesting, aliases,
outputs and the translated labels. The output has no timestamp, so the same library gives the same bytes; the
kernel's tests fail when `share/customtags/manifest.json` is out of date. The bundle keeps a copy in
`tests/fixtures/kernel-manifest.json`.

## 2. Drafts (Platform side)

```bash
bin/console exponential:custom-tags:draft --manifest=manifest.json --output=var/custom-tags-drafts
```

writes, for every kernel tag the Platform library does not have yet, the library yaml (per family), a starting
Twig template and the XLIFF labels of every language the manifest carries. These are drafts: review them, then move
them into the library. Trusted tags (raw HTML) are never drafted.

## 3. Parity (both sides, in CI)

```bash
bin/console exponential:custom-tags:parity --manifest=manifest.json          # Platform
./console exp:customtag:parity --against=platform-library.json               # kernel
```

The same rules on both sides: the same tag ids and aliases, the same inline flag, the same attribute names,
compatible types (text and textarea are the same), the same options and required flags; on the Platform side also
every label in every shipped language. Each tag is reported as PASS, FAIL or SKIP; the exit code is 1 when any tag
differs. `platform-library.json` is the output of `bin/console exponential:custom-tags:list --json`.

A tag that differs on purpose is listed in `src/Resources/config/parity-exceptions.yaml` with a reason:

```yaml
exceptions:
    raw_html: 'trusted in the kernel: raw HTML is not offered on Platform'
```

## Releases

Every Platform line release comes out before the kernel release that brings the kernel library (6.0.15). No
Platform release requires that kernel version: Platform Legacy and Nexus keep a kernel constraint that already
allows it, and the Platform library works without it.
