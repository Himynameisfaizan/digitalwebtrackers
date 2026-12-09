Digital Web Trackers - Dynamic Services DB + Blog & Blog-Details Pack
=====================================================================

Files included in this ZIP:
1. services_and_blogs_setup.sql -> Creates dedicated `services` table (with 10 rich DWT services) AND cleans/populates `blogs`, `tags`, `blog_tags`, and `comments` inside `digital_db`.
2. our-services.php             -> Fully dynamic Services listing reading from `services` table (with automatic fallback to `products` table).
3. service-details.php          -> Fully dynamic Service Detail page reading from `services` table (displays dynamic features, starting INR price, delivery timeline, related services & DB quote form).
4. blog.php                     -> Fully dynamic Blog listing page with Featured Post, Search, Dynamic Tags filter (`blog_tags`), Pagination & Sidebar.
5. blog-single.php              -> Fully dynamic Blog Details page with Reading Progress Bar, Auto TOC, Share buttons, dynamic `comments` form, Related Posts & BlogPosting JSON-LD Schema.
6. blog-details.php             -> Alias wrapper pointing cleanly to `blog-single.php` so both URLs work seamlessly.

Setup Steps:
1. phpMyAdmin open karein -> `digital_db` select karein -> Import / SQL tab mein `services_and_blogs_setup.sql` run karein.
   (Note: `FOREIGN_KEY_CHECKS` safe handle kiya gaya hai, koi FK error nahi aayega.)
2. Apni root directory mein purani files ka backup le kar sabhi 5 PHP files (`our-services.php`, `service-details.php`, `blog.php`, `blog-single.php`, `blog-details.php`) copy/replace kar dein.
3. Browser ke Incognito mode mein `Ctrl + Shift + R` karke verify karein:
   - `our-services.php` -> sabhi 10 services `services` table se dynamic aayengi (starting price chips + category filter ke saath).
   - `service-details/<slug>` -> deliverables, pricing, timeline aur quote form check karein.
   - `blog.php` aur `blog-details.php?slug=...` -> search, tags, auto TOC, aur comment submit karke `comments` table mein verify karein.
