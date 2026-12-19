# BlooTrue Reviews for Craft CMS

Show your real reviews from Google, Facebook, Trustpilot, Yelp, Tripadvisor and
30+ more platforms on your Craft site, in one widget that stays up to date.

- A **BlooTrue Widget** field: editors pick a widget from a list, or paste a
  widget ID or embed code.
- A `blootrue()` Twig function for templates.
- Reviews widgets, Work Showcase, photo quote forms and video reviews.
- Free plan: 1 widget showing your latest 10 reviews. Paid plans start at $7 a
  month, billed yearly.

## Requirements

Craft CMS 5 and PHP 8.2 or later.

## Install

```sh
composer require bloolab/craft-blootrue
php craft plugin/install blootrue
```

## Set up

1. **Settings > Plugins > BlooTrue Reviews > Connect BlooTrue**. Sign in to
   BlooTrue, or make a free account, and approve.
2. Add a **BlooTrue Widget** field to an entry type and pick a widget in an entry.
3. Print it in your template:

```twig
{{ entry.myField ? entry.myField.render() }}
```

Or without a field, with a widget ID or a pasted embed code:

```twig
{{ blootrue('YOUR_WIDGET_ID') }}
```

Your layout needs Craft's usual `{{ head() }}`, `{{ beginBody() }}` and
`{{ endBody() }}`. The script loads once per page, however many widgets you use.

## What it sends and stores

Connecting gives your site a token that can only list your widgets and name your
account. It is kept in the plugin's own database table, never in project config.
Visitors' browsers load the widget from `api.blootrue.com`. Disconnecting or
uninstalling ends the connection.

[Privacy policy](https://www.blootrue.com/legal/privacy) ·
Questions: info@blootrue.com

## License

MIT. See `LICENSE.md`.
