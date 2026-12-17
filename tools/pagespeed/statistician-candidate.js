define('statistician', [
], function () {
    'use strict';

    var storage,
        stringify   = JSON.stringify.bind(JSON),
        pendingUsed = new Set(),
        cancelFlush,
        pageLoaded = document.readyState === 'complete';

    function cancelPendingFlush() {
        if (cancelFlush) {
            cancelFlush();
            cancelFlush = undefined;
        }
    }

    function flushUsed() {
        cancelPendingFlush();
        if (!pendingUsed.size) {
            return;
        }
        try {
            storeModules(Array.from(pendingUsed), 'used');
            pendingUsed.clear();
        } catch (error) {
            // Diagnostics must not interrupt RequireJS when storage is unavailable.
        }
    }

    function scheduleFlush() {
        if (!pageLoaded || cancelFlush || !pendingUsed.size) {
            return;
        }
        if (typeof window.requestIdleCallback === 'function' && typeof window.cancelIdleCallback === 'function') {
            var idle = window.requestIdleCallback(flushUsed, {timeout: 2000});
            cancelFlush = function () { window.cancelIdleCallback(idle); };
        } else {
            var timer = window.setTimeout(flushUsed, 1000);
            cancelFlush = function () { window.clearTimeout(timer); };
        }
    }

    if (!pageLoaded) {
        window.addEventListener('load', function () {
            pageLoaded = true;
            scheduleFlush();
        }, {once: true});
    }

    function getUsedModules() {
        return uniq(getModules('used').concat(Array.from(pendingUsed)));
    }

    window.addEventListener('pagehide', flushUsed);

    try {
        storage = window.localStorage;
    } catch (e) {
        storage = storageShim;
    }

    /**
     * Removes duplicated entries of array, returning new one.
     *
     * @param {Array} arr
     * @returns {Array}
     */
    function uniq(arr) {
        return Array.from(new Set(arr));
    }

    /**
     * Takes first array passed, removes all
     * entries which further arrays contain.
     *
     * @returns {Array} Modified array
     */
    function difference() {
        var args    = Array.prototype.slice.call(arguments),
            target  = args.splice(0, 1)[0];

        return target.filter(function (entry) {
            return !args.some(function (arr) {
                return !!~arr.indexOf(entry);
            });
        });
    }

    /**
     * Stringifies 'data' parameter and sets it under 'key' namespace to localStorage.
     *
     * @param {*} data
     * @param {String} key
     */
    function set(data, key) {
        storage.setItem(key, stringify(data));
    }

    /**
     * Gets item from localStorage by 'key' parameter, JSON.parse's it if defined.
     * Else, returns empty array.
     *
     * @param   {String} key
     * @returns {Array}
     */
    function getModules(key) {
        var plain = storage.getItem(key);

        return plain ? JSON.parse(plain) : [];
    }

    /**
     * Concats 'modules' array with one that was previously stored by 'key' parameter
     * in localStorage, removes duplicated entries from resulting array and writes
     * it to 'key' namespace of localStorage via 'set' function.
     *
     * @param {Array} modules
     * @param {String} key
     */
    function storeModules(modules, key) {
        var old = getModules(key);

        set(uniq(old.concat(modules)), key);
    }

    /**
     * Creates Blob, writes passed data to it, then creates ObjectURL string
     * with blob data. In parallel, creates 'a' element, writes resulting ObjectURL
     * to it's href property and fileName parameter as it's download prop.
     * Clicks on 'a' and cleans up file data.
     *
     * @param   {String} fileName
     * @param   {Object} data
     */
    function upload(fileName, data) {
        var a = document.createElement('a'),
            blob,
            url;

        a.style = 'display: none';
        document.body.appendChild(a);

        blob = new Blob([JSON.stringify(data)], {
            type: 'octet/stream'
        });

        url = window.URL.createObjectURL(blob);

        a.href = url;
        a.download = fileName;
        a.click();

        window.URL.revokeObjectURL(url);
    }

    return {

        /**
         * Stores keys of 'modules' object to localStorage under 'all' namespace.
         *
         * @param {Object} modules
         */
        collect: function (modules) {
            storeModules(Object.keys(modules), 'all');
        },

        /**
         * Wraps 'module' in empty array and stores it to localStorage by 'used' namespace.
         *
         * @param {String} module
         */
        utilize: function (module) {
            pendingUsed.add(module);
            scheduleFlush();
        },

        /**
         * Returns modules, stores under 'all' namespace in localStorage via
         * getModules function.
         *
         * @return {Array}
         */
        getAll: function () {
            return getModules('all');
        },

        /**
         * Returns modules, stores under 'used' namespace in localStorage via
         * getModules function.
         *
         * @return {Array}
         */
        getUsed: function () {
            return getUsedModules();
        },

        /**
         * Returns difference between arrays stored under 'all' and 'used'.
         *
         * @return {Array}
         */
        getUnused: function () {
            var all     = getModules('all'),
                used    = getUsedModules();

            return difference(all, used);
        },

        /**
         * Clears "all" and "used" namespaces of localStorage.
         */
        clear: function () {
            cancelPendingFlush();
            pendingUsed.clear();
            storage.removeItem('all');
            storage.removeItem('used');
        },

        /**
         * Create blob containing stats data and download it
         */
        export: function () {
            upload('Magento Bundle Statistics', {
                used: this.getUsed(),
                unused: this.getUnused(),
                all:  this.getAll()
            });
        }
    };
});
