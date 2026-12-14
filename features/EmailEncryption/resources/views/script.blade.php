<script{!! $nonce === '' ? '' : ' nonce="'.e($nonce).'"' !!}>
    document.addEventListener('DOMContentLoaded', function () {
        var ranges = [[43, 58], [64, 90], [97, 122]];

        function decrypt(token, offset) {
            return token.split('').map(function (character) {
                var code = character.charCodeAt(0);
                var range = ranges.find(function (r) { return code >= r[0] && code <= r[1]; });

                if (!range) {
                    return character;
                }

                code += offset;

                if (offset > 0 && code > range[1]) {
                    code = range[0] + (code - range[1] - 1);
                } else if (offset < 0 && code < range[0]) {
                    code = range[1] - (range[0] - code - 1);
                }

                return String.fromCharCode(code);
            }).join('');
        }

        document.querySelectorAll('a[data-mailto-token]').forEach(function (link) {
            var vector = parseInt(link.dataset.mailtoVector, 10);

            if (link.dataset.mailtoBound !== '1' && link.dataset.mailtoToken && !isNaN(vector)) {
                link.dataset.mailtoBound = '1';
                link.setAttribute('href', decrypt(link.dataset.mailtoToken, -vector));
            }
        });
    });
</script>
