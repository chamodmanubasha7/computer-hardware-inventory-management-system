<?php

namespace App\Controllers;

use App\Models\SiteSettingModel;

/**
 * Cookie consent: the public policy pages, the endpoint that records a visitor's choice, and the
 * Admin settings page.
 *
 * The visitor's choice itself is kept in their first-party "hw_cookie_consent" cookie (set by
 * app.js), so it works for guests and signed-in users alike. Every choice is also logged in
 * cookie_consents with its date, categories, consent version and expiry.
 */
class CookieConsentController extends BaseController
{
    private const ACTIONS = ['accept_all', 'reject_optional', 'custom'];

    /** Factual list of the cookies this website actually sets. */
    public function cookies()
    {
        $settings = (new SiteSettingModel())->cookieSettings();

        return view('legal/cookies', [
            'title' => 'Cookie Policy',
            'settings' => $settings,
            'sessionMinutes' => (int) round(config('Session')->expiration / 60),
            'csrfMinutes' => (int) round(config('Security')->expires / 60),
        ]);
    }

    /**
     * Records a consent choice. Exempt from the CSRF filter (Config\Filters): it only appends a
     * consent record and changes nothing on any account, and a token check would rotate the
     * page's CSRF token and break the other forms on the page.
     */
    public function record()
    {
        $throttler = service('throttler');
        if (! $throttler->check('cookie-consent-' . md5((string) $this->request->getIPAddress()), 30, 60)) {
            return $this->response->setStatusCode(429)->setJSON(['ok' => false]);
        }

        $input = $this->request->getJSON(true);
        if (! is_array($input)) {
            $input = $this->request->getPost();
        }

        $consentId = strtolower((string) ($input['id'] ?? ''));
        $action = (string) ($input['action'] ?? '');
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $consentId) || ! in_array($action, self::ACTIONS, true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }

        $flag = static fn (string $key): int => ! empty($input[$key]) && $input[$key] !== 'false' ? 1 : 0;
        $choices = ['functional' => $flag('functional'), 'analytics' => $flag('analytics'), 'marketing' => $flag('marketing')];
        // Keep the action consistent with the categories actually chosen.
        if ($action === 'accept_all' && array_sum($choices) !== 3) {
            $action = 'custom';
        } elseif ($action === 'reject_optional' && array_sum($choices) !== 0) {
            $action = 'custom';
        }

        $settings = (new SiteSettingModel())->cookieSettings();
        $now = time();
        $expires = $now + max(1, (int) $settings['cookie_expiry_days']) * 86400;
        $userId = session()->get('logged_in') ? (int) session()->get('user_id') : null;

        db_connect()->table('cookie_consents')->insert([
            'consent_id' => $consentId,
            'user_id' => $userId ?: null,
            'action' => $action,
            'functional' => $choices['functional'],
            'analytics' => $choices['analytics'],
            'marketing' => $choices['marketing'],
            'policy_version' => (int) $settings['cookie_version'],
            'expires_at' => date('Y-m-d H:i:s', $expires),
            'created_at' => date('Y-m-d H:i:s', $now),
        ]);

        return $this->response->setJSON(['ok' => true, 'expires_at' => date('c', $expires)]);
    }

    public function settings()
    {
        $db = db_connect();
        $since = date('Y-m-d H:i:s', strtotime('-30 days'));
        $summary = $db->table('cookie_consents')
            ->select('action, COUNT(*) AS total')
            ->where('created_at >=', $since)
            ->groupBy('action')
            ->get()->getResultArray();

        return view('cookie-settings/index', [
            'title' => 'Cookie Settings',
            'settings' => (new SiteSettingModel())->cookieSettings(),
            'summary' => array_column($summary, 'total', 'action'),
            'recent' => $db->table('cookie_consents c')
                ->select('c.*, u.name AS user_name')
                ->join('users u', 'u.id = c.user_id', 'left')
                ->orderBy('c.id', 'DESC')
                ->limit(15)
                ->get()->getResultArray(),
            'maxDays' => SiteSettingModel::MAX_EXPIRY_DAYS,
        ]);
    }

    public function saveSettings()
    {
        $urlFields = [
            'cookie_privacy_url' => 'Privacy Policy link',
            'cookie_policy_url' => 'Cookie Policy link',
            'cookie_terms_url' => 'Terms & Conditions link',
            'cookie_read_more_url' => 'Read More link',
        ];
        $rules = [
            'cookie_title' => ['label' => 'Popup title', 'rules' => 'required|max_length[120]'],
            'cookie_description' => ['label' => 'Popup description', 'rules' => 'required|max_length[1000]'],
            'cookie_expiry_days' => ['label' => 'Consent lifetime (days)', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[' . SiteSettingModel::MAX_EXPIRY_DAYS . ']'],
            'analytics_ga_id' => 'permit_empty|regex_match[/^G-[A-Z0-9]{4,20}$/]',
        ];
        foreach ($urlFields as $key => $label) {
            $rules[$key] = ['label' => $label, 'rules' => 'required|max_length[255]'];
        }
        $messages = [
            'analytics_ga_id' => ['regex_match' => 'Enter a Google Analytics 4 measurement ID such as G-ABC123XYZ, or leave it empty.'],
        ];

        $post = $this->request->getPost();
        $post['analytics_ga_id'] = strtoupper(trim((string) ($post['analytics_ga_id'] ?? '')));
        foreach (array_keys($rules) as $key) {
            $post[$key] = trim((string) ($post[$key] ?? ''));
        }

        $errors = $this->validateData($post, $rules, $messages) ? [] : $this->validator->getErrors();
        // Links: a path on this site ("/cookie-policy") or a full http(s) address; nothing else
        // (no javascript: or protocol-relative links).
        foreach ($urlFields as $key => $label) {
            $url = $post[$key];
            $sitePath = preg_match('#^/(?!/)[A-Za-z0-9\-._~/?\#=&%+]*$#', $url) === 1;
            $webUrl = preg_match('#^https?://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false && ! preg_match('/[\s<>"\']/', $url);
            if ($url !== '' && ! $sitePath && ! $webUrl && ! isset($errors[$key])) {
                $errors[$key] = $label . ': use a site path starting with / or a full http(s) address.';
            }
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('error', implode(' ', $errors));
        }

        $model = new SiteSettingModel();
        $current = $model->cookieSettings();
        $values = array_intersect_key($post, $rules);
        $values['cookie_expiry_days'] = (string) (int) $values['cookie_expiry_days'];

        $renew = $this->request->getPost('renew_consent') === '1';
        if ($renew) {
            $values['cookie_version'] = (string) ((int) $current['cookie_version'] + 1);
        }

        $model->saveSettings($values, (int) session()->get('user_id'));
        write_audit('UPDATE', 'CookieSettings', null, 'Updated cookie consent settings' . ($renew ? ' and asked all visitors to choose again (version ' . $values['cookie_version'] . ')' : '') . '.');

        return redirect()->to('admin/cookie-settings')->with('success', $renew
            ? 'Cookie settings saved. Every visitor will be asked for their cookie choice again.'
            : 'Cookie settings saved.');
    }
}
