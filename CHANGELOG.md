# Changelog

All notable changes to `elpandape/filament-permission` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.10.0] - 2026-08-11

### Changed

- **The privileged role is handed on by a holder, rather than by nobody.** Refusing it to
  everybody protected nothing: a super admin can grant a role the whole catalogue and hand
  that over instead, so the rule only added a longer, worse-named path to the same reach.
  Refusing it to non-holders is the part that matters, and it stays. Checked against the
  role and not its permissions, so it does not leak through `grants.unrestricted`.
- **A role is taken back by whoever could have handed it over**, which the relation manager
  did not ask before: it offered to detach anything but the privileged role, including
  roles reaching further than the editor.
- **Nobody takes the privileged role off its last holder.** That leaves a panel where
  nothing can be handed out at all, recoverable only from the command line.

### Added

- `PrivilegedRole::isLastHolder()`.


## [1.9.0] - 2026-08-11

### Added

- **`RolesField`**, for the form that creates a record rather than the tab that edits one.
  A relation manager needs a record to hang off, so roles could only be given after the
  account existed. It is a configured `CheckboxList` — Filament already has every piece —
  and a role beyond the editor's reach is shown locked and left exactly as it was.

  Keeping it that way took two things beyond `disableOptionWhen()`, both measured:
  `CheckboxList` builds its `in` rule from the **enabled** options, so a record holding a
  locked role could not be saved at all; and widening that rule alone would let a request
  check a locked role the record never held, so the write is taken over. What is saved is
  what the editor may hand out plus what the record already held and they cannot touch.


## [1.8.0] - 2026-08-11

### Changed

- **The relation manager's two reading actions are icon buttons** — a key for *what it
  carries*, an eye for *open the role*. Two of them sit beside a role's name and their
  labels are longer than the name they follow; the label stays as the accessible name and
  returns as the tooltip, so nothing is lost by not printing it.

### Added

- **`relation.view_icon` and `relation.permissions_icon`**, so a panel can choose its own.
  Same shape as `navigation.icon`: an icon name as a string, or any backed enum. Both are
  read with the package's own as a fallback rather than from the configuration alone — a
  project that published the file before these keys existed has no `relation` block, and
  reading that as «no icon» would take the buttons' only visible content away on upgrade.


## [1.7.0] - 2026-08-11

### Added

- **Two actions on each row of `RolesRelationManager`.** *What it carries* opens a modal
  listing what the role grants, grouped by entity and tinted by scope, in the same words
  the grid uses; *Open the role* goes to its detail screen and asks the same question the
  roles screen asks about who may read it.
- **`PermissionMatrixRender::rolePermissions()`** behind that modal. It lists only what the
  role holds: the grid draws the whole catalogue and marks what is granted, which is the
  shape for deciding, and a wall of empty boxes would bury the handful that are not. It is
  walked from the catalogue rather than from the stored names, so an ability keeps the label
  and the scope it has everywhere else — and a permission the catalogue does not declare is
  listed apart under its own heading rather than dropped, because that is the one thing in
  there worth a second look.


## [1.6.0] - 2026-08-11

### Added

- **`RolesRelationManager`**, for the resource that administers whatever holds roles.
  Register it in `getRelations()`. It lists each role with its guard and the number of
  permissions it carries, and it is shipped rather than generated because the relationship
  belongs to spatie: every panel that administers a model with `HasRoles` wants this table.
- **`AssignableRole`**, the rule behind it. A role is assignable only when every permission
  it holds is one the editor could have ticked themselves on the roles screen — handing over
  a role hands over everything in it at once, and without the same rule an editor who may
  grant nothing could hand somebody a role that grants everything. The privileged role is
  refused whatever it holds, and cannot be detached either: a way back in that a screen can
  hand over or take away is not one.

## [1.5.1] - 2026-08-11

### Fixed

- **The grid came apart when its card went.** A schema puts a gap between what it holds,
  which is right for cards and wrong for the head and rows of one grid: 24px of nothing
  between a column heading and the row it heads, and again between the rows. The card that
  went used to say `gap(false)`, and that setting lives on a schema rather than on a
  component, so the container this package puts there says it in the stylesheet instead. The
  three measure 0 again.

### Changed

- **The two folding buttons belong to the narrow layout, and are taken off the wide one.**
  There they fold the entities, which is the one place folding saves anything — a card of
  twelve lines each, one per entity. On a wide screen the grid is a couple of rows and every
  card is a heading away from being read, so a pair of buttons for it is furniture. This
  replaces `1.5.0`'s rule, which kept them wherever any card could fold.

### Removed

