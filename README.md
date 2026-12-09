# Megetron — The Intelligence Behind Advertising

Static, dependency-free website (HTML + CSS + vanilla JS) for the Megetron AdMarTech agency.
Built in the visual style of the Agenio theme (light boxed layout, neon-green accent, dotted hero bands, 4-panel services row, 3D buttons) with original Megetron copy.

> **Licensing note:** the Sunsive font files, dotted/grid SVG shapes, arrow icons and the four dark service images in `assets/fonts` and `assets/img` come from the Agenio theme package you purchased. They are covered by your ThemeForest license for one end product (this site). Do not redistribute them separately or reuse them on other projects.

## Pages
`index.html` · `about.html` · `services.html` · `work.html` (playbooks) · `blog.html` + 3 articles in `/blog` · `contact.html` · `404.html`

## Before you go live — replace these placeholders
| What | Where |
|---|---|
| Domain `https://www.megetron.com` | all `<link rel="canonical">`, `<meta property="og:url">`, `sitemap.xml`, `robots.txt` (search & replace) |
| Email `hello@megetron.com` | footer, contact pages, `assets/js/main.js` |
| Phone `+91 00000 00000`, office address, hours | footer and contact blocks |
| Social links (`#`) | footer |
| Form endpoint `https://formspree.io/f/YOUR_FORM_ID` | contact forms. Create a free form at formspree.io and paste the ID. Until then the form falls back to opening the visitor's email app. |
| Playbook metrics / counters | `index.html`, `about.html` — replace with real numbers and add real case studies/testimonials when available |

## Deploy
**GitHub Pages:** push to a repo → Settings → Pages → deploy from `main` / root.
**GoDaddy cPanel:** upload everything in this folder to `public_html` (File Manager or Git Version Control).
**Netlify / Vercel / Cloudflare Pages:** connect the repo; no build command, publish directory `/`.

```bash
git init
git add .
git commit -m "Initial Megetron website"
git branch -M main
git remote add origin <your-repo-url>
git push -u origin main
```

## Editing
Colours and fonts are CSS variables at the top of `assets/css/style.css` (`--accent` is the lime brand colour).
See `SEO-KEYWORDS.md` for the keyword plan and content roadmap.
