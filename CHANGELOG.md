# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

Rewrite of the bundle for Austral 4.0. See [UPGRADE-4.0](UPGRADE-4.0.md).

### Added

- Twig component `Austral:GraphicItem` (`<twig:Austral:GraphicItem keyname="austral-picto/cog"/>`): an SVG picto in the `Austral:Picto` component of design-bundle, a custom picto that is not an SVG in an `<img>` (route `austral_graphic_items_icon`). Props `keyname`, `size` (`sm`, `md`, `lg`), `theme` (`fill`, `stroke`, `all`), `titleRemove`, `idReplace`, `class`, `alt`. Kept from 3.1: the class of the category on the `<svg>`, the color of the brand of Simple Icons, `<title>` removed and ids made unique by default, `aria-hidden="true"`.
- `Services\GraphicItemRenderer` (public alias `austral.graphic_items.renderer`): `render(?string $keyname, array $props = [])` renders `Austral:GraphicItem` from PHP, `""` for an empty keyname.
- `Source\PictoSourceInterface` (`getName()`, `all()`, `get()`, `groups()`), one source by library: `AustralPictoSource` (`austral-picto`), `SimpleIconsSource` (`simple-icons`), `LibraryPictoSource` (one service `austral.graphic_items.library.<name>` by library of `extend_libraries_picto`), `CustomPictoSource` (`custom`, the database); `AbstractFilePictoSource` for the sources of files. The sources of files are tagged `austral.graphic_items.picto_source`.
- `Model\PictoGroup`: a group of the selector (a library, or a category of the custom pictos); `GraphicItemManagement::getGroups()` and `getSources()`.
- `Model\Picto::isValidName()`, `fromArray()` and `toArray()`.
- `Sanitizer\SvgSanitizer` and `Sanitizer\SvgAttributeSanitizer` (symfony/html-sanitizer): the SVG of a custom picto is cleaned before it is inserted in a page (allowlist of SVG elements and attributes, `href`, `xlink:href` and `url()` limited to `#id` fragments), the result kept in `cache.system`.
- Selector of the pictos in the admin: Twig component `Austral:GraphicItemPicker` (preview, buttons "choose" and "delete"), rendered after the hidden input of `GraphicItemField` (option `after` of form-bundle); one shared modal by page, loaded on demand from the page module `graphic-items-picker` (`GraphicItemPickerAdmin`, role `ROLE_GRAPHIC_ITEMS_PICKER`, not in the navigation); script and styles in `assets/components/graphic-item-picker/`.
- `encore.mjs`: the scripts of the selector, added to the entry `austral-admin` by the detection of the `encore.mjs` of the Austral bundles of admin-bundle (contract `{admin: string[]}`).
- `Bridge\Admin\austral_admin.yaml`: the modules of the bundle, added by `prepend()` (`AdminModulesPrepender`) when admin-bundle is enabled; services of the bridge in `config/bridge/admin.yaml`.
- Configuration `austral_graphic_items.entities` (`item`, `item_category`): the classes of the application, used for `resolve_target_entities` (added by `prepend()`).
- Headers `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox` and `X-Content-Type-Options: nosniff` on the file of a picto (route `austral_graphic_items_icon`).
- Translations `fields.category`, `fields.updated`, `fields.picto`, `fields.alt`, `fields.reelname`, `graphic-item.select.all`, `graphic-item.search.entitled`, `pages.names.config`, `pages.names.graphicItemsPicker`.
- Tests of the configuration, of the container, of the sources, of the management, of the sanitizer, of the component, of the controller, of the entities, of the repositories and of the bridges.

### Changed

