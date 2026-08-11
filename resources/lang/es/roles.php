<?php

declare(strict_types=1);

return [

    /*
     * El relation manager que la aplicación registra en el recurso que administra el
     * modelo que lleva roles.
     */
    /*
     * El campo que la aplicación pone en el formulario que crea o edita lo que lleva roles.
     */
    'field' => [
        'label' => 'Roles',
        'note' => 'Un rol que no puedes repartir se muestra bloqueado, y se queda como está.',
        'carries' => '{0}no carga nada|{1}carga un permiso|[2,*]carga :count permisos',
    ],

    'relation' => [
        'title' => 'Roles',
        'permissions' => 'Permisos',
        'attach' => 'Asignar un rol',
        'attach_heading' => 'Asignar un rol',
        'attach_note' => 'Solo se ofrecen los roles que podrías conceder tú mismo, permiso a permiso.',
        'detach' => 'Quitar',
        'view' => 'Abrir el rol',
        'permissions_action' => 'Qué carga',
        'permissions_heading' => 'Permisos de :role',
        'no_permissions' => 'Este rol no concede nada todavía. Quien lo tenga entra al panel y no ve ni un recurso.',
        'close' => 'Cerrar',
        'empty' => 'Esta cuenta no tiene ningún rol.',
    ],

    'resource' => [
        'model_label' => 'rol',
        'plural_model_label' => 'roles',
    ],

    'abilities' => [
        'viewAny' => 'Ver listado',
        'view' => 'Ver ficha',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Eliminar',
        'deleteAny' => 'Eliminar en lote',
        'restore' => 'Restaurar',
        'restoreAny' => 'Restaurar en lote',
        'forceDelete' => 'Eliminar definitivamente',
        'forceDeleteAny' => 'Eliminar definitivamente en lote',
        'reorder' => 'Reordenar',
        'replicate' => 'Duplicar',
    ],

    'abilities_short' => [
        'viewAny' => 'Listado',
        'view' => 'Ficha',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Eliminar',
        'deleteAny' => 'Eliminar',
        'restore' => 'Restaurar',
        'restoreAny' => 'Restaurar',
        'forceDelete' => 'Definitivo',
        'forceDeleteAny' => 'Definitivo',
        'reorder' => 'Reordenar',
        'replicate' => 'Duplicar',
    ],

    'origins' => [
        'resource' => 'Recursos',
        'page' => 'Páginas',
        'widget' => 'Widgets',
        'custom' => 'A medida',
    ],

    'scopes' => [
        'read' => 'lectura',
        'write' => 'escritura',
        'remove' => 'retirar',
        'destroy' => 'irreversible',
        'other' => 'sin clasificar',
    ],

    'scope_captions' => [
        'read' => 'solo consulta',
        'write' => 'crea y modifica',
        'remove' => 'se puede restaurar',
        'destroy' => 'no se deshace',
        'other' => 'declara su alcance en la configuración',
    ],

    'fields' => [
        'name' => 'Nombre',
        'guard' => 'Guard',
        'created_at' => 'Alta',
        'permissions_count' => 'Permisos',
        'permissions_over' => 'Permisos sobre :entity',
        'orphaned_permissions' => 'Permisos fuera del catálogo',
    ],

    'sections' => [
        'role' => 'Rol',
        'components' => '{1} un solo componente|[2,*] :count componentes',
        'entities' => '{1} una sola entidad|[2,*] :count entidades',
        'grants_one' => 'Marca los que este rol podrá :ability.',
        'grants_many' => 'Cada uno concede una sola acción, indicada a su lado.',
        'permissions' => 'Permisos',
        'permissions_description' => 'Marca lo que este rol podrá hacer.',
        'permissions_description_readonly' => 'La misma rejilla que edición: lo que este rol concede, marcado; lo que no, sin marcar.',
        'orphaned' => 'Fuera del catálogo',
        'orphaned_description' => 'Este rol tiene permisos que ya no declara ningún recurso, página ni widget del panel. Suelen quedar de un renombrado o de una sincronización sin --prune. No hay pantalla que los conceda ni comprobación que los consulte, pero siguen escritos en la base de datos.',
    ],

    /*
     * Las palabras que la rejilla pone alrededor de sus casillas. `option` y `cell` son lo que
     * anuncia un lector de pantalla, porque la casilla no lleva palabras propias: las dos
     * cabeceras que la nombran están una fila arriba y una columna al lado.
     */
    'grid' => [
        'entity' => 'entidad',
        'granted' => 'concedidos',
        'bulk' => 'lote',
        'bulk_hint' => 'Actúa sobre todos los registros a la vez',
        'undeclared' => 'Esta entidad no lo declara',
        'unoffered' => 'No está entre los que puedes conceder',
        'option' => ':entity — :ability',
        'toggle' => 'Mostrar u ocultar los permisos de :entity',
        'cell' => ':entity — :ability — :state',
    ],

    'tabs' => [
        'origin_aria_label' => 'Origen',
    ],

    'actions' => [
        'create_role' => 'Crear rol',
        'edit' => 'Editar',
        'collapse_all' => 'Plegar todo',
        'expand_all' => 'Desplegar todo',
        'select_all' => 'Marcar todo aquí',
        'deselect_all' => 'Desmarcar todo aquí',
        'select_row' => 'Marcar toda esta fila',
        'deselect_row' => 'Desmarcar toda esta fila',
        'grant_all' => 'Marcar todo',
        'revoke_all' => 'Desmarcar todo',
    ],

    'callouts' => [
        'privileged_role_title' => 'Este rol no se edita desde el panel',
        'privileged_role_description' => 'Es el rol de máximo privilegio. Sus permisos los mantiene la sincronización del despliegue, así que un cambio hecho a mano aquí no sobreviviría al siguiente. Para cambiar lo que concede, cambia lo que el sistema declara y vuelve a sincronizar.',
        'own_role_title' => 'Este es tu propio rol',
        'own_role_description' => 'Nadie edita el rol que él mismo ostenta: sería concederse o quitarse permisos en el mismo gesto. Pídeselo a alguien que no lo tenga.',
        'no_grantable_title' => 'No hay ningún permiso que puedas conceder',
        'no_grantable_description' => 'Este panel declara :permissions y tú no tienes ninguno, así que no hay nada que marcar: nadie concede lo que no posee. Un rol creado desde aquí nacerá sin permisos.',
        'partial_title' => 'Esto no es todo lo que el panel declara',
    ],

    'permissions_count' => '{1} un solo permiso|[2,*] :count permisos',

    'shortfall' => [
        'shown' => '{1} Se muestra el único permiso que tú posees|[2,*] Se muestran los :count permisos que tú posees',
        'body' => ':head, de los :declared que existen. :tail',
        'missing' => '{1} El otro no aparece porque no puedes concederlo; si este rol ya lo tuviera, seguiría teniéndolo después de guardar.|[2,*] Los otros :count no aparecen porque no puedes concederlos; si este rol ya tuviera alguno, seguirá teniéndolo después de guardar.',
    ],

    'tooltips' => [
        'granted_of_declared' => 'Concedidos de los que este grupo declara',
        'grantable_in_group' => 'Permisos de este grupo que puedes conceder',
        'granted' => 'Concedido',
        'not_granted' => 'No concedido',
        'segment' => ':ability — :state',
    ],

    'summary' => [
        'granted_caption' => 'permisos concedidos',
        'of' => 'de',
        'created_relative' => 'Creado :when',
        'guard' => 'guard: :name',
    ],

    'search' => [
        'label' => 'Buscar permisos por nombre',
        'placeholder' => 'Buscar por nombre…',
    ],

    'validation' => [
        'reserved_role_name' => 'Ese nombre está reservado para el rol de máximo privilegio.',
    ],

    'exceptions' => [
        'cannot_edit_privileged_role' => 'El rol de máximo privilegio no se edita desde el panel.',
        'cannot_edit_own_role' => 'No puedes editar el rol que tú mismo ostentas.',
    ],

];
