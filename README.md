# Namespace Branding Plugin for DokuWiki

This plugin gives a namespace its own **title, tagline, logo and icons**, so parts of one wiki can look like separate websites. The settings are on a wiki page in the namespace. Everything is done on the server, without JavaScript.

![The same page without settings and with its own title, tagline, logo and icon](.github/screenshots/comparison.png)

## Why not a wiki farm?

A [farm](https://www.dokuwiki.org/farms) runs several independent wikis on one DokuWiki installation. With this plugin, the websites only look separate, but they are still one wiki:

- **One search** finds pages in all websites at once.
- **Content can be shared** between them, for example with the [Include plugin](https://www.dokuwiki.org/plugin:include).
- **Links, backlinks and media files** work across all of them.
- **Users, permissions, plugins and settings** are managed only once.

Choose a farm if the websites need to be fully independent, for example with different users, templates or configurations.

## Installation

Search and install the plugin using the [Extension Manager](https://www.dokuwiki.org/plugin:extension). The plugin is made for the default `dokuwiki` template and needs PHP 8.1 or newer.

If you install this plugin manually, make sure it is installed in `lib/plugins/nsbranding/` – if the folder is called differently, it will not work!

Please refer to https://www.dokuwiki.org/extensions for additional info on how to install extensions in DokuWiki.

## Usage

Upload the logo in the Media Manager and create a page named `nsconfig` in the namespace, for example `project:nsconfig`. The editor is prefilled with all options; fill in only the ones you need. The page itself already shows the result when you save it.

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
| `logo` | Image next to the title |
| `favicon` | Icon in the browser tab |
| `apple_icon` | Icon for the home screen of a phone; if missing, a PNG or JPG logo is used |
| `search` | `0` hides the search box from users who are not logged in |
| `sitename_in_title` | `0` removes the wiki title in square brackets from the browser tab |

You can leave out any option or leave it empty. Images are files in the Media Manager, always written with the full namespace, such as `project:logo.png`.

The settings apply to the namespace and everything below it. An option missing in a namespace is inherited from the nearest `nsconfig` page in its parent namespaces that has it. The value `default` restores the setting of the wiki instead of inheriting.

The logo links to the nearest start page instead of the start page of the wiki.

## Documentation

The full documentation, including the limitations, is at
https://www.dokuwiki.org/plugin:nsbranding

## Development

The code was written by Claude (Anthropic's AI assistant) to the specification of Kamil Nešetřil. It is tested with DokuWiki “Mort”, “Librarian” and “Kaos” and with PHP up to 8.6.

Please report bugs in [Issues](https://github.com/nesetril/dokuwiki-plugin-nsbranding/issues). Changes are listed in [Commits](https://github.com/nesetril/dokuwiki-plugin-nsbranding/commits/main).

## License

GPL 2, the same as DokuWiki; see [LICENSE](LICENSE).
