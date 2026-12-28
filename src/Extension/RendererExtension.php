<?php

declare(strict_types=1);

namespace JDZ\Template\Extension;

use JDZ\Template\Contract\RendererExtensionInterface;

/**
 * Renderer extension
 *
 * Base extension: returns the body unchanged; subclasses override render().
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class RendererExtension implements RendererExtensionInterface
{
    /** Flag for the code running the extension; not read in this package */
    public bool $html = false;

    /**
     * Returns the body unchanged.
     */
    public function render(string $body): string
    {
        return $body;
    }
}
