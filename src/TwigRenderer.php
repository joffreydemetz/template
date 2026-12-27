<?php

namespace JDZ\Template;

/**
 * Twig renderer
 *
 * Renders one layout file with Twig. Set the public properties (layoutPath,
 * viewLayouts, timezone) before loadTwig(), then add extensions, fill data and call
 * render().
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TwigRenderer
{
    /** Twig debug mode */
    protected bool $debug;
    /** Twig cache directory, null for no cache; read by loadTwig() */
    public ?string $cacheDir;
    /** Root folder of the Twig loader, layouts in its `views/` subfolder; set before loadTwig() */
    public string $layoutPath;
    /** Not read by this class */
    public string $layoutFolder;
    /** Timezone of the Twig date filter, the PHP default one at construction; read by loadTwig() */
    public string $timezone;
    /** Resolved layout template name (`views/<layout>.tmpl`), set by loadTwig() */
    public string $layout;
    /** @var array<string, mixed> Variables passed to the layout by render() */
    public array $data = [];
    /** @var list<string> Candidate layout names, first existing file wins; set before loadTwig() */
    public array $viewLayouts = [];

    /** Not read by this class */
    protected string $template;
    /** Twig environment, created by loadTwig() */
    protected \Twig\Environment $twig;

    /**
     * @param bool $debug Twig debug mode
     * @param string|null $cacheDir Twig cache directory, null for no cache
     */
    public function __construct(bool $debug = false, ?string $cacheDir = null)
    {
        $this->debug = $debug;
        $this->cacheDir = $cacheDir;
        $this->timezone = \date_default_timezone_get();
    }

    /**
     * Resolves the layout and creates the Twig environment.
     *
     * The layout is the first name of viewLayouts whose file
     * `<layoutPath>/views/<name>.tmpl` exists; names holding a NUL byte are skipped.
     * The environment loads templates from layoutPath, with the debug mode and the cache
     * directory; the date filter uses `d/m/Y H:i`, `%d days` for intervals, and the
     * timezone property; the Twig debug extension is always added. The public
     * properties are read here: set them before the call.
     *
     * @return static
     * @throws \RuntimeException When no layout file exists
     */
    public function loadTwig()
    {
        $this->layout = $this->getViewFile($this->viewLayouts);

        $this->twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader($this->layoutPath), [
            'debug' => $this->debug,
            'cache' => $this->cacheDir ?? false,
        ]);

        $core = $this->twig->getExtension("\\Twig\\Extension\\CoreExtension");
        $core->setDateFormat('d/m/Y H:i', '%d days');
        $core->setTimezone($this->timezone);

        $this->twig->addExtension(new \Twig\Extension\DebugExtension());

        return $this;
    }

    /**
     * Adds an extension to the Twig environment; call it after loadTwig() and before
     * render().
     *
     * @param \Twig\Extension\ExtensionInterface $extension
     * @return static
     */
    public function addTwigExtension(object $extension)
    {
        $this->twig->addExtension($extension);
        return $this;
    }

    /**
     * Renders the resolved layout with the data property.
     *
     * @throws \Twig\Error\Error When the layout cannot be loaded, compiled or rendered
     */
    public function render(): string
    {
        return $this->twig->render($this->layout, $this->data);
    }

    /**
     * Returns the first existing layout of the list (see getLayoutFile()).
     *
     * @param list<string> $layouts Layout names, in order of preference
     * @return string Template name relative to layoutPath
     * @throws \RuntimeException When no layout file exists
     */
    protected function getViewFile(array $layouts): string
    {
        if (!($filepath = $this->getLayoutFile($layouts))) {
            throw new \RuntimeException('Template Error : error loading layout file for ' . implode(', ', $layouts));
        }

        return $filepath;
    }

    /**
     * Finds the first layout whose file `<layoutPath>/views/<layout>.<extension>` exists;
     * names holding a NUL byte are skipped.
     *
     * @param list<string> $layouts Layout names, in order of preference
     * @param string $extension File extension, without the dot
     * @return string|false Template name relative to layoutPath (`views/<layout>.<extension>`), false when none exists
     */
    protected function getLayoutFile(array $layouts, string $extension = 'tmpl'): string|false
    {
        foreach ($layouts as $layout) {
            // a NUL byte is no file name (PHP 8.6 file_exists() throws a ValueError on it)
            if (str_contains((string) $layout, "\0")) {
                continue;
            }

            $filepath = $this->layoutPath . '/views/' . $layout . '.' . $extension;

            if (@file_exists($filepath)) {
                return 'views/' . $layout . '.' . $extension;
            }
        }

        return false;
    }
}
