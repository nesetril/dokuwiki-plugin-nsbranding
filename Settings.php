<?php

namespace dokuwiki\plugin\nsbranding;

/**
 * Settings that apply to the current page, collected from the settings pages of its namespaces
 *
 * An option missing in a namespace is inherited from the higher ones.
 */
class Settings
{
    /** name of the wiki page holding the settings of a namespace */
    public const PAGE = 'nsconfig';

    /** value that restores the configuration of the wiki instead of inheriting from a higher namespace */
    protected const DEFAULT = 'default';

    /** options containing a media ID */
    protected const MEDIA = ['logo', 'favicon', 'apple_icon'];

    /** all options */
    protected const OPTIONS = ['title', 'tagline', 'search', 'sitename_in_title', ...self::MEDIA];

    /** @var string[] option => value */
    protected $options = [];

    /** @var string[][] media files that cannot be used: [value, option, settings page] */
    protected $missing = [];

    /**
     * Load the settings for the current page
     */
    public function __construct()
    {
        foreach ($this->findPages() as $page) {
            $this->options += $this->loadPage($page);
        }
    }

    /**
     * Get the value of an option, null if the configuration of the wiki should be used
     */
    public function get(string $name): ?string
    {
        $value = $this->options[$name] ?? self::DEFAULT;
        return $value === self::DEFAULT ? null : $value;
    }

    /**
     * Has the option been switched off?
     */
    public function isOff(string $name): bool
    {
        return in_array(strtolower($this->get($name) ?? ''), ['0', 'no', 'off', 'false'], true);
    }

    /**
     * Get the media files that do not exist or that the visitor may not read, their options are ignored
     *
     * @return string[][] list of [value, option, settings page]
     */
    public function getMissing(): array
    {
        return $this->missing;
    }

    /**
     * Find the readable settings pages of the current namespace and the higher ones, the nearest first
     *
     * @return string[] page IDs
     */
    protected function findPages(): array
    {
        global $ID;

        $pages = [];
        $ns = $ID;
        do {
            $ns = getNS($ns);
            $page = cleanID($ns . ':' . self::PAGE);
            if (page_exists($page) && auth_quickaclcheck($page) >= AUTH_READ) $pages[] = $page;
        } while ($ns !== false);
        return $pages;
    }

    /**
     * Load the settings from one page
     *
     * @return string[] option => value, only valid ones
     */
    protected function loadPage(string $page): array
    {
        $options = $this->parse(rawWiki($page));

        foreach (self::MEDIA as $name) {
            $value = $options[$name] ?? self::DEFAULT;
            if ($value === self::DEFAULT) continue;

            $options[$name] = cleanID($value);
            if (!$this->isReadable($options[$name])) {
                $this->missing[] = [$value, $name, $page];
                unset($options[$name]);
            }
        }

        // the touch icon belongs to the logo: without its own one use the logo, or the default icon if it is an SVG
        if (isset($options['logo'])) {
            $isUsable = preg_match('/\.(png|jpe?g)$/', $options['logo']);
            $options['apple_icon'] ??= $isUsable ? $options['logo'] : self::DEFAULT;
        }

        return $options;
    }

    /**
     * Read "option = value" lines, ignore everything else
     *
     * @return string[] option => value
     */
    protected function parse(string $text): array
    {
        $options = [];
        preg_match_all('/^[ \t]*(\w+)[ \t]*=(.*)$/mu', $text, $lines, PREG_SET_ORDER);
        foreach ($lines as [, $name, $value]) {
            $name = strtolower($name);
            $value = $this->cleanValue($value);
            if ($value !== '' && in_array($name, self::OPTIONS, true)) $options[$name] = $value;
        }
        return $options;
    }

    /**
     * Remove quotes around the whole value and accept "default" in any case
     */
    protected function cleanValue(string $value): string
    {
        $value = trim(preg_replace('/^"([^"]*)"$|^\'([^\']*)\'$/', '$1$2', trim($value)));
        return strtolower($value) === self::DEFAULT ? self::DEFAULT : $value;
    }

    /**
     * Does the media file exist and may the visitor read it?
     *
     * Without the permission check, the existence and size of protected files would be revealed.
     */
    protected function isReadable(string $media): bool
    {
        if ($media === '') return false;
        return auth_quickaclcheck(ltrim(getNS($media) . ':*', ':')) >= AUTH_READ && media_exists($media);
    }
}
