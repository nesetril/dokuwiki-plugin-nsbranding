# Namespace Branding Plugin for DokuWiki

Give a namespace its own wiki title, tagline, logo and icons, set on a wiki page.

![The same page without settings and with its own title, tagline, logo and icon](.github/screenshots/comparison.png)

## Why not a wiki farm?

A [farm](https://www.dokuwiki.org/farms) runs several independent wikis on one DokuWiki installation. With this plugin, the websites only look separate, but they are still one wiki:

- **One search** finds pages in all websites at once.
- **Content can be shared** between them, for example with the [Include plugin](https://www.dokuwiki.org/plugin:include).
- **Links, backlinks and media files** work across all of them.
- **Users, permissions, plugins and settings** are managed only once.

Choose a farm if the websites should be really independent, for example with different users, templates or configurations.

## Usage

To change the header in the namespace `project`, create the page `project:nsconfig` with this content:

```
<code ini>
title             = My Project
tagline           = What it is about
logo              = wiki:my_logo.png
favicon           = wiki:my_favicon.ico
apple_icon        = wiki:my_touch_icon.png
search            = 0
sitename_in_title = 0
</code>
```

| Option | Description |
|---|---|
| `title` | Wiki title next to the logo and in the browser tab |
| `tagline` | Text below the title |
| `logo` | Logo |
| `favicon` | Icon in the browser tab |
| `apple_icon` | Icon for the home screen of a phone; if missing, a PNG or JPG logo is used |
| `search` | `0` hides the search box from users who are not logged in |
| `sitename_in_title` | `0` removes the wiki title in square brackets from the browser tab |

All options are optional. Images are files in the Media Manager, written with the full namespace.

The settings apply to the namespace and everything below it. A missing option is inherited from the higher namespaces, the value `default` restores the setting of the wiki. The logo links to the nearest start page upwards.

## Documentation

All documentation for this plugin can be found at
https://www.dokuwiki.org/plugin:nsbranding

## Installation

The plugin is made for the default `dokuwiki` template and needs PHP 8.1 or newer.

If you install this plugin manually, make sure it is installed in `lib/plugins/nsbranding/` – if the folder is called differently, it will not work!

Please refer to https://www.dokuwiki.org/extensions for additional info on how to install extensions in DokuWiki.

## Development

The code was written by Claude (Anthropic's AI assistant) to the specification of Kamil Nešetřil. It is tested with DokuWiki “Mort”, “Librarian” and “Kaos” and with PHP up to 8.6.

Please report bugs in [Issues](https://github.com/nesetril/dokuwiki-plugin-nsbranding/issues). Changes are described in [Releases](https://github.com/nesetril/dokuwiki-plugin-nsbranding/releases).

## License

GPL 2, the same as DokuWiki; see [LICENSE](LICENSE).
