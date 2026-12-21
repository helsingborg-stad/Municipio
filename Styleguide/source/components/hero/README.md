# Hero

Hero provides default image/video, two-column and call-to-action layouts. The default and two-column templates share `Hero.partials.text` in the component library.

## Design settings

The Hero design panel exposes controls for colors, typography, alignment, layout and spacing, content appearance, media controls, and motion. **Background Color** controls the hero background; **Content Container Color** controls the boxed content.

Five layout multipliers are available in the design panel. Each defaults to **1**, preserving the initial appearance of each view:

| Setting | Effect |
| --- | --- |
| Height Multiplier | Scales the preferred viewport height (small 40vh, normal 50vh, large 70vh) and CTA media proportions. Base-unit minimums of 40/50/60 remain fixed, and content can grow the section beyond its preferred height. |
| Content Width Multiplier | Scales the initial content width of each view. Content remains constrained by its surrounding layout. |
| Container Padding Multiplier | Scales built-in container padding, including inherited inset scaling. Default-view content padding is enabled by Content Background. |
| Content Element Whitespace Multiplier | Scales spacing between content elements, including text and action buttons. |
| Vertical Whitespace Multiplier | Scales outer content margins, two-column outer padding and CTA vertical whitespace. |

Size-specific dimensions and aspect ratios are implementation defaults, not separate design controls. Shared base and spacing tokens remain dependencies without local controls. Layout multipliers use new variable names where the old settings represented absolute base-unit counts, so earlier overrides cannot accidentally produce extreme scaling.

## Colors and content containers
- Background Color selects the Hero background and the text contrast for unboxed heroes without media.
- Surface independently selects the boxed content surface and contrast, for enabled content containers.
- The overlay always uses the global alpha color.
- Content Background (`--c-hero--content-background-enabled`, 0/1) controls the content surface, contrast, inner padding and overlay visibility. The legacy `has-content-background-color` class supplies an on default; an explicit setting overrides it.
- Rounded corners and shadows can be switched independently, and both are gated by the content background.

Hero has no `background`, `contentBackgroundColor` or `textColor` color arguments and emits no inline color styles. The `contentBackground` argument is a boolean only. The background, content and media control colors use palette swatches; the shadow color can be overridden separately in CSS.

## Inheritance, typography and alignment

Content padding uses the shared inset `consume` and `responsive-resolve` mixins. Hero captures `--inherit-inset-multiplier` at its boundary and carries it to its content. Default-view padding scales at 350px and 500px container widths, with the larger inherited value taking precedence. CTA retains its built-in responsive padding and also consumes inherited inset scaling.

Font sizes use shared typography defaults with local title, byline and body multipliers. Alignment applies above 744px; existing arguments supply defaults. In the two-column view, horizontal alignment places the text column on the left or right of the image (Center retains the balanced text-first layout). Vertical alignment positions the text stack within its column. Text elements stretch across the column so text alignment visibly aligns headings and body text. The Image Animation setting can enable Ken Burns animation, with live pause/resume controls in every view. Reduced-motion preferences disable text entrances and Ken Burns animation.

## Tests

[hero.spec.ts](tests/hero.spec.ts) checks the exact panel inventory, each control's rendered effect, and the panel reset action. It also exercises Hero CSS overrides separately to cover layout, typography, motion, and legacy defaults. Assertions measure computed styles and dimensions rather than custom-property strings.

## Municipio migration
Municipio upgrade 73 moves the former Hero Customizer settings into `tokens.component.__general__.hero`: text and content alignment, content surface and contrast, container enablement, shadows, rounded corners and image animation. Existing Design overrides and scoped values win. Legacy colors are mapped to existing palette pairs, with contrast derived from the chosen pair. Upgrade 74 also normalizes colors already stored in every Hero scope and color scheme and removes retired literal fallback variables. Legacy theme mods are removed only after the replacement is successfully saved; invalid stored design data or a failed save stops the upgrade for a retry.
