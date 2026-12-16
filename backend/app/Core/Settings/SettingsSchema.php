<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Settings;

use PaginiumCMS\Modules\Security\Models\User;

/**
 * === Definícia: SettingsSchema ===
 * Jediný zdroj pravdy pre štruktúru nastavení CMS (Iterácia 4).
 *
 * Schéma je riadená dátami: každá skupina obsahuje polia s typom, popisom,
 * predvolenou hodnotou a validačnými pravidlami. Frontend z nej vykresľuje
 * generický formulár, backend z nej odvodzuje validáciu aj predvolené hodnoty.
 *
 * Rozšírenie v ďalších iteráciách (SMTP, notifikácie, SEO, feedy) = pridanie
 * novej skupiny sem. Žiadna ďalšia zmena v engine/controlleri nie je potrebná.
 *
 * @phpstan-type SettingField array{
 *     key: string,
 *     type: string,
 *     label: string,
 *     default: mixed,
 *     rules: list<string>,
 *     help?: string,
 *     options?: list<string>
 * }
 * @phpstan-type SettingGroup array{label: string, fields: list<SettingField>, superAdminOnly?: bool, informational?: bool}
 */
final class SettingsSchema
{
    /**
     * Celá schéma nastavení.
     *
     * @return array<string, SettingGroup>
 */public static function groups(): array
    {
        return [
            'general' => [
                'label' => 'Všeobecné',
                'fields' => [
                    ['key' => 'siteName', 'type' => 'string', 'label' => 'Názov stránky', 'default' => 'PaginiumCMS', 'rules' => ['required', 'string', 'min:2', 'max:120']],
                    ['key' => 'siteDescription', 'type' => 'text', 'label' => 'Popis stránky', 'default' => '', 'rules' => ['string', 'max:300']],
                    ['key' => 'siteUrl', 'type' => 'url', 'label' => 'URL stránky', 'default' => '', 'rules' => ['url', 'max:255'], 'help' => 'Napr. https://example.com'],
                    ['key' => 'adminEmail', 'type' => 'email', 'label' => 'Administrátorský e-mail', 'default' => '', 'rules' => ['email', 'max:255']],
                    ['key' => 'language', 'type' => 'enum', 'label' => 'Jazyk administrácie', 'default' => 'sk', 'options' => ['sk', 'en'], 'rules' => ['required', 'in:sk,en']],
                    ['key' => 'timezone', 'type' => 'timezone', 'label' => 'Časové pásmo', 'default' => 'Europe/Bratislava', 'rules' => ['required', 'string', 'timezone'], 'help' => 'Platí pre logy, audit a naplánované reporty.'],
                    ['key' => 'timezoneDst', 'type' => 'bool', 'label' => 'Letný čas (DST)', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = automatická korekcia letného času podľa zvoleného pásma. Vypnuté = stály zimný čas bez posunu.'],
                    ['key' => 'allowRegistration', 'type' => 'bool', 'label' => 'Povoliť registráciu', 'default' => true, 'rules' => ['bool'], 'help' => 'Vypnutím zablokujete POST /api/auth/register. Počas režimu údržby je registrácia vždy vypnutá.'],
                    ['key' => 'installed', 'type' => 'bool', 'label' => 'CMS nainštalované', 'default' => false, 'rules' => ['bool'], 'help' => 'Nastaví sa automaticky po dokončení setup wizardu (It.25). Inštancie s existujúcimi účtmi sa považujú za nainštalované aj bez tohto príznaku.'],
                ],
            ],
            'branding' => [
                'label' => 'Logo a favicon',
                'fields' => [
                    ['key' => 'logoUrl', 'type' => 'url', 'label' => 'Logo stránky (URL)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Zobrazí sa vo verejnom menu, administrácii a maintenance stránkach. Odporúčané PNG/SVG do 512 px šírky.'],
                    ['key' => 'faviconUrl', 'type' => 'url', 'label' => 'Favicon (URL)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Ikona v karte prehliadača. Odporúčané ICO, PNG alebo SVG (min. 32×32 px).'],
                ],
            ],
            'appearance' => [
                'label' => 'Vzhľad',
                'fields' => [
                    ['key' => 'colorScheme', 'type' => 'enum', 'label' => 'Farebná schéma', 'default' => 'indigo-classic', 'options' => ['indigo-classic', 'ocean-slate', 'forest-sage', 'sunset-rose', 'mono-zinc', 'terminal-breach'], 'rules' => ['required', 'in:indigo-classic,ocean-slate,forest-sage,sunset-rose,mono-zinc,terminal-breach'], 'help' => 'Predvolená paleta verejného webu. Tokeny sa načítavajú z frontend katalógu.'],
                    ['key' => 'mode', 'type' => 'enum', 'label' => 'Režim zobrazenia', 'default' => 'system', 'options' => ['light', 'dark', 'system'], 'rules' => ['required', 'in:light,dark,system'], 'help' => 'Predvolený svetlý / tmavý režim alebo podľa systému.'],
                    ['key' => 'allowUserToggle', 'type' => 'bool', 'label' => 'Povoliť prepínač témy návštevníkom', 'default' => true, 'rules' => ['bool'], 'help' => 'Zobrazí prepínač svetlý/tmavý vo verejnom menu (localStorage).'],
                    ['key' => 'publicTextScaleControlEnabled', 'type' => 'bool', 'label' => 'Zväčšenie textu na webe (horná lišta)', 'default' => true, 'rules' => ['bool'], 'help' => 'Zobrazí ovládanie veľkosti písma pre návštevníkov (localStorage, nezávislé od admin UI).'],
                    ['key' => 'previewTemplate', 'type' => 'enum', 'label' => 'Náhľadová šablóna', 'default' => 'hero-content', 'options' => ['hero-content', 'single', 'two-column', 'landing', 'blog-article'], 'rules' => ['required', 'in:hero-content,single,two-column,landing,blog-article'], 'help' => 'Wireframe pre náhľad schémy v administrácii (It.58b/58c).'],
                    ['key' => 'activeThemeId', 'type' => 'string', 'label' => 'Aktívna téma', 'default' => 'paginium-core', 'rules' => ['string', 'max:64'], 'help' => 'ID aktívneho theme balíka pre verejný shell. Default paginium-core = vstavaný layout.'],
                    ['key' => 'previousThemeId', 'type' => 'string', 'label' => 'Predchádzajúca téma', 'default' => '', 'rules' => ['string', 'max:64'], 'help' => 'Posledná téma pred prepnutím (rollback hint pre admin).'],
                    ['key' => 'themeScriptsEnabled', 'type' => 'bool', 'label' => 'Povoliť JS témy (allow-list)', 'default' => false, 'rules' => ['bool'], 'help' => 'Fail-closed. Zapnuté = verejný web načíta len deklarované assets/*.js s SRI. Vypnuté = žiadne skripty z témy (predvolené).'],
                ],
            ],
            'layout' => [
                'label' => 'Rozloženie stránky',
                'fields' => [
                    ['key' => 'builderMode', 'type' => 'enum', 'label' => 'Predvolený layout builder', 'default' => 'templates', 'options' => ['templates', 'shortcodes', 'outline', 'developer'], 'rules' => ['required', 'in:templates,shortcodes,outline,developer'], 'help' => 'Ako vyzerá editor stránky: šablóny, shortcody, outline blokov (odporúčané pre landing) alebo developer (Markdown + živý náhľad). Všetky režimy ukladajú to isté Markdown telo. Platí len pre stránky, nie články.'],
                    ['key' => 'defaultTemplate', 'type' => 'enum', 'label' => 'Predvolená layout šablóna', 'default' => 'hero-content', 'options' => ['single', 'hero-content', 'two-column', 'landing', 'blog-article'], 'rules' => ['required', 'in:single,hero-content,two-column,landing,blog-article'], 'help' => 'Štruktúra pre nové stránky a LayoutPreviewFrame (nie chrome template home/contact).'],
                    ['key' => 'developerRequiresAdmin', 'type' => 'bool', 'label' => 'Developer režim len pre ADMIN+', 'default' => true, 'rules' => ['bool'], 'help' => 'Ak je zapnuté, builderMode=developer môžu vybrať len ADMIN / SUPER_ADMIN.'],
                    ['key' => 'breadcrumbsEnabled', 'type' => 'bool', 'label' => 'Zobraziť drobčekovú navigáciu', 'default' => true, 'rules' => ['bool'], 'help' => 'Verejný web: Domov → sekcia → názov stránky alebo článku.'],
                    ['key' => 'breadcrumbsOnHome', 'type' => 'bool', 'label' => 'Drobčeky aj na úvodnej stránke', 'default' => false, 'rules' => ['bool'], 'help' => 'Vypnuté = na domovskej stránke sa drobčeky nezobrazia.'],
                    ['key' => 'breadcrumbsPosition', 'type' => 'enum', 'label' => 'Pozícia drobčekov', 'default' => 'above_content', 'options' => ['above_content', 'below_hero'], 'rules' => ['required', 'in:above_content,below_hero'], 'help' => 'Nad obsahom (pred hero) alebo pod hero sekciou stránky/článku.'],
                    ['key' => 'brokenContentReportOn404', 'type' => 'bool', 'label' => 'Formulár nahlásenia na 404', 'default' => true, 'rules' => ['bool'], 'help' => 'Zobrazí formulár s automaticky vyplnenou nefunkčnou URL (správa ide do Message Desk ako kontakt).'],
                    ['key' => 'notFoundPageSlug', 'type' => 'string', 'label' => 'Vlastná stránka 404 (slug)', 'default' => '', 'rules' => ['string', 'max:120'], 'help' => 'Voliteľný slug publikovanej stránky (layout landing/single). Prázdna = vestavný Paginium 404 panel.'],
                    ['key' => 'serverErrorPageSlug', 'type' => 'string', 'label' => 'Vlastná stránka 500 (slug)', 'default' => '', 'rules' => ['string', 'max:120'], 'help' => 'Zobrazí sa pri chybe React renderu na verejnom webe. Prázdna = vestavný 500 panel.'],
                    ['key' => 'showReadingProgress', 'type' => 'bool', 'label' => 'Reading progress bar (public)', 'default' => true, 'rules' => ['bool'], 'help' => 'Fixed top bar on article detail and long pages. Off when prefers-reduced-motion.'],
                    ['key' => 'viewTransitionsEnabled', 'type' => 'bool', 'label' => 'View Transitions (public SPA)', 'default' => true, 'rules' => ['bool'], 'help' => 'Smooth cross-fade on in-site navigation when the browser supports View Transitions API.'],
                ],
            ],
            'projectPlanner' => [
                'label' => 'Plánovač projektu',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Zapnúť plánovač projektu', 'default' => true, 'rules' => ['bool'], 'help' => 'Full CMS modul na plánovanie míľnikov. Vypnite len pre orezané demo inštancie. Nie je to Origin Panel.'],
                ],
            ],
            'content' => [
                'label' => 'Obsah',
                'fields' => [
                    ['key' => 'itemsPerPage', 'type' => 'int', 'label' => 'Položiek na stránku (admin)', 'default' => 20, 'rules' => ['required', 'int', 'min:1', 'max:100'], 'help' => 'Admin zoznamy stránok a článkov.'],
                    ['key' => 'blogItemsPerPage', 'type' => 'int', 'label' => 'Článkov na stránku (blog)', 'default' => 6, 'rules' => ['required', 'int', 'min:1', 'max:100'], 'help' => 'Verejný zoznam článkov – stránkovanie sa zobrazí, keď je viac článkov.'],
                    ['key' => 'showReadingTime', 'type' => 'bool', 'label' => 'Zobraziť odhadovaný čas čítania', 'default' => true, 'rules' => ['bool'], 'help' => 'Na blog kartách a detaile článku (počítané z dĺžky textu).'],
                    ['key' => 'articlePrintEnabled', 'type' => 'bool', 'label' => 'Povoliť tlač článkov', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = na detaile článku sa zobrazí tlačidlo Tlačiť (iba obsah článku, bez menu a komentárov).'],
                    ['key' => 'shareEnabled', 'type' => 'bool', 'label' => 'Zdieľanie obsahu', 'default' => true, 'rules' => ['bool'], 'help' => 'Zobrazí tlačidlá zdieľania (Facebook, X, LinkedIn, e-mail, kopírovať odkaz). Bez SDK tretích strán — len intent URL.'],
                    ['key' => 'shareOnArticles', 'type' => 'bool', 'label' => 'Zdieľať články', 'default' => true, 'rules' => ['bool'], 'help' => 'Tlačidlá na detaile publikovaného článku.'],
                    ['key' => 'shareOnPages', 'type' => 'bool', 'label' => 'Zdieľať podstránky', 'default' => false, 'rules' => ['bool'], 'help' => 'Tlačidlá na publikovaných stránkach (nie úvodná).'],
                    ['key' => 'shareFacebook', 'type' => 'bool', 'label' => 'Zdieľať na Facebook', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'shareX', 'type' => 'bool', 'label' => 'Zdieľať na X (Twitter)', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'shareLinkedin', 'type' => 'bool', 'label' => 'Zdieľať na LinkedIn', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'shareEmail', 'type' => 'bool', 'label' => 'Zdieľať e-mailom', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'shareCopy', 'type' => 'bool', 'label' => 'Kopírovať odkaz', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'blogAuthorName', 'type' => 'string', 'label' => 'Predvolené meno autora (blog)', 'default' => '', 'rules' => ['string', 'max:120'], 'help' => 'Zobrazí sa pri článkoch, ak autor nie je vyplnený v editore. Prázdne = názov stránky.'],
                    ['key' => 'blogAuthorBio', 'type' => 'text', 'label' => 'Popis autora (blog)', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'Sekcia „O autorovi“ na detaile článku. Nastavte v Nastaveniach → Obsah, nie cez používateľský účet.'],
                    ['key' => 'blogAuthorAvatarUrl', 'type' => 'url', 'label' => 'Avatar autora (predvolený)', 'default' => '/storage/app/content/media/defaults/author-avatar.png', 'rules' => ['string', 'max:512'], 'help' => 'Predvolená fotografia autora pre blog. Vyberte z médií alebo obnovte výchozí PNG — priame nahrávanie tu nie je (upload len v profile používateľa).'],
                    ['key' => 'blogShowAuthorBox', 'type' => 'bool', 'label' => 'Zobraziť sekciu O autorovi', 'default' => true, 'rules' => ['bool'], 'help' => 'Skryte, ak nechcete box autora pod článkom.'],
                    ['key' => 'blogSidebarEnabled', 'type' => 'bool', 'label' => 'Blog — bočný panel', 'default' => false, 'rules' => ['bool'], 'help' => 'zobrazí sidebar na /blog (tagy, najnovšie, najčítanejšie).'],
                    ['key' => 'blogSidebarPlacement', 'type' => 'enum', 'label' => 'Blog sidebar — umiestnenie', 'default' => 'right', 'options' => ['left', 'right'], 'rules' => ['in:left,right'], 'help' => 'Bočný panel vľavo alebo vpravo od obsahu blogu.'],
                    ['key' => 'blogSidebarShowTags', 'type' => 'bool', 'label' => 'Sidebar — tagy', 'default' => true, 'rules' => ['bool'], 'help' => 'Zoznam tagov na filtrovanie článkov.'],
                    ['key' => 'blogSidebarShowCategories', 'type' => 'bool', 'label' => 'Sidebar — kategórie', 'default' => true, 'rules' => ['bool'], 'help' => 'Pripravené pre It.84a; zatiaľ prázdne, kým nie sú kategórie.'],
                    ['key' => 'blogSidebarShowLatest', 'type' => 'bool', 'label' => 'Sidebar — najnovšie', 'default' => true, 'rules' => ['bool'], 'help' => 'Kompaktný zoznam posledných publikovaných článkov.'],
                    ['key' => 'blogSidebarShowPopular', 'type' => 'bool', 'label' => 'Sidebar — najčítanejšie', 'default' => true, 'rules' => ['bool'], 'help' => 'Top články podľa pageview (posledných 30 dní).'],
                    ['key' => 'blogSidebarLatestCount', 'type' => 'int', 'label' => 'Sidebar — počet najnovších', 'default' => 5, 'rules' => ['int', 'min:1', 'max:20'], 'help' => 'Koľko položiek v widgete Najnovšie.'],
                    ['key' => 'blogSidebarPopularCount', 'type' => 'int', 'label' => 'Sidebar — počet najčítanejších', 'default' => 5, 'rules' => ['int', 'min:1', 'max:20'], 'help' => 'Koľko položiek v widgete Najčítanejšie.'],
                    ['key' => 'blogTagFacetsEnabled', 'type' => 'bool', 'label' => 'Blog — zoskupovať tagy', 'default' => true, 'rules' => ['bool'], 'help' => 'Podobné tagy (beta35/beta36, redirect:…, diakritika) sa zlúčia vo filtri blogu.'],
                    ['key' => 'blogSidebarTagLimit', 'type' => 'int', 'label' => 'Blog — max. tagov vo widgete', 'default' => 28, 'rules' => ['int', 'min:8', 'max:80'], 'help' => 'Koľko facet tagov zobraziť naraz; zvyšok cez vyhľadávanie / „Zobraziť viac“.'],
                    ['key' => 'blogTagFacetSynonyms', 'type' => 'textarea', 'label' => 'Blog — mapovanie tagov (JSON)', 'default' => '', 'rules' => ['nullable', 'string', 'max:65536'], 'help' => 'Voliteľné: {"media":["média","médii"],"redirect":["redirectly"]} — kľúč je zobrazený názov skupiny.'],
                    ['key' => 'blogListCardSize', 'type' => 'enum', 'label' => 'Blog — veľkosť kariet', 'default' => 'standard', 'options' => ['compact', 'standard', 'comfortable'], 'rules' => ['required', 'in:compact,standard,comfortable'], 'help' => 'Kompaktné karty využijú viac stĺpcov na širokých monitoroch.'],
                    ['key' => 'blogListColumns', 'type' => 'enum', 'label' => 'Blog — stĺpce zoznamu', 'default' => 'auto', 'options' => ['auto', '2', '3', '4'], 'rules' => ['required', 'in:auto,2,3,4'], 'help' => 'auto = podľa sidebaru a veľkosti karty; inak pevný počet stĺpcov od breakpointu sm.'],
                    ['key' => 'blogListWidth', 'type' => 'enum', 'label' => 'Blog — šírka obsahu', 'default' => 'wide', 'options' => ['normal', 'wide', 'full'], 'rules' => ['required', 'in:normal,wide,full'], 'help' => 'Maximálna šírka zoznamu článkov (full = veľké monitory).'],
                    ['key' => 'storageFormat', 'type' => 'enum', 'label' => 'Formát úložiska obsahu', 'default' => 'md', 'options' => ['md', 'json'], 'rules' => ['required', 'in:md,json'], 'help' => 'md = YAML front matter + Markdown; json = čistý JSON súbor (Iterácia 19).'],
                    ['key' => 'defaultStatus', 'type' => 'enum', 'label' => 'Predvolený stav obsahu', 'default' => 'draft', 'options' => ['draft', 'published'], 'rules' => ['required', 'in:draft,published'], 'help' => 'Nové stránky/články vzniknú ako koncept alebo rovno publikované.'],
                    ['key' => 'editorialReviewEnabled', 'type' => 'bool', 'label' => 'Editorial review workflow (teams)', 'default' => false, 'rules' => ['bool'], 'help' => 'When on and at least one team exists, non-leaders cannot publish directly — status becomes pending_review until a team leader marks reviewed. Ignored when no teams (solo site).'],
                    ['key' => 'editorialReviewStatusesEnabled', 'type' => 'bool', 'label' => 'Show review statuses in editor', 'default' => true, 'rules' => ['bool'], 'help' => 'Expose pending_review and reviewed in the content editor status control when workflow is active.'],
                    ['key' => 'editorialReviewNotifyLeaders', 'type' => 'bool', 'label' => 'Notify on pending review', 'default' => true, 'rules' => ['bool'], 'help' => 'Uses Monitoring → content publish connector when content publish alerts are enabled.'],
                    ['key' => 'editorialReviewDeskEnabled', 'type' => 'bool', 'label' => 'Show pending review on admin desk', 'default' => true, 'rules' => ['bool'], 'help' => 'Team leaders see pending_review pages and articles in the desk queue and notification beacon.'],
                    ['key' => 'editorialReviewPlanId', 'type' => 'string', 'label' => 'Project plan for review queue', 'default' => '', 'rules' => ['string'], 'help' => 'Optional plan id (data/project-plans). Empty = default plan or auto-created queue.'],
                    ['key' => 'editorialLinkCheckRequired', 'type' => 'bool', 'label' => 'Require link check before publish/review submit', 'default' => false, 'rules' => ['bool'], 'help' => 'Editor must run internal link check with zero issues before saving as published or pending_review.'],
                    ['key' => 'autoSaveInterval', 'type' => 'int', 'label' => 'Interval auto-save (s)', 'default' => 60, 'rules' => ['required', 'int', 'min:10', 'max:600'], 'help' => 'Ako často sa ukladá koncept (Iterácia 2).'],
                    ['key' => 'draftFullEditorState', 'type' => 'bool', 'label' => 'Auto-save — celý stav editora', 'default' => false, 'rules' => ['bool'], 'help' => 'Keď je zapnuté, koncept ukladá aj ostatné jazyky, SEO, šablóny a ďalšie polia editora (nie len titulok a obsah aktívnej locale). Odporúčané pri viacjazyčnom obsahu alebo pri úpravách SEO a metadát.'],
                    ['key' => 'lockTtl', 'type' => 'int', 'label' => 'Platnosť zámku obsahu (s)', 'default' => 300, 'rules' => ['required', 'int', 'min:60', 'max:3600'], 'help' => 'Auto-release zámku po nečinnosti (Iterácia 1).'],
                    ['key' => 'autoTagEnabled', 'type' => 'bool', 'label' => 'Navrhovanie tagov v editore', 'default' => true, 'rules' => ['bool'], 'help' => 'Povolí tlačidlo „Navrhnúť tagy“ v editore článkov.'],
                    ['key' => 'autoTagMax', 'type' => 'int', 'label' => 'Max. počet navrhovaných tagov', 'default' => 8, 'rules' => ['required', 'int', 'min:3', 'max:20'], 'help' => 'Koľko tagov vráti generátor naraz.'],
                    ['key' => 'autoDescriptionEnabled', 'type' => 'bool', 'label' => 'Generovanie meta popisu', 'default' => true, 'rules' => ['bool'], 'help' => 'Povolí tlačidlo „Generovať popis“ v editore.'],
                    ['key' => 'autoDescriptionMaxLength', 'type' => 'int', 'label' => 'Max. dĺžka meta popisu (znaky)', 'default' => 155, 'rules' => ['required', 'int', 'min:80', 'max:320'], 'help' => 'Odporúčané 150–160 znakov pre SEO.'],
                    ['key' => 'localeFallbackEnabled', 'type' => 'bool', 'label' => 'Povoliť locale fallback', 'default' => true, 'rules' => ['bool'], 'help' => 'keď požadovaný jazyk chýba, vráti sa defaultLocale resource alebo site.'],
                    ['key' => 'localeNegotiationEnabled', 'type' => 'bool', 'label' => 'Accept-Language pre verejný obsah', 'default' => true, 'rules' => ['bool'], 'help' => 'verejné GET stránok/článkov môže použiť Accept-Language ak chýba ?locale=.'],
                    ['key' => 'staleReviewMonths', 'type' => 'int', 'label' => 'Prah zastarávajúceho obsahu (mesiace)', 'default' => 12, 'rules' => ['int', 'min:0', 'max:120'], 'help' => 'publikovaný obsah starší ako tento počet mesiacov (od posledného review / úpravy / dátumu) sa označí ako zastaralý. 0 = vypnuté.'],
                ],
            ],
            'editor' => [
                'label' => 'Editor',
                'fields' => [
                    ['key' => 'defaultEditor', 'type' => 'enum', 'label' => 'Predvolený editor', 'default' => 'markdown', 'options' => ['markdown', 'wysiwyg'], 'rules' => ['required', 'in:markdown,wysiwyg'], 'help' => 'Ktorý editor sa otvorí pri novom obsahu (Markdown alebo WYSIWYG).'],
                    ['key' => 'defaultProfilePage', 'type' => 'enum', 'label' => 'Predvolený profil (stránky)', 'default' => 'company', 'options' => ['company', 'blog', 'minimal', 'developer'], 'rules' => ['required', 'in:company,blog,minimal,developer'], 'help' => 'Modulárny toolbar pre stránky (Iterácia 54).'],
                    ['key' => 'defaultProfileArticle', 'type' => 'enum', 'label' => 'Predvolený profil (články)', 'default' => 'blog', 'options' => ['company', 'blog', 'minimal', 'developer'], 'rules' => ['required', 'in:company,blog,minimal,developer'], 'help' => 'Modulárny toolbar pre články (Iterácia 54).'],
                    ['key' => 'spellcheck', 'type' => 'bool', 'label' => 'Kontrola pravopisu', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = prehliadač podčiarkne pravopisné chyby v editore. Vypnuté = bez kontroly.'],
                    ['key' => 'fullscreenWorkspace', 'type' => 'bool', 'label' => 'Celoobrazovkový workspace editora', 'default' => false, 'rules' => ['bool'], 'help' => 'Predvolené pre nových návštevníkov. Operátor to vie zapnúť/vypnúť v editore (localStorage).'],
                    ['key' => 'tabSize', 'type' => 'int', 'label' => 'Veľkosť tabulátora', 'default' => 2, 'rules' => ['required', 'int', 'min:2', 'max:8']],
                    ['key' => 'markdownSurface', 'type' => 'enum', 'label' => 'Markdown surface (It.90d)', 'default' => 'native', 'options' => ['native', 'codemirror6'], 'rules' => ['required', 'in:native,codemirror6'], 'help' => 'native = textarea; codemirror6 = syntax highlight + line numbers (same SSOT).'],
                    ['key' => 'customComponentsEnabled', 'type' => 'bool', 'label' => 'Povoliť custom komponenty editora', 'default' => false, 'rules' => ['bool'], 'help' => 'Pluginy môžu registrovať vlastné bloky pre Markdown a WYSIWYG.'],
                    ['key' => 'profileCustomComponents', 'type' => 'string', 'label' => 'Custom komponenty podľa profilu (JSON)', 'default' => '{}', 'rules' => ['string'], 'help' => 'Mapa profil → zoznam ID komponentov. Upravuje sa v paneli nižšie.'],
                    ['key' => 'markdownToolbar', 'type' => 'string', 'label' => 'Markdown toolbar (It.90)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Zoradený zoznam capability id (čiarkou). Prázdne = legacy profil + voliteľné rozšírenia.'],
                    ['key' => 'wysiwygToolbar', 'type' => 'string', 'label' => 'WYSIWYG toolbar (It.90)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Zoradený zoznam capability id pre Tiptap toolbar.'],
                    ['key' => 'markdownExtraCapabilities', 'type' => 'string', 'label' => 'Markdown — voliteľné rozšírenia (legacy)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Deprecated — používajte markdownToolbar (It.90). Zachované pre spätnú kompatibilitu.'],
                    ['key' => 'wysiwygExtraCapabilities', 'type' => 'string', 'label' => 'WYSIWYG — voliteľné rozšírenia (legacy)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Deprecated — používajte wysiwygToolbar (It.90).'],
                    ['key' => 'trustedHtmlEnabled', 'type' => 'bool', 'label' => 'Povoliť trusted HTML bloky (It.91)', 'default' => false, 'rules' => ['bool'], 'help' => 'ADMIN/SUPER_ADMIN s oprávnením content:trusted-html môžu vkladať :::html-safe bloky.'],
                    ['key' => 'auditTrustedContent', 'type' => 'bool', 'label' => 'Audit trusted HTML / embed saves (It.91c)', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = udalosť do security audit pri uložení :::html-safe / :::embed (bez tela bloku).'],
                    ['key' => 'embedProvidersEnabled', 'type' => 'string', 'label' => 'Povolení poskytovatelia embedov', 'default' => 'youtube,vimeo', 'rules' => ['string', 'max:256'], 'help' => 'It.91 — čiarkou oddelené (youtube,vimeo). Vyžaduje content:embed-external.'],
                    ['key' => 'visualInsertModalsEnabled', 'type' => 'bool', 'label' => 'Visual insert modals (shortcodes & widgets)', 'default' => true, 'rules' => ['bool'], 'help' => 'On = modal with live preview for shortcodes/widgets. Off = legacy quick insert panel.'],
                    ['key' => 'visualInsertTypographyEnabled', 'type' => 'bool', 'label' => 'Typography & layout in insert modals', 'default' => true, 'rules' => ['bool'], 'help' => 'Align, width, text size, emphasis, highlight tone — stored via [visual-frame] wrapper when non-default.'],
                ],
            ],
            'translation' => [
                'label' => 'Assisted translation',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Enable assisted translation', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = zero outbound traffic. On = editor can request a review proposal. LibreTranslate requires your own instance. Cloud providers send selected text to DeepL or Google. Apply writes a draft only.'],
                    ['key' => 'provider', 'type' => 'enum', 'label' => 'Translation provider', 'default' => 'none', 'options' => ['none', 'libretranslate', 'deepl', 'google'], 'rules' => ['required', 'in:none,libretranslate,deepl,google'], 'help' => 'none = manual only. libretranslate = your own instance + base URL. deepl / google = vendor API key (fixed HTTPS endpoints, no custom URL). Pricing is external and not promised by the CMS.'],
                    ['key' => 'baseUrl', 'type' => 'string', 'label' => 'LibreTranslate base URL', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'LibreTranslate only. Production: HTTPS on CMS host via nginx to localhost (e.g. https://site.example/internal/translate). Without /translate suffix. Ignored for DeepL/Google.'],
                    ['key' => 'apiKey', 'type' => 'password', 'label' => 'LibreTranslate API key', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Optional LibreTranslate api_key. Encrypted at rest. Never returned to the frontend after save.'],
                    ['key' => 'deeplApiKey', 'type' => 'password', 'label' => 'DeepL API key', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Encrypted at rest. Keys ending in :fx use api-free.deepl.com; others use api.deepl.com. Never returned after save.'],
                    ['key' => 'googleApiKey', 'type' => 'password', 'label' => 'Google Translation API key', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Cloud Translation v2 API key. Encrypted at rest. Never returned after save. Endpoint is fixed to translation.googleapis.com.'],
                    ['key' => 'googleProjectId', 'type' => 'string', 'label' => 'Google Cloud project ID', 'default' => '', 'rules' => ['string', 'max:128'], 'help' => 'Optional. Stored for admin reference / later v3; the v2 API-key driver does not send service-account JSON.'],
                    ['key' => 'fallbackEnabled', 'type' => 'bool', 'label' => 'Enable explicit failover', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = never switch providers. On = if the primary is unavailable or rate-limited, try the fallback. Auth failures never fail over. Sends the same selected text to the second vendor.'],
                    ['key' => 'fallbackProvider', 'type' => 'enum', 'label' => 'Fallback provider', 'default' => 'none', 'options' => ['none', 'libretranslate', 'deepl', 'google'], 'rules' => ['required', 'in:none,libretranslate,deepl,google'], 'help' => 'Used only when failover is enabled and differs from the primary. none = no fallback.'],
                    ['key' => 'dailyCharLimit', 'type' => 'int', 'label' => 'Daily character quota', 'default' => 0, 'rules' => ['int', 'min:0', 'max:5000000'], 'help' => '0 = unlimited (administrator policy). Counted on source characters sent to the provider.'],
                    ['key' => 'overwriteExisting', 'type' => 'bool', 'label' => 'Overwrite existing locales', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = Translate missing only. On = filled locales can be replaced by a reviewed proposal (still as draft).'],
                    ['key' => 'protectShortcodeBlocks', 'type' => 'bool', 'label' => 'Protect paired shortcode blocks', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = translate inner shortcode text; opening/closing tags stay protected. On = entire [tag …]…[/tag] blocks are not sent to the provider (useful for code-heavy articles).'],
                    ['key' => 'timeoutSeconds', 'type' => 'int', 'label' => 'Provider timeout (seconds)', 'default' => 15, 'rules' => ['required', 'int', 'min:3', 'max:60']],
                ],
            ],
            'agent' => [
                'label' => 'CMS AI assistant',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Enable CMS AI assistant', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = zero outbound traffic. On = the editor can request a proposal. Apply is a separate confirmed write. The agent never publishes.'],
                    ['key' => 'provider', 'type' => 'enum', 'label' => 'LLM provider', 'default' => 'none', 'options' => ['none', 'ollama', 'openai_compatible'], 'rules' => ['required', 'in:none,ollama,openai_compatible'], 'help' => 'none = no model. ollama / openai_compatible = OpenAI-compatible /v1/chat/completions on your allow-listed URL. Pricing is external and not promised.'],
                    ['key' => 'baseUrl', 'type' => 'string', 'label' => 'Provider base URL', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'Production: HTTPS on your CMS host via nginx proxy to localhost Ollama (e.g. https://site.example/internal/llm — no /v1). Dev may use http://127.0.0.1:11434. Must pass OutboundUrlGuard.'],
                    ['key' => 'apiKey', 'type' => 'password', 'label' => 'Provider API key', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Optional Bearer token. Encrypted at rest. Never returned after save.'],
                    ['key' => 'model', 'type' => 'string', 'label' => 'Model name', 'default' => '', 'rules' => ['string', 'max:128'], 'help' => 'Provider model id (e.g. llama3.2). Empty = provider default.'],
                    ['key' => 'maxTokensPerRun', 'type' => 'int', 'label' => 'Max tokens per run', 'default' => 4000, 'rules' => ['required', 'int', 'min:256', 'max:32000']],
                    ['key' => 'maxToolSteps', 'type' => 'int', 'label' => 'Max tool steps', 'default' => 6, 'rules' => ['required', 'int', 'min:1', 'max:12']],
                    ['key' => 'dailyTokenLimit', 'type' => 'int', 'label' => 'Daily token budget', 'default' => 0, 'rules' => ['int', 'min:0', 'max:2000000'], 'help' => '0 = unlimited (administrator policy). Counted on provider-reported tokens.'],
                    ['key' => 'allowedTools', 'type' => 'string', 'label' => 'Allowed tools', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'Comma-separated allow-list. Empty = no tools (enabling the agent grants nothing). Known: content.read, content.propose_patch, seo.suggest_meta, content.suggest_tags, content.suggest_categories, newsletter.suggest_snippet, media.suggest_alt, comments.summarize, translation.translate.'],
                    ['key' => 'proposalTtlMinutes', 'type' => 'int', 'label' => 'Proposal TTL (minutes)', 'default' => 60, 'rules' => ['required', 'int', 'min:5', 'max:1440']],
                    ['key' => 'timeoutSeconds', 'type' => 'int', 'label' => 'Provider timeout (seconds)', 'default' => 30, 'rules' => ['required', 'int', 'min:5', 'max:120']],
                ],
            ],
            'agentPublicChat' => [
                'label' => 'Public AI chat',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Show public chat widget', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = the shortcode renders nothing and POST /api/public/ai-chat/* returns 503. No visitor text is sent to a model.'],
                    ['key' => 'widgetTitle', 'type' => 'string', 'label' => 'Widget title', 'default' => '', 'rules' => ['string', 'max:80'], 'help' => 'Shown on [widget type="ai-chat" /]. Empty uses the translated default.'],
                    ['key' => 'welcomeMessage', 'type' => 'string', 'label' => 'Welcome message', 'default' => '', 'rules' => ['string', 'max:400'], 'help' => 'First line in the widget. Empty uses the translated default.'],
                    ['key' => 'provider', 'type' => 'enum', 'label' => 'Answer mode', 'default' => 'none', 'options' => ['none', 'shared'], 'rules' => ['required', 'in:none,shared'], 'help' => 'none = published excerpts and the FAQ lines only. shared = the CMS AI assistant model, with no admin tools. The assistant must already be enabled.'],
                    ['key' => 'dailyMessageLimit', 'type' => 'int', 'label' => 'Daily message budget', 'default' => 200, 'rules' => ['int', 'min:0', 'max:100000'], 'help' => '0 = no daily cap. Counts visitor questions and desk handoffs for the UTC day. Full transcripts are not stored.'],
                    ['key' => 'maxMessagesPerSession', 'type' => 'int', 'label' => 'Messages per browser session', 'default' => 20, 'rules' => ['required', 'int', 'min:1', 'max:100']],
                    ['key' => 'allowHandoffToDesk', 'type' => 'bool', 'label' => 'Allow handoff to Messages', 'default' => true, 'rules' => ['bool'], 'help' => 'On = the visitor can leave the question on the existing message desk. Off = no desk write.'],
                    ['key' => 'leadCapture', 'type' => 'enum', 'label' => 'Email on handoff', 'default' => 'none', 'options' => ['none', 'optional_email', 'required_email'], 'rules' => ['required', 'in:none,optional_email,required_email'], 'help' => 'none = desk row uses a placeholder address. optional_email = store a valid address when the visitor types one. required_email = handoff needs a valid address.'],
                    ['key' => 'faq', 'type' => 'string', 'label' => 'Static FAQ lines', 'default' => '', 'rules' => ['string', 'max:4000'], 'help' => 'One pair per line: question | answer. Matched before published pages and before any model call.'],
                ],
            ],
            'navigationUi' => [
                'label' => 'Navigácia (UI)',
                'fields' => [
                    ['key' => 'defaultPreviewScale', 'type' => 'int', 'label' => 'Predvolená mierka hover náhľadu (×10)', 'default' => 15, 'rules' => ['required', 'int', 'min:10', 'max:30'], 'help' => 'Hodnota 15 = mierka 1.5×. It.56.'],
                    ['key' => 'maxTooltipWidthPx', 'type' => 'int', 'label' => 'Max. šírka tooltipu (px)', 'default' => 280, 'rules' => ['required', 'int', 'min:160', 'max:480'], 'help' => 'Obmedzenie šírky hover náhľadu v menu.'],
                    ['key' => 'enableHoverAnimations', 'type' => 'bool', 'label' => 'Animácie hover náhľadu', 'default' => true, 'rules' => ['bool'], 'help' => 'Respektuje prefers-reduced-motion — pri vypnutí animácií sa zobrazí statický náhľad.'],
                ],
            ],
            'navigation' => [
                'label' => 'Navigácia (layout)',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'placement', 'type' => 'enum', 'label' => 'Umiestnenie menu', 'default' => 'top', 'options' => ['top', 'side', 'both'], 'rules' => ['required', 'in:top,side,both'], 'help' => 'horné menu, bočný strom alebo oboje (desktop).'],
                    ['key' => 'sideBreakpoint', 'type' => 'enum', 'label' => 'Breakpoint bočného menu', 'default' => 'lg', 'options' => ['sm', 'md', 'lg', 'xl'], 'rules' => ['required', 'in:sm,md,lg,xl'], 'help' => 'Pod touto šírkou sa bočné menu skryje (mobilný drawer ostáva v hornom paneli).'],
                    ['key' => 'expandAnimation', 'type' => 'bool', 'label' => 'Animácia rozbaľovania', 'default' => true, 'rules' => ['bool'], 'help' => 'Cascade expand v bočnom menu. Respektuje prefers-reduced-motion.'],
                    ['key' => 'maxDepth', 'type' => 'int', 'label' => 'Max. hĺbka menu', 'default' => 3, 'rules' => ['required', 'int', 'min:3', 'max:4'], 'help' => 'SUPER_ADMIN môže povoliť 4. úroveň; inak max. 3. Pri zapnutom sekundárnom menu ostáva horné menu primárne — bočný stĺpec si sekundárne menu vezme pre seba, aby sa položky neduplikovali.'],
                ],
            ],
            'secondaryNav' => [
                'label' => 'Sekundárne menu (katalóg)',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Zapnúť sekundárne menu', 'default' => false, 'rules' => ['bool'], 'help' => 'Samostatný strom (kategória → podkategória → položka). Nezobrazuje tie isté odkazy ako horné menu.'],
                    ['key' => 'maxDepth', 'type' => 'int', 'label' => 'Max. úroveň', 'default' => 3, 'rules' => ['required', 'int', 'min:1', 'max:6'], 'help' => '1–6 úrovní. Napr. náradie → podkategória → produkt.'],
                    ['key' => 'side', 'type' => 'enum', 'label' => 'Umiestnenie', 'default' => 'left', 'options' => ['left', 'right'], 'rules' => ['required', 'in:left,right'], 'help' => 'Ľavý alebo pravý stĺpec vedľa obsahu. Na mobile je v hamburgeri pod hlavným menu.'],
                    ['key' => 'position', 'type' => 'enum', 'label' => 'Pri scrollovaní', 'default' => 'scroll', 'options' => ['scroll', 'sticky'], 'rules' => ['required', 'in:scroll,sticky'], 'help' => 'scroll = ide so stránkou; sticky = ostane v zobrazení. Sticky vždy ukáže len otvorenú vetvu (akordeón).'],
                ],
            ],
            'smtp' => [
                'label' => 'Email / SMTP',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Enable SMTP', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = systém odosiela e-maily (OTP, notifikácie, kontakt). Vypnuté = odosielanie vypnuté.'],
                    ['key' => 'host', 'type' => 'string', 'label' => 'SMTP host', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'port', 'type' => 'int', 'label' => 'SMTP port', 'default' => 587, 'rules' => ['int', 'min:1', 'max:65535']],
                    ['key' => 'encryption', 'type' => 'enum', 'label' => 'Encryption', 'default' => 'tls', 'options' => ['none', 'tls', 'ssl'], 'rules' => ['in:none,tls,ssl']],
                    ['key' => 'username', 'type' => 'string', 'label' => 'SMTP username', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'password', 'type' => 'password', 'label' => 'SMTP password', 'default' => '', 'rules' => ['string', 'max:255'], 'help' => 'Stored in settings.json; never exposed via public API.'],
                    ['key' => 'fromEmail', 'type' => 'email', 'label' => 'From email', 'default' => '', 'rules' => ['email', 'max:255']],
                    ['key' => 'fromName', 'type' => 'string', 'label' => 'From name', 'default' => 'PaginiumCMS', 'rules' => ['string', 'max:120']],
                ],
            ],
            'imap' => [
                'label' => 'Email / IMAP',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Zapnúť IMAP schránku', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = prihlásení operátori čítajú poštu @doména-webu. Vypnuté = Mail modul je tichý. Gmail a cudzie domény sú zakázané.'],
                    ['key' => 'allowedDomain', 'type' => 'string', 'label' => 'Doména schránok', 'default' => '', 'rules' => ['string', 'max:255'], 'help' => 'Verejná doména pošty, napr. webland.fun. Povinné, keď URL webu je LAN IP (192.168.x). Nie Gmail.'],
                    ['key' => 'host', 'type' => 'string', 'label' => 'IMAP host', 'default' => '', 'rules' => ['string', 'max:255'], 'help' => 'Len host na doméne webu, napr. mail.example.com. Nie Gmail.'],
                    ['key' => 'port', 'type' => 'int', 'label' => 'IMAP port', 'default' => 993, 'rules' => ['int', 'min:1', 'max:65535']],
                    ['key' => 'encryption', 'type' => 'enum', 'label' => 'Šifrovanie', 'default' => 'ssl', 'options' => ['none', 'tls', 'ssl'], 'rules' => ['in:none,tls,ssl']],
                    ['key' => 'spamFolder', 'type' => 'string', 'label' => 'Priečinok spamu', 'default' => 'Junk', 'rules' => ['string', 'max:40'], 'help' => 'Názov serverového priečinka Junk/Spam. Správy sa tam presúvajú, neukladajú sa do data/.'],
                    ['key' => 'listLimit', 'type' => 'int', 'label' => 'Počet správ zo servera', 'default' => 40, 'rules' => ['int', 'min:10', 'max:500'], 'help' => 'Koľko najnovších správ načíta IMAP klient v každom priečinku (10–500). Stránkovanie v UI je len v rámci tohto okna.'],
                    ['key' => 'appendSentOnSend', 'type' => 'bool', 'label' => 'Append copy to Sent (IMAP)', 'default' => true, 'rules' => ['bool'], 'help' => 'When enabled, outbound mail is appended to the server Sent folder after SMTP (slower). When disabled, only SMTP runs and a local copy is kept if needed.'],
                ],
            ],
            'notifications' => [
                'label' => 'Toast notifications',
                'fields' => [
                    ['key' => 'toastEnabled', 'type' => 'bool', 'label' => 'Enable toast notifications', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = krátke hlášky pri ukladaní a chybách v admin rozhraní. Vypnuté = bez toastov.'],
                    ['key' => 'toastPosition', 'type' => 'enum', 'label' => 'Toast position', 'default' => 'top-right', 'options' => ['top-right', 'top-left', 'bottom-right', 'bottom-left'], 'rules' => ['required', 'in:top-right,top-left,bottom-right,bottom-left']],
                    ['key' => 'toastDuration', 'type' => 'int', 'label' => 'Default duration (ms)', 'default' => 3000, 'rules' => ['required', 'int', 'min:1000', 'max:30000']],
                    ['key' => 'toastDebugMode', 'type' => 'bool', 'label' => 'Debug mode (longer toasts, console log)', 'default' => false, 'rules' => ['bool'], 'help' => 'Useful when developing modules, code editor, and content workflows.'],
                ],
            ],
            'connectors' => [
                'label' => 'Notification connectors',
                'fields' => [
                    ['key' => 'emailEnabled', 'type' => 'bool', 'label' => 'Email channel (SMTP)', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = incidenty a reporty môžu ísť e-mailom (vyžaduje zapnuté SMTP). Vypnuté = kanál e-mail sa nepoužije.'],
                    ['key' => 'ntfyEnabled', 'type' => 'bool', 'label' => 'Enable ntfy', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = push notifikácie cez ntfy. Vypnuté = kanál ntfy vypnutý.'],
                    ['key' => 'ntfyServer', 'type' => 'url', 'label' => 'ntfy server URL', 'default' => 'https://ntfy.sh', 'rules' => ['url', 'max:255']],
                    ['key' => 'ntfyTopic', 'type' => 'string', 'label' => 'ntfy topic', 'default' => '', 'rules' => ['string', 'max:120']],
                    ['key' => 'ntfyAuthMode', 'type' => 'enum', 'label' => 'ntfy authentication', 'default' => 'none', 'options' => ['none', 'token', 'basic'], 'rules' => ['required', 'in:none,token,basic'], 'help' => 'Use token for ntfy.sh ACL topics or Basic for self-hosted instances.'],
                    ['key' => 'ntfyAccessToken', 'type' => 'password', 'label' => 'ntfy access token', 'default' => '', 'rules' => ['string', 'max:512']],
                    ['key' => 'ntfyUsername', 'type' => 'string', 'label' => 'ntfy username (Basic auth)', 'default' => '', 'rules' => ['string', 'max:120']],
                    ['key' => 'ntfyPassword', 'type' => 'password', 'label' => 'ntfy password (Basic auth)', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'discordEnabled', 'type' => 'bool', 'label' => 'Enable Discord webhook', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = incidenty sa posielajú na Discord webhook. Vypnuté = webhook sa nevolá.'],
                    ['key' => 'discordWebhookUrl', 'type' => 'url', 'label' => 'Discord webhook URL', 'default' => '', 'rules' => ['url', 'max:512']],
                    ['key' => 'telegramEnabled', 'type' => 'bool', 'label' => 'Enable Telegram bot', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = incidenty do Telegram chatu. Vypnuté = bot sa nepoužije.'],
                    ['key' => 'telegramBotToken', 'type' => 'password', 'label' => 'Telegram bot token', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'telegramChatId', 'type' => 'string', 'label' => 'Telegram chat ID', 'default' => '', 'rules' => ['string', 'max:64']],
                    ['key' => 'webhookEnabled', 'type' => 'bool', 'label' => 'Enable generic webhook', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = incidenty na vlastný HTTP webhook. Vypnuté = webhook vypnutý.'],
                    ['key' => 'webhookUrl', 'type' => 'url', 'label' => 'Webhook URL', 'default' => '', 'rules' => ['url', 'max:512']],
                    ['key' => 'webhookSecret', 'type' => 'password', 'label' => 'Webhook secret (optional)', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'webhookAuthHeader', 'type' => 'string', 'label' => 'Webhook auth header name', 'default' => 'X-Webhook-Secret', 'rules' => ['string', 'max:120'], 'help' => 'HTTP header used to send webhookSecret when set.'],
                ],
            ],
            'monitoring' => [
                'label' => 'Monitoring & incidents',
                'fields' => [
                    ['key' => 'alertsEnabled', 'type' => 'bool', 'label' => 'Enable incident alerts', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = systém posiela alerty pri incidentoch cez zapnuté kanály. Vypnuté = žiadne automatické alerty.'],
                    ['key' => 'alertEmail', 'type' => 'email', 'label' => 'Fallback alert email', 'default' => '', 'rules' => ['email', 'max:255'], 'help' => 'Used when connectors are off; defaults to admin email.'],
                    ['key' => 'notifyFailedLogin', 'type' => 'bool', 'label' => 'Alert on failed login', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = upozornenie pri neúspešnom prihlásení. Vypnuté = udalosť sa nehlási.'],
                    ['key' => 'notifySecurityIncident', 'type' => 'bool', 'label' => 'Alert on security audit events', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = upozornenie pri bezpečnostných audit udalostiach. Vypnuté = neposiela sa.'],
                    ['key' => 'notifyTrafficSpike', 'type' => 'bool', 'label' => 'Alert on traffic spike', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = alert pri prekročení prahu návštevnosti. Vypnuté = traffic spike sa ignoruje.'],
                    ['key' => 'trafficSpikeThreshold', 'type' => 'int', 'label' => 'Traffic spike threshold (visits/hour)', 'default' => 500, 'rules' => ['int', 'min:10', 'max:100000']],
                    ['key' => 'minSeverity', 'type' => 'enum', 'label' => 'Minimum audit severity', 'default' => 'warning', 'options' => ['info', 'warning', 'error', 'critical'], 'rules' => ['required', 'in:info,warning,error,critical']],
                    ['key' => 'reportsEnabled', 'type' => 'bool', 'label' => 'Enable scheduled monitoring reports', 'default' => false, 'rules' => ['bool'], 'help' => 'Requires cron: php backend/bin/console monitoring:run-schedule'],
                    ['key' => 'reportInterval', 'type' => 'enum', 'label' => 'Report interval', 'default' => 'day', 'options' => ['hour', 'day', 'week'], 'rules' => ['required', 'in:hour,day,week']],
                    ['key' => 'reportTime', 'type' => 'string', 'label' => 'Send time (HH:MM)', 'default' => '08:00', 'rules' => ['required', 'string', 'max:5'], 'help' => 'Used for daily and weekly reports (site timezone).'],
                    ['key' => 'reportWeekday', 'type' => 'enum', 'label' => 'Weekly report day', 'default' => 'mon', 'options' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], 'rules' => ['required', 'in:mon,tue,wed,thu,fri,sat,sun']],
                    ['key' => 'reportMinute', 'type' => 'int', 'label' => 'Hourly report minute (0–59)', 'default' => 0, 'rules' => ['int', 'min:0', 'max:59'], 'help' => 'For hourly interval – minute past each hour.'],
                    ['key' => 'reportConnector', 'type' => 'enum', 'label' => 'Report connector', 'default' => 'email', 'options' => ['email', 'ntfy', 'discord', 'telegram', 'webhook', 'all'], 'rules' => ['required', 'in:email,ntfy,discord,telegram,webhook,all']],
                    ['key' => 'reportIncludeAnalytics', 'type' => 'bool', 'label' => 'Report: analytics stats', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = report obsahuje štatistiky návštevnosti. Vypnuté = bez analytiky.'],
                    ['key' => 'reportIncludeHealth', 'type' => 'bool', 'label' => 'Report: system health', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = report obsahuje stav zdravia systému. Vypnuté = bez health sekcie.'],
                    ['key' => 'reportIncludeFlatFile', 'type' => 'bool', 'label' => 'Report: flat-file counts', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = report obsahuje počty stránok/článkov. Vypnuté = bez štatistík obsahu.'],
                    ['key' => 'notifyLogErrors', 'type' => 'bool', 'label' => 'Alert on log ERROR/CRITICAL', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = ERROR/CRITICAL v logu spustí alert. Vypnuté = chyby v logu sa nehlásia.'],
                    ['key' => 'notifyLogWarnings', 'type' => 'bool', 'label' => 'Alert on log WARNING', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = WARNING v logu spustí alert. Vypnuté = varovania sa nehlásia.'],
                    ['key' => 'logIncidentConnector', 'type' => 'enum', 'label' => 'Log incident connector', 'default' => 'all', 'options' => ['email', 'ntfy', 'discord', 'telegram', 'webhook', 'all'], 'rules' => ['required', 'in:email,ntfy,discord,telegram,webhook,all']],
                    ['key' => 'contentPublishNotifyEnabled', 'type' => 'bool', 'label' => 'Alert on content publish', 'default' => false, 'rules' => ['bool'], 'help' => 'Enabled = admin notification when pages/articles are published via connector below. Does not require incident alerts master switch.'],
                    ['key' => 'contentPublishConnector', 'type' => 'enum', 'label' => 'Content publish connector', 'default' => 'email', 'options' => ['email', 'ntfy', 'discord', 'telegram', 'webhook', 'all'], 'rules' => ['required', 'in:email,ntfy,discord,telegram,webhook,all']],
                    ['key' => 'contentPublishOnScheduled', 'type' => 'bool', 'label' => 'Notify on scheduled publish success', 'default' => true, 'rules' => ['bool'], 'help' => 'When cron publishes due scheduled pages/articles.'],
                    ['key' => 'contentPublishOnManual', 'type' => 'bool', 'label' => 'Notify on manual publish', 'default' => false, 'rules' => ['bool'], 'help' => 'When an editor sets status to published in admin.'],
                    ['key' => 'contentPublishOnSkipped', 'type' => 'bool', 'label' => 'Notify when scheduled publish is blocked', 'default' => false, 'rules' => ['bool'], 'help' => 'OTP not approved, save failure, missing schedule, or archived item in scheduler run.'],
                ],
            ],
            'analytics' => [
                'label' => 'Analytika',
                'fields' => [
                    ['key' => 'retentionDays', 'type' => 'int', 'label' => 'Retencia analytických dát (dni)', 'default' => 90, 'rules' => ['required', 'int', 'min:7', 'max:365'], 'help' => 'Staršie visit/daily/visitor súbory sa automaticky mažú schedulerom (maintenance.cleanup).'],
                ],
            ],
            'scheduler' => [
                'label' => 'Job scheduler',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Enable job scheduler', 'default' => true, 'rules' => ['bool'], 'help' => 'Master switch for scheduler:run CLI. Individual jobs can still be toggled in Plánovač.'],
                    ['key' => 'retainRuns', 'type' => 'int', 'label' => 'Retain run history entries', 'default' => 200, 'rules' => ['int', 'min:50', 'max:500']],
                    ['key' => 'newsAutoArchiveEnabled', 'type' => 'bool', 'label' => 'Auto-archive News articles', 'default' => true, 'rules' => ['bool'], 'help' => 'Daily job moves published articles in category News to Archive after retention days (still public, hidden from latest/popular widgets).'],
                    ['key' => 'newsRetentionDaysDefault', 'type' => 'int', 'label' => 'News retention (days, default)', 'default' => 21, 'rules' => ['int', 'min:1', 'max:45'], 'help' => 'Per-article override in editor (max 45). Counted from article date / publish date.'],
                ],
            ],
            'codePolicy' => [
                'label' => 'Code policy',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Enable code policy checks (core)', 'default' => true, 'rules' => ['bool'], 'help' => 'Core Code Editor writes. Untrusted paths (plugins, themes, layout shortcodes, Monaco validateUntrusted) are ALWAYS checked even when this is off.'],
                    ['key' => 'strictMode', 'type' => 'bool', 'label' => 'Strict extension namespace rules', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = prísnejšie namespaces pre Extensions. Untrusted PHP vždy vyžaduje strict_types.'],
                    ['key' => 'maxFileSizeKb', 'type' => 'int', 'label' => 'Max file size (KB)', 'default' => 512, 'rules' => ['required', 'int', 'min:16', 'max:4096']],
                    ['key' => 'untrustedMaxFileSizeKb', 'type' => 'int', 'label' => 'Max untrusted file size (KB)', 'default' => 256, 'rules' => ['required', 'int', 'min:16', 'max:1024'], 'help' => 'Cap for plugins/themes/layout shortcode artifacts (cannot exceed maxFileSizeKb).'],
                    ['key' => 'forbiddenPhpFunctions', 'type' => 'text', 'label' => 'Forbidden PHP functions', 'default' => 'eval,exec,shell_exec,system,passthru,proc_open,popen,assert,create_function', 'rules' => ['string', 'max:2000'], 'help' => 'Comma-separated list scanned before save. Untrusted trees also block include/require/unserialize/extract/call_user_func* and indirect calls ($fn(), $$, array_map(\'system\')).'],
                ],
            ],
            'teamChat' => [
                'label' => 'Team chat history',
                'fields' => [
                    ['key' => 'retentionDays', 'type' => 'int', 'label' => 'Keep messages (days)', 'default' => 30, 'rules' => ['required', 'int', 'min:1', 'max:365'], 'help' => 'Older messages are deleted from disk during prune (export before lowering). Default 30 days.'],
                    ['key' => 'maxStoredMessages', 'type' => 'int', 'label' => 'Max messages per room', 'default' => 800, 'rules' => ['required', 'int', 'min:100', 'max:5000'], 'help' => 'Hard cap per team room after retention. Oldest entries drop first.'],
                    ['key' => 'liveWindowMessages', 'type' => 'int', 'label' => 'Live window in UI', 'default' => 80, 'rules' => ['required', 'int', 'min:20', 'max:500'], 'help' => 'How many newest messages load in /team-chat. Search and export use the full retained history.'],
                    ['key' => 'searchMaxResults', 'type' => 'int', 'label' => 'Search result limit', 'default' => 100, 'rules' => ['required', 'int', 'min:10', 'max:500'], 'help' => 'Max matches returned by GET …/search?q=… per request.'],
                    ['key' => 'topicIdleHours', 'type' => 'int', 'label' => 'Topic idle auto-close (hours)', 'default' => 72, 'rules' => ['required', 'int', 'min:1', 'max:720'], 'help' => 'Open team-chat topics with no new message for this long are archived automatically. Leaders can still archive sooner.'],
                ],
            ],
            'playground' => [
                'label' => 'Component playground',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Enable Sandpack playground', 'default' => false, 'rules' => ['bool'], 'help' => 'SUPER_ADMIN only. Off in DEMO_MODE. Enabling adds CodeSandbox CDN hosts to admin CSP so the live preview iframe can load. Preview code is untrusted and never runs on PHP.'],
                    ['key' => 'template', 'type' => 'enum', 'label' => 'Default playground template', 'default' => 'react-ts', 'options' => ['react-ts', 'vanilla', 'vue'], 'rules' => ['required', 'in:react-ts,vanilla,vue'], 'help' => 'Allow-listed Sandpack templates only. No arbitrary npm search.'],
                    ['key' => 'enabledPacks', 'type' => 'string', 'label' => 'Enabled component packs', 'default' => 'paginium-starter', 'rules' => ['string', 'max:500'], 'help' => 'Comma-separated pack IDs from the bundled/imported registry. Toggle modules here — this is not npm install on the server.'],
                    ['key' => 'gitRepoUrl', 'type' => 'string', 'label' => 'Private pack Git URL', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'HTTPS GitHub/GitLab repo or a direct .zip URL. Import is an explicit admin action — never a background pull. Must pass OutboundUrlGuard.'],
                    ['key' => 'gitRef', 'type' => 'string', 'label' => 'Pack Git ref', 'default' => 'main', 'rules' => ['string', 'max:200'], 'help' => 'Branch, tag, or commit pin. No auto-update cron.'],
                    ['key' => 'gitToken', 'type' => 'password', 'label' => 'Pack Git token', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Optional deploy token for a private repo. Encrypted at rest. Never returned after save. Not used for silent pulls.'],
                ],
            ],
            'engine' => [
                'label' => 'Hybrid Engine',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'deploymentMode', 'type' => 'enum', 'label' => 'Deployment mode', 'default' => 'classic', 'options' => ['classic', 'hybrid', 'git_headless'], 'rules' => ['required', 'in:classic'], 'help' => 'only Classic is active. Hybrid and Git headless appear as not installed.'],
                    ['key' => 'storageDriver', 'type' => 'enum', 'label' => 'Storage driver', 'default' => 'local', 'options' => ['local'], 'rules' => ['required', 'in:local'], 'help' => 'Local flat-file driver (default). Remote drivers require later iterations.'],
                    ['key' => 'schemaValidationEnabled', 'type' => 'bool', 'label' => 'Enable JSON Schema validation', 'default' => true, 'rules' => ['bool'], 'help' => 'When enabled, admin JSON documents are validated against registered schemas before write.'],
                    ['key' => 'capabilityProbeEnabled', 'type' => 'bool', 'label' => 'Enable capability probe', 'default' => true, 'rules' => ['bool'], 'help' => 'Expose engine capability diagnostics in admin settings.'],
                    ['key' => 'cacheDriver', 'type' => 'enum', 'label' => 'Cache driver', 'default' => 'auto', 'options' => ['auto', 'memory', 'file', 'redis'], 'rules' => ['required', 'in:auto,memory,file,redis'], 'help' => 'auto = memory + Redis when REDIS_HOST/engine.redisHost is reachable, else memory + file. redis = require Redis (falls back to file if down). Derived cache only — never SSOT.'],
                    ['key' => 'cacheDefaultTtlSeconds', 'type' => 'int', 'label' => 'Default cache TTL (seconds)', 'default' => 300, 'rules' => ['required', 'int', 'min:60', 'max:86400']],
                    ['key' => 'redisHost', 'type' => 'string', 'label' => 'Redis host', 'default' => '', 'rules' => ['string', 'max:255'], 'help' => 'Empty = use REDIS_HOST from PHP env (Docker service name redis).'],
                    ['key' => 'redisPort', 'type' => 'int', 'label' => 'Redis port', 'default' => 6379, 'rules' => ['required', 'int', 'min:1', 'max:65535']],
                    ['key' => 'redisPassword', 'type' => 'password', 'label' => 'Redis password', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Optional. Encrypted at rest. REDIS_PASSWORD env overrides for container deploy.'],
                    ['key' => 'redisDatabase', 'type' => 'int', 'label' => 'Redis database index', 'default' => 0, 'rules' => ['required', 'int', 'min:0', 'max:15']],
                    ['key' => 'redisKeyPrefix', 'type' => 'string', 'label' => 'Redis key prefix', 'default' => 'paginium:', 'rules' => ['required', 'string', 'max:64'], 'help' => 'Namespace for all cache keys on shared Redis instances.'],
                    ['key' => 'queryIndexDriver', 'type' => 'enum', 'label' => 'Content query index driver', 'default' => 'json', 'options' => ['json', 'sqlite'], 'rules' => ['required', 'in:json,sqlite'], 'help' => 'json = content.json (default). sqlite = optional derived index (It.92); switching to sqlite requires a successful probe/rebuild.'],
                    ['key' => 'queryIndexAdviseEnabled', 'type' => 'bool', 'label' => 'Advise SQLite query index from Performance Guard', 'default' => true, 'rules' => ['bool'], 'help' => 'When Guard sees heavy catalog latency, suggest enabling sqlite driver. Never auto-enables.'],
                    ['key' => 'queryIndexAdviseMinEntries', 'type' => 'int', 'label' => 'Query index advise: min catalog entries', 'default' => 2000, 'rules' => ['required', 'int', 'min:100', 'max:1000000']],
                    ['key' => 'queryIndexAdviseListP95Ms', 'type' => 'int', 'label' => 'Query index advise: list p95 threshold (ms)', 'default' => 0, 'rules' => ['required', 'int', 'min:0', 'max:60000'], 'help' => '0 = use Performance Guard latency warning threshold.'],
                    ['key' => 'queryIndexRuntimeWatchEnabled', 'type' => 'bool', 'label' => 'Watch SQLite query index at runtime', 'default' => true, 'rules' => ['bool'], 'help' => 'When driver is sqlite, detect missing/corrupt index and send throttled monitoring alerts. Catalog still falls back to JSON.'],
                    ['key' => 'queryIndexAutoFallbackOnFailure', 'type' => 'bool', 'label' => 'Auto-revert driver to JSON on SQLite failure', 'default' => false, 'rules' => ['bool'], 'help' => 'Off = alert only (site keeps serving via JSON). On = also set queryIndexDriver back to json after an incident.'],
                    ['key' => 'queryIndexFailureAlertCooldownSeconds', 'type' => 'int', 'label' => 'SQLite index alert cooldown (seconds)', 'default' => 900, 'rules' => ['required', 'int', 'min:60', 'max:86400']],
                    ['key' => 'httpValidatorsEnabled', 'type' => 'bool', 'label' => 'Enable HTTP ETag / Last-Modified', 'default' => true, 'rules' => ['bool'], 'help' => 'Conditional requests on safe public GET endpoints (e.g. /api/settings/public).'],
                    ['key' => 'renderMode', 'type' => 'enum', 'label' => 'Public render mode', 'default' => 'dynamic', 'options' => ['dynamic', 'hybrid', 'static'], 'rules' => ['required', 'in:dynamic,hybrid,static'], 'help' => 'dynamic = React SPA + API only. hybrid/static = compile published HTML into storage/app/static/ and serve it at /static-html/{pages|blog}/{slug} (nginx snippet maps pretty URLs). /admin and /api stay dynamic. Save, Build, Git publish stay separate.'],
                    ['key' => 'gitEnabled', 'type' => 'bool', 'label' => 'Enable Git publish distribution', 'default' => false, 'rules' => ['bool'], 'help' => 'Git is distribution only; SSOT stays on disk. Default off (Classic).'],
                    ['key' => 'gitPublishStrategy', 'type' => 'enum', 'label' => 'Git publish strategy', 'default' => 'disabled', 'options' => ['disabled', 'immediate', 'queued'], 'rules' => ['required', 'in:disabled,immediate,queued'], 'help' => 'disabled = no Git calls; immediate = commit per content write; queued = batch release commit.'],
                    ['key' => 'gitPublisher', 'type' => 'enum', 'label' => 'Git publisher driver', 'default' => 'local', 'options' => ['local', 'github_api'], 'rules' => ['required', 'in:local,github_api'], 'help' => 'local = server git binary. github_api = Contents/Git Data API (token + owner/name).'],
                    ['key' => 'gitGithubRepository', 'type' => 'string', 'label' => 'GitHub repository (owner/name)', 'default' => '', 'rules' => ['string', 'max:200'], 'help' => 'Required for github_api. Example: acme/site-content. Validated as owner/name only.'],
                    ['key' => 'gitGithubToken', 'type' => 'password', 'label' => 'GitHub publish token', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Fine-grained or classic token with contents:write on the publish repository. Encrypted at rest. Never returned to the frontend after save.'],
                    ['key' => 'gitRepositoryPath', 'type' => 'text', 'label' => 'Git repository path', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'Absolute server path to a Git working tree containing pages/ and blog/ content. Never exposed to the frontend. Used by the local publisher.'],
                    ['key' => 'gitRemote', 'type' => 'string', 'label' => 'Git remote name', 'default' => 'origin', 'rules' => ['string', 'max:100'], 'help' => 'Allow-listed remote name (e.g. origin).'],
                    ['key' => 'gitBranch', 'type' => 'string', 'label' => 'Git branch', 'default' => 'main', 'rules' => ['string', 'max:100'], 'help' => 'Allow-listed branch name for optional push.'],
                    ['key' => 'gitPushEnabled', 'type' => 'bool', 'label' => 'Push after commit', 'default' => false, 'rules' => ['bool'], 'help' => 'When enabled, successful commits attempt git push to configured remote/branch.'],
                    ['key' => 'gitCommitMessageTemplate', 'type' => 'string', 'label' => 'Commit message template', 'default' => 'content: publish {count} change(s)', 'rules' => ['required', 'string', 'max:200'], 'help' => 'Use {count} placeholder for number of staged files.'],
                    ['key' => 'performanceGuardEnabled', 'type' => 'bool', 'label' => 'Enable Performance Guard (APM)', 'default' => false, 'rules' => ['bool'], 'help' => 'lightweight in-request latency and I/O sampling. Disabled by default.'],
                    ['key' => 'performanceGuardSampleRate', 'type' => 'float', 'label' => 'APM sample rate', 'default' => 1.0, 'rules' => ['number', 'min:0', 'max:1'], 'help' => '1.0 = every request when enabled; lower values reduce overhead.'],
                    ['key' => 'performanceGuardLatencyMsWarning', 'type' => 'int', 'label' => 'Latency warning (ms)', 'default' => 200, 'rules' => ['required', 'int', 'min:50', 'max:60000']],
                    ['key' => 'performanceGuardLatencyMsCritical', 'type' => 'int', 'label' => 'Latency critical (ms)', 'default' => 500, 'rules' => ['required', 'int', 'min:100', 'max:120000']],
                    ['key' => 'performanceGuardBreachCount', 'type' => 'int', 'label' => 'Breaches before incident', 'default' => 3, 'rules' => ['required', 'int', 'min:1', 'max:100']],
                    ['key' => 'performanceGuardWindowMinutes', 'type' => 'int', 'label' => 'Breach window (minutes)', 'default' => 10, 'rules' => ['required', 'int', 'min:1', 'max:1440']],
                    ['key' => 'performanceGuardRemediationMode', 'type' => 'enum', 'label' => 'Remediation mode', 'default' => 'suggest', 'options' => ['off', 'suggest', 'automatic'], 'rules' => ['required', 'in:off,suggest,automatic'], 'help' => 'suggest = incidents only; automatic = allow-listed cache purge after capability probe (never enables Redis).'],
                    ['key' => 'performanceGuardServerTiming', 'type' => 'bool', 'label' => 'Server-Timing header', 'default' => false, 'rules' => ['bool'], 'help' => 'expose sess-lock/storage/app phases in Server-Timing (also on when APP_DEBUG). Off by default in production.'],
                    ['key' => 'hostMetricsEnabled', 'type' => 'bool', 'label' => 'Enable host metrics snapshot', 'default' => false, 'rules' => ['bool'], 'help' => 'It.82d — enable Jobs → Host metrics snapshot, or run metrics:host-collect on the host. Writes data/metrics/host-latest.json. Off by default.'],
                    ['key' => 'hostMetricsMaxAgeSeconds', 'type' => 'int', 'label' => 'Host metrics max age (seconds)', 'default' => 600, 'rules' => ['required', 'int', 'min:60', 'max:86400'], 'help' => 'Dashboard/monitoring treat older snapshots as stale.'],
                    ['key' => 'hostMetricsIngestToken', 'type' => 'password', 'label' => 'Host metrics ingest token', 'default' => '', 'rules' => ['string', 'max:256'], 'help' => 'Required for POST /api/admin/metrics/host/ingest (localhost/private IP + X-Host-Metrics-Token). Encrypted at rest. Also usable by metrics:host-collect via direct file write without HTTP.'],
                    ['key' => 'adminLoadHintHostLoad1Min', 'type' => 'float', 'label' => 'Admin busy: 1-min load average ≥', 'default' => 0, 'rules' => ['number', 'min:0', 'max:999'], 'help' => 'It.100b — when host metrics snapshot is fresh and 1-min load ≥ this value, dashboard defers P2 fetches (0 = off). Example: 4.0 on a 4-vCPU VPS. Requires host metrics enabled.'],
                    ['key' => 'adminLoadHintActiveSessionsMin', 'type' => 'int', 'label' => 'Admin busy: active sessions ≥', 'default' => 0, 'rules' => ['int', 'min:0', 'max:500'], 'help' => 'It.100f — load-hint busy when this many authenticated admin sessions touched the instance recently (0 = off). Example: 4 for ≥3 operators with spare tabs.'],
                    ['key' => 'adminP2CacheCronOnly', 'type' => 'bool', 'label' => 'P2 cache: cron-only HTTP reads', 'default' => false, 'rules' => ['bool'], 'help' => 'It.100d — when enabled, P2 endpoints never rebuild overview cache on HTTP miss (serve warming placeholder + background/cron refresh). Requires admin-cache-warm cron.'],
                    ['key' => 'adminP3AdmissionWhenBusy', 'type' => 'bool', 'label' => 'Defer heavy exports when busy', 'default' => true, 'rules' => ['bool'], 'help' => 'It.100e — block or queue log/audit exports while load-hint is busy.'],
                    ['key' => 'adminP3RetryAfterSeconds', 'type' => 'int', 'label' => 'Busy export Retry-After (seconds)', 'default'  => 120, 'rules' => ['int', 'min:30', 'max:3600']],
                ],
            ],
            'comments' => [
                'label' => 'Komentáre',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Povoliť komentáre globálne', 'default' => true, 'rules' => ['bool'], 'help' => 'Vypnutím sa skryje formulár na celom webe (okrem článkov s vlastným prepínačom).'],
                    ['key' => 'requireApproval', 'type' => 'bool', 'label' => 'Globálne vyžadovať schválenie', 'default' => true, 'rules' => ['bool'], 'help' => 'Nové komentáre čakajú na schválenie v administrácii. Dá sa prepísať pri jednotlivom článku.'],
                    ['key' => 'allowGuestComments', 'type' => 'bool', 'label' => 'Povoliť komentáre od hostí', 'default' => true, 'rules' => ['bool'], 'help' => 'Neprihlásení návštevníci môžu pridávať komentáre. Dá sa prepísať pri jednotlivom článku.'],
                    ['key' => 'ratingEnabled', 'type' => 'bool', 'label' => 'Hodnotenie článku s komentárom', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = v diskusii je povinné hodnotenie 1–5 hviezdičiek spolu s komentárom. Vypnuté = len diskusia. Dá sa prepísať pri článku.'],
                    ['key' => 'maxLength', 'type' => 'int', 'label' => 'Max. dĺžka komentára', 'default' => 2000, 'rules' => ['required', 'int', 'min:50', 'max:5000']],
                    ['key' => 'spamHeuristicsEnabled', 'type' => 'bool', 'label' => 'Spam heuristika', 'default' => true, 'rules' => ['bool'], 'help' => 'Honeypot + skóre (linky, disposable e-mail, rýchlosť). Vypnutím zostáva len honeypot.'],
                    ['key' => 'spamMaxLinks', 'type' => 'int', 'label' => 'Spam: max. linkov v texte', 'default' => 2, 'rules' => ['int', 'min:0', 'max:20']],
                    ['key' => 'spamVelocityMaxPerHour', 'type' => 'int', 'label' => 'Spam: max. komentárov / IP / hod', 'default' => 5, 'rules' => ['int', 'min:1', 'max:100']],
                    ['key' => 'spamQuarantineThreshold', 'type' => 'int', 'label' => 'Spam: hranica karantény (skóre)', 'default' => 50, 'rules' => ['int', 'min:1', 'max:200']],
                    ['key' => 'spamRejectThreshold', 'type' => 'int', 'label' => 'Spam: hranica odmietnutia (skóre)', 'default' => 80, 'rules' => ['int', 'min:2', 'max:300']],
                ],
            ],
            'maintenance' => [
                'label' => 'Režim údržby',
                'fields' => [
                    ['key' => 'mode', 'type' => 'enum', 'label' => 'Aktívny režim', 'default' => 'off', 'options' => ['off', 'coming_soon', 'under_maintenance'], 'rules' => ['required', 'in:off,coming_soon,under_maintenance'], 'help' => 'Naraz môže byť zapnutý iba jeden režim.'],
                    ['key' => 'heroImageUrl', 'type' => 'url', 'label' => 'Pozadie (URL)', 'default' => '', 'rules' => ['string', 'max:2000'], 'help' => 'Absolútna URL alebo cesta /storage/… — voliteľný obrázok na pozadí oboch stránok údržby. V administrácii je možné vybrať z médií alebo nahrať súbor z disku.'],
                    ['key' => 'newsletterEnabled', 'type' => 'bool', 'label' => 'Povoliť newsletter', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = na Coming Soon stránke sa zobrazí prihlásenie na newsletter. Vypnuté = formulár skrytý.'],
                    ['key' => 'newsletterHint', 'type' => 'text', 'label' => 'Text newsletteru', 'default' => 'Prihláste sa na odber noviniek a dáme vám vedieť hneď po spustení.', 'rules' => ['string', 'max:500']],
                    ['key' => 'comingSoonBadge', 'type' => 'string', 'label' => 'Coming Soon – odznak', 'default' => 'Pripravujeme', 'rules' => ['string', 'max:80']],
                    ['key' => 'comingSoonTitle', 'type' => 'string', 'label' => 'Coming Soon – nadpis', 'default' => 'Už čoskoro', 'rules' => ['required', 'string', 'min:2', 'max:120']],
                    ['key' => 'comingSoonSubtitle', 'type' => 'text', 'label' => 'Coming Soon – podnadpis', 'default' => 'Pracujeme na niečom výnimočnom. Stránka bude čoskoro online.', 'rules' => ['string', 'max:500']],
                    ['key' => 'comingSoonBody', 'type' => 'text', 'label' => 'Coming Soon – telo', 'default' => '', 'rules' => ['string', 'max:3000']],
                    ['key' => 'maintenanceBadge', 'type' => 'string', 'label' => 'Údržba – odznak', 'default' => 'Údržba', 'rules' => ['string', 'max:80']],
                    ['key' => 'maintenanceTitle', 'type' => 'string', 'label' => 'Údržba – nadpis', 'default' => 'Momentálne prebieha údržba', 'rules' => ['required', 'string', 'min:2', 'max:120']],
                    ['key' => 'maintenanceSubtitle', 'type' => 'text', 'label' => 'Údržba – podnadpis', 'default' => 'Pracujeme na vylepšeniach. Skúste to prosím neskôr.', 'rules' => ['string', 'max:500']],
                    ['key' => 'maintenanceBody', 'type' => 'text', 'label' => 'Údržba – telo', 'default' => '', 'rules' => ['string', 'max:3000']],
                    ['key' => 'maintenanceShowContactForm', 'type' => 'bool', 'label' => 'Zobraziť kontaktný formulár', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = počas údržby je dostupný kontaktný formulár. Vypnuté = len informačný text.'],
                    ['key' => 'maintenanceContactSubject', 'type' => 'string', 'label' => 'Predmet správy z údržby', 'default' => 'Správa z režimu údržby', 'rules' => ['string', 'max:200']],
                ],
            ],
            'contact' => [
                'label' => 'Kontaktný formulár',
                'fields' => [
                    ['key' => 'subjects', 'type' => 'text', 'label' => 'Predvolené predmety správ', 'default' => "Všeobecný dotaz\nTechnická podpora\nObchodná spolupráca\nInformácie o produkte", 'rules' => ['required', 'string', 'max:2000'], 'help' => 'Jeden predmet na riadok — zobrazí sa vo verejnom kontaktnom formulári.'],
                    ['key' => 'allowCustomSubject', 'type' => 'bool', 'label' => 'Povoliť vlastný predmet', 'default' => true, 'rules' => ['bool'], 'help' => 'Návštevník môže zvoliť „Vlastný predmet“ a napísať vlastný text.'],
                ],
            ],
            'newsletter' => [
                'label' => 'Newsletter',
                'fields' => [
                    ['key' => 'footerEnabled', 'type' => 'bool', 'label' => 'Povoliť newsletter vo footeri', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = kompaktný odberový formulár v pätičke verejného webu. Vypnuté = formulár skrytý.'],
                    ['key' => 'footerHint', 'type' => 'text', 'label' => 'Text vo footeri', 'default' => 'Prihláste sa na odber noviniek a nezmeškajte novinky.', 'rules' => ['string', 'max:500'], 'help' => 'Krátky popis pod nadpisom newsletteru vo footeri.'],
                    ['key' => 'fromEmail', 'type' => 'email', 'label' => 'Odosielateľ (e-mail)', 'default' => '', 'rules' => ['email', 'max:200'], 'help' => 'Pripravené pre budúce odosielanie; fallback na SMTP nastavenia.'],
                    ['key' => 'fromName', 'type' => 'string', 'label' => 'Odosielateľ (meno)', 'default' => '', 'rules' => ['string', 'max:120'], 'help' => 'Zobrazované meno odosielateľa v budúcich e-mailoch.'],
                    ['key' => 'replyTo', 'type' => 'email', 'label' => 'Reply-To', 'default' => '', 'rules' => ['email', 'max:200'], 'help' => 'Voliteľná adresa pre odpovede na newsletter.'],
                    ['key' => 'enabledPreferences', 'type' => 'text', 'label' => 'Typy odberu vo formulári', 'default' => "weekly_digest\ngeneral_news", 'rules' => ['string', 'max:500'], 'help' => 'Jeden kľúč na riadok: weekly_digest, new_article, cms_release, general_news.'],
                    ['key' => 'requireConsentCheckbox', 'type' => 'bool', 'label' => 'Vyžadovať súhlas (checkbox)', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = návštevník musí explicitne potvrdiť súhlas pred odberom.'],
                    ['key' => 'sendEnabled', 'type' => 'bool', 'label' => 'Povoliť odosielanie e-mailov', 'default' => false, 'rules' => ['bool'], 'help' => 'Master prepínač pre weekly digest a notifikácie o nových článkoch. Vyžaduje nakonfigurovaný SMTP / e-mail kanál.'],
                    ['key' => 'weeklyDigestEnabled', 'type' => 'bool', 'label' => 'Týždenný digest', 'default' => false, 'rules' => ['bool'], 'help' => 'Odosiela zhrnutie publikovaných článkov odberateľom s preferenciou weekly_digest.'],
                    ['key' => 'newArticleEnabled', 'type' => 'bool', 'label' => 'Notifikácia pri novom článku', 'default' => false, 'rules' => ['bool'], 'help' => 'Pri publikovaní článku odošle e-mail odberateľom s preferenciou new_article.'],
                    ['key' => 'cmsReleaseEnabled', 'type' => 'bool', 'label' => 'Kampane o vydaniach CMS', 'default' => false, 'rules' => ['bool'], 'help' => 'Povolí manuálne odoslanie oznámenia o verzii odberateľom s preferenciou cms_release.'],
                    ['key' => 'instantArticleCooldownHours', 'type' => 'int', 'label' => 'Cooldown medzi instant mailmi (hodiny)', 'default' => 24, 'rules' => ['int', 'min:1', 'max:168'], 'help' => 'Max. jeden instant mail na odberateľa za dané obdobie.'],
                    ['key' => 'sendBatchLimitPerRun', 'type' => 'int', 'label' => 'Limit odoslaní na beh', 'default' => 50, 'rules' => ['int', 'min:1', 'max:500'], 'help' => 'Počet e-mailov odoslaných v jednom behu (cron alebo manuálne).'],
                    ['key' => 'requireDoubleOptIn', 'type' => 'bool', 'label' => 'Double opt-in (potvrdenie e-mailom)', 'default' => false, 'rules' => ['bool'], 'help' => 'Nový odberateľ je pending, kým neklikne na potvrdzovací link v e-maili.'],
                    ['key' => 'confirmTokenTtlHours', 'type' => 'int', 'label' => 'Platnosť potvrdzovacieho linku (hodiny)', 'default' => 72, 'rules' => ['int', 'min:1', 'max:168'], 'help' => 'Po uplynutí musí odberateľ požiadať o nový potvrdzovací e-mail.'],
                ],
            ],
            'marketing' => [
                'label' => 'Marketing & sociálne siete',
                'fields' => [
                    ['key' => 'demoFooterLinkEnabled', 'type' => 'bool', 'label' => 'Zobraziť odkaz na demo vo footeri', 'default' => true, 'rules' => ['bool'], 'help' => 'Platí len na produkčnej inštancii (DEMO_MODE=false). Na demo subdoméne sa nezobrazuje duplicitný odkaz.'],
                    ['key' => 'demoUrl', 'type' => 'url', 'label' => 'URL demo inštancie', 'default' => 'https://demo.paginiumcms.com', 'rules' => ['string', 'max:500'], 'help' => 'Cieľ footer odkazu „Vyskúšajte CMS“. Fallback: env DEMO_PUBLIC_URL.'],
                    ['key' => 'socialLinksEnabled', 'type' => 'bool', 'label' => 'Zobraziť sociálne siete vo footeri', 'default' => true, 'rules' => ['bool'], 'help' => 'Ikony s odkazmi (GitHub, X, …) v spodnej časti verejného webu.'],
                    ['key' => 'socialLinksJson', 'type' => 'text', 'label' => 'Sociálne siete (JSON)', 'default' => '', 'rules' => ['string', 'max:8000'], 'help' => 'Spravované vizuálnym editorom nižšie. Ukladá sa normalizovaný JSON.'],
                    ['key' => 'footerTechStackEnabled', 'type' => 'bool', 'label' => 'Tech stack vo footeri', 'default' => false, 'rules' => ['bool'], 'help' => 'Diskretný riadok technológií (PHP, React, …) pod sociálnymi sieťami alebo v pätičke.'],
                    ['key' => 'footerTechStackJson', 'type' => 'text', 'label' => 'Tech stack (JSON)', 'default' => '', 'rules' => ['string', 'max:8000'], 'help' => 'Spravované editorom nižšie. Prázdne = predvolené položky.'],
                ],
            ],
            'gallery' => [
                'label' => 'Feature gallery',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Zapnúť galériu na verejnom webe', 'default' => false, 'rules' => ['bool'], 'help' => 'Master prepínač pre sekciu so screenshotmi administrácie.'],
                    ['key' => 'placement', 'type' => 'enum', 'label' => 'Umiestnenie', 'default' => 'route', 'options' => ['home', 'route', 'both', 'off'], 'rules' => ['required', 'in:home,route,both,off'], 'help' => 'Kde sa galéria zobrazí: domovská stránka, samostatná route, oboje, alebo vypnuté.'],
                    ['key' => 'publicRoute', 'type' => 'string', 'label' => 'Verejná route', 'default' => '/features', 'rules' => ['required', 'string', 'max:120'], 'help' => 'Jednosegmentová cesta bez domény, napr. /features alebo /funkcie.'],
                    ['key' => 'layout', 'type' => 'enum', 'label' => 'Layout', 'default' => 'grid', 'options' => ['grid', 'slider', 'hero-strip'], 'rules' => ['required', 'in:grid,slider,hero-strip'], 'help' => 'Grid = dlaždice; slider = carousel s autoplay; hero-strip = široký pás screenshotov.'],
                    ['key' => 'effectPreset', 'type' => 'enum', 'label' => 'Efekt (preset)', 'default' => 'subtle', 'options' => ['subtle', 'cinematic', 'minimal'], 'rules' => ['required', 'in:subtle,cinematic,minimal'], 'help' => 'subtle = fade+scale; cinematic = crossfade+vignette; minimal = okamžitá výmena (bez animácie).'],
                    ['key' => 'autoplayEnabled', 'type' => 'bool', 'label' => 'Autoplay slidera', 'default' => true, 'rules' => ['bool'], 'help' => 'Platí pre layout slider a hero-strip. Pauza pri hover/focus; vypnuté pri prefers-reduced-motion.'],
                    ['key' => 'autoplayIntervalMs', 'type' => 'int', 'label' => 'Autoplay interval (ms)', 'default' => 6000, 'rules' => ['required', 'int', 'min:4000', 'max:15000'], 'help' => 'Interval medzi slidmi (4000–15000 ms).'],
                    ['key' => 'showFeatureTags', 'type' => 'bool', 'label' => 'Zobraziť tagy modulov', 'default' => true, 'rules' => ['bool'], 'help' => 'Badge s názvom modulu (Analytics, Newsletter, …) pri položkách galérie.'],
                    ['key' => 'modalCaptionStyle', 'type' => 'enum', 'label' => 'Štýl popisu v modale', 'default' => 'below', 'options' => ['below', 'overlay', 'side'], 'rules' => ['required', 'in:below,overlay,side'], 'help' => 'below = pod obrázkom; overlay = cez spodok; side = vedľa (široké obrazovky).'],
                ],
            ],
            'company' => [
                'label' => 'Firemné údaje',
                'fields' => [
                    ['key' => 'showOnContactPage', 'type' => 'bool', 'label' => 'Zobraziť blok na kontaktnej stránke', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = firemné údaje sa zobrazia na kontaktnej stránke. Vypnuté = blok skrytý.'],
                    ['key' => 'name', 'type' => 'string', 'label' => 'Názov firmy', 'default' => '', 'rules' => ['string', 'max:200']],
                    ['key' => 'legalName', 'type' => 'string', 'label' => 'Právna forma / obchodné meno', 'default' => '', 'rules' => ['string', 'max:200']],
                    ['key' => 'ico', 'type' => 'string', 'label' => 'IČO', 'default' => '', 'rules' => ['string', 'max:20']],
                    ['key' => 'dic', 'type' => 'string', 'label' => 'DIČ', 'default' => '', 'rules' => ['string', 'max:20']],
                    ['key' => 'icDph', 'type' => 'string', 'label' => 'IČ DPH', 'default' => '', 'rules' => ['string', 'max:20']],
                    ['key' => 'address', 'type' => 'text', 'label' => 'Adresa', 'default' => '', 'rules' => ['string', 'max:500']],
                    ['key' => 'email', 'type' => 'email', 'label' => 'Kontaktný e-mail', 'default' => '', 'rules' => ['email', 'max:200']],
                    ['key' => 'phone', 'type' => 'string', 'label' => 'Telefón', 'default' => '', 'rules' => ['string', 'max:40']],
                    ['key' => 'website', 'type' => 'url', 'label' => 'Web', 'default' => '', 'rules' => ['url', 'max:500']],
                    ['key' => 'mapEmbedUrl', 'type' => 'url', 'label' => 'Google Maps embed URL', 'default' => '', 'rules' => ['url', 'max:2000'], 'help' => 'Google Maps → Zdieľať → Vložiť mapu (hodnota src z iframe).'],
                ],
            ],
            'workflows' => [
                'label' => 'Workflow OTP',
                'fields' => [
                    ['key' => 'registrationOtpEnabled', 'type' => 'bool', 'label' => 'OTP pri registrácii', 'default' => false, 'rules' => ['bool'], 'help' => 'Nový účet vznikne až po overení e-mailového kódu (Iterácia 41).'],
                    ['key' => 'commentApprovalOtpEnabled', 'type' => 'bool', 'label' => 'OTP pri schválení komentára', 'default' => false, 'rules' => ['bool'], 'help' => 'Editor musí potvrdiť schválenie komentára kódom z mailu.'],
                    ['key' => 'publishApprovalOtpEnabled', 'type' => 'bool', 'label' => 'OTP pri publikácii', 'default' => false, 'rules' => ['bool'], 'help' => 'Editor musí potvrdiť publikáciu príspevku kódom z mailu.'],
                    ['key' => 'otpTtlMinutes', 'type' => 'int', 'label' => 'Platnosť OTP kódu (min)', 'default' => 15, 'rules' => ['required', 'int', 'min:5', 'max:120']],
                    ['key' => 'otpMaxAttempts', 'type' => 'int', 'label' => 'Max. pokusov OTP', 'default' => 5, 'rules' => ['required', 'int', 'min:3', 'max:10']],
                ],
            ],
            'ui' => [
                'label' => 'Admin UI',
                'fields' => [
                    ['key' => 'showListCounts', 'type' => 'bool', 'label' => 'Zobraziť počty v sidebari', 'default' => true, 'rules' => ['bool'], 'help' => 'Badge s počtom položiek pri moduloch v administrácii (Iterácia 42).'],
                    ['key' => 'adminListPageSize', 'type' => 'int', 'label' => 'Položiek na stránku (admin)', 'default' => 20, 'rules' => ['required', 'int', 'min:5', 'max:100'], 'help' => 'Predvolený počet riadkov v admin zoznamoch (Media, Kôš, komentáre…).'],
                    ['key' => 'openLinksInNewTab', 'type' => 'bool', 'label' => 'Otvárať náhľady a externé odkazy v novej karte', 'default' => false, 'rules' => ['bool'], 'help' => 'Platí pre náhľad obsahu, prechod na verejný web z adminu, media download a externé odkazy vo footeri. Vypnuté = rovnaká karta / SPA navigácia.'],
                    ['key' => 'sidebarColor', 'type' => 'enum', 'label' => 'Farba bočného menu', 'default' => 'default', 'options' => ['default', 'navy', 'slate', 'indigo', 'ocean', 'forest', 'wine', 'charcoal'], 'rules' => ['required', 'in:default,navy,slate,indigo,ocean,forest,wine,charcoal'], 'help' => 'Paleta administrácie (nie verejný web). Predvolená = tokeny podľa svetlého/tmavého režimu.'],
                    ['key' => 'topbarColor', 'type' => 'enum', 'label' => 'Farba hornej lišty', 'default' => 'default', 'options' => ['default', 'navy', 'slate', 'indigo', 'ocean', 'forest', 'wine', 'charcoal'], 'rules' => ['required', 'in:default,navy,slate,indigo,ocean,forest,wine,charcoal'], 'help' => 'Nepriehľadná horná lišta. Nezávislá od farby menu.'],
                    ['key' => 'chromeGradient', 'type' => 'bool', 'label' => 'Gradient na menu a lište', 'default' => false, 'rules' => ['bool'], 'help' => 'Jemný prechod z vybranej farby do tmavšieho tónu. Smer vyberte nižšie.'],
                    ['key' => 'chromeGradientDirection', 'type' => 'enum', 'label' => 'Smer gradientu', 'default' => 'to-bottom', 'options' => ['to-bottom', 'to-top', 'to-right', 'to-left', 'to-bottom-right', 'to-bottom-left'], 'rules' => ['required', 'in:to-bottom,to-top,to-right,to-left,to-bottom-right,to-bottom-left'], 'help' => 'Smer prechodu na bočnom menu aj hornej lište.'],
                    ['key' => 'navPlacement', 'type' => 'enum', 'label' => 'Umiestnenie admin menu', 'default' => 'side', 'options' => ['side', 'top'], 'rules' => ['required', 'in:side,top'], 'help' => 'side = bočný panel; top = horné rozbaľovacie menu podľa sekcií.'],
                    ['key' => 'adminTextScaleControlEnabled', 'type' => 'bool', 'label' => 'Zväčšenie textu v admin UI', 'default' => true, 'rules' => ['bool'], 'help' => 'Ovládanie veľkosti písma v hornej lište administrácie (localStorage, nezávislé od verejného webu).'],
                ],
            ],
            'login' => [
                'label' => 'Prihlásenie a registrácia',
                'fields' => [
                    ['key' => 'pageTitle', 'type' => 'string', 'label' => 'Nadpis prihlasovacej stránky', 'default' => '', 'rules' => ['string', 'max:120'], 'help' => 'Prázdne = použije sa názov stránky z Všeobecných.'],
                    ['key' => 'pageDescription', 'type' => 'text', 'label' => 'Popis prihlasovacej stránky', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'Krátky text v informačnom paneli prihlásenia/registrácie.'],
                    ['key' => 'backgroundImageUrl', 'type' => 'url', 'label' => 'URL obrázka pozadia', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Absolútna URL alebo cesta /storage/… — zobrazí sa za prihlasovacím formulárom. V administrácii je možné vybrať z médií alebo nahrať súbor z disku.'],
                    ['key' => 'infoBullets', 'type' => 'text', 'label' => 'Informačné body', 'default' => "Bezpečné prihlásenie do administrácie\nSpráva stránok, článkov a médií\nFlat-file úložisko bez SQL databázy", 'rules' => ['string', 'max:2000'], 'help' => 'Jeden riadok = jeden bod v informačnom paneli.'],
                ],
            ],
            'privacy' => [
                'label' => 'Súkromie a cookies',
                'fields' => [
                    ['key' => 'cookieBannerEnabled', 'type' => 'bool', 'label' => 'Zobraziť cookie lištu', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = pri prvej návšteve sa zobrazí súhlas s cookies (GDPR).'],
                    ['key' => 'cookieBannerText', 'type' => 'text', 'label' => 'Text cookie lišty', 'default' => 'Tento web používa cookies na zabezpečenie funkčnosti a zlepšenie používateľského zážitku. Môžete prijať všetky, odmietnuť voliteľné alebo upraviť nastavenia.', 'rules' => ['string', 'max:1000']],
                    ['key' => 'cookiePolicyUrl', 'type' => 'url', 'label' => 'URL zásad cookies / GDPR', 'default' => '', 'rules' => ['string', 'max:500'], 'help' => 'Voliteľný odkaz. Prázdne = vestavná stránka /cookies. Relatívna cesta (napr. /cookies) alebo externá URL.'],
                    ['key' => 'cookieShowRejectButton', 'type' => 'bool', 'label' => 'Tlačidlo „Odmietnuť voliteľné“', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = návštevník môže odmietnuť voliteľné cookies okrem technicky nutných.'],
                    ['key' => 'cookiePolicyPageTitle', 'type' => 'string', 'label' => 'Nadpis stránky /cookies', 'default' => '', 'rules' => ['string', 'max:200'], 'help' => 'Prázdne = predvolený preklad podľa jazyka webu.'],
                    ['key' => 'cookiePolicyIntro', 'type' => 'markdown', 'label' => 'Úvodný text stránky /cookies', 'default' => '', 'rules' => ['string', 'max:5000'], 'help' => 'Markdown (tučné, kurzíva, odkazy). Prázdne = predvolený i18n text. Bez shortcodov a widgetov.'],
                    ['key' => 'cookiePolicySectionsJson', 'type' => 'text', 'label' => 'GDPR bloky (JSON)', 'default' => '[]', 'rules' => ['string', 'max:30000'], 'help' => 'Spravované vizuálnym editorom nižšie — nadpis + text bloku.'],
                    ['key' => 'privacyContactName', 'type' => 'string', 'label' => 'Kontakt GDPR — meno / prevádzkovateľ', 'default' => '', 'rules' => ['string', 'max:200'], 'help' => 'Prázdne = firemné meno z nastavení Company.'],
                    ['key' => 'privacyContactEmail', 'type' => 'email', 'label' => 'Kontakt GDPR — e-mail', 'default' => '', 'rules' => ['email', 'max:200'], 'help' => 'Prázdne = firemný e-mail z nastavení Company.'],
                    ['key' => 'privacyContactPhone', 'type' => 'string', 'label' => 'Kontakt GDPR — telefón', 'default' => '', 'rules' => ['string', 'max:64'], 'help' => 'Prázdne = telefón z nastavení Company.'],
                    ['key' => 'privacyContactAddress', 'type' => 'text', 'label' => 'Kontakt GDPR — adresa', 'default' => '', 'rules' => ['string', 'max:2000'], 'help' => 'Prázdne = adresa z nastavení Company.'],
                    ['key' => 'cookiePolicyShowCategoriesTable', 'type' => 'bool', 'label' => 'Zobraziť tabuľku kategórií cookies', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'cookiePolicyShowStorageInventory', 'type' => 'bool', 'label' => 'Zobraziť technický inventár úložísk', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'cookiePolicyShowDefaultRights', 'type' => 'bool', 'label' => 'Zobraziť sekciu „Vaše možnosti“', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'cookiePolicyShowManagePanel', 'type' => 'bool', 'label' => 'Zobraziť panel správy súhlasu', 'default' => true, 'rules' => ['bool']],
                ],
            ],
            'security' => [
                'label' => 'Bezpečnosť',
                'fields' => [
                    ['key' => 'maxLoginAttempts', 'type' => 'int', 'label' => 'Max. neúspešných prihlásení', 'default' => 5, 'rules' => ['required', 'int', 'min:3', 'max:20'], 'help' => 'Po prekročení sa účet/IP dočasne zablokuje.'],
                    ['key' => 'lockoutMinutes', 'type' => 'int', 'label' => 'Dĺžka blokácie (min)', 'default' => 15, 'rules' => ['required', 'int', 'min:1', 'max:1440']],
                    ['key' => 'requireTwoFactorStaff', 'type' => 'bool', 'label' => 'Vynútiť 2FA pre editorov a adminov', 'default' => true, 'rules' => ['bool'], 'help' => 'Pri zapnutí nie je možné vypnúť 2FA pre roly EDITOR, ADMIN a SUPER_ADMIN.'],
                    ['key' => 'passwordMinLength', 'type' => 'int', 'label' => 'Min. dĺžka hesla', 'default' => 8, 'rules' => ['required', 'int', 'min:4', 'max:128'], 'help' => 'Platí pre registráciu, zmenu hesla a admin vytvorenie používateľa.'],
                    ['key' => 'passwordMaxLength', 'type' => 'int', 'label' => 'Max. dĺžka hesla', 'default' => 72, 'rules' => ['required', 'int', 'min:8', 'max:128']],
                    ['key' => 'passwordRequireUppercase', 'type' => 'bool', 'label' => 'Vyžadovať veľké písmeno (A–Z)', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'passwordRequireLowercase', 'type' => 'bool', 'label' => 'Vyžadovať malé písmeno (a–z)', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'passwordRequireNumbers', 'type' => 'bool', 'label' => 'Vyžadovať číslicu (0–9)', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'passwordRequireSpecialChars', 'type' => 'bool', 'label' => 'Vyžadovať špeciálny znak', 'default' => true, 'rules' => ['bool'], 'help' => 'Napr. ! @ # $ % & *'],
                ],
            ],
            'contentSecurity' => [
                'label' => 'Bezpečnosť obsahu (XML/HTML)',
                'fields' => [
                    ['key' => 'sanitizeHtmlOnSave', 'type' => 'bool', 'label' => 'Sanitizovať HTML pri ukladaní', 'default' => true, 'rules' => ['bool'], 'help' => 'Odstráni nebezpečné tagy a atribúty z HTML/Tiptap výstupu.'],
                    ['key' => 'stripExternalEntities', 'type' => 'bool', 'label' => 'Blokovať externé XML entity', 'default' => true, 'rules' => ['bool'], 'help' => 'XXE ochrana pri parsovaní XML/SVG obsahu.'],
                    ['key' => 'allowSvgInline', 'type' => 'bool', 'label' => 'Povoliť inline SVG v obsahu', 'default' => false, 'rules' => ['bool'], 'help' => 'SVG môže obsahovať skript — odporúčame vypnuté.'],
                    ['key' => 'allowScriptTags', 'type' => 'bool', 'label' => 'Povoliť <script> v obsahu', 'default' => false, 'rules' => ['bool'], 'help' => 'Len pre dôveryhodných editorov; default off.'],
                    ['key' => 'allowedHtmlTags', 'type' => 'text', 'label' => 'Povolené HTML tagy', 'default' => 'p,h1,h2,h3,h4,ul,ol,li,a,strong,em,blockquote,code,pre,img,figure,figcaption,video,source,table,thead,tbody,tr,th,td,div,article,section,aside,span', 'rules' => ['required', 'string', 'max:2000'], 'help' => 'Čiarkou oddelený whitelist tagov. Layout shortcodes vyžadujú div/article/section/aside/span. Video/source sú vždy dovolené pre DAM prehrávač (It.79 / 58f-e).'],
                    ['key' => 'trustedHtmlAllowedTags', 'type' => 'text', 'label' => 'Trusted HTML — povolené tagy (It.91)', 'default' => 'div,span,p,a,img,table,thead,tbody,tr,th,td,ul,ol,li,strong,em,blockquote,code,pre,h1,h2,h3,h4,br', 'rules' => ['string', 'max:2000'], 'help' => 'HTMLPurifier whitelist pre :::html-safe. Nikdy nepridávajte script, iframe, object, embed.'],
                ],
            ],
            'storageRetention' => [
                'label' => 'Úložisko — retencia (kôš, verzie, koncepty)',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'trashAutoPurgeEnabled', 'type' => 'bool', 'label' => 'Automatické vyprázdnenie koša', 'default' => false, 'rules' => ['bool'], 'help' => 'Scheduler job storage-retention (default 03:00) natrvalo zmaže položky v koši staršie ako retencia nižšie. Pred zapnutím odporúčame dennú zálohu.'],
                    ['key' => 'trashRetentionDays', 'type' => 'int', 'label' => 'Retencia koša (dni)', 'default' => 1, 'rules' => ['required', 'int', 'min:1', 'max:365'], 'help' => 'Položky v koši staršie ako N dní sa pri jobe vymažú (1 = vhodné pri dennej zálohe).'],
                    ['key' => 'contentVersionRetentionEnabled', 'type' => 'bool', 'label' => 'Retencia histórie verzií obsahu', 'default' => false, 'rules' => ['bool'], 'help' => 'Zmaže staré snapshoty v data/versions; vždy ponechá aspoň najnovšiu verziu na každý contentId.'],
                    ['key' => 'contentVersionRetentionDays', 'type' => 'int', 'label' => 'Verzie — vek pred vymazaním (dni)', 'default' => 30, 'rules' => ['required', 'int', 'min:1', 'max:3650'], 'help' => 'Verzie staršie ako N dní sa vymažú (okrem najnovšej na položku). Koncepty (drafts) týmto jobom neovplyvní.'],
                    ['key' => 'draftOrphanPruneEnabled', 'type' => 'bool', 'label' => 'Koncepty — ponechať len posledný rozpracovaný „nový“ koncept', 'default' => true, 'rules' => ['bool'], 'help' => 'Pre každého editora a typ (page/article) ponechá najnovší unsaved-new koncept bez publikovaného súboru; staršie duplicity zmaže (bez časovej retencie).'],
                ],
            ],
            'backups' => [
                'label' => 'Zálohy (off-site)',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'offsiteWebDavEnabled', 'type' => 'bool', 'label' => 'Upload záloh na WebDAV (Nextcloud)', 'default' => false, 'rules' => ['bool'], 'help' => 'Po každej úspešnej lokálnej zálohe (manuálnej aj scheduled) sa ZIP odošle cez WebDAV PUT.'],
                    ['key' => 'offsiteWebDavUrl', 'type' => 'url', 'label' => 'WebDAV base URL', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Nextcloud: https://cloud.example.com/remote.php/dav/files/USERNAME (bez koncového lomítka). Musí prejsť OutboundUrlGuard.'],
                    ['key' => 'offsiteWebDavUsername', 'type' => 'string', 'label' => 'WebDAV používateľ', 'default' => '', 'rules' => ['string', 'max:128']],
                    ['key' => 'offsiteWebDavPassword', 'type' => 'password', 'label' => 'WebDAV heslo / app token', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Nextcloud odporúča app password. Šifrované at-rest, nikdy sa nevracia do API po uložení.'],
                    ['key' => 'offsiteWebDavPathPrefix', 'type' => 'string', 'label' => 'Priečinok na cloude', 'default' => 'PaginiumCMS/backups', 'rules' => ['string', 'max:256'], 'help' => 'Relatívna cesta pod WebDAV base (vytvorí sa pri upload-e).'],
                    ['key' => 'backupZipDeflateLevel', 'type' => 'int', 'label' => 'ZIP kompresia (0–9)', 'default' => 6, 'rules' => ['int', 'min:0', 'max:9'], 'help' => 'Deflate pre manuálne aj scheduled zálohy. 0 = bez kompresie (rýchlejšie, väčší ZIP), 6 = odporúčané, 9 = najmenší súbor.'],
                    ['key' => 'offsiteEncryptEnabled', 'type' => 'bool', 'label' => 'Šifrovať ZIP pred off-site uploadom', 'default' => false, 'rules' => ['bool'], 'help' => 'Uploaduje .zip.enc (libsodium). Kľúč je oddelený od APP_KEY — pozri off-site encryption key.'],
                    ['key' => 'offsiteEncryptionKey', 'type' => 'password', 'label' => 'Off-site encryption key', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Passphrase pre šifrovanie zálohy pred WebDAV (Argon2id + XChaCha20-Poly1305). Uložené šifrované at-rest (APP_KEY). Obnova: php backend/bin/console backup:decrypt-offsite <súbor.zip.enc>.'],
                ],
            ],
            'uploadSecurity' => [
                'label' => 'Bezpečnosť uploadu',
                'fields' => [
                    ['key' => 'scanMagicBytes', 'type' => 'bool', 'label' => 'Kontrolovať magic bytes súboru', 'default' => true, 'rules' => ['bool'], 'help' => 'Porovná hlavičku súboru s deklarovaným MIME typom.'],
                    ['key' => 'blockDoubleExtensions', 'type' => 'bool', 'label' => 'Blokovať dvojité prípony', 'default' => true, 'rules' => ['bool'], 'help' => 'Napr. shell.php.jpg — bežný upload útok.'],
                    ['key' => 'blockExecutables', 'type' => 'bool', 'label' => 'Blokovať spustiteľné prípony', 'default' => true, 'rules' => ['bool'], 'help' => 'php, exe, sh, bat, cmd, js v upload zložke.'],
                    ['key' => 'allowedExtensions', 'type' => 'text', 'label' => 'Povolené prípony', 'default' => 'jpg,jpeg,png,gif,webp,svg,pdf,txt,md,docx,xlsx,pptx,odt,ods,odp,mp4,webm', 'rules' => ['required', 'string', 'max:1000'], 'help' => 'Bez bodky, oddelené čiarkou. Pri zapnutej unified policy (It.78) platí aj profil media/documents/video.'],
                    ['key' => 'maxUploadSizeKb', 'type' => 'int', 'label' => 'Max. veľkosť uploadu (KB)', 'default' => 5120, 'rules' => ['required', 'int', 'min:64', 'max:51200'], 'help' => '5120 KB = 5 MB. Strop pre obrázky/PDF (unified policy); video má samostatný limit v Médiá → Max. video uploadu.'],
                    ['key' => 'backupImportMaxSizeKb', 'type' => 'int', 'label' => 'Max. veľkosť importu zálohy (KB)', 'default' => 102400, 'rules' => ['required', 'int', 'min:1024', 'max:2097152'], 'help' => '102400 KB = 100 MB. It.80f API4 limit pred zápisom ZIP.'],
                    ['key' => 'allowedMimeTypes', 'type' => 'text', 'label' => 'Povolené MIME typy', 'default' => 'image/jpeg,image/png,image/gif,image/webp,image/svg+xml,application/pdf,video/mp4,video/webm', 'rules' => ['required', 'string', 'max:2000'], 'help' => 'Oddeľte čiarkou. Pre video pridajte video/mp4,video/webm.'],
                    ['key' => 'unifiedPolicyEnabled', 'type' => 'bool', 'label' => 'Unified upload policy (It.78)', 'default' => true, 'rules' => ['bool'], 'help' => 'Jednotná upload policy pre media, avatar, zálohy a importy.'],
                    ['key' => 'auditUploads', 'type' => 'bool', 'label' => 'Auditovať uploady', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapisuje sanitizované upload udalosti do security auditu.'],
                    ['key' => 'dailyQuotaBytesPerUser', 'type' => 'int', 'label' => 'Denný upload limit na používateľa (B)', 'default' => 0, 'rules' => ['int', 'min:0', 'max:1073741824'], 'help' => '0 = vypnuté. Flat-file quota counter.'],
                    ['key' => 'polyglotMarkerScanEnabled', 'type' => 'bool', 'label' => 'Polyglot scan (It.99)', 'default' => true, 'rules' => ['bool'], 'help' => 'Skenuje vzorku uploadu (obrázky, video, PDF) na HTML/script markery a PDF JavaScript/akcie.'],
                    ['key' => 'polyglotMarkerScanMaxBytes', 'type' => 'int', 'label' => 'Polyglot scan — max. bajtov vzorky', 'default' => 65536, 'rules' => ['int', 'min:4096', 'max:262144'], 'help' => '65536 = 64 KB. Väčšia vzorka = pomalší upload scan.'],
                    ['key' => 'reencodeRasterUploads', 'type' => 'bool', 'label' => 'Prekódovať rastre po upload-e (It.99)', 'default' => false, 'rules' => ['bool'], 'help' => 'GD re-encode JPEG/PNG/WebP/GIF — odstráni skrytý payload. Viac CPU pri upload-e. Avatary sa normalizujú vždy.'],
                    ['key' => 'secureMediaFileNaming', 'type' => 'bool', 'label' => 'Bezpečné názvy súborov v médiách', 'default' => true, 'rules' => ['bool'], 'help' => 'Uloží image_YYYYMMDD_id.jpg / video_YYYYMMDD_id.mp4; pôvodný názov zostane v knižnici.'],
                ],
            ],
            'accessControl' => [
                'label' => 'Oprávnenia rolí',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'pathAclEnabled', 'type' => 'bool', 'label' => 'Povoliť path ACL', 'default' => false, 'rules' => ['bool'], 'help' => 'Obmedzí prístup k vybraným cestám flat-file obsahu podľa rolí alebo oprávnení.'],
                    ['key' => 'pathAclRulesJson', 'type' => 'text', 'label' => 'Path ACL pravidlá (JSON)', 'default' => '[]', 'rules' => ['string', 'max:50000'], 'help' => 'Spravované cez vizuálny editor v administrácii.'],
                    ['key' => 'permissionsAdmin', 'type' => 'text', 'label' => 'Oprávnenia ADMIN', 'default' => 'user:manage,content:manage,media:manage,settings:manage,themes:read,themes:edit,git:publish,gallery:manage,project-plan:read,project-plan:manage,time-entry:manage,logs:view,metrics:read', 'rules' => ['required', 'string', 'max:5000']],
                    ['key' => 'permissionsEditor', 'type' => 'text', 'label' => 'Oprávnenia EDITOR', 'default' => 'content:create,content:edit,content:delete,content:embed-external,media:upload,media:delete,project-plan:read,project-plan:manage,time-entry:manage', 'rules' => ['required', 'string', 'max:5000']],
                    ['key' => 'permissionsUser', 'type' => 'text', 'label' => 'Oprávnenia USER', 'default' => 'content:view,profile:edit', 'rules' => ['required', 'string', 'max:5000']],
                ],
            ],
            'firewall' => [
                'label' => 'Firewall (WAF)',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Zapnúť firewall', 'default' => true, 'rules' => ['bool'], 'help' => 'Interný WAF skenuje URI, query, User-Agent a (voliteľne) POST/JSON telo pred spracovaním požiadavky.'],
                    ['key' => 'scanRequestBody', 'type' => 'bool', 'label' => 'Skenuj POST/JSON telo', 'default' => true, 'rules' => ['bool'], 'help' => 'Mutujúce requesty (okrem editorov obsahu a multipart uploadov). Editor API (/api/pages, /api/articles, drafts, code-editor) je vyňaté kvôli false positive.'],
                    ['key' => 'jailMinutes', 'type' => 'int', 'label' => 'Dĺžka jail (min)', 'default' => 15, 'rules' => ['required', 'int', 'min:1', 'max:1440'], 'help' => 'Dočasná blokácia IP po prekročení prahu incidentov.'],
                    ['key' => 'maxRetries', 'type' => 'int', 'label' => 'Incidentov pred jail', 'default' => 3, 'rules' => ['required', 'int', 'min:1', 'max:20'], 'help' => 'Počet porušení v okne pred dočasným banom.'],
                    ['key' => 'permanentThreshold', 'type' => 'int', 'label' => 'Prah trvalého banu', 'default' => 3, 'rules' => ['required', 'int', 'min:1', 'max:20'], 'help' => 'Počet jail cyklov pred trvalou blokáciou IP.'],
                    ['key' => 'jailMode', 'type' => 'enum', 'label' => 'Jail odpoveď', 'default' => 'forbidden', 'options' => ['forbidden', 'empty', 'tarpit'], 'rules' => ['required', 'in:forbidden,empty,tarpit'], 'help' => 'Režim HTTP odpovede pre zablokované IP. Tarpit spomaľuje botov (max 2 s).'],
                    ['key' => 'tarpitSeconds', 'type' => 'int', 'label' => 'Tarpit oneskorenie (s)', 'default' => 0, 'rules' => ['int', 'min:0', 'max:2'], 'help' => 'Platí len pri jailMode=tarpit. Neodporúčame >2 s (FPM worker).'],
                    ['key' => 'logRetention', 'type' => 'int', 'label' => 'Max. incidentov v logu', 'default' => 500, 'rules' => ['required', 'int', 'min:50', 'max:5000']],
                    ['key' => 'blockEmptyUserAgent', 'type' => 'bool', 'label' => 'Blokovať prázdny User-Agent', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = požiadavky bez User-Agent hlavičky sú WAF incident (typické u scraperov).'],
                    ['key' => 'blockScraperTools', 'type' => 'bool', 'label' => 'Blokovať scraper nástroje (curl, wget…)', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = WAF blokuje známe CLI/scraper User-Agent reťazce. Vyhľadávacie boty (Googlebot…) sa nikdy neblokujú.'],
                ],
            ],
            'logging' => [
                'label' => 'Logy',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Zapnúť logovanie', 'default' => true, 'rules' => ['bool'], 'help' => 'Master prepínač structured logov (app, audit, event, user).'],
                    ['key' => 'requestLogging', 'type' => 'bool', 'label' => 'Logovať HTTP requesty', 'default' => true, 'rules' => ['bool'], 'help' => 'API requesty → záznam s timestamp, IP, status, duration. Výnimky: /api/health, /api/debug/client-event, /api/admin/logs*. 404 = INFO (nie WARNING).'],
                    ['key' => 'minSeverity', 'type' => 'enum', 'label' => 'Min. úroveň zápisu', 'default' => 'debug', 'options' => ['debug', 'info', 'warning', 'error', 'critical'], 'rules' => ['required', 'in:debug,info,warning,error,critical'], 'help' => 'Nižšie úrovne sa neukladajú (HTTP access log).'],
                    ['key' => 'retentionDays', 'type' => 'int', 'label' => 'Retencia logov (dni)', 'default' => 30, 'rules' => ['required', 'int', 'min:1', 'max:365'], 'help' => 'Staršie denné súbory sa vymažú (app, audit, event, user) — manuálne aj cez scheduler maintenance.cleanup.'],
                    ['key' => 'slowRequestMs', 'type' => 'int', 'label' => 'Pomalý request (ms)', 'default' => 2000, 'rules' => ['required', 'int', 'min:100', 'max:60000'], 'help' => 'Requesty nad tento limit sa logujú ako WARNING.'],
                    ['key' => 'logAuthEndpoints', 'type' => 'bool', 'label' => 'Logovať auth endpointy', 'default' => false, 'rules' => ['bool'], 'help' => 'Login/register cesty — bez tela, len metadata (IP, status).'],
                    ['key' => 'includeResponseSize', 'type' => 'bool', 'label' => 'Logovať veľkosť odpovede (size_bytes)', 'default' => true, 'rules' => ['bool'], 'help' => 'pridá size_bytes do http_access logu (Content-Length alebo telo).'],
                ],
            ],
            'feeds' => [
                'label' => 'RSS & Sitemap',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Povoliť feedy', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = RSS a sitemap.xml sú dostupné. Vypnuté = feedy vracajú 404.'],
                    ['key' => 'title', 'type' => 'string', 'label' => 'Názov RSS kanála', 'default' => '', 'rules' => ['string', 'max:120'], 'help' => 'Prázdne = názov stránky z všeobecných nastavení.'],
                    ['key' => 'description', 'type' => 'text', 'label' => 'Popis RSS kanála', 'default' => '', 'rules' => ['string', 'max:500']],
                    ['key' => 'itemsLimit', 'type' => 'int', 'label' => 'Počet položiek v RSS', 'default' => 20, 'rules' => ['required', 'int', 'min:1', 'max:100']],
                    ['key' => 'includePages', 'type' => 'bool', 'label' => 'Sitemap: podstránky', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = statické stránky sú v sitemap. Vypnuté = stránky v sitemap chýbajú.'],
                    ['key' => 'includeArticles', 'type' => 'bool', 'label' => 'RSS/Sitemap: články', 'default' => true, 'rules' => ['bool'], 'help' => 'Zapnuté = články v RSS a sitemap. Vypnuté = články v feedoch chýbajú.'],
                ],
            ],
            'seo' => [
                'label' => 'SEO',
                'fields' => [
                    ['key' => 'titleTemplate', 'type' => 'string', 'label' => 'Šablóna titulku', 'default' => '%title% | %siteName%', 'rules' => ['required', 'string', 'max:120'], 'help' => 'Placeholders: %title%, %siteName%'],
                    ['key' => 'defaultDescription', 'type' => 'text', 'label' => 'Predvolený meta popis', 'default' => '', 'rules' => ['string', 'max:300']],
                    ['key' => 'defaultImage', 'type' => 'url', 'label' => 'Predvolený OG obrázok (URL)', 'default' => '', 'rules' => ['url', 'max:512']],
                    ['key' => 'robotsDefault', 'type' => 'string', 'label' => 'Robots (predvolene)', 'default' => 'index,follow', 'rules' => ['required', 'string', 'max:64']],
                    ['key' => 'allowSearchIndexing', 'type' => 'bool', 'label' => 'Povoliť indexovanie vyhľadávačmi', 'default' => true, 'rules' => ['bool'], 'help' => 'Vypnuté = robots.txt obsahuje Disallow: / a meta tagy noindex (okrem stránok s vlastným noIndex).'],
                    ['key' => 'twitterCard', 'type' => 'enum', 'label' => 'Twitter card typ', 'default' => 'summary_large_image', 'options' => ['summary', 'summary_large_image'], 'rules' => ['required', 'in:summary,summary_large_image']],
                ],
            ],
            'media' => [
                'label' => 'Media / DAM',
                'fields' => [
                    ['key' => 'storageDriver', 'type' => 'enum', 'label' => 'Media storage driver', 'default' => 'local', 'options' => ['local', 's3'], 'rules' => ['required', 'in:local,s3'], 'help' => 'local = flat-file binaries under media/. s3 = S3-compatible object storage when bucket, region, and credentials are configured; otherwise falls back to local.'],
                    ['key' => 's3Endpoint', 'type' => 'url', 'label' => 'S3 endpoint URL', 'default' => '', 'rules' => ['url', 'max:512'], 'help' => 'Optional custom endpoint (MinIO, R2, etc.). Must pass OutboundUrlGuard. Leave empty for AWS.'],
                    ['key' => 's3Region', 'type' => 'string', 'label' => 'S3 region', 'default' => '', 'rules' => ['string', 'max:64']],
                    ['key' => 's3Bucket', 'type' => 'string', 'label' => 'S3 bucket', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 's3KeyId', 'type' => 'string', 'label' => 'S3 access key ID', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 's3Secret', 'type' => 'password', 'label' => 'S3 secret access key', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 's3PathStyle', 'type' => 'bool', 'label' => 'S3 path-style addressing', 'default' => false, 'rules' => ['bool']],
                    ['key' => 's3PublicBaseUrl', 'type' => 'url', 'label' => 'S3 public base URL', 'default' => '', 'rules' => ['url', 'max:512'], 'help' => 'CDN or public bucket URL. Rejects javascript: and invalid schemes when validated.'],
                    ['key' => 's3Visibility', 'type' => 'enum', 'label' => 'S3 default visibility', 'default' => 'private', 'options' => ['private', 'public'], 'rules' => ['required', 'in:private,public']],
                    ['key' => 'allowedMimeTypes', 'type' => 'text', 'label' => 'Povolené MIME typy', 'default' => 'image/jpeg,image/png,image/gif,image/webp,image/svg+xml,application/pdf,video/mp4,video/webm', 'rules' => ['required', 'string', 'max:2000'], 'help' => 'Oddeľte čiarkou. Video: video/mp4,video/webm (It.79). Ovplyvňuje upload v Media Library.'],
                    ['key' => 'maxUploadSizeKb', 'type' => 'int', 'label' => 'Max. veľkosť uploadu (KB)', 'default' => 5120, 'rules' => ['required', 'int', 'min:64', 'max:51200'], 'help' => '5120 KB = 5 MB. Platí pre obrázky a PDF, nie video.'],
                    ['key' => 'maxVideoUploadSizeKb', 'type' => 'int', 'label' => 'Max. veľkosť video uploadu (KB)', 'default' => 102400, 'rules' => ['required', 'int', 'min:1024', 'max:524288'], 'help' => '102400 KB = 100 MB. Samostatný limit pre video/mp4 a video/webm (It.79).'],
                    ['key' => 'videoPosterRequired', 'type' => 'bool', 'label' => 'Vyžadovať poster pre video v editore', 'default' => false, 'rules' => ['bool'], 'help' => 'Rezervované pre budúcu validáciu v editore (It.79).'],
                    ['key' => 'stockImagesEnabled', 'type' => 'bool', 'label' => 'Povoliť stock knižnicu', 'default' => true, 'rules' => ['bool'], 'help' => 'Tlačidlo „Generovať z knižnice“ v Media Library.'],
                    ['key' => 'stockImageTopic', 'type' => 'enum', 'label' => 'Téma stock obrázkov', 'default' => 'tech', 'options' => ['tech', 'business', 'food', 'travel', 'health', 'nature', 'general'], 'rules' => ['required', 'in:tech,business,food,travel,health,nature,general'], 'help' => 'Obrázky sa vyberajú podľa zamerania webu (IT, varenie, cestovanie…).'],
                    ['key' => 'documentsEnabled', 'type' => 'bool', 'label' => 'Povoliť dokumenty (It.96)', 'default' => true, 'rules' => ['bool'], 'help' => 'PDF, Office Open XML, OpenDocument a editovateľný text (.txt, .md) v Media Library.'],
                    ['key' => 'maxDocumentUploadSizeKb', 'type' => 'int', 'label' => 'Max. veľkosť dokumentu (KB)', 'default' => 20480, 'rules' => ['required', 'int', 'min:64', 'max:524288'], 'help' => '20480 KB = 20 MB. Samostatný limit oproti obrázkom.'],
                    ['key' => 'documentMimeTypes', 'type' => 'text', 'label' => 'Povolené MIME typy dokumentov', 'default' => 'application/pdf,text/plain,text/markdown,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/vnd.oasis.opendocument.text,application/vnd.oasis.opendocument.spreadsheet,application/vnd.oasis.opendocument.presentation', 'rules' => ['string', 'max:2000'], 'help' => 'Oddeľte čiarkou. Legacy .doc/.xls/.ppt nie sú podporované.'],
                    ['key' => 'autoOptimizeOnUpload', 'type' => 'bool', 'label' => 'Auto-kompresia obrázkov pri upload-e', 'default' => true, 'rules' => ['bool'], 'help' => 'JPEG/PNG/WebP sa pri nahrávaní prekódujú cez GD (ak je menšia veľkosť). SVG a PDF sa nemenia.'],
                    ['key' => 'autoOptimizeMaxEdgePx', 'type' => 'int', 'label' => 'Max. hrana obrázka pri upload-e (px)', 'default' => 3840, 'rules' => ['int', 'min:0', 'max:8192'], 'help' => '0 = len kompresia bez zmenšenia rozmeru. Inak sa zachová pomer strán.'],
                    ['key' => 'jpegQuality', 'type' => 'int', 'label' => 'JPEG kvalita pri upload-e', 'default' => 82, 'rules' => ['int', 'min:60', 'max:95']],
                    ['key' => 'webpQuality', 'type' => 'int', 'label' => 'WebP kvalita pri upload-e', 'default' => 82, 'rules' => ['int', 'min:60', 'max:95']],
                ],
            ],
            'sso' => [
                'label' => 'SSO / OAuth',
                'fields' => [
                    ['key' => 'enabled', 'type' => 'bool', 'label' => 'Povoliť SSO prihlásenie', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = externé prihlásenie je dostupné (podľa zapnutých providerov). Vypnuté = len lokálne účty.'],
                    ['key' => 'defaultRole', 'type' => 'enum', 'label' => 'Predvolená rola (nový účet)', 'default' => 'EDITOR', 'options' => ['USER', 'EDITOR', 'ADMIN'], 'rules' => ['required', 'in:USER,EDITOR,ADMIN']],
                    ['key' => 'githubEnabled', 'type' => 'bool', 'label' => 'GitHub OAuth', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = tlačidlo „Prihlásiť cez GitHub“. Vypnuté = GitHub login skrytý.'],
                    ['key' => 'githubClientId', 'type' => 'string', 'label' => 'GitHub Client ID', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'githubClientSecret', 'type' => 'password', 'label' => 'GitHub Client Secret', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'genericEnabled', 'type' => 'bool', 'label' => 'Generic OAuth2', 'default' => false, 'rules' => ['bool'], 'help' => 'Zapnuté = Generic OAuth2 provider podľa nižšie zadaných údajov. Vypnuté = provider vypnutý.'],
                    ['key' => 'genericName', 'type' => 'string', 'label' => 'Generic provider name', 'default' => 'OAuth', 'rules' => ['string', 'max:64']],
                    ['key' => 'genericClientId', 'type' => 'string', 'label' => 'Generic Client ID', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'genericClientSecret', 'type' => 'password', 'label' => 'Generic Client Secret', 'default' => '', 'rules' => ['string', 'max:255']],
                    ['key' => 'genericAuthorizeUrl', 'type' => 'url', 'label' => 'Authorize URL', 'default' => '', 'rules' => ['url', 'max:512']],
                    ['key' => 'genericTokenUrl', 'type' => 'url', 'label' => 'Token URL', 'default' => '', 'rules' => ['url', 'max:512']],
                    ['key' => 'genericUserInfoUrl', 'type' => 'url', 'label' => 'UserInfo URL', 'default' => '', 'rules' => ['url', 'max:512']],
                    ['key' => 'genericScope', 'type' => 'string', 'label' => 'OAuth scope', 'default' => 'openid email profile', 'rules' => ['string', 'max:255']],
                ],
            ],
            'cmsInfo' => [
                'label' => 'PaginiumCMS – info',
                'informational' => true,
                'fields' => [],
            ],
            'systemUpdate' => [
                'label' => 'System update (production deploy)',
                'superAdminOnly' => true,
                'fields' => [
                    ['key' => 'deployEnabled', 'type' => 'bool', 'label' => 'Enable admin deploy', 'default' => false, 'rules' => ['bool'], 'help' => 'SUPER_ADMIN can enqueue code deploy from Platform → System update. Ignored when DEMO_MODE=true.'],
                    ['key' => 'githubOwner', 'type' => 'string', 'label' => 'GitHub owner', 'default' => 'techberode', 'rules' => ['string', 'max:120']],
                    ['key' => 'githubRepo', 'type' => 'string', 'label' => 'GitHub repository', 'default' => 'paginiumcms-architecture', 'rules' => ['string', 'max:120']],
                    ['key' => 'githubToken', 'type' => 'password', 'label' => 'GitHub token (repo read)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Optional when a GitHub deploy key is mounted (GITHUB_DEPLOY_SSH_KEY_PATH). A leftover invalid PAT makes admin Verify/Deploy rewrite git@ to HTTPS and fail. Use Clear stored secret, then Save. Needed only for release API compare or HTTPS fetch without a deploy key.'],
                    ['key' => 'defaultBranch', 'type' => 'string', 'label' => 'Default branch', 'default' => 'main', 'rules' => ['required', 'string', 'max:120']],
                    ['key' => 'allowDeployMain', 'type' => 'bool', 'label' => 'Allow deploy from branch (origin/…)', 'default' => false, 'rules' => ['bool']],
                    ['key' => 'allowDeployTags', 'type' => 'bool', 'label' => 'Allow deploy from semver tags', 'default' => true, 'rules' => ['bool']],
                    ['key' => 'stackDir', 'type' => 'string', 'label' => 'Docker stack directory (host path)', 'default' => '', 'rules' => ['string', 'max:512'], 'help' => 'Absolute path to compose stack on the host, e.g. /var/lib/docker/compose/paginiumcms — required for admin UI deploy to restart PHP. Falls back to STACK_DIR env when empty.'],
                    ['key' => 'backendPort', 'type' => 'string', 'label' => 'Backend health port', 'default' => '8089', 'rules' => ['string', 'max:8'], 'help' => 'Port for post-deploy health check (default 8089). Falls back to BACKEND_PORT env.'],
                    ['key' => 'webhookDeployEnabled', 'type' => 'bool', 'label' => 'Enable GitHub release webhook deploy', 'default' => false, 'rules' => ['bool'], 'help' => 'When enabled, POST /api/webhooks/github/release queues deploy on release published (HMAC secret required). When disabled, GitHub deliveries are acknowledged and ignored — use Check remote in admin to see new tags.'],
                    ['key' => 'githubWebhookSecret', 'type' => 'password', 'label' => 'GitHub webhook secret', 'default' => '', 'rules' => ['string', 'max:255'], 'help' => 'Same secret as configured in GitHub → Settings → Webhooks → Secret. Never logged.'],
                    ['key' => 'remoteCheckIntervalHours', 'type' => 'int', 'label' => 'Remote version check interval (hours)', 'default' => 0, 'rules' => ['required', 'int', 'min:0', 'max:168'], 'help' => '0 = manual only (dashboard banner Recheck and System update → Check remote). When > 0, the banner shows a stale hint after this many hours since the last check — it does not call GitHub automatically. Max 168.'],
                ],
            ],
        ];
    }

    /**
     * Predvolené hodnoty po skupinách.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        $defaults = [];
        foreach (self::groups() as $group => $definition) {
            foreach ($definition['fields'] as $field) {
                $defaults[$group][$field['key']] = $field['default'];
            }
        }

        return $defaults;
    }

    /**
     * Validačné pravidlá pre jednu skupinu (pole => zoznam pravidiel).
     *
     * @return array<string, list<string>>
 */public static function rulesFor(string $group): array
    {
        $rules = [];
        foreach (self::groups()[$group]['fields'] ?? [] as $field) {
            $rules[$field['key']] = $field['rules'];
        }

        return $rules;
    }

    public static function hasGroup(string $group): bool
    {
        return isset(self::groups()[$group]);
    }

    public static function isSuperAdminOnly(string $group): bool
    {
        return (self::groups()[$group]['superAdminOnly'] ?? false) === true;
    }

    public static function isInformational(string $group): bool
    {
        return (self::groups()[$group]['informational'] ?? false) === true;
    }

    public static function isEditorAccessible(string $group): bool
    {
        return $group === 'editor';
    }

    public static function isEditorOnlyUser(?User $user): bool
    {
        if (!$user instanceof User) {
            return false;
        }

        $roles = $user->getRoles();

        return in_array('EDITOR', $roles, true)
            && !in_array('ADMIN', $roles, true)
            && !in_array('SUPER_ADMIN', $roles, true);
    }

    public static function userCanAccessGroup(?User $user, string $group): bool
    {
        if ($user === null) {
            return false;
        }

        if (self::isSuperAdminOnly($group) && !in_array('SUPER_ADMIN', $user->getRoles(), true)) {
            return false;
        }

        if (self::isEditorOnlyUser($user)) {
            return self::isEditorAccessible($group);
        }

        return in_array('ADMIN', $user->getRoles(), true)
            || in_array('SUPER_ADMIN', $user->getRoles(), true);
    }

    /**
     * @param array<string, SettingGroup> $schema
     * @return array<string, SettingGroup>
     */
    public static function filterSchemaForUser(array $schema, ?User $user): array
    {
        if ($user instanceof User && in_array('SUPER_ADMIN', $user->getRoles(), true)) {
            return $schema;
        }

        if (self::isEditorOnlyUser($user)) {
            return isset($schema['editor']) ? ['editor' => $schema['editor']] : [];
        }

        foreach ($schema as $group => $definition) {
            if (($definition['superAdminOnly'] ?? false) === true) {
                unset($schema[$group]);
            }
        }

        return $schema;
    }

    /**
     * @param array<string, array<int|string, mixed>> $values
     * @return array<string, array<int|string, mixed>>
     */
    public static function filterValuesForUser(array $values, ?User $user): array
    {
        if ($user instanceof User && in_array('SUPER_ADMIN', $user->getRoles(), true)) {
            return $values;
        }

        if (self::isEditorOnlyUser($user)) {
            return isset($values['editor']) ? ['editor' => $values['editor']] : [];
        }

        foreach (array_keys($values) as $group) {
            if (self::isSuperAdminOnly($group)) {
                unset($values[$group]);
            }
        }

        return $values;
    }

    /**
     * Mapa citlivých polí (typ `password`) na šifrovanie „at-rest".
     * Kľúč = skupina, hodnota = zoznam názvov polí, ktoré treba šifrovať.
     *
     * @return array<string, list<string>>
     */
    public static function secretKeys(): array
    {
        $secrets = [];
        foreach (self::groups() as $group => $definition) {
            foreach ($definition['fields'] as $field) {
                if ($field['type'] === 'password') {
                    $secrets[$group][] = (string) $field['key'];
                }
            }
        }

        return $secrets;
    }

    /**
     * Je pole v danej skupine citlivé (typ `password`)?
     */
    public static function isSecretField(string $group, string $key): bool
    {
        return in_array($key, self::secretKeys()[$group] ?? [], true);
    }
}
