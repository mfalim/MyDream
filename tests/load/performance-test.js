import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { Trend } from 'k6/metrics';

/**
 * MyDream Wedding Organizer - All-in-One k6 Performance Testing Suite
 *
 * Profil pengujian (pilih lewat -e PROFILE=...):
 *   1. smoke      : Cek fungsi & baseline ringan (5 VU, ~35 detik)
 *   2. load       : Beban normal hingga ramai (20 -> 50 VU, ~3 menit) [default]
 *   3. stress     : Beban tinggi di atas kapasitas normal (30 -> 80 -> 150 VU, ~3 menit)
 *   4. spike      : Lonjakan trafik mendadak & uji pemulihan/recovery (10 -> 150 -> 10 VU, ~2 menit)
 *   5. soak       : Ketahanan beban stabil jangka panjang / endurance (25 VU, default 10m; ubah via -e SOAK_DURATION=30m)
 *   6. breakpoint : Pencarian batas kapasitas maksimum server (20 -> 60 -> 100 -> 150 -> 200 -> 250 VU)
 *
 * Cakupan lengkap (8 grup: Web Publik, Client, Member, Vendor, Admin + Mobile API Publik, Client, Member):
 *   1. Web Publik           : /, /store, /paket, /vendor, /inspirasi, /event, /blog, /tentang-kami, /login, /user/explore-vendor
 *   2. Web Client           : /user/dashboard, /user/konfirmasi-vendor, /user/rundown-timeline, /user/ulasan,
 *                             /user/riwayat-pembelian, /user/tagihan, /user/inspirasi, /user/cart
 *   3. Web Member           : /member/dashboard
 *   4. Web Vendor           : /vendor/dashboard, /vendor/kas, /vendor/kalender, /vendor/tracking, /vendor/profil
 *   5. Web Admin            : /admin/dashboard, /admin/events, /admin/calendar, /admin/tracking, /admin/organizer-event,
 *                             /admin/payments, /admin/payroll, /admin/members, /admin/member-categories, /admin/vendors,
 *                             /admin/packages, /admin/categories, /admin/articles, /admin/public-events, /admin/inspirations
 *   6. Mobile API Publik    : /api/home, /api/about, /api/catalog, /api/catalog/categories, /api/catalog/packages,
 *                             /api/store, /api/content/articles, /api/content/events, /api/content/inspirations
 *   7. Mobile API Client    : /api/client/dashboard, /api/client/profile, /api/client/bookings, /api/client/events,
 *                             /api/client/reviews, /api/cart, /api/notifications, /api/me
 *   8. Mobile API Member    : /api/member/dashboard, /api/notifications, /api/me
 *
 * Contoh jalankan:
 *   k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=smoke tests/load/performance-test.js
 *   k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=load tests/load/performance-test.js
 *   k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=stress tests/load/performance-test.js
 *   k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=spike tests/load/performance-test.js
 *   k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=soak -e SOAK_DURATION=10m tests/load/performance-test.js
 *   k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=breakpoint tests/load/performance-test.js
 *
 * Tips Grafana Dashboard (real-time):
 *   K6_WEB_DASHBOARD=true k6 run -e BASE_URL=https://mydreamorganizer.duckdns.org -e PROFILE=spike tests/load/performance-test.js
 */

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/+$/, '');
const PROFILE = (__ENV.PROFILE || 'load').toLowerCase();
const SOAK_DURATION = __ENV.SOAK_DURATION || '10m';
const SOAK_VUS = Number(__ENV.SOAK_VUS || 25);

const PROFILES = {
    smoke: [
        { duration: '10s', target: 5 },
        { duration: '20s', target: 5 },
        { duration: '5s', target: 0 },
    ],
    load: [
        { duration: '30s', target: 20 },
        { duration: '1m', target: 20 },
        { duration: '1m', target: 50 },
        { duration: '30s', target: 0 },
    ],
    stress: [
        { duration: '30s', target: 30 },
        { duration: '1m', target: 80 },
        { duration: '1m', target: 150 },
        { duration: '30s', target: 0 },
    ],
    spike: [
        { duration: '20s', target: 10 },
        { duration: '10s', target: 150 },
        { duration: '45s', target: 150 },
        { duration: '10s', target: 10 },
        { duration: '45s', target: 10 },
        { duration: '10s', target: 0 },
    ],
    soak: [
        { duration: '1m', target: SOAK_VUS },
        { duration: SOAK_DURATION, target: SOAK_VUS },
        { duration: '30s', target: 0 },
    ],
    breakpoint: [
        { duration: '30s', target: 20 },
        { duration: '45s', target: 60 },
        { duration: '45s', target: 100 },
        { duration: '45s', target: 150 },
        { duration: '45s', target: 200 },
        { duration: '45s', target: 250 },
        { duration: '30s', target: 0 },
    ],
};

