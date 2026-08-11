<?php

declare(strict_types=1);

return [

    /*
     * Keep these lower case: headings and navigation title-case them with
     * `Str::ucwords()`, while sentences read the plain form.
     */
    /*
     * The relation manager a consuming application registers on whatever resource
     * administers the model that holds roles.
     */
    /*
     * The field a consuming application puts on the form that creates or edits whatever
     * holds roles.
     */
    'field' => [
        'label' => 'Roles',
        'note' => 'A role you may not hand out is shown locked, and stays as it is.',
        'carries' => '{0}carries nothing|{1}carries one permission|[2,*]carries :count permissions',
    ],

    'relation' => [
        'title' => 'Roles',
        'permissions' => 'Permissions',
        'attach' => 'Assign a role',
        'attach_heading' => 'Assign a role',
        'attach_note' => 'Only the roles you could grant yourself, permission by permission, are offered.',
        'detach' => 'Remove',
        'view' => 'Open the role',
        'permissions_action' => 'What it carries',
        'permissions_heading' => 'Permissions of :role',
        'no_permissions' => 'This role grants nothing yet. Whoever holds it reaches the panel and sees no resource at all.',
        'close' => 'Close',
        'empty' => 'This account holds no role.',
    ],

    'resource' => [
        'model_label' => 'role',
        'plural_model_label' => 'roles',
    ],

    'abilities' => [
        'viewAny' => 'View list',
        'view' => 'View record',
        'create' => 'Create',
        'update' => 'Edit',
        'delete' => 'Delete',
        'deleteAny' => 'Bulk delete',
        'restore' => 'Restore',
        'restoreAny' => 'Bulk restore',
        'forceDelete' => 'Permanently delete',
        'forceDeleteAny' => 'Permanently delete in bulk',
        'reorder' => 'Reorder',
        'replicate' => 'Duplicate',
    ],

    'abilities_short' => [
        'viewAny' => 'List',
        'view' => 'Record',
        'create' => 'Create',
        'update' => 'Edit',
        'delete' => 'Delete',
        'deleteAny' => 'Delete',
        'restore' => 'Restore',
        'restoreAny' => 'Restore',
        'forceDelete' => 'Permanent',
        'forceDeleteAny' => 'Permanent',
        'reorder' => 'Reorder',
        'replicate' => 'Duplicate',
    ],

    'origins' => [
        'resource' => 'Resources',
        'page' => 'Pages',
        'widget' => 'Widgets',
        'custom' => 'Custom',
    ],

    'scopes' => [
        'read' => 'read',
        'write' => 'write',
        'remove' => 'remove',
        'destroy' => 'irreversible',
        'other' => 'unclassified',
    ],

    'scope_captions' => [
        'read' => 'reads only',
        'write' => 'creates and changes',
        'remove' => 'can be restored',
        'destroy' => 'cannot be undone',
        'other' => 'set its scope in the config',
    ],

    'fields' => [
        'name' => 'Name',
        'guard' => 'Guard',
        'created_at' => 'Created',
        'permissions_count' => 'Permissions',
        'permissions_over' => 'Permissions over :entity',
        'orphaned_permissions' => 'Permissions outside the catalogue',
    ],

    'sections' => [
        'role' => 'Role',
        'components' => '{1} a single component|[2,*] :count components',
        'entities' => '{1} a single entity|[2,*] :count entities',
        'grants_one' => 'Mark the ones this role will be able to :ability.',
        'grants_many' => 'Each one grants a single action, named beside it.',
        'permissions' => 'Permissions',
        'permissions_description' => 'Mark what this role will be able to do.',
        'permissions_description_readonly' => 'The same grid as editing: what this role grants, checked; what it does not, unchecked.',
        'orphaned' => 'Outside the catalogue',
        'orphaned_description' => 'This role has permissions no resource, page or widget in the panel declares anymore. They are usually left over from a rename, or from a sync run without --prune. No screen grants them and no check consults them, but they are still written in the database.',
    ],

    /*
     * The words the grid puts around its boxes. `option` and `cell` are what a screen reader
     * announces, since a cell shows no words of its own: the two headers naming it are one row
     * up and one column across.
     */
    'grid' => [
        'entity' => 'entity',
        'granted' => 'granted',
        'bulk' => 'bulk',
        'bulk_hint' => 'Acts on every record at once',
        'undeclared' => 'This entity does not declare it',
        'unoffered' => 'Not among the ones you can grant',
        'option' => ':entity — :ability',
        'toggle' => 'Show or hide the permissions of :entity',
        'cell' => ':entity — :ability — :state',
    ],

    'tabs' => [
        'origin_aria_label' => 'Origin',
    ],

    'actions' => [
        'create_role' => 'Create role',
        'edit' => 'Edit',
        'collapse_all' => 'Collapse all',
        'expand_all' => 'Expand all',
        'select_all' => 'Mark everything here',
        'deselect_all' => 'Unmark everything here',
        'select_row' => 'Mark this whole row',
        'deselect_row' => 'Unmark this whole row',
        'grant_all' => 'Grant all',
        'revoke_all' => 'Revoke all',
    ],

    'callouts' => [
        'privileged_role_title' => 'This role is not edited from the panel',
        'privileged_role_description' => 'It is the role of maximum privilege. Its permissions are kept by the deployment sync, so a hand-made change here would not survive the next one. To change what it grants, change what the system declares and sync again.',
        'own_role_title' => 'This is your own role',
        'own_role_description' => 'Nobody edits the role they themselves hold: that would be granting or revoking permissions to themselves in the same gesture. Ask someone who does not hold it.',
        'no_grantable_title' => 'There is no permission you can grant',
        'no_grantable_description' => 'This panel declares :permissions and you hold none of them, so there is nothing to mark: nobody grants what they do not hold. A role created from here will be born with no permissions.',
        'partial_title' => 'This is not everything the panel declares',
    ],

    'permissions_count' => '{1} a single permission|[2,*] :count permissions',

    'shortfall' => [
        'shown' => '{1} The only permission you hold is shown|[2,*] The :count permissions you hold are shown',
        'body' => ':head, out of the :declared that exist. :tail',
        'missing' => '{1} The other one does not appear because you cannot grant it; if this role already had it, it would keep it after saving.|[2,*] The other :count do not appear because you cannot grant them; if this role already had any of them, it would keep them after saving.',
    ],

    'tooltips' => [
        'granted_of_declared' => 'Granted, out of what this group declares',
        'grantable_in_group' => 'Permissions in this group you can grant',
        'granted' => 'Granted',
        'not_granted' => 'Not granted',
        'segment' => ':ability — :state',
    ],

    'summary' => [
        'granted_caption' => 'permissions granted',
        'of' => 'of',
        'created_relative' => 'Created :when',
        'guard' => 'guard: :name',
    ],

    'search' => [
        'label' => 'Search permissions by name',
        'placeholder' => 'Search by name…',
    ],

    'validation' => [
        'reserved_role_name' => 'That name is reserved for the role of maximum privilege.',
    ],

    'exceptions' => [
        'cannot_edit_privileged_role' => 'The role of maximum privilege is not edited from the panel.',
        'cannot_edit_own_role' => 'You cannot edit the role you yourself hold.',
    ],

];
