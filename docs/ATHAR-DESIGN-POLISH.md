# Atlas design and motion polish

Based on c1663c0a25579c1339f549281dea6464d27b9601, the concurrent Claude homepage + price update. The existing full Atlas map, published database catalog and sale/checkout functionality are retained. Local GSAP 3.15.1 adds branch selection transitions (native fallback, reduced motion), Lucide package SVGs are used for functional entry icons, scoped motion CSS and keyboard focus, canonical tool URLs and accurate account labels, and the weekly example now links to the break-even calculator. No new charges, CDN calls, subscriptions or tracking.

## Repository selection
- **Used:** GSAP (standard no-charge license; see header and upstream terms), Lucide (retained license), existing Blade, Tailwind, Google Fonts/IBM Plex Sans Arabic.
- **Existing validation:** Playwright in the project. Must run full Laravel + browser tests, visual comparisons and Lighthouse before deployment.
- **Reviewed as design references:** Penpot, Anthropic frontend-design, shadcn, Animate UI, Magic UI, affectUI, React Bits. No executable skill or MCP installed. CSS Bézier rather than a duplicate dependency.
- **Deferred:** Motion (alternative to GSAP), NumberFlow (needs real Arabic Safari verification, static numbers retained), dnd-kit (only needed for reorderable surfaces), Lenis (native scrolling is sufficient), Three.js (no useful 3D function for this map), liquid-glass-react (conflicts with style and React dependency), Astro (unneeded migration), Supabase/Cloudflare Workers (do not replace working Laravel hosting/database), Umami (only if approved analytics setup and privacy controls are available).
- All 24 are options, not mandatory runtime dependencies.

## Verification
Node syntax and Happy DOM fixture passed for latest map: five branches, 21 goals, selected branch animation dispatch, reduced-motion branch, paid item excluded, completion persisted, navigation back. Actual GSAP motion, PHP, browser rendering and Lighthouse scores not verified by this executor; do not release until tested against the real site.
