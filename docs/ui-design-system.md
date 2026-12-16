# UI Design System

## Objective

Open Phonebook must visually belong to the same application family as the WEG Portal, Status UI, and Network Monitor while remaining appropriate for a more complex administration application.

The visual language is WEG/Status. The information architecture and operational density are closer to Network Monitor.

## Principles

- compact rather than decorative
- status-first where operational state exists
- consistent spacing and hierarchy
- responsive from desktop to phone
- keyboard accessible
- light/dark theme parity
- no page-local visual hacks
- no vendor-specific styling
- no business logic in UI components
- no JavaScript framework requirement

Server-rendered PHP and minimal vanilla JavaScript remain the default.

## Application shell

All authenticated screens use one shared shell.

### Header

The header is compact and single-row on normal desktop widths.

Left:

- product mark
- Open Phonebook brand

Primary navigation:

- Dashboard
- Phonebook
- Devices
- Telephony
- Provisioning
- Notifications

Right:

- Administration access where authorized
- appearance toggle
- account/user menu or logout

The header must not contain oversized icons or duplicated navigation.

### Main content

Main content uses a shared maximum-width container similar to the WEG Portal.

The page background remains visible. The entire page must not be wrapped in one giant card.

Pages use focused surfaces/cards only where grouping is useful.

### Footer

The footer is intentionally quiet.

Recommended content:

- Open Phonebook
- application version
- optional compact system-health indicator
- optional documentation/about link

The footer must not compete with application content.

## Navigation hierarchy

Global navigation contains only stable product areas.

Secondary navigation belongs inside a module.

Example:

```text
Phonebook
├── Contacts
├── Units / residents
├── Service providers
└── Import
```

Example:

```text
Administration
├── Users
├── System status
├── Audit
└── Settings
```

Google Contacts or other optional connectors appear only when their module is enabled.

## Dashboard

The dashboard is an operational overview, not a menu rendered as large buttons.

Recommended first row:

- devices
- contacts
- provisioning
- telephony

Each metric card can show:

- primary count/state
- short secondary value
- status color only when meaningful

Below the metrics:

- devices requiring attention
- recent provisioning events
- recent calls
- system warnings

Dashboard data should be useful at a glance and should not duplicate whole management pages.

## Device experience

Device management uses list/detail navigation.

A device detail page should support tabs such as:

- Overview
- Telephony
- Phonebook
- Provisioning
- Access
- Events

The Overview tab should answer:

- what is this device?
- where is it?
- is it reachable/expected?
- is provisioning current?
- what telephony mode does it use?

Secret/credential management belongs in Access, not the Overview tab.

## Shared UI components

The UI layer should expose stable reusable components or rendering helpers for:

- AppShell
- PageHeader
- Breadcrumbs
- Tabs
- MetricCard
- StatusBadge
- Card
- DataTable
- EmptyState
- Alert
- FormSection
- Field
- Button
- ConfirmationAction
- Pagination
- DefinitionList

These components must be centrally styled.

## CSS architecture

Avoid broad selectors that accidentally affect component internals.

Discouraged:

```css
nav a { ... }
button { ...complex component styling... }
main { ...page-specific container... }
```

Preferred:

```css
.app-nav-button { ... }
.ui-button { ... }
.page-shell { ... }
.device-tabs { ... }
```

Base element styles may define typography and safe defaults, but component appearance must use component classes.

## Design tokens

Tokens must centralize at least:

- foreground/background
- muted text
- surfaces
- border strengths
- primary/accent
- success/warning/error/info
- focus ring
- spacing scale
- radii
- shadows
- content widths

Dark and light themes must use the same semantic tokens.

## Status semantics

Status colors must be semantic and consistent.

Examples:

- green: healthy/current/online
- yellow: warning/pending/stale
- red: failed/offline/security attention
- blue: informational/new/unassigned
- neutral: unknown/not applicable/disabled

Never rely on color alone. Status requires text/icon/label as well.

## Responsive behavior

Desktop:

- compact horizontal header
- dense but readable tables
- multi-column dashboard grids

Tablet:

- navigation may wrap or scroll
- cards reduce columns

Mobile:

- brand may reduce to mark
- primary navigation becomes horizontally scrollable or menu-based
- tables use deliberate mobile representations
- actions remain touch-sized
- no information should disappear solely because of viewport size

## Accessibility

Required:

- semantic headings
- visible focus
- keyboard navigation
- sufficient contrast
- labels for icon-only controls
- status text in addition to color
- reduced-motion-safe transitions
- no essential hover-only interactions

## UI review gate

A UI change is not complete until checked for:

- WEG-family visual consistency
- desktop and mobile layout
- dark and light mode
- keyboard focus
- authorization-dependent navigation
- empty/loading/error states
- long labels and German/English localization
- no inline/page-local CSS unless explicitly justified and documented
