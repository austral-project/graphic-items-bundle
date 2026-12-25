# Upgrade from 3.1 to 4.0

## Requirements

- PHP 8.4 minimum
- Symfony 7.4
- Doctrine ORM 3
- austral/admin-bundle 4.0 (and the Austral bundles it needs)
- simple-icons/simple-icons `^15.16`

## Update the dependencies

```diff
- "austral/graphic-items-bundle": "^3.1"
+ "austral/graphic-items-bundle": "^4.0"
```

All `austral/*` packages must be upgraded to `^4.0` at the same time.

## Breaking changes

### Names of the pictos: format of a folder

A picto is named `<library>/<name>`, like a file in a folder. The prefixes of 3.1 are replaced:

| 3.1 | 4.0 |
|-----|-----|
| `austral-picto-cog` | `austral-picto/cog` |
| `simple-icon-facebook` | `simple-icons/facebook` |
| `custom-picto-<keyname>` | `custom/<keyname>` |
| `<library>-<name>` (`extend_libraries_picto`) | `<library>/<name>` |

There is no compatibility with the old names: a value of 3.1 renders nothing and its URL gives a 404. Update the names written in your code and migrate the names stored in the database.

#### In the code

```diff
- <twig:Austral:GraphicItem keyname="austral-picto-cog"/>
+ <twig:Austral:GraphicItem keyname="austral-picto/cog"/>
```

```bash
grep -rlE '(austral-picto|simple-icon|custom-picto)-[A-Za-z0-9]' src/ templates/ config/ \
  | xargs sed -i -E 's/austral-picto-([A-Za-z0-9][A-Za-z0-9_-]*)/austral-picto\/\1/g; s/simple-icon-([a-z0-9]+)/simple-icons\/\1/g; s/custom-picto-([A-Za-z0-9][A-Za-z0-9_-]*)/custom\/\1/g'
```

