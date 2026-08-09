# elpandape/filament-permission

<a href="https://github.com/elpandape/filament-permission">
<img style="width: 100%; max-width: 100%;" alt="elpandape/filament-permission" src="https://repository-images.githubusercontent.com/1327354355/9c3894c5-812c-47f3-ad69-a974812b0f0b">
</a>

*[Read this in English](README.md)*

<p>
<a href="https://filamentphp.com/docs/5.x/panels/installation"><img alt="FILAMENT 5.x" src="https://img.shields.io/badge/FILAMENT-5.x-EBB304?style=for-the-badge"></a>
<a href="https://packagist.org/packages/elpandape/filament-permission"><img alt="Packagist" src="https://img.shields.io/packagist/v/elpandape/filament-permission.svg?style=for-the-badge"></a>
<a href="https://packagist.org/packages/elpandape/filament-permission"><img alt="Descargas" src="https://img.shields.io/packagist/dt/elpandape/filament-permission.svg?style=for-the-badge"></a>
<a href="LICENSE.md"><img alt="Licencia" src="https://img.shields.io/packagist/l/elpandape/filament-permission.svg?style=for-the-badge"></a>
</p>

<p>
<a href="https://github.com/elpandape/filament-permission/actions/workflows/tests.yml"><img alt="tests" src="https://img.shields.io/github/actions/workflow/status/elpandape/filament-permission/tests.yml?branch=main&style=for-the-badge&label=tests"></a>
<a href="https://github.com/elpandape/filament-permission/actions/workflows/static-analysis.yml"><img alt="phpstan" src="https://img.shields.io/github/actions/workflow/status/elpandape/filament-permission/static-analysis.yml?branch=main&style=for-the-badge&label=phpstan"></a>
<a href="https://github.com/elpandape/filament-permission/actions/workflows/code-style.yml"><img alt="pint" src="https://img.shields.io/github/actions/workflow/status/elpandape/filament-permission/code-style.yml?branch=main&style=for-the-badge&label=pint"></a>
</p>

Roles y permisos para **Filament 5** sobre **`spatie/laravel-permission` 8**.

El catálogo de permisos **lo declara el código**: el paquete recorre los Resources, Pages y Widgets
que un panel tiene registrados y produce un mapa de entidades y acciones sin una sola consulta y sin
instanciar ningún componente. Un comando concilia ese catálogo con la tabla `permissions` **en las
dos direcciones** —crea lo que falta y borra lo que ya nadie declara—, y un guardián impide que el
panel arranque si una Page o un Widget registrado no dice de qué permiso depende.

