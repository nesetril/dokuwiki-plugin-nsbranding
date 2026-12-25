<?php

namespace dokuwiki\plugin\nsbranding\test;

use dokuwiki\plugin\nsbranding\Settings;
use dokuwiki\Sitemap\Mapper;
use DokuWikiTest;
use TestRequest;

/**
 * Tests of the page header for the nsbranding plugin
 *
 * @group plugin_nsbranding
 * @group plugins
 */
class BrandingTest extends DokuWikiTest
{
    protected $pluginsEnabled = ['nsbranding'];

    /** @inheritDoc */
    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        $conf['title'] = 'Wiki';
        $conf['tagline'] = 'Default tagline';

        // remove pages of the previous test
        saveWikiText('nsconfig', '', 'test');
        saveWikiText('project:sub:nsconfig', '', 'test');

        saveWikiText('start', 'Home', 'test');
        saveWikiText('plain:page', 'No settings here', 'test');
        saveWikiText('project:start', 'Project', 'test');
        saveWikiText('project:sub:page', 'Deeper page without a start page', 'test');
        saveWikiText('project:nsconfig', <<<'TXT'
            Notes are ignored.
            <code ini>
            title             = My <b>Project</b>
            tagline           = About it
            logo              = wiki:dokuwiki-128.png
            search            = 0
            sitename_in_title = 0
            </code>
            TXT, 'test');
    }

    /**
     * Request a page and return its HTML
     */
    protected function html(string $id, string $user = ''): string
    {
        $request = new TestRequest();
        if ($user !== '') $request->setServer('REMOTE_USER', $user);
        return $request->get(['id' => $id])->getContent();
    }

    /**
     * The settings of a namespace apply to its subnamespaces, and the logo links to the nearest start page
     */
    public function testBranding(): void
    {
        $html = $this->html('project:sub:page');

        $this->assertStringContainsString('<span>My &lt;b&gt;Project&lt;/b&gt;</span>', $html);
        $this->assertStringContainsString('<p class="claim">About it</p>', $html);
        $this->assertMatchesRegularExpression('/<h1 class="logo"><a href="[^"]*id=project:start"/', $html);
        $this->assertMatchesRegularExpression('/<h1 class="logo">.*?<img src="[^"]*dokuwiki-128\.png"/s', $html);
        $this->assertMatchesRegularExpression('/<link rel="apple-touch-icon" href="[^"]*dokuwiki-128\.png"/', $html);
        $this->assertStringContainsString('<title>project:sub:page</title>', $html);
        $this->assertStringNotContainsString('id="dw__search"', $html);
        $this->assertStringContainsString('</html>', $html);
    }

    /**
     * The search box is hidden only from users who are not logged in
     */
    public function testSearchBox(): void
    {
        $this->assertStringNotContainsString('id="dw__search"', $this->html('project:start'));
        $this->assertStringContainsString('id="dw__search"', $this->html('project:start', 'user'));
    }

    /**
     * Without a settings page, the header stays as configured in the wiki
     */
    public function testDefault(): void
    {
        $html = $this->html('plain:page');

        $this->assertStringContainsString('<span>Wiki</span>', $html);
        $this->assertStringContainsString('<p class="claim">Default tagline</p>', $html);
        $this->assertStringContainsString('<title>plain:page [Wiki]</title>', $html);
        $this->assertStringContainsString('id="dw__search"', $html);
        $this->assertMatchesRegularExpression('/<h1 class="logo"><a href="[^"]*id=start"/', $html);
    }

    /**
     * Options missing in a namespace are inherited from its parent namespaces
     */
    public function testInheritance(): void
    {
        saveWikiText('nsconfig', "title = Root\ntagline = Root tagline\nfavicon = wiki:dokuwiki-128.png", 'test');
        saveWikiText('project:sub:nsconfig', "tagline = Sub tagline\nsearch = 1", 'test');

        $html = $this->html('plain:page');
        $this->assertStringContainsString('<span>Root</span>', $html);
        $this->assertStringContainsString('<p class="claim">Root tagline</p>', $html);

        $html = $this->html('project:sub:page');
        $this->assertStringContainsString('<p class="claim">Sub tagline</p>', $html);
        $this->assertStringContainsString('id="dw__search"', $html);
        $this->assertStringContainsString('<span>My &lt;b&gt;Project&lt;/b&gt;</span>', $html);
        $this->assertStringContainsString('<title>project:sub:page</title>', $html);
        $this->assertMatchesRegularExpression('/<link rel="shortcut icon" href="[^"]*dokuwiki-128\.png"/', $html);
    }

    /**
     * The value "default" restores the configuration of the wiki
     */
    public function testDefaultValue(): void
    {
        $options = ['title', 'tagline', 'logo', 'search', 'sitename_in_title'];
        saveWikiText('project:sub:nsconfig', implode(" = default\n", $options) . ' = Default', 'test');
        $html = $this->html('project:sub:page');

        $this->assertStringContainsString('<span>Wiki</span>', $html);
        $this->assertStringContainsString('<p class="claim">Default tagline</p>', $html);
        $this->assertStringContainsString('<title>project:sub:page [Wiki]</title>', $html);
        $this->assertStringContainsString('id="dw__search"', $html);
        $this->assertStringNotContainsString('dokuwiki-128.png', $html);
    }

    /**
     * A touch icon is not inherited when the namespace has its own logo
     */
    public function testTouchIcon(): void
    {
        saveWikiText('nsconfig', 'apple_icon = wiki:dokuwiki-128.png', 'test');
        $regex = '/<link rel="apple-touch-icon" href="[^"]*dokuwiki-128\.png"/';
        $this->assertMatchesRegularExpression($regex, $this->html('plain:page'));

        saveWikiText('project:nsconfig', 'logo = default', 'test');
        $this->assertDoesNotMatchRegularExpression($regex, $this->html('project:start'));
    }

    /**
     * A missing image is ignored
     */
    public function testMissingMedia(): void
    {
        saveWikiText('project:nsconfig', 'logo = wiki:missing.png', 'test');
        $html = $this->html('project:start');

        $this->assertStringNotContainsString('missing.png', $html);
        $this->assertMatchesRegularExpression('/<h1 class="logo">.*?<img src="[^"]*logo\.(png|svg)"/s', $html);
    }

    /**
     * Editors see a message about a missing image on the settings page, but visitors do not
     */
    public function testMessage(): void
    {
        global $conf, $AUTH_ACL;

        $conf['useacl'] = 1;
        $AUTH_ACL = ['* @ALL 1', '* editor 2'];
        saveWikiText('project:nsconfig', 'logo = wiki:missing.png', 'test');

        $message = 'nsbranding: file';
        $this->assertStringNotContainsString($message, $this->html('project:nsconfig'));
        $this->assertStringContainsString($message, $this->html('project:nsconfig', 'editor'));
        $this->assertStringNotContainsString($message, $this->html('project:start', 'editor'));
    }

    /**
     * Quotes are removed only around the whole value
     */
    public function testQuotes(): void
    {
        saveWikiText('project:nsconfig', "title = \"My Project\"\ntagline = \"One\" and \"two\"", 'test');
        $html = $this->html('project:start');

        $this->assertStringContainsString('<span>My Project</span>', $html);
        $this->assertStringContainsString('<p class="claim">&quot;One&quot; and &quot;two&quot;</p>', $html);
    }

    /**
     * An image that the visitor is not allowed to read is treated like a missing one
     */
    public function testProtectedMedia(): void
    {
        global $conf, $AUTH_ACL;

        $conf['useacl'] = 1;
        $AUTH_ACL = ['* @ALL 1', 'secret:* @ALL 0'];
        io_saveFile(mediaFN('secret:logo.png'), io_readFile(mediaFN('wiki:dokuwiki-128.png'), false));
        saveWikiText('project:nsconfig', 'logo = secret:logo.png', 'test');

        $this->assertTrue(media_exists('secret:logo.png'));
        $this->assertStringNotContainsString('secret', $this->html('project:start'));
    }

    /**
     * Settings are escaped, and a very long line does not break them
     */
    public function testMaliciousSettings(): void
    {
        $title = '</title><script>alert(1)</script>';
        $long = 'tagline = a' . str_repeat(' ', 200000) . 'b';
        saveWikiText('project:nsconfig', "$long\ntitle = $title\nlogo = https://evil.test/x.png\" onload=\"x", 'test');
        $html = $this->html('project:start');

        $this->assertStringNotContainsString($title, $html);
        $this->assertStringContainsString(hsc($title), $html);
        $this->assertStringNotContainsString('evil.test', $html);
    }

    /**
     * New settings pages are prefilled with all options, which have no effect until they are filled in
     */
    public function testPrefill(): void
    {
        $text = pageTemplate('project:sub:nsconfig');
        preg_match_all('/^(\w+) *=$/m', $text, $names);
        $known = (new \ReflectionClassConstant(Settings::class, 'OPTIONS'))->getValue();
        $this->assertEqualsCanonicalizing($known, $names[1]);
        $this->assertStringNotContainsString('NOTRANS', $text);
        $this->assertStringNotContainsString('sitename_in_title', pageTemplate('project:sub:other'));

        $html = $this->html('project:sub:page');
        saveWikiText('project:sub:nsconfig', $text, 'test');
        $header = fn($html) => strstr(strstr($html, '<h1 class="logo">'), '</header>', true);
        $this->assertSame($header($html), $header($this->html('project:sub:page')));
    }

    /**
     * The settings pages are hidden from users who cannot edit them
     */
    public function testHidden(): void
    {
        global $conf, $AUTH_ACL, $INPUT;

        $conf['useacl'] = 1;
        $AUTH_ACL = ['* @ALL 1', '* editor 2'];

        $INPUT->server->remove('REMOTE_USER');
        $this->assertTrue(isHiddenPage('project:nsconfig'));
        $this->assertTrue(isHiddenPage('nsconfig'));
        $this->assertFalse(isHiddenPage('project:start'));

        $INPUT->server->set('REMOTE_USER', 'editor');
        $this->assertFalse(isHiddenPage('project:nsconfig'));
        $INPUT->server->remove('REMOTE_USER');
    }

    /**
     * The sitemap for search engines never contains the settings pages, whoever triggers its generation
     */
    public function testSitemap(): void
    {
        global $conf;

        $conf['sitemap'] = 1;
        foreach (['project:start', 'project:nsconfig'] as $id) idx_addPage($id);
        $this->assertFalse(isHiddenPage('project:nsconfig'));

        foreach ([[0, 0], [1, 0], [1, 1], [2, 1]] as [$conf['userewrite'], $conf['useslash']]) {
            @unlink(Mapper::getFilePath());
            clearstatcache();
            $this->assertTrue(Mapper::generate());
            $sitemap = io_readFile(Mapper::getFilePath(), false);
            $this->assertStringContainsString('start</loc>', $sitemap);
            $this->assertStringNotContainsString('nsconfig', $sitemap);
        }
    }
}
