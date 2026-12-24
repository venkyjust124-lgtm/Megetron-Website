# Megetron — The Intelligence Behind Advertising

Static, dependency-free website (HTML + CSS + vanilla JS) for **Megetron**, an AdMarTech agency in Hyderabad.
Brand colours are taken from the logo: lime `#84FF00` on a clean white and neutral-grey layout (the logo keeps its own dark-green background only in the preloader and favicon).
Layout style inspired by the Agenio theme, with original copy, animations and the Megetron logo.

## Pages (17)
| Page | Purpose / target keyword |
|---|---|
| `index.html` | AdMarTech & performance marketing, Hyderabad |
| `platform.html` | AI agents: AdTron, RankTron, FlowTron, SiteTron + Megetron Core |
| `services.html` | All services |
| `digital-marketing-agency-hyderabad.html` | Local hub page: areas + industries |
| `performance-marketing-hyderabad.html` | Performance marketing agency Hyderabad |
| `seo-company-hyderabad.html` | AI SEO company Hyderabad |
| `website-development-hyderabad.html` | Website development Hyderabad |
| `ai-workflow-agents-hyderabad.html` | AI workflow agents Hyderabad |
| `about.html`, `work.html`, `contact.html`, `404.html` | Company pages |
| `blog.html` + 4 articles in `/blog` | Content marketing |

## Contact details already set
Phone / WhatsApp **+91 63050 80106** · Email **intelligence@megetron.com**

## Confirm before going live
| What | Where |
|---|---|
| Domain `https://megetron.com` | canonical tags, `sitemap.xml`, `robots.txt`, `llms.txt`, `.htaccess` (search & replace if different) |
| Agent names AdTron / RankTron / FlowTron / SiteTron / Megetron Core | proposed names — change in `platform.html`, `index.html` and the 4 landing pages if you pick others (and check trademark availability) |
| Platform copy | describes intended capabilities — edit to match exactly what is live today |
| Office address | add the full street address to the footer / contact page and to the JSON-LD (`address`) once you have one |
| Social links (`#`) | footer |
| Form endpoint `lead.php` | Homepage and contact forms post to `lead.php`, which emails every lead to megetronadmartech@gmail.com and venkyjust124@gmail.com. Requires PHP hosting with `mail()` enabled (Hostinger). |
| Playbook metrics / counters | example goals only — replace with real numbers and case studies when available |

## SEO included
Unique titles/meta descriptions, canonical + hreflang (en-IN), Open Graph/Twitter cards with a branded 1200×630 image, geo meta (Hyderabad, IN-TG), JSON-LD (ProfessionalService with Hyderabad `areaServed`, WebSite, BreadcrumbList, FAQPage, Service, Article), one H1 per page, internal linking in header/footer, `sitemap.xml`, `robots.txt`, `llms.txt` (for AI search), web manifest, favicons, lazy-loaded images, `.htaccess` (compression + caching + 404).
See `SEO-KEYWORDS.md` for the keyword plan and launch checklist.

## Deploy
**GoDaddy cPanel:** upload everything in this folder (including the hidden `.htaccess`) to `public_html`. `.htaccess` forces HTTPS + non-www (https://megetron.com) as the canonical host.
**GitHub Pages / Netlify / Cloudflare Pages:** push the repo; no build step, publish directory `/`.

```bash
git init
git add .
git commit -m "Megetron website"
git branch -M main
git remote add origin <your-repo-url>
git push -u origin main
```

## Licensing note
The Sunsive font files, dotted/grid SVG shapes, arrow icons and four dark service images come from the Agenio theme package you purchased and are covered by your ThemeForest license for one end product (this site). Do not reuse them on other projects. The Megetron logo files are yours.
