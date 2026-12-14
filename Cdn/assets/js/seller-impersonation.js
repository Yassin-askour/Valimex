(() => {
    const marker = document.currentScript.dataset.viewToken;
    const header = 'X-Valimex-Vendor-View';
    const isWrite = (method, url) => !/^(GET|HEAD|OPTIONS)$/i.test(method)
        && new URL(url, location.href).origin === location.origin;

    document.addEventListener('formdata', event => {
        const form = event.target;
        if (isWrite(form.method, form.action)) event.formData.set('_vendor_view', marker);
    });

    const originalFetch = window.fetch;
    window.fetch = function (input, init) {
        if (!isWrite(init?.method ?? input?.method ?? 'GET', input?.url ?? input)) {
            return originalFetch.call(this, input, init);
        }
        const headers = new Headers(init?.headers ?? input?.headers);
        headers.set(header, marker);
        return originalFetch.call(this, input, {...init, headers});
    };

    const requests = new WeakMap();
    const {open, send} = XMLHttpRequest.prototype;
    XMLHttpRequest.prototype.open = function (method, url, ...options) {
        const result = open.call(this, method, url, ...options);
        requests.set(this, isWrite(method, url));
        return result;
    };
    XMLHttpRequest.prototype.send = function (body) {
        if (requests.get(this)) this.setRequestHeader(header, marker);
        return send.call(this, body);
    };
})();