- `RoleForm::foldable()` and `RoleInfolist::foldable()`, and the `data-fold` attribute they
  wrote, which the rule above no longer consults.

## [1.5.0] - 2026-08-11

### Changed

- **The grid no longer sits in a card of its own.** That card was headed «Resources» inside
  a tab headed «Resources», and folding it did exactly what the two buttons on the toolbar
  already do. Its rows are now the tab's own content. Nothing is wrapped in its place: a
  `Group` cannot carry the one thing the card was still good for — hiding the lot when a
  search matches nothing in it — so the head carries that itself, and the rows always did.
- **The tab badge reads granted over offered**, `20/24`, which is what the card that went
  used to say. It is the one number that answers «how much of this does the role have»
  without opening anything. The detail screen already read this way.
- **Folding everything now folds the entities**, one row each, rather than a card holding
  all of them. `PermissionMatrixLayout::rowId()` names the target.
- **The two folding buttons come off a wide screen when the only thing that folds is a grid
  row.** A row folds where it is drawn as a card, which is a narrow screen; on a wide one
  they would be two buttons that move nothing. A panel with any other card keeps them, as
  before. Taken away rather than hidden: a button that is only invisible still answers a
  keyboard.

### Removed

- `RoleForm::gridBadge()`, whose only caller was the card.

## [1.4.1] - 2026-08-11

### Fixed

- **The switch carried a tick inside its knob.** Filament draws a checkbox's tick as a
  background image on the input, and `appearance: none` takes away the box the browser draws
  while leaving that image behind — so it rode along inside the track.
- **The chevron sat 4px left of centre in its button.** The button keeps a gap between its
  icon and its label, and the label is still there at no size at all, so the gap went on
  separating the icon from nothing.
- **«Revoke all» sat 9px above «Grant all».** The label of a link action carries
  `align-self: baseline`, which outranks whatever the button aligns its items to; alone on a
  line 36px tall it lands against the top. It is centred explicitly, and the two controls
  now share a baseline.

## [1.4.0] - 2026-08-11

### Changed

- **The box is a switch on a narrow screen, and the line behind it is plain.** A checkbox is
  right in a grid, where a column of them is read down and compared; a line with one control
  at its end is a setting, and a switch says so. It is the same input either way —
  `appearance` comes off it and the track and knob are drawn on the element itself — so
  nothing about what it writes changes.
- **The tint behind a granted line is gone with it.** In a column that tint told a granted
  cell from an empty one across twelve of them at a glance; behind a full-width row, with
  the control right there at the end of every line saying the same thing louder, it read as
  stripes nobody asked for.
- **A run of granted cells is one band, not a row of notches.** The tint was rounded, so two
  granted cells side by side met at a pinch that looked like a hole in it rather than the
  edge of anything. Cells sit flush with no gap between them, so squaring that corner is all
  it takes for a run to close up. Hover keeps its radius: it is one cell at a time and never
  adjoins itself.

## [1.3.1] - 2026-08-11

### Fixed

- **A hole between the search box and the buttons beside it on a narrow screen.** The box is
  capped at `16rem` so it does not eat a wide toolbar, and the cap was written as a `style`
  attribute — which is the one thing a media query cannot outrank. Measured at a 405px
  toolbar: a cell 317px wide holding a box of 256, leaving 61px of nothing before the gap.
  The cap now lives in the stylesheet as `.fp-search`, where the narrow layout lifts it and
  the wide one keeps it exactly as it was.

## [1.3.0] - 2026-08-10

### Changed

- **`grant_all` and `revoke_all` are shorter: «Grant all» and «Revoke all».** The words that
  went are the ones the section is already titled with, and they were the difference between
  fitting a phone and not: at 14px «Revoke all permissions» asks for about 150px and had 144.
  A project that wants the longer wording back writes it in its own `lang/vendor` file.
- **Every control on the toolbar is one height on a narrow screen.** Filament sizes them by
  what each one is rather than by where it sits — the field 36px, a small button 32, an
  action written as a link 20 — which left the folding buttons riding 2px high beside the
  field and the revoking one 12px short and 6px adrift beside its neighbour. In a single
  centred row nobody notices; laid out in two columns they read as a mistake, so there they
  are made equal. The wide layout is untouched.
- **The revoking action is outlined in its own colour on a narrow screen.** On a wide one it
  is a link among buttons and reads as the quieter of them, which is deliberate: revoking
  everything should not look like the easiest thing on the bar. In two columns that same
  quietness reads as a hole, so it keeps the colour and takes the shape.

## [1.2.1] - 2026-08-10

### Changed

