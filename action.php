<?php

use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;
use dokuwiki\plugin\nsbranding\Settings;

/**
 * DokuWiki Plugin nsbranding (Action Component)
 *
 * The title and tagline are set in the configuration before the template runs. There are no events for the logo,
 * the icons and the other options, so those are changed in the finished HTML.
 *
 * @license GPL 2 http://www.gnu.org/licenses/gpl-2.0.html
 */
class action_plugin_nsbranding extends ActionPlugin
{
    /** @var string[] changes to make in the HTML, regular expression => replacement */
    protected $replacements = [];

    /** @var int nesting level of the output buffer, 0 if there is none */
    protected $level = 0;

    /** @inheritDoc */
    public function register(EventHandler $controller)
    {
        $controller->register_hook('ACTION_HEADERS_SEND', 'BEFORE', $this, 'start');
        $controller->register_hook('DETAIL_STARTED', 'BEFORE', $this, 'start');
        $controller->register_hook('DOKUWIKI_DONE', 'BEFORE', $this, 'finish');
        $controller->register_hook('PAGEUTILS_ID_HIDEPAGE', 'BEFORE', $this, 'hidePage');
        $controller->register_hook('SITEMAP_GENERATE', 'BEFORE', $this, 'cleanSitemap');
        $controller->register_hook('COMMON_PAGETPL_LOAD', 'BEFORE', $this, 'prefillPage');
    }

    /**
     * PAGEUTILS_ID_HIDEPAGE: hide the settings pages from search, the sitemap, recent changes etc.
     *
     * They stay visible to users who can edit them, so that nobody can change them unnoticed.
     */
    public function hidePage(Event $event)
    {
        $id = $event->data['id'];
        if (noNS($id) === Settings::PAGE && auth_quickaclcheck($id) < AUTH_EDIT) $event->data['hidden'] = true;
    }

    /**
     * SITEMAP_GENERATE: remove the settings pages from the sitemap for search engines
     *
     * It is generated during the visit of any user, so it may contain the pages visible only to editors.
     */
    public function cleanSitemap(Event $event)
    {
        $regex = '/[\/:=]' . Settings::PAGE . '$/';
        $event->data['items'] = array_filter($event->data['items'], fn($item) => !preg_match($regex, $item->url));
    }

    /**
     * COMMON_PAGETPL_LOAD: prefill new settings pages with a list of all options
     *
     * Options left empty are ignored.
     */
    public function prefillPage(Event $event)
    {
        if (noNS($event->data['id']) !== Settings::PAGE) return;

        $text = io_readFile($this->localFN('nsconfig'));
        // the translation plugin should not offer translations of the settings
        if (!plugin_isdisabled('translation') && !str_contains($text, '~~NOTRANS~~')) $text = "~~NOTRANS~~\n" . $text;
        $event->data['tpl'] = $text;
    }

    /**
     * ACTION_HEADERS_SEND, DETAIL_STARTED: apply the settings right before the template runs
     */
    public function start(Event $event)
    {
        global $conf;

        $settings = new Settings();
        $this->warnAboutMissing($settings);

        foreach (['title', 'tagline'] as $name) {
            $value = $settings->get($name);
            // the template prints them without escaping
            if ($value !== null) $conf[$name] = hsc($value);
        }

        $this->replacements = $this->getReplacements($settings);
        ob_start($this->modifyHeader(...));
        $this->level = ob_get_level();
    }

    /**
     * DOKUWIKI_DONE: close the output buffer
     *
     * There is no such event on the image detail page, where PHP closes the buffer itself.
     */
    public function finish(Event $event)
    {
        if ($this->level && ob_get_level() === $this->level) ob_end_flush();
        $this->level = 0;
    }

    /**
     * Warn about unusable media files: managers on every affected page, editors only on the settings page
     */
    protected function warnAboutMissing(Settings $settings)
    {
        global $ID;

        foreach ($settings->getMissing() as [$value, $name, $page]) {
            $isEditor = $ID === $page && auth_quickaclcheck($page) >= AUTH_EDIT;
            $message = hsc(sprintf($this->getLang('missing'), $value, $name, $page));
            msg($message, -1, '', '', $isEditor ? MSG_PUBLIC : MSG_MANAGERS_ONLY);
        }
    }

    /**
     * Prepare the changes to make in the HTML
     *
     * @return string[] regular expression => replacement; \K keeps the part matched before it
     */
    protected function getReplacements(Settings $settings): array
    {
        global $conf, $INPUT;

        // the logo links to the nearest start page, with or without any settings
        $start = page_findnearest($conf['start']);
        $replacements = ['/<h1 class="logo">\s*<a href="\K[^"]*/' => $start ? wl($start) : wl()];

        $logo = $settings->get('logo');
        if ($logo !== null) {
            // PHP cannot read the size of SVG files before version 8.5
            $size = @getimagesize(mediaFN($logo));
            $replacements['/<h1 class="logo">.*?\K<img [^>]*>/s'] =
                '<img src="' . ml($logo) . '" ' . ($size[3] ?? '') . ' alt="" />';
        }

        foreach (['favicon' => 'shortcut icon', 'apple_icon' => 'apple-touch-icon'] as $name => $rel) {
            $icon = $settings->get($name);
            if ($icon === null) continue;
            [, $mime] = mimetype($icon);
            $replacements['/<link rel="' . $rel . '"[^>]*>/'] =
                '<link rel="' . $rel . '" href="' . ml($icon) . '" type="' . $mime . '" />';
        }

        // logged-in users always keep the search box
        if ($settings->isOff('search') && $INPUT->server->str('REMOTE_USER') === '') {
            $replacements['/<form [^>]*id="dw__search".*?<\/form>/s'] = '';
        }

        if ($settings->isOff('sitename_in_title')) {
            $sitename = preg_quote('[' . strip_tags($conf['title']) . ']', '/');
            $replacements['/\s*' . $sitename . '\s*(?=<\/title>)/'] = '';
        }

        return $replacements;
    }

    /**
     * Output buffer callback: make the prepared changes in everything up to the end of the page header
     *
     * The template flushes its output in several parts. The first one contains the whole header.
     */
    protected function modifyHeader(string $html): string
    {
        $end = strpos($html, '</header>');
        if ($end === false) return $html;

        $header = substr($html, 0, $end);
        foreach ($this->replacements as $regex => $new) {
            $header = preg_replace_callback($regex, fn() => $new, $header, 1) ?? $header;
        }
        $this->replacements = [];

        return $header . substr($html, $end);
    }
}