const THRESHOLDS_BY_PROFILE = {
    smoke: {
        http_req_failed: ['rate<0.01'],
        mydream_web_public_duration: ['p(95)<1200'],
        mydream_api_public_duration: ['p(95)<600'],
    },
    load: {
        http_req_failed: ['rate<0.01'],
        mydream_web_public_duration: ['p(95)<1500'],
        mydream_api_public_duration: ['p(95)<800'],
    },
    stress: {
        http_req_failed: ['rate<0.05'],
        mydream_web_public_duration: ['p(95)<3000'],
        mydream_api_public_duration: ['p(95)<1500'],
    },
    spike: {
        http_req_failed: ['rate<0.05'],
        mydream_web_public_duration: ['p(95)<3000'],
        mydream_api_public_duration: ['p(95)<1500'],
    },
    soak: {
        http_req_failed: ['rate<0.01'],
        mydream_web_public_duration: ['p(95)<1500'],
        mydream_api_public_duration: ['p(95)<800'],
    },
    breakpoint: {
        http_req_failed: [{ threshold: 'rate<0.15', abortOnFail: true, delayAbortEval: '30s' }],
        mydream_web_public_duration: ['p(95)<5000'],
        mydream_api_public_duration: ['p(95)<2500'],
    },
};

const webPublicDuration = new Trend('mydream_web_public_duration', true);
const webClientDuration = new Trend('mydream_web_client_duration', true);
const webMemberDuration = new Trend('mydream_web_member_duration', true);
const webVendorDuration = new Trend('mydream_web_vendor_duration', true);
const webAdminDuration = new Trend('mydream_web_admin_duration', true);
const apiPublicDuration = new Trend('mydream_api_public_duration', true);
const apiClientDuration = new Trend('mydream_api_client_duration', true);
const apiMemberDuration = new Trend('mydream_api_member_duration', true);

export const options = {
    stages: PROFILES[PROFILE] || PROFILES.load,
    thresholds: THRESHOLDS_BY_PROFILE[PROFILE] || THRESHOLDS_BY_PROFILE.load,
};

function loginApi(login, password) {
    if (!login || !password) return null;

    const res = http.post(
        `${BASE_URL}/api/auth/login`,
        JSON.stringify({ login, password }),
        { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } }
    );

    if (res.status !== 200) {
        console.warn(`Login API gagal untuk ${login}: HTTP ${res.status}`);
        return null;
    }

    try {
        const body = res.json();
        return body.token || body.access_token || body.data?.token || null;
    } catch (_) {
        return null;
    }
}

function loginWebCookieHeader(login, password) {
    if (!login || !password) return null;

    const jar = new http.CookieJar();
    const loginPage = http.get(`${BASE_URL}/login`, { jar });
    const match = loginPage.body && loginPage.body.match(/name="_token"\s+value="([^"]+)"/);
    if (!match) {
        console.warn(`CSRF token tidak ditemukan di /login untuk ${login}`);
        return null;
    }

    const res = http.post(
        `${BASE_URL}/login`,
        { _token: match[1], login, password },
        { jar, redirects: 0 }
    );

    if (res.status !== 302) {
        console.warn(`Login Web gagal untuk ${login}: HTTP ${res.status}`);
        return null;
    }

    const cookies = jar.cookiesForURL(BASE_URL);
    const pairs = [];
    for (const [name, values] of Object.entries(cookies)) {
        if (values && values.length > 0) {
            pairs.push(`${name}=${values[0]}`);
        }
    }

    return pairs.length > 0 ? pairs.join('; ') : null;
}

export function setup() {
    return {
        // Mobile API tokens (Client & Member saja — tanpa Admin & Vendor)
        clientApiToken: __ENV.CLIENT_TOKEN || loginApi(__ENV.CLIENT_LOGIN, __ENV.CLIENT_PASSWORD),
        memberApiToken: __ENV.MEMBER_TOKEN || loginApi(__ENV.MEMBER_LOGIN, __ENV.MEMBER_PASSWORD),

        // Web session cookies (Client, Member, Vendor, Admin)
        clientWebCookie: loginWebCookieHeader(__ENV.CLIENT_LOGIN, __ENV.CLIENT_PASSWORD),
        memberWebCookie: loginWebCookieHeader(__ENV.MEMBER_LOGIN, __ENV.MEMBER_PASSWORD),
        vendorWebCookie: loginWebCookieHeader(__ENV.VENDOR_LOGIN, __ENV.VENDOR_PASSWORD),
        adminWebCookie: loginWebCookieHeader(__ENV.ADMIN_LOGIN, __ENV.ADMIN_PASSWORD),
    };
}

