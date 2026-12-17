# ACF Testimonial Block

An accessible, lightweight testimonial **slider and grid** block for WordPress, built with ACF PRO and `block.json`.

No jQuery. No slider library. About 4 KB of JavaScript and CSS combined (gzipped), plus optional **Review schema (JSON-LD)** so testimonials are readable by search engines.

![Desktop preview of the slider and grid layouts](screenshots/desktop.png)

**Live demo:** `demo/index.html` is the real block output as a static page with sample content. Open it in any browser, or view it online with GitHub Pages.

---

## Why I built this

Most testimonial sliders on small business sites load jQuery plus a full carousel library just to rotate three quotes. They are often hard to use with a keyboard, they autoplay for people who get motion sick, and they give search engines nothing structured to read.

This block solves that with a small, standards-based component that fits the way I build client sites: ACF fields for the content team, clean markup for developers, and good defaults for accessibility, speed and SEO.

## Features

- **Two layouts:** a one-at-a-time slider, or a responsive 2 or 3 column grid
- **Name, business/role, 1–5 star rating and photo** for each testimonial, with automatic initials when there is no photo
- **Vanilla JavaScript:** no jQuery and no dependencies. The script only loads on pages that use the block (`viewScript`)
- **Works without JavaScript:** the slider is built on CSS scroll-snap, so it falls back to a swipeable list
- **Accessible by design** (follows the [WAI-ARIA carousel pattern](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/)):
  - Labelled carousel region and slides ("2 of 5")
  - Previous, next and dot buttons with screen reader labels, 44px targets
  - Arrow key navigation
  - Autoplay pauses on hover, on keyboard focus, and with a visible pause button
  - Autoplay never runs when the visitor has *reduce motion* turned on
  - Slide changes are announced only when the visitor triggers them
  - Star ratings read as "Rated 5 out of 5" instead of five icons
- **Review schema:** optional `Review` + `AggregateRating` JSON-LD, with a filter to customize it
- **Theme friendly CSS:** every color, radius and spacing value is a CSS custom property, and selectors use `:where()` so your theme always wins
- **Zero setup fields:** the ACF field group ships as local JSON and loads automatically
- **Editor support:** wide/full alignment, HTML anchor, custom CSS class, live preview

## Requirements

| Requirement | Version |
|---|---|
| WordPress | 6.3 or newer |
| PHP | 7.4 or newer |
| [Advanced Custom Fields PRO](https://www.advancedcustomfields.com/pro/) | 6.0 or newer (the Repeater field is a PRO feature) |

## Installation

1. Download this repository as a ZIP (green **Code** button, then **Download ZIP**).
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **ACF Testimonial Block**. Make sure ACF PRO is active too.
4. Edit any page, click **+**, and search for **Testimonials**.

That's it. The fields are already registered, so there is nothing to import.

> Prefer to keep it in your theme? Copy `blocks/testimonials/` into your theme, call `register_block_type()` on that folder, and copy the JSON file from `acf-json/` into your theme's `acf-json` folder.

## Field setup

The field group **Block: Testimonials** is loaded from `acf-json/group_atb_testimonials.json`. It has three tabs in the block sidebar:

**Testimonials**

| Field | Type | Notes |
|---|---|---|
| Heading | Text | Optional H2 above the testimonials |
| Testimonials | Repeater | One row per testimonial |
| ↳ Quote | Textarea | Required |
| ↳ Name | Text | Required |
| ↳ Business / role | Text | e.g. "Owner, Lopez Plumbing" |
| ↳ Star rating | Select | 1–5 stars, or no rating |
| ↳ Photo | Image | Optional. Square images look best |

**Layout**

| Field | Type | Notes |
|---|---|---|
| Layout | Button group | Slider or Grid |
| Columns | Button group | 2 or 3 (grid only) |
| Autoplay | True / False | Slider only, off by default |
| Seconds per slide | Number | 3–20 seconds, default 7 |

**SEO**

| Field | Type | Notes |
|---|---|---|
| Output Review schema | True / False | Off by default |
| Business name | Text | Falls back to the site title |
| Schema type | Select | LocalBusiness, Organization, Service or Product |

## Customization

### Colors and spacing

Override any of these custom properties in your theme's CSS:

```css
.atb {
	--atb-accent: #0f766e;      /* buttons, active dot, focus ring */
	--atb-star: #f59e0b;        /* filled stars */
	--atb-star-empty: #d1d5db;  /* empty stars */
	--atb-text: #1f2937;
	--atb-muted: #6b7280;
	--atb-card-bg: #ffffff;
	--atb-card-border: #e5e7eb;
	--atb-radius: 14px;
	--atb-gap: 1.5rem;
	--atb-pad: 2rem;
	--atb-shadow: none;
}
```

You can also scope a style to a single block with the **Additional CSS class** field in the editor.

### Schema

Change the JSON-LD before it prints with the `atb_testimonial_schema` filter:

```php
add_filter( 'atb_testimonial_schema', function ( $schema ) {
	$schema['telephone'] = '+1-555-123-4567';
	$schema['address']   = array(
		'@type'           => 'PostalAddress',
		'addressLocality' => 'Miami',
		'addressRegion'   => 'FL',
	);
	return $schema;
} );
```

> **A note on review stars in Google:** the schema is valid structured data, but Google does not show star rich results for *self-serving* reviews (a business marking up reviews about itself on its own site with `LocalBusiness` or `Organization`). The markup still helps search engines understand the page. Only mark up real reviews from real customers.

## File structure

```
acf-testimonial-block/
├── acf-testimonial-block.php      Plugin bootstrap, helpers, schema builder
├── acf-json/
│   └── group_atb_testimonials.json  ACF field group (loads automatically)
├── blocks/testimonials/
│   ├── block.json                 Block registration (ACF + WordPress)
│   ├── render.php                 Server-rendered markup
│   ├── style.css                  Front end and editor styles
│   ├── view.js                    Slider behaviour (front end only)
│   └── view.asset.php             Script version and dependencies
├── demo/index.html                Static demo of the rendered output
└── screenshots/
```

## Accessibility checklist

- [x] Keyboard: every control is a native `<button>`; arrow keys move between slides
- [x] Screen readers: carousel and slide roles, slide position, labelled controls, hidden decorative icons
- [x] Motion: autoplay is opt-in, pausable, and disabled for `prefers-reduced-motion`
- [x] Focus: visible `:focus-visible` ring using the accent color
- [x] Target size: 44px arrow buttons and 24px dot hit areas (WCAG 2.2)
- [x] Off-screen slides use `inert`, so focus never lands on hidden content

## Roadmap

- [ ] Pull reviews from a custom post type instead of a repeater
- [ ] Optional "Read more" for long quotes
- [ ] Video testimonial support

## License

[MIT](LICENSE) © Jorge Jacome

Built by Jorge Jacome, web designer and developer at [369 Web Experts](https://www.369webexperts.com/).
