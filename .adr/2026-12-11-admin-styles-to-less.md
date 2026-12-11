# Move admin page styles from inline style blocks to module LESS

- Date: 2026-12-11
- Status: Accepted

## Context
The templates `check.phtml` and `modules.phtml` contained inline `<style>` blocks. Inline styles conflict with a strict Content Security Policy (`style-src` without `unsafe-inline`). A LESS file existed under `view/adminhtml/web/css/sources/_module.less`, but Magento only compiles `_module.less` from a `source` folder, so it was never loaded.

## Decision
The LESS file was moved to `view/adminhtml/web/css/source/_module.less`, so it is picked up by the admin theme. The styles of the Module Overview page were added to it, scoped under a new wrapper class `loki-module-overview` (next to the existing `loki-system-check` scope). The inline `<style>` blocks were removed from both templates.

## Consequences
- Backward compatibility: no PHP API changes. The CSS class names `system-check-*` and `module-status-*` are unchanged.
- Templates and layout: `view/adminhtml/templates/check.phtml` and `view/adminhtml/templates/modules.phtml` no longer contain `<style>` blocks; the Module Overview grid wrapper gets the extra class `loki-module-overview`. Template overrides that still contain the old inline styles keep working, but should drop them.
- Configuration, DB schema, DI, events, API: none.
- Behavior: the admin pages look the same, but styling now comes from the compiled admin theme CSS.

## Upgrade notes
In production mode, run `bin/magento setup:static-content:deploy` for the admin area after upgrading, so the new styles are included.
