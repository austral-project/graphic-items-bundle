# Austral Graphic Items

[![Version](https://img.shields.io/packagist/v/austral/graphic-items-bundle?label=version)](https://packagist.org/packages/austral/graphic-items-bundle)
[![CI](https://github.com/austral-project/graphic-items-bundle/actions/workflows/ci.yml/badge.svg?branch=4.x)](https://github.com/austral-project/graphic-items-bundle/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/austral/graphic-items-bundle/php?version=4.x-dev)](https://packagist.org/packages/austral/graphic-items-bundle)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/graphic-items-bundle)](LICENSE)

The pictos of an Austral site, in one place: the pictos of design-bundle (`austral-picto`), the icons of [Simple Icons](https://simpleicons.org), the libraries of SVG files of the project and the custom pictos uploaded in the back office. A picto is named `<library>/<name>`, rendered by a Twig component and chosen with the field of a picto of design-bundle (`Austral:Form:Fields:Picto`): the bundle feeds its selector and its preview by itself.

> This bundle is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.

## Requirements

- PHP 8.4 or higher
- Symfony 7.4
- Doctrine ORM 3
- austral/admin-bundle 4 (and the Austral bundles it needs)

## Installation

```bash
composer require austral/graphic-items-bundle
```

If you do not use Symfony Flex, register the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\GraphicItemsBundle\AustralGraphicItemsBundle::class => ['all' => true],
];
```

Import the routes of the pictos, without prefix (the selector of the field of a picto loads the JSON of the libraries from them):

```yaml
# config/routes/austral_graphic_items.yaml
austral_graphic_items:
  resource: '@AustralGraphicItemsBundle/config/routes.yaml'
```

Create the two entities of the application from the skeletons `src/Skeleton/Entity/Item.php` and `src/Skeleton/Entity/ItemCategory.php` (`App\Entity\Austral\GraphicItemsBundle\`, tables `austral_graphic_items_item` and `austral_graphic_items_item_category`), then update the database schema:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

The JSON of the libraries (`/graphic-items/libraries/<library>.json`) need the role `ROLE_ADMIN_ACCESS` and are outside of the path of the admin: cover them with a firewall that shares the session of the admin (already there in a project of austral/skeleton). Without it, the selector shows only the pictos of design-bundle:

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

A firewall `main` that covers the whole site is enough too, with the same `context` as the firewall of the admin. The bundle ships no script: the field and its selector are built with design-bundle.

## Configuration

All the keys are optional:

```yaml
# config/packages/austral_graphic_items.yaml
austral_graphic_items:
  extend_libraries_picto:          # libraries of SVG files of the project, by name
    my-icons:
      path: assets/my-icons        # folder of the SVG files, relative to the folder of the project
  entities:
    item: App\Entity\Austral\GraphicItemsBundle\Item
    item_category: App\Entity\Austral\GraphicItemsBundle\ItemCategory
```

- `extend_libraries_picto`: each library is a folder of SVG files (not its sub-folders); its pictos are named `<library>/<file without .svg>` (`my-icons/arrow`). A name contains only letters, digits, `_` and `-`, is kept as written, and cannot be `austral-picto`, `simple-icons` or `custom`.
- `entities`: the classes of the application; the interfaces `ItemInterface` and `ItemCategoryInterface` are resolved to them.

The rule of the uploads of the custom pictos is `graphic_items_picto` of entity-file-bundle (10M, JPEG, PNG, GIF and SVG): change it in `austral_entity_file.uploads.graphic_items_picto`. An SVG over 10 MB is refused by the form in every case: it would not be cleaned.

## Usage

### Names of the pictos

| Library | Name | Files |
|---------|------|-------|
| `austral-picto` | `austral-picto/cog` | sub-folder `austral-picto` of the folders of `austral_design.picto`: the folders of the project first, then `assets/svg` of design-bundle (the first file found wins) |
| `simple-icons` | `simple-icons/facebook` | `vendor/simple-icons/simple-icons/icons/<slug>.svg`, with the color of the brand |
| a library of `extend_libraries_picto` | `my-icons/arrow` | the folder of the library |
| `custom` | `custom/<keyname>` | the custom pictos of the admin (an SVG or an image) |

The lists of the files are kept in `cache.system`: clear the cache (`php bin/console cache:clear`) after adding or changing a file; the browsers then get the new lists by themselves. The custom pictos are read from the database, never cached.

### Twig

```twig
<twig:Austral:GraphicItem keyname="austral-picto/cog"/>
<twig:Austral:GraphicItem keyname="{{ item.picto }}" size="lg" theme="stroke" class="my-picto"/>
<twig:Austral:GraphicItem keyname="{{ item.picto }}" :titleRemove="false" :idReplace="false" alt="Logo"/>
```

An SVG picto is rendered in the `Austral:Picto` component of design-bundle (`<span class="picto fill size-md graphic-item">`), its `<svg>` with `aria-hidden="true"` and the class `picto-item-svg category-<library>`. A custom picto that is not an SVG is an `<img>` (route `austral_graphic_items_icon`). An empty or unknown keyname renders nothing.

| Prop | Default | |
|------|---------|---|
| `keyname` | `null` | `<library>/<name>` |
| `size` | `md` | `sm`, `md`, `lg` (`Austral:Picto`) |
| `theme` | `fill` | `fill`, `stroke`, `all` (`Austral:Picto`) |
| `titleRemove` | `true` | removes the `<title>` of the SVG |
| `idReplace` | `true` | makes the ids of the SVG unique in the page |
| `class` | `null` | other classes |
| `alt` | `null` | alternative text of the `<img>` of a custom picto that is not an SVG: `null` for the text written in the admin, `""` for a decorative picto |

The SVG of a custom picto is cleaned before it is rendered (symfony/html-sanitizer, allowlist of SVG elements and attributes): scripts, `<style>`, links, embedded images and `<title>` are removed. An attribute `style` keeps only the properties that draw an SVG (`fill`, `stroke`, `opacity`, `font-*`…); a value with an escape or a comment of CSS, or with an external `url()`, is removed.

### PHP

```php
use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;

public function __construct(private readonly GraphicItemRenderer $graphicItemRenderer) {}

$html = $this->graphicItemRenderer->render('simple-icons/facebook', ['size' => 'sm']);
```

`austral.graphic_items.renderer` is its public alias. The pictos themselves are given by `austral.graphic_items.management` (`GraphicItemManagement`): `getPicto('austral-picto/cog')`, `getPictos()`, `getGroups()`.

### Form and list

```php
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;

$mapper->add(GraphicItemField::create('picto'));   // form: the field of a picto of design-bundle
$mapper->add(new GraphicItemColumn('picto'));      // list: the picto of the value
```

The field is the form type `GraphicItemType`: its widget is the field of a picto of design-bundle (`Austral:Form:Fields:Picto`: the hidden input of the keyname, the picto in its preview, the selector of the pictos), block `graphic_item_widget` of the form theme `@AustralGraphicItems/form/graphic-item-theme.html.twig`, added to `twig.form_themes` by the bundle when form-bundle is enabled; its row is a row `field-row-picker` of the form theme of design-bundle. Override the block in a form theme of the application to change it.

### Routes

| Route | Path | |
|-------|------|---|
| `austral_graphic_items_icon` | `/graphic-items/icons/{keyname}.svg` | the file of a picto: `/graphic-items/icons/austral-picto/cog.svg` |
| `austral_graphic_items_icons` | `/graphic-items/icons.svg` | the sprite of the pictos of files (not the custom pictos), a `<g id="<keyname>">` by picto |
| `austral_graphic_items_library` | `/graphic-items/libraries/{library}.json` | a library for the selector of the field of a picto (`simple-icons`, a library of `extend_libraries_picto`, `custom`), role `ROLE_ADMIN_ACCESS` |

```twig
<img src="{{ path('austral_graphic_items_icon', {keyname: 'austral-picto/cog'}) }}" alt="">
```

The responses of `austral_graphic_items_icon` and `austral_graphic_items_icons` are kept by the browser and revalidated at each use (`no-cache`, `ETag`, 304 when nothing changed): a file replaced in the admin is seen at once. They have `Access-Control-Allow-Origin: *`. The JSON of a library (`austral_graphic_items_library`, `GET` only) is private (`no-cache`), revalidated by its `ETag` (304), and needs the role `ROLE_ADMIN_ACCESS`; an unknown library gives a 404. The file of a picto is served with `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox` and `X-Content-Type-Options: nosniff`; an unknown picto gives a 404.

### Pictos in the field of design-bundle

The bundle feeds the field of a picto of design-bundle (`Austral:Form:Fields:Picto`) and `Austral:Picto`, nothing to configure:

- **Selector.** The extension adds to `austral_design.picto.sources` the URL of the JSON of each library other than `austral-picto` (design-bundle has it): `/graphic-items/libraries/simple-icons.json`, `/graphic-items/libraries/<library>.json` for each library of `extend_libraries_picto`, `/graphic-items/libraries/custom.json`. The format is the one of `assets/svg/svg.json` of design-bundle: `{keyname, category, categoryEntitled, entitled, source | url}`; `source` is the SVG of the picto (the SVG of a custom picto is cleaned), `url` the route `austral_graphic_items_icon` of a custom picto that is not an SVG; the category of a custom picto is its category in the admin. The answers are private, revalidated by their `ETag` (304), a library of files is kept in `cache.system`. They need the role `ROLE_ADMIN_ACCESS`: the routes must be covered by a firewall that shares the session of the admin (see [Installation](#installation)); without it the access is refused. The URLs are those of the routes imported without prefix.
- **Preview and `Austral:Picto`.** `Picto\GraphicItemsPictoProvider` (tag `austral.design.picto_provider`) gives to `Austral:Picto` the pictos that are not its files: the SVG of `simple-icons/<slug>` (with the color of the brand), of the libraries and of the custom pictos (cleaned), an `<img>` for a custom picto that is not an SVG.

## Administration

With [austral/admin-bundle](https://github.com/austral-project/admin-bundle), the modules are added to the back office (`src/Bridge/Admin/`), nothing to configure:

| Module | Route | Role |
|--------|-------|------|
| **Configuration** (container) | `config` | `ROLE_CONFIG` |
| Graphic Items Category (sortable) | `config/graphic-item-category` | `ROLE_CONFIG_GRAPHIC_ITEM_CATEGORY`, `_EDIT`… |
| Graphic Items (custom pictos) | `config/graphic-item` | `ROLE_CONFIG_GRAPHIC_ITEM`, `_EDIT`… |

`php bin/console austral:admin:roles` creates these roles. The key of a custom picto or of a category is in the collapsed fieldset "Developer configuration" (`devConfig`), shown to a root user (`ROLE_ROOT`) only, as in domain-bundle; without key, it gets its name as key when it is saved. The key of a custom picto is unique: `-2`, `-3`… is added to the key made from the name and to the key of a copy, a key typed that another picto has is refused (two pictos that already had the same key keep it until one is changed). A category deleted keeps its pictos, without category. The modules are changed or disabled in the configuration of admin-bundle:

```yaml
austral_admin:
  modules:
    config:
      children:
        item_category: { enabled: false }
```

## Documentation

The full documentation is available at https://austral.dev.

## Versions

| Bundle | Symfony | PHP | Branch |
|--------|---------|-----|---------|
| 4.x    | 7.4     | ≥ 8.4 | `4.x` |
| 3.1    | 5.4 / 6.4 | ≥ 8.0 | `3.1` (maintenance) |

See the [CHANGELOG](CHANGELOG.md) and, to upgrade from 3.1, [UPGRADE-4.0](UPGRADE-4.0.md).

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).

Austral V4 is designed and maintained by Matthieu Beurel. Parts of the code, tests and documentation were written with the assistance of Claude (Anthropic); every change is reviewed by the maintainer.