function hitWebGroup(groupName, paths, cookieHeader, metric) {
    group(groupName, () => {
        const headers = cookieHeader ? { Cookie: cookieHeader } : {};
        for (const path of paths) {
            const res = http.get(`${BASE_URL}${path}`, {
                headers,
                tags: { group: groupName, endpoint: path },
            });
            metric.add(res.timings.duration);
            check(res, {
                [`${groupName} ${path} status 200`]: (r) => r.status === 200,
            });
        }
    });
}

function hitApiGroup(groupName, paths, token, metric) {
    group(groupName, () => {
        const headers = { Accept: 'application/json' };
        if (token) headers.Authorization = `Bearer ${token}`;

        for (const path of paths) {
            const res = http.get(`${BASE_URL}${path}`, {
                headers,
                tags: { group: groupName, endpoint: path },
            });
            metric.add(res.timings.duration);
            check(res, {
                [`${groupName} ${path} status 200`]: (r) => r.status === 200,
            });
        }
    });
}

export default function (data) {
    // 1. Web Publik
    hitWebGroup(
        'Web Publik',
        ['/', '/store', '/paket', '/vendor', '/inspirasi', '/event', '/blog', '/tentang-kami', '/login', '/user/explore-vendor'],
        null,
        webPublicDuration
    );

    sleep(0.4);

    // 2. Web Client Dashboard
    if (data.clientWebCookie) {
        hitWebGroup(
            'Web Client',
            [
                '/user/dashboard',
                '/user/konfirmasi-vendor',
                '/user/rundown-timeline',
                '/user/ulasan',
                '/user/riwayat-pembelian',
                '/user/tagihan',
                '/user/inspirasi',
                '/user/cart',
            ],
            data.clientWebCookie,
            webClientDuration
        );
    }

    // 3. Web Member Dashboard
    if (data.memberWebCookie) {
        hitWebGroup('Web Member', ['/member/dashboard'], data.memberWebCookie, webMemberDuration);
    }

    // 4. Web Vendor Dashboard
    if (data.vendorWebCookie) {
        hitWebGroup(
            'Web Vendor',
            ['/vendor/dashboard', '/vendor/kas', '/vendor/kalender', '/vendor/tracking', '/vendor/profil'],
            data.vendorWebCookie,
            webVendorDuration
        );
    }

    // 5. Web Admin Dashboard
    if (data.adminWebCookie) {
        hitWebGroup(
            'Web Admin',
            [
                '/admin/dashboard',
                '/admin/events',
                '/admin/calendar',
                '/admin/tracking',
                '/admin/organizer-event',
                '/admin/payments',
                '/admin/payroll',
                '/admin/members',
                '/admin/member-categories',
                '/admin/vendors',
                '/admin/packages',
                '/admin/categories',
                '/admin/articles',
                '/admin/public-events',
                '/admin/inspirations',
            ],
            data.adminWebCookie,
            webAdminDuration
        );
    }

    sleep(0.4);

    // 6. Mobile API Publik (Tanpa Admin & Vendor API)
    hitApiGroup(
        'Mobile API Publik',
        [
            '/api/home',
            '/api/about',
            '/api/catalog',
            '/api/catalog/categories',
            '/api/catalog/packages',
            '/api/store',
            '/api/content/articles',
            '/api/content/events',
            '/api/content/inspirations',
        ],
        null,
        apiPublicDuration
    );

    // 7. Mobile API Client
    if (data.clientApiToken) {
        hitApiGroup(
            'Mobile API Client',
            [
                '/api/client/dashboard',
                '/api/client/profile',
                '/api/client/bookings',
                '/api/client/events',
                '/api/client/reviews',
                '/api/cart',
                '/api/notifications',
                '/api/me',
            ],
            data.clientApiToken,
            apiClientDuration
        );
    }

    // 8. Mobile API Member
    if (data.memberApiToken) {
        hitApiGroup(
            'Mobile API Member',
            ['/api/member/dashboard', '/api/notifications', '/api/me'],
            data.memberApiToken,
            apiMemberDuration
        );
    }

    sleep(1);
}
