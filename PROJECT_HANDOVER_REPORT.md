# Tiparii Franchise Website — Project Handover Report

**Project:** Tiparii Pure Bliss franchise lead-generation website  
**Repository:** https://github.com/rspm-co/tiparii_icecream  
**Prepared:** 10 October 2026  
**Purpose:** A conversion-focused franchise landing page and lead-management foundation for Tiparii.

---

## 1. Project objective

The project was started as a premium franchise acquisition website for Tiparii, not as an ice-cream shop or ordering website. The central goal was to present the brand professionally, establish franchise credibility and turn interested visitors into qualified franchise enquiries.

The website was designed around a single clear action: **Apply for Franchise**. Calls to action, the lead form, franchise proof points, product presentation and partner feedback are all arranged to support that journey.

## 2. How the website was built

The website was developed as a lightweight, responsive, static-first web project using:

- HTML5 for semantic page structure
- CSS3 for the visual system, responsive layouts and component styling
- Vanilla JavaScript (ES6) for interactions, form handling, sliders and dynamic locations
- GSAP for reveal and page animations
- LottieFiles / lottie-web for the branded loading experience
- Font Awesome for icons
- Google Fonts: Poppins for headings and Inter for body text
- PHP and MySQL for the franchise lead form and admin-ready lead storage

No React, Bootstrap, Tailwind, jQuery or other front-end framework was used. This keeps the website fast, simple to host on shared hosting and easy to maintain.

## 3. Design and conversion approach

The visual direction was intentionally minimal, premium and brand-led. The core palette uses Tiparii blue, light sky-blue surfaces, white space and dark blue text to maintain a polished, trustworthy franchise presentation.

Key design decisions included:

- A focused hero with no navigation menu competing with the franchise CTA
- Strong primary calls to action: Apply for Franchise and Call Now
- A mobile-responsive layout for phone-first lead capture
- Reduced section spacing for a connected, efficient browsing flow
- Soft motion and hover effects that support, rather than distract from, the content
- An accessible FAQ accordion with smooth open and close transitions
- Full-card clickable franchise-network locations for easier mobile interaction

## 4. Completed website sections

| Section | Purpose |
| --- | --- |
| Loader | Branded blue loading screen using the supplied Lottie animation. |
| Hero | Franchise-focused headline, CTA buttons, logo, product visual and trust badges. |
| Tiparii Story | Brand background, philosophy, vision and mission, including supplied Tiparii imagery. |
| Franchise Highlights | No franchise fee, no royalty, no company service charges, good margin, better quality and best service. |
| Why Choose Tiparii | Six operational support benefits for prospective franchisees. |
| Business Opportunity | Investment, space, support, setup and model information. |
| Cart video | Autoplaying, muted showcase video of the Tiparii cart; the video file is deployment-only because of its size. |
| Flavours / Products | Product category carousel built from supplied cone imagery, with the active item centred and highlighted. |
| Franchise Network | Dynamically generated franchise cards with Google Maps links and the 250 carts in 6 months milestone. |
| Partner Voices | YouTube video testimonials for Rajvi Patil, Deepak Rodi and Sarthak Sonawane. Videos only load when played. |
| FAQ | Smooth expandable answers to common franchise questions. |
| Franchise Manual | View and download links for the PDF franchise information manual. |
| Franchise Form | Lead-capture form with a simple arithmetic anti-spam verification step. |
| Final CTA and footer | Closing conversion prompt, contact information and social/legal links. |
| Legal pages | Dedicated Privacy Policy and Terms of Use pages. |

## 5. Lead form and MySQL foundation

The enquiry flow is designed for a shared-hosting PHP + MySQL environment.

### Form fields

- Name
- Mobile number
- City
- Preferred location
- Message
- Arithmetic verification question

### Validation and protection

- Required fields are validated both in the browser and on the server.
- Mobile numbers are normalised and required to be 10 digits.
- The captcha question is stored in the PHP session and expires automatically.
- Database insertion uses prepared statements.
- Database credentials are kept in `api/config.php`, which is excluded from Git.

### Database structure

The MySQL schema supports a future multi-brand lead dashboard. It includes:

- `brands` — brand names and slugs, with Tiparii preconfigured
- `leads` — franchise enquiries and lead status
- `admin_users` — future admin-panel users
- `lead_notes` — future lead follow-up notes

The investment-budget field was removed from the public form. A migration is included at `database/migrations/001-remove-investment-budget.sql` for hosts where the original schema was already imported.

## 6. Admin foundation

An admin area is included at `/admin/` with login, lead-listing, status update and setup files. Before it is used publicly:

1. Import `database/schema.sql` into the hPanel MySQL database.
2. Create `api/config.php` using `api/config.example.php` and the hPanel database credentials.
3. Complete the protected initial admin setup process.
4. Protect the admin path with a strong password and use HTTPS on the live domain.

## 7. How the site was made ready for hosting

The project was maintained in Git and pushed to the GitHub `main` branch so that a clean release copy is available at all times.

For hPanel / Hostinger-style shared hosting, the deployment process is:

1. Download the latest `main` branch from GitHub or upload the project files through hPanel File Manager.
2. Upload the website contents into `public_html/` (not an extra nested project folder).
3. Upload the cart video separately to `public_html/assets/videos/tiparii-cart.mp4`.
4. Create the MySQL database and user in hPanel, then import `database/schema.sql` in phpMyAdmin.
5. Create `public_html/api/config.php` from the example file and enter the live database credentials. This file must never be committed to GitHub.
6. Ensure the website runs on PHP 8.1+ with PDO MySQL enabled.
7. Visit the website over HTTPS, submit a test enquiry and confirm that it appears in the database/admin area.

The MP4 cart video is intentionally ignored by Git to prevent large media files from slowing down the repository. It must remain uploaded directly to hosting at the path above.

## 8. Important project paths

| Path | Use |
| --- | --- |
| `index.html` | Main franchise landing page. |
| `css/style.css` | Main visual system and responsive styling. |
| `css/legal-pages.css` | Styling shared by the legal pages. |
| `js/main.js` | Loader, GSAP animations and global interactions. |
| `js/form.js` | Front-end form submission and verification refresh. |
| `js/locations.js` | Franchise-network location data and rendering. |
| `js/products.js` | Product carousel and active-flavour positioning. |
| `js/video-testimonials.js` | Click-to-load YouTube testimonial videos. |
| `api/` | PHP endpoints and database configuration template. |
| `database/schema.sql` | New database installation script. |
| `admin/` | Admin-panel foundation. |
| `assets/documents/tiparii-franchise-manual.pdf` | Downloadable franchise manual. |

## 9. Ongoing maintenance checklist

- Keep the `api/config.php` credentials private and do not upload it to GitHub.
- Test one complete form submission after every hosting or PHP update.
- Replace social-media URLs only when the official handles change.
- Add or update franchise cards in `js/locations.js`.
- Add new video testimonials using YouTube links and the existing lazy-load card pattern.
- Optimise new images before adding them to `assets/` to keep page load times low.
- Review the Privacy Policy and Terms with a qualified legal professional before a full public launch.
- Back up the MySQL database regularly through hPanel.

## 10. Release status

The landing page, legal pages, franchise manual, media integrations, form workflow and MySQL-ready backend are complete and stored in the GitHub repository. The final live state depends on the hPanel deployment files, database configuration and domain/SSL setup being in place.

