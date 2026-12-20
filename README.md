# Dental Chart (SVG/JSON) Module

A modern OpenEMR 8.x custom module providing an interactive **FDI adult dental chart (11â€“48)** built with inline SVG and structured JSON â€” replacing legacy Smarty clickmap forms (`dentalmap`).

## Features
- Interactive SVG odontogram (no Smarty templates, no bitmap clickmaps, no inline JS).
- Supports tooth conditions: Healthy, Caries, Filling/Restoration, Crown, Root Canal, Missing/Extracted, Implant.
- Per-tooth notes and chart history stored as allowlist-validated JSON in `form_oe_dental_chart`.
- Registers as a **Dental Chart** tab inside the patient chart.

## Security & ACLs
- Read access requires `patients` / `med`; saving requires `patients` / `med` (`write`).
- CSRF verification via `CsrfUtils` + `SessionWrapperFactory`.
- Strict server-side allowlist validation on every FDI tooth code and status value.
- All database access uses parameterized `QueryUtils` queries.
## Contributors
- [scorpions786](https://github.com/scorpions786)
- [Surdok](https://github.com/Surdok)
