# Athar Atlas UI — implementation record

Base: 0835d1867fd7429a6796c854da818acd2619dd09. Target: codex/independent-platform. Separate review branch, not a production deployment.

## What changed
- Complete growth atlas: five visible branches with directly actionable named goals and resource-type marks instead of anonymous dots, preserving the existing server data, member/guest progress, paid-item exclusion, deep links, search, iframe tools, and accessibility fallback.
- Full landing page catalog backed by existing published Laravel records, all existing products and courses, template and article excerpts, newsletter, and the original first-step/advisor flow.
- Central scoped CSS; Lucide SVG icons; GSAP 3.15.1 local runtime for selected branch transitions. No external CDN calls or React migration.
- Native HTML fallback links and disclosures; JS filtering/search/expand; reduced-motion fallback.

## 24 repositories: disposition
Directly adopted: GSAP and Lucide. Existing stack: Tailwind, Google Fonts (IBM Plex Sans Arabic), Playwright. Design references: Penpot, Anthropic frontend design, shadcn UI, Animate UI, Magic UI, affectUI, React Bits. Native CSS cubic-bezier instead of an unnecessary Bezier dependency. Motion is an alternative to GSAP, not installed together. NumberFlow, dnd-kit, Lenis and Three.js deferred until actual requirements and browser compatibility are proven. Astro is a separate site option, not a migration for existing Laravel. Supabase and Cloudflare Workers are infrastructure options for future projects, not substitutes for the existing application/database/hosting. Umami requires actual setup/consent/storage, no tracking added. Lighthouse remains a mandatory browser audit prior to release.
No additional subscriptions or paid products.

## Verification
Node syntax check and Happy DOM fixture tests cover the actual map and catalog JavaScript (21 goal labels, 5 branches, selection, completion, paid exclusion, search/filters, expansion and back). This is DOM simulation, not a real browser or Laravel execution. PHP and browser executables unavailable in this executor. Run composer and Laravel tests plus browser/visual audit on the actual checkout before merging. Test RTL, mobile widths 360/390/768, desktop 1024/1440, dark theme, navigation keyboard, direct map links, drawer including real iframe tools, save/reload, course/content restrictions, dynamic product purchase status, weekly forms and reduced motion.