- Forms of the modules `config/graphic-item` and `config/graphic-item-category`: the key (`keyname`) is in the collapsed fieldset `devConfig` ("Developer configuration"), shown to a root user (`ROLE_ROOT`) only, as in domain-bundle; without key, it is filled with the name when it is saved.
- **BREAKING** Requires PHP 8.4, Symfony 7.4, Doctrine ORM 3, austral/admin-bundle 4 and simple-icons/simple-icons `^15.16`.
- **BREAKING** The names of the pictos have the format of a folder, `<library>/<name>`: `austral-picto-cog` is `austral-picto/cog`, `simple-icon-facebook` is `simple-icons/facebook`, `custom-picto-<keyname>` is `custom/<keyname>`, `<library>-<name>` is `<library>/<name>`. The values stored in the database must be migrated (SQL in UPGRADE-4.0).
- **BREAKING** The category of a picto (and its CSS class `category-<category>`) is its library: `austral-picto`, `simple-icons` (`simple-picto` in 3.1), `<library>` (`<library>-picto` in 3.1), `custom` (`custom-picto-<id of the category>` in 3.1).
- **BREAKING** The `austral-picto` pictos are the SVG files of the sub-folder `austral-picto` of every folder of `austral_design.picto` (the folders of the project first, then `assets/svg` of design-bundle; the first file found wins), no longer the font of design-bundle 3.1 (`selection.json` is no longer read).
- **BREAKING** Simple Icons: the data are read from `data/simple-icons.json` of the package (`_data/simple-icons.json` in 3.1) and the name of an icon is its `slug`, or the slug of its title as computed by the SDK of Simple Icons (`SimpleIconsSource::titleToSlug()`), instead of the name built by the bundle in 3.1.
- **BREAKING** The lists of the sources of files (`austral-picto`, `simple-icons`, the libraries) are kept as arrays in `cache.system` (cleared by `cache:clear`), no longer serialized in `var/cache/austral-picto`, `var/cache/simple-icons` and `var/cache/<library>`; the custom pictos are read once by request, never cached. The content of a file is read when the picto is rendered.
- **BREAKING** Structure recommended by Symfony: `src/`, `config/`, `templates/`, `translations/` and `assets/` at the root of the package (`AustralGraphicItemsBundle::getPath()`); the routes are imported from `@AustralGraphicItemsBundle/config/routes.yaml`.
- **BREAKING** Route `austral_graphic_items_icon`: `{keyname}` is `<library>/<name>` (requirement `(?!\.\.?/)[^/]+/[^/]+`); the URLs of 3.1 (`/graphic-items/icons/austral-picto-cog.svg`) give a 404.
- **BREAKING** Classes moved: `Admin\ItemAdmin` and `Admin\ItemCategoryAdmin` to `Bridge\Admin\`, `Field\GraphicItemField` to `Bridge\Form\GraphicItemField` (final), `Column\GraphicItem` to `Bridge\List\GraphicItemColumn`, `Services\AustralPicto`, `Services\SimpleIcon`, `Services\ExtendLibraryPicto` and `Services\CustomPicto` to `Source\AustralPictoSource`, `Source\SimpleIconsSource`, `Source\LibraryPictoSource` and `Source\CustomPictoSource` (final, new API).
- **BREAKING** `GraphicItemManagement`: constructor `(iterable $sources, CustomPictoSource $customSource, Debug $debug, CacheInterface $cache)`; `init()` removed (the sources are read on first use); `getPictos()` takes no argument and returns the pictos of every source by keyname (`getPictos(true)` is replaced by `getGroups()`); `getPicto(?string $keyname)` accepts `null`; `getSpriteCacheKey()` and `getSpriteOutput()` added.
- **BREAKING** `Model\Picto`: `content` (`getContent()`, `setContent()`) and `svgPath` (`getSvgPath()`, `setSvgPath()`) removed; `create()` and the constructor take `?string`.
- **BREAKING** `SpriteSVG` is final: the constructor takes no argument, `add(string $keyname, string $filename, string $fill = SpriteSVG::DEFAULT_COLOR)` (no row nor column), `addAllStates()` removed; a file that is not valid XML is ignored.
- **BREAKING** `GraphicItemField` extends `Austral\FormBundle\Field\Field` of form-bundle 4: the selector is rendered by the option `after` (template `@AustralGraphicItems/form/graphic-item-field/graphic-item-field.html.twig`), the option `template` (`template.path` = `graphic-item-field.html.twig` in 3.1) is no longer set.
- **BREAKING** `GraphicItemColumn` extends `TemplateColumn` of list-bundle 4: constructor `(string $name, array $options = [])`, the label is the option `label` (the argument `$entitled` in 3.1); template `@AustralGraphicItems/list/graphic-item-column/graphic-item-column.html.twig`.
- **BREAKING** The selector of a picto no longer uses the popin `graphicItems` of admin-bundle 3.1 (added by `FormListener`): it is the component `Austral:GraphicItemPicker`, its modal comes from the page module `graphic-items-picker`, which needs the role `ROLE_GRAPHIC_ITEMS_PICKER`.
- **BREAKING** Entities: attributes of Doctrine ORM 3 and of entity-file-bundle 4 (`UploadParameters`, `ImageSize`) instead of annotations; `$id` is typed `string`; `ItemCategoryInterface::setkeyname()` is written `setKeyname()`; `retreiveByKeyname()` of the repositories and of the entity managers is renamed `retrieveByKeyname()`, its closure is a `?callable`. The tables and the columns do not change.
- **BREAKING** Services are defined explicitly (no autowiring, no autoconfiguration), their ids are the class names and they are private. Public aliases: `austral.graphic_items.management`, `austral.graphic_items.renderer`, `austral.entity_manager.graphic_items.item`, `austral.entity_manager.graphic_items.item_category`.
- **BREAKING** Modules of the admin, added by `prepend()`: the container module is `config` (`config_graphic_items` in the parameter `austral_admin.modules.graphic_items_bundle` in 3.1), with the children `item_category` (`config/graphic-item-category`, sortable) and `item` (`config/graphic-item`); the routes and the names of 3.1 are kept. They are changed or disabled in `austral_admin.modules.config`.
- **BREAKING** `extend_libraries_picto`: the names of the libraries are kept as written (`my-icons` stays `my-icons`, no normalization), contain only letters, digits, `_` and `-`, and cannot be `austral-picto`, `simple-icons` or `custom`; a library is read from `%kernel.project_dir%/<path>`.
- Controller of the routes: a Symfony `Response` (no more `header()`, `exit` nor `$_SERVER`), `ETag`, `Last-Modified` and 304 by `isNotModified()`; the headers of 3.1 are kept (`Access-Control-Allow-Origin: *`, `Austral: Generate`, `Access-Control-Expose-Headers`); the `Content-Type` of a custom picto that is not an SVG is its real type (`image/svg+xml` for every file in 3.1); 404 for an unknown picto.
- Route `austral_graphic_items_icons`: the sprite is kept in `cache.system`, its `ETag` (derived from the keys of the lists of the sources) is checked before it is read or built.
- The SVG files are listed only in their folder, without sub-folders; a file whose real path is outside the folder (symbolic link) or whose name is not a valid segment is ignored; the viewBox is read whatever its values.
- `ItemAdmin` and `ItemCategoryAdmin` on the API of admin-bundle 4; an item or a category without key gets its name as key when it is saved.
- The rule of the uploads `graphic_items_picto` (10M, images and SVG) is given to entity-file-bundle by `config/austral_entity_file.yaml`, loaded by the extension.
- The XML namespace of the bundle configuration is `https://austral.dev/schema/dic/austral_graphic_items`.
- The admin bridge is loaded from the registered bundles (`kernel.bundles`), not from `config/bundles.php` of the application.

