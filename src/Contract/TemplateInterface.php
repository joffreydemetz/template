<?php

namespace JDZ\Template\Contract;

use JDZ\Template\TemplateData;

/**
 * A page template: a name and the data handed to the view.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface TemplateInterface
{
    /**
     * Prepares the template data for rendering.
     *
     * @return static
     */
    public function load(): static;

    /**
     * Returns the template name.
     */
    public function getName(): string;

    /**
     * Returns the template data.
     */
    public function getData(): TemplateData;
}