- **The toolbar fits in two rows on a phone instead of three.** The search field keeps the
  width it needs to be typed into and the two actions that only fold what is already on
  screen sit beside it as icons; the two that change permissions keep their words and take
  half a row each. Measured before: a 97px button adrift in a 136px cell, and
  «Grant all permissions» breaking its own label across two lines. The whole bar went from
  about 150px tall to 76.
- **`collapseAllCards` and `expandAllCards` carry an icon**, which is what a narrow screen
  keeps when it drops their label. On a wide one the label is still there, with the icon in
  front of it.
- Both also carry an explicit `aria-label`. Filament writes an action's label as a bare text
  node beside the icon rather than an element of its own, so there is nothing to hide by
  class and the font is collapsed instead — and text at zero size is not a name anything can
  be relied on to read.

### Fixed

- A grid was the wrong shape for the toolbar: its columns are shared between rows, so the
  two written-out labels below sized the tracks above and left the search field 90px. It
  wraps instead, and each row measures itself.

## [1.2.0] - 2026-08-10

### Added

- **Each entity folds on a narrow screen.** Twelve lines per card and a card per entity is a
  long way to scroll to reach the third one — on a grid those twelve are a single row. The
  toggle is drawn only below the breakpoint, and not merely hidden above it: a button that
  is only invisible is still reachable by keyboard, and this one would then fold a card that
  does not exist.

### Fixed

- **The toolbar is a two-column grid below the breakpoint**, not a wrapping row. Wrapping
  packed the buttons by their own width, which on the edit screen — where there are four of
  very different lengths — spread them over three uneven rows. The search field spans both
  columns and the buttons pair off underneath.
- **The summary stacks, and its four bands square up.** Laid out in a row they ask for
  `4.75rem` each plus the gaps, which is more than a phone has, so the fourth wrapped under
  the first three; and the tally, aligned to the end for a row that no longer existed, sat
  alone against the right edge.

## [1.1.0] - 2026-08-10

### Added

- **Below 640px the grid stops being a grid.** Its lead column alone asks for `13.5rem` and
  each ability for another `3.5rem`, so on a phone about two and a half columns were visible
  at a time and the rest was reached by dragging sideways — with the ability's name left
  behind in a header that had scrolled away, and a target 14px across. Each row is now a
  card and each cell a line of it: the ability on the left, its box on the right, grouped
  under the band it belongs to, and the whole line is the target.

  **Nothing is duplicated to do it.** Every cell already carried its own name and every
  group already knew its band; the change is that both are now said out loud. One markup,
  one state, one set of tests — a second view for small screens would have been a second
  place for a checkbox to disagree with what it writes.
- The toolbar wraps on a narrow screen: the search field takes a row of its own and the
  buttons follow underneath, instead of squeezing the field to nothing and breaking their
  own labels across two lines.

### Changed

- A group carries `data-scope` with its band's name, and a cell carries `data-label` with
  the ability's name on its own. The card is headed by the entity, so the full
  «Users — Delete» that a screen reader hears would have opened all twelve of its lines
  with the same word; that full name stays exactly where it was, on the element that
  names the option.
- A cell for an ability an entity does not declare is drawn as `·` to hold its place in a
  column. There is no column on a narrow screen, so it is not drawn at all.

## [1.0.2] - 2026-08-10

### Fixed

- **The grid put a horizontal scrollbar on the whole page**, on a narrow screen, even
  though everything on it fitted. Its own scrollbar worked and every ancestor measured the
  viewport, and still the root's scroll region grew to the grid's full width: measured at
  375px with a grid 902px wide, `documentElement.scrollWidth` read 941, and hiding the rows
  dropped it back to 375. Neither `overflow-x: hidden` on the scroller nor `hidden` or
  `clip` on any ancestor that could clip it moved the number. `contain: paint` on the
  scroller does, exactly — so the scroller now carries it.

## [1.0.1] - 2026-08-10

### Fixed

- **The grid header came out ragged, on two rows at once, from a single cause.** A column
  carrying the `BULK` badge is two lines tall and one without it is one, so the ability names
  sat on two different baselines — and the scope group holding such a column grew with it,
  which pushed its `WRITE` / `REMOVE` / `IRREVERSIBLE` labels up while a group of single-line
  columns left its `READ` sitting lower. A column with no badge now keeps the badge's line
  anyway, which makes every column the same height and drops both rows back into place
  without either of them having to be positioned. The line's height is written from the two
  rules that decide the badge's own — font size times line height, plus its borders — rather
  than measured off a screenshot.

## [1.0.0] - 2026-08-09

First release. Roles and permissions for Filament 5 on top of `spatie/laravel-permission` 8.

### Added

