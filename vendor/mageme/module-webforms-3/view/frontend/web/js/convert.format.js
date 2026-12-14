define([], function () {

    const convertFormat = function (format, type) {
        const dateTimeFormat = {
            date: {
                'EEEE': 'DD',
                'EEE': 'D',
                'EE': 'D',
                'E': 'D',
                'D': 'o',
                'MMMM': 'MM',
                'MMM': 'M',
                'MM': 'mm',
                'M': 'mm',
                'yyyy': 'yy',
                'y': 'yyyy',
                'Y': 'yyyy',
                'yy': 'yyyy' // Always long year format on frontend
            },
            time: {
                'a': 'TT'
            }
        };
        let symbols = format.match(/([a-z]+)/ig),
            separators = format.match(/([^a-z]+)/ig),
            convertedFormat = '';

        if (symbols) {
            symbols.forEach(function (val, key) {
                convertedFormat +=
                    (dateTimeFormat[type][val] || val) +
                    (separators[key] || '');
            });
        }

        return convertedFormat;
    };

    return convertFormat;
});