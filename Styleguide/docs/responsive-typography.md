# Responsive typography

Select a role by what the text does. Use HTML heading levels for document structure. Use the visual variants when the same heading level needs a different treatment. For example, an editorial hero can use an H1 with the Display style.

The table shows Balanced profile sizes in CSS pixel equivalents at a 16px root. Width means the content area available to the text. Sizes interpolate continuously between 320px and 960px and stop growing beyond those endpoints.

| Role | 320px | 640px | 960px | Use |
| --- | ---: | ---: | ---: | --- |
| Body / H6 | 16 | 16 | 16 | Reading text or a low-level heading, distinguished by weight |
| H5 | 18 | 18 | 18 | Small subsection |
| H4 / Subtitle | 20 | 20 | 20 | Subsection |
| H3 / Title | 21.5 | 23.8 | 26 | Group or component title |
| H2 / Headline | 25.8 | 29 | 32.2 | Major section |
| H1 / Page title | 32.3 | 36.9 | 41.6 | Main page title |
| Display / Marketing | 34.8 | 44 | 56 | Editorial hero or brand statement |
| Lead | 18 | 18 | 18 | Introductory text |
| Small / Eyebrow | 14 / 12 | 14 / 12 | 14 / 12 | Secondary text or a short label |

H2 is about 20% larger than H3 at the narrow end and 24% larger at the wide end. Both roles use the same reference widths and proportionate profile offsets. Display stays at least 8% above H1. H1 uses the gap from H3 to H2 as its reference. Compact repeats that step (1×), Balanced takes a larger step (1.5×), and Expressive nearly doubles it (1.85×). The rule holds at every width. The [role map](../source/sass/mixin/_type-roles.scss) defines the other endpoints and derives their curves from the reference widths.

## Choose the reference width

- **Component or column:** Add `o-type-container` to an ancestor whose inline size is set by the layout. Put headings inside it. Avoid adding inline-size containment to intrinsic-width boxes. A nearer eligible size container will govern container units, so check the computed width if a component adds a nested container.
- **Viewport-wide layout:** Add `o-type-viewport` to a standalone layout region designed to track the viewport. Keep it outside container-sized contexts.
- **Unscoped:** The narrow end is the default when no sizing context is established or container queries are unavailable.
- **Hero:** The title uses Display on the hero text slot. The call-to-action variant sizes the inner heading from its own grid cell. The byline and body stay at fixed reading roles.

## Apply the roles

Typography keeps the theme's unitless heading line height and heading weight. Heading and Display styles balance their lines where supported. Long words can break if needed. Body and lead use the body rhythm.

Use the Marketing variant or `u-type-display` for Display styling. Use the class when you need Display on a semantic heading. Avoid hard line breaks added solely to fit a particular screen.

The Type Scale slider adjusts H3, H2, H1, and Display independently of the reading size. The slider runs from 1.10 to 2.00 in steps of 0.05. Balanced is 1.25. Compact (1.125) and Expressive (1.333) remain reference points for the sizing curve. Above Expressive, headings continue growing with the H2-to-H1 step held at 1.85× the previous step. At the maximum, H1 ranges from about 40px to 50px. Intermediate values update the preview as you drag. At a 16px root, Compact subtracts 1, 1.22, and 6px from H3, H2, and Display. Expressive adds the same amounts. The resulting H1 ranges are 29–37px in Compact, 32–42px in Balanced, and about 35–45px in Expressive. Saved custom ratios interpolate within these bounds. Numbered `--font-size-*` tokens retain their original calculation through 1.50. Their ratio stops there so legacy sizes with high exponents remain within the previous range. Explicit typography aliases, inherited font-size hooks, and existing component size overrides still take precedence over role defaults. Multipliers apply after resolution. The reference table assumes the Standard body size and default multipliers. H1–H5 and Display grow by one third of the relative increase in Base Font Size. Moving from 16px to 18px grows body text by 12.5% and those headings by about 4.2%. Balanced H1 grows from 32.3px to about 33.6px in a narrow slot and from 41.6px to about 43.3px in a wide slot. H6 follows the body size floor. This proportional adjustment preserves the ratio between the upper heading gaps.

## Review a change

Compare title sizes in 320px, 640px and 960px text slots. Include a narrow column on a wide viewport and the same column on a phone. Check that long Swedish titles wrap and stay within their text slots. Exercise 200% text enlargement and reflow at 320 CSS px, including hero headlines. Check overflow and content loss at enlarged sizes even when the formula uses rem bounds.

See [WCAG Resize Text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text.html) and [WCAG Reflow](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html).