### Fixed

- The SVG of a custom picto is no longer inserted as it was uploaded: `<script>`, `<foreignObject>`, `<style>`, `<image>`, `<a>`, the `on*` attributes, the comments and `<title>` are removed.
- The `keynameReal` of a custom picto is its keyname (it was `custom-picto-<keyname>`).
- The 304 of the route `austral_graphic_items_icon` is a Symfony response (it ended the script with `exit`).

### Removed

- **BREAKING** Twig function and filter `graphic_item_render` and `TwigExtension\GraphicItemTwig` (service `twig.extension.graphic_items`): use `<twig:Austral:GraphicItem keyname="..."/>` or `austral.graphic_items.renderer`.
- **BREAKING** `Services\ExtendLibrariesPicto` (one `LibraryPictoSource` by library), `Configuration\GraphicItemsConfiguration`, `Listener\FormListener`, `DependencyInjection\Compiler\DoctrineResolveTargetEntityPass`, `CustomPicto::getPictosByCateg()`.
- **BREAKING** The service ids `austral.graphic_items.simple_icon`, `austral.graphic_items.austral_picto`, `austral.graphic_items.extend_libraries_picto`, `austral.graphic_items.custom_picto`, `austral.graphic_items.config`, `twig.extension.graphic_items` and `austral.graphic_items.form.listener`.
- **BREAKING** The parameters `austral_graphic_items` (replaced by `austral_graphic_items.extend_libraries_picto`), `austral.resolve_target_entities.graphic_items`, `austral.admin.class.graphic_items.item.class`, `austral.admin.class.graphic_items.item_category.class`, `austral.admin.modules.graphic_items_bundle.config.enabled`, `austral.admin.modules.graphic_items_bundle.config.item.enabled`, `austral.admin.modules.graphic_items_bundle.config.item_category.enabled` and `austral_admin.modules.graphic_items_bundle`; `Resources/config/parameters.yaml` and `austral_form.yaml`.
- **BREAKING** The key `data_path` of `extend_libraries_picto` (it was never read).

## [3.1.0] - 2023-05-26

- Create new bundle

[Unreleased]: https://github.com/austral-project/graphic-items-bundle/compare/v3.1.1...4.x
[3.1.0]: https://github.com/austral-project/graphic-items-bundle/releases/tag/v3.1.0
