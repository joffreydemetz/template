<?php

declare(strict_types=1);

namespace JDZ\Template\Contract;

/**
 * A pass run over a rendered body, returning the transformed body.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface RendererExtensionInterface
{
    /**
     * Transforms a rendered body.
     *
     * @param string $body The rendered output
     * @return string The transformed output
     */
    public function render(string $body): string;
}