- `PanelDiscovery`, which walks a panel's registered Resources, Pages and Widgets and builds a
  `PermissionCatalog` of `Entity → Ability[]` with no queries and without instantiating a single
  component.
- `PermissionKey::for()` as the only place the permission name format lives — `entity.ability`,
  entity first — replaceable through the `key` closure in the configuration.
- `filament-permission:sync`, the only command that writes permissions: it creates what is missing
  with a bulk `insert`, reports orphans, and deletes them only under `--prune`. `--check` writes
  nothing and exits non-zero when the catalogue and the database have diverged; `--panel=` picks a
  panel other than the default.
- Authorization for three surfaces: `ResourcePolicy` for Resources, and the `AuthorizesPage` and
  `AuthorizesWidget` traits for Pages and Widgets.
- `make:permission-policy`, a Policy generator that mirrors the model's namespace and refuses to
  overwrite an existing file without `--force`.
- `PanelGuard`, which throws `UndeclaredComponent` at boot when a registered Page or Widget
  declares no permission and has not been excluded through `discovery.exclude`.
- `DefinesPermissions`, the contract a class implements to declare its own entity and abilities;
  implementing it counts as declaring permission for the guard.
- Custom permissions written by hand in the `custom` configuration group, discovered last so that a
  key already in the catalogue merges into it.
- A role CRUD with a permission matrix — tabs by origin, readable labels, search and collapsing —
  carrying four invariants: nobody grants a permission they do not hold, neither the privileged role
  nor the editor's own is edited or deleted from the screen, what the screen does not show is
  carried over intact by `PermissionGrant::reconcile()`, and what arrives from the browser is
  intersected against what was offered.
- The Resources tab is drawn as a grid, entities against abilities, so "who can delete for good?" is
  one look down a column instead of opening every card. Only that tab: a Page or a Widget declares a
  single ability and degenerates into the grouped card that is already there, and `custom` entities
  are heterogeneous. `PermissionMatrixLayout::drawsGrid()` is the one predicate that decides.
- `labels.abilities_short`, the short form a grid column header carries — twelve full labels do not
  fit across, and "bulk" travels as a mark of its own rather than as part of the word. `viewAny`
  deliberately carries no such mark: it lists, it does not act on every record.
- Checkboxes and grid columns sorted into bands by `AbilityScope`, so "view a list" and "permanently
  delete in bulk" never read as the same box.
- A delegation model in the `grants` configuration group, so that "nobody grants what they do not
  hold" is a default and not a ceiling: `unrestricted` names the permission whose holder is offered
  the whole catalogue, `reserved` names what nobody is offered unless they hold it — not even that
  holder, because the subtraction runs last.
- `navigation.slug`, which moves the roles Resource off `security/roles`. It is the route and, since
  a Resource's entity is its slug, the key of its own permissions too: moving it renames them and
  orphans the rows already granted, so it calls for a `filament-permission:sync --prune`.
- `FilamentPermissionPlugin`, which registers the roles Resource and boots the guard.
- Optional super-admin, disabled by default, implemented by syncing every permission onto the role
  rather than through `Gate::before` or spatie's wildcard. The package syncs the role it finds and
  never creates it.
- Publishable configuration under the `filament-permissions-config` tag, with nine groups:
  `policies`, `discovery`, `custom`, `navigation`, `super_admin`, `grants`, `key`, `labels` and
  `scopes`.
- Publishable translations under the `filament-permissions-translations` tag. The package ships
  English and includes Spanish; `PermissionLabel` resolves wording through
  `filament-permissions.labels`, then `resources/lang/{locale}/roles.php`, then `Str::headline()`.
- Publishable views under the `filament-permissions-views` tag, and a stylesheet of the matrix's own
  registered with `FilamentAsset`. Filament's panel CSS ships purged to the classes its own views
  reference, so `php artisan filament:assets` becomes an installation step: without it the role
  screen falls back to an unstyled list, with no exception and no warning.

### Notes

- Requires PHP 8.5, `filament/filament` ^5.7 and `spatie/laravel-permission` ^8.0. The Filament
  floor is measured, not guessed: on 5.6.5 four of the permission matrix's tests fail.
- Install/setup commands, seeder generators and Gate hooking are deliberately out of scope; see
  "What it deliberately leaves out" in the README for each reason.
- Multi-tenancy is postponed rather than rejected, and planned for a later version. Nothing here
  blocks it: the catalogue is declared by code and stays global either way, so what would become
  per-tenant is only the grants.

[Unreleased]: https://github.com/elpandape/filament-permission/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/elpandape/filament-permission/releases/tag/v1.0.0
