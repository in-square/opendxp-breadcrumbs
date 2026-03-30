<?php

declare(strict_types=1);

namespace InSquare\OpendxpComponents\Breadcrumbs;

use Exception;
use OpenDxp\Model\Document;
use OpenDxp\Model\Document\Folder;
use OpenDxp\Model\Document\Link;
use OpenDxp\Model\Site;
use OpenDxp\Tool;
use Symfony\Component\HttpFoundation\RequestStack;
use Huluti\BreadcrumbsBundle\Model\Breadcrumbs as BreadcrumbsBuilder;

class Breadcrumbs
{
    private BreadcrumbsBuilder $breadcrumbs;
    private string $schemeAndHttpHost;
    private Document $siteRootDocument;

    public function __construct(BreadcrumbsBuilder $breadcrumbs, RequestStack $requestStack)
    {
        $this->breadcrumbs = $breadcrumbs;

        $request = $requestStack->getCurrentRequest();
        $this->schemeAndHttpHost = $request?->getSchemeAndHttpHost() ?? Tool::getHostUrl();

        if (Site::isSiteRequest()) {
            $this->siteRootDocument = Site::getCurrentSite()->getRootDocument();
        } else {
            $this->siteRootDocument = Document::getById(1);
        }
    }

    /**
     * @throws Exception
     */
    public function generateDocumentBreadcrumbs(Document $page): self
    {
        $rootDocument = $this->resolveRootDocument($page);

        $this->addDocumentBreadcrumbs($page, $rootDocument);

        return $this;
    }

    public function addItem(string $title, string $url): self
    {
        $this->breadcrumbs->addItem($title, $url, [], false);

        return $this;
    }

    public function getBreadcrumbs(): BreadcrumbsBuilder
    {
        return $this->breadcrumbs;
    }

    /**
     * @throws Exception
     */
    private function addDocumentBreadcrumbs(Document $page, Document $rootDocument): void
    {
        if ($page->getId() !== $rootDocument->getId()) {
            $parent = $page->getParent();
            if ($parent instanceof Document) {
                $this->addDocumentBreadcrumbs($parent, $rootDocument);
            }
        }

        if ($this->shouldSkipDocument($page)) {
            return;
        }

        $name = $this->resolveDocumentName($page);
        $this->addItem($name, $this->buildDocumentUrl($page));
    }

    private function resolveRootDocument(Document $page): Document
    {
        $baseLanguage = $this->resolveBaseLanguage($page);
        if ($baseLanguage === null) {
            return $this->siteRootDocument;
        }

        // Walk upwards and stop on the last document with the same explicit language.
        $languageRoot = null;
        $current = $page;
        while ($current instanceof Document) {
            $currentLanguage = $this->getOwnLanguage($current);
            if ($currentLanguage !== null) {
                if ($currentLanguage !== $baseLanguage) {
                    break;
                }
                $languageRoot = $current;
            }

            if ($current->getId() === $this->siteRootDocument->getId()) {
                break;
            }

            $current = $current->getParent();
        }

        return $languageRoot ?? $this->siteRootDocument;
    }

    private function resolveBaseLanguage(Document $page): ?string
    {
        $current = $page;
        while ($current instanceof Document) {
            $language = $this->getOwnLanguage($current);
            if ($language !== null) {
                return $language;
            }

            if ($current->getId() === $this->siteRootDocument->getId()) {
                break;
            }

            $current = $current->getParent();
        }

        return null;
    }

    private function getOwnLanguage(Document $document): ?string
    {
        if (!$document->hasProperty('language')) {
            return null;
        }

        $language = $document->getProperty('language');
        if (!is_string($language) || $language === '') {
            return null;
        }

        return $language;
    }

    /**
     * @throws Exception
     */
    private function resolveDocumentName(Document $page): string
    {
        $name = null;

        if ($page->hasProperty('navigation_name')) {
            $navigationName = $page->getProperty('navigation_name');
            if (is_string($navigationName) && $navigationName !== '') {
                $name = $navigationName;
            }
        }

        if ($name === null && method_exists($page, 'getTitle')) {
            $title = $page->getTitle();
            if (is_string($title) && $title !== '') {
                $name = $title;
            }
        }

        if ($name === null) {
            $name = $page->getKey();
        }

        if ($name === null || $name === '') {
            throw new Exception('Document name is null');
        }

        return $name;
    }

    private function shouldSkipDocument(Document $page): bool
    {
        if ($page instanceof Link || $page instanceof Folder) {
            return true;
        }

        if ($page->hasProperty('breadcrumbs_exclude') && $page->getProperty('breadcrumbs_exclude')) {
            return true;
        }

        return false;
    }

    private function buildDocumentUrl(Document $page): string
    {
        $path = $page->getFullPath();
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $this->schemeAndHttpHost . $path;
    }
}
