/** Calls /wp-json/fluent-query-logger/v2/. A failed call rejects with the error of WordPress: { code, message }. */
async function request(method, route, data = {}) {
    const {url, nonce} = window.fluentFrameworkAdmin.rest;
    const address = new URL(url + '/' + route, window.location.href);
    const options = {method, headers: {'X-WP-Nonce': nonce}};

    if (method === 'PUT') {
        // Some web servers block PUT, so WordPress also reads the method from a header.
        options.method = 'POST';
        options.headers['X-HTTP-Method-Override'] = 'PUT';
    }

    if (method === 'GET') {
        Object.entries(data).forEach(([key, value]) => address.searchParams.set(key, value));
    } else {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }

    const response = await fetch(address, options);
    const body = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw body;
    }

    return body;
}

export default {
    get: (route, data) => request('GET', route, data),
    post: (route, data) => request('POST', route, data),
    put: (route, data) => request('PUT', route, data)
};