> [!NOTE]
> Este paquete se inspira abiertamente en
> [`bezhanSalleh/filament-shield`](https://github.com/bezhanSalleh/filament-shield), que es quien
> definió cómo se ve la autorización dentro de un panel de Filament y de donde salen tanto la idea
> de derivar el catálogo de permisos del propio panel como buena parte de la estructura de este
> documento. No es un fork ni un reemplazo directo: donde este paquete decide distinto lo hace a
> propósito, y cada decisión está razonada en
> [Diferencias con `filament-shield`](#diferencias-con-filament-shield).

## Índice

- [Características](#características)
- [Compatibilidad](#compatibilidad)
- [Instalación](#instalación)
- [Uso](#uso)
  - [El catálogo](#el-catálogo)
  - [Permisos a medida](#permisos-a-medida)
  - [Permisos declarados por una clase](#permisos-declarados-por-una-clase)
  - [Recursos: autorización por Policy](#recursos-autorización-por-policy)
  - [Páginas y widgets: los traits](#páginas-y-widgets-los-traits)
  - [El guardián del panel](#el-guardián-del-panel)
  - [El CRUD de roles](#el-crud-de-roles)
  - [La matriz de permisos](#la-matriz-de-permisos)
  - [Super-admin opcional](#super-admin-opcional)
- [Configuración](#configuración)
- [Comandos](#comandos)
  - [`filament-permission:sync`](#filament-permissionsync)
  - [`make:permission-policy`](#makepermission-policy)
- [Traducciones](#traducciones)
- [Por qué lanza en vez de denegar](#por-qué-lanza-en-vez-de-denegar)
- [Qué deja fuera, a propósito](#qué-deja-fuera-a-propósito)
- [Diferencias con `filament-shield`](#diferencias-con-filament-shield)
- [Limitaciones conocidas](#limitaciones-conocidas)
- [Versionado y actualización](#versionado-y-actualización)
- [Tests y desarrollo](#tests-y-desarrollo)
  - [Las puertas](#las-puertas)
  - [Los archivos que las gobiernan](#los-archivos-que-las-gobiernan)
  - [La aplicación de test](#la-aplicación-de-test)
  - [El CI](#el-ci)
- [Changelog](#changelog)
- [Contribuir](#contribuir)
- [Seguridad](#seguridad)
- [Créditos](#créditos)
- [Licencia](#licencia)

> [!TIP]
> Con leer las tres secciones siguientes —**Características**, **Compatibilidad** e
> **Instalación**— el paquete queda instalado, cableado y sincronizado. Todo lo que viene después
> es referencia: se consulta cuando hace falta, no se lee de corrido.

---

## Características

- 🔎 **Descubre.** Un `PanelDiscovery` recorre el panel y produce un `PermissionCatalog`:
  `Entity → Ability[]`. Sin consultas y sin instanciar clases —`class_basename()` e
  `is_a($fqcn, X::class, true)` responden lo mismo que montar el objeto—.
- 🔑 **Nombra en un solo sitio.** `PermissionKey::for()` es el único lugar donde vive el formato.
  Por defecto es `entidad.acción`, con la **entidad primero** (`security/users.update`), que es lo que
  haría significativo un `security/users.*` si algún día se activase el comodín de spatie, cuyo
  `WildcardPermission` parte por `.` y `,`.
- 🔄 **Sincroniza y poda.** `filament-permission:sync` es el único punto del paquete que escribe
  permisos. Crea lo que falta con un `insert` masivo, informa de los huérfanos y **solo los borra
  con `--prune` explícito**.
- 🛡️ **Autoriza tres superficies**: los Resources por Policy (con un generador que escribe una de
  cuatro líneas), las Pages con el trait `AuthorizesPage` y los Widgets con `AuthorizesWidget`.
- 🚧 **Cierra el fallo abierto.** `PanelGuard` recorre al arrancar lo que el panel tiene registrado
  y **lanza** si algo no declara permiso ni se ha excluido a mano. No hay modo silencioso: o el
  panel arranca o no arranca.
- ⚖️ **Reparte el poder con invariantes.** El CRUD de roles trae una matriz de permisos con
  pestañas por origen, una rejilla de entidades contra abilities para los Recursos y tarjetas para
  todo lo demás, columnas y casillas en bandas según hasta dónde llega cada ability, nombres
  legibles, buscador y plegado — y cuatro reglas que ninguna pantalla puede saltarse.
- 👑 **Super-admin opcional**, apagado de fábrica, implementado sincronizando todos los permisos al
  rol y no con `Gate::before` ni con el comodín.
- 🌍 **Habla el idioma que quieras.** Los textos fijos del panel viven en `resources/lang/`, con
  inglés de fábrica y español incluido de serie; se publican y se editan, o se añade un idioma
  nuevo, igual que la configuración.
- ✅ **Se sostiene con puertas, no con confianza.** 303 tests, cobertura de líneas y de tipos al
  100 %, PHPStan en `level: max`, Rector y Pint en modo veredicto, y una matriz de CI que resuelve
  el árbol de dependencias en limpio para que los requisitos de abajo sean medidos y no estimados.

## Compatibilidad

| `elpandape/filament-permission` | PHP | Filament | Laravel (`illuminate/*`) | `spatie/laravel-permission` |
|---|---|---|---|---|
| `1.x` | `^8.5` | `^5.7` | `^13.0` | `^8.0` |

El paquete declara además `symfony/console` y `symfony/http-kernel`, ambos `^8.0`, porque los
importa directamente. Los dos llegan de forma transitiva en cualquier aplicación Laravel completa,
pero un paquete declara lo que importa: apoyarse en el grafo de dependencias de otro es una rotura
esperando al día en que ese grafo cambie. Por la misma razón las cuatro dependencias de Laravel son
`illuminate/console`, `illuminate/contracts`, `illuminate/database` e `illuminate/support`, y no
`laravel/framework` entero.

> [!NOTE]
> **El suelo de Filament es `^5.7` porque está medido, no estimado.** Ponía `^5.0` hasta que el CI
> empezó a resolver el árbol de dependencias con `--prefer-lowest`, que instala la versión más
> vieja que cada constraint todavía permite: sobre Filament 5.6.5 fallan cuatro tests de la matriz
> de permisos, y sobre 5.7.0 la suite vuelve en verde. Un suelo que nadie ha instalado nunca es una
> afirmación, no un requisito — ver [El CI](#el-ci) para la pata de la matriz cuyo trabajo entero
> es mantener honestos estos números.

> [!IMPORTANT]
> En `spatie/laravel-permission` el paquete **no exige** ninguna configuración concreta, pero está
> escrito y probado con `register_permission_check_method => false`, es decir, sin engancharse al
> Gate. Con esa clave en `true`, un permiso que se llame igual que una ability cortocircuita la
> Policy antes de que se ejecute.

## Instalación

**1. Instalar el paquete.**

```bash
composer require elpandape/filament-permission
```

El provider se registra solo (`extra.laravel.providers`).

**2. Publicar la configuración.**

```bash
php artisan vendor:publish --tag=filament-permissions-config
```

Y, si vas a reescribir alguna palabra del panel o a añadir un idioma, la traducción:

```bash
php artisan vendor:publish --tag=filament-permissions-translations
```

Y, solo si vas a redibujar la propia matriz, sus vistas de Blade:

```bash
php artisan vendor:publish --tag=filament-permissions-views
```

> [!WARNING]
> **Ese tercer tag es el que hay que pensarse dos veces.** Una vista publicada deja de seguir al
> paquete, y dos de esos archivos llevan marcado que parece decorativo y no lo es:
> `permission-list.blade.php`, que dibuja las casillas en bandas de una tarjeta, y
> `permission-grid-row.blade.php`, que dibuja una fila de la rejilla de Recursos. Las dos conservan
> en cada casilla las clases `.fi-fo-checkbox-list-option` y `.fi-fo-checkbox-list-option-label` de
> Filament porque son las que consulta su propio componente de Alpine, así que quitar cualquiera de
> las dos deja `bulkToggleable()` pintado en pantalla y muerto de hecho; y en la rejilla la misma
> regla corre al revés, porque una celda sin checkbox dentro tampoco puede llevarlas. Y las dos
> montan `<x-filament-forms::field-wrapper>` a mano porque una vista propia nunca pasa por
> `wrapEmbeddedHtml()`, de modo que sin él el campo pierde en silencio su mensaje de validación.

**3. Publicar los assets de Filament.**

```bash
php artisan filament:assets
```

**Este paso no es opcional.** La matriz trae hoja de estilos propia, que el provider registra con
`FilamentAsset::register()`, y el CSS del panel de Filament se publica purgado a las clases que
referencian sus propias vistas: una clase que invente este paquete llega sin ninguna regla detrás.
Sin ese comando **la pantalla de roles cae a una lista de casillas sin estilar**, y no hay excepción,
ni aviso, ni una línea en el log: solo una pantalla que parece rota. Vuelve a ejecutarlo después de
cada actualización del paquete, porque lo que carga el navegador es la copia de `public/`, no el
archivo de `resources/css/`.

**4. Enchufar el panel.**

```php
use ElPandaPe\FilamentPermission\Filament\FilamentPermissionPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // …
        ->plugin(FilamentPermissionPlugin::make());
}
```

El plugin hace dos cosas: registra el Resource de roles —el descubrimiento del panel solo alcanza
lo que vive bajo `app/`, así que si no se le entrega aquí no existe— y arranca el `PanelGuard`.

> [!WARNING]
> **A partir de este momento el panel no arrancará** hasta que cada Page y cada Widget registrado
> declare su permiso o esté excluido. Es el comportamiento buscado, no un efecto secundario: ver
> [Por qué lanza en vez de denegar](#por-qué-lanza-en-vez-de-denegar).

**5. Declarar los permisos de lo que ya tienes.**

Tres gestos, uno por superficie:

```bash
# Resources: una Policy fina por cada uno
php artisan make:permission-policy "App\Filament\Resources\Security\Users\UserResource"
```

```php
// Pages y Widgets: un trait
use ElPandaPe\FilamentPermission\Filament\AuthorizesPage;
use ElPandaPe\FilamentPermission\Filament\AuthorizesWidget;

final class Invoices extends Page   { use AuthorizesPage; }
final class Revenue  extends Widget { use AuthorizesWidget; }
```

```php
// config/filament-permissions.php — lo que no debe llevar permiso
'discovery' => [
    'exclude' => [
        Filament\Pages\Dashboard::class,
        Filament\Widgets\AccountWidget::class,
    ],
],
```

**6. Sincronizar.**

```bash
php artisan filament-permission:sync
```

Crea en la tabla `permissions` lo que el panel declara e informa de lo que sobra. Es el único punto
del paquete que escribe permisos, y sus opciones están en
[`filament-permission:sync`](#filament-permissionsync).

Con esto el panel arranca, el Resource de roles está en el menú y la matriz de permisos ya ofrece
lo que el catálogo conoce. Lo que sigue es la referencia.

---

## Uso

### El catálogo

| Origen | Entidad | Acciones |
|---|---|---|
| Resource | su **slug** (`security/users`) | las de `policies.methods` |
| Page suelta | el basename en kebab | `view` |
| Widget | el basename en kebab | `view` |
| Clase que implemente `DefinesPermissions` | lo que declare | lo que declare, sin inferir nada |
| Clave de `custom` en la configuración | ella misma | las que declare |

Qué produce eso, de principio a fin. Dado un panel que registra esto:

```php
// Un Resource cuyo slug es 'security/users'
App\Filament\Resources\Security\Users\UserResource::class

// Una página suelta y un widget
App\Filament\Pages\Reports\Overview::class          // basename de la clase: Overview
App\Filament\Widgets\StatsOverview::class           // basename de la clase: StatsOverview
```

```php
// config/filament-permissions.php
'custom' => [
    'billing' => ['view', 'export'],
],
```

`filament-permission:sync` escribe exactamente estas filas en la tabla `permissions` de spatie:

```
security/users.viewAny          security/users.restore
security/users.view             security/users.restoreAny
security/users.create           security/users.forceDelete
security/users.update           security/users.forceDeleteAny
security/users.delete           security/users.reorder
security/users.deleteAny        security/users.replicate

overview.view                   stats-overview.view

billing.view                    billing.export
```

Doce del Resource, una de la página y otra del widget, dos escritas a mano — **17 filas, y ninguna
tecleada dos veces**. La página y el widget se llevan `view` y nada más, porque una pantalla o se
abre o no se abre; las doce salen de `policies.methods`, así que añadir una decimotercera ahí añade
una columna a todos los Resources a la vez.

Tres decisiones que conviene conocer:

- **El sufijo del permiso es el nombre del método de Policy**, no una lista inventada aparte.
  Permiso y ability no pueden divergir por descuido.
- **La entidad de un Resource sale de su slug, no del `class_basename` del modelo.** Con el
  basename, `App\Models\Blog\Category` y `App\Models\Shop\Category` producen la misma clave y se
  conceden entre sí en silencio. Cuando dos entidades reclaman la misma clave con etiquetas
  distintas, el catálogo **lanza `EntityCollision` al construirse** en vez de fusionarlas.
- **Una clave de entidad no puede contener un punto**, y `Entity` lo rechaza en el constructor.

> [!IMPORTANT]
> Lo del punto no es orden: la matriz de roles dibuja cada lista en la ruta de estado
> `permissions.<clave>`, y Livewire parte una ruta de estado por puntos. Una clave `shop.orders`
> apunta a `permissions → shop → orders` mientras el array que rellena el formulario se escribe con
> `shop.orders` entera: las dos mitades dejan de encontrarse, la lista nace vacía y **el primer
> guardado deja el rol sin ningún permiso**. Medido. La barra de un slug (`security/users`) es
> inofensiva; el punto no.

### Permisos a medida

```php
// config/filament-permissions.php
'custom' => [
    'security/users' => ['impersonate'],  // se funde en la entidad que ya existe
    'reports'        => ['view', 'export'], // abre su propia tarjeta, pestaña «A medida»
],
```

Se descubren **los últimos**, después de Resources, Pages y Widgets, que es justo lo que permite
que una clave que ya existe encuentre su entidad en el catálogo y se le añadan las acciones sin
chocar con él.

Fundirse en un Resource cuesta más que fundirse en una Page, y conviene saberlo antes de escribir la
línea: la pestaña de Recursos es [una rejilla](#la-matriz-de-permisos), así que una ability que
declara una sola entidad abre igualmente **una columna a lo ancho de todas las filas**, y las demás
dibujan un punto debajo. Es lo buscado —una columna que nadie más declara es justo como la pantalla
dice quién la tiene—, pero es la razón de que una ability que merezca varios Resources merezca
dárselas a la vez.

### Permisos declarados por una clase

```php
use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;

final class Invoices extends Page implements DefinesPermissions
{
    public static function permissionEntity(): Entity
    {
        return new Entity('billing/invoices', 'Facturas');
    }

    /** @return array<int, Ability> */
    public static function permissionAbilities(): array
    {
        return [new Ability('view'), new Ability('export')];
    }
}
```

Implementarlo cuenta como declarar permiso: el guardián lo acepta sin trait. El **origen** no se
declara — lo estampa quien descubre la clase, que es el único que lo sabe.

### Recursos: autorización por Policy

Filament autoriza los Resources con `Gate::forUser($user)->inspect($ability, …)`, así que la cadena
Filament → Gate → Policy → `hasPermissionTo()` funciona incluso con spatie desenganchado del Gate.
La Policy generada es fina y no crece con el proyecto:

```php
final class UserPolicy extends ResourcePolicy
{
    protected function entity(): Entity
    {
        return new Entity('security/users', 'Usuario');
    }
}
```

La escribe [`make:permission-policy`](#makepermission-policy), que espeja el namespace del modelo:
`App\Models\Security\User` → `app/Policies/Security/UserPolicy.php`.

> [!NOTE]
> Añadir un método a `policies.methods` crea su permiso en el catálogo, pero **`ResourcePolicy` no
> crece con él**: hace falta declarar ese método en la Policy que lo necesite, o el Gate no
> encontrará a quién preguntar.

### Páginas y widgets: los traits

```php
use ElPandaPe\FilamentPermission\Filament\AuthorizesPage;
use ElPandaPe\FilamentPermission\Filament\AuthorizesWidget;

final class Invoices extends Page   { use AuthorizesPage; }
final class Revenue  extends Widget { use AuthorizesWidget; }
```

Son dos traits y no uno porque las jerarquías no son simétricas: `canAccess()` gobierna una página
y `canView()` un widget, y ese segundo método vive en `Filament\Widgets\Widget`, no en su trait.

> [!IMPORTANT]
> **`AuthorizesPage` declara `canAccess(array $parameters = []): bool`, con la firma ancha, y eso
> no es cosmético.** PHP inserta los métodos de un trait en la tabla de la clase, así que se les
> aplica LSP contra el padre: **estrechar la firma es un fatal de compilación**, ensancharla es
> legal. La firma ancha coincide exactamente con
> `Filament\Resources\Pages\Page::canAccess(array $parameters = [])` y ensancha la de
> `Filament\Pages\Concerns\CanAuthorizeAccess::canAccess()`, así que el mismo trait sirve en las
> dos jerarquías. Un trait que declarase `canAccess(): bool` reventaría con fatal sobre cualquier
> página de un Resource.

Aun así, **el trait de página solo tiene sentido en páginas sueltas**: el `canAccess()` de una
página de Resource ignora sus parámetros y delega, y la puerta real de esas páginas es
`Resource::canAccess()`, que ya va por Policy.

### El guardián del panel

`PanelGuard` corre en el `boot()` del plugin y **lanza `UndeclaredComponent`** si una Page o un
Widget registrado no compone uno de los dos traits, no implementa `DefinesPermissions` y no está en
`discovery.exclude`. La excepción nombra las clases y dice las tres salidas.

La vía de escape para lo que no debe llevar permiso —el Dashboard, el widget de la cuenta— es una
línea de configuración, desplegable sin tocar código:

```php
'discovery' => [
    'exclude' => [
        Filament\Pages\Dashboard::class,
        Filament\Widgets\AccountWidget::class,
    ],
],
```

Por qué lanza en vez de esconder la pantalla, y por qué en runtime el paquete hace justo lo
contrario, está en [Por qué lanza en vez de denegar](#por-qué-lanza-en-vez-de-denegar).

### El CRUD de roles

Es la pantalla que reparte el poder, así que es la que más invariantes lleva. **Cada una tiene su
test y cada una se ha roto a propósito.**

1. **Nadie concede un permiso que no posee.** Las opciones de cada lista se filtran por lo que
   ostenta quien edita, y salen **del catálogo**, no de la tabla `permissions`: una fila que
   alguien colara en la base de datos nunca llega a ofrecerse. La pantalla además lo dice — un
   callout cuenta cuántos permisos se muestran de cuántos existen, porque una matriz con tres
   casillas de veinticuatro parece rota si no se explica. Eso es el valor por defecto y no el
   techo: el grupo `grants`, justo debajo, lo relaja en una dirección y lo estrecha en la otra.
2. **El rol de máximo privilegio no se edita, no se vacía y no se borra desde la pantalla. Ni el
   propio rol de quien edita.** Los dos resguardos corren en `authorizeAccess()`, que `EditRecord`
   invoca desde `mount()` **y** desde `hydrate()`, así que también en la petición que guarda. Ese
   nombre está además reservado en la validación del formulario, comparado sin distinguir
   mayúsculas, porque la base de datos sí distingue y `Super-Admin` junto a `super-admin` serían
   dos filas.
3. **Lo que la pantalla no muestra no se puede borrar desde la pantalla.**
   `PermissionGrant::reconcile()` arrastra intacto todo lo que el formulario no ofreció y solo toca
   lo que sí. Es la corrección directa a la destrucción silenciosa del paquete de referencia, donde
   una pestaña apagada no dehidrata sus casillas y `syncPermissions()` las borra.
4. **Lo que llega del navegador se intersecta contra lo ofrecido antes de tocar la base de datos.**
   Nunca por lista negra sobre `$data`. Y **la validación de Filament no es esa contención**: un
   `CheckboxList` valida su propio estado contra sus propias opciones, así que una **clave de grupo
   sin componente detrás no genera regla alguna y pasa limpia**. Medido. Lo único que la para es
   `PermissionGrant`, y por eso `submitted()` aplana con `Arr::flatten()` y no con un bucle de un
   nivel: lo que llega es un payload de un navegador y uno hecho a mano puede anidar lo que quiera.

**Delegar sin poseer.** Un administrador cuyo rol solo lleva `security/roles.*` no posee nada más,
así que por la invariante 1 la matriz no le dibuja ni una casilla y no puede montar un perfil para
nadie. Para eso está el grupo `grants`:

```php
'custom' => ['security/roles' => ['delegate']],

'grants' => [
    'unrestricted' => 'security/roles.delegate',
    'reserved' => ['billing/*.forceDelete'],
],
```

- **`unrestricted`** nombra un permiso. A quien lo posee se le ofrece el catálogo entero en vez de
  solo lo que posee. `null`, el valor por defecto, desactiva el levantamiento. El nombre no tiene
  nada de especial — pero nombrarlo aquí no lo hace existir. El catálogo lo declara el código, así
  que un permiso que ningún componente declara hay que declararlo a mano en
  [`custom`](#permisos-a-medida) antes de que `filament-permission:sync` lo cree:

  ```php
  'custom' => [
      'security/roles' => ['delegate'],
  ],
  ```

  Sin ese paso el levantamiento no se dispara nunca, porque nadie puede poseer un permiso que no
  existe — y una fila creada a mano en su lugar es justo lo que `sync --prune` borra.
- **`reserved`** nombra permisos que no se le ofrecen a nadie que no los posea, **ni siquiera a
  quien posee `unrestricted`**. Nombres exactos o comodines, comparados con `Str::is()`.

Los dos pasos corren en este orden, y la resta va la última para que ninguna configuración permita
que `unrestricted` alcance un permiso reservado:

```
ofrecidos = posee unrestricted ? catálogo entero : catálogo ∩ posee
ofrecidos = ofrecidos − (reservados − posee)
```

| Quien edita | Se le ofrece |
|---|---|
| Posee el catálogo entero (un super-admin) | Todo: para él `reservados − posee` es vacío |
| Posee `unrestricted` y ninguno de los reservados | El catálogo entero **menos** los reservados |
| Posee un reservado concreto | Ese también, porque lo posee |
| Cualquier otro | Exactamente lo que posee |

Nada de esto toca la segunda capa: `PermissionGrant::reconcile()` sigue intersecando lo que mandó el
navegador contra lo ofrecido, y lo ofrecido es lo que produce esta regla.

Consecuencia de la 3 que sorprende y es correcta: **borrar un rol exige más que editarlo.** Si al
desmarcar todo lo que se ve queda algo dentro, es que ese rol alcanza más lejos de lo que quien
mira puede ver, y entonces no se ofrece el borrado.

> [!NOTE]
> La tabla de roles **no tiene acción de edición ni acciones en lote**, y eso es una decisión. Una
> acción de Filament con `url()` **sigue siendo montable desde el servidor si además tiene
> `action()`**: lo que decide es `isDisabled()`, no `isVisible()` ni que pinte un enlace. Una
> `EditAction` de tabla ejecuta su propio `$record->update($data)` sin pasar por `EditRole` ni por
> sus resguardos. Las filas enlazan a la pantalla de detalle, que no tiene nada que montar, y desde
> ahí se pasa a editar cuando está permitido.

### La matriz de permisos

**Cuatro pestañas, una por origen** —Recursos, Páginas, Widgets, A medida—, cada una con el recuento
de lo que ese grupo ofrece. Hay buscador sobre etiquetas y claves, plegar y desplegar todo, y **una
pestaña inactiva que contenga coincidencias se resalta**, porque de otro modo un resultado fuera de
la pestaña abierta es indistinguible de no haber resultados. Lo que se dibuja *dentro* de una
pestaña no es igual en las cuatro, y esa diferencia es esta sección entera.

**La pestaña de Recursos es una rejilla**: entidades en las filas, abilities en las columnas, una
sola tarjeta para todo el origen. Las otras tres conservan la tarjeta — una entidad que declara
varias abilities tiene la suya, con su etiqueta legible, su clave debajo, un contador
`concedidos/total` de color y sus casillas en bandas; una entidad que declara una sola pasa a ser
una fila de la tarjeta agrupada.

**Por qué la rejilla se queda en Recursos.** La heterogeneidad está entre orígenes y no dentro de
ellos, y las pestañas ya separan orígenes: un Resource declara las doce de `policies.methods`, una
Page declara una, un Widget declara una, y una entidad a medida declara lo que diga la
configuración. Cruzar filas con columnas solo se paga donde todas las filas declaran las mismas
abilities. Los Resources lo hacen, así que su rejilla sale maciza; una rejilla sobre Páginas tendría
una sola columna, que es una lista con una cabecera encima; y una sobre `custom` sería casi toda
huecos. **Lo decide un único predicado**, `PermissionMatrixLayout::drawsGrid()`, y se lo preguntan
tres sitios: el esquema de edición, el de detalle y la lista de identificadores de tarjeta a la que
despacha el plegar todo. Un cuarto sitio escribiendo `$origin === EntityOrigin::Resource` a mano es
justo por donde los tres se separarían, y el síntoma es lo bastante discreto como para llegar a
producción: un desplegar todo que deja una tarjeta cerrada.

Dos decisiones, y el orden entre ellas sostiene algo: **`partition()` corre primero y `drawsGrid()`
después.** Lo que declare exactamente una ability se va a la tarjeta agrupada sea cual sea su
origen, así que un proyecto que recorte `policies.methods` a un solo método nunca acaba con una
rejilla de una columna; lo que queda es lo que el predicado dibuja después, o como rejilla o como
una tarjeta por entidad. Por eso la pestaña de Recursos puede llevar las dos tarjetas a la vez.

**Qué gana la rejilla.** «¿Quién puede borrar para siempre?» pasa a ser una mirada por una columna.
Con una tarjeta por entidad, esa misma pregunta obligaba a abrirlas todas y a leer las mismas doce
etiquetas una vez por entidad, con la respuesta repartida en una pantalla de alto cada vez:
presente, e ilegible.

**La cabecera de una columna lleva la forma corta y una marca `lote`.** Doce etiquetas completas no
caben: una columna tiene `3.5rem` de base y crece con su grupo, nunca con su contenido, mientras que
«Eliminar definitivamente en lote» son 32 caracteres. Pero tampoco son doce palabras: son nueve y un
modificador. `delete` y `deleteAny` son las dos «Eliminar», `restore` y `restoreAny` las dos
«Restaurar», `forceDelete` y `forceDeleteAny` las dos «Definitivo», y lo que distingue cada pareja
es una pastilla `lote` pequeña, dibujada en el color del alcance de esa columna.
`PermissionLabel::abilityShort()` lee primero **`labels.abilities_short`** —la anulación del
consumidor, y el único eslabón que se escribe cuando ya se sabe cómo se llama la ability propia—,
después `resources/lang/{locale}/roles.php`, y **cae a la etiqueta completa y no a un hueco**: una
ability que nadie acortó se lee como una palabra larga en una columna estrecha, que queda feo,
mientras que una cabecera de columna vacía es inservible. La frase entera se queda a un hover en el
`title` de la cabecera, y es esa frase, no la palabra corta, la que va a la etiqueta de lector de
pantalla de cada celda: la celda no lleva palabras propias, y las dos cabeceras que la nombran están
una fila arriba y una columna al lado.

**`viewAny` no lleva marca de lote, y es deliberado.** El conjunto son tres nombres escritos a mano
en `PermissionLabel` —`deleteAny`, `restoreAny`, `forceDeleteAny`— en vez de derivarse del sufijo
`Any`, que también atraparía a `viewAny`. Esa solo lista; no actúa sobre todos los registros a la
vez. Marcarlo nombraría mal lo que el permiso concede, justo en la pantalla cuyo trabajo entero es
repartir poder, y el test fija las dos direcciones: tres columnas con `data-bulk="true"` y `viewAny`
con `false`.

**Las columnas siguen agrupadas y teñidas por alcance**, en el mismo orden `read`, `write`,
`remove`, `destroy`, `other` que usan las bandas, cada grupo con la palabra de su alcance sobre las
cabeceras y un filete en el borde de inicio con su color, más grueso en los dos que pueden perder
datos y discontinuo en `other`. Aquí es donde la rejilla rinde más que las tarjetas: una banda teñía
las casillas de una entidad, **un grupo de columnas tiñe todas las filas a la vez**, y una celda
concedida se baña en el color de su alcance — así que un bloque de tono de peligro pegado al borde
derecho se lee como «este rol llega a lo irreversible en todo», sin una sola palabra.

**Una celda bajo una columna que su fila no declara es un punto, nunca una casilla vacía.** Una
casilla sin marcar se leería como «declarado y denegado», que es un hecho distinto de «aquí no
existe». Los dos tooltips además cambian según la pantalla: al editar, que no está entre los que
puedes conceder; en el detalle, que esta entidad no lo declara. El caso no es hipotético — una
ability de `custom` fundida en un solo Resource abre una columna a lo ancho de toda la rejilla, y
todas las demás filas enseñan el punto debajo.

**Lo que no cambió es la forma del estado.** Cada fila sigue siendo un `CheckboxList` entero bajo
`permissions.<entidad>`, exactamente lo que era la lista de una tarjeta, así que
`PermissionGrant::reconcile()`, `RoleForm::stateFor()`, `fillForm()` y
`assertSchemaComponentStateSet()` lo alcanzan igual que siempre: el rediseño es dibujo y nada más.
Es también la razón de que cada fila conserve su marcar y desmarcar propios, en dos botones de icono
que dicen «toda esta fila» — en una rejilla, un control que marca todo lo que se ve queda una fila
por encima de otro que marca la matriz entera, así que el de la fila nombra la fila y el de la barra
nombra todos los permisos.

**Lo que sobrevive del dibujo anterior, y dónde se aplica ahora:**

| Pieza | Dónde se dibuja hoy |
|---|---|
| La tarjeta de entidad, con las casillas en bandas | Páginas, Widgets y A medida, para lo que declare más de una ability |
| La tarjeta agrupada, una fila por entidad | Las cuatro pestañas, para lo que declare exactamente una |
| La barra de concesión | Solo en la cabecera de la tarjeta de entidad — una rejilla no tiene cabecera por entidad donde ponerla, y cada fila lleva en su lugar su propio recuento `concedidos/total` |
| La insignia `concedidos/total` | Todas las tarjetas; en la de la rejilla cuenta el origen entero |
| La palabra de un alcance, su color y su filete | En una tarjeta, a lo largo de una banda de casillas; en la rejilla, a lo ancho de un grupo de columnas |
| La leyenda de alcances bajo las pestañas | Las dos pantallas, nombrando solo los alcances que están en pantalla |
| El resumen del rol | La pantalla de detalle, intacto |

La pantalla de detalle **espeja la de edición**: mismos orígenes, mismas entidades, mismo orden, las
mismas columnas y las mismas palabras, con cada acción marcada como concedida o no. Es la única
pantalla que también enseña un permiso que el catálogo ya no declara —un huérfano—, porque la de
edición solo ofrece lo que el catálogo conoce y ahí ese resto desaparecería del único sitio que
podía denunciarlo.

**En una tarjeta, las casillas se ordenan en bandas por alcance.** No es una lista plana: una banda
por cada `AbilityScope` presente, siempre en el orden `read`, `write`, `remove`, `destroy`, `other`,
cada una con la palabra de su alcance y un filete en el borde de inicio con su color —gris para
`read` y para `other`, el tono de información para `write`, el de aviso para `remove`, el de peligro
para `destroy`—. El filete engorda en los dos que pueden perder datos y se vuelve discontinuo en
`other`. Es el motivo entero del rediseño, en cualquiera de los dos dibujos: sin él, una pantalla
cuyo único trabajo es repartir poder dibujaba «Ver listado» y «Eliminar definitivamente en lote»
como la misma casilla. Una banda vacía no se dibuja: al editar, las bandas de una tarjeta cubren lo
que quien edita puede conceder, así que un alcance del que no puede repartir nada ni aparece; en el
detalle cubren lo que el catálogo declara. La rejilla resta igual, una dimensión más allá: una
columna existe solo si alguna fila ofrece esa ability, así que a quien no pueda conceder nada
irreversible no se le enseña ninguna columna irreversible. La leyenda de debajo de las pestañas
nombra solo los alcances que están en pantalla, con un pie para cada uno.

**La barra de concesión responde «¿hasta dónde llega este rol?» sin abrir nada.** En la cabecera de
cada tarjeta de entidad —que desde el rediseño quiere decir las pestañas de Páginas, Widgets y A
medida—, junto al contador `concedidos/total`, un segmento por cada ability que esa tarjeta dibuja,
lleno si está concedida y hueco si no, agrupados por alcance en el mismo orden que las bandas de
debajo, de modo que la barra y la lista son la misma forma dos veces. Cada segmento lleva su propio
tooltip, `ability — estado`. En la pantalla de edición la barra se calcula sobre el estado del
formulario con `Get`, la misma fuente que el contador que lleva al lado; en la de detalle, sobre los
permisos que el rol posee.

**Las entidades de una sola ability se agrupan en una tarjeta por origen.** Una Page, un Widget o
una entidad a medida que declara una sola ability es una tarjeta con una casilla dentro, y una
pestaña llena de eso es casi todo envoltorio. `PermissionMatrixLayout::partition()` las aparta y
cada una pasa a ser una fila dentro de una única tarjeta por origen: la etiqueta, la clave y la
casilla. La ability se nombra una sola vez, en la descripción de esa tarjeta, y eso es lo que impide
que una Page se etiquete «Ver ficha», una frase sobre registros que no dice nada cierto de una
pantalla. Cuando la tarjeta agrupada reúne más de una ability distinta, la descripción lo dice y
cada fila lleva la suya.

**Ese reparto cuenta lo que el catálogo declara, nunca lo que quien mira puede conceder.** Partir
por lo concedible maquetaba el mismo panel de forma distinta para dos personas, metiendo un Resource
de doce abilities en la tarjeta agrupada para quien solo poseía una — y ahora además lo sacaría de
la rejilla, con lo que dos administradores ni siquiera estarían leyendo la misma figura. Por eso a
`partition()` se le entrega `count($catalog->abilitiesFor(…))` como contador y no la lista de lo
ofrecido, en las dos pantallas.

**La pantalla de detalle se abre con la composición del rol.** La encabeza un resumen: el nombre, el
guard y cuándo se creó —la fecha exacta va en el tooltip— a un lado, una columna por cada alcance
que el catálogo declara en el centro (`concedidos / declarados`, la palabra del alcance y un filete
de su color), y el total al otro. **Un alcance declarado pero no concedido conserva su columna, a
cero y con el filete hueco**: quitarla haría que «este rol no llega a lo irreversible» —que es una
respuesta— se viera igual que «este panel no declara nada irreversible». El total se cuenta contra
el catálogo, así que un permiso que el catálogo ya no declara no lo infla; ese tiene su propia
sección más abajo.

Detalles de implementación que no se deben deshacer sin leer antes su porqué en el código:

- Plegar una tarjeta **no retira sus casillas del DOM** (`collapsible()` es CSS), así que plegar no
  pierde datos al guardar.
- El buscador y el plegado viven en **Alpine**, sin binding de Livewire: un campo bound haría un
  viaje al servidor por pulsación para filtrar veinte tarjetas en el cliente. Una fila de la rejilla
  se filtra con el `visibleJs()` del propio Filament, que pinta
  `x-bind:class="{ 'fi-hidden': … }"` sobre el envoltorio del componente y deja la fila en el DOM
  con su estado; una tarjeta usa `x-show`. Una tarjeta cuyas entidades no coincidan ninguna se
  esconde entera, por `groupSearchAttributes()`.
- El resaltado de pestaña va por **`x-bind:style`, nunca `x-bind:class`**: el botón de pestaña de
  Filament ya trae su propio `x-bind:class`, y dos atributos con el mismo nombre dejan el segundo
  descartado en silencio.
- La pestaña se identifica con `->key($origin->value)` y solo se *etiqueta* con las palabras.
  Filament deriva la clave de una pestaña de su etiqueta, así que dos orígenes que una
  configuración publicada hubiera nombrado igual colapsarían en una sola y un grupo entero de
  casillas quedaría inalcanzable.
- La lista en bandas y la fila de la rejilla sustituyen las dos el marcado de `CheckboxList` con
  **`->view()`, una anulación por componente** — `ViewComponent::toHtml()` solo cae a su HTML
  embebido cuando `hasView()` es falso, y `CheckboxList` no declara `$defaultView`. **Nada del
  estado del campo cambia**: misma ruta de estado, mismas opciones, misma validación, así que
  `fillForm()` y `assertSchemaComponentStateSet()` lo alcanzan igual que antes.
- Las dos vistas conservan el envoltorio `x-load` y el `checkboxListFormComponent` de Filament en
  vez de reimplementarlos, que es lo que mantiene vivo `bulkToggleable()`. Ese componente de Alpine
  busca sus casillas consultando `.fi-fo-checkbox-list-option` y lee su texto de
  `.fi-fo-checkbox-list-option-label`, así que **las dos clases siguen en cada fila y en cada
  celda** aunque sea el paquete quien dibuja el marcado. En la rejilla corta además en el otro
  sentido: **una celda sin checkbox dentro tampoco puede llevar `.fi-fo-checkbox-list-option`**,
  porque el toggle saca un `input` de cada opción que encuentra y una sola celda muerta desactiva
  el marcar todo de esa fila.
- Una vista propia **no recibe el field wrapper de balde**: el camino embebido llama a
  `wrapEmbeddedHtml()` al salir y `render()` no, así que las dos vistas montan
  `<x-filament-forms::field-wrapper>` ellas mismas. Sin él, el campo pierde en silencio su mensaje
  de validación, que es lo único que alguien necesita cuando le rechazan un guardado.
- **Las vías de la rejilla son bases de flex, no un `grid-template-columns`.** Cada grupo de
  columnas es `flex: <n> 0 calc(<n> * var(--fp-cell))`, así que el ancho de una vía sale de cuántas
  columnas lleva y jamás de lo que hay dentro — que es lo que mantiene alineadas bajo una misma
  cabecera unas filas que son elementos separados del DOM, y al editar todas *lo son*: cada una es
  un `CheckboxList` que Filament monta en su propio envoltorio. Un `repeat(var(--fp-cols), …)` que
  no llegue a sustituirse colapsa la rejilla entera en una columna y no lo denuncia nadie.
- **La cabecera es hermana de las filas al editar, y parte de la misma vista en el detalle.** Cada
  fila de edición es un componente de formulario propio y ninguna puede llevar la cabecera de todas,
  así que `gridHead()` se renderiza aparte; la rejilla de solo lectura no es un componente de
  formulario, así que lleva cabecera y filas en una sola vista.
- **La rejilla se desplaza de lado en vez de ensanchar la página**: `.fp-grid-scroll` alrededor de
  la vista de solo lectura, y `[id^="permission-card-grid-"] .fi-section-content` en la de edición,
  donde la única caja que contiene todas las filas es el contenedor de contenido de la sección.
- `Text::make()` renderiza un **`span` inline-block**, que encoge hasta su contenido. Correcto para
  las cosas del tamaño de una insignia que suele llevar, incorrecto para un bloque de maquetación:
  una rejilla `auto-fit` dentro de una caja que encoge se resuelve en una sola columna. La hoja de
  estilos selecciona ese envoltorio por lo que contiene (`.fi-sc-text:has(> .fp-bands)`, y lo mismo
  para `.fp-grid-scroll` y `.fp-grid-row`) para deshacerlo — el envoltorio es de Filament, y la
  alternativa es dejar de usar `Text` para contenido prime, que es el mecanismo que permite que una
  sola implementación se renderice sobre un esquema de formulario y sobre uno de infolist.
- La barra de herramientas —buscador, plegar, desplegar y las dos acciones masivas— vive en el
  esquema como su primer componente, no en el `afterHeader()` de la sección. Esa fila es la del
  encabezado, así que un control puesto ahí se lee como perteneciente a toda la sección, pero además
  estrecha la descripción a una columna angosta y deja cuatro elementos sin sitio para diferenciarse
  entre sí.
- El control de marcar todo de cada tarjeta va al **pie** de su tarjeta y dice «aquí»; el de una
  fila de la rejilla va al principio de la fila, como icono, y dice «toda esta fila». Antes iba
  encima de las casillas y en el color primario, que es justo donde y como se dibujan los controles
  de una sección — así que un control que manda sobre una tarjeta se leía como si mandara sobre toda
  la matriz. Hacen falta las dos mitades: la barra de arriba conserva las etiquetas largas («todos
  los permisos») para que las dos no puedan confundirse a un vistazo.
- `Flex` marca a su primer hijo como `fi-growable`. Ese hijo es el buscador, y por eso lleva
  `->grow(false)`: si se estira, empuja los botones al extremo derecho y abre un hueco que se lee
  como dos grupos de controles distintos.
- Las filas de la pantalla de detalle llevan `data-permission` y `data-granted`, y también las
  celdas de su rejilla. Nada las estiliza; existen porque, en cuanto las entradas dejaron de ser
  `IconEntry` con su ruta de estado cada una, eran lo único estable que quedaba contra lo que
  asertar.

### Super-admin opcional

```php
'super_admin' => [
    'enabled' => true,
    'role' => 'super-admin',
],
```

Apagado de fábrica: instalar el paquete no crea ningún rol ni concede nada, y un proyecto que no lo
active no se entera de que la función existe.

**Se implementa sincronizando todos los permisos al rol**, no con `Gate::before` ni con el comodín
`*`, por este orden de razones:

1. Conserva `PermissionDoesNotExist` como detector de erratas. Con el comodín, una Policy que
   preguntase por un permiso mal escrito devolvería `true`.
2. La base de datos dice exactamente qué puede el rol.
3. No cambia la semántica de ningún otro permiso: `enable_wildcard_permission` es global.
4. `Gate::before` daría un super-admin **de dos velocidades**, porque Filament pregunta a
   `canAccessPanel()` directamente sobre el modelo, sin pasar por el Gate.

El precio es resincronizar cuando aparece un permiso nuevo, y lo cubre un test de paridad — que
**solo significa algo porque existe la poda**: sin ella, «el rol tiene tantos permisos como
existen» pasa siempre, porque numerador y denominador crecen juntos.

> [!IMPORTANT]
> **El paquete no crea el rol.** Sincroniza el que encuentre por ese nombre y no hace nada si no
> existe: crearlo es del despliegue del consumidor.

---

## Configuración

Nueve grupos, y nada más. Todo lo que no está aquí está decidido en código a propósito: meterlo
en un archivo de configuración no lo hace más flexible, lo hace reversible por un
`vendor:publish --force`.

| Grupo | Qué decide |
|---|---|
| `policies.methods` | Los sufijos, que son los nombres de método de Policy. Es lo que un Resource declara |
| `discovery.exclude` | Las clases que no llevan permiso. Es la vía de escape del guardián |
| `custom` | Permisos que ningún componente declara: entidad y acciones, escritos a mano |
| `navigation` | `icon`, `group`, `sort` y `slug` del Resource de roles. Son decisiones del consumidor, no del paquete: por eso se leen de aquí y no de una propiedad estática. El icono por defecto sale de `Filament\Support\Icons\Heroicon`, que ya viene con `filament/support`, así que no arrastra ningún paquete de iconos. `slug` vale `security/roles` por defecto y es la ruta del Resource — y la clave de sus permisos; ver el aviso de abajo |
| `super_admin` | `enabled` (falso) y `role` (`null`). El consumidor decide de dónde sale el nombre |
| `grants` | Quién reparte qué. `unrestricted` nombra el permiso cuyo poseedor concede cualquier cosa del catálogo y no solo lo que posee — `null` desactiva ese levantamiento; `reserved` lista lo que nadie concede si no lo posee, ni siquiera ese poseedor. Los dos vacíos por defecto, que es el «nadie concede lo que no posee» de siempre |
| `key` | Closure opcional para cambiar el formato del nombre. `null` = `entidad.acción`; ver el ejemplo de abajo |
| `labels` | La anulación del consumidor sobre las palabras, en cuatro claves —`abilities`, `abilities_short`, `origins` y `scopes`—, las cuatro vacías por defecto. `abilities_short` es la que leen las cabeceras de columna de la rejilla, donde la etiqueta completa no cabe; ver [La matriz de permisos](#la-matriz-de-permisos). Las palabras de fábrica del paquete viven en `resources/lang/`, no aquí; ver «Traducciones» |
| `scopes` | Hasta dónde llega una ability, escrito como `'ability' => 'alcance'`, y la única entrada que acepta `AbilityScope`: `read`, `write`, `remove`, `destroy`, `other`, en ese orden de radio de daño. Es lo que ordena en bandas las casillas de una tarjeta y lo que agrupa y tiñe las columnas de la rejilla, lo que agrupa y tiñe la barra de concesión y aquello por lo que cuenta el resumen del rol. Vacía por defecto y, a diferencia de `labels`, vale la pena llenarla — el paquete clasifica las doce abilities que empaqueta y una línea de aquí manda sobre esa clasificación, así que un proyecto cuyo `delete` sí sea definitivo escribe `'delete' => 'destroy'` |

**`key` es cómo un proyecto que ya tiene permisos adopta este paquete sin renombrar una sola fila.**
El closure recibe la clave de la entidad y el nombre de la ability, y lo que devuelva es el nombre
del permiso en todas partes: lo que escribe `sync`, lo que pregunta la Policy, lo que dibuja la matriz:

```php
// config/filament-permissions.php
'key' => fn (string $entidad, string $accion): string => $accion.'_'.$entidad,
```

Eso convierte `security/users.update` en `update_security/users`. `null`, el valor por defecto, es
`entidad.acción` con la **entidad primero**, que es lo que haría significativo un `security/users.*`
si algún día se activase el comodín de spatie, cuyo `WildcardPermission` parte por `.` y `,`.

> [!WARNING]
> Cambiar esto sobre una base que ya tiene permisos los renombra todos. Las filas viejas conservan el
> nombre viejo, dejan de coincidir con nada que ofrezca el catálogo y quedan huérfanas, y los roles
> que las tenían pierden el acceso. Es el mismo gesto que cambiar `navigation.slug`: ejecuta
> `filament-permission:sync --prune` justo después, recordando que la poda arrastra en cascada las
> asignaciones a roles y a usuarios. Devolver algo que no sea una cadena lanza
> `UnexpectedValueException` en vez de escribir un nombre estropeado.

> [!NOTE]
> **Una ability que nadie clasificó cae en `other`, nunca en `write`.** `AbilityScope::for()` lee
> primero la configuración, después las doce abilities que el paquete empaqueta, y cae a `other` en
> último lugar — y ese último paso es una decisión, no un valor por defecto: una ability sin
> clasificar tiene alcance desconocido, `impersonate` no es una escritura y `export` tampoco, así
> que adivinar `write` dibujaría una frontera inventada justo en la pantalla que reparte el poder.
> `other` se dibuja en su propio sitio —una banda en una tarjeta, un grupo de columnas en la
> rejilla—, con el filete discontinuo y la palabra «sin clasificar», que se lee como una invitación
> a añadir una línea aquí en vez de como una mentira silenciosa. Una configuración estropeada sale
> por la misma puerta: un alcance que no es una cadena, o que nombra un caso que no existe, cae a la
> tabla que el paquete empaqueta en vez de lanzar — `Config::array()` lanzaría sobre un grupo mal
> formado y se llevaría la pantalla entera por delante.

> [!WARNING]
> **Mover `navigation.slug` renombra permisos.** La entidad de un Resource es su slug —así lee
> `PanelDiscovery` todos los Resources, este incluido—, así que un slug de `admin/roles` convierte
> `security/roles.view` en `admin/roles.view`. Las filas que ya están en la base de datos conservan
> el nombre viejo, dejan de coincidir con nada que ofrezca el catálogo y quedan huérfanas, y los
> roles que las tenían se quedan sin la pantalla. Vuelve a ejecutar
> `filament-permission:sync --prune` justo después del cambio, recordando que la poda arrastra en
> cascada las asignaciones a roles y a usuarios de todo lo que borra.

## Comandos

### `filament-permission:sync`

```bash
php artisan filament-permission:sync                 # crea lo que falta e informa de los huérfanos
php artisan filament-permission:sync --prune         # además los borra
php artisan filament-permission:sync --check         # no escribe nada; sale 1 si han divergido
php artisan filament-permission:sync --panel=admin   # otro panel; si no, el panel por defecto
```

- **`--prune` es explícito porque borrar un permiso arrastra en cascada sus asignaciones a roles y a
  usuarios**, y eso no se deshace.
- **`--check` es para CI.** Sale distinto de cero si el catálogo y la base de datos no coinciden,
  sin que eso rompa un despliegue normal.
- Si el super-admin está activado, al final se le vuelca todo.
- Si no hay ningún panel registrado con el id de `--panel`, el comando lo dice y sale con fallo, sin
  escribir nada.

Dos cosas del comando que son decisiones y no detalles:

- **Escribe con un `insert` masivo, no con `findOrCreate()` en bucle.** Medido: 30 permisos nuevos
  uno a uno cuestan **179 consultas**; los mismos 30 en bloque, **2**. Cada `create()` dispara el
  hook `saved` de `RefreshesPermissionCache` y el siguiente `findOrCreate()` recarga la tabla entera
  de permisos con sus roles.
- **Por eso mismo tiene que vaciar la caché de spatie él, y dos veces.** El comando no lee por esa
  caché en ningún momento: los nombres almacenados también los lee por query builder, así que la
  comparación se hace contra la tabla y una caché rancia no puede torcerla. Lo que sí rompe el query
  builder es la dirección contraria — esa caché **solo se invalida por hooks de Eloquent**
  (`RefreshesPermissionCache` engancha `saved` y `deleted`), que un `insert` o un `delete` no
  disparan por definición, así que después de las escrituras la lista que hay en memoria es rancia y
  nada lo dice. El primer vaciado está dentro de `PrivilegedRole::sync()`, justo antes de su
  `syncPermissions()`: un proceso que ya hubiera cargado la lista de permisos —una pantalla que
  comprobó algo, un proceso de artisan que ya sincronizó— le entregaría si no un id del que su
  propia caché no ha oído hablar, y `getStoredPermission()` lanza `PermissionDoesNotExist` por una
  fila que está en la tabla. El segundo es el del propio comando, al final del todo, porque el
  primero se lo saltan los dos retornos tempranos de `sync()` —el super-admin apagado, o el rol
  ausente de la base de datos— mientras que los `insert` y los `delete` ocurrieron igual.

### `make:permission-policy`

```bash
php artisan make:permission-policy "App\Filament\Resources\Security\Users\UserResource"
php artisan make:permission-policy "App\Filament\…\UserResource" --force   # sobrescribe
```

Escribe una Policy de cuatro líneas que extiende `ResourcePolicy` y declara la entidad con el slug y
la etiqueta del Resource. La ruta espeja el namespace del modelo:
`App\Models\Security\User` → `app/Policies/Security/UserPolicy.php`.

> [!IMPORTANT]
> **El generador no sobrescribe sin `--force`**, y sale con código 1 cuando el archivo ya existe.
> Tampoco acepta cualquier clase: si el argumento no es un Resource de Filament, lo dice y falla sin
> escribir nada.

## Traducciones

El paquete viene en inglés y trae español de serie. Lo que Filament pinta en el panel —botones,
avisos, tooltips, la etiqueta de un campo, el marcador de posición del buscador, el nombre con el
que se anuncia el propio Resource de roles en cada encabezado, miga de pan y entrada de navegación,
las palabras que la rejilla pone alrededor de sus casillas, y las palabras de fábrica para las doce
abilities de `policies.methods` en su forma larga y en la corta, los cuatro casos de `EntityOrigin`
y los cinco de `AbilityScope`— sale de `resources/lang/{locale}/roles.php`, bajo el dominio
`filament-permissions`:

```bash
php artisan vendor:publish --tag=filament-permissions-translations
```

Publica ese tag para reescribir una palabra sin tocar `src/`, o para añadir un idioma que el paquete
no trae de fábrica: basta con dejar el archivo correspondiente en
`lang/vendor/filament-permissions/<locale>/roles.php`.

**Las palabras de una ability, un origen o un alcance son una cadena, no una sola búsqueda**, y
`PermissionLabel` la recorre en este orden:

1. `filament-permissions.labels` — una anulación del consumidor, vacía por defecto. El único eslabón
   que puede nombrar un método de Policy que el paquete nunca empaquetó, porque es el único que se
   escribe después de que el consumidor ya sabe cómo se llama ese método.
2. `resources/lang/{locale}/roles.php` — las palabras de fábrica del propio paquete, para los
   conjuntos que ya conoce por completo: las doce abilities de `policies.methods`, los cuatro casos
   de `EntityOrigin` y los cinco de `AbilityScope`.
3. `Str::headline()` — para una ability que nadie, ni el paquete ni el consumidor, nombró jamás.

`origins` nunca necesita el eslabón 3: `EntityOrigin` es un enum cerrado que este paquete posee,
así que sus cuatro casos siempre se pueden nombrar de antemano, y `scopes` tampoco lo necesita, por
la misma razón. `abilities` sí sigue necesitándolo por debajo del eslabón 2, porque `policies.methods`
es una lista que el consumidor puede editar, y un método añadido ahí —o declarado por un componente
vía `DefinesPermissions`— no tiene ninguna entrada que este paquete pudiera haber empaquetado.

**`abilities_short`, la palabra que lleva la cabecera de una columna de la rejilla, sube los dos
primeros eslabones y cambia el último.** Primero `labels.abilities_short`, después
`resources/lang/`, y debajo de esos dos no `Str::headline()` sino **la etiqueta completa**, resuelta
ella misma por la cadena entera de arriba. Una ability que nadie acortó enseña por tanto su nombre
largo en una columna estrecha —feo, y legible—, donde `Str::headline()` no habría sido más corto de
todos modos y un hueco habría dejado una columna de casillas que nadie puede nombrar. Acortarla es
una línea en `labels`, y por eso el respaldo se puede permitir ser solo feo.

El pie de una línea que la leyenda pone junto a cada alcance va todavía más lejos: `scope_captions`
se lee de `resources/lang/` y de ningún otro sitio, sin anulación del consumidor por encima ni
respaldo por debajo, así que un pie que nadie escribió se renderiza como nada en vez de como una
suposición.

> [!NOTE]
> Una sola superficie se queda fuera de todo este mecanismo: **los mensajes de consola y de
> excepción que quien administra roles desde el navegador nunca llega a ver.** Las descripciones y
> la salida de `filament-permission:sync` y `make:permission-policy`, y `UndeclaredComponent`, la
> excepción del guardián de arranque, se quedan en inglés, sin archivo de traducción. Los lee quien
> despliega o quien programa, en una terminal o en un log, no quien usa el panel — la misma
> distinción entre palabras de cara a una persona y texto de cara a quien escribe código que ya
> separa el resto del paquete. Lo que sí se traduce, porque sí llega al navegador, es todo lo que
> Filament renderiza: las dos excepciones de autorización que `EditRole` puede lanzar en mitad de un
> guardado y el mensaje de validación de `ReservedRoleName` van por `resources/lang/` igual que
> cualquier etiqueta.

---

## Por qué lanza en vez de denegar

El paquete tiene **dos políticas de error, opuestas a propósito**, y la asimetría es lo que hace que
el arranque sea ruidoso y el runtime no:

| Quién | Ante un fallo | Por qué |
|---|---|---|
| `ComponentAuthorization` y `ResourcePolicy` (runtime) | **propagan fuera de producción, deniegan dentro** | Filament evalúa `canAccess()` al construir la navegación, es decir en casi cada petición: lo que escape de ahí en producción se lleva el menú entero, no una entrada. Un componente roto cierra su propia puerta |
| `PanelGuard` (arranque) | **lanza siempre, también en producción** | Un componente sin permiso declarado es un agujero, y una caída ruidosa que se revierte vale más que un hueco que nadie descubre |

Cada fila tiene su test. El fallo concreto que cubre la primera es que **`hasPermissionTo()` lanza
`PermissionDoesNotExist`** —que extiende `InvalidArgumentException`, y Laravel la renderiza como
**500, no como 403**— cuando el permiso no está en la tabla. Una Policy escrita a pelo con ese
método revienta tras un `migrate:fresh` sin sincronizar. `checkPermissionTo()` captura esa excepción
y devuelve `false`, pero también se traga la errata: si lo que se quiere es que un permiso mal
escrito se vea, el que hay que llamar es el primero, envuelto como aquí.

## Qué deja fuera, a propósito

| Fuera | Por qué |
|---|---|
| Multi-tenancy | Aplazado, no descartado — está previsto para una versión posterior. Nada de lo que hay aquí lo bloquea: el catálogo lo declara el código y sigue siendo global de todos modos, así que lo único que pasaría a ser por tenant son las concesiones |
| Un rol «puede entrar al panel» con hooks de modelo | `canAccessPanel()` es una decisión de una línea del consumidor, y sembrar roles pertenece a su despliegue |
| Adivinar la traducción de una ability que el paquete nunca empaquetó | Una ability a medida que declara el propio consumidor, o un método añadido a `policies.methods`, no tiene una entrada que el paquete pudiera haber escrito de antemano. Cae en `Str::headline()` salvo que el propio `filament-permissions.labels` del consumidor la nombre — ver [Traducciones](#traducciones) |
| Reescritura de código fuente ajeno | En un repositorio con Pint, Rector y PHPStan al nivel máximo, un parche textual no es un cambio revisable |
| Comandos de instalación y de setup | Los que existen en el ecosistema son destructivos sobre las tablas de spatie y sobre la configuración del proyecto |
| Generador de seeders | El envase correcto es una operación de despliegue del consumidor |
| Comando para publicar el Resource de roles | El Resource se edita, no se configura |
| `Gate::before` / interceptar el Gate | Un super-admin definido ahí sería de dos velocidades: Filament llama a `canAccessPanel()` **directamente sobre el modelo**, sin pasar por el Gate. Y el modo `after` **deniega** cualquier ability sobre la que ninguna Policy se pronuncie, en toda la aplicación |
| Facade con decenas de métodos, helpers estáticos, configuración sin contrato | Nada de eso pasa `level: max`, y nada de eso es inyectable ni mockeable |
| Acciones a medida, componentes Livewire propios, relation managers, endpoints | Nadie los cubre, y la documentación de Filament es explícita en ello. El paquete expone el catálogo para que se declaren permisos y se pregunten a mano |

## Diferencias con `filament-shield`

Shield es compatible con este stack y su super-admin por defecto también sincroniza permisos en vez
de enganchar el Gate. La razón de existir de este paquete no es la compatibilidad, son cinco cosas
concretas:

| | Aquí | Shield |
|---|---|---|
| **Escalada de privilegios desde el CRUD de roles** | Cuatro invariantes: nadie concede lo que no posee, el rol privilegiado y el propio no se editan, lo que no se muestra no se borra, y lo enviado se intersecta contra lo ofrecido | Su `RoleResource` no lleva una sola guarda: quien llega a la pantalla abre su propio rol, activa el toggle de seleccionar todo, guarda y se concede el sistema entero |
| **Destrucción silenciosa al guardar** | `PermissionGrant::reconcile()` arrastra intacto lo que la pantalla no mostró | Los `CheckboxList` ocultos por una pestaña apagada no dehidratan y `syncPermissions()` es destructivo |
| **Permisos huérfanos** | `--prune` los borra; `--check` hace que CI pueda exigir que catálogo y base de datos no hayan divergido | No hay reconciliación. Un huérfano es permanente y sigue concediendo — y como la entidad sale de `class_basename`, un huérfano de `Category` concede sobre un `Category` nuevo de otro módulo |
| **Una Page o un Widget sin permiso** | El guardián **lanza** y el panel no arranca | Deja la pantalla accesible y no dice nada, por cuatro caminos distintos. En dos de ellos la interfaz pinta igualmente la casilla, así que quien administra la desmarca y **cree** haber cerrado la página |
| **Generar la Policy** | El generador **no sobrescribe** sin `--force`, y las Policies preguntan con `hasPermissionTo()` | Sus stubs emiten `$user->can()`, que con el Gate desenganchado **deniega todo**, incluido el super-admin |

Y una diferencia de tamaño que se nota al leerlos: aquí el formato del nombre de un permiso vive en
una clase de diecisiete líneas; allí está repartido entre `Stringer.php` (576 líneas),
`HasEntityTransformers`, `Support/Utils::normalize()`, `validateSeparatorCaseCompatibility()`,
`buildPermissionKeyUsing()` y `defaultPermissionKeyBuilder()`.

Nada de esto le quita a shield lo que hizo: fue el primero, cubre superficies que aquí quedan
[deliberadamente fuera](#qué-deja-fuera-a-propósito) —multi-tenancy, comandos de setup, generación
de seeders— y sigue siendo la referencia contra la que se mide cualquier paquete de permisos para
Filament, incluido este.

## Limitaciones conocidas

- **No hay vía de recuperación fuera de banda.** Si alguien vacía o borra el rol de máximo
  privilegio, `sync` vuelve a llenarlo *si el rol existe*; si se borró, hay que recrearlo por fuera.
  El paquete no trae un comando para eso a propósito: crear el rol es del consumidor.

---

## Versionado y actualización

[Versionado semántico](https://semver.org/spec/v2.0.0.html). La versión es la etiqueta de git y
nada más.

> [!NOTE]
> **El `composer.json` del paquete no declara `"version"`, a propósito.** Distribuido por VCS o por
> Packagist, la versión es la etiqueta de git, y un campo fijo las pisaría todas: la publicación
> seguiría llamándose lo que dijera esa línea, sin importar lo que se hubiera etiquetado.

No hay todavía guía de actualización porque no hay de dónde actualizarse: `1.0.0` es la primera
versión y la primera entrada del [changelog](CHANGELOG.md), y el paquete no tiene aún etiquetas de
git ni presencia en Packagist. Cualquier cosa que rompa la instalación de un consumidor —una
constraint que se mueve, un contrato renombrado, un formato de permiso que cambia de forma— llega en
una versión mayor y queda escrita en el changelog antes de etiquetarse.

La rutina para cualquier subida futura son tres gestos, en este orden:

1. `composer update elpandape/filament-permission`.
2. Comparar la configuración publicada con `config/filament-permissions.php` del paquete, y las
   traducciones publicadas con `resources/lang/`. Ninguna de las dos se sobrescribe sola, que es
   justo lo que hace que una clave nueva pase desapercibida si nadie mira.
3. `php artisan filament-permission:sync` — y `--prune` si la subida retiró permisos. Con el
   super-admin activado esto no es opcional: los permisos que aparezcan solo llegan al rol cuando se
   resincroniza.

En CI, `filament-permission:sync --check` responde por el tercero sin escribir nada: sale distinto
de cero exactamente cuando el catálogo y la base de datos han divergido.

## Tests y desarrollo

```bash
git clone git@github.com:elpandape/filament-permission.git
cd filament-permission
composer install

composer test        # la suite y nada más
composer test:all    # las seis puertas, en orden
```

> [!NOTE]
> **`composer.lock` se versiona, y es una decisión.** No cambia nada para quien instale el paquete
> —Composer ignora el lock de una dependencia y resuelve con el del proyecto que la consume—, así
> que lo único que fija es el árbol contra el que corren las seis puertas de este repositorio. Que
> es justamente la idea: un umbral de cobertura al 100 % y un PHPStan en `level: max` responden
> distinto según la versión de cada dependencia que tengan delante, y un fallo que nadie puede
> reproducir porque el árbol se movió por debajo no es un fallo que nadie pueda arreglar.

Lo que el lock taparía si nadie mirara otra cosa —si las constraints de `composer.json` siguen
siendo honestas— lo comprueba en su lugar el workflow `tests`, que tira el lock y resuelve en limpio
dos veces, una con `--prefer-lowest` y otra con `--prefer-stable`. Las puertas instalan desde el
lock; la matriz lo ignora. Véase [El CI](#el-ci).

### Las puertas

```bash
composer test        # la suite y nada más
composer test:all    # las seis puertas, en orden
```

`test:all` encadena seis scripts, y son seis veredictos independientes antes que uno solo:

| Script | Qué ejecuta | Qué decide |
|---|---|---|
| `test:lint` | `pint --test` | El formato, sobre todos los archivos PHP del repositorio — 86 hoy. No escribe nada y sale distinto de cero; el script que sí reescribe es `composer lint`, y ese no tiene sitio en CI |
| `test:coverage` | `pest --coverage --min=100` | La suite —303 tests, 741 aserciones— y la cobertura de líneas, que aquí es un suelo del 100 %, no un informe |
| `test:type-coverage` | `pest --type-coverage --min=100` | Que todo parámetro, propiedad y retorno lleve tipo declarado. También al 100 %, también un suelo |
| `test:profanity` | `pest --profanity` | Que ni el código, ni el nombre de un test, ni un comentario lleven palabras que nadie quiere encontrarse dentro del `vendor/` de otro dentro de seis meses |
| `test:static` | `phpstan` | `src`, `tests` y `resources/lang` a `level: max`, con `reportUnmatchedIgnoredErrors`, de modo que un ignore que deja de coincidir es él mismo un error |
| `test:refactor` | `rector process --dry-run` | Que a Rector no le quede nada que cambiar. El dry-run sale distinto de cero cuando *tocaría* un archivo, y eso es lo que lo convierte en puerta y no en informe |

> [!WARNING]
> **`test:type-coverage` es la única prefijada con una variable de entorno, `__PEST_PLUGIN_ENV=1`, y
> quitarla rompe más que la ejecución de la que se quita.** El prefijo fuerza el análisis en
> secuencia: con los procesos bifurcados que Pest usa por defecto, `pest-plugin-type-coverage`
> corrompe su propia caché `.temp/v3.php`, y el daño no aflora donde se hizo — la ejecución que la
> corrompe termina bien, y es la *siguiente* la que muere con un fatal antes de imprimir un solo
> porcentaje. La puerta deja de responder hasta que ese archivo se borra a mano, lo que parece una
> herramienta rota y no una caché rancia.

### Los archivos que las gobiernan

- **`phpunit.xml.dist`** — una sola testsuite sobre `tests/`, porque el paquete no separa Unit de
  Feature; `tests/Fixtures/**` y `tests/TestCase.php` quedan fuera gratis, porque ninguno coincide
  con el sufijo `Test.php`. `APP_ENV=testing` no es decorativo: Filament solo registra sus macros de
  test —`assertFormSet`, `assertSchemaComponentStateSet`, `assertActionVisible`, `TestAction`— bajo
  `runningUnitTests()`. El locale se fija aquí y otra vez en `TestCase`, porque la suite compara
  decenas de literales en inglés y las dos ramas de `trans_choice`.
- **`pint.json`** — el preset `laravel` con veintidós reglas por encima. Es además una dependencia
  dura de `rector.php`, y no una cuestión de gusto: Rector se salta `SafeDeclareStrictTypesRector`
  precisamente porque quien siembra `declare(strict_types=1)` es Pint. Apaga esa regla en Pint y no
  queda nada que vuelva a poner la línea.
- **`phpstan.neon`** — sus `includes` apuntan al `vendor/` propio del paquete, y se ejecuta desde la
  raíz del repositorio como un `vendor/bin/phpstan` a secas, sin `--configuration=`. Analiza
  `resources/lang` además de `src` y `tests`, y esa tercera ruta es la deliberada: un archivo de
  traducción es un solo literal de array, así que la única forma de romperlo es escribir dos veces
  la misma clave y perder la primera cadena sin una palabra. PHPStan lo ve; ninguna de las otras
  cinco puertas lo hace.
- **`rector.php`** — `PestSetList::CODING_STYLE` sobre los sets preparados, y **ningún set de
  Laravel**, a propósito: el paquete no depende de `driftingly/rector-laravel`. Su caché vive en
  `/tmp`, así que en CI siempre arranca en frío — que es correcto, porque no hay nada que invalidar
  entre ejecuciones.

### La aplicación de test

La suite levanta un `orchestra/testbench` propio, y todo lo que los tests dan por existente lo
declara este paquete en `tests/Fixtures/`: un panel con el id `admin`, una `UserResource` con el
slug `security/users` y su página `ListUsers`, y un `User` autenticable con `HasRoles` más su
factory. Dos cosas de `tests/TestCase.php` parecen arbitrarias y no lo son:

- **`getPackageProviders()` reproduce el orden del descubrimiento de paquetes de Composer, con
  Filament antes que Livewire.** `Filament\Support\SupportServiceProvider` hace
  `bind(DataStore::class, DataStoreOverride::class)`, un binding no compartido: si Livewire registra
  primero, ese `bind()` entierra la instancia propia de Livewire, cada `app(DataStore::class)`
  devuelve un override recién construido con el `WeakMap` vacío y todo `store($component)->set(…)`
  se pierde. El síntoma no dice una palabra sobre el orden — es
  `ViewErrorBag::put(): Argument #2 ($bag) must be of type MessageBag, null given` en cada test que
  renderice un componente Livewire.
- **Las migraciones corren en `defineDatabaseMigrationsAfterDatabaseRefreshed()`, no en
  `defineDatabaseMigrations()`**, que es donde parecería que van. Testbench llama al segundo *antes*
  de disparar el refresco de la base, y con sqlite en memoria ese refresco levanta una base nueva y
  vacía: todo lo creado antes se va con ella. El síntoma es un `no such table` a mitad de suite, no
  un fallo al arrancar.

`tests/Arch/PackageBoundaryTest.php` es el archivo que sostiene la frontera núcleo/adaptador — que
`Catalog`, `Contracts`, `Authorization` y `Commands` no importen ningún namespace de Filament, que
es la razón entera de que el núcleo pueda correr en un proyecto sin Filament instalado. Su primer
test no es una regla de arquitectura sino una expectativa normal sobre la lista de prefijos PSR-4 de
Filament instalados que luego se le pasa a la regla: una regla de arquitectura a la que se le da una
lista vacía pasa sin comprobar nada, y ese test es el que hace ruido el día que un paquete de
Filament deje de estar instalado.

### El CI

Tres workflows, todos sobre push y pull request contra `main`, todos con `contents: read` y nada
más, porque ninguno escribe de vuelta: `tests`, `static analysis` —PHPStan y Rector como jobs
separados, para que el primer fallo no esconda el segundo— y `code style`.

**`tests` resuelve la matriz `prefer-lowest` × `prefer-stable`, con `fail-fast: false`.** Las dos
resoluciones responden preguntas distintas y ninguna de las dos respuestas se deduce de la otra: si
falla `prefer-lowest`, el paquete miente en alguna constraint de su `composer.json`; si falla
`prefer-stable`, se ha roto contra lo que hoy instalaría un consumidor. Cancelar una porque cayó la
otra tira justo la mitad del diagnóstico. Esa primera pata no es teórica — es lo que subió el suelo
de Filament de `^5.0` a `^5.7`. Es además el **único** job que ignora `composer.lock`: todos los
demás instalan desde él, de modo que lo que decide una puerta dependa del repositorio y no de lo que
se publicara esa mañana. La cobertura de líneas y la de tipos corren en un job aparte, desde el
lock, por esa misma razón.

No hay eje `laravel`, y no es un olvido. El techo ya es real en `composer.json` —`php: ^8.5`,
`illuminate/*: ^13.0`—, así que un segundo valor solo produciría trabajo que el solver rechaza, y un
eje de un solo valor que además hay que forzar con `composer require laravel/framework` no comprueba
nada que la constraint no comprobara antes.

`.github/dependabot.yml` vigila `composer` y `github-actions` cada semana. Por el lado de Composer
hace las dos cosas: sube las versiones fijadas en el lock —las que corren las seis puertas, así que
un parche que las rompa aflora aquí y no en el proyecto de un consumidor— y abre una pull request
cuando una constraint **bloquea** una versión nueva y hay que ensancharla a mano. Lo segundo es lo
que de verdad no se puede notar solo: el día que salgan Filament 6 o Laravel 14.

## Changelog

Los cambios de cada versión están en [CHANGELOG.md](CHANGELOG.md), con el formato de
[Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y versionado semántico.

## Contribuir

Las pull requests son bienvenidas. Antes de abrir una, `composer test:all` tiene que pasar entero:
son las mismas seis puertas que corre el CI, así que lo que falle en local falla igual allí. Un
cambio de comportamiento llega con su test —la suite está al 100 % de líneas y de tipos, y esos dos
umbrales son suelos, no informes—, y un cambio que afecte a lo que este documento describe llega
también con la línea correspondiente en los dos README, el inglés y el español, que se mantienen en
paridad sección a sección.

Los fallos y las propuestas van a las
[issues del repositorio](https://github.com/elpandape/filament-permission/issues).

## Seguridad

**Un fallo de seguridad no se comunica en una issue pública.** El repositorio no lleva todavía un
`SECURITY.md`; mientras no lo haya, usa el aviso de seguridad privado de GitHub sobre
[el propio repositorio](https://github.com/elpandape/filament-permission/security), de modo que el
informe llegue antes que el aviso a quien pudiera aprovecharlo.

## Créditos

- [ElPandaPe](https://github.com/elpandape) — autor.
- [`bezhanSalleh/filament-shield`](https://github.com/bezhanSalleh/filament-shield) — la inspiración
  declarada de este paquete, y la referencia contra la que están medidas sus
  [diferencias](#diferencias-con-filament-shield).
- [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission) — los roles y permisos
  sobre los que se apoya todo esto.
- [Filament](https://filamentphp.com) — el panel, y la razón de que este paquete exista.

## Licencia

MIT. Ver [LICENSE.md](LICENSE.md).
