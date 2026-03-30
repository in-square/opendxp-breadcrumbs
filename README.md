# InSquare OpenDXP Breadcrumbs

Breadcrumbs builder for OpenDXP documents with multisite and multilanguage support.

## Requirements

- PHP 8.3+
- OpenDXP 1.x / Symfony 7.4
- huluti/breadcrumbs-bundle

## Installation

```bash
composer require in-square/opendxp-breadcrumbs
```

## Usage

Inject the service and generate breadcrumbs from the current document:

```php
use InSquare\OpendxpComponents\Breadcrumbs\Breadcrumbs;
use OpenDxp\Model\Document;

public function defaultAction(Document $document, Breadcrumbs $breadcrumbs): Response
{
    $breadcrumbs->generateDocumentBreadcrumbs($document);

    return $this->render('default/default.html.twig');
}
```

Add extra items (for example, object details):

```php
$breadcrumbs
    ->generateDocumentBreadcrumbs($document)
    ->addItem($object->getName(), $objectUrl);
```

## Behavior

- Skips `Link` and `Folder` documents, and documents with `navigation_exclude`.
- Resolves label from `navigation_name` property, then `title`, then `key`.
- Determines the language root by walking up the parents and stopping at the last
  document with the same explicit `language` property as the current page.
- Uses the current request host to build absolute URLs.

## Rendering

The component uses huluti/breadcrumbs-bundle, so you can render in Twig:

```twig
{{ wo_render_breadcrumbs() }}
```

Configure the view template in `config/packages/huluti_breadcrumbs.yaml` as needed.
