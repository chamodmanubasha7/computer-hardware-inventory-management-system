<?php
/**
 * Cookie consent popup and preferences panel (driven by app.js). Hidden until the script finds no
 * valid choice in the visitor's "hw_cookie_consent" cookie. Optional scripts are printed as
 * type="text/plain" with data-cookie-category and are only activated after that category is
 * accepted.
 */
use App\Models\SiteSettingModel;

$cookie = (new SiteSettingModel())->cookieSettings();
$categories = [
    'functional' => ['Functional', 'Remember optional settings and preferences to make the website more convenient to use.'],
    'analytics' => ['Analytics', 'Help us understand how visitors use the website, such as which pages are viewed, so we can improve it.'],
    'marketing' => ['Marketing', 'Used to show relevant offers and to measure promotional campaigns.'],
];
$links = [
    'Privacy Policy' => $cookie['cookie_privacy_url'],
    'Cookie Policy' => $cookie['cookie_policy_url'],
    'Terms & Conditions' => $cookie['cookie_terms_url'],
    'Read More' => $cookie['cookie_read_more_url'],
];
?>
<div class="cookie-consent" id="cookieConsent" hidden
     data-cookie-consent
     data-version="<?= (int) $cookie['cookie_version'] ?>"
     data-expiry-days="<?= (int) $cookie['cookie_expiry_days'] ?>"
     data-endpoint="<?= esc(site_url('cookie-consent'), 'attr') ?>">
    <div class="cookie-consent__card" role="dialog" aria-modal="false" aria-labelledby="cookieConsentTitle" aria-describedby="cookieConsentText">
        <section class="cookie-consent__view" data-cookie-view="main">
            <h2 class="cookie-consent__title" id="cookieConsentTitle"><?= esc($cookie['cookie_title']) ?></h2>
            <p class="cookie-consent__text" id="cookieConsentText"><?= esc($cookie['cookie_description']) ?></p>
            <nav class="cookie-consent__links" aria-label="Privacy information">
                <?php foreach ($links as $label => $url): ?>
                    <a href="<?= esc(SiteSettingModel::link($url), 'attr') ?>"<?= str_starts_with($url, 'http') ? ' target="_blank" rel="noopener"' : '' ?>><?= esc($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="cookie-consent__actions">
                <button type="button" class="cookie-btn" data-cookie-action="manage">Manage Cookie Preferences</button>
                <button type="button" class="cookie-btn" data-cookie-action="accept-all">Allow All</button>
            </div>
        </section>

        <section class="cookie-consent__view" data-cookie-view="preferences" hidden>
            <h2 class="cookie-consent__title" id="cookiePreferencesTitle" tabindex="-1">Manage Cookie Preferences</h2>
            <p class="cookie-consent__text">Choose which optional cookies you allow. Strictly necessary cookies are always on because the website needs them to work. You can change these choices at any time from <strong>Cookie Settings</strong> at the bottom of the page.</p>

            <div class="cookie-consent__categories">
                <div class="cookie-category">
                    <div class="cookie-category__head">
                        <h3 class="cookie-category__name" id="cookieCatNecessary">Strictly Necessary</h3>
                        <span class="cookie-category__always">Always active</span>
                    </div>
                    <p class="cookie-category__text">Needed for the website to work: keeping you signed in, your shopping cart and checkout, protecting forms, and remembering your cookie choice. These cannot be switched off.</p>
                </div>
                <?php foreach ($categories as $key => [$name, $text]): ?>
                    <div class="cookie-category">
                        <div class="cookie-category__head">
                            <label class="cookie-category__name" for="cookieCat_<?= $key ?>"><?= esc($name) ?></label>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input cookie-switch" type="checkbox" role="switch" id="cookieCat_<?= $key ?>" data-cookie-category-toggle="<?= $key ?>" aria-describedby="cookieCatText_<?= $key ?>">
                            </div>
                        </div>
                        <p class="cookie-category__text" id="cookieCatText_<?= $key ?>"><?= esc($text) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <p class="cookie-consent__status" data-cookie-status aria-live="polite"></p>

            <div class="cookie-consent__actions cookie-consent__actions--panel">
                <button type="button" class="cookie-btn" data-cookie-action="save">Save My Preferences</button>
                <button type="button" class="cookie-btn" data-cookie-action="accept-all">Accept All</button>
                <button type="button" class="cookie-btn" data-cookie-action="reject-optional">Reject Optional Cookies</button>
            </div>
            <button type="button" class="cookie-consent__back" data-cookie-action="back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back</button>
        </section>
    </div>
</div>

<?php if ($cookie['analytics_ga_id'] !== ''): ?>
    <?php /* Google Analytics: inactive (type="text/plain") until the visitor allows Analytics cookies. */ ?>
    <script type="text/plain" data-cookie-category="analytics" data-src="https://www.googletagmanager.com/gtag/js?id=<?= esc($cookie['analytics_ga_id'], 'url') ?>"></script>
    <script type="text/plain" data-cookie-category="analytics">
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?= esc($cookie['analytics_ga_id'], 'js') ?>', { anonymize_ip: true });
    </script>
<?php endif; ?>
