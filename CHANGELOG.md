# Changelog

## 1.9.3

- In a French back office, saving a robots.txt form with a missing value now answers in French, and a missing domain name is no longer reported as a missing robots content.

## 1.9.2

- In a French back office, the configuration page of the module reads French everywhere: the four "Save" buttons, the store name, description and keywords fields, the robots.txt fields and the title of the category card were shown in English.

## 1.9.1

- When the module configuration sets no limit, the JSON-LD list of a category page holds one page of 30 products instead of every product of the category, and a hidden product is never listed. On a category of 9,000 products, the full list added 880 KB to the page and half a second to its response time.

## 1.9.0

- A "Site verification" card on the configuration page takes the verification code of the webmaster tools of Ahrefs, Baidu, Bing, Google, Pinterest and Yandex, one field per engine for the whole shop. The home page carries the meta tag of each engine that has a code (`ahrefs-site-verification`, `baidu-site-verification`, `msvalidate.01`, `google-site-verification`, `p:domain_verify`, `yandex-verification`), including when TheliaCMS serves a CMS page as the home page. A field also takes the meta tag pasted whole, of which only the code is kept; a code holding characters no engine uses is refused.

## 1.8.1

- On a core that has no price display mode of its own (3.3), the setting `price_display_mode` of the shop is read for the whole shop: `on_request` (what TheliaCMS sets on a showcase site) leaves the `offers` out of the JSON-LD of every product and empties the price variables of the meta templates, and so does `logged_in` for a visitor who did not sign in. A shop without the setting prints what it always did.

## 1.8.0

- The screen calling the SEO card chooses the groups of fields it shows, by a `fields` argument of the `tab-seo.bottom` hook: `canonical`, `robots`, `h1`, `json_data`, `mesh`. Without it, the card shows them all, as before. A group left out is posted back as it is stored, so a save in the card does not erase it. The page editor of TheliaCMS, which holds the robots and the canonical URL of a page itself, asks for the structured data only: the two robots checkboxes of SEOne printed a second robots tag there, without the response header nor the removal from the sitemap the page's own setting brings.

## 1.7.1

- A category page no longer answers HTTP 500 when `page` or `limit` has an unexpected shape in the query string (`?page[]=1`, `?limit[]=1`, `?limit=abc`): the structured data falls back on the first page and on the limit set in the module configuration. A `limit` above 100 is ignored the same way. The page parameters read by the SEO tools of the module (`_view` and the object id) ignore an array value too.

## 1.7.0

- The JSON-LD of a product page and of the products it is related or similar to tells the price the visitor is shown. Where the shop or the product shows its prices to identified customers only, or on request, a visitor gets the `Product` node with no `offers`, so no `price`. Where the price is shown, it is the price the core resolves for the visitor (price list, group price, discounts) instead of the catalogue price. A shop that shows every price, and a core that has no price display mode, print what they always did.
- The `%taxed_price%` and `%untaxed_price%` variables of the meta templates follow the same rule: empty for a visitor who is not shown the price, the price the customer pays otherwise.

## 1.6.2

- A structured data block with no data (a listener of `BETTER_SEO_MICRO_DATA` that empties the microdata) prints no `<script type="application/ld+json">` tag any more. It used to print `[]`.

## 1.6.1

- The store card of the configuration screen (default title, description and keywords) has its own language selector, shows the values of the chosen edition language and saves into it. It used to show the values of the edition language kept in the session and to save into the language of the back-office itself, so a value typed for another language overwrote the one of the back-office language.

## 1.6.0

- The `layout.head.top` theme hook takes `og_title` and `og_description`: a page that asks for other words when it is shared gets them in `og:title`, `og:description`, `twitter:title` and `twitter:description`. Without them, these tags keep the title and the description of the page.

## 1.5.2

- The `main.head-bottom` hook of the themes written for Thelia 2 is subscribed again, next to the `layout.head.bottom` theme hook. It prints the same robots meta tag and JSON-LD, and a theme that calls both gets them once.
- The `meta_hook.html` template is back at its path; it calls the `main.head-bottom` hook.
