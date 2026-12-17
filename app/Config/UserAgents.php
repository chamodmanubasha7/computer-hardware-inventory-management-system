<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class UserAgents extends BaseConfig
{
    public array $platforms = [
        'windows nt 10.0' => 'Windows 10',
        'windows nt 6.3' => 'Windows 8.1',
        'windows nt 6.2' => 'Windows 8',
        'windows nt 6.1' => 'Windows 7',
        'windows nt 6.0' => 'Windows Vista',
        'windows nt 5.2' => 'Windows 2003',
        'windows nt 5.1' => 'Windows XP',
        'windows nt 5.0' => 'Windows 2000',
        'windows phone' => 'Windows Phone',
        'android' => 'Android',
        'blackberry' => 'BlackBerry',
        'iphone' => 'iOS',
        'ipad' => 'iOS',
        'ipod' => 'iOS',
        'os x' => 'Mac OS X',
        'freebsd' => 'FreeBSD',
        'linux' => 'Linux',
        'debian' => 'Debian',
        'unix' => 'Unknown Unix OS',
    ];

    public array $browsers = [
        'OPR' => 'Opera',
        'Edge' => 'Spartan',
        'Edg' => 'Edge',
        'Chrome' => 'Chrome',
        'Opera.*?Version' => 'Opera',
        'Opera' => 'Opera',
        'MSIE' => 'Internet Explorer',
        'Internet Explorer' => 'Internet Explorer',
        'Trident.* rv' => 'Internet Explorer',
        'Firefox' => 'Firefox',
        'Safari' => 'Safari',
        'Mozilla' => 'Mozilla',
        'Konqueror' => 'Konqueror',
        'Lynx' => 'Lynx',
        'Vivaldi' => 'Vivaldi',
    ];

    public array $mobiles = [
        'motorola' => 'Motorola',
        'nokia' => 'Nokia',
        'palm' => 'Palm',
        'iphone' => 'Apple iPhone',
        'ipad' => 'iPad',
        'ipod' => 'Apple iPod Touch',
        'blackberry' => 'BlackBerry',
        'samsung' => 'Samsung',
        'android' => 'Android',
        'symbian' => 'Symbian',
        'windows ce' => 'Windows CE',
        'mobile' => 'Generic Mobile',
        'wireless' => 'Generic Mobile',
        'smartphone' => 'Generic Mobile',
        'cellphone' => 'Generic Mobile',
    ];

    public array $robots = [
        'googlebot' => 'Googlebot',
        'msnbot' => 'MSNBot',
        'baiduspider' => 'Baiduspider',
        'bingbot' => 'Bing',
        'bingpreview' => 'BingPreview',
        'slurp' => 'Inktomi Slurp',
        'yahoo' => 'Yahoo',
        'yandex' => 'YandexBot',
        'duckduckbot' => 'DuckDuckBot',
        'bot' => 'Generic Bot',
        'crawler' => 'Generic Crawler',
        'spider' => 'Generic Spider',
    ];
}