> **Warning:** check the result with `git diff`: this command also changes the 3.1 CSS classes `category-custom-picto-<id>` (removed in 4.0, see [Rendering](#rendering-graphic_item_render-removed)), and any other text that starts with these prefixes. Replace the names of your libraries (`my_icons-arrow` → `my-icons/arrow`) by hand.

#### In the database

The bundle does not know the columns of your entities that store a picto. Run these queries (MySQL) for each table and column that stores the name of a picto: replace `<table>` and `<column>`. They only change the values that still have a 3.1 prefix and no `/`, so they can be run twice.

```sql
-- austral-picto-<name> → austral-picto/<name>
UPDATE <table> SET <column> = CONCAT('austral-picto/', SUBSTRING(<column>, 15))
  WHERE <column> LIKE 'austral-picto-%' AND <column> NOT LIKE '%/%';
-- simple-icon-<name> → simple-icons/<name>
UPDATE <table> SET <column> = CONCAT('simple-icons/', SUBSTRING(<column>, 13))
  WHERE <column> LIKE 'simple-icon-%' AND <column> NOT LIKE '%/%';
-- custom-picto-<keyname> → custom/<keyname>
UPDATE <table> SET <column> = CONCAT('custom/', SUBSTRING(<column>, 14))
  WHERE <column> LIKE 'custom-picto-%' AND <column> NOT LIKE '%/%';
```

For each library of `extend_libraries_picto`, after the queries above (`<old>`: the name of the library in 3.1, `<new>`: its name in 4.0):

```sql
-- <old>-<name> → <new>/<name>
UPDATE <table> SET <column> = CONCAT('<new>/', SUBSTRING(<column>, CHAR_LENGTH('<old>-') + 1))
  WHERE <column> LIKE '<old>-%' AND <column> NOT LIKE '%/%';
```

> **Warning:** in 3.1, the names of the libraries were normalized by the configuration: a `-` became a `_` (`my-icons` gave the names `my_icons-arrow`). In 4.0 the names are kept as written (`my-icons/arrow`). Use the name of 3.1 for `<old>`, and escape a `_` in the pattern of `LIKE` (`'my\_icons-%'`), or it matches any character.

Examples, with the tables and columns of the 3.1 versions of the Austral bundles that store a picto:

| Bundle | Table | Column |
|--------|-------|--------|
| content-block-bundle | `austral_content_block_editor_component` | `graphicItem` |
| content-block-bundle | `austral_content_block_library` | `graphicItem` |
| content-block-bundle | `austral_content_block_component_value` | `link_picto` |
| content-block-bundle | `austral_content_block_component_value` | `content` (components of type `graphicItem`) |
| social-network-bundle | `austral_social_network` | `graphic_item_icon` |

```sql
UPDATE austral_social_network SET graphic_item_icon = CONCAT('simple-icons/', SUBSTRING(graphic_item_icon, 13))
  WHERE graphic_item_icon LIKE 'simple-icon-%' AND graphic_item_icon NOT LIKE '%/%';
UPDATE austral_content_block_library SET graphicItem = CONCAT('austral-picto/', SUBSTRING(graphicItem, 15))
  WHERE graphicItem LIKE 'austral-picto-%' AND graphicItem NOT LIKE '%/%';
```

> **Warning:** the column `content` of `austral_content_block_component_value` stores the values of every type of component, not only the pictos. List the rows that the queries would change before running them (`SELECT id, content FROM austral_content_block_component_value WHERE content LIKE 'austral-picto-%' AND content NOT LIKE '%/%'`, and so on for each prefix).

Then check that every migrated name still exists in 4.0 (see [Simple Icons](#simple-icons-names-of-the-icons) and [`austral-picto`](#austral-picto-pictos-of-design-bundle)), for example:

```bash
mysql <database> -N -e "SELECT DISTINCT SUBSTRING(graphic_item_icon, 14) FROM austral_social_network WHERE graphic_item_icon LIKE 'simple-icons/%'" \
  | while read -r name; do [ -f "vendor/simple-icons/simple-icons/icons/$name.svg" ] || echo "unknown: simple-icons/$name"; done
```

### Rendering: `graphic_item_render` removed

The Twig function and filter `graphic_item_render`, the class `TwigExtension\GraphicItemTwig` and its service `twig.extension.graphic_items` are removed. A picto is rendered by the Twig component `Austral:GraphicItem`:

```diff
- {{ graphic_item_render(item.picto) }}
- {{ item.picto|graphic_item_render }}
+ <twig:Austral:GraphicItem keyname="{{ item.picto }}"/>

- {{ graphic_item_render(item.picto, {class: 'my-picto'}, {titleRemove: false, idReplace: false}) }}
+ <twig:Austral:GraphicItem keyname="{{ item.picto }}" class="my-picto" :titleRemove="false" :idReplace="false"/>
```

Props: `keyname`, `size` (`sm`, `md` by default, `lg`), `theme` (`fill` by default, `stroke`, `all`), `titleRemove` and `idReplace` (`true` by default, as the options of 3.1), `class`, `alt` (text of the `<img>` of a custom picto that is not an SVG, `""` by default). An empty or unknown keyname renders nothing.

From PHP, use the public service `austral.graphic_items.renderer` (`Austral\GraphicItemsBundle\Services\GraphicItemRenderer`), which renders the same component:

```diff
- $html = $container->get('twig.extension.graphic_items')->render($library->getGraphicItem());
+ $html = $graphicItemRenderer->render($library->getGraphicItem());          // inject GraphicItemRenderer
+ $html = $graphicItemRenderer->render($library->getGraphicItem(), ['size' => 'sm', 'class' => 'my-picto']);
```

The HTML changes. The SVG is now inside the `span.picto` of the `Austral:Picto` component of design-bundle (its classes give the size and the theme), and the `class` prop goes on this `span`, no longer on the `<svg>`:

```html
<!-- 3.1 -->
<svg aria-hidden="true" class="picto-item-svg category-austral-picto" style="" viewBox="0 0 24 24">…</svg>
<!-- 4.0 -->
<span class="picto fill size-md graphic-item my-picto">
  <svg aria-hidden="true" class="picto-item-svg category-austral-picto" viewBox="0 0 24 24">…</svg>
</span>
```

The other attributes given in 3.1 (second argument of `graphic_item_render`) were added to the `<svg>`: in 4.0 they are only kept on the `<img>` of a custom picto that is not an SVG.

The CSS class of the category is the library of the picto. Update your styles:

| 3.1 | 4.0 |
|-----|-----|
| `.category-austral-picto` | unchanged |
| `.category-simple-picto` | `.category-simple-icons` |
| `.category-<library>-picto` | `.category-<library>` |
| `.category-custom-picto-<id of the category>` | `.category-custom` |

The color of the brand of a Simple Icons icon is still `--color-default-picto` in the `style` attribute of the `<svg>`, now also given to `--picto-svg-color`, the variable used by the `fill` theme of `Austral:Picto`. Known limitation: a Content Security Policy that does not allow the `style` attributes blocks this color.

### SVG of the custom pictos cleaned when rendered

The SVG file of a custom picto (uploaded in the admin) is no longer inserted as it is. It is cleaned by symfony/html-sanitizer with an allowlist: only the elements `svg`, `g`, `defs`, `symbol`, `use`, `path`, `rect`, `circle`, `ellipse`, `line`, `polyline`, `polygon`, `text`, `tspan`, `linearGradient`, `radialGradient`, `stop`, `clipPath`, `mask`, `pattern`, `desc` and their presentation attributes (`fill`, `stroke`, `style`, `class`, `transform`…) are kept (`Sanitizer\SvgSanitizer::ELEMENTS` and `ATTRIBUTES`); `href`, `xlink:href` and `url()` only accept a `#id` fragment. An attribute `style` keeps only the properties that draw an SVG (`fill`, `stroke`, `opacity`, `font-*`…); a value with an escape (`\`) or a comment of CSS is removed.

Everything else is removed, among others `<script>`, `<foreignObject>`, `<style>`, `<image>`, `<a>`, `<title>`, `<metadata>`, the filters, the markers, the animations, the `on*` attributes and the comments. `<title>` is removed even with `titleRemove` set to `false`.

> **Warning:** a custom picto whose colors come from a `<style>` element (CSS classes) is rendered without them, and a picto drawn with a filter or an embedded image can be empty. Use presentation attributes (`fill="#…"`) or `style` attributes, then upload the file again.

The names of the elements and attributes are written in lower case (`viewbox`, `lineargradient`): the HTML parser of the browsers restores them in an inline SVG. The result is HTML, not a standalone SVG XML file. The cleaned SVG is kept in `cache.system`. The files of `austral-picto`, Simple Icons and the libraries are files of the project and of its dependencies: they are inserted as they are.

### Structure of the bundle and routes

The bundle follows the structure recommended by Symfony: `src/`, `config/`, `templates/`, `translations/` and `assets/` at the root of the package (the `Resources/` folder is removed). The import of the routes changes:

```diff
  # config/routes/austral_graphic_items.yaml
  austral_graphic_items:
-   resource: '@AustralGraphicItemsBundle/Resources/config/routes.yaml'
+   resource: '@AustralGraphicItemsBundle/config/routes.yaml'
```

The routes keep their names and paths. In `austral_graphic_items_icon` (`/graphic-items/icons/{keyname}.svg`), `{keyname}` contains the library: `/graphic-items/icons/austral-picto/cog.svg`. Its requirement is `(?!\.\.?/)[^/]+/[^/]+` (one `/`, a library that is not `.` nor `..`): the URLs of 3.1 (`/graphic-items/icons/austral-picto-cog.svg`) give a 404. Generate the URLs with the route:

```twig
{{ path('austral_graphic_items_icon', {keyname: 'austral-picto/cog'}) }}
```

The templates of the bundle are in the Twig namespace `@AustralGraphicItems` and are overridden in `templates/bundles/AustralGraphicItemsBundle/`.

### Classes moved, replaced or removed

| 3.1 | 4.0 |
|-----|-----|
| `Austral\GraphicItemsBundle\Admin\ItemAdmin` | `Austral\GraphicItemsBundle\Bridge\Admin\ItemAdmin` |
| `Austral\GraphicItemsBundle\Admin\ItemCategoryAdmin` | `Austral\GraphicItemsBundle\Bridge\Admin\ItemCategoryAdmin` |
| `Austral\GraphicItemsBundle\Field\GraphicItemField` | `Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField` (final) |
| `Austral\GraphicItemsBundle\Column\GraphicItem` | `Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn` |
| `Services\AustralPicto` | `Source\AustralPictoSource` (final) |
| `Services\SimpleIcon` | `Source\SimpleIconsSource` (final) |
| `Services\ExtendLibraryPicto` | `Source\LibraryPictoSource` (final), one service by library |
| `Services\ExtendLibrariesPicto` | removed: one `LibraryPictoSource` by library, tagged `austral.graphic_items.picto_source` |
| `Services\CustomPicto` | `Source\CustomPictoSource` (final) |
| `TwigExtension\GraphicItemTwig` | removed: `Twig\Components\GraphicItem\GraphicItem` (`Austral:GraphicItem`) and `Services\GraphicItemRenderer` |
| `Configuration\GraphicItemsConfiguration` | removed: the configuration is the parameter `austral_graphic_items.extend_libraries_picto` |
| `Listener\FormListener` | removed: `GraphicItemField` renders the field of a picto of design-bundle |
| `DependencyInjection\Compiler\DoctrineResolveTargetEntityPass` | removed: `resolve_target_entities` is added by `prepend()` of the extension |

```bash
grep -rl 'Austral\\GraphicItemsBundle\\' src/ config/ | xargs sed -i \
  -e 's/Austral\\GraphicItemsBundle\\Field\\GraphicItemField/Austral\\GraphicItemsBundle\\Bridge\\Form\\GraphicItemField/g' \
  -e 's/Austral\\GraphicItemsBundle\\Column\\GraphicItem\b/Austral\\GraphicItemsBundle\\Bridge\\List\\GraphicItemColumn/g' \
  -e 's/Austral\\GraphicItemsBundle\\Admin\\/Austral\\GraphicItemsBundle\\Bridge\\Admin\\/g'
```

> **Warning:** this command changes the `use` statements only: rename `new GraphicItem(` into `new GraphicItemColumn(` and update its arguments (see below). The sources (`Source\*`) have a new API: there is no replacement by `sed`.

#### `GraphicItemManagement`

| 3.1 | 4.0 |
|-----|-----|
| `init()` | removed: the sources are read on first use, nothing to call |
| `getPictos(false)` (pictos by type: `austral-picto`, `simple-icon`, `<library>`, `custom-picto`) | `getPictos()`: the pictos of every source by keyname |
| `getPictos(true)` (pictos by type and by category) | `getGroups()`: `list<PictoGroup>` (`key`, `label`, `translateLabel`, `pictos`) |
| `getPicto(string $keyname)` | `getPicto(?string $keyname)`: `null` for `null` or a name without `/` |
| `spriteSVG()` | unchanged; `getSpriteOutput()` returns the XML of the sprite from `cache.system`, `getSpriteCacheKey()` its key, `getSpriteVersion()` its `ETag` |
| constructor `(SimpleIcon, AustralPicto, ExtendLibrariesPicto, CustomPicto, Debug)` | `(iterable $sources, CustomPictoSource $customSource, Debug $debug, CacheInterface $cache)` |
| | new: `getSources()`, the sources by name |

```diff
- $picto = $graphicItemManagement->init()->getPicto('austral-picto-cog');
+ $picto = $graphicItemManagement->getPicto('austral-picto/cog');
```

#### `CustomPicto::getPictosByCateg()`

Removed. The groups of the custom pictos (one by category, `custom-<id of the category>` or `custom-default`) are given by `CustomPictoSource::groups()` and, with the other libraries, by `GraphicItemManagement::getGroups()`.

#### `Picto`

| 3.1 | 4.0 |
|-----|-----|
| `getContent()`, `setContent()` | removed: the file (`getPath()`) is read when the picto is rendered; the content of a custom picto is never a `data:` URL any more |
| `getSvgPath()`, `setSvgPath()` | removed (paths of the font of 3.1) |
| `create(string $keyname = null)`, `__construct(string $keyname = null)` | `create(?string $keyname = null)`, `__construct(?string $keyname = null)` |
| `getCategory()`: `austral-picto`, `simple-picto`, `<library>-picto`, `custom-picto-<id>` | `austral-picto`, `simple-icons`, `<library>`, `custom` |
| `getKeynameReal()` of a custom picto: `custom-picto-<keyname>` | `<keyname>` |
| | new: `isValidName()`, `fromArray()`, `toArray()` |

#### `SpriteSVG`

The class is final. Its constructor takes no argument (`$grid` removed). `add(string $keyname, string $filename, string $fill = SpriteSVG::DEFAULT_COLOR)` replaces `add($keyname, $filename, $fill, int $row, int $col = 0)`; `addAllStates()` is removed:

```diff
- $sprite->addAllStates($picto->getKeyname(), $picto->getPath(), $i);
+ $sprite->add($picto->getKeyname(), $picto->getPath());
```

A file that is not valid XML is ignored.

#### `GraphicItemColumn`

`GraphicItemColumn` extends `TemplateColumn` of list-bundle 4: the constructor is `(string $name, array $options = [])`, the label is the option `label`.

```diff
- use Austral\GraphicItemsBundle\Column\GraphicItem;
- ->addColumn(new GraphicItem('graphicItemIcon', 'fields.graphicItemIcon.entitled'))
+ use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
+ ->add(new GraphicItemColumn('graphicItemIcon', ['label' => 'fields.graphicItemIcon.entitled']))
```

#### `GraphicItemField`

`GraphicItemField` extends `Austral\FormBundle\Field\Field` of form-bundle 4 (`Field\Base\Field` in 3.1): `create(string $name, array $options = [])`. Its form type is `GraphicItemType` (block prefix `graphic_item`): the field of a picto of design-bundle, `Austral:Form:Fields:Picto`, is its widget (block `graphic_item_widget` of the form theme `@AustralGraphicItems/form/graphic-item-theme.html.twig`, added to `twig.form_themes` by the bundle with form-bundle), in a row `field-row-picker` of the form theme of design-bundle. The option `template` is no longer set by the field (`template.path` was `graphic-item-field.html.twig`), the template `form/graphic-item-field/graphic-item-field.html.twig` is removed.

> **Warning:** an option `template` given to the field in 3.1 is no longer the template of the selector. To change the field, override the block `graphic_item_widget` in a form theme of the application (`twig.form_themes`, after the theme of the bundle).

#### Selector of the admin: popin `graphicItems` replaced

In 3.1, `FormListener` added to the form a popin `graphicItems` of admin-bundle and a button for each `GraphicItemField`. In 4.0, the field is the field of a picto of design-bundle (`Austral:Form:Fields:Picto`): a box that opens the selector of the pictos shared by the page (libraries, search, "Delete the picto"), built by design-bundle from its library `austral-picto` and the JSON of the libraries of the bundle (`/graphic-items/libraries/<library>.json`, added to `austral_design.picto.sources` by the bundle); the preview is rendered by `Austral:Picto` with the provider of the bundle (`GraphicItemsPictoProvider`). The bundle ships no script.

The JSON of the libraries need the role `ROLE_ADMIN_ACCESS`: import the routes of the bundle without prefix and cover `/graphic-items/libraries/` with a firewall that shares the session of the admin:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            # ...
        austral_graphic_items:
            pattern: ^/graphic-items/libraries/
            context: austral_admin      # the firewall of the admin (or its "context" when it has one): the same session
            lazy: true
            provider: austral_security_user
```

> **Warning:** an override of the popin `graphicItems` of 3.1 is no longer used.

#### From an earlier 4.x-dev: the picker of the bundle removed

An earlier 4.x-dev had its own selector. It is removed, replaced by the field of a picto of design-bundle:

| Earlier 4.x-dev | 4.0 |
|-----------------|-----|
| `<twig:Austral:GraphicItemPicker …/>` | `<twig:Austral:Form:Fields:Picto id="…" name="…" value="{{ keyname }}"/>` of design-bundle |
| page module `graphic-items-picker` (`GraphicItemPickerAdmin`), role `ROLE_GRAPHIC_ITEMS_PICKER` | removed: the JSON of the libraries need `ROLE_ADMIN_ACCESS` |
| `GraphicItemField`: hidden input and option `after` (the selector) | form type `GraphicItemType`, block `graphic_item_widget` |
| `assets/admin.js`, `assets/components/graphic-item-picker/`, `encore.mjs` | removed: the bundle ships no script |

The role `ROLE_GRAPHIC_ITEMS_PICKER` is no longer used: remove it from the groups of the admin if it was created.

### Entities

The entities are mapped with attributes (Doctrine ORM 3, entity-file-bundle 4) instead of annotations. The tables and the columns do not change. Update the entities of the application from the skeletons `src/Skeleton/Entity/Item.php` and `src/Skeleton/Entity/ItemCategory.php`:

```diff
- /**
-  * @ORM\Table(name="austral_graphic_items_item")
-  * @ORM\Entity(repositoryClass="Austral\GraphicItemsBundle\Repository\ItemRepository")
-  * @ORM\HasLifecycleCallbacks
-  */
+ #[ORM\Table(name: 'austral_graphic_items_item')]
+ #[ORM\Entity(repositoryClass: ItemRepository::class)]
+ #[ORM\HasLifecycleCallbacks]
  class Item extends BaseItem
```

- `$id` is typed `string` (a UUID set by the constructor): a child entity that declares `$id` again without type no longer compiles; remove it.
- `ItemCategoryInterface::setkeyname()` is written `setKeyname()` (PHP method names are case-insensitive: nothing breaks, rename it for consistency).
- `ItemEntityManager::create()` and `ItemCategoryEntityManager::create()` are no longer overridden: `create()` of entity-bundle 4 returns `EntityInterface` (`ItemInterface` / `ItemCategoryInterface` in 3.1).
- `retreiveByKeyname()` of `ItemRepository`, `ItemCategoryRepository`, `ItemEntityManager` and `ItemCategoryEntityManager` is renamed `retrieveByKeyname(string $keyname, ?callable $closure = null)`, without alias (as `retrieveByKey()` of entity-bundle 4).

```bash
grep -rl 'retreiveByKeyname' src/ templates/ | xargs sed -i 's/retreiveByKeyname/retrieveByKeyname/g'
```

> **Warning:** if one of your repositories or entity managers **overrides** `retreiveByKeyname()`, your override is no longer called after the upgrade, and no error is raised. Rename it to `retrieveByKeyname()`.

The name of the file and the alternative text of the picto are inputs of the modal of the editor of the file, added by
entity-file-bundle from `#[UploadParameters(virtualNameField: 'pictoReelname', altField: 'pictoAlt')]` of `Item::$picto`
(inherited by the entity of the application). An `ItemAdmin` of the application that added the modal
`popup-editor-picto` or the inputs `pictoAlt` / `pictoReelname` can remove them (an input kept is not duplicated).

### Services

The services are defined explicitly (no autowiring, no autoconfiguration). Their ids are the class names, private: inject them through the constructor of your services. Only the public aliases can be fetched from the container.

| 3.1 | 4.0 |
|-----|-----|
| `austral.graphic_items.management` | unchanged (public alias of `Services\GraphicItemManagement`) |
| | `austral.graphic_items.renderer` (public alias of `Services\GraphicItemRenderer`) |
| `austral.entity_manager.graphic_items.item`, `austral.entity_manager.graphic_items.item_category` | unchanged (public aliases) |
| `austral.graphic_items.simple_icon` | removed: `Source\SimpleIconsSource` (private) |
| `austral.graphic_items.austral_picto` | removed: `Source\AustralPictoSource` (private) |
| `austral.graphic_items.extend_libraries_picto` | removed: `austral.graphic_items.library.<name>` (private), one by library |
| `austral.graphic_items.custom_picto` | removed: `Source\CustomPictoSource` (private) |
| `austral.graphic_items.config` | removed: parameter `austral_graphic_items.extend_libraries_picto` |
| `twig.extension.graphic_items` | removed: `Austral:GraphicItem`, `austral.graphic_items.renderer` |
| `austral.graphic_items.form.listener` | removed |
| class aliases (`Austral\GraphicItemsBundle\Services\SimpleIcon`, `...\TwigExtension\GraphicItemTwig`…) | removed with their classes; the ids of the kept classes are their names, private |

```diff
- $container->get('twig.extension.graphic_items')->render($keyname)
+ $container->get('austral.graphic_items.renderer')->render($keyname)
```

### Configuration and parameters

#### `extend_libraries_picto`

The key `data_path` is removed (it was never read): remove it, or the configuration is refused. Each library has only `path`, relative to the folder of the project.

```diff
  # config/packages/austral_graphic_items.yaml
  austral_graphic_items:
    extend_libraries_picto:
      my-icons:
        path: assets/my-icons
-       data_path: assets/my-icons/selection.json
```

The names of the libraries are validated: letters, digits, `_` and `-` only, and not `austral-picto`, `simple-icons` nor `custom`. They are no longer normalized: `my-icons` stays `my-icons` (in 3.1 it became `my_icons`, see the migration of the names above). Only the SVG files of the folder itself are read, not its sub-folders.

#### Classes of the entities: `entities`

The parameters `austral.entity.graphic_items.item.class` and `austral.entity.graphic_items.item_category.class` are now set by the bundle from the new configuration `entities`, and `resolve_target_entities` is added to DoctrineBundle by `prepend()`:

```diff
- # config/services.yaml
- parameters:
-   austral.entity.graphic_items.item.class: App\Entity\GraphicItem\Item
+ # config/packages/austral_graphic_items.yaml
+ austral_graphic_items:
+   entities:
+     item: App\Entity\GraphicItem\Item                  # default: App\Entity\Austral\GraphicItemsBundle\Item
+     item_category: App\Entity\GraphicItem\ItemCategory # default: App\Entity\Austral\GraphicItemsBundle\ItemCategory
```

> **Warning:** a class given in the parameters of 3.1 is no longer used to resolve the interfaces of the bundle, and no error is raised. Move it to `austral_graphic_items.entities`.

#### Parameters removed

| 3.1 | 4.0 |
|-----|-----|
| `austral_graphic_items` (the whole configuration) | `austral_graphic_items.extend_libraries_picto` |
| `austral.resolve_target_entities.graphic_items` | removed: `prepend()` of the extension, from `austral_graphic_items.entities` |
| `austral.admin.class.graphic_items.item.class`, `austral.admin.class.graphic_items.item_category.class` | `austral_admin.modules.config.children.item.class`, `...item_category.class` |
| `austral.admin.modules.graphic_items_bundle.config.enabled`, `.config.item.enabled`, `.config.item_category.enabled` | `austral_admin.modules.config.enabled`, `...children.item.enabled`, `...children.item_category.enabled` |
| `austral_admin.modules.graphic_items_bundle` (module `config_graphic_items`) | modules added by `prepend()`, container module `config` |

#### Modules of the admin

The modules are added to admin-bundle by `prepend()` (`src/Bridge/Admin/austral_admin.yaml`) when admin-bundle is enabled. The container module is named `config` (`config_graphic_items` in 3.1); its children `item_category` (`config/graphic-item-category`, sortable) and `item` (`config/graphic-item`) keep the routes and the names of 3.1, so their roles (`ROLE_CONFIG`, `ROLE_CONFIG_GRAPHIC_ITEM`, `ROLE_CONFIG_GRAPHIC_ITEM_CATEGORY_EDIT`…). Change or disable them in the configuration of admin-bundle:

```diff
- # config/services.yaml
- parameters:
-   austral.admin.modules.graphic_items_bundle.config.item.enabled: false
-   austral.admin.class.graphic_items.item_category.class: App\Admin\ItemCategoryAdmin
+ # config/packages/austral_admin.yaml
+ austral_admin:
+   modules:
+     config:
+       children:
+         item: { enabled: false }
+         item_category: { class: App\Admin\ItemCategoryAdmin }
```

> **Warning:** the parameters of 3.1 are no longer read, and no error is raised: a module disabled or an Admin class changed by a parameter comes back to the default of the bundle.

#### XML namespace

The XML namespace of the bundle configuration is `https://austral.dev/schema/dic/austral_graphic_items` (`https://austral.app/...` in 3.1).

### Cache of the pictos

The lists of the pictos of files (`austral-picto`, Simple Icons, the libraries) are kept as arrays in `cache.system`, cleared by `cache:clear`, no longer serialized in files of `var/cache`. Delete the files of 3.1, which are outside the cache of the kernel:

```bash
rm -f var/cache/austral-picto var/cache/simple-icons var/cache/<library>   # <library>: names of 3.1 (my_icons)
php bin/console cache:clear
```

After a change of the SVG files (a new file in a library, a picto of the project), clear the cache (`php bin/console cache:clear`, or `php bin/console cache:pool:clear cache.system`). The custom pictos are read from the database once by request and are never cached: a picto saved in the admin is seen at once.

### `austral-picto`: pictos of design-bundle

The `austral-picto` pictos are the SVG files of the sub-folder `austral-picto` of every folder of `austral_design.picto`: the folders of the project (`austral_design.picto.paths`) first, then `assets/svg` of design-bundle. The first file found wins: `assets/svg/austral-picto/cog.svg` in the project replaces `austral-picto/cog` of design-bundle, as for `Austral:Picto`. The `selection.json` of the font of design-bundle 3.1 is no longer read.

> **Warning:** a name of the font of 3.1 that has no file in `vendor/austral/design-bundle/assets/svg/austral-picto/` (or in the folders of the project) is unknown in 4.0: it renders nothing. Check the names you use.

### Simple Icons: names of the icons

The data of Simple Icons are read from `data/simple-icons.json` of simple-icons/simple-icons 15 (`_data/simple-icons.json` in 3.1). The name of an icon is its `slug` in the data or, without, the slug of its title computed as the SDK of Simple Icons does (`SimpleIconsSource::titleToSlug()`); its file is `icons/<slug>.svg`. In 3.1 the bundle computed its own name from the title.

> **Warning:** for some icons the name of 3.1 is not the slug of Simple Icons: after the migration of the names, check the `simple-icons/<name>` values you store (see the command at the end of [In the database](#in-the-database)).

### Routes of the pictos: headers and cache

- `austral_graphic_items_icon` (the file of a picto) adds `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox` and `X-Content-Type-Options: nosniff`: a picto opened alone runs no script, and the browser never guesses its type. The headers of 3.1 (`Access-Control-Allow-Origin: *`, `Austral: Generate`, `Access-Control-Expose-Headers`), `ETag` and `Last-Modified` are kept, and a 304 is returned by Symfony (no more `exit`). `Cache-Control` is `public, no-cache` (one year in 3.1): the browser asks at each use whether the file changed, an image replaced in the admin is seen.
- The `Content-Type` of a custom picto that is not an SVG is its real type (`image/png`…); it was `image/svg+xml` for every file.
- An unknown picto gives a 404, a picto whose file is missing too.
- `austral_graphic_items_icons` (the sprite, without the custom pictos): the XML is built once and kept in `cache.system`; the response has an `ETag` (a hash of its content), checked before the sprite is read.

### Build of the administration

The bundle ships no script nor styles: the field of a picto and its selector are in design-bundle, built with the administration (`npm run build`).

### Protected helper methods are no longer static

These protected methods are now instance methods:

- `AbstractFilePictoSource::svgFiles()`, `svgPicto()` and `viewBox()`

A subclass that overrides one of them must declare it without `static` (PHP refuses a static method that overrides a non-static one). A call through `self::` or `static::` from an instance method still works; prefer `$this->`.

```php
// Before
protected static function viewBox(string $path): string

// After
protected function viewBox(string $path): string
```
